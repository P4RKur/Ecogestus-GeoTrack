import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:device_info_plus/device_info_plus.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/api/api_client.dart';
import '../core/auth/session.dart';
import '../core/db/app_database.dart';
import '../core/db/records_repository.dart';
import '../core/forms/form_schema.dart';
import '../core/db/tracks_repository.dart';
import '../core/location/location_hub.dart';
import '../core/media/photo_storage.dart';
import '../core/tracking/tracking_controller.dart';
import '../core/sync/pull_service.dart';
import '../core/sync/push_service.dart';

// ------------------------------------------------------------------ infra

final databaseProvider = Provider<AppDatabase>((ref) {
  final db = AppDatabase();
  ref.onDispose(db.close);
  return db;
});

final recordsRepositoryProvider = Provider<RecordsRepository>((ref) => RecordsRepository(ref.watch(databaseProvider)));

/// Dono único do GPS (captura de registos + percurso em paralelo).
final locationHubProvider = Provider<LocationHub>((ref) {
  final hub = LocationHub();
  ref.onDispose(hub.dispose);
  return hub;
});

final tracksRepositoryProvider = Provider<TracksRepository>((ref) => TracksRepository(ref.watch(databaseProvider)));

/// Percurso em curso (um de cada vez), vivo durante toda a sessão da app.
final trackingProvider = NotifierProvider<TrackingController, TrackingState>(_AppTrackingController.new);

class _AppTrackingController extends TrackingController {
  @override
  AppDatabase db() => ref.read(databaseProvider);

  @override
  LocationHub hub() => ref.read(locationHubProvider);

  @override
  void onFinished() => ref.read(syncProvider.notifier).syncNow();
}

final sessionStoreProvider = Provider<SessionStore>((_) => SessionStore());

final apiClientProvider = Provider<ApiClient>((ref) {
  final session = ref.watch(authProvider).value;
  return ApiClient(token: session?.token);
});

// ------------------------------------------------------------------ auth

final authProvider = AsyncNotifierProvider<AuthController, Session?>(AuthController.new);

class AuthController extends AsyncNotifier<Session?> {
  @override
  Future<Session?> build() => ref.read(sessionStoreProvider).load();

  Future<void> login(String email, String password) async {
    final store = ref.read(sessionStoreProvider);
    final res = await ApiClient().login(
      email: email,
      password: password,
      deviceId: await store.deviceId(),
      deviceName: await _deviceName(),
    );
    final session = Session(
      token: res['token'] as String,
      user: SessionUser.fromJson((res['user'] as Map).cast<String, dynamic>()),
    );

    // Outro utilizador no mesmo telemóvel: começa com base de dados limpa.
    final previous = await store.lastUser();
    if (previous != null && previous.uuid != session.user.uuid) {
      final db = ref.read(databaseProvider);
      if (await db.hasUnsyncedData()) {
        throw ValidationFailure(
            'Este telemóvel tem registos de ${previous.name} por sincronizar. Entre primeiro com essa conta.');
      }
      await db.wipe();
      await PhotoStorage.deleteAll();
    }

    await store.save(session);
    state = AsyncData(session);
  }

  /// Troca a palavra-passe (obrigatória depois de um administrador a definir).
  Future<void> changePassword({required String current, required String password}) async {
    final session = state.value;
    if (session == null) return;
    await ref.read(apiClientProvider).changePassword(current: current, password: password);
    final updated = Session(token: session.token, user: session.user.copyWith(mustChangePassword: false));
    await ref.read(sessionStoreProvider).save(updated);
    state = AsyncData(updated);
  }

  /// Termina a sessão. Recusa se houver trabalho por sincronizar (devolve false).
  Future<bool> logout() async {
    final db = ref.read(databaseProvider);
    if (await db.hasUnsyncedData()) return false;
    try {
      await ref.read(apiClientProvider).logout();
    } on ApiFailure {
      // offline: o token é revogado no servidor na próxima vez / pelo admin
    }
    await ref.read(sessionStoreProvider).clear();
    await db.wipe();
    await PhotoStorage.deleteAll(); // as fotografias também saem do telemóvel (antes ficavam órfãs)
    state = const AsyncData(null);
    return true;
  }

  /// O servidor recusou o token: pedir novo login SEM apagar dados locais.
  Future<void> sessionExpired() async {
    await ref.read(sessionStoreProvider).clearToken();
    state = const AsyncData(null);
  }

  Future<String> _deviceName() async {
    try {
      final info = DeviceInfoPlugin();
      if (Platform.isAndroid) {
        final a = await info.androidInfo;
        return '${a.manufacturer} ${a.model}';
      }
      if (Platform.isIOS) return (await info.iosInfo).utsname.machine;
    } catch (_) {}
    return 'Dispositivo';
  }
}

// ------------------------------------------------------------------ sincronização

enum SyncPhase { idle, running, failed }

enum SyncStage { records, photos, tracks, download }

class SyncStatus {
  const SyncStatus({
    this.phase = SyncPhase.idle,
    this.stage,
    this.progress = const PushProgress(),
    this.message,
    this.lastSuccess,
  });

  final SyncPhase phase;
  final SyncStage? stage;
  final PushProgress progress;
  final String? message;
  final DateTime? lastSuccess;

  SyncStatus copyWith({
    SyncPhase? phase,
    SyncStage? stage,
    PushProgress? progress,
    String? message,
    DateTime? lastSuccess,
  }) =>
      SyncStatus(
        phase: phase ?? this.phase,
        stage: stage,
        progress: progress ?? this.progress,
        message: message,
        lastSuccess: lastSuccess ?? this.lastSuccess,
      );
}

final syncProvider = NotifierProvider<SyncController, SyncStatus>(SyncController.new);

/// Sincroniza automaticamente: ao entrar, ao voltar ao primeiro plano, ao recuperar rede,
/// depois de guardar um registo e, enquanto houver pendentes, a cada 5 minutos.
/// O técnico nunca precisa de pensar nisto (há também o botão "Sincronizar agora").
class SyncController extends Notifier<SyncStatus> {
  Future<void>? _running;
  bool _again = false;
  bool _retryErrors = false;

  /// Nova tentativa após falha de rede/servidor (30 s → 1 → 2 → 5 min), mesmo sem
  /// mudança de rede: uma resposta perdida em rede fraca não pode deixar dados presos.
  Timer? _retry;
  int _failures = 0;
  static const _backoff = [Duration(seconds: 30), Duration(minutes: 1), Duration(minutes: 2), Duration(minutes: 5)];

  @override
  SyncStatus build() {
    final sub = Connectivity().onConnectivityChanged.listen((results) {
      if (results.any((r) => r != ConnectivityResult.none)) syncNow();
    });
    final lifecycle = AppLifecycleListener(onResume: syncNow);
    // Itens recusados pelo servidor NÃO voltam a ir sozinhos (docs/API.md): só no "Sincronizar agora",
    // ao entrar na app, ou pelo ecrã Problemas.
    final timer = Timer.periodic(const Duration(minutes: 5), (_) async {
      if (await ref.read(databaseProvider).hasUnsyncedData()) syncNow();
    });
    ref.onDispose(() {
      sub.cancel();
      lifecycle.dispose();
      timer.cancel();
      _retry?.cancel();
    });

    ref.listen(authProvider, (_, next) {
      if (next.value != null) syncNow(retryErrors: true);
    }, fireImmediately: true);

    return const SyncStatus();
  }

  /// Se já houver um ciclo a decorrer, agenda outro logo a seguir
  /// (ex: registo guardado a meio de uma sincronização).
  Future<void> syncNow({bool retryErrors = false}) {
    _retryErrors |= retryErrors;
    if (_running != null) {
      _again = true;
      return _running!;
    }
    return _running = _loop().whenComplete(() => _running = null);
  }

  Future<void> _loop() async {
    do {
      _again = false;
      await _run();
    } while (_again && state.phase != SyncPhase.failed);
  }

  Future<void> _run() async {
    final session = ref.read(authProvider).value;
    if (session == null) return;

    final db = ref.read(databaseProvider);
    final api = ref.read(apiClientProvider);

    state = state.copyWith(phase: SyncPhase.running, stage: SyncStage.records);
    try {
      // 1. registos → 2. fotografias → 3. receber alterações (docs/API.md)
      final retryErrors = _retryErrors;
      _retryErrors = false;
      await PushService(
        db,
        api,
        retryErrors: retryErrors,
        deviceId: await ref.read(sessionStoreProvider).deviceId(),
        onProgress: (p) => state = state.copyWith(
          phase: SyncPhase.running,
          stage: p.recordsDone < p.recordsTotal
              ? SyncStage.records
              : (p.photosDone < p.photosTotal || p.tracksTotal == 0 ? SyncStage.photos : SyncStage.tracks),
          progress: p,
        ),
      ).pushAll();

      state = state.copyWith(phase: SyncPhase.running, stage: SyncStage.download);
      await PullService(db, api, userUuid: session.user.uuid).pullAll();

      // originais enviados há mais de 30 dias saem do telemóvel (a app passa a mostrar a foto do servidor)
      try {
        await db.cleanUploadedPhotos();
      } catch (e) {
        debugPrint('Limpeza de fotografias falhou: $e');
      }

      state = state.copyWith(phase: SyncPhase.idle, lastSuccess: DateTime.now());
      _failures = 0;
      _retry?.cancel();
    } on UnauthorizedFailure {
      state = state.copyWith(phase: SyncPhase.failed, message: const UnauthorizedFailure().message);
      await ref.read(authProvider.notifier).sessionExpired();
    } on OfflineFailure {
      // Normal no terreno: tenta de novo quando a rede voltar (ou pelo temporizador).
      state = state.copyWith(phase: SyncPhase.idle);
      await _scheduleRetry();
    } on ApiFailure catch (e) {
      state = state.copyWith(phase: SyncPhase.failed, message: e.message);
      await _scheduleRetry();
    } catch (e, st) {
      // Nunca deixar a sincronização "presa" num estado de progresso por causa de um erro inesperado.
      debugPrint('Sincronização falhou: $e\n$st');
      state = state.copyWith(phase: SyncPhase.failed, message: 'Erro inesperado na sincronização. Tentaremos de novo.');
      await _scheduleRetry();
    }
  }

  Future<void> _scheduleRetry() async {
    if (!await ref.read(databaseProvider).hasUnsyncedData()) return;
    final delay = _backoff[_failures.clamp(0, _backoff.length - 1)];
    _failures++;
    _retry?.cancel();
    _retry = Timer(delay, syncNow);
  }
}

// ------------------------------------------------------------------ dados para a UI

final projectsProvider = StreamProvider<List<Project>>((ref) => ref.watch(databaseProvider).watchProjects());

final projectProvider =
    StreamProvider.family<Project?, String>((ref, uuid) => ref.watch(databaseProvider).watchProject(uuid));

final recordsProvider = StreamProvider.family<List<Record>, String>(
    (ref, projectUuid) => ref.watch(databaseProvider).watchRecords(projectUuid));

final pendingCountProvider = StreamProvider.family<int, String?>(
    (ref, projectUuid) => ref.watch(databaseProvider).watchPendingCount(projectUuid: projectUuid));

final pendingPhotosCountProvider =
    StreamProvider<int>((ref) => ref.watch(databaseProvider).watchPendingPhotosCount());

final syncProblemsProvider = StreamProvider<List<Record>>((ref) => ref.watch(databaseProvider).watchSyncProblems());

final activeTrackProvider = StreamProvider<Track?>((ref) => ref.watch(tracksRepositoryProvider).watchActive());

final projectTracksProvider = StreamProvider.family<List<Track>, String>(
    (ref, projectUuid) => ref.watch(tracksRepositoryProvider).watchFinished(projectUuid));

final trackProvider =
    StreamProvider.family<Track?, String>((ref, uuid) => ref.watch(tracksRepositoryProvider).watchTrack(uuid));

final pendingTracksCountProvider = StreamProvider<int>((ref) => ref.watch(tracksRepositoryProvider).watchPendingCount());

final todayCountProvider =
    StreamProvider.family<int, String>((ref, projectUuid) => ref.watch(databaseProvider).watchTodayCount(projectUuid));

final recordProvider =
    StreamProvider.family<Record?, String>((ref, uuid) => ref.watch(recordsRepositoryProvider).watchRecord(uuid));

final recordPhotosProvider =
    StreamProvider.family<List<Photo>, String>((ref, uuid) => ref.watch(recordsRepositoryProvider).watchPhotos(uuid));

/// Formulário com que um registo foi preenchido (projeto, versão).
final recordSchemaProvider = FutureProvider.family<FormSchema?, (String, int)>((ref, key) async {
  final form = await ref.watch(recordsRepositoryProvider).formVersion(key.$1, key.$2);
  return form == null ? null : FormSchema.fromJson(decodeJson(form.schemaJson));
});

Map<String, dynamic> decodeJson(String s) => (jsonDecode(s) as Map).cast<String, dynamic>();

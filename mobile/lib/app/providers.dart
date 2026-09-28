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
import '../core/sync/pull_service.dart';

// ------------------------------------------------------------------ infra

final databaseProvider = Provider<AppDatabase>((ref) {
  final db = AppDatabase();
  ref.onDispose(db.close);
  return db;
});

final recordsRepositoryProvider = Provider<RecordsRepository>((ref) => RecordsRepository(ref.watch(databaseProvider)));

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
    }

    await store.save(session);
    state = AsyncData(session);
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

class SyncStatus {
  const SyncStatus({this.phase = SyncPhase.idle, this.message, this.lastSuccess});

  final SyncPhase phase;
  final String? message;
  final DateTime? lastSuccess;

  SyncStatus copyWith({SyncPhase? phase, String? message, DateTime? lastSuccess}) => SyncStatus(
        phase: phase ?? this.phase,
        message: message,
        lastSuccess: lastSuccess ?? this.lastSuccess,
      );
}

final syncProvider = NotifierProvider<SyncController, SyncStatus>(SyncController.new);

/// Sincroniza automaticamente: ao entrar, ao voltar ao primeiro plano e ao recuperar rede.
/// O técnico nunca precisa de pensar nisto (há também o botão "Sincronizar agora").
class SyncController extends Notifier<SyncStatus> {
  Future<void>? _running;

  @override
  SyncStatus build() {
    final sub = Connectivity().onConnectivityChanged.listen((results) {
      if (results.any((r) => r != ConnectivityResult.none)) syncNow();
    });
    final lifecycle = AppLifecycleListener(onResume: syncNow);
    ref.onDispose(() {
      sub.cancel();
      lifecycle.dispose();
    });

    ref.listen(authProvider, (_, next) {
      if (next.value != null) syncNow();
    }, fireImmediately: true);

    return const SyncStatus();
  }

  Future<void> syncNow() => _running ??= _run().whenComplete(() => _running = null);

  Future<void> _run() async {
    final session = ref.read(authProvider).value;
    if (session == null) return;

    state = state.copyWith(phase: SyncPhase.running);
    try {
      // M5: push de registos e fotos antes do pull.
      await PullService(ref.read(databaseProvider), ref.read(apiClientProvider), userUuid: session.user.uuid)
          .pullAll();
      state = state.copyWith(phase: SyncPhase.idle, lastSuccess: DateTime.now());
    } on UnauthorizedFailure {
      state = state.copyWith(phase: SyncPhase.failed, message: const UnauthorizedFailure().message);
      await ref.read(authProvider.notifier).sessionExpired();
    } on OfflineFailure {
      // Normal no terreno: tenta de novo quando a rede voltar.
      state = state.copyWith(phase: SyncPhase.idle);
    } on ApiFailure catch (e) {
      state = state.copyWith(phase: SyncPhase.failed, message: e.message);
    }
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

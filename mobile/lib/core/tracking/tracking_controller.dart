import 'dart:async';

import 'package:drift/drift.dart' show Value;
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:geolocator/geolocator.dart';
import 'package:uuid/uuid.dart';

import '../db/app_database.dart';
import '../db/tracks_repository.dart';
import '../location/location_hub.dart';
import 'track_analyzer.dart';

class TrackingState {
  const TrackingState({this.track, this.stats = TrackStats.empty, this.lastAccuracy, this.error, this.busy = false});

  /// O percurso a gravar (null = nenhum).
  final Track? track;
  final TrackStats stats;
  final double? lastAccuracy;
  final String? error;
  final bool busy;

  bool get isRecording => track != null;

  TrackingState copyWith({Track? track, TrackStats? stats, double? lastAccuracy, String? error, bool? busy}) =>
      TrackingState(
        track: track ?? this.track,
        stats: stats ?? this.stats,
        lastAccuracy: lastAccuracy ?? this.lastAccuracy,
        error: error,
        busy: busy ?? this.busy,
      );
}

/// Grava um percurso de forma contínua (docs/PERCURSOS.md).
///
/// - Um só percurso de cada vez: [start] recusa se já houver um a gravar.
/// - Continua com o ecrã desligado: o [LocationHub] passa a serviço em primeiro plano.
/// - Se o sistema fechar a app, ao reabrir retoma o percurso que ficou a gravar.
/// - Cada ponto vai logo para a base de dados local: nada se perde se a app fechar.
abstract class TrackingController extends Notifier<TrackingState> {
  /// Dependências (a app liga-as ao Riverpod em app/providers.dart; os testes usam falsos).
  AppDatabase db();
  LocationHub hub();

  /// Chamado depois de finalizar (ex.: sincronizar).
  void onFinished();

  /// Guarda no máximo um ponto a cada [minInterval] (o GPS dá ~1 a cada 2 s).
  static const minInterval = Duration(seconds: 4);

  /// Pontos piores do que isto nem se guardam (o analisador ignora > 50 m).
  static const maxStoredAccuracyM = 100.0;

  late final TracksRepository _repo = TracksRepository(db());
  final _samples = <TrackSample>[];
  Object? _token;
  StreamSubscription<Position>? _sub;
  DateTime? _lastSaved;
  Future<void> _writes = Future.value();

  /// Pontos do percurso em curso (para desenhar a rota em direto).
  List<TrackSample> get samples => List.unmodifiable(_samples);

  @override
  TrackingState build() {
    ref.onDispose(() {
      _sub?.cancel();
      if (_token != null) hub().release(_token!);
    });
    Future.microtask(_restore);
    return const TrackingState();
  }

  Future<void> _restore() async {
    final active = await _repo.active();
    if (active == null || _sub != null) return;
    _samples
      ..clear()
      ..addAll((await _repo.points(active.uuid)).map(TracksRepository.sampleOf));
    _lastSaved = _samples.isEmpty ? null : DateTime.fromMillisecondsSinceEpoch(_samples.last.t * 1000);
    state = TrackingState(track: active, stats: const TrackAnalyzer().analyze(_samples));
    _listen();
  }

  /// Inicia um percurso no projeto. Devolve a mensagem de erro, ou null se começou.
  Future<String?> start({required String projectUuid, required String userUuid}) async {
    if (state.isRecording || await _repo.active() != null) {
      return 'Já tem um percurso em curso. Finalize-o antes de iniciar outro.';
    }
    state = state.copyWith(busy: true);

    final availability = await hub().ensurePermission();
    if (availability != GpsAvailability.ok) {
      final msg = availability == GpsAvailability.serviceDisabled
          ? 'A localização do telemóvel está desligada. Ligue-a para gravar o percurso.'
          : 'Sem permissão de localização. Autorize nas definições do telemóvel.';
      state = TrackingState(error: msg);
      return msg;
    }

    final uuid = const Uuid().v7();
    await _repo.create(uuid: uuid, projectUuid: projectUuid, userUuid: userUuid);
    _samples.clear();
    _lastSaved = null;
    state = TrackingState(track: await _repo.active());
    _listen();
    return null;
  }

  void _listen() {
    _token ??= hub().acquire(LocationDemand.tracking);
    _sub ??= hub().positions.listen(_onPosition, onError: (_) {});
  }

  void _onPosition(Position p) {
    final track = state.track;
    if (track == null) return;
    if (p.accuracy > maxStoredAccuracyM) {
      state = state.copyWith(lastAccuracy: p.accuracy);
      return;
    }
    final now = p.timestamp;
    if (_lastSaved != null && now.difference(_lastSaved!) < minInterval) return;
    _lastSaved = now;

    _samples.add(TrackSample(t: now.millisecondsSinceEpoch ~/ 1000, lat: p.latitude, lng: p.longitude, acc: p.accuracy));
    // Escritas em série: a ordem dos pontos na base de dados é a do GPS.
    _writes = _writes.then((_) => _repo.addPoint(
          track.uuid,
          TrackPointsCompanion.insert(
            trackUuid: track.uuid,
            recordedAt: now,
            latitude: p.latitude,
            longitude: p.longitude,
            accuracy: Value(p.accuracy),
            altitude: Value(p.altitude == 0 ? null : p.altitude),
            speed: Value(p.speed < 0 ? null : p.speed),
          ),
        ));
    state = state.copyWith(stats: const TrackAnalyzer().analyze(_samples), lastAccuracy: p.accuracy);
  }

  /// Finaliza o percurso: calcula as estatísticas finais, marca para envio e liberta o GPS.
  Future<void> finish() async {
    final track = state.track;
    if (track == null) return;
    state = state.copyWith(busy: true);

    await _sub?.cancel();
    _sub = null;
    if (_token != null) hub().release(_token!);
    _token = null;
    await _writes;

    final points = await _repo.points(track.uuid);
    final stats = const TrackAnalyzer().analyze(points.map(TracksRepository.sampleOf).toList());
    await _repo.finish(track.uuid, stats);

    _samples.clear();
    state = const TrackingState();
    onFinished();
  }
}

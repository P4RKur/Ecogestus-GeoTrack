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
  const TrackingState({
    this.track,
    this.stats = TrackStats.empty,
    this.lastAccuracy,
    this.error,
    this.busy = false,
    this.event,
  });

  /// O percurso a gravar (null = nenhum).
  final Track? track;
  final TrackStats stats;
  final double? lastAccuracy;
  final String? error;
  final bool busy;

  /// Pausa ou descarga a decorrer (null = a gravar o circuito).
  final TrackEvent? event;

  bool get isRecording => track != null;
  bool get isPaused => event?.type == TrackEventInput.pause;
  bool get isUnloading => event?.type == TrackEventInput.unload;

  TrackingState copyWith({
    Track? track,
    TrackStats? stats,
    double? lastAccuracy,
    String? error,
    bool? busy,
    TrackEvent? Function()? event,
  }) =>
      TrackingState(
        track: track ?? this.track,
        stats: stats ?? this.stats,
        lastAccuracy: lastAccuracy ?? this.lastAccuracy,
        error: error,
        busy: busy ?? this.busy,
        event: event != null ? event() : this.event,
      );
}

/// Grava um percurso de forma contínua (docs/PERCURSOS.md).
///
/// - Um só percurso de cada vez: [start] recusa se já houver um a gravar.
/// - Continua com o ecrã desligado: o [LocationHub] passa a serviço em primeiro plano.
/// - Se o sistema fechar a app, ao reabrir retoma o percurso (e a pausa/descarga) que ficou a decorrer.
/// - Cada ponto vai logo para a base de dados local: nada se perde se a app fechar.
/// - Pausa: o GPS do percurso desliga-se até "Terminar pausa". Descarga: o GPS continua; os pontos
///   contam à parte do circuito (TrackAnalyzer.analyzeWithEvents).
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
  var _events = <TrackEvent>[];
  Object? _token;
  StreamSubscription<Position>? _sub;
  DateTime? _lastSaved;
  Future<void> _writes = Future.value();

  /// Pausa acabada de terminar à espera do primeiro ponto GPS (onde retomou).
  int? _pauseEndPending;

  /// Pontos do percurso em curso (para desenhar a rota em direto).
  List<TrackSample> get samples => List.unmodifiable(_samples);

  /// Pausas e descargas do percurso em curso (para o mapa em direto).
  List<TrackEvent> get events => List.unmodifiable(_events);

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
    _events = await _repo.events(active.uuid);
    _lastSaved = _samples.isEmpty ? null : DateTime.fromMillisecondsSinceEpoch(_samples.last.t * 1000);
    final open = await _repo.openEvent(active.uuid);
    state = TrackingState(track: active, stats: _analyze(), event: open);
    if (open?.type != TrackEventInput.pause) _listen(); // em pausa o GPS fica desligado
  }

  /// Inicia um percurso no projeto (as perguntas do percurso, se houver, fazem-se ao finalizar).
  /// Devolve a mensagem de erro, ou null se começou.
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
    await _repo.create(
      uuid: uuid,
      projectUuid: projectUuid,
      userUuid: userUuid,
    );
    _samples.clear();
    _events = [];
    _lastSaved = null;
    _pauseEndPending = null;
    state = TrackingState(track: await _repo.active());
    _listen();
    return null;
  }

  void _listen() {
    _token ??= hub().acquire(LocationDemand.tracking);
    _sub ??= hub().positions.listen(_onPosition, onError: (_) {});
  }

  Future<void> _stopListening() async {
    await _sub?.cancel();
    _sub = null;
    if (_token != null) hub().release(_token!);
    _token = null;
  }

  TrackStats _analyze() => const TrackAnalyzer()
      .analyzeWithEvents(_samples, [for (final e in _events) TracksRepository.eventInputOf(e)]);

  void _onPosition(Position p) {
    final track = state.track;
    if (track == null || state.isPaused) return;
    if (p.accuracy > maxStoredAccuracyM) {
      state = state.copyWith(lastAccuracy: p.accuracy);
      return;
    }
    final now = p.timestamp;
    if (_lastSaved != null && now.difference(_lastSaved!) < minInterval) return;
    _lastSaved = now;

    _samples.add(TrackSample(t: now.millisecondsSinceEpoch ~/ 1000, lat: p.latitude, lng: p.longitude, acc: p.accuracy));
    final pauseEnd = _pauseEndPending;
    _pauseEndPending = null;
    // Escritas em série: a ordem dos pontos na base de dados é a do GPS.
    _writes = _writes.then((_) async {
      await _repo.addPoint(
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
      );
      if (pauseEnd != null) await _repo.setEventEnd(pauseEnd, p.latitude, p.longitude);
    });
    state = state.copyWith(stats: _analyze(), lastAccuracy: p.accuracy);
  }

  // ---------------------------------------------------------------- pausas e descargas

  /// Inicia uma pausa (GPS desligado) ou uma descarga (GPS ligado, trajeto à parte).
  /// Devolve a mensagem de erro, ou null.
  Future<String?> startEvent(String type) async {
    final track = state.track;
    if (track == null) return 'Não há nenhum percurso a gravar.';
    if (state.event != null) {
      return state.isPaused ? 'Termine primeiro a pausa.' : 'Termine primeiro a descarga.';
    }
    state = state.copyWith(busy: true);
    await _writes;
    final last = _samples.isEmpty ? null : _samples.last;
    await _repo.startEvent(track.uuid, type, lat: last?.lat, lng: last?.lng);
    if (type == TrackEventInput.pause) await _stopListening();
    _events = await _repo.events(track.uuid);
    final open = await _repo.openEvent(track.uuid);
    state = state.copyWith(busy: false, event: () => open, stats: _analyze());
    return null;
  }

  /// Termina a pausa ou descarga a decorrer e volta ao circuito.
  Future<void> endEvent() async {
    final track = state.track;
    final open = state.event;
    if (track == null || open == null) return;
    state = state.copyWith(busy: true);
    await _writes;
    if (open.type == TrackEventInput.pause) {
      // o local onde retoma é o primeiro ponto GPS depois da pausa
      await _repo.endEvent(open.id);
      _pauseEndPending = open.id;
      _lastSaved = null;
      _listen();
    } else {
      final last = _samples.isEmpty ? null : _samples.last;
      await _repo.endEvent(open.id, lat: last?.lat, lng: last?.lng);
    }
    _events = await _repo.events(track.uuid);
    state = state.copyWith(busy: false, event: () => null, stats: _analyze());
  }

  /// Finaliza o percurso: fecha uma pausa/descarga a decorrer, calcula as estatísticas finais,
  /// marca para envio e liberta o GPS. [formData]: respostas às perguntas do percurso, já validadas.
  Future<void> finish({int? formVersion, String? formVersionUuid, Map<String, dynamic>? formData}) async {
    final track = state.track;
    if (track == null) return;
    state = state.copyWith(busy: true);

    await _stopListening();
    await _writes;

    final endedAt = DateTime.now();
    final open = await _repo.openEvent(track.uuid);
    if (open != null) {
      final last = _samples.isEmpty ? null : _samples.last;
      await _repo.endEvent(open.id, at: endedAt, lat: last?.lat, lng: last?.lng);
    }

    final points = await _repo.points(track.uuid);
    final events = await _repo.events(track.uuid);
    final stats = const TrackAnalyzer().analyzeWithEvents(
      points.map(TracksRepository.sampleOf).toList(),
      [for (final e in events) TracksRepository.eventInputOf(e, now: endedAt)],
    );
    await _repo.finish(
      track.uuid,
      stats,
      endedAt: endedAt,
      formVersion: formVersion,
      formVersionUuid: formVersionUuid,
      formData: formData,
    );

    _samples.clear();
    _events = [];
    _pauseEndPending = null;
    state = const TrackingState();
    onFinished();
  }
}

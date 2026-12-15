import 'dart:convert';

import 'package:drift/drift.dart';

import '../tracking/track_analyzer.dart';
import 'app_database.dart';

/// Escritas locais de percursos. Nada aqui toca na rede.
class TracksRepository {
  TracksRepository(this._db);

  final AppDatabase _db;

  /// O percurso a gravar neste telemóvel (no máximo um).
  Future<Track?> active() =>
      (_db.select(_db.tracks)..where((t) => t.status.equalsValue(TrackStatus.recording))).getSingleOrNull();

  Stream<Track?> watchActive() =>
      (_db.select(_db.tracks)..where((t) => t.status.equalsValue(TrackStatus.recording))).watchSingleOrNull();

  Future<void> create({
    required String uuid,
    required String projectUuid,
    required String userUuid,
    int? formVersion,
    String? formVersionUuid,
    Map<String, dynamic>? formData,
  }) =>
      _db.into(_db.tracks).insert(TracksCompanion.insert(
            uuid: uuid,
            projectUuid: projectUuid,
            userUuid: userUuid,
            startedAt: DateTime.now(),
            status: TrackStatus.recording,
            syncState: SyncState.pending,
            formVersion: Value(formVersion),
            formVersionUuid: Value(formVersionUuid),
            formDataJson: Value(formData == null ? null : jsonEncode(formData)),
          ));

  // ---------------------------------------------------------------- pausas e descargas

  Future<List<TrackEvent>> events(String trackUuid) => (_db.select(_db.trackEvents)
        ..where((e) => e.trackUuid.equals(trackUuid))
        ..orderBy([(e) => OrderingTerm.asc(e.startedAt)]))
      .get();

  /// A pausa ou descarga a decorrer (no máximo uma).
  Future<TrackEvent?> openEvent(String trackUuid) => (_db.select(_db.trackEvents)
        ..where((e) => e.trackUuid.equals(trackUuid) & e.endedAt.isNull()))
      .getSingleOrNull();

  Future<int> startEvent(String trackUuid, String type, {double? lat, double? lng}) =>
      _db.into(_db.trackEvents).insert(TrackEventsCompanion.insert(
            trackUuid: trackUuid,
            type: type,
            startedAt: DateTime.now(),
            latitude: Value(lat),
            longitude: Value(lng),
          ));

  Future<void> endEvent(int id, {DateTime? at, double? lat, double? lng}) =>
      (_db.update(_db.trackEvents)..where((e) => e.id.equals(id))).write(TrackEventsCompanion(
        endedAt: Value(at ?? DateTime.now()),
        endLatitude: lat == null ? const Value.absent() : Value(lat),
        endLongitude: lng == null ? const Value.absent() : Value(lng),
      ));

  /// Onde terminou uma pausa: o primeiro ponto GPS depois de retomar.
  Future<void> setEventEnd(int id, double lat, double lng) =>
      (_db.update(_db.trackEvents)..where((e) => e.id.equals(id)))
          .write(TrackEventsCompanion(endLatitude: Value(lat), endLongitude: Value(lng)));

  Stream<List<TrackEvent>> watchEvents(String trackUuid) => (_db.select(_db.trackEvents)
        ..where((e) => e.trackUuid.equals(trackUuid))
        ..orderBy([(e) => OrderingTerm.asc(e.startedAt)]))
      .watch();

  /// Para o analisador; um evento a decorrer termina em [now].
  static TrackEventInput eventInputOf(TrackEvent e, {DateTime? now}) => TrackEventInput(
        type: e.type,
        start: e.startedAt.millisecondsSinceEpoch ~/ 1000,
        end: (e.endedAt ?? now ?? DateTime.now()).millisecondsSinceEpoch ~/ 1000,
        lat: e.latitude,
        lng: e.longitude,
      );

  /// Formato da API (POST /tracks, campo "events").
  static Map<String, dynamic> eventJson(TrackEvent e) => {
        'type': e.type,
        'started_at': e.startedAt.toUtc().toIso8601String(),
        'ended_at': e.endedAt?.toUtc().toIso8601String(),
        'lat': e.latitude,
        'lng': e.longitude,
        'end_lat': e.endLatitude,
        'end_lng': e.endLongitude,
      };

  Future<void> addPoint(String trackUuid, TrackPointsCompanion point) =>
      _db.into(_db.trackPoints).insert(point.copyWith(trackUuid: Value(trackUuid)));

  Future<List<TrackPoint>> points(String trackUuid) => (_db.select(_db.trackPoints)
        ..where((p) => p.trackUuid.equals(trackUuid))
        ..orderBy([(p) => OrderingTerm.asc(p.recordedAt)]))
      .get();

  /// Fecha o percurso; [formData] são as respostas às perguntas do percurso, feitas ao finalizar
  /// (sem respostas, ficam as que já houver — percursos iniciados na versão anterior da app).
  Future<void> finish(
    String uuid,
    TrackStats stats, {
    DateTime? endedAt,
    int? formVersion,
    String? formVersionUuid,
    Map<String, dynamic>? formData,
  }) =>
      (_db.update(_db.tracks)..where((t) => t.uuid.equals(uuid))).write(_stats(stats).copyWith(
        status: const Value(TrackStatus.finished),
        endedAt: Value(endedAt ?? DateTime.now()),
        syncState: const Value(SyncState.pending),
        formVersion: formData == null ? const Value.absent() : Value(formVersion),
        formVersionUuid: formData == null ? const Value.absent() : Value(formVersionUuid),
        formDataJson: formData == null ? const Value.absent() : Value(jsonEncode(formData)),
      ));

  /// Estatísticas autoritativas devolvidas pelo servidor.
  Future<void> markSynced(String uuid, Map<String, dynamic>? server) =>
      (_db.update(_db.tracks)..where((t) => t.uuid.equals(uuid))).write(TracksCompanion(
        syncState: const Value(SyncState.synced),
        syncError: const Value(null),
        distanceM: server == null ? const Value.absent() : Value((server['distance_m'] as num).toDouble()),
        durationS: server == null ? const Value.absent() : Value((server['duration_s'] as num).toInt()),
        movingS: server == null ? const Value.absent() : Value((server['moving_s'] as num).toInt()),
        stoppedS: server == null ? const Value.absent() : Value((server['stopped_s'] as num).toInt()),
        stops: server == null ? const Value.absent() : Value((server['stops'] as num).toInt()),
        avgSpeedKmh: server == null ? const Value.absent() : Value((server['avg_speed_kmh'] as num).toDouble()),
        avgMovingSpeedKmh:
            server == null ? const Value.absent() : Value((server['avg_moving_speed_kmh'] as num).toDouble()),
        pauses: server?['pauses'] == null ? const Value.absent() : Value((server!['pauses'] as num).toInt()),
        pauseS: server?['pause_s'] == null ? const Value.absent() : Value((server!['pause_s'] as num).toInt()),
        unloads: server?['unloads'] == null ? const Value.absent() : Value((server!['unloads'] as num).toInt()),
        unloadS: server?['unload_s'] == null ? const Value.absent() : Value((server!['unload_s'] as num).toInt()),
        unloadDistanceM: server?['unload_distance_m'] == null
            ? const Value.absent()
            : Value((server!['unload_distance_m'] as num).toDouble()),
      ));

  Future<void> markError(String uuid, String message) =>
      (_db.update(_db.tracks)..where((t) => t.uuid.equals(uuid)))
          .write(TracksCompanion(syncState: const Value(SyncState.error), syncError: Value(message)));

  /// Finalizados ainda não enviados. Os recusados só voltam a ir com [includeErrors] ("Sincronizar agora" ou ecrã
  /// Problemas): reenviá-los em todos os ciclos não muda a resposta do servidor (docs/API.md).
  Future<List<Track>> toPush({bool includeErrors = false}) => (_db.select(_db.tracks)
        ..where((t) =>
            t.status.equalsValue(TrackStatus.finished) &
            t.syncState.isInValues([SyncState.pending, if (includeErrors) SyncState.error]))
        ..orderBy([(t) => OrderingTerm.asc(t.startedAt)]))
      .get();

  Stream<List<Track>> watchFinished(String projectUuid) => (_db.select(_db.tracks)
        ..where((t) => t.projectUuid.equals(projectUuid) & t.status.equalsValue(TrackStatus.finished))
        ..orderBy([(t) => OrderingTerm.desc(t.startedAt)]))
      .watch();

  Stream<Track?> watchTrack(String uuid) =>
      (_db.select(_db.tracks)..where((t) => t.uuid.equals(uuid))).watchSingleOrNull();

  Stream<int> watchPendingCount() {
    final count = _db.tracks.uuid.count();
    return (_db.selectOnly(_db.tracks)
          ..addColumns([count])
          ..where(_db.tracks.status.equalsValue(TrackStatus.finished) &
              _db.tracks.syncState.isInValues([SyncState.pending, SyncState.error])))
        .map((row) => row.read(count) ?? 0)
        .watchSingle();
  }

  static List<TrackSegmentResult> segmentsOf(Track t) => (jsonDecode(t.segmentsJson) as List)
      .map((j) => TrackSegmentResult.fromJson((j as Map).cast<String, dynamic>()))
      .toList();

  static TrackSample sampleOf(TrackPoint p) => TrackSample(
        t: p.recordedAt.millisecondsSinceEpoch ~/ 1000,
        lat: p.latitude,
        lng: p.longitude,
        acc: p.accuracy,
      );

  TracksCompanion _stats(TrackStats s) => TracksCompanion(
        distanceM: Value(s.distanceM),
        durationS: Value(s.durationS),
        movingS: Value(s.movingS),
        stoppedS: Value(s.stoppedS),
        stops: Value(s.stops),
        avgSpeedKmh: Value(s.avgSpeedKmh),
        avgMovingSpeedKmh: Value(s.avgMovingSpeedKmh),
        pointsCount: Value(s.pointsUsed),
        pauses: Value(s.pauses),
        pauseS: Value(s.pauseS),
        unloads: Value(s.unloads),
        unloadS: Value(s.unloadS),
        unloadDistanceM: Value(s.unloadDistanceM),
        segmentsJson: Value(jsonEncode(s.segments.map((x) => x.toJson()).toList())),
      );
}

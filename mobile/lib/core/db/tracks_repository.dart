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

  Future<void> create({required String uuid, required String projectUuid, required String userUuid}) =>
      _db.into(_db.tracks).insert(TracksCompanion.insert(
            uuid: uuid,
            projectUuid: projectUuid,
            userUuid: userUuid,
            startedAt: DateTime.now(),
            status: TrackStatus.recording,
            syncState: SyncState.pending,
          ));

  Future<void> addPoint(String trackUuid, TrackPointsCompanion point) =>
      _db.into(_db.trackPoints).insert(point.copyWith(trackUuid: Value(trackUuid)));

  Future<List<TrackPoint>> points(String trackUuid) => (_db.select(_db.trackPoints)
        ..where((p) => p.trackUuid.equals(trackUuid))
        ..orderBy([(p) => OrderingTerm.asc(p.recordedAt)]))
      .get();

  Future<void> finish(String uuid, TrackStats stats, {DateTime? endedAt}) =>
      (_db.update(_db.tracks)..where((t) => t.uuid.equals(uuid))).write(_stats(stats).copyWith(
        status: const Value(TrackStatus.finished),
        endedAt: Value(endedAt ?? DateTime.now()),
        syncState: const Value(SyncState.pending),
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
      ));

  Future<void> markError(String uuid, String message) =>
      (_db.update(_db.tracks)..where((t) => t.uuid.equals(uuid)))
          .write(TracksCompanion(syncState: const Value(SyncState.error), syncError: Value(message)));

  /// Finalizados ainda não enviados (inclui recusados, para nova tentativa).
  Future<List<Track>> toPush() => (_db.select(_db.tracks)
        ..where((t) =>
            t.status.equalsValue(TrackStatus.finished) &
            t.syncState.isInValues([SyncState.pending, SyncState.error]))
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
        segmentsJson: Value(jsonEncode(s.segments.map((x) => x.toJson()).toList())),
      );
}

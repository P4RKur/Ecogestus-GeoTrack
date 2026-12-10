import 'package:drift/drift.dart';
import 'package:drift_flutter/drift_flutter.dart';

import '../media/photo_storage.dart';
import 'tables.dart';

export 'tables.dart';

part 'app_database.g.dart';

/// Base de dados local: fonte de verdade da UI. A UI nunca espera pela rede.
@DriftDatabase(tables: [Projects, FormVersions, Records, Photos, SyncCursors, KeyValues, Tracks, TrackPoints, TrackEvents])
class AppDatabase extends _$AppDatabase {
  AppDatabase([QueryExecutor? executor]) : super(executor ?? driftDatabase(name: 'geotrack'));

  @override
  int get schemaVersion => 5;

  @override
  MigrationStrategy get migration => MigrationStrategy(
        onCreate: (m) async {
          await m.createAll();
          await _createTrackIndexes();
        },
        onUpgrade: (m, from, to) async {
          // v2: percursos (docs/PERCURSOS.md)
          if (from < 2) {
            await m.createTable(tracks);
            await m.createTable(trackPoints);
            await _createTrackIndexes();
          }
          // v3: formulário do percurso, pausas e descargas
          if (from < 3) {
            await m.addColumn(projects, projects.trackFormVersionUuid);
            await m.addColumn(formVersions, formVersions.form);
            // Vindo da v1, a tabela `tracks` acabou de ser criada acima já com estas colunas: voltar a
            // adicioná-las dava "duplicate column" e a app não abria depois da atualização.
            if (from >= 2) {
              for (final c in [tracks.pauses, tracks.pauseS, tracks.unloads, tracks.unloadS, tracks.unloadDistanceM,
                  tracks.formVersion, tracks.formVersionUuid, tracks.formDataJson]) {
                await m.addColumn(tracks, c);
              }
            }
            await m.createTable(trackEvents);
          }
          // v4: ressincronização por projeto, prazo das fotos enviadas, recusas de fotos (só colunas novas)
          if (from < 4) {
            await m.addColumn(projects, projects.syncEpoch);
            await m.addColumn(photos, photos.uploadedAt);
            await m.addColumn(photos, photos.uploadError);
          }
          // v5: número de cada foto (código SV-…-000040-1); só uma coluna nova
          if (from < 5) {
            await m.addColumn(photos, photos.number);
          }
        },
        beforeOpen: (details) async {
          await customStatement('PRAGMA foreign_keys = ON');
        },
      );

  Future<void> _createTrackIndexes() =>
      customStatement('CREATE INDEX IF NOT EXISTS track_points_track ON track_points (track_uuid, recorded_at)');

  // ---------------------------------------------------------------- projetos

  Stream<List<Project>> watchProjects() =>
      (select(projects)..orderBy([(p) => OrderingTerm.asc(p.name)])).watch();

  Stream<Project?> watchProject(String uuid) =>
      (select(projects)..where((p) => p.uuid.equals(uuid))).watchSingleOrNull();

  Future<FormVersion?> currentForm(String projectUuid) async {
    final project = await (select(projects)..where((p) => p.uuid.equals(projectUuid))).getSingleOrNull();
    if (project?.formVersionUuid == null) return null;
    return (select(formVersions)..where((f) => f.uuid.equals(project!.formVersionUuid!))).getSingleOrNull();
  }

  /// Formulário a preencher ao iniciar um percurso neste projeto (null = sem formulário).
  Future<FormVersion?> currentTrackForm(String projectUuid) async {
    final project = await (select(projects)..where((p) => p.uuid.equals(projectUuid))).getSingleOrNull();
    if (project?.trackFormVersionUuid == null) return null;
    return (select(formVersions)..where((f) => f.uuid.equals(project!.trackFormVersionUuid!))).getSingleOrNull();
  }

  Future<List<String>> knownFormUuids() => select(formVersions).map((f) => f.uuid).get();

  // ---------------------------------------------------------------- registos

  Stream<List<Record>> watchRecords(String projectUuid, {bool onlyMine = false}) {
    final q = select(records)
      ..where((r) => r.projectUuid.equals(projectUuid) & r.deleted.equals(false))
      ..orderBy([(r) => OrderingTerm.desc(r.clientCreatedAt)]);
    if (onlyMine) q.where((r) => r.isMine.equals(true));
    return q.watch();
  }

  /// Registos que ainda não estão no servidor: à espera de envio **ou recusados**.
  /// (Um registo recusado continua "por sincronizar" — e as suas fotos também.)
  Stream<int> watchPendingCount({String? projectUuid}) {
    final pending = records.syncState.isInValues([SyncState.pending, SyncState.error]);
    final where = projectUuid == null ? pending : pending & records.projectUuid.equals(projectUuid);
    final count = records.uuid.count();
    return (selectOnly(records)
          ..addColumns([count])
          ..where(where))
        .map((row) => row.read(count) ?? 0)
        .watchSingle();
  }

  /// Fotos com ficheiro no dispositivo ainda não enviadas.
  Stream<int> watchPendingPhotosCount() {
    final count = photos.uuid.count();
    return (selectOnly(photos)
          ..addColumns([count])
          ..where(photos.uploaded.equals(false) & photos.deleted.equals(false) & photos.localPath.isNotNull()))
        .map((row) => row.read(count) ?? 0)
        .watchSingle();
  }

  /// Registos recusados pelo servidor ou em revisão — o técnico deve ver estes.
  Stream<List<Record>> watchSyncProblems() => (select(records)
        ..where((r) => r.syncState.isInValues([SyncState.error, SyncState.conflict]))
        ..orderBy([(r) => OrderingTerm.desc(r.clientUpdatedAt)]))
      .watch();

  /// Fotos por enviar que não seguem sozinhas: recusadas pelo servidor ou cujo ficheiro desapareceu
  /// (o ecrã Problemas verifica o ficheiro).
  Stream<List<Photo>> watchUnsentPhotos() => (select(photos)
        ..where((p) => p.uploaded.equals(false) & p.deleted.equals(false) & p.localPath.isNotNull())
        ..orderBy([(p) => OrderingTerm.asc(p.capturedAt)]))
      .watch();

  /// Percursos recusados pelo servidor.
  Stream<List<Track>> watchTrackProblems() => (select(tracks)
        ..where((t) => t.status.equalsValue(TrackStatus.finished) & t.syncState.equalsValue(SyncState.error))
        ..orderBy([(t) => OrderingTerm.desc(t.startedAt)]))
      .watch();

  /// Apaga do telemóvel os originais enviados há mais de [PhotoStorage.keepAfterUpload]; a partir daí a app mostra a
  /// foto do servidor. Fotos enviadas antes desta versão começam a contar agora.
  Future<int> cleanUploadedPhotos({DateTime? now}) async {
    now ??= DateTime.now();
    await (update(photos)..where((p) => p.uploaded.equals(true) & p.uploadedAt.isNull() & p.localPath.isNotNull()))
        .write(PhotosCompanion(uploadedAt: Value(now)));

    final old = await (select(photos)
          ..where((p) =>
              p.uploaded.equals(true) &
              p.localPath.isNotNull() &
              p.uploadedAt.isSmallerThanValue(now!.subtract(PhotoStorage.keepAfterUpload))))
        .get();
    for (final photo in old) {
      try {
        final f = PhotoStorage.file(photo.localPath!);
        if (await f.exists()) await f.delete();
      } catch (_) {}
      await (update(photos)..where((p) => p.uuid.equals(photo.uuid))).write(const PhotosCompanion(localPath: Value(null)));
    }
    return old.length;
  }

  Stream<int> watchTodayCount(String projectUuid) {
    final now = DateTime.now();
    final start = DateTime(now.year, now.month, now.day);
    final count = records.uuid.count();
    return (selectOnly(records)
          ..addColumns([count])
          ..where(records.projectUuid.equals(projectUuid) &
              records.isMine.equals(true) &
              records.deleted.equals(false) &
              records.clientCreatedAt.isBiggerOrEqualValue(start)))
        .map((row) => row.read(count) ?? 0)
        .watchSingle();
  }

  Future<bool> hasUnsyncedData({String? projectUuid}) async {
    final q = select(records)
      ..where((r) => r.syncState.isNotValue(SyncState.synced.index))
      ..limit(1);
    if (projectUuid != null) q.where((r) => r.projectUuid.equals(projectUuid));
    final photosQ = select(photos)
      ..where((p) => p.uploaded.equals(false) & p.localPath.isNotNull())
      ..limit(1);
    if (projectUuid != null) photosQ.where((p) => p.projectUuid.equals(projectUuid));
    final tracksQ = select(tracks)
      ..where((t) =>
          t.status.equalsValue(TrackStatus.recording) | t.syncState.isNotValue(SyncState.synced.index))
      ..limit(1);
    if (projectUuid != null) tracksQ.where((t) => t.projectUuid.equals(projectUuid));
    return (await q.get()).isNotEmpty || (await photosQ.get()).isNotEmpty || (await tracksQ.get()).isNotEmpty;
  }

  // ------------------------------------------------------------------ cursores

  Future<Map<String, int>> cursors() async {
    final rows = await select(syncCursors).get();
    return {for (final r in rows) r.projectUuid: r.cursor};
  }

  // ---------------------------------------------------------------- key/value

  Future<String?> getValue(String key) async =>
      (await (select(keyValues)..where((k) => k.key.equals(key))).getSingleOrNull())?.value;

  Future<void> setValue(String key, String value) =>
      into(keyValues).insertOnConflictUpdate(KeyValuesCompanion.insert(key: key, value: value));

  Stream<String?> watchValue(String key) =>
      (select(keyValues)..where((k) => k.key.equals(key))).watchSingleOrNull().map((r) => r?.value);

  /// Apaga tudo (logout). Só deve ser chamado sem dados por sincronizar.
  Future<void> wipe() => transaction(() async {
        for (final table in allTables) {
          await delete(table).go();
        }
      });
}

import 'dart:convert';

import 'package:drift/drift.dart';

import '../api/api_client.dart';
import '../db/app_database.dart';
import '../media/photo_storage.dart';

/// Aplica ao dispositivo o estado vindo do servidor (ver docs/API.md → /sync/pull).
///
/// Regra de ouro: nunca substituir alterações locais ainda não enviadas.
class PullService {
  PullService(this._db, this._api, {required this.userUuid});

  final AppDatabase _db;
  final ApiClient _api;
  final String userUuid;

  /// Repete o pull enquanto o servidor indicar has_more. Devolve nº de registos recebidos.
  Future<int> pullAll() async {
    var total = 0;
    var hasMore = true;
    var guard = 0;

    while (hasMore && guard++ < 200) {
      final res = await _api.pull(
        cursors: await _db.cursors(),
        knownForms: await _db.knownFormUuids(),
      );
      final resynced = await _apply(res);
      total += (res['records'] as List).length;
      // projeto a ressincronizar: o cursor voltou a 0, é preciso outro pedido
      hasMore = res['has_more'] == true || resynced;
    }

    await _db.setValue('last_pull_at', DateTime.now().toIso8601String());
    return total;
  }

  /// Devolve true se algum projeto foi posto a ressincronizar (cursor a 0).
  Future<bool> _apply(Map<String, dynamic> res) => _db.transaction(() async {
        final now = DateTime.now();
        final projects = (res['projects'] as List).cast<Map<String, dynamic>>();
        final resync = <String>{};

        for (final p in projects) {
          final epoch = (p['sync_epoch'] as num?)?.toInt();
          final local = await (_db.select(_db.projects)..where((x) => x.uuid.equals(p['uuid'] as String)))
              .getSingleOrNull();
          // Servidor antigo (sem o campo) não mexe em nada. Projeto novo no telemóvel: já vem tudo com cursor 0.
          // Primeira vez com o campo (app acabada de atualizar): só ressincroniza se já houve alterações (> 0).
          if (epoch != null && local != null && epoch != (local.syncEpoch ?? 0)) {
            resync.add(local.uuid);
          }

          await _db.into(_db.projects).insertOnConflictUpdate(ProjectsCompanion.insert(
                uuid: p['uuid'] as String,
                name: p['name'] as String,
                description: Value(p['description'] as String?),
                client: Value(p['client'] as String?),
                municipality: Value(p['municipality'] as String?),
                location: Value(p['location'] as String?),
                codePrefix: p['code_prefix'] as String,
                status: p['status'] as String,
                openForCollection: p['open_for_collection'] as bool,
                settingsJson: Value(jsonEncode(p['settings'] ?? const {})),
                formVersionUuid: Value(p['form_version_uuid'] as String?),
                trackFormVersionUuid: Value(p['track_form_version_uuid'] as String?),
                myRole: Value(p['my_role'] as String?),
                syncedAt: now,
                syncEpoch: epoch == null ? const Value.absent() : Value(epoch),
              ));
        }

        for (final projectUuid in resync) {
          await _resetProject(projectUuid);
        }

        await _removeProjectsNoLongerAssigned(projects.map((p) => p['uuid'] as String).toSet());

        for (final f in (res['forms'] as List).cast<Map<String, dynamic>>()) {
          await _db.into(_db.formVersions).insertOnConflictUpdate(FormVersionsCompanion.insert(
                uuid: f['uuid'] as String,
                projectUuid: f['project_uuid'] as String,
                form: Value(f['form'] as String? ?? 'record'),
                version: f['version'] as int,
                schemaJson: jsonEncode(f['schema']),
              ));
        }

        for (final r in (res['records'] as List).cast<Map<String, dynamic>>()) {
          await _applyRecord(r);
        }

        final cursors = (res['cursors'] as Map).cast<String, dynamic>();
        for (final e in cursors.entries) {
          await _db.into(_db.syncCursors).insertOnConflictUpdate(SyncCursorsCompanion.insert(
              projectUuid: e.key, cursor: resync.contains(e.key) ? 0 : (e.value as num).toInt()));
        }
        return resync.isNotEmpty;
      });

  /// Ressincronização (sync_epoch mudou): apaga os registos JÁ SINCRONIZADOS do projeto e recomeça do cursor 0.
  /// Nunca toca no que está por enviar, recusado ou em conflito, nem em registos com fotos por enviar.
  Future<void> _resetProject(String projectUuid) async {
    final candidates = await (_db.select(_db.records)
          ..where((r) => r.projectUuid.equals(projectUuid) & r.syncState.equalsValue(SyncState.synced)))
        .get();

    for (final r in candidates) {
      final photos = await (_db.select(_db.photos)..where((p) => p.recordUuid.equals(r.uuid))).get();
      if (photos.any((p) => !p.uploaded && p.localPath != null && !p.deleted)) continue;

      for (final p in photos.where((p) => p.localPath != null)) {
        try {
          final f = PhotoStorage.file(p.localPath!);
          if (await f.exists()) await f.delete(); // já está no servidor
        } catch (_) {}
      }
      await (_db.delete(_db.photos)..where((p) => p.recordUuid.equals(r.uuid))).go();
      await (_db.delete(_db.records)..where((x) => x.uuid.equals(r.uuid))).go();
    }
  }

  Future<void> _applyRecord(Map<String, dynamic> r) async {
    final uuid = r['uuid'] as String;
    final local = await (_db.select(_db.records)..where((x) => x.uuid.equals(uuid))).getSingleOrNull();

    // Alterações locais por enviar ou recusadas (à espera de correção) nunca são substituídas nem apagadas pelo pull.
    final protected = local != null && (local.syncState == SyncState.pending || local.syncState == SyncState.error);

    if (r['deleted'] == true) {
      if (local != null && !protected) {
        await (_db.delete(_db.photos)..where((p) => p.recordUuid.equals(uuid))).go();
        await (_db.delete(_db.records)..where((x) => x.uuid.equals(uuid))).go();
      }
      return;
    }

    // Alterações locais por enviar têm prioridade; só aproveitamos o código definitivo.
    if (protected) {
      if (local.code == null) {
        await (_db.update(_db.records)..where((x) => x.uuid.equals(uuid)))
            .write(RecordsCompanion(code: Value(r['code'] as String?)));
      }
      return;
    }

    final user = (r['user'] as Map).cast<String, dynamic>();
    final hasConflict = r['has_conflict'] == true;

    await _db.into(_db.records).insertOnConflictUpdate(RecordsCompanion.insert(
          uuid: uuid,
          projectUuid: r['project_uuid'] as String,
          code: Value(r['code'] as String?),
          localCode: Value(local?.localCode),
          userUuid: user['uuid'] as String,
          userName: user['name'] as String,
          isMine: user['uuid'] == userUuid,
          formVersion: (r['form_version'] as int?) ?? 1,
          latitude: Value((r['latitude'] as num?)?.toDouble()),
          longitude: Value((r['longitude'] as num?)?.toDouble()),
          gpsAccuracy: Value((r['gps_accuracy'] as num?)?.toDouble()),
          altitude: Value((r['altitude'] as num?)?.toDouble()),
          locationTimestamp: Value(_date(r['location_timestamp'])),
          locationSource: Value((r['location_source'] as String?) ?? 'gps'),
          formDataJson: Value(jsonEncode(r['form_data'] ?? const {})),
          status: Value(r['status'] as String? ?? 'complete'),
          serverVersion: Value(r['version'] as int?),
          hasConflict: Value(hasConflict),
          clientCreatedAt: _date(r['client_created_at']) ?? _date(r['created_at'])!,
          clientUpdatedAt: _date(r['updated_at'])!,
          syncState: hasConflict && user['uuid'] == userUuid ? SyncState.conflict : SyncState.synced,
        ));

    for (final p in (r['photos'] as List).cast<Map<String, dynamic>>()) {
      final existing =
          await (_db.select(_db.photos)..where((x) => x.uuid.equals(p['uuid'] as String))).getSingleOrNull();
      await _db.into(_db.photos).insertOnConflictUpdate(PhotosCompanion.insert(
            uuid: p['uuid'] as String,
            recordUuid: uuid,
            projectUuid: r['project_uuid'] as String,
            localPath: Value(existing?.localPath),
            position: Value(p['position'] as int? ?? 0),
            number: Value((p['number'] as num?)?.toInt()),
            isPrimary: Value(p['is_primary'] == true),
            fieldKey: Value(p['field_key'] as String?),
            capturedAt: Value(_date(p['captured_at'])),
            sha256: Value(existing?.sha256),
            uploaded: Value(p['uploaded'] == true),
          ));
    }
  }

  /// Remove projetos que deixaram de estar atribuídos — mas só quando não
  /// há nada desse projeto por sincronizar (nunca perder trabalho de campo).
  Future<void> _removeProjectsNoLongerAssigned(Set<String> assigned) async {
    final local = await _db.select(_db.projects).get();
    for (final p in local.where((p) => !assigned.contains(p.uuid))) {
      if (await _db.hasUnsyncedData(projectUuid: p.uuid)) continue;
      await (_db.delete(_db.photos)..where((x) => x.projectUuid.equals(p.uuid))).go();
      await (_db.delete(_db.records)..where((x) => x.projectUuid.equals(p.uuid))).go();
      await (_db.delete(_db.formVersions)..where((x) => x.projectUuid.equals(p.uuid))).go();
      await (_db.delete(_db.syncCursors)..where((x) => x.projectUuid.equals(p.uuid))).go();
      await (_db.delete(_db.projects)..where((x) => x.uuid.equals(p.uuid))).go();
    }
  }

  DateTime? _date(Object? v) => v is String ? DateTime.parse(v).toLocal() : null;
}

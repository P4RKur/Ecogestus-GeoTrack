import 'dart:convert';

import 'package:drift/drift.dart';

import '../api/api_client.dart';
import '../db/app_database.dart';
import '../db/tracks_repository.dart';
import '../media/photo_storage.dart';

/// Progresso para a UI ("23 registos · 48 fotografias").
class PushProgress {
  const PushProgress({
    this.recordsDone = 0,
    this.recordsTotal = 0,
    this.photosDone = 0,
    this.photosTotal = 0,
    this.tracksDone = 0,
    this.tracksTotal = 0,
  });

  final int recordsDone;
  final int recordsTotal;
  final int photosDone;
  final int photosTotal;
  final int tracksDone;
  final int tracksTotal;

  double get fraction {
    final total = recordsTotal + photosTotal + tracksTotal;
    return total == 0 ? 1 : (recordsDone + photosDone + tracksDone) / total;
  }

  PushProgress copyWith({int? recordsDone, int? recordsTotal, int? photosDone, int? photosTotal, int? tracksDone, int? tracksTotal}) =>
      PushProgress(
        recordsDone: recordsDone ?? this.recordsDone,
        recordsTotal: recordsTotal ?? this.recordsTotal,
        photosDone: photosDone ?? this.photosDone,
        photosTotal: photosTotal ?? this.photosTotal,
        tracksDone: tracksDone ?? this.tracksDone,
        tracksTotal: tracksTotal ?? this.tracksTotal,
      );
}

/// Envia ao servidor o que foi feito no dispositivo (ver docs/API.md).
///
/// Ordem: registos (lotes de 50) → ficheiros das fotos → percursos finalizados.
/// Uma foto só segue depois de o seu registo ter sido aceite pelo servidor.
class PushService {
  PushService(this._db, this._api, {required this.deviceId, this.onProgress, this.retryErrors = false});

  final AppDatabase _db;
  final ApiClient _api;
  final String deviceId;
  final void Function(PushProgress)? onProgress;

  /// Reenvia também registos recusados (ex: depois de uma correção no servidor).
  /// Usado ao abrir a app e no "Sincronizar agora" — não em todos os ciclos.
  final bool retryErrors;

  static const _batch = 50;

  PushProgress _p = const PushProgress();

  void _report(PushProgress p) {
    _p = p;
    onProgress?.call(p);
  }

  Future<PushProgress> pushAll() async {
    final pendingRecords = await (_db.select(_db.records)
          ..where((r) => retryErrors
              ? r.syncState.isInValues([SyncState.pending, SyncState.error])
              : r.syncState.equalsValue(SyncState.pending))
          ..orderBy([(r) => OrderingTerm.asc(r.clientCreatedAt)]))
        .get();
    final pendingPhotos = await _uploadablePhotos();

    _report(PushProgress(recordsTotal: pendingRecords.length, photosTotal: pendingPhotos.length));

    // Um lote recusado por inteiro (ex.: erro do servidor) não impede os outros lotes, as fotos e os percursos;
    // os registos desse lote ficam por enviar e o erro é comunicado no fim.
    ApiFailure? batchFailure;
    for (var i = 0; i < pendingRecords.length; i += _batch) {
      try {
        await _pushBatch(pendingRecords.skip(i).take(_batch).toList());
      } on UnauthorizedFailure {
        rethrow;
      } on OfflineFailure {
        rethrow;
      } on ApiFailure catch (e) {
        batchFailure ??= e;
      }
    }

    // Recalcula: o push pode ter revelado fotos por enviar de registos acabados de aceitar.
    final photos = await _uploadablePhotos();
    _report(PushProgress(
      recordsDone: _p.recordsTotal,
      recordsTotal: _p.recordsTotal,
      photosTotal: photos.length,
    ));
    for (final photo in photos) {
      await _uploadPhoto(photo);
      _report(PushProgress(
        recordsDone: _p.recordsDone,
        recordsTotal: _p.recordsTotal,
        photosDone: _p.photosDone + 1,
        photosTotal: _p.photosTotal,
      ));
    }

    await _pushTracks();

    if (batchFailure != null) throw batchFailure;
    return _p;
  }

  // ------------------------------------------------------------------ percursos

  /// Percursos finalizados, um pedido por percurso (idempotente por uuid no servidor).
  Future<void> _pushTracks() async {
    final repo = TracksRepository(_db);
    final tracks = await repo.toPush(includeErrors: retryErrors);
    if (tracks.isEmpty) return;
    _report(_p.copyWith(tracksTotal: tracks.length));

    for (final t in tracks) {
      final points = await repo.points(t.uuid);
      final events = await repo.events(t.uuid);
      try {
        final res = await _api.pushTrack({
          // formulário do percurso e pausas/descargas (docs/PERCURSOS.md)
          if (t.formDataJson != null) 'form_version': t.formVersion,
          if (t.formDataJson != null) 'form_data': jsonDecode(t.formDataJson!),
          'events': [for (final e in events) TracksRepository.eventJson(e)],
          'uuid': t.uuid,
          'project_uuid': t.projectUuid,
          'device_id': deviceId,
          'started_at': t.startedAt.toUtc().toIso8601String(),
          'ended_at': (t.endedAt ?? t.startedAt).toUtc().toIso8601String(),
          'points': [
            for (final p in points)
              {
                't': p.recordedAt.toUtc().toIso8601String(),
                'lat': p.latitude,
                'lng': p.longitude,
                'acc': p.accuracy,
                'alt': p.altitude,
                'speed': p.speed,
              },
          ],
        });
        await repo.markSynced(t.uuid, (res['stats'] as Map?)?.cast<String, dynamic>());
      } on ValidationFailure catch (e) {
        await repo.markError(t.uuid, e.message); // recusado: fica no telemóvel, visível
      }
      _report(_p.copyWith(tracksDone: _p.tracksDone + 1));
    }
  }

  // ------------------------------------------------------------------ registos

  Future<void> _pushBatch(List<Record> batch) async {
    final payload = <Map<String, dynamic>>[];
    for (final r in batch) {
      payload.add(await _toPayload(r));
    }

    final res = await _api.push(deviceId: deviceId, records: payload);
    final results = (res['results'] as List).cast<Map<String, dynamic>>();

    // Pelo uuid de cada resultado (não pela posição): um resultado em falta não troca registos.
    final byUuid = {for (final r in batch) r.uuid: r};
    await _db.transaction(() async {
      for (final (i, result) in results.indexed) {
        final sent = result['uuid'] is String ? byUuid[result['uuid']] : (i < batch.length ? batch[i] : null);
        if (sent != null) await _applyResult(sent, result);
      }
    });

    _report(PushProgress(
      recordsDone: _p.recordsDone + batch.length,
      recordsTotal: _p.recordsTotal,
      photosTotal: _p.photosTotal,
    ));
  }

  Future<Map<String, dynamic>> _toPayload(Record r) async {
    final photos = await (_db.select(_db.photos)..where((p) => p.recordUuid.equals(r.uuid))).get();

    return {
      'uuid': r.uuid,
      'project_uuid': r.projectUuid,
      'base_version': r.serverVersion,
      'form_version': r.formVersion,
      'status': r.status,
      'deleted': r.deleted,
      'latitude': r.latitude,
      'longitude': r.longitude,
      'gps_accuracy': r.gpsAccuracy,
      'altitude': r.altitude,
      'location_timestamp': r.locationTimestamp?.toUtc().toIso8601String(),
      'location_source': r.locationSource,
      'form_data': jsonDecode(r.formDataJson),
      'client_created_at': r.clientCreatedAt.toUtc().toIso8601String(),
      'client_updated_at': r.clientUpdatedAt.toUtc().toIso8601String(),
      'photos': [
        for (final p in photos.where((p) => !p.deleted))
          {
            'uuid': p.uuid,
            'position': p.position,
            'is_primary': p.isPrimary,
            'field_key': p.fieldKey,
            'latitude': p.latitude,
            'longitude': p.longitude,
            'captured_at': p.capturedAt?.toUtc().toIso8601String(),
            'sha256': p.sha256,
            'mime_type': 'image/jpeg',
            'width': p.width,
            'height': p.height,
          },
      ],
      'deleted_photos': [for (final p in photos.where((p) => p.deleted)) p.uuid],
    };
  }

  Future<void> _applyResult(Record sent, Map<String, dynamic> result) async {
    final status = result['status'] as String;
    final where = _db.update(_db.records)..where((r) => r.uuid.equals(sent.uuid));

    if (status == 'rejected') {
      final errors = (result['errors'] as Map?)?.cast<String, dynamic>();
      // As chaves são traduzidas para o nome da pergunta no ecrã (ver humanSyncError).
      final detail = errors == null || errors.isEmpty ? '' : ': ${errors.keys.join(', ')}';
      await where.write(RecordsCompanion(
        syncState: const Value(SyncState.error),
        syncError: Value('${(result['message'] as String? ?? 'Recusado pelo servidor').replaceAll(RegExp(r'\.$'), '')}$detail'),
      ));
      return;
    }

    final serverFields = RecordsCompanion(
      code: Value(result['code'] as String?),
      serverVersion: Value(result['version'] as int?),
      hasConflict: Value(result['has_conflict'] == true),
      syncError: const Value(null),
    );

    // O técnico pode ter editado o registo enquanto o envio decorria:
    // nesse caso fica "por sincronizar" para seguir no próximo ciclo.
    final current = await (_db.select(_db.records)..where((r) => r.uuid.equals(sent.uuid))).getSingleOrNull();
    final editedMeanwhile = current != null && current.clientUpdatedAt != sent.clientUpdatedAt;

    await where.write(serverFields.copyWith(
      syncState: Value(switch (status) {
        _ when editedMeanwhile => SyncState.pending,
        'conflict' => SyncState.conflict,
        _ => SyncState.synced,
      }),
    ));

    // Fotos que o servidor já tem ficam marcadas como enviadas.
    final toUpload = ((result['photos_to_upload'] as List?) ?? const []).cast<String>().toSet();
    await (_db.update(_db.photos)
          ..where((p) => p.recordUuid.equals(sent.uuid) & p.uploaded.equals(false) & p.uuid.isNotIn(toUpload.toList())))
        .write(PhotosCompanion(uploaded: const Value(true), uploadedAt: Value(DateTime.now()), uploadError: const Value(null)));

    // Número de cada foto dado pelo servidor (código SV-2026-000040-1).
    final numbers = (result['photo_numbers'] as Map?)?.cast<String, dynamic>() ?? const <String, dynamic>{};
    for (final e in numbers.entries) {
      await (_db.update(_db.photos)..where((p) => p.uuid.equals(e.key)))
          .write(PhotosCompanion(number: Value((e.value as num).toInt())));
    }
  }

  // ------------------------------------------------------------------ fotos

  /// Fotos com ficheiro local, ainda não enviadas, cujo registo o servidor já conhece.
  Future<List<Photo>> _uploadablePhotos() async {
    final q = _db.select(_db.photos).join([
      innerJoin(_db.records, _db.records.uuid.equalsExp(_db.photos.recordUuid)),
    ])
      ..where(_db.photos.uploaded.equals(false) &
          _db.photos.deleted.equals(false) &
          _db.photos.localPath.isNotNull() &
          _db.records.serverVersion.isNotNull() &
          // recusadas pelo servidor só voltam a ir no "Sincronizar agora" ou pelo ecrã Problemas
          (retryErrors ? const Constant(true) : _db.photos.uploadError.isNull()))
      ..orderBy([OrderingTerm.asc(_db.photos.capturedAt)]);
    return (await q.get()).map((row) => row.readTable(_db.photos)).toList();
  }

  Future<void> _uploadPhoto(Photo photo) async {
    final file = PhotoStorage.file(photo.localPath!);
    if (!await file.exists()) return; // ficheiro perdido: aparece no ecrã Problemas

    final result = await _api.uploadPhoto(photo.uuid, file.path);
    final where = _db.update(_db.photos)..where((p) => p.uuid.equals(photo.uuid));
    switch (result) {
      case PhotoUploadResult.uploaded:
        await where.write(PhotosCompanion(
            uploaded: const Value(true), uploadedAt: Value(DateTime.now()), uploadError: const Value(null)));
      case PhotoUploadResult.checksumMismatch:
        await where.write(const PhotosCompanion(uploadError: Value('checksum_mismatch')));
      case PhotoUploadResult.forbidden:
        await where.write(const PhotosCompanion(uploadError: Value('forbidden')));
      case PhotoUploadResult.recordNotSynced || PhotoUploadResult.retryLater:
        break; // tenta no próximo ciclo
    }
  }
}

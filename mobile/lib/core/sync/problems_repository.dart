import 'dart:convert';
import 'dart:io';

import 'package:drift/drift.dart';
import 'package:path/path.dart' as p;
import 'package:path_provider/path_provider.dart';

import '../db/app_database.dart';
import '../media/photo_storage.dart';

/// Itens que não sincronizam sozinhos (ecrã Problemas): o técnico pode tentar de novo ou descartar.
///
/// Descartar guarda SEMPRE antes uma cópia (JSON + fotografias) numa pasta acessível fora da app:
/// - Android: Android/data/com.ecogestus.geotrack/files/descartados (ligar o telemóvel ao PC por USB);
/// - iOS: pasta de documentos da app/descartados (não exposta na app Ficheiros, para não expor também a base de
///   dados; a produção é só Android — docs/GUIA-PRODUCAO.md).
/// Nada recolhido no terreno se perde de vez sem o técnico (ou o suporte) poder recuperá-lo.
class ProblemsRepository {
  ProblemsRepository(this._db, {Future<Directory> Function()? exportRoot}) : _exportRoot = exportRoot ?? _defaultRoot;

  final AppDatabase _db;
  final Future<Directory> Function() _exportRoot;

  static Future<Directory> _defaultRoot() async {
    final base = Platform.isAndroid ? await getExternalStorageDirectory() : null;
    return Directory(p.join((base ?? await getApplicationDocumentsDirectory()).path, 'descartados'));
  }

  // ------------------------------------------------------------------ tentar de novo

  Future<void> retryRecord(String uuid) => (_db.update(_db.records)..where((r) => r.uuid.equals(uuid)))
      .write(const RecordsCompanion(syncState: Value(SyncState.pending), syncError: Value(null)));

  Future<void> retryTrack(String uuid) => (_db.update(_db.tracks)..where((t) => t.uuid.equals(uuid)))
      .write(const TracksCompanion(syncState: Value(SyncState.pending), syncError: Value(null)));

  Future<void> retryPhoto(String uuid) =>
      (_db.update(_db.photos)..where((x) => x.uuid.equals(uuid))).write(const PhotosCompanion(uploadError: Value(null)));

  // ------------------------------------------------------------------ descartar (com cópia)

  /// Apaga o registo do telemóvel depois de guardar a cópia. Devolve a pasta da cópia.
  Future<String> discardRecord(String uuid) async {
    final record = await (_db.select(_db.records)..where((r) => r.uuid.equals(uuid))).getSingle();
    final photos = await (_db.select(_db.photos)..where((x) => x.recordUuid.equals(uuid))).get();

    final dir = await _copyDir('registo', record.code ?? record.localCode ?? record.uuid);
    await File(p.join(dir.path, 'registo.json')).writeAsString(const JsonEncoder.withIndent('  ').convert({
      ...record.toJson(),
      'form_data': jsonDecode(record.formDataJson),
      'photos': [for (final x in photos) x.toJson()],
      'discarded_at': DateTime.now().toIso8601String(),
    }));
    await _copyPhotos(photos, dir);

    await _db.transaction(() async {
      await (_db.delete(_db.photos)..where((x) => x.recordUuid.equals(uuid))).go();
      await (_db.delete(_db.records)..where((r) => r.uuid.equals(uuid))).go();
    });
    await _deletePhotoFiles(photos);
    return dir.path;
  }

  Future<String> discardTrack(String uuid) async {
    final track = await (_db.select(_db.tracks)..where((t) => t.uuid.equals(uuid))).getSingle();
    final points = await (_db.select(_db.trackPoints)..where((x) => x.trackUuid.equals(uuid))).get();
    final events = await (_db.select(_db.trackEvents)..where((x) => x.trackUuid.equals(uuid))).get();

    final dir = await _copyDir('percurso', track.uuid);
    await File(p.join(dir.path, 'percurso.json')).writeAsString(jsonEncode({
      ...track.toJson(),
      'points': [for (final x in points) x.toJson()],
      'events': [for (final x in events) x.toJson()],
      'discarded_at': DateTime.now().toIso8601String(),
    }));

    await _db.transaction(() async {
      await (_db.delete(_db.trackEvents)..where((x) => x.trackUuid.equals(uuid))).go();
      await (_db.delete(_db.trackPoints)..where((x) => x.trackUuid.equals(uuid))).go();
      await (_db.delete(_db.tracks)..where((t) => t.uuid.equals(uuid))).go();
    });
    return dir.path;
  }

  /// Foto que não segue (recusada ou ficheiro perdido): copia o ficheiro (se existir) e retira-a do registo.
  /// O registo volta a ser enviado sem ela, para o servidor deixar de a esperar.
  Future<String> discardPhoto(String uuid) async {
    final photo = await (_db.select(_db.photos)..where((x) => x.uuid.equals(uuid))).getSingle();
    final dir = await _copyDir('foto', photo.uuid);
    await File(p.join(dir.path, 'foto.json')).writeAsString(jsonEncode(photo.toJson()));
    await _copyPhotos([photo], dir);

    await _db.transaction(() async {
      await (_db.update(_db.photos)..where((x) => x.uuid.equals(uuid)))
          .write(const PhotosCompanion(deleted: Value(true), localPath: Value(null), uploadError: Value(null)));
      await (_db.update(_db.records)
            ..where((r) => r.uuid.equals(photo.recordUuid) & r.syncState.equalsValue(SyncState.synced)))
          .write(RecordsCompanion(syncState: const Value(SyncState.pending), clientUpdatedAt: Value(DateTime.now())));
    });
    await _deletePhotoFiles([photo]);
    return dir.path;
  }

  // ------------------------------------------------------------------ auxiliares

  Future<Directory> _copyDir(String kind, String name) async {
    final stamp = DateTime.now().toIso8601String().replaceAll(RegExp(r'[:.]'), '-');
    final safe = name.replaceAll(RegExp(r'[^A-Za-z0-9_-]'), '_');
    return Directory(p.join((await _exportRoot()).path, '${stamp}_${kind}_$safe')).create(recursive: true);
  }

  Future<void> _copyPhotos(List<Photo> photos, Directory dir) async {
    for (final x in photos.where((x) => x.localPath != null)) {
      final f = PhotoStorage.file(x.localPath!);
      if (await f.exists()) await f.copy(p.join(dir.path, '${x.uuid}.jpg'));
    }
  }

  Future<void> _deletePhotoFiles(List<Photo> photos) async {
    for (final x in photos.where((x) => x.localPath != null)) {
      try {
        final f = PhotoStorage.file(x.localPath!);
        if (await f.exists()) await f.delete();
      } catch (_) {}
    }
  }
}

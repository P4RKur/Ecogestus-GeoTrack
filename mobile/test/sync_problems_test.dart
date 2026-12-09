import 'dart:convert';
import 'dart:io';

import 'package:drift/drift.dart' hide isNull, isNotNull;
import 'package:drift/native.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:geotrack/core/api/api_client.dart';
import 'package:geotrack/core/db/app_database.dart';
import 'package:geotrack/core/media/photo_storage.dart';
import 'package:geotrack/core/sync/problems_repository.dart';
import 'package:geotrack/core/sync/pull_service.dart';
import 'package:geotrack/core/sync/push_service.dart';
import 'package:path/path.dart' as p;

/// Fase 2: fotografias (relativas, limpeza aos 30 dias, recusas), ecrã Problemas, lotes e ressincronização.
class _Api extends ApiClient {
  _Api({this.pushFailsOnce = false, this.photoResult = PhotoUploadResult.uploaded});

  bool pushFailsOnce;
  PhotoUploadResult photoResult;
  final pushedBatches = <List<String>>[];
  final uploaded = <String>[];
  final pullResponses = <Map<String, dynamic>>[];
  final pullCursors = <Map<String, int>>[];

  @override
  Future<Map<String, dynamic>> push({required String deviceId, required List<Map<String, dynamic>> records}) async {
    pushedBatches.add([for (final r in records) r['uuid'] as String]);
    if (pushFailsOnce) {
      pushFailsOnce = false;
      throw const ServerFailure();
    }
    return {
      'results': [
        // por ordem inversa: o resultado tem de ser associado pelo uuid, não pela posição
        for (final r in records.reversed)
          {'uuid': r['uuid'], 'status': 'created', 'code': 'C-${r['uuid']}', 'version': 1, 'photos_to_upload': []},
      ],
    };
  }

  @override
  Future<PhotoUploadResult> uploadPhoto(String uuid, String path) async {
    uploaded.add(uuid);
    return photoResult;
  }

  @override
  Future<Map<String, dynamic>> pull({required Map<String, int> cursors, required List<String> knownForms}) async {
    pullCursors.add(Map.of(cursors));
    return pullResponses.removeAt(0);
  }
}

void main() {
  late AppDatabase db;
  late Directory docs;
  late Directory exports;

  setUp(() async {
    db = AppDatabase(NativeDatabase.memory());
    docs = Directory.systemTemp.createTempSync('geotrack_docs_');
    exports = Directory.systemTemp.createTempSync('geotrack_export_');
    await PhotoStorage.init(docsPath: docs.path);
  });

  tearDown(() async {
    await db.close();
    for (final d in [docs, exports]) {
      if (d.existsSync()) d.deleteSync(recursive: true);
    }
  });

  Future<void> addRecord(String uuid,
      {SyncState state = SyncState.pending, int? serverVersion, String project = 'p1', DateTime? at}) async {
    final t = at ?? DateTime.utc(2026, 10, 2);
    await db.into(db.records).insert(RecordsCompanion.insert(
          uuid: uuid,
          projectUuid: project,
          userUuid: 'u1',
          userName: 'Carlos',
          isMine: true,
          formVersion: 1,
          formDataJson: const Value('{"localidade":"Mindelo"}'),
          clientCreatedAt: t,
          clientUpdatedAt: t,
          syncState: state,
          serverVersion: Value(serverVersion),
        ));
  }

  /// Grava o ficheiro em docs/photos/<registo>/<foto>.jpg e guarda o caminho relativo, como a app faz.
  Future<File> addPhoto(String uuid, String recordUuid,
      {bool uploaded = false, DateTime? uploadedAt, String? uploadError, String project = 'p1'}) async {
    final rel = p.join('photos', recordUuid, '$uuid.jpg');
    final file = File(p.join(docs.path, rel))
      ..createSync(recursive: true)
      ..writeAsBytesSync([0xFF, 0xD8, 0xFF, 0xD9]);
    await db.into(db.photos).insert(PhotosCompanion.insert(
          uuid: uuid,
          recordUuid: recordUuid,
          projectUuid: project,
          localPath: Value(rel),
          uploaded: Value(uploaded),
          uploadedAt: Value(uploadedAt),
          uploadError: Value(uploadError),
        ));
    return file;
  }

  Future<Photo> photo(String uuid) => (db.select(db.photos)..where((x) => x.uuid.equals(uuid))).getSingle();
  Future<Record?> record(String uuid) =>
      (db.select(db.records)..where((x) => x.uuid.equals(uuid))).getSingleOrNull();

  group('PhotoStorage', () {
    test('caminho relativo resolve na pasta de documentos atual', () {
      expect(PhotoStorage.file('photos/r1/f1.jpg').path, p.join(docs.path, 'photos/r1/f1.jpg'));
    });

    test('caminho absoluto antigo de outra pasta (iOS após atualizar) encontra o ficheiro em photos/', () async {
      final f = await addPhoto('f1', 'r1');
      final old = p.join('/var/mobile/Containers/Data/Application/ANTIGO/Documents', 'photos', 'r1', 'f1.jpg');
      expect(PhotoStorage.file(old).path, f.path);
      expect(PhotoStorage.relative(old), p.join('photos', 'r1', 'f1.jpg'));
    });
  });

  group('limpeza das fotografias enviadas', () {
    test('apaga o original 30 dias depois do envio e mantém o resto', () async {
      final now = DateTime(2026, 12, 9);
      await addRecord('r1', state: SyncState.synced, serverVersion: 1);
      final old = await addPhoto('old', 'r1', uploaded: true, uploadedAt: now.subtract(const Duration(days: 31)));
      final recent = await addPhoto('recent', 'r1', uploaded: true, uploadedAt: now.subtract(const Duration(days: 10)));
      final pending = await addPhoto('pending', 'r1');
      final legacy = await addPhoto('legacy', 'r1', uploaded: true); // enviada antes desta versão: sem data

      expect(await db.cleanUploadedPhotos(now: now), 1);

      expect(old.existsSync(), isFalse);
      expect((await photo('old')).localPath, isNull);
      expect((await photo('old')).uploaded, isTrue);
      for (final f in [recent, pending, legacy]) {
        expect(f.existsSync(), isTrue);
      }
      // as antigas começam a contar a partir de agora, não são apagadas de imediato
      expect((await photo('legacy')).uploadedAt, now);
    });
  });

  group('envio', () {
    test('um lote recusado não impede os outros; o erro é comunicado no fim', () async {
      for (var i = 0; i < 51; i++) {
        await addRecord('r${i.toString().padLeft(2, '0')}', at: DateTime.utc(2026, 10, 2, 0, i));
      }
      final api = _Api(pushFailsOnce: true);

      await expectLater(PushService(db, api, deviceId: 'd').pushAll(), throwsA(isA<ServerFailure>()));

      expect(api.pushedBatches.map((b) => b.length), [50, 1]);
      expect((await record('r00'))!.syncState, SyncState.pending); // o lote que falhou fica por enviar
      final last = (await record('r50'))!;
      expect(last.syncState, SyncState.synced);
      expect(last.code, 'C-r50'); // associado pelo uuid
    });

    test('foto recusada fica marcada e só volta a ir ao tentar de novo', () async {
      await addRecord('r1', state: SyncState.synced, serverVersion: 1);
      await addPhoto('f1', 'r1');
      final api = _Api(photoResult: PhotoUploadResult.forbidden);

      await PushService(db, api, deviceId: 'd').pushAll();
      expect((await photo('f1')).uploadError, 'forbidden');

      await PushService(db, api, deviceId: 'd').pushAll(); // ciclo automático: não repete
      expect(api.uploaded, ['f1']);

      api.photoResult = PhotoUploadResult.uploaded;
      await ProblemsRepository(db, exportRoot: () async => exports).retryPhoto('f1');
      await PushService(db, api, deviceId: 'd').pushAll();
      final f = await photo('f1');
      expect(f.uploaded, isTrue);
      expect(f.uploadedAt, isNotNull);
      expect(f.uploadError, isNull);
    });
  });

  group('descartar', () {
    test('registo: guarda cópia (JSON + fotos) e só depois apaga', () async {
      await addRecord('r1', state: SyncState.error);
      final file = await addPhoto('f1', 'r1');
      final repo = ProblemsRepository(db, exportRoot: () async => exports);

      final folder = await repo.discardRecord('r1');

      final json = jsonDecode(File(p.join(folder, 'registo.json')).readAsStringSync()) as Map<String, dynamic>;
      expect(json['uuid'], 'r1');
      expect(json['form_data'], {'localidade': 'Mindelo'});
      expect((json['photos'] as List).single['uuid'], 'f1');
      expect(File(p.join(folder, 'f1.jpg')).existsSync(), isTrue);

      expect(await record('r1'), isNull);
      expect(await db.select(db.photos).get(), isEmpty);
      expect(file.existsSync(), isFalse);
    });

    test('foto: guarda cópia, retira-a do registo e o registo volta a ser enviado', () async {
      await addRecord('r1', state: SyncState.synced, serverVersion: 1);
      final file = await addPhoto('f1', 'r1', uploadError: 'checksum_mismatch');

      final folder = await ProblemsRepository(db, exportRoot: () async => exports).discardPhoto('f1');

      expect(File(p.join(folder, 'f1.jpg')).existsSync(), isTrue);
      expect(file.existsSync(), isFalse);
      final f = await photo('f1');
      expect(f.deleted, isTrue);
      expect(f.localPath, isNull);
      expect((await record('r1'))!.syncState, SyncState.pending);
    });

    test('tentar de novo um registo recusado põe-no por enviar', () async {
      await addRecord('r1', state: SyncState.error);
      await ProblemsRepository(db, exportRoot: () async => exports).retryRecord('r1');
      final r = (await record('r1'))!;
      expect(r.syncState, SyncState.pending);
      expect(r.syncError, isNull);
    });
  });

  group('ressincronização (sync_epoch)', () {
    Map<String, dynamic> project(int? epoch) => {
          'uuid': 'p1',
          'name': 'Projeto',
          'code_prefix': 'SV',
          'status': 'active',
          'open_for_collection': true,
          'sync_epoch': ?epoch,
        };

    Map<String, dynamic> response(int? epoch, {int cursor = 10, List<Map<String, dynamic>> records = const []}) => {
          'projects': [project(epoch)],
          'forms': [],
          'records': records,
          'cursors': {'p1': cursor},
          'has_more': false,
        };

    Map<String, dynamic> serverRecord(String uuid) => {
          'uuid': uuid,
          'project_uuid': 'p1',
          'code': 'SV-$uuid',
          'user': {'uuid': 'u2', 'name': 'Colega'},
          'form_data': {'localidade': 'Mindelo'},
          'client_created_at': '2026-10-02T10:00:00Z',
          'updated_at': '2026-10-02T10:00:00Z',
          'version': 1,
          'photos': [],
        };

    Future<void> seedProject(int? epoch) async {
      await db.into(db.projects).insert(ProjectsCompanion.insert(
            uuid: 'p1',
            name: 'Projeto',
            codePrefix: 'SV',
            status: 'active',
            openForCollection: true,
            syncedAt: DateTime.utc(2026, 10, 1),
            syncEpoch: Value(epoch),
          ));
      await db.into(db.syncCursors).insert(SyncCursorsCompanion.insert(projectUuid: 'p1', cursor: 10));
    }

    test('epoch mudou: apaga só o que já está sincronizado e recomeça do cursor 0', () async {
      await seedProject(1);
      await addRecord('synced', state: SyncState.synced, serverVersion: 1);
      final syncedPhoto = await addPhoto('sp', 'synced', uploaded: true, uploadedAt: DateTime.now());
      await addRecord('pending');
      await addRecord('error', state: SyncState.error);
      await addRecord('withPhoto', state: SyncState.synced, serverVersion: 1);
      await addPhoto('unsent', 'withPhoto'); // foto ainda por enviar: não se apaga

      final api = _Api()
        ..pullResponses.addAll([
          response(2),
          response(2, records: [serverRecord('synced')]),
        ]);
      await PullService(db, api, userUuid: 'u1').pullAll();

      expect(api.pullCursors.map((c) => c['p1']), [10, 0]);
      expect((await record('synced'))!.userName, 'Colega'); // voltou a vir do servidor
      expect(syncedPhoto.existsSync(), isFalse);
      expect(await record('pending'), isNotNull);
      expect(await record('error'), isNotNull);
      expect(await record('withPhoto'), isNotNull);
      expect((await photo('unsent')).localPath, isNotNull);
      final p1 = await (db.select(db.projects)..where((x) => x.uuid.equals('p1'))).getSingle();
      expect(p1.syncEpoch, 2);
    });

    test('mesmo epoch, servidor antigo sem o campo ou primeira vez a 0: não ressincroniza', () async {
      await seedProject(null);
      await addRecord('synced', state: SyncState.synced, serverVersion: 1);

      final api = _Api()..pullResponses.addAll([response(0), response(null), response(0)]);
      for (var i = 0; i < 3; i++) {
        await PullService(db, api, userUuid: 'u1').pullAll();
      }

      expect(api.pullCursors.map((c) => c['p1']), [10, 10, 10]);
      expect(await record('synced'), isNotNull);
    });
  });
}

import 'dart:async';
import 'dart:io';

import 'package:drift/drift.dart' hide isNull, isNotNull;
import 'package:drift/native.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:geotrack/core/api/api_client.dart';
import 'package:geotrack/core/db/app_database.dart';
import 'package:geotrack/core/sync/push_service.dart';

/// API simulada: devolve respostas pré-definidas e regista o que foi enviado.
class FakeApi extends ApiClient {
  FakeApi(this.respond);

  final FutureOr<Map<String, dynamic>> Function(Map<String, dynamic> record) respond;
  final pushed = <Map<String, dynamic>>[];
  final uploaded = <String>[];

  @override
  Future<Map<String, dynamic>> push({required String deviceId, required List<Map<String, dynamic>> records}) async {
    pushed.addAll(records);
    return {'results': [for (final r in records) await respond(r)]};
  }

  @override
  Future<PhotoUploadResult> uploadPhoto(String uuid, String path) async {
    uploaded.add(uuid);
    return PhotoUploadResult.uploaded;
  }
}

void main() {
  late AppDatabase db;
  late File photoFile;

  setUp(() async {
    db = AppDatabase(NativeDatabase.memory());
    photoFile = File('${Directory.systemTemp.path}/geotrack_test.jpg')..writeAsBytesSync([0xFF, 0xD8, 0xFF, 0xD9]);
    final t = DateTime.utc(2026, 10, 2, 10, 42);

    await db.into(db.records).insert(RecordsCompanion.insert(
          uuid: 'r1',
          projectUuid: 'p1',
          localCode: const Value('SV-CN-0001'),
          userUuid: 'u1',
          userName: 'Carlos',
          isMine: true,
          formVersion: 1,
          latitude: const Value(16.88),
          longitude: const Value(-24.98),
          formDataJson: const Value('{"localidade":"Mindelo"}'),
          clientCreatedAt: t,
          clientUpdatedAt: t,
          syncState: SyncState.pending,
        ));
    await db.into(db.photos).insert(PhotosCompanion.insert(
          uuid: 'ph1',
          recordUuid: 'r1',
          projectUuid: 'p1',
          localPath: Value(photoFile.path),
          sha256: const Value('abc'),
        ));
  });

  tearDown(() => db.close());

  Future<Record> record() => (db.select(db.records)..where((r) => r.uuid.equals('r1'))).getSingle();

  test('registo aceite recebe código definitivo e a foto é enviada', () async {
    final api = FakeApi((r) => {
          'uuid': r['uuid'],
          'status': 'created',
          'code': 'SV-2026-000124',
          'version': 1,
          'photos_to_upload': ['ph1'],
          'photo_numbers': {'ph1': 1},
        });

    final progress = await PushService(db, api, deviceId: 'd').pushAll();

    final r = await record();
    expect(r.code, 'SV-2026-000124');
    expect(r.serverVersion, 1);
    expect(r.syncState, SyncState.synced);
    expect(api.pushed.single['base_version'], isNull);
    expect(api.pushed.single['form_data'], {'localidade': 'Mindelo'});
    expect((api.pushed.single['photos'] as List).single['uuid'], 'ph1');
    expect(api.uploaded, ['ph1']);
    expect((await db.select(db.photos).getSingle()).number, 1, reason: 'código da foto SV-2026-000124-1');
    expect((await db.select(db.photos).getSingle()).uploaded, isTrue);
    expect(progress.recordsDone, 1);
    expect(progress.photosDone, 1);
  });

  test('registo recusado fica com erro e não envia fotos', () async {
    final api = FakeApi((r) => {
          'uuid': r['uuid'],
          'status': 'rejected',
          'reason': 'validation',
          'message': 'Dados inválidos.',
          'errors': {'freguesia': ['Campo obrigatório.']},
        });

    await PushService(db, api, deviceId: 'd').pushAll();

    final r = await record();
    expect(r.syncState, SyncState.error);
    expect(r.syncError, contains('freguesia'));
    expect(api.uploaded, isEmpty);
  });

  test('conflito fica marcado para revisão', () async {
    final api = FakeApi((r) => {
          'uuid': r['uuid'],
          'status': 'conflict',
          'code': 'SV-2026-000001',
          'version': 3,
          'has_conflict': true,
          'photos_to_upload': <String>[],
        });

    await PushService(db, api, deviceId: 'd').pushAll();

    final r = await record();
    expect(r.syncState, SyncState.conflict);
    expect(r.hasConflict, isTrue);
  });

  test('edição feita durante o envio mantém o registo por sincronizar', () async {
    late final FakeApi api;
    api = FakeApi((r) async {
      // simula o técnico a editar enquanto o pedido está no ar
      await (db.update(db.records)..where((x) => x.uuid.equals('r1')))
          .write(RecordsCompanion(clientUpdatedAt: Value(DateTime.utc(2026, 10, 2, 11))));
      return {'uuid': r['uuid'], 'status': 'created', 'code': 'SV-2026-000002', 'version': 1};
    });

    await PushService(db, api, deviceId: 'd').pushAll();

    final r = await record();
    expect(r.code, 'SV-2026-000002');
    expect(r.serverVersion, 1);
    expect(r.syncState, SyncState.pending);
  });
}

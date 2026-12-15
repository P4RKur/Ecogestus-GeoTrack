import 'package:drift/drift.dart' hide isNull, isNotNull;
import 'package:drift/native.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:geotrack/core/db/app_database.dart';
import 'package:geotrack/core/db/records_repository.dart';

/// Aviso de possível duplicado: o registo mais próximo do projeto, se estiver dentro da distância.
void main() {
  late AppDatabase db;
  late RecordsRepository repo;

  // 1 m ≈ 0,000009° de latitude
  Future<void> recordAt(String uuid, double north, {String project = 'p1', bool deleted = false}) =>
      db.into(db.records).insert(RecordsCompanion.insert(
            uuid: uuid,
            projectUuid: project,
            userUuid: 'u1',
            userName: 'Nuno',
            isMine: true,
            formVersion: 1,
            latitude: Value(32.8 + north / 111320),
            longitude: const Value(-17.04),
            deleted: Value(deleted),
            clientCreatedAt: DateTime.utc(2026, 10, 6),
            clientUpdatedAt: DateTime.utc(2026, 10, 6),
            syncState: SyncState.synced,
          ));

  Future<NearbyRecord?> near({double radius = 10, String? exclude}) =>
      repo.nearestWithin(projectUuid: 'p1', latitude: 32.8, longitude: -17.04, radiusM: radius, excludeUuid: exclude);

  setUp(() {
    db = AppDatabase(NativeDatabase.memory());
    repo = RecordsRepository(db);
  });

  tearDown(() => db.close());

  test('devolve o registo mais próximo dentro da distância', () async {
    await recordAt('longe', 25);
    await recordAt('perto', 8);
    await recordAt('mais-perto', 4);

    final n = await near();
    expect(n?.record.uuid, 'mais-perto');
    expect(n!.distance, closeTo(4, 0.2));
  });

  test('ignora outros projetos, apagados, o próprio registo e fora da distância', () async {
    await recordAt('outro-projeto', 1, project: 'p2');
    await recordAt('apagado', 1, deleted: true);
    await recordAt('eu', 0);
    await recordAt('longe', 12);

    expect(await near(exclude: 'eu'), isNull);
    expect((await near(radius: 15, exclude: 'eu'))?.record.uuid, 'longe');
  });

  test('0 m desliga o aviso', () async {
    await recordAt('mesmo-ponto', 0);
    expect(await near(radius: 0), isNull);
  });
}

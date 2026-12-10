import 'dart:io';

import 'package:drift/drift.dart' hide isNull, isNotNull;
import 'package:drift/native.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:geotrack/core/db/app_database.dart';

/// Atualizações da app instalada: a base de dados local tem de abrir e manter os dados, venha de que versão vier.
///
/// As versões antigas reconstroem-se a partir da atual, retirando o que cada versão acrescentou
/// (v2: percursos; v3: formulário do percurso, pausas e descargas; v4: ressincronização e prazo das fotos;
/// v5: número de cada foto). As outras tabelas não mudaram desde a v1.
void main() {
  late File file;

  setUp(() {
    file = File('${Directory.systemTemp.path}/geotrack_migration_${DateTime.now().microsecondsSinceEpoch}.sqlite');
  });

  tearDown(() {
    if (file.existsSync()) file.deleteSync();
  });

  /// Cria a BD atual e recua-a para [version], com um registo por sincronizar.
  Future<void> buildOldDatabase(int version) async {
    final db = AppDatabase(NativeDatabase(file));
    await db.into(db.records).insert(RecordsCompanion.insert(
          uuid: 'rec-1',
          projectUuid: 'proj-1',
          userUuid: 'user-1',
          userName: 'Carlos',
          isMine: true,
          formVersion: 1,
          formDataJson: const Value('{"localidade":"Mindelo"}'),
          clientCreatedAt: DateTime.utc(2026, 9, 1),
          clientUpdatedAt: DateTime.utc(2026, 9, 1),
          syncState: SyncState.pending,
        ));

    // v5
    await db.customStatement('ALTER TABLE photos DROP COLUMN number');
    if (version >= 4) {
      await db.customStatement('PRAGMA user_version = $version');
      await db.close();
      return;
    }
    // v4
    await db.customStatement('ALTER TABLE projects DROP COLUMN sync_epoch');
    await db.customStatement('ALTER TABLE photos DROP COLUMN uploaded_at');
    await db.customStatement('ALTER TABLE photos DROP COLUMN upload_error');
    if (version >= 3) {
      await db.customStatement('PRAGMA user_version = $version');
      await db.close();
      return;
    }
    // v3
    await db.customStatement('DROP TABLE track_events');
    await db.customStatement('ALTER TABLE projects DROP COLUMN track_form_version_uuid');
    await db.customStatement('ALTER TABLE form_versions DROP COLUMN form');
    if (version < 2) {
      await db.customStatement('DROP TABLE track_points');
      await db.customStatement('DROP TABLE tracks');
    } else {
      for (final c in ['pauses', 'pause_s', 'unloads', 'unload_s', 'unload_distance_m', 'form_version',
          'form_version_uuid', 'form_data_json']) {
        await db.customStatement('ALTER TABLE tracks DROP COLUMN $c');
      }
    }
    await db.customStatement('PRAGMA user_version = $version');
    await db.close();
  }

  for (final from in [1, 2, 3, 4]) {
    test('v$from → v5 abre e mantém os registos por enviar', () async {
      await buildOldDatabase(from);

      final db = AppDatabase(NativeDatabase(file));
      final records = await db.select(db.records).get();
      expect(records.single.uuid, 'rec-1');
      expect(records.single.syncState, SyncState.pending);

      // as tabelas e colunas novas existem e funcionam
      await db.into(db.tracks).insert(TracksCompanion.insert(
            uuid: 'trk-1',
            projectUuid: 'proj-1',
            userUuid: 'user-1',
            startedAt: DateTime.utc(2026, 9, 2),
            status: TrackStatus.finished,
            syncState: SyncState.pending,
            pauses: const Value(1),
          ));
      expect((await db.select(db.tracks).getSingle()).pauses, 1);
      expect(await db.select(db.trackEvents).get(), isEmpty);
      expect((await db.customSelect('PRAGMA user_version').getSingle()).data.values.first, 5);
      expect((await db.select(db.projects).get()), isEmpty);
      await db.into(db.photos).insert(PhotosCompanion.insert(
            uuid: 'ph-1', recordUuid: 'rec-1', projectUuid: 'proj-1', uploadError: const Value('forbidden'), number: const Value(2)));
      final photo = await db.select(db.photos).getSingle();
      expect((photo.uploadError, photo.number), ('forbidden', 2));
      await db.close();
    });
  }
}

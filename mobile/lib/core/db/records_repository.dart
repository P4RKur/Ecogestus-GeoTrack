import 'dart:convert';
import 'dart:math' as math;

import 'package:drift/drift.dart';
import 'package:latlong2/latlong.dart';

import '../location/gps_service.dart';
import '../media/photo_storage.dart';
import 'app_database.dart';

class DraftPhoto {
  DraftPhoto({required this.uuid, required this.stored, required this.capturedAt, this.fix});

  final String uuid;
  final StoredPhoto stored;
  final DateTime capturedAt;
  final GpsFix? fix;
}


/// Registo já existente perto do ponto de um registo novo (aviso de possível duplicado).
class NearbyRecord {
  const NearbyRecord(this.record, this.distance);

  final Record record;

  /// Metros.
  final double distance;
}
/// Escritas locais de registos. Nada aqui toca na rede.
class RecordsRepository {
  RecordsRepository(this._db);

  final AppDatabase _db;

  /// Código provisório até o servidor atribuir o definitivo: SV-CN-0007.
  Future<String> _nextLocalCode(String prefix, String initials) async {
    final n = int.parse(await _db.getValue('local_counter') ?? '0') + 1;
    await _db.setValue('local_counter', '$n');
    final who = initials.isEmpty ? 'X' : initials.toUpperCase();
    return '$prefix-$who-${n.toString().padLeft(4, '0')}';
  }

  Future<void> createRecord({
    required String uuid,
    required Project project,
    required int formVersion,
    required String userUuid,
    required String userName,
    required String userInitials,
    required GpsFix? fix,
    required Map<String, dynamic> formData,
    required bool complete,
    required List<DraftPhoto> photos,
  }) =>
      _db.transaction(() async {
        final now = DateTime.now();
        await _db.into(_db.records).insert(RecordsCompanion.insert(
              uuid: uuid,
              projectUuid: project.uuid,
              localCode: Value(await _nextLocalCode(project.codePrefix, userInitials)),
              userUuid: userUuid,
              userName: userName,
              isMine: true,
              formVersion: formVersion,
              latitude: Value(fix?.latitude),
              longitude: Value(fix?.longitude),
              gpsAccuracy: Value(fix?.accuracy),
              altitude: Value(fix?.altitude),
              locationTimestamp: Value(fix?.timestamp),
              locationSource: Value(fix?.manual == true ? 'manual' : 'gps'),
              formDataJson: Value(jsonEncode(formData)),
              status: Value(complete ? 'complete' : 'draft'),
              clientCreatedAt: now,
              clientUpdatedAt: now,
              syncState: SyncState.pending,
            ));

        for (final (i, p) in photos.indexed) {
          await _db.into(_db.photos).insert(PhotosCompanion.insert(
                uuid: p.uuid,
                recordUuid: uuid,
                projectUuid: project.uuid,
                localPath: Value(p.stored.relativePath),
                position: Value(i),
                isPrimary: Value(i == 0),
                latitude: Value(p.fix?.latitude),
                longitude: Value(p.fix?.longitude),
                capturedAt: Value(p.capturedAt),
                sha256: Value(p.stored.sha256),
                width: Value(p.stored.width),
                height: Value(p.stored.height),
              ));
        }
      });

  /// Alteração do formulário de um registo existente: volta à fila de envio.
  Future<void> updateForm(String uuid, Map<String, dynamic> formData, {required bool complete}) =>
      (_db.update(_db.records)..where((r) => r.uuid.equals(uuid))).write(RecordsCompanion(
        formDataJson: Value(jsonEncode(formData)),
        status: Value(complete ? 'complete' : 'draft'),
        clientUpdatedAt: Value(DateTime.now()),
        syncState: const Value(SyncState.pending),
        syncError: const Value(null),
      ));

  Stream<Record?> watchRecord(String uuid) =>
      (_db.select(_db.records)..where((r) => r.uuid.equals(uuid))).watchSingleOrNull();

  Stream<List<Photo>> watchPhotos(String recordUuid) => (_db.select(_db.photos)
        ..where((p) => p.recordUuid.equals(recordUuid) & p.deleted.equals(false))
        ..orderBy([(p) => OrderingTerm.asc(p.position)]))
      .watch();

  /// Versão do formulário do registo (o do percurso numera-se à parte: FormVersions.form).
  Future<FormVersion?> formVersion(String projectUuid, int version) => (_db.select(_db.formVersions)
        ..where((f) => f.projectUuid.equals(projectUuid) & f.form.equals('record') & f.version.equals(version)))
      .getSingleOrNull();

  /// O registo do projeto mais próximo de (latitude, longitude), se estiver a menos de [radiusM] metros
  /// (settings.duplicate_radius_m do projeto; 0 = aviso desligado). Procura nos registos que o telemóvel tem
  /// (os do técnico e, se o projeto o permitir, os da equipa), sem rede. Ignora os apagados e [excludeUuid].
  Future<NearbyRecord?> nearestWithin({
    required String projectUuid,
    required double latitude,
    required double longitude,
    required double radiusM,
    String? excludeUuid,
  }) async {
    if (radiusM <= 0) return null;
    // pré-filtro por um quadrado à volta do ponto (1° de latitude ≈ 111 km); a distância exata vem depois
    final dLat = radiusM / 111320;
    final dLng = radiusM / (111320 * math.max(math.cos(latitude * math.pi / 180), 0.01));
    final candidates = await (_db.select(_db.records)
          ..where((r) =>
              r.projectUuid.equals(projectUuid) &
              r.deleted.equals(false) &
              r.latitude.isBetweenValues(latitude - dLat, latitude + dLat) &
              r.longitude.isBetweenValues(longitude - dLng, longitude + dLng) &
              (excludeUuid == null ? const Constant(true) : r.uuid.equals(excludeUuid).not())))
        .get();

    NearbyRecord? best;
    final here = LatLng(latitude, longitude);
    for (final r in candidates) {
      final d = const Distance().as(LengthUnit.Meter, here, LatLng(r.latitude!, r.longitude!));
      if (d <= radiusM && (best == null || d < best.distance)) best = NearbyRecord(r, d);
    }
    return best;
  }
}

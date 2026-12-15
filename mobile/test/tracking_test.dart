import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:drift/drift.dart' hide isNull, isNotNull;
import 'package:drift/native.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:geolocator/geolocator.dart';
import 'package:geotrack/core/api/api_client.dart';
import 'package:geotrack/core/db/app_database.dart';
import 'package:geotrack/core/db/tracks_repository.dart';
import 'package:geotrack/core/location/location_hub.dart';
import 'package:geotrack/core/sync/push_service.dart';
import 'package:geotrack/core/tracking/track_analyzer.dart';
import 'package:geotrack/core/tracking/tracking_controller.dart';

/// GPS falso: o teste injeta posições; regista quem pediu o quê.
class FakeHub implements LocationHub {
  final _out = StreamController<Position>.broadcast();
  final demands = <Object, LocationDemand>{};
  GpsAvailability availability = GpsAvailability.ok;

  @override
  Stream<Position> get positions => _out.stream;

  @override
  bool get isTracking => demands.containsValue(LocationDemand.tracking);

  @override
  Position? get last => null;

  @override
  Future<GpsAvailability> ensurePermission() async => availability;

  @override
  Object acquire(LocationDemand demand) {
    final t = Object();
    demands[t] = demand;
    return t;
  }

  @override
  void release(Object token) => demands.remove(token);

  void emit(DateTime t, double lat, double lng, {double acc = 6}) => _out.add(Position(
        latitude: lat,
        longitude: lng,
        timestamp: t,
        accuracy: acc,
        altitude: 30,
        altitudeAccuracy: 3,
        heading: 0,
        headingAccuracy: 0,
        speed: 1.4,
        speedAccuracy: 0.5,
      ));

  @override
  Future<void> dispose() => _out.close();
}

late AppDatabase _db;
late FakeHub _hub;
var _finished = 0;

class TestTracking extends TrackingController {
  @override
  AppDatabase db() => _db;

  @override
  LocationHub hub() => _hub;

  @override
  void onFinished() => _finished++;
}

final testTrackingProvider = NotifierProvider<TestTracking, TrackingState>(TestTracking.new);

List<Map<String, dynamic>> fixture(String name) =>
    ((jsonDecode(File('../docs/fixtures/tracks.json').readAsStringSync()) as List).cast<Map<String, dynamic>>())
        .firstWhere((c) => c['name'] == name)['points']
        .cast<Map<String, dynamic>>();

Future<void> pump() => Future<void>.delayed(const Duration(milliseconds: 20));

void main() {
  setUp(() {
    _db = AppDatabase(NativeDatabase.memory());
    _hub = FakeHub();
    _finished = 0;
  });
  tearDown(() => _db.close());

  test('iniciar → pontos em segundo plano → finalizar calcula e guarda o percurso', () async {
    final c = ProviderContainer();
    addTearDown(c.dispose);
    final ctrl = c.read(testTrackingProvider.notifier);
    await pump();

    expect(await ctrl.start(projectUuid: 'p1', userUuid: 'u1'), isNull);
    expect(c.read(testTrackingProvider).isRecording, isTrue);
    expect(_hub.demands.values, [LocationDemand.tracking], reason: 'pede o modo contínuo (serviço em primeiro plano)');

    for (final p in fixture('andar, parar 5 min, andar')) {
      _hub.emit(DateTime.parse(p['t'] as String), (p['lat'] as num).toDouble(), (p['lng'] as num).toDouble(),
          acc: (p['acc'] as num).toDouble());
    }
    await pump();

    final live = c.read(testTrackingProvider).stats;
    expect(live.distanceM, greaterThan(700), reason: 'estatísticas em direto');

    await ctrl.finish();

    expect(c.read(testTrackingProvider).isRecording, isFalse);
    expect(_hub.demands, isEmpty, reason: 'liberta o GPS');
    expect(_finished, 1, reason: 'pede sincronização');

    final t = (await _db.select(_db.tracks).get()).single;
    expect(t.status, TrackStatus.finished);
    expect(t.syncState, SyncState.pending);
    expect(t.stops, 1);
    expect(t.durationS, 900);
    expect(t.distanceM, inInclusiveRange(780, 900));
    expect(TracksRepository.segmentsOf(t).map((s) => s.moving).toList(), [true, false, true]);
    expect((await TracksRepository(_db).points(t.uuid)).length, 181);
  });

  test('as respostas do percurso guardam-se ao finalizar (começa sem elas)', () async {
    final c = ProviderContainer();
    addTearDown(c.dispose);
    final ctrl = c.read(testTrackingProvider.notifier);
    await pump();

    await ctrl.start(projectUuid: 'p1', userUuid: 'u1');
    var t = (await _db.select(_db.tracks).get()).single;
    expect(t.formDataJson, isNull, reason: 'nada se pergunta ao iniciar');

    await ctrl.finish(formVersion: 2, formVersionUuid: 'f2', formData: {'matricula': 'AA-00-BB'});
    t = (await _db.select(_db.tracks).get()).single;
    expect(t.status, TrackStatus.finished);
    expect([t.formVersion, t.formVersionUuid, t.formDataJson], [2, 'f2', '{"matricula":"AA-00-BB"}']);
  });

  test('percurso iniciado na versão anterior (já com respostas) mantém-nas ao finalizar', () async {
    await TracksRepository(_db).create(
      uuid: 't-antigo', projectUuid: 'p1', userUuid: 'u1',
      formVersion: 1, formVersionUuid: 'f1', formData: {'matricula': 'XX'},
    );
    await TracksRepository(_db).finish('t-antigo', TrackStats.empty);
    final t = (await _db.select(_db.tracks).get()).single;
    expect([t.formVersion, t.formVersionUuid, t.formDataJson], [1, 'f1', '{"matricula":"XX"}']);
  });

  test('só um percurso de cada vez', () async {
    final c = ProviderContainer();
    addTearDown(c.dispose);
    final ctrl = c.read(testTrackingProvider.notifier);
    await pump();

    expect(await ctrl.start(projectUuid: 'p1', userUuid: 'u1'), isNull);
    expect(await ctrl.start(projectUuid: 'p2', userUuid: 'u1'), contains('Já tem um percurso em curso'));
    expect((await _db.select(_db.tracks).get()).length, 1);

    await ctrl.finish();
    expect(await ctrl.start(projectUuid: 'p2', userUuid: 'u1'), isNull, reason: 'depois de finalizar, pode fazer outro');
    expect((await _db.select(_db.tracks).get()).length, 2);
  });

  test('guarda no máximo um ponto a cada 4 s e ignora precisão péssima', () async {
    final c = ProviderContainer();
    addTearDown(c.dispose);
    final ctrl = c.read(testTrackingProvider.notifier);
    await pump();
    await ctrl.start(projectUuid: 'p1', userUuid: 'u1');

    final t0 = DateTime.utc(2026, 10, 2, 8);
    for (var i = 0; i < 20; i++) {
      _hub.emit(t0.add(Duration(seconds: i)), 16.886 + i * 1e-5, -24.988); // 1 por segundo
    }
    _hub.emit(t0.add(const Duration(seconds: 30)), 17.5, -24.0, acc: 400);
    await pump();

    final active = c.read(testTrackingProvider).track!;
    final points = await TracksRepository(_db).points(active.uuid);
    expect(points.length, 5); // 0, 4, 8, 12, 16 s
    expect(points.every((p) => p.accuracy! < 100), isTrue);
  });

  test('sem permissão de localização não começa', () async {
    _hub.availability = GpsAvailability.denied;
    final c = ProviderContainer();
    addTearDown(c.dispose);
    await pump();

    expect(await c.read(testTrackingProvider.notifier).start(projectUuid: 'p1', userUuid: 'u1'), contains('permissão'));
    expect(await _db.select(_db.tracks).get(), isEmpty);
  });

  test('ao reabrir a app retoma o percurso que ficou a gravar', () async {
    final c1 = ProviderContainer();
    await pump();
    await c1.read(testTrackingProvider.notifier).start(projectUuid: 'p1', userUuid: 'u1');
    _hub.emit(DateTime.utc(2026, 10, 2, 8), 16.886, -24.988);
    await pump();
    c1.dispose(); // o sistema fechou a app

    final c2 = ProviderContainer();
    addTearDown(c2.dispose);
    c2.read(testTrackingProvider);
    await pump();

    final s = c2.read(testTrackingProvider);
    expect(s.isRecording, isTrue);
    expect(c2.read(testTrackingProvider.notifier).samples.length, 1);
    expect(_hub.demands.values, contains(LocationDemand.tracking));
  });

  test('sincronização envia o percurso finalizado e guarda as estatísticas do servidor', () async {
    final repo = TracksRepository(_db);
    await repo.create(uuid: 't1', projectUuid: 'p1', userUuid: 'u1');
    await repo.addPoint('t1', TrackPointsCompanion.insert(trackUuid: 't1', recordedAt: DateTime.utc(2026, 10, 2, 8), latitude: 16.886, longitude: -24.988, accuracy: const Value(5)));
    await repo.finish('t1', TrackStats.empty);

    final api = _TrackApi();
    await PushService(_db, api, deviceId: 'd').pushAll();

    expect(api.sent.single['uuid'], 't1');
    expect((api.sent.single['points'] as List).single['lat'], 16.886);
    final t = (await _db.select(_db.tracks).get()).single;
    expect(t.syncState, SyncState.synced);
    expect(t.distanceM, 1234.0, reason: 'o servidor é a fonte de verdade');
  });
}

class _TrackApi extends ApiClient {
  final sent = <Map<String, dynamic>>[];

  @override
  Future<Map<String, dynamic>> push({required String deviceId, required List<Map<String, dynamic>> records}) async =>
      {'results': []};

  @override
  Future<Map<String, dynamic>> pushTrack(Map<String, dynamic> track) async {
    sent.add(track);
    return {
      'uuid': track['uuid'],
      'status': 'created',
      'stats': {
        'distance_m': 1234.0, 'duration_s': 60, 'moving_s': 60, 'stopped_s': 0, 'stops': 0,
        'avg_speed_kmh': 74.0, 'avg_moving_speed_kmh': 74.0,
      },
    };
  }
}

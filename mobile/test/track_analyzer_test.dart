import 'dart:convert';
import 'dart:io';
import 'dart:math' as math;

import 'package:flutter_test/flutter_test.dart';
import 'package:geotrack/core/tracking/track_analyzer.dart';

/// Mesmos casos que backend/tests/Unit/TrackAnalyzerTest.php (docs/fixtures/tracks.json).
void main() {
  final cases = (jsonDecode(File('../docs/fixtures/tracks.json').readAsStringSync()) as List).cast<Map<String, dynamic>>();

  for (final c in cases) {
    test(c['name'], () {
      final points = [
        for (final p in (c['points'] as List).cast<Map<String, dynamic>>())
          TrackSample(
            t: DateTime.parse(p['t'] as String).millisecondsSinceEpoch ~/ 1000,
            lat: (p['lat'] as num).toDouble(),
            lng: (p['lng'] as num).toDouble(),
            acc: (p['acc'] as num?)?.toDouble(),
          ),
      ];
      final expect_ = (c['expect'] as Map).cast<String, dynamic>();
      final r = const TrackAnalyzer().analyze(points);

      expect(r.segments.map((s) => s.moving ? 'moving' : 'stopped').toList(), expect_['segments']);

      void inRange(String key, num value) {
        final range = (expect_[key] as List?)?.cast<num>();
        if (range == null) return;
        expect(value, greaterThanOrEqualTo(range[0]), reason: key);
        expect(value, lessThanOrEqualTo(range[1]), reason: key);
      }

      inRange('distance_m', r.distanceM);
      inRange('stopped_s', r.stoppedS);
      inRange('moving_s', r.movingS);
      inRange('avg_moving_speed_kmh', r.avgMovingSpeedKmh);
      if (expect_['stops'] != null) expect(r.stops, expect_['stops']);

      // invariantes
      expect(r.durationS, r.movingS + r.stoppedS);
      for (var i = 1; i < r.segments.length; i++) {
        expect(r.segments[i].start, r.segments[i - 1].end);
      }
      for (final s in r.segments.where((s) => s.stopped)) {
        expect(s.distanceM, 0);
        expect(s.lat, isNotNull);
      }
    });
  }

  test('segmentos sobrevivem a JSON (guardados no telemóvel)', () {
    const s = TrackSegmentResult(state: 'stopped', start: 10, end: 90, distanceM: 0, lat: 16.88, lng: -24.98);
    final back = TrackSegmentResult.fromJson(jsonDecode(jsonEncode(s.toJson())) as Map<String, dynamic>);
    expect(back.moving, isFalse);
    expect(back.durationS, 80);
    expect(back.lat, 16.88);
  });

  // Mesmo caso de backend/tests/Unit/TrackAnalyzerEventsTest.php: os números têm de ser iguais aos do PHP.
  test('pausas e descargas ficam fora das contas do circuito (igual ao servidor)', () {
    const t0 = 1791000000;
    final pts = <TrackSample>[];
    var lat = 32.8, lng = -17.04;
    void add(int from, int to, double dLat, double dLng) {
      for (var t = from; t <= to; t += 5) {
        pts.add(TrackSample(t: t0 + t, lat: lat, lng: lng, acc: 5));
        lat += dLat;
        lng += dLng;
      }
    }

    const walk = 6 / 111320;
    final drive = 25 / (111320 * math.cos(32.8 * math.pi / 180));
    add(0, 300, walk, 0);
    add(600, 900, walk, 0);
    add(905, 1200, 0, drive);
    add(1205, 1500, walk, 0);

    final r = const TrackAnalyzer().analyzeWithEvents(pts, const [
      TrackEventInput(type: 'pause', start: t0 + 300, end: t0 + 600, lat: 32.8, lng: -17.04),
      TrackEventInput(type: 'unload', start: t0 + 900, end: t0 + 1200, lat: 32.81, lng: -17.04),
    ]);

    expect(r.distanceM, 1018.8);
    expect(r.unloadDistanceM, 1440.0);
    expect([r.pauses, r.pauseS, r.unloads, r.unloadS, r.durationS], [1, 300, 1, 300, 880]);
    expect(r.segments.map((s) => s.state).toList(), ['moving', 'pause', 'moving', 'unload', 'moving']);
    expect(const TrackAnalyzer().analyzeWithEvents(pts, const []).distanceM, const TrackAnalyzer().analyze(pts).distanceM);
  });
}

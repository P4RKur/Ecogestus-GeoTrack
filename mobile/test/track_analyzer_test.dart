import 'dart:convert';
import 'dart:io';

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
      for (final s in r.segments.where((s) => !s.moving)) {
        expect(s.distanceM, 0);
        expect(s.lat, isNotNull);
      }
    });
  }

  test('segmentos sobrevivem a JSON (guardados no telemóvel)', () {
    const s = TrackSegmentResult(moving: false, start: 10, end: 90, distanceM: 0, lat: 16.88, lng: -24.98);
    final back = TrackSegmentResult.fromJson(jsonDecode(jsonEncode(s.toJson())) as Map<String, dynamic>);
    expect(back.moving, isFalse);
    expect(back.durationS, 80);
    expect(back.lat, 16.88);
  });
}

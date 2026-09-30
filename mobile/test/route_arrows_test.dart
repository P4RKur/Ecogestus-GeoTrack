import 'dart:convert';
import 'dart:io';

import 'package:flutter_test/flutter_test.dart';
import 'package:geotrack/core/tracking/route_arrows.dart';
import 'package:geotrack/core/tracking/track_analyzer.dart';

void main() {
  final cases = {
    for (final c in jsonDecode(File('../docs/fixtures/tracks.json').readAsStringSync()) as List)
      c['name'] as String: [
        for (final p in c['points'] as List)
          TrackSample(
            t: DateTime.parse(p['t'] as String).millisecondsSinceEpoch ~/ 1000,
            lat: (p['lat'] as num).toDouble(),
            lng: (p['lng'] as num).toDouble(),
            acc: (p['acc'] as num?)?.toDouble(),
          ),
      ],
  };

  List<RouteArrow> arrowsOf(String name) {
    final samples = cases[name]!;
    return RouteArrows.along(RouteArrows.movingRuns(samples, TrackAnalyzer().analyze(samples).segments));
  }

  test('a cada 50 m, no sentido da marcha (a pé para leste)', () {
    final stats = TrackAnalyzer().analyze(cases['a pé em linha reta']!);
    final arrows = arrowsOf('a pé em linha reta');
    expect(arrows.length, closeTo(stats.distanceM / RouteArrows.spacingM, 1.5));
    for (final a in arrows) {
      expect(a.bearing, closeTo(90, 15));
    }
  });

  test('nenhuma seta num percurso sem movimento', () {
    expect(arrowsOf('parado 10 min com oscilação'), isEmpty);
    expect(arrowsOf('percurso curto sem sair do sítio'), isEmpty);
  });

  test('rotas longas: no máximo maxArrows setas', () {
    final arrows = arrowsOf('de carro e paragem no fim'); // ≈ 6,6 km → 132 setas a 50 m
    expect(arrows.length, lessThanOrEqualTo(RouteArrows.maxArrows));
    expect(arrows.length, greaterThan(100));
  });
}

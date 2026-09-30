import 'dart:math' as math;

import 'package:latlong2/latlong.dart';

import 'track_analyzer.dart';

/// Seta de direção num ponto da rota. [bearing] em graus, a partir do norte, no sentido dos ponteiros.
class RouteArrow {
  const RouteArrow(this.point, this.bearing);

  final LatLng point;
  final double bearing;
}

/// Setas de direção ao longo de um percurso.
///
/// ATENÇÃO: espelho de backend/public/js/geotrack/route-arrows.js (painel).
/// - só nos troços EM MOVIMENTO (segmentos do [TrackAnalyzer]): nas paragens não há setas;
/// - uma seta a cada [spacingM] metros percorridos (no máximo [maxArrows] por percurso);
/// - a direção vem de pedaços com pelo menos [minSegmentM], para o tremor do GPS não a baralhar;
/// - no ecrã, só se mostram setas a pelo menos [minPx] píxeis umas das outras.
class RouteArrows {
  static const spacingM = 50.0;
  static const minSegmentM = 12.0;
  static const maxArrows = 400;
  static const endMarginM = 15.0;
  static const minPx = 45.0;

  static const _distance = Distance(calculator: Haversine());

  /// Pontos (com precisão aceitável) de cada troço em movimento.
  static List<List<LatLng>> movingRuns(List<TrackSample> samples, List<TrackSegmentResult> segments) {
    final ok = [for (final s in samples) if ((s.acc ?? 0) <= TrackAnalyzer.maxAccuracyM) s];
    return [
      for (final seg in segments)
        if (seg.moving) [for (final s in ok) if (s.t >= seg.start && s.t <= seg.end) LatLng(s.lat, s.lng)],
    ].where((run) => run.length > 1).toList();
  }

  static List<RouteArrow> along(List<List<LatLng>> runs) {
    final lines = [for (final r in runs) _simplify(r)].where((l) => l.length > 1).toList();
    final lengths = [for (final l in lines) _length(l)];
    final total = lengths.fold<double>(0, (a, b) => a + b);
    final spacing = math.max(spacingM, total / maxArrows);

    final out = <RouteArrow>[];
    var next = spacing; // distância (em movimento, desde o início) da próxima seta
    var before = 0.0; // distância dos troços anteriores
    for (var k = 0; k < lines.length; k++) {
      final pts = lines[k];
      var done = before;
      for (var i = 1; i < pts.length; i++) {
        final a = pts[i - 1], b = pts[i];
        final d = _distance(a, b);
        while (done + d >= next) {
          if (next <= before + lengths[k] - endMarginM) {
            final f = (next - done) / d;
            out.add(RouteArrow(
              LatLng(a.latitude + (b.latitude - a.latitude) * f, a.longitude + (b.longitude - a.longitude) * f),
              bearing(a, b),
            ));
          }
          next += spacing;
        }
        done += d;
      }
      before += lengths[k];
    }
    return out;
  }

  static double bearing(LatLng a, LatLng b) {
    const rad = math.pi / 180;
    final y = math.sin((b.longitude - a.longitude) * rad) * math.cos(b.latitude * rad);
    final x = math.cos(a.latitude * rad) * math.sin(b.latitude * rad) -
        math.sin(a.latitude * rad) * math.cos(b.latitude * rad) * math.cos((b.longitude - a.longitude) * rad);
    return (math.atan2(y, x) / rad + 360) % 360;
  }

  static List<LatLng> _simplify(List<LatLng> run) {
    final pts = <LatLng>[];
    for (final p in run) {
      if (pts.isEmpty || _distance(pts.last, p) >= minSegmentM) pts.add(p);
    }
    return pts;
  }

  static double _length(List<LatLng> pts) {
    var sum = 0.0;
    for (var i = 1; i < pts.length; i++) {
      sum += _distance(pts[i - 1], pts[i]);
    }
    return sum;
  }
}

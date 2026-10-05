import 'dart:math' as math;

/// Ponto GPS de um percurso. [t] em segundos (epoch).
class TrackSample {
  const TrackSample({required this.t, required this.lat, required this.lng, this.acc});

  final int t;
  final double lat;
  final double lng;
  final double? acc;
}

class TrackSegmentResult {
  const TrackSegmentResult({
    required this.moving,
    required this.start,
    required this.end,
    required this.distanceM,
    this.lat,
    this.lng,
  });

  final bool moving;
  final int start;
  final int end;
  final double distanceM;

  /// Paragens: posição média.
  final double? lat;
  final double? lng;

  int get durationS => end - start;

  Map<String, dynamic> toJson() => {
        'state': moving ? 'moving' : 'stopped',
        'start': start,
        'end': end,
        'duration_s': durationS,
        'distance_m': distanceM,
        'lat': lat,
        'lng': lng,
      };

  factory TrackSegmentResult.fromJson(Map<String, dynamic> j) => TrackSegmentResult(
        moving: j['state'] == 'moving',
        start: (j['start'] as num).toInt(),
        end: (j['end'] as num).toInt(),
        distanceM: (j['distance_m'] as num).toDouble(),
        lat: (j['lat'] as num?)?.toDouble(),
        lng: (j['lng'] as num?)?.toDouble(),
      );
}

class TrackStats {
  const TrackStats({
    required this.distanceM,
    required this.durationS,
    required this.movingS,
    required this.stoppedS,
    required this.segments,
    required this.pointsUsed,
  });

  static const empty = TrackStats(distanceM: 0, durationS: 0, movingS: 0, stoppedS: 0, segments: [], pointsUsed: 0);

  final double distanceM;
  final int durationS;
  final int movingS;
  final int stoppedS;
  final List<TrackSegmentResult> segments;
  final int pointsUsed;

  int get stops => segments.where((s) => !s.moving).length;
  double get avgSpeedKmh => durationS > 0 ? distanceM / durationS * 3.6 : 0;
  double get avgMovingSpeedKmh => movingS > 0 ? distanceM / movingS * 3.6 : 0;

  /// Estado no fim do percurso (o mais recente) — para "Parado desde 10:42".
  TrackSegmentResult? get current => segments.isEmpty ? null : segments.last;
}

/// Distância, tempos em movimento/parado e segmentos de um percurso.
///
/// ATENÇÃO: espelho de backend/app/Services/Tracks/TrackAnalyzer.php — ambos testados com
/// docs/fixtures/tracks.json; algoritmo em docs/PERCURSOS.md. Alterar um implica alterar o outro.
class TrackAnalyzer {
  const TrackAnalyzer();

  static const maxAccuracyM = 50.0;
  static const anchorMinM = 5.0;
  static const windowS = 30;
  static const minHistoryS = 20;
  static const minDisplacementM = 15.0;
  static const minSpeedMs = 0.5;
  static const minStopS = 60;
  static const minMoveBetweenStopsS = 30;

  /// Suavização: média ponderada (1/precisão²) dos pontos até [smoothHalfWindowS] antes e depois.
  static const smoothHalfWindowS = 10;

  /// Precisão mínima atribuída a um ponto suavizado.
  static const smoothMinAccuracyM = 3.0;

  TrackStats analyze(List<TrackSample> input) {
    final raw = [...input.where((x) => (x.acc ?? 0) <= maxAccuracyM)]..sort((a, b) => a.t.compareTo(b.t));
    final n = raw.length;
    if (n < 2) return TrackStats(distanceM: 0, durationS: 0, movingS: 0, stoppedS: 0, segments: const [], pointsUsed: n);

    // 0. suavização: tira o tremor do GPS (andar devagar com ±10–25 m passa a ser detetado)
    final p = _smooth(raw);

    // 1. distância entre âncoras (contra o tremor do GPS)
    final d = List<double>.filled(n, 0);
    var anchor = p[0];
    for (var i = 1; i < n; i++) {
      final dist = haversine(anchor, p[i]);
      if (dist > math.max(anchorMinM, anchor.acc ?? 0)) {
        d[i] = dist;
        anchor = p[i];
      }
    }

    // 2. estado de cada ponto (janela de windowS)
    final state = List<bool?>.filled(n, null); // true = em movimento
    var j = -1;
    for (var i = 1; i < n; i++) {
      while (j + 1 < i && p[j + 1].t <= p[i].t - windowS) {
        j++;
      }
      final int? ref = j >= 0 ? j : (p[i].t - p[0].t >= minHistoryS ? 0 : null);
      if (ref == null) continue;
      final disp = haversine(p[ref], p[i]);
      final dt = math.max(1, p[i].t - p[ref].t);
      final threshold = math.max(minDisplacementM, 2 * math.max(p[ref].acc ?? 0, p[i].acc ?? 0));
      state[i] = disp >= threshold && disp / dt >= minSpeedMs;
    }

    // estados por decidir herdam o seguinte (ou o anterior, no fim)
    bool? next;
    for (var i = n - 1; i >= 1; i--) {
      state[i] ??= next;
      next = state[i];
    }
    bool? prev;
    for (var i = 1; i < n; i++) {
      state[i] ??= prev ?? false;
      prev = state[i];
    }

    // 3. intervalos → segmentos
    var runs = <_Run>[
      for (var i = 1; i < n; i++) _Run(state[i]!, p[i - 1].t, p[i].t, d[i], [i]),
    ];
    runs = _coalesce(runs);

    // 4. limpeza: paragens curtas → movimento (só se o percurso tiver movimento: um percurso
    // curto sem sair do sítio é uma paragem); movimentos curtos entre paragens → paragem
    final hasMoving = runs.any((r) => r.moving);
    for (final r in runs) {
      if (hasMoving && !r.moving && r.end - r.start < minStopS) r.moving = true;
    }
    runs = _coalesce(runs);
    for (var k = 1; k < runs.length - 1; k++) {
      if (runs[k].moving &&
          runs[k].end - runs[k].start < minMoveBetweenStopsS &&
          !runs[k - 1].moving &&
          !runs[k + 1].moving) {
        runs[k].moving = false;
      }
    }
    runs = _coalesce(runs);

    // 5. segmentos finais
    final segments = [
      for (final r in runs)
        TrackSegmentResult(
          moving: r.moving,
          start: r.start,
          end: r.end,
          distanceM: r.moving ? _round(r.dist, 1) : 0,
          lat: r.moving ? null : _round(r.pts.map((i) => p[i].lat).reduce((a, b) => a + b) / r.pts.length, 7),
          lng: r.moving ? null : _round(r.pts.map((i) => p[i].lng).reduce((a, b) => a + b) / r.pts.length, 7),
        ),
    ];

    final moving = segments.where((s) => s.moving).fold(0, (a, s) => a + s.durationS);
    final stopped = segments.where((s) => !s.moving).fold(0, (a, s) => a + s.durationS);
    return TrackStats(
      distanceM: _round(segments.fold(0.0, (a, s) => a + s.distanceM), 1),
      durationS: moving + stopped,
      movingS: moving,
      stoppedS: stopped,
      segments: segments,
      pointsUsed: n,
    );
  }

  /// Espelho exato de TrackAnalyzer::smooth() no servidor.
  List<TrackSample> _smooth(List<TrackSample> p) {
    final n = p.length;
    final out = <TrackSample>[];
    var lo = 0;
    for (var i = 0; i < n; i++) {
      while (p[lo].t < p[i].t - smoothHalfWindowS) {
        lo++;
      }
      var sw = 0.0, sLat = 0.0, sLng = 0.0;
      for (var k = lo; k < n && p[k].t <= p[i].t + smoothHalfWindowS; k++) {
        final a = math.max(1.0, p[k].acc ?? 10.0);
        final w = 1.0 / (a * a);
        sw += w;
        sLat += w * p[k].lat;
        sLng += w * p[k].lng;
      }
      out.add(TrackSample(
        t: p[i].t,
        lat: sLat / sw,
        lng: sLng / sw,
        acc: math.max(smoothMinAccuracyM, math.max(0.5 * (p[i].acc ?? 0), 1.0 / math.sqrt(sw))),
      ));
    }
    return out;
  }

  List<_Run> _coalesce(List<_Run> runs) {
    final out = <_Run>[];
    for (final r in runs) {
      if (out.isNotEmpty && out.last.moving == r.moving) {
        out.last
          ..end = r.end
          ..dist += r.dist
          ..pts.addAll(r.pts);
      } else {
        out.add(_Run(r.moving, r.start, r.end, r.dist, [...r.pts]));
      }
    }
    return out;
  }

  static double _round(double v, int places) {
    final f = math.pow(10, places);
    return (v * f).round() / f;
  }

  static double haversine(TrackSample a, TrackSample b) {
    const r = 6371000.0;
    double rad(double deg) => deg * math.pi / 180;
    final dLat = rad(b.lat - a.lat);
    final dLng = rad(b.lng - a.lng);
    final h = math.pow(math.sin(dLat / 2), 2) + math.cos(rad(a.lat)) * math.cos(rad(b.lat)) * math.pow(math.sin(dLng / 2), 2);
    return 2 * r * math.asin(math.min(1, math.sqrt(h)));
  }
}

class _Run {
  _Run(this.moving, this.start, this.end, this.dist, this.pts);

  bool moving;
  final int start;
  int end;
  double dist;
  final List<int> pts;
}

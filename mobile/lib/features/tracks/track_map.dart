import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart' hide Path;

import '../../app/theme.dart';
import '../../core/tracking/route_arrows.dart';
import '../../core/tracking/track_analyzer.dart';
import '../../core/config.dart';
import '../../shared/widgets/my_location.dart';

/// Cores das pausas e descargas (iguais às do painel).
const kPauseColor = Color(0xFF2563EB);
const kUnloadColor = Color(0xFF7C3AED);

/// Rota de um percurso: linha, setas de direção, início, fim/posição atual e paragens; com pausas e
/// descargas, o circuito parte-se nelas, a descarga fica a roxo tracejado e a pausa marcada a azul.
class TrackMap extends StatelessWidget {
  const TrackMap({
    super.key,
    required this.points,
    required this.segments,
    this.samples = const [],
    this.events = const [],
    this.controller,
    this.live = false,
  });

  /// Pausas e descargas (uma a decorrer termina "agora").
  final List<TrackEventInput> events;

  final List<LatLng> points;
  final List<TrackSegmentResult> segments;

  /// Pontos com hora e precisão, para as setas de direção (só nos troços em movimento).
  final List<TrackSample> samples;
  final MapController? controller;

  /// Em direto: o fim da linha é "estou aqui".
  final bool live;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final center = points.isNotEmpty ? points.last : const LatLng(32.80, -17.04); // São Vicente (Madeira)
    final stops = segments.where((s) => s.stopped && s.lat != null);
    final arrows = RouteArrows.along(RouteArrows.movingRuns(samples, segments));
    final parts = _split();

    return FlutterMap(
      mapController: controller,
      options: MapOptions(
        initialCenter: center,
        initialZoom: 16,
        maxZoom: 19,
        initialCameraFit: !live && points.length > 1
            ? CameraFit.bounds(bounds: LatLngBounds.fromPoints(points), padding: const EdgeInsets.all(36), maxZoom: 18)
            : null,
        backgroundColor: scheme.surfaceContainerHighest,
        interactionOptions: const InteractionOptions(flags: InteractiveFlag.all & ~InteractiveFlag.rotate),
      ),
      children: [
        TileLayer(
          urlTemplate: AppConfig.tilesUrl,
          userAgentPackageName: 'com.ecogestus.geotrack',
          maxNativeZoom: 19,
        ),
        if (points.length > 1)
          PolylineLayer(polylines: [
            for (final line in parts.circuit)
              Polyline(points: line, strokeWidth: 6, color: AppTheme.brand, borderStrokeWidth: 2, borderColor: Colors.white),
            for (final line in parts.unloads)
              Polyline(
                points: line,
                strokeWidth: 5,
                color: kUnloadColor,
                pattern: StrokePattern.dashed(segments: const [12, 8]),
              ),
          ]),
        if (arrows.isNotEmpty) _ArrowLayer(arrows),
        CircleLayer(circles: [
          for (final s in stops)
            CircleMarker(
              point: LatLng(s.lat!, s.lng!),
              radius: 9,
              color: const Color(0xFFC8741E),
              borderColor: Colors.white,
              borderStrokeWidth: 2,
            ),
          if (points.isNotEmpty)
            CircleMarker(point: points.first, radius: 8, color: AppTheme.ok, borderColor: Colors.white, borderStrokeWidth: 3),
          // em direto, o fim da linha é o ponto azul "estou aqui" (MyLocationLayer)
          if (points.length > 1 && !live)
            CircleMarker(point: points.last, radius: 8, color: const Color(0xFF14231C), borderColor: Colors.white, borderStrokeWidth: 3),
        ]),
        const MyLocationLayer(),
        if (parts.pauses.isNotEmpty)
          MarkerLayer(markers: [
            for (final p in parts.pauses)
              Marker(
                point: p,
                width: 22,
                height: 22,
                child: Container(
                  decoration: BoxDecoration(
                    color: kPauseColor,
                    borderRadius: BorderRadius.circular(4),
                    border: Border.all(color: Colors.white, width: 2),
                  ),
                  alignment: Alignment.center,
                  child: const Text('II', style: TextStyle(color: Colors.white, fontSize: 9, fontWeight: FontWeight.w900)),
                ),
              ),
          ]),
        const SimpleAttributionWidget(source: Text(AppConfig.tilesAttribution)),
      ],
    );
  }

  /// Circuito (partido nas pausas e descargas), trajetos de descarga e locais das pausas.
  ({List<List<LatLng>> circuit, List<List<LatLng>> unloads, List<LatLng> pauses}) _split() {
    if (events.isEmpty || samples.isEmpty) return (circuit: [points], unloads: const [], pauses: const []);
    final circuit = <List<LatLng>>[];
    final unloads = <List<LatLng>>[];
    var piece = <LatLng>[];
    var i = 0;
    final sorted = [...events]..sort((a, b) => a.start.compareTo(b.start));
    for (final e in sorted) {
      for (; i < samples.length && samples[i].t < e.start; i++) {
        piece.add(LatLng(samples[i].lat, samples[i].lng));
      }
      if (piece.length > 1) circuit.add(piece);
      piece = [];
      final inside = <LatLng>[];
      for (; i < samples.length && samples[i].t <= e.end; i++) {
        inside.add(LatLng(samples[i].lat, samples[i].lng));
      }
      if (e.type == TrackEventInput.unload && inside.length > 1) unloads.add(inside);
    }
    for (; i < samples.length; i++) {
      piece.add(LatLng(samples[i].lat, samples[i].lng));
    }
    if (piece.length > 1) circuit.add(piece);
    final pauses = [
      for (final e in sorted)
        if (e.type == TrackEventInput.pause && e.lat != null && e.lng != null) LatLng(e.lat!, e.lng!),
    ];
    return (circuit: circuit, unloads: unloads, pauses: pauses);
  }
}

/// Setas de direção; ao afastar o mapa, só as que ficam a [RouteArrows.minPx] píxeis umas das outras.
class _ArrowLayer extends StatelessWidget {
  const _ArrowLayer(this.arrows);

  final List<RouteArrow> arrows;

  @override
  Widget build(BuildContext context) {
    final camera = MapCamera.of(context);
    final markers = <Marker>[];
    Offset? last;
    for (final a in arrows) {
      final px = camera.crs.latLngToOffset(a.point, camera.zoom);
      if (last != null && (px - last).distance < RouteArrows.minPx) continue;
      last = px;
      markers.add(Marker(
        point: a.point,
        width: 22,
        height: 22,
        child: IgnorePointer(
          child: Transform.rotate(angle: a.bearing * math.pi / 180, child: const CustomPaint(painter: _ArrowPainter())),
        ),
      ));
    }
    return MarkerLayer(markers: markers);
  }
}

/// Ponta de seta branca com contorno escuro, a apontar para cima (norte) antes de rodar.
class _ArrowPainter extends CustomPainter {
  const _ArrowPainter();

  @override
  void paint(Canvas canvas, Size size) {
    final k = size.width / 24;
    final path = Path()
      ..moveTo(12 * k, 3 * k)
      ..lineTo(20 * k, 20 * k)
      ..lineTo(12 * k, 15.5 * k)
      ..lineTo(4 * k, 20 * k)
      ..close();
    canvas.drawPath(path, Paint()..color = Colors.white);
    canvas.drawPath(
      path,
      Paint()
        ..color = const Color(0xFF14231C)
        ..style = PaintingStyle.stroke
        ..strokeWidth = 2 * k
        ..strokeJoin = StrokeJoin.round,
    );
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}

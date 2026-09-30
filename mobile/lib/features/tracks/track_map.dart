import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart';

import '../../app/theme.dart';
import '../../core/tracking/track_analyzer.dart';

/// Rota de um percurso: linha, início, fim/posição atual e paragens.
class TrackMap extends StatelessWidget {
  const TrackMap({
    super.key,
    required this.points,
    required this.segments,
    this.controller,
    this.live = false,
  });

  final List<LatLng> points;
  final List<TrackSegmentResult> segments;
  final MapController? controller;

  /// Em direto: o fim da linha é "estou aqui".
  final bool live;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final center = points.isNotEmpty ? points.last : const LatLng(16.886, -24.988);
    final stops = segments.where((s) => !s.moving && s.lat != null);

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
          urlTemplate: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
          userAgentPackageName: 'com.ecogestus.geotrack',
          maxNativeZoom: 19,
        ),
        if (points.length > 1)
          PolylineLayer(polylines: [
            Polyline(points: points, strokeWidth: 6, color: AppTheme.brand, borderStrokeWidth: 2, borderColor: Colors.white),
          ]),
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
          if (points.length > 1)
            CircleMarker(
              point: points.last,
              radius: live ? 10 : 8,
              color: live ? const Color(0xFF1565C0) : const Color(0xFF14231C),
              borderColor: Colors.white,
              borderStrokeWidth: 3,
            ),
        ]),
        const SimpleAttributionWidget(source: Text('© OpenStreetMap')),
      ],
    );
  }
}

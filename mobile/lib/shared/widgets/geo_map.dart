import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart';
import '../../core/config.dart';
import 'my_location.dart';

/// Mapa base. Sem Internet os mosaicos não carregam, mas os pontos continuam
/// visíveis sobre fundo neutro (mosaicos offline: Fase 2, ver ARQUITETURA §5).
///
/// Nota: os servidores da OpenStreetMap só permitem uso moderado; para produção
/// escolher um fornecedor de mosaicos (ver docs/ARQUITETURA.md §10).
class GeoMap extends StatelessWidget {
  const GeoMap({
    super.key,
    required this.center,
    this.zoom = 17,
    this.children = const [],
    this.onTap,
    this.controller,
    this.showMyLocation = true,
  });

  final LatLng center;
  final double zoom;
  final List<Widget> children;
  final void Function(LatLng)? onTap;
  final MapController? controller;

  /// Ponto azul com a posição atual do técnico.
  final bool showMyLocation;

  @override
  Widget build(BuildContext context) {
    return FlutterMap(
      mapController: controller,
      options: MapOptions(
        initialCenter: center,
        initialZoom: zoom,
        maxZoom: 19,
        backgroundColor: Theme.of(context).colorScheme.surfaceContainerHighest,
        onTap: onTap == null ? null : (_, p) => onTap!(p),
        interactionOptions: const InteractionOptions(flags: InteractiveFlag.all & ~InteractiveFlag.rotate),
      ),
      children: [
        TileLayer(
          urlTemplate: AppConfig.tilesUrl,
          userAgentPackageName: 'com.ecogestus.geotrack',
          maxNativeZoom: 19,
        ),
        if (showMyLocation) const MyLocationLayer(),
        ...children,
        const SimpleAttributionWidget(source: Text(AppConfig.tilesAttribution)),
      ],
    );
  }
}

class PinMarker extends StatelessWidget {
  const PinMarker({super.key, this.color, this.size = 44});

  final Color? color;
  final double size;

  @override
  Widget build(BuildContext context) => Icon(
        Icons.location_on,
        size: size,
        color: color ?? Theme.of(context).colorScheme.primary,
        shadows: const [Shadow(blurRadius: 4, color: Colors.black38)],
      );
}

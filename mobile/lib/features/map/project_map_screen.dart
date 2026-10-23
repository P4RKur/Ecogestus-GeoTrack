import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:latlong2/latlong.dart';

import '../../app/providers.dart';
import '../../app/theme.dart';
import '../../core/db/app_database.dart';
import '../../shared/widgets/geo_map.dart';
import '../../shared/widgets/my_location.dart';
import '../records/records_list_screen.dart';
import '../../core/config.dart';

/// Registos do projeto no mapa (só deste projeto). Os meus a verde, da equipa a cinzento,
/// por sincronizar a laranja; e o ponto azul com a posição atual do técnico.
class ProjectMapScreen extends ConsumerStatefulWidget {
  const ProjectMapScreen({super.key, required this.projectUuid});

  final String projectUuid;

  @override
  ConsumerState<ProjectMapScreen> createState() => _ProjectMapScreenState();
}

class _ProjectMapScreenState extends ConsumerState<ProjectMapScreen> {
  final _map = MapController();

  @override
  Widget build(BuildContext context) {
    final records = (ref.watch(recordsProvider(widget.projectUuid)).value ?? const <Record>[])
        .where((r) => r.latitude != null && r.longitude != null)
        .toList();

    final points = [for (final r in records) LatLng(r.latitude!, r.longitude!)];
    final here = ref.read(locationHubProvider).last;
    // sem registos: abre onde o técnico está (ou em São Vicente, Madeira)
    final center = points.isNotEmpty
        ? points.first
        : (here != null ? LatLng(here.latitude, here.longitude) : const LatLng(32.80, -17.04));

    return Stack(children: [
      FlutterMap(
        mapController: _map,
        options: MapOptions(
          initialCameraFit: points.length > 1
              ? CameraFit.bounds(bounds: LatLngBounds.fromPoints(points), padding: const EdgeInsets.all(48), maxZoom: 18)
              : null,
          initialCenter: center,
          initialZoom: points.isEmpty && here == null ? 13 : 17,
          maxZoom: 19,
          backgroundColor: Theme.of(context).colorScheme.surfaceContainerHighest,
          interactionOptions: const InteractionOptions(flags: InteractiveFlag.all & ~InteractiveFlag.rotate),
        ),
        children: [
          TileLayer(
            urlTemplate: AppConfig.tilesUrl,
            userAgentPackageName: 'com.ecogestus.geotrack',
            maxNativeZoom: 19,
          ),
          const MyLocationLayer(),
          MarkerLayer(markers: [
            for (final r in records)
              Marker(
                point: LatLng(r.latitude!, r.longitude!),
                width: 40,
                height: 40,
                alignment: Alignment.topCenter,
                child: GestureDetector(
                  onTap: () => _preview(context, r),
                  child: PinMarker(
                    size: 40,
                    color: r.syncState == SyncState.pending
                        ? AppTheme.warn
                        : (r.isMine ? AppTheme.brand : Colors.blueGrey),
                  ),
                ),
              ),
          ]),
          const SimpleAttributionWidget(source: Text(AppConfig.tilesAttribution)),
        ],
      ),
      if (records.isEmpty)
        Positioned(
          top: 12,
          left: 12,
          right: 12,
          child: Card(
            child: Padding(
              padding: const EdgeInsets.all(12),
              child: Text('Ainda não há registos com localização neste projeto.', textAlign: TextAlign.center),
            ),
          ),
        ),
      Positioned(right: 12, bottom: 24, child: MyLocationButton(controller: _map)),
    ]);
  }

  void _preview(BuildContext context, Record r) => showModalBottomSheet<void>(
        context: context,
        builder: (c) => SafeArea(
          child: ListTile(
            contentPadding: const EdgeInsets.all(20),
            title: Text(displayCode(r), style: const TextStyle(fontWeight: FontWeight.w700)),
            subtitle: Text('${recordTitle(r)} · ${r.userName}'),
            trailing: const Icon(Icons.chevron_right),
            onTap: () {
              Navigator.pop(c);
              context.push('/record/${r.uuid}');
            },
          ),
        ),
      );
}

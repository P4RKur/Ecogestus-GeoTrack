import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:latlong2/latlong.dart';

import '../../app/providers.dart';
import '../../app/theme.dart';
import '../../core/db/app_database.dart';
import '../../shared/widgets/geo_map.dart';
import '../records/records_list_screen.dart';
import '../../core/config.dart';

/// Registos do projeto no mapa (só deste projeto). Os meus a verde, da equipa a cinzento,
/// por sincronizar a laranja.
class ProjectMapScreen extends ConsumerWidget {
  const ProjectMapScreen({super.key, required this.projectUuid});

  final String projectUuid;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final records = (ref.watch(recordsProvider(projectUuid)).value ?? const <Record>[])
        .where((r) => r.latitude != null && r.longitude != null)
        .toList();

    if (records.isEmpty) {
      return const Center(
        child: Padding(
          padding: EdgeInsets.all(32),
          child: Text('Ainda não há registos com localização neste projeto.', textAlign: TextAlign.center),
        ),
      );
    }

    final points = [for (final r in records) LatLng(r.latitude!, r.longitude!)];
    final bounds = LatLngBounds.fromPoints(points);

    return FlutterMap(
      options: MapOptions(
        initialCameraFit: points.length == 1
            ? null
            : CameraFit.bounds(bounds: bounds, padding: const EdgeInsets.all(48), maxZoom: 18),
        initialCenter: points.first,
        initialZoom: 17,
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
    );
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

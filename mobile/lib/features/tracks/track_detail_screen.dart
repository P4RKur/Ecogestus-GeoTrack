import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:latlong2/latlong.dart';

import '../../app/providers.dart';
import '../../app/theme.dart';
import '../../core/db/app_database.dart';
import '../../core/db/tracks_repository.dart';
import '../../shared/layout.dart';
import 'track_format.dart';
import 'track_map.dart';

final _trackPointsProvider = FutureProvider.family<List<TrackPoint>, String>(
    (ref, uuid) => ref.watch(tracksRepositoryProvider).points(uuid));

/// Um percurso finalizado: rota, estatísticas e a cronologia movimento/paragem.
class TrackDetailScreen extends ConsumerWidget {
  const TrackDetailScreen({super.key, required this.trackUuid});

  final String trackUuid;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final track = ref.watch(trackProvider(trackUuid)).value;
    if (track == null) return const Scaffold(body: Center(child: CircularProgressIndicator()));

    final points = ref.watch(_trackPointsProvider(trackUuid)).value ?? const <TrackPoint>[];
    final segments = TracksRepository.segmentsOf(track);
    final t = Theme.of(context).textTheme;

    return Scaffold(
      appBar: AppBar(title: Text('Percurso · ${formatDay(track.startedAt)}')),
      body: ListView(padding: EdgeInsets.only(bottom: bottomScrollInset(context)), children: [
        SizedBox(
          height: 280,
          child: points.length < 2
              ? const Center(child: Text('Sem pontos GPS suficientes para desenhar a rota.'))
              : TrackMap(
                  points: [for (final p in points) LatLng(p.latitude, p.longitude)],
                  segments: segments,
                  samples: [for (final p in points) TracksRepository.sampleOf(p)],
                ),
        ),
        Padding(
          padding: const EdgeInsets.all(16),
          child: Wrap(spacing: 10, runSpacing: 10, children: [
            _Fact('Duração', formatDuration(track.durationS)),
            _Fact('Distância', formatDistance(track.distanceM)),
            _Fact('Velocidade média do percurso em movimento', formatSpeed(track.avgMovingSpeedKmh)),
            _Fact('Em movimento', formatDuration(track.movingS)),
            _Fact('Parado', '${formatDuration(track.stoppedS)} · ${track.stops} paragens'),
          ]),
        ),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16),
          child: Text(
            switch (track.syncState) {
              SyncState.synced => '☁ Enviado para o servidor',
              SyncState.error => 'Recusado pelo servidor: ${track.syncError ?? ''}',
              _ => 'Por sincronizar — é enviado quando houver rede',
            },
            style: TextStyle(color: track.syncState == SyncState.error ? AppTheme.danger : null),
          ),
        ),
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 24, 16, 6),
          child: Text('MOVIMENTO E PARAGENS', style: t.labelLarge?.copyWith(fontWeight: FontWeight.w700, letterSpacing: .8)),
        ),
        for (final s in segments)
          ListTile(
            dense: true,
            leading: Icon(s.moving ? Icons.directions_walk : Icons.pause_circle_outline,
                color: s.moving ? AppTheme.ok : const Color(0xFFC8741E)),
            title: Text(s.moving ? 'Em movimento' : 'Parado', style: const TextStyle(fontWeight: FontWeight.w700)),
            subtitle: Text(
              '${formatTime(DateTime.fromMillisecondsSinceEpoch(s.start * 1000))}–'
              '${formatTime(DateTime.fromMillisecondsSinceEpoch(s.end * 1000))} · ${formatDuration(s.durationS)}'
              '${s.moving ? ' · ${formatDistance(s.distanceM)}' : ''}',
            ),
          ),
      ]),
    );
  }
}

class _Fact extends StatelessWidget {
  const _Fact(this.label, this.value);

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return SizedBox(
      width: (MediaQuery.sizeOf(context).width - 42) / 2,
      child: Card(
        child: Padding(
          padding: const EdgeInsets.all(12),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(label, style: t.bodySmall),
            Text(value, style: t.titleMedium?.copyWith(fontWeight: FontWeight.w700)),
          ]),
        ),
      ),
    );
  }
}

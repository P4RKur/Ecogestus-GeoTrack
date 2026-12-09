import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:latlong2/latlong.dart';

import '../../app/providers.dart';
import '../../app/theme.dart';
import '../../core/db/app_database.dart';
import '../../core/db/tracks_repository.dart';
import '../../core/forms/form_schema.dart';
import '../../core/tracking/track_analyzer.dart';
import '../../shared/layout.dart';
import 'track_format.dart';
import 'track_map.dart';

final _trackPointsProvider = FutureProvider.family<List<TrackPoint>, String>(
    (ref, uuid) => ref.watch(tracksRepositoryProvider).points(uuid));

final _trackEventsProvider = FutureProvider.family<List<TrackEvent>, String>(
    (ref, uuid) => ref.watch(tracksRepositoryProvider).events(uuid));

/// Formulário com que o percurso foi iniciado (pelo uuid da versão: as versões do registo e do percurso
/// numeram-se à parte).
final _trackFormProvider = FutureProvider.family<FormSchema?, String>((ref, formUuid) async {
  final db = ref.watch(databaseProvider);
  final form = await (db.select(db.formVersions)..where((f) => f.uuid.equals(formUuid))).getSingleOrNull();
  return form == null ? null : FormSchema.fromJson(decodeJson(form.schemaJson));
});

/// Um percurso finalizado: rota, estatísticas, respostas ao formulário do percurso e a cronologia
/// movimento / paragem / pausa / descarga.
class TrackDetailScreen extends ConsumerWidget {
  const TrackDetailScreen({super.key, required this.trackUuid});

  final String trackUuid;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final track = ref.watch(trackProvider(trackUuid)).value;
    if (track == null) return const Scaffold(body: Center(child: CircularProgressIndicator()));

    final points = ref.watch(_trackPointsProvider(trackUuid)).value ?? const <TrackPoint>[];
    final events = ref.watch(_trackEventsProvider(trackUuid)).value ?? const <TrackEvent>[];
    final segments = TracksRepository.segmentsOf(track);
    final schema = track.formVersionUuid == null ? null : ref.watch(_trackFormProvider(track.formVersionUuid!)).value;
    final answers = track.formDataJson == null ? null : decodeJson(track.formDataJson!);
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
                  events: [for (final e in events) TracksRepository.eventInputOf(e, now: track.endedAt)],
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
            if (track.pauses > 0) _Fact('Pausas', '${track.pauses} · ${formatDuration(track.pauseS)}'),
            if (track.unloads > 0)
              _Fact('Descargas', '${track.unloads} · ${formatDuration(track.unloadS)} · ${formatDistance(track.unloadDistanceM)}'),
          ]),
        ),
        if (answers != null && answers.isNotEmpty) ...[
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 6),
            child: Text('FORMULÁRIO DO PERCURSO', style: t.labelLarge?.copyWith(fontWeight: FontWeight.w700, letterSpacing: .8)),
          ),
          for (final f in schema?.fields ?? const <FormFieldDef>[])
            if (answers.containsKey(f.key))
              ListTile(dense: true, title: Text(f.label), subtitle: Text(_answer(f, answers[f.key]))),
          if (schema == null)
            for (final e in answers.entries) ListTile(dense: true, title: Text(e.key), subtitle: Text('${e.value}')),
        ],
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16),
          child: Text(
            switch (track.syncState) {
              SyncState.synced => '☁ Enviado para o servidor',
              SyncState.error => 'Recusado pelo servidor: ${track.syncError ?? ''}',
              _ => 'Por sincronizar — é enviado quando houver rede',
            },
            style: TextStyle(color: track.syncState == SyncState.error ? Theme.of(context).colorScheme.error : null),
          ),
        ),
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 24, 16, 6),
          child: Text(
            track.pauses > 0 || track.unloads > 0 ? 'MOVIMENTO, PARAGENS, PAUSAS E DESCARGAS' : 'MOVIMENTO E PARAGENS',
            style: t.labelLarge?.copyWith(fontWeight: FontWeight.w700, letterSpacing: .8),
          ),
        ),
        for (final s in segments)
          ListTile(
            dense: true,
            leading: Icon(_icon(s), color: _color(s)),
            title: Text(_label(s), style: const TextStyle(fontWeight: FontWeight.w700)),
            subtitle: Text(
              '${formatTime(DateTime.fromMillisecondsSinceEpoch(s.start * 1000))}–'
              '${formatTime(DateTime.fromMillisecondsSinceEpoch(s.end * 1000))} · ${formatDuration(s.durationS)}'
              '${s.moving || s.isUnload ? ' · ${formatDistance(s.distanceM)}' : ''}',
            ),
          ),
        if (track.pauses > 0 || track.unloads > 0)
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 4, 16, 0),
            child: Text(
              'As pausas e as descargas não entram nas contas do circuito (distância, tempos e velocidades).',
              style: t.bodySmall,
            ),
          ),
      ]),
    );
  }

  static String _label(TrackSegmentResult s) => switch (s.state) {
        'moving' => 'Em movimento',
        'stopped' => 'Parado',
        'pause' => 'Pausa',
        'unload' => 'Descarga',
        _ => s.state,
      };

  static IconData _icon(TrackSegmentResult s) => switch (s.state) {
        'moving' => Icons.directions_walk,
        'pause' => Icons.pause_circle,
        'unload' => Icons.local_shipping,
        _ => Icons.pause_circle_outline,
      };

  static Color _color(TrackSegmentResult s) => switch (s.state) {
        'moving' => AppTheme.ok,
        'pause' => kPauseColor,
        'unload' => kUnloadColor,
        _ => const Color(0xFFC8741E),
      };

  static String _answer(FormFieldDef f, Object? v) {
    String label(Object? x) => f.options.where((o) => o.value == x).firstOrNull?.label ?? '$x';
    return switch (v) {
      null => '—',
      bool b => b ? 'Sim' : 'Não',
      List l => l.map(label).join(', '),
      _ => f.options.isEmpty ? '$v' : label(v),
    };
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

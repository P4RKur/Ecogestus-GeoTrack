import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:latlong2/latlong.dart';

import '../../app/providers.dart';
import '../../app/theme.dart';
import '../../core/auth/permissions.dart';
import '../../core/db/app_database.dart';
import '../../core/db/tracks_repository.dart';
import '../../core/forms/form_schema.dart';
import '../../core/tracking/track_analyzer.dart';
import '../../core/tracking/tracking_controller.dart';
import '../../shared/widgets/my_location.dart';
import 'track_form_screen.dart';
import 'track_format.dart';
import 'track_map.dart';

/// Separador "Percurso": iniciar / acompanhar / finalizar, e histórico do projeto.
class TracksScreen extends ConsumerWidget {
  const TracksScreen({super.key, required this.projectUuid});

  final String projectUuid;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tracking = ref.watch(trackingProvider);
    final active = tracking.track;

    if (active != null && active.projectUuid == projectUuid) {
      return _LivePanel(state: tracking);
    }

    final history = ref.watch(projectTracksProvider(projectUuid)).value ?? const <Track>[];

    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        if (active != null) _OtherProjectNotice(active: active) else _StartPanel(projectUuid: projectUuid),
        const SizedBox(height: 28),
        Text('PERCURSOS ANTERIORES',
            style: Theme.of(context).textTheme.labelLarge?.copyWith(fontWeight: FontWeight.w700, letterSpacing: .8)),
        const SizedBox(height: 8),
        if (history.isEmpty)
          const Padding(padding: EdgeInsets.symmetric(vertical: 24), child: Text('Ainda não há percursos neste projeto.'))
        else
          for (final t in history)
            Card(
              margin: const EdgeInsets.only(bottom: 10),
              child: ListTile(
                contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
                leading: Container(
                  padding: const EdgeInsets.all(9),
                  decoration: BoxDecoration(
                    color: Theme.of(context).colorScheme.primaryContainer,
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Icon(Icons.route, color: Theme.of(context).colorScheme.onPrimaryContainer),
                ),
                title: Text(formatDay(t.startedAt), style: const TextStyle(fontWeight: FontWeight.w700)),
                subtitle: Text('${formatDuration(t.durationS)} · ${formatDistance(t.distanceM)} · ${formatSpeed(t.avgMovingSpeedKmh)} em movimento'),
                trailing: Icon(
                  switch (t.syncState) {
                    SyncState.synced => Icons.cloud_done_outlined,
                    SyncState.error => Icons.error_outline,
                    _ => Icons.schedule,
                  },
                  color: switch (t.syncState) {
                    SyncState.synced => AppTheme.ok,
                    SyncState.error => AppTheme.danger,
                    _ => AppTheme.warn,
                  },
                ),
                onTap: () => context.push('/track/${t.uuid}'),
              ),
            ),
      ],
    );
  }
}

class _StartPanel extends ConsumerWidget {
  const _StartPanel({required this.projectUuid});

  final String projectUuid;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final project = ref.watch(projectProvider(projectUuid)).value;
    final tracking = ref.watch(trackingProvider);
    final canStart = project != null && project.canCollect && !tracking.busy;
    final t = Theme.of(context).textTheme;

    Future<void> start() async {
      final user = ref.read(authProvider).value!.user;

      // Começa logo a gravar; as perguntas do percurso (se houver) fazem-se ao finalizar.
      final error = await ref.read(trackingProvider.notifier).start(projectUuid: projectUuid, userUuid: user.uuid);
      if (error != null && context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(error)));
      }
    }

    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      Text('Registar o percurso', style: t.titleLarge?.copyWith(fontWeight: FontWeight.w700)),
      const SizedBox(height: 6),
      Text(
        'Grava a rota, o tempo, a distância e as paragens. Continua a gravar com o ecrã desligado e enquanto faz registos. '
        'Durante o percurso pode marcar pausas e descargas, que ficam fora das contas do circuito. '
        '${project?.trackFormVersionUuid != null ? 'Ao finalizar, responde às perguntas do percurso. ' : ''}'
        'Funciona sem Internet.',
        style: t.bodyMedium,
      ),
      const SizedBox(height: 20),
      SizedBox(
        height: 96,
        child: FilledButton.icon(
          onPressed: canStart ? start : null,
          icon: tracking.busy
              ? const SizedBox.square(dimension: 24, child: CircularProgressIndicator(strokeWidth: 2.5))
              : const Icon(Icons.play_arrow_rounded, size: 36),
          label: const Text('INICIAR PERCURSO', style: TextStyle(fontSize: 20)),
        ),
      ),
      if (project != null && !project.canCollect) ...[
        const SizedBox(height: 8),
        Text('Este projeto não está a aceitar novos percursos.', textAlign: TextAlign.center, style: t.bodySmall),
      ],
    ]);
  }
}

class _OtherProjectNotice extends ConsumerWidget {
  const _OtherProjectNotice({required this.active});

  final Track active;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final other = ref.watch(projectProvider(active.projectUuid)).value;
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          const Row(children: [
            Icon(Icons.fiber_manual_record, color: AppTheme.danger, size: 18),
            SizedBox(width: 8),
            Text('Já tem um percurso em curso', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 17)),
          ]),
          const SizedBox(height: 8),
          Text('No projeto ${other?.name ?? '…'}. Só é possível gravar um percurso de cada vez.'),
          const SizedBox(height: 14),
          OutlinedButton(
            onPressed: () => context.go('/projects/${active.projectUuid}/percurso'),
            child: const Text('Ir para esse percurso'),
          ),
        ]),
      ),
    );
  }
}

/// Percurso a gravar: mapa em direto, cronómetro, distância, velocidade e estado.
class _LivePanel extends ConsumerStatefulWidget {
  const _LivePanel({required this.state});

  final TrackingState state;

  @override
  ConsumerState<_LivePanel> createState() => _LivePanelState();
}

class _LivePanelState extends ConsumerState<_LivePanel> {
  final _map = MapController();
  Timer? _ticker;
  bool _follow = true;
  int _lastCount = 0;

  @override
  void initState() {
    super.initState();
    _ticker = Timer.periodic(const Duration(seconds: 1), (_) => setState(() {}));
  }

  @override
  void dispose() {
    _ticker?.cancel();
    super.dispose();
  }

  Future<void> _startEvent(String type) async {
    final error = await ref.read(trackingProvider.notifier).startEvent(type);
    if (error != null && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(error)));
    }
  }

  Future<void> _finish() async {
    final track = widget.state.track;
    if (track == null) return;

    // Perguntas do percurso (se o projeto as tiver e ainda não estiverem respondidas — percursos iniciados
    // na versão anterior da app já as têm do início).
    FormSchema? schema;
    FormVersion? form;
    if (track.formDataJson == null) {
      form = await ref.read(databaseProvider).currentTrackForm(track.projectUuid);
      final s = form == null ? null : FormSchema.fromJson(decodeJson(form.schemaJson));
      if (s != null && s.fields.isNotEmpty) schema = s;
    }
    if (!mounted) return;

    final note = widget.state.isPaused
        ? 'A pausa termina agora. '
        : widget.state.isUnloading
            ? 'A descarga termina agora. '
            : '';

    TrackFormResult? answers;
    if (schema != null) {
      // O ecrã das perguntas é a confirmação: só fecha com as obrigatórias respondidas;
      // ao voltar atrás o percurso continua a gravar.
      answers = await Navigator.of(context).push<TrackFormResult>(MaterialPageRoute(
        builder: (_) => TrackFormScreen(schema: schema!, version: form!.version, uuid: form.uuid, note: note),
      ));
      if (answers == null) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
            content: Text('O percurso continua a gravar. Para finalizar, responda às perguntas obrigatórias.'),
          ));
        }
        return;
      }
    } else {
      final ok = await showDialog<bool>(
        context: context,
        builder: (c) => AlertDialog(
          title: const Text('Finalizar o percurso?'),
          content: Text('${note}O percurso fica guardado no telemóvel e é enviado para o servidor quando houver rede.'),
          actions: [
            TextButton(onPressed: () => Navigator.pop(c, false), child: const Text('Continuar a gravar')),
            FilledButton(onPressed: () => Navigator.pop(c, true), child: const Text('Finalizar')),
          ],
        ),
      );
      if (ok != true) return;
    }
    await ref.read(trackingProvider.notifier).finish(
          formVersion: answers?.version,
          formVersionUuid: answers?.uuid,
          formData: answers?.data,
        );
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Percurso guardado.'), duration: Duration(seconds: 3)),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final s = widget.state;
    final stats = s.stats;
    final controller = ref.read(trackingProvider.notifier);
    final samples = controller.samples;
    final events = [for (final e in controller.events) TracksRepository.eventInputOf(e)];
    final event = s.event;
    final points = [for (final p in samples) LatLng(p.lat, p.lng)];
    final elapsed = DateTime.now().difference(s.track!.startedAt);
    final current = stats.current;

    // Segue a posição atual enquanto o técnico não mexer no mapa.
    if (_follow && points.isNotEmpty && points.length != _lastCount) {
      _lastCount = points.length;
      WidgetsBinding.instance.addPostFrameCallback((_) {
        try {
          _map.move(points.last, _map.camera.zoom);
        } catch (_) {}
      });
    }

    final status = s.isPaused
        ? 'Em pausa'
        : s.isUnloading
            ? 'Em descarga'
            : current == null || current.isPause || current.isUnload
                ? 'A aguardar GPS…'
                : current.moving
                    ? 'Em movimento'
                    : 'Parado desde ${formatTime(DateTime.fromMillisecondsSinceEpoch(current.start * 1000))}';

    return Column(children: [
      Expanded(
        child: Stack(children: [
          Listener(
            onPointerDown: (_) => _follow = false,
            child: TrackMap(
              points: points,
              segments: stats.segments,
              samples: samples,
              events: events,
              controller: _map,
              live: true,
            ),
          ),
          Positioned(
            top: 12,
            left: 12,
            child: Material(
              color: Colors.black.withValues(alpha: .65),
              borderRadius: BorderRadius.circular(20),
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                child: Row(mainAxisSize: MainAxisSize.min, children: [
                  const Icon(Icons.fiber_manual_record, color: Color(0xFFFF5252), size: 14),
                  const SizedBox(width: 6),
                  Text(
                    s.isPaused
                        ? 'Em pausa · GPS desligado'
                        : s.lastAccuracy == null
                            ? 'A gravar · a procurar GPS'
                            : '${s.isUnloading ? 'Descarga' : 'A gravar'} · GPS ±${s.lastAccuracy!.toStringAsFixed(0)} m',
                    style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w600),
                  ),
                ]),
              ),
            ),
          ),
          // centra no ponto azul e volta a seguir a posição
          if (!_follow)
            Positioned(
              right: 12,
              bottom: 12,
              child: MyLocationButton(
                controller: _map,
                onCentered: () => setState(() {
                  _follow = true;
                  _lastCount = 0;
                }),
              ),
            ),
        ]),
      ),
      Padding(
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 0),
        child: Column(children: [
          Row(children: [
            _Stat(label: 'Tempo', value: formatClock(elapsed)),
            const SizedBox(width: 10),
            _Stat(label: 'Distância', value: formatDistance(stats.distanceM)),
          ]),
          const SizedBox(height: 10),
          Row(children: [
            _Stat(label: 'Velocidade média do percurso em movimento', value: formatSpeed(stats.avgMovingSpeedKmh)),
            const SizedBox(width: 10),
            _Stat(label: 'Estado', value: status, small: true),
          ]),
          if (stats.pauses > 0 || stats.unloads > 0) ...[
            const SizedBox(height: 6),
            Text(
              [
                if (stats.pauses > 0) '${stats.pauses} pausa(s) · ${formatDuration(stats.pauseS)}',
                if (stats.unloads > 0)
                  '${stats.unloads} descarga(s) · ${formatDuration(stats.unloadS)} · ${formatDistance(stats.unloadDistanceM)}',
              ].join('   ·   '),
              style: Theme.of(context).textTheme.bodySmall,
            ),
          ],
        ]),
      ),
      // Pausa / descarga a decorrer: faixa com a hora e o botão para terminar
      if (event != null)
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
          child: Material(
            color: (s.isPaused ? kPauseColor : kUnloadColor).withValues(alpha: .12),
            borderRadius: BorderRadius.circular(14),
            child: Padding(
              padding: const EdgeInsets.fromLTRB(14, 10, 10, 10),
              child: Row(children: [
                Icon(s.isPaused ? Icons.pause_circle : Icons.local_shipping, color: s.isPaused ? kPauseColor : kUnloadColor, size: 30),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Text(s.isPaused ? 'Em pausa' : 'Em descarga', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16)),
                    Text(
                      'Desde as ${formatTime(event.startedAt)} · ${formatClock(DateTime.now().difference(event.startedAt))}',
                      style: Theme.of(context).textTheme.bodySmall,
                    ),
                  ]),
                ),
                FilledButton(
                  style: FilledButton.styleFrom(
                    backgroundColor: s.isPaused ? kPauseColor : kUnloadColor,
                    minimumSize: const Size(0, 52),
                  ),
                  onPressed: s.busy ? null : () => ref.read(trackingProvider.notifier).endEvent(),
                  child: Text(s.isPaused ? 'TERMINAR PAUSA' : 'TERMINAR DESCARGA', style: const TextStyle(fontWeight: FontWeight.w800)),
                ),
              ]),
            ),
          ),
        )
      else
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
          child: Row(children: [
            Expanded(
              child: OutlinedButton.icon(
                style: OutlinedButton.styleFrom(
                  minimumSize: const Size(0, 52),
                  foregroundColor: kPauseColor,
                  side: const BorderSide(color: kPauseColor, width: 1.5),
                ),
                onPressed: s.busy ? null : () => _startEvent(TrackEventInput.pause),
                icon: const Icon(Icons.pause_rounded),
                label: const Text('PAUSA', style: TextStyle(fontWeight: FontWeight.w800)),
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: OutlinedButton.icon(
                style: OutlinedButton.styleFrom(
                  minimumSize: const Size(0, 52),
                  foregroundColor: kUnloadColor,
                  side: const BorderSide(color: kUnloadColor, width: 1.5),
                ),
                onPressed: s.busy ? null : () => _startEvent(TrackEventInput.unload),
                icon: const Icon(Icons.local_shipping_outlined),
                label: const Text('DESCARGA', style: TextStyle(fontWeight: FontWeight.w800)),
              ),
            ),
          ]),
        ),
      SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 14, 16, 12),
          child: SizedBox(
            width: double.infinity,
            height: 60,
            child: FilledButton.icon(
              style: FilledButton.styleFrom(backgroundColor: AppTheme.danger),
              onPressed: s.busy ? null : _finish,
              icon: const Icon(Icons.stop_rounded, size: 30),
              label: const Text('FINALIZAR PERCURSO', style: TextStyle(fontSize: 18)),
            ),
          ),
        ),
      ),
    ]);
  }
}

class _Stat extends StatelessWidget {
  const _Stat({required this.label, required this.value, this.small = false});

  final String label;
  final String value;
  final bool small;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return Expanded(
      child: Card(
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(label, style: t.bodySmall),
            const SizedBox(height: 2),
            Text(value,
                maxLines: 2,
                style: (small ? t.titleMedium : t.titleLarge)?.copyWith(fontWeight: FontWeight.w700)),
          ]),
        ),
      ),
    );
  }
}

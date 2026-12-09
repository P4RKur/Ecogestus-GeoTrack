import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';

import '../../app/providers.dart';
import '../../app/theme.dart';
import '../../shared/layout.dart';
import 'problems_section.dart';

class SyncScreen extends ConsumerWidget {
  const SyncScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final status = ref.watch(syncProvider);
    final pendingRecords = ref.watch(pendingCountProvider(null)).value ?? 0;
    final pendingPhotos = ref.watch(pendingPhotosCountProvider).value ?? 0;
    final pendingTracks = ref.watch(pendingTracksCountProvider).value ?? 0;
    final running = status.phase == SyncPhase.running;
    final allDone = pendingRecords == 0 && pendingPhotos == 0 && pendingTracks == 0;
    final t = Theme.of(context).textTheme;
    final last = status.lastSuccess;
    final p = status.progress;

    final title = running
        ? switch (status.stage) {
            SyncStage.records => 'A enviar registos…',
            SyncStage.photos => 'A enviar fotografias…',
            SyncStage.tracks => 'A enviar percursos…',
            _ => 'A receber atualizações…',
          }
        : (allDone ? 'Tudo sincronizado' : 'Por sincronizar');

    return Scaffold(
      appBar: AppBar(title: const Text('Sincronização')),
      body: ListView(
        padding: EdgeInsets.fromLTRB(24, 24, 24, bottomScrollInset(context, 24)),
        children: [
          Icon(
            running ? Icons.cloud_sync_outlined : (allDone ? Icons.cloud_done_outlined : Icons.cloud_upload_outlined),
            size: 72,
            color: allDone && !running ? AppTheme.ok : AppTheme.warn,
          ),
          const SizedBox(height: 16),
          Text(title, textAlign: TextAlign.center, style: t.titleLarge?.copyWith(fontWeight: FontWeight.w700)),
          const SizedBox(height: 12),
          Row(mainAxisAlignment: MainAxisAlignment.center, children: [
            _Count(value: running && p.recordsTotal > 0 ? '${p.recordsDone}/${p.recordsTotal}' : '$pendingRecords', label: 'registos'),
            const SizedBox(width: 32),
            _Count(value: running && p.photosTotal > 0 ? '${p.photosDone}/${p.photosTotal}' : '$pendingPhotos', label: 'fotografias'),
            if (pendingTracks > 0 || p.tracksTotal > 0) ...[
              const SizedBox(width: 32),
              _Count(value: running && p.tracksTotal > 0 ? '${p.tracksDone}/${p.tracksTotal}' : '$pendingTracks', label: 'percursos'),
            ],
          ]),
          if (running) ...[
            const SizedBox(height: 16),
            ClipRRect(
              borderRadius: BorderRadius.circular(6),
              child: LinearProgressIndicator(
                minHeight: 10,
                value: status.stage == SyncStage.download ? null : p.fraction,
              ),
            ),
          ],
          const SizedBox(height: 12),
          Text(
            last == null
                ? 'Ainda não sincronizou nesta sessão.'
                : '✓ Última sincronização: ${DateFormat('d MMM, HH:mm', 'pt_PT').format(last)}',
            textAlign: TextAlign.center,
          ),
          if (status.phase == SyncPhase.failed && status.message != null) ...[
            const SizedBox(height: 12),
            Text(status.message!, textAlign: TextAlign.center, style: TextStyle(color: Theme.of(context).colorScheme.error)),
          ],
          const SizedBox(height: 28),
          FilledButton.icon(
            onPressed: running ? null : () => ref.read(syncProvider.notifier).syncNow(retryErrors: true),
            icon: const Icon(Icons.sync),
            label: const Text('SINCRONIZAR AGORA'),
          ),
          const SizedBox(height: 16),
          Text(
            'A sincronização é automática sempre que houver Internet. Pode continuar a trabalhar sem rede.',
            textAlign: TextAlign.center,
            style: t.bodySmall,
          ),
          // registos, fotografias e percursos que não seguem sozinhos: tentar de novo ou descartar (com cópia)
          const ProblemsSection(),
        ],
      ),
    );
  }
}

class _Count extends StatelessWidget {
  const _Count({required this.value, required this.label});

  final String value;
  final String label;

  @override
  Widget build(BuildContext context) => Column(children: [
        Text(value, style: Theme.of(context).textTheme.headlineSmall?.copyWith(fontWeight: FontWeight.w700)),
        Text(label),
      ]);
}

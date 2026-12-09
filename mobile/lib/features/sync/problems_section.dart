import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';

import '../../app/providers.dart';
import '../../app/theme.dart';
import '../../core/db/app_database.dart';
import '../../core/media/photo_storage.dart';
import '../../core/sync/problems_repository.dart';
import '../records/records_list_screen.dart';

final problemsRepositoryProvider = Provider((ref) => ProblemsRepository(ref.watch(databaseProvider)));

final _photoProblemsProvider = StreamProvider<List<Photo>>((ref) => ref
    .watch(databaseProvider)
    .watchUnsentPhotos()
    .map((all) => all.where((p) => p.uploadError != null || !PhotoStorage.file(p.localPath!).existsSync()).toList()));

final _trackProblemsProvider = StreamProvider<List<Track>>((ref) => ref.watch(databaseProvider).watchTrackProblems());

/// "Precisam de atenção": registos, fotografias e percursos que não sincronizam sozinhos.
/// Cada um pode ser tentado de novo ou descartado (com cópia guardada no telemóvel — ProblemsRepository).
class ProblemsSection extends ConsumerWidget {
  const ProblemsSection({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final records = ref.watch(syncProblemsProvider).value ?? const <Record>[];
    final photos = ref.watch(_photoProblemsProvider).value ?? const <Photo>[];
    final tracks = ref.watch(_trackProblemsProvider).value ?? const <Track>[];
    if (records.isEmpty && photos.isEmpty && tracks.isEmpty) return const SizedBox.shrink();

    final repo = ref.read(problemsRepositoryProvider);
    final t = Theme.of(context).textTheme;

    Future<void> retry(Future<void> Function() action) async {
      await action();
      await ref.read(syncProvider.notifier).syncNow(retryErrors: true);
    }

    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      const SizedBox(height: 32),
      Text('PRECISAM DE ATENÇÃO', style: t.labelLarge?.copyWith(fontWeight: FontWeight.w700)),
      const SizedBox(height: 4),
      Text('Não seguem sozinhos. Tente de novo ou descarte — ao descartar fica uma cópia no telemóvel.',
          style: t.bodySmall),
      const SizedBox(height: 8),
      for (final r in records)
        _ProblemCard(
          icon: r.syncState == SyncState.error ? Icons.error_outline : Icons.rate_review_outlined,
          color: r.syncState == SyncState.error ? AppTheme.danger : AppTheme.warn,
          title: displayCode(r),
          subtitle: r.syncState == SyncState.error
              ? (r.syncError ?? 'Recusado pelo servidor')
              : 'Alterado por outra pessoa — em revisão pelo administrador.',
          onOpen: () => context.push('/record/${r.uuid}'),
          onRetry: r.syncState == SyncState.error ? () => retry(() => repo.retryRecord(r.uuid)) : null,
          onDiscard: () => _discard(context, 'o registo ${displayCode(r)}', () => repo.discardRecord(r.uuid)),
        ),
      for (final p in photos)
        _ProblemCard(
          icon: Icons.image_not_supported_outlined,
          color: AppTheme.danger,
          title: 'Fotografia ${p.capturedAt == null ? '' : DateFormat('d MMM, HH:mm', 'pt_PT').format(p.capturedAt!)}',
          subtitle: switch (p.uploadError) {
            'forbidden' => 'O servidor recusou a fotografia (sem permissão).',
            'checksum_mismatch' => 'O ficheiro mudou depois de guardado.',
            _ => 'O ficheiro já não existe no telemóvel.',
          },
          onOpen: () => context.push('/record/${p.recordUuid}'),
          onRetry: p.uploadError != null ? () => retry(() => repo.retryPhoto(p.uuid)) : null,
          onDiscard: () => _discard(context, 'esta fotografia', () => repo.discardPhoto(p.uuid)),
        ),
      for (final tr in tracks)
        _ProblemCard(
          icon: Icons.route_outlined,
          color: AppTheme.danger,
          title: 'Percurso de ${DateFormat('d MMM, HH:mm', 'pt_PT').format(tr.startedAt)}',
          subtitle: tr.syncError ?? 'Recusado pelo servidor',
          onOpen: () => context.push('/track/${tr.uuid}'),
          onRetry: () => retry(() => repo.retryTrack(tr.uuid)),
          onDiscard: () => _discard(context, 'este percurso', () => repo.discardTrack(tr.uuid)),
        ),
    ]);
  }

  Future<void> _discard(BuildContext context, String what, Future<String> Function() action) async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Descartar?'),
        content: Text('Vai retirar $what deste telemóvel. Antes disso fica uma cópia numa pasta do telemóvel, '
            'para o suporte poder recuperá-la se for preciso.'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Cancelar')),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: AppTheme.danger, minimumSize: const Size(0, 44)),
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Descartar'),
          ),
        ],
      ),
    );
    if (ok != true || !context.mounted) return;

    final messenger = ScaffoldMessenger.of(context);
    try {
      final folder = await action();
      messenger.showSnackBar(SnackBar(content: Text('Descartado. Cópia em: $folder'), duration: const Duration(seconds: 8)));
    } catch (e) {
      messenger.showSnackBar(SnackBar(content: Text('Não foi possível descartar (nada foi apagado): $e')));
    }
  }
}

class _ProblemCard extends StatelessWidget {
  const _ProblemCard({
    required this.icon,
    required this.color,
    required this.title,
    required this.subtitle,
    required this.onOpen,
    required this.onDiscard,
    this.onRetry,
  });

  final IconData icon;
  final Color color;
  final String title;
  final String subtitle;
  final VoidCallback onOpen;
  final VoidCallback? onRetry;
  final VoidCallback onDiscard;

  @override
  Widget build(BuildContext context) => Card(
        margin: const EdgeInsets.only(bottom: 8),
        child: Column(children: [
          ListTile(
            leading: Icon(icon, color: color),
            title: Text(title, style: const TextStyle(fontWeight: FontWeight.w700)),
            subtitle: Text(subtitle),
            onTap: onOpen,
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(8, 0, 8, 8),
            child: Row(mainAxisAlignment: MainAxisAlignment.end, children: [
              TextButton.icon(
                onPressed: onDiscard,
                icon: const Icon(Icons.delete_outline),
                label: const Text('Descartar'),
                style: TextButton.styleFrom(foregroundColor: AppTheme.danger),
              ),
              if (onRetry != null)
                TextButton.icon(onPressed: onRetry, icon: const Icon(Icons.refresh), label: const Text('Tentar de novo')),
            ]),
          ),
        ]),
      );
}

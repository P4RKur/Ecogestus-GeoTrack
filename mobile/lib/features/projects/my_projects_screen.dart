import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../app/providers.dart';
import '../../core/db/app_database.dart';
import '../../shared/layout.dart';
import '../../shared/widgets/project_status.dart';
import '../../shared/widgets/sync_badge.dart';
import '../tracks/tracking_badge.dart';

class MyProjectsScreen extends ConsumerWidget {
  const MyProjectsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final projects = ref.watch(projectsProvider);
    final sync = ref.watch(syncProvider);
    final user = ref.watch(authProvider).value?.user;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Os meus projetos'),
        actions: [
          const TrackingBadge(),
          const SyncBadge(),
          PopupMenuButton<String>(
            onSelected: (v) async {
              if (v == 'logout') await _logout(context, ref);
            },
            itemBuilder: (_) => [
              PopupMenuItem(enabled: false, child: Text(user?.name ?? '')),
              const PopupMenuItem(value: 'logout', child: Text('Terminar sessão')),
            ],
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () => ref.read(syncProvider.notifier).syncNow(),
        child: projects.when(
          loading: () => const Center(child: CircularProgressIndicator()),
          error: (e, _) => Center(child: Text('$e')),
          data: (list) {
            if (list.isEmpty) {
              return ListView(children: [
                const SizedBox(height: 120),
                Icon(Icons.folder_off_outlined, size: 64, color: Theme.of(context).disabledColor),
                const SizedBox(height: 16),
                Text(
                  sync.phase == SyncPhase.running
                      ? 'A carregar projetos…'
                      : 'Ainda não tem projetos atribuídos.\nPeça ao administrador para o adicionar a um projeto.',
                  textAlign: TextAlign.center,
                ),
              ]);
            }
            return ListView.separated(
              padding: EdgeInsets.fromLTRB(16, 16, 16, bottomScrollInset(context, 16)),
              itemCount: list.length,
              separatorBuilder: (_, _) => const SizedBox(height: 12),
              itemBuilder: (_, i) => _ProjectCard(project: list[i]),
            );
          },
        ),
      ),
    );
  }

  Future<void> _logout(BuildContext context, WidgetRef ref) async {
    final ok = await ref.read(authProvider.notifier).logout();
    if (!ok && context.mounted) {
      await showDialog<void>(
        context: context,
        builder: (c) => AlertDialog(
          title: const Text('Há registos por sincronizar'),
          content: const Text(
              'Para não perder trabalho, só pode terminar a sessão depois de todos os registos e fotografias chegarem ao servidor.\n\nLigue-se à Internet e aguarde a sincronização.'),
          actions: [TextButton(onPressed: () => Navigator.pop(c), child: const Text('OK'))],
        ),
      );
    }
  }
}

class _ProjectCard extends ConsumerWidget {
  const _ProjectCard({required this.project});

  final Project project;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = Theme.of(context).textTheme;
    final mine = ref.watch(recordsProvider(project.uuid)).value?.where((r) => r.isMine).length;

    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: () => context.go('/projects/${project.uuid}'),
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Row(children: [
            Icon(Icons.folder_outlined, size: 36, color: Theme.of(context).colorScheme.primary),
            const SizedBox(width: 16),
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(project.name, style: t.titleMedium?.copyWith(fontWeight: FontWeight.w700)),
                if (project.location != null) Text(project.location!, style: t.bodySmall),
                const SizedBox(height: 8),
                Row(children: [
                  ProjectStatusChip(project.status),
                  if (mine != null) ...[const Text('  ·  '), Text('$mine meus registos')],
                ]),
              ]),
            ),
            const Icon(Icons.chevron_right),
          ]),
        ),
      ),
    );
  }
}

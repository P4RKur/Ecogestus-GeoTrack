import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../app/providers.dart';
import '../../app/theme.dart';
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
            final first = user?.name.trim().split(RegExp(r'\s+')).first;
            return ListView.separated(
              padding: EdgeInsets.fromLTRB(16, 20, 16, bottomScrollInset(context, 16)),
              itemCount: list.length + 1,
              separatorBuilder: (_, i) => SizedBox(height: i == 0 ? 16 : 12),
              itemBuilder: (_, i) => i == 0
                  ? Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 4),
                      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                        const GeoEyebrow('Trabalho de campo'),
                        const SizedBox(height: 4),
                        Text(first == null || first.isEmpty ? 'Olá!' : 'Olá, $first.',
                            style: Theme.of(context).textTheme.headlineSmall),
                        const SizedBox(height: 2),
                        Text('Escolha o projeto em que vai trabalhar.', style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                              color: Theme.of(context).colorScheme.onSurfaceVariant,
                            )),
                      ]),
                    )
                  : _ProjectCard(project: list[i - 1]),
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
            ProjectMonogram(project.codePrefix),
            const SizedBox(width: 14),
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(project.name,
                    style: t.titleMedium?.copyWith(fontFamily: AppTheme.headingFont, fontWeight: FontWeight.w700)),
                if (project.location != null) Text(project.location!, style: t.bodySmall),
                const SizedBox(height: 10),
                Wrap(spacing: 10, runSpacing: 6, crossAxisAlignment: WrapCrossAlignment.center, children: [
                  ProjectStatusChip(project.status),
                  if (mine != null) Text('$mine ${mine == 1 ? 'registo meu' : 'registos meus'}', style: t.bodySmall),
                ]),
              ]),
            ),
            Icon(Icons.chevron_right, color: Theme.of(context).colorScheme.onSurfaceVariant),
          ]),
        ),
      ),
    );
  }
}

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../app/providers.dart';
import '../../shared/widgets/project_status.dart';

class ProjectHomeScreen extends ConsumerWidget {
  const ProjectHomeScreen({super.key, required this.projectUuid});

  final String projectUuid;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final project = ref.watch(projectProvider(projectUuid)).value;
    final today = ref.watch(todayCountProvider(projectUuid)).value ?? 0;
    final pending = ref.watch(pendingCountProvider(projectUuid)).value ?? 0;
    final t = Theme.of(context).textTheme;

    if (project == null) return const Center(child: CircularProgressIndicator());

    final open = project.openForCollection;

    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        ProjectStatusChip(project.status),
        if (project.description != null) ...[
          const SizedBox(height: 8),
          Text(project.description!, style: t.bodyMedium),
        ],
        const SizedBox(height: 24),
        SizedBox(
          height: 120,
          child: FilledButton.icon(
            onPressed: open
                ? () => ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(content: Text('Captura de registos: próxima etapa (M4).')))
                : null,
            icon: const Icon(Icons.add_a_photo_outlined, size: 32),
            label: const Text('NOVO REGISTO', style: TextStyle(fontSize: 20)),
          ),
        ),
        if (!open) ...[
          const SizedBox(height: 8),
          Text('Este projeto não está a aceitar novos registos.',
              textAlign: TextAlign.center, style: t.bodySmall),
        ],
        const SizedBox(height: 24),
        Row(children: [
          Expanded(child: _Stat(label: 'Hoje', value: '$today', icon: Icons.today_outlined)),
          const SizedBox(width: 12),
          Expanded(
            child: _Stat(
              label: 'Por sincronizar',
              value: '$pending',
              icon: Icons.cloud_upload_outlined,
              onTap: () => context.push('/sync'),
            ),
          ),
        ]),
        const SizedBox(height: 12),
        OutlinedButton.icon(
          onPressed: () => context.go('/projects/$projectUuid/records'),
          icon: const Icon(Icons.list_alt_outlined),
          label: const Text('Ver registos'),
        ),
      ],
    );
  }
}

class _Stat extends StatelessWidget {
  const _Stat({required this.label, required this.value, required this.icon, this.onTap});

  final String label;
  final String value;
  final IconData icon;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Icon(icon, color: Theme.of(context).colorScheme.primary),
            const SizedBox(height: 8),
            Text(value, style: t.headlineMedium?.copyWith(fontWeight: FontWeight.w700)),
            Text(label, style: t.bodyMedium),
          ]),
        ),
      ),
    );
  }
}

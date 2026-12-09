import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../app/providers.dart';
import '../../app/theme.dart';
import '../../core/auth/permissions.dart';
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

    final open = project.canCollect;

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        _Header(
          name: project.name,
          prefix: project.codePrefix,
          location: project.location ?? project.municipality,
          description: project.description,
          status: project.status,
        ),
        const SizedBox(height: 16),
        SizedBox(
          height: 120,
          child: FilledButton.icon(
            onPressed: open ? () => context.push('/capture/$projectUuid') : null,
            icon: const Icon(Icons.add_a_photo_outlined, size: 32),
            label: const Text('NOVO REGISTO', style: TextStyle(fontSize: 20)),
          ),
        ),
        if (!open) ...[
          const SizedBox(height: 8),
          Text(project.isViewer ? 'Tem acesso só de consulta a este projeto.' : 'Este projeto não está a aceitar novos registos.',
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

/// Cabeçalho do projeto no verde-escuro da barra lateral do painel.
class _Header extends StatelessWidget {
  const _Header({required this.name, required this.prefix, required this.status, this.location, this.description});

  final String name;
  final String prefix;
  final String status;
  final String? location;
  final String? description;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    const soft = Color(0xFFB8CCC5);
    final s = projectStatus(status);

    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(color: AppTheme.sidebar, borderRadius: BorderRadius.circular(18)),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(children: [
          ProjectMonogram(prefix, size: 44, onDark: true),
          const SizedBox(width: 12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              const GeoEyebrow('Projeto', color: AppTheme.brandLight),
              const SizedBox(height: 2),
              Text(name, style: t.titleLarge?.copyWith(color: Colors.white, fontSize: 19, height: 1.2)),
            ]),
          ),
        ]),
        if (description != null && description!.trim().isNotEmpty) ...[
          const SizedBox(height: 12),
          Text(description!, style: t.bodyMedium?.copyWith(color: soft)),
        ],
        const SizedBox(height: 14),
        Wrap(spacing: 14, runSpacing: 8, crossAxisAlignment: WrapCrossAlignment.center, children: [
          Row(mainAxisSize: MainAxisSize.min, children: [
            Container(
              width: 8,
              height: 8,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: switch (s.tone) {
                  GeoTone.ok => AppTheme.brandLight,
                  GeoTone.warn => const Color(0xFFE0A04B),
                  GeoTone.info => const Color(0xFF6AA6DA),
                  _ => soft,
                },
              ),
            ),
            const SizedBox(width: 6),
            Text(s.label, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w700)),
          ]),
          if (location != null && location!.trim().isNotEmpty)
            Row(mainAxisSize: MainAxisSize.min, children: [
              const Icon(Icons.place_outlined, size: 16, color: soft),
              const SizedBox(width: 4),
              Text(location!, style: const TextStyle(color: soft)),
            ]),
        ]),
      ]),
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
            Row(children: [
              Expanded(child: Text(label, style: t.bodyMedium?.copyWith(fontWeight: FontWeight.w600))),
              Container(
                padding: const EdgeInsets.all(7),
                decoration: BoxDecoration(
                  color: Theme.of(context).colorScheme.primaryContainer,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Icon(icon, size: 20, color: Theme.of(context).colorScheme.onPrimaryContainer),
              ),
            ]),
            const SizedBox(height: 6),
            Text(value, style: t.headlineMedium),
          ]),
        ),
      ),
    );
  }
}

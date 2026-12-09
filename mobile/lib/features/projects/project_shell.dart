import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../app/providers.dart';
import '../../app/theme.dart';
import '../../shared/widgets/sync_badge.dart';
import '../tracks/tracking_badge.dart';

/// Moldura comum a todos os ecrãs dentro de um projeto: faixa do projeto ativo
/// sempre visível (evita registar no projeto errado) + navegação inferior.
class ProjectShell extends ConsumerWidget {
  const ProjectShell({super.key, required this.projectUuid, required this.location, required this.child});

  final String projectUuid;
  final String location;
  final Widget child;

  static const _tabs = ['', '/map', '/records', '/percurso'];

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final project = ref.watch(projectProvider(projectUuid)).value;
    final scheme = Theme.of(context).colorScheme;
    final base = '/projects/$projectUuid';
    final index = switch (location) {
      _ when location.endsWith('/map') => 1,
      _ when location.endsWith('/records') => 2,
      _ when location.endsWith('/percurso') => 3,
      _ => 0,
    };

    return Scaffold(
      appBar: AppBar(
        leading: IconButton(
          tooltip: 'Os meus projetos',
          icon: const Icon(Icons.arrow_back),
          onPressed: () => context.go('/projects'),
        ),
        titleSpacing: 0,
        title: Row(children: [
          Container(
            width: 4,
            height: 36,
            decoration: BoxDecoration(color: scheme.primary, borderRadius: BorderRadius.circular(2)),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              const GeoEyebrow('Projeto ativo'),
              Text(project?.name ?? '…', maxLines: 1, overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontFamily: AppTheme.headingFont, fontWeight: FontWeight.w800, fontSize: 17)),
            ]),
          ),
        ]),
        actions: [const TrackingBadge(), SyncBadge(projectUuid: projectUuid)],
      ),
      body: child,
      bottomNavigationBar: NavigationBar(
        selectedIndex: index,
        onDestinationSelected: (i) => context.go('$base${_tabs[i]}'),
        destinations: const [
          NavigationDestination(icon: Icon(Icons.home_outlined), selectedIcon: Icon(Icons.home), label: 'Início'),
          NavigationDestination(icon: Icon(Icons.map_outlined), selectedIcon: Icon(Icons.map), label: 'Mapa'),
          NavigationDestination(icon: Icon(Icons.list_alt_outlined), selectedIcon: Icon(Icons.list_alt), label: 'Registos'),
          NavigationDestination(icon: Icon(Icons.route_outlined), selectedIcon: Icon(Icons.route), label: 'Percurso'),
        ],
      ),
    );
  }
}

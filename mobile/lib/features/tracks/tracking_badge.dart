import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../app/providers.dart';
import '../../app/theme.dart';

/// "● A gravar" na barra superior enquanto houver um percurso em curso — em qualquer ecrã,
/// para o técnico nunca se esquecer de o finalizar. Toque abre o percurso.
class TrackingBadge extends ConsumerWidget {
  const TrackingBadge({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final track = ref.watch(trackingProvider).track;
    if (track == null) return const SizedBox.shrink();

    return Padding(
      padding: const EdgeInsets.only(right: 4),
      child: ActionChip(
        avatar: const Icon(Icons.fiber_manual_record, color: AppTheme.danger, size: 16),
        label: const Text('A gravar'),
        tooltip: 'Percurso em curso',
        visualDensity: VisualDensity.compact,
        onPressed: () => context.go('/projects/${track.projectUuid}/percurso'),
      ),
    );
  }
}

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../app/providers.dart';
import '../../app/theme.dart';

/// Indicador compacto de sincronização para a AppBar: ☁ ✓ · ☁ 3 · ⟳.
/// Toque abre o ecrã de sincronização.
class SyncBadge extends ConsumerWidget {
  const SyncBadge({super.key, this.projectUuid});

  final String? projectUuid;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final status = ref.watch(syncProvider);
    final pending = (ref.watch(pendingCountProvider(projectUuid)).value ?? 0) +
        (ref.watch(pendingPhotosCountProvider).value ?? 0);

    final Widget icon;
    final String tooltip;
    if (status.phase == SyncPhase.running) {
      icon = const SizedBox.square(dimension: 20, child: CircularProgressIndicator(strokeWidth: 2.5));
      tooltip = 'A sincronizar…';
    } else if (status.phase == SyncPhase.failed) {
      icon = const Icon(Icons.cloud_off, color: AppTheme.danger);
      tooltip = 'Erro na sincronização';
    } else if (pending > 0) {
      icon = Badge(label: Text('$pending'), child: const Icon(Icons.cloud_upload_outlined, color: AppTheme.warn));
      tooltip = '$pending por sincronizar';
    } else {
      icon = const Icon(Icons.cloud_done_outlined, color: AppTheme.ok);
      tooltip = 'Tudo sincronizado';
    }

    return IconButton(tooltip: tooltip, icon: icon, onPressed: () => context.push('/sync'));
  }
}

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';

import '../../app/providers.dart';
import '../../app/theme.dart';

class SyncScreen extends ConsumerWidget {
  const SyncScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final status = ref.watch(syncProvider);
    final pending = ref.watch(pendingCountProvider(null)).value ?? 0;
    final running = status.phase == SyncPhase.running;
    final t = Theme.of(context).textTheme;
    final last = status.lastSuccess;

    return Scaffold(
      appBar: AppBar(title: const Text('Sincronização')),
      body: ListView(
        padding: const EdgeInsets.all(24),
        children: [
          Icon(
            running ? Icons.cloud_sync_outlined : (pending == 0 ? Icons.cloud_done_outlined : Icons.cloud_upload_outlined),
            size: 72,
            color: pending == 0 && !running ? AppTheme.ok : AppTheme.warn,
          ),
          const SizedBox(height: 16),
          Text(
            running ? 'A sincronizar…' : (pending == 0 ? 'Tudo sincronizado' : '$pending registos por sincronizar'),
            textAlign: TextAlign.center,
            style: t.titleLarge?.copyWith(fontWeight: FontWeight.w700),
          ),
          if (running) ...[const SizedBox(height: 16), const LinearProgressIndicator()],
          const SizedBox(height: 8),
          Text(
            last == null
                ? 'Ainda não sincronizou nesta sessão.'
                : 'Última sincronização: ${DateFormat('d MMM, HH:mm', 'pt_PT').format(last)}',
            textAlign: TextAlign.center,
          ),
          if (status.phase == SyncPhase.failed && status.message != null) ...[
            const SizedBox(height: 12),
            Text(status.message!, textAlign: TextAlign.center, style: const TextStyle(color: AppTheme.danger)),
          ],
          const SizedBox(height: 32),
          FilledButton.icon(
            onPressed: running ? null : () => ref.read(syncProvider.notifier).syncNow(),
            icon: const Icon(Icons.sync),
            label: const Text('SINCRONIZAR AGORA'),
          ),
          const SizedBox(height: 16),
          Text(
            'A sincronização é automática sempre que houver Internet. Pode continuar a trabalhar sem rede.',
            textAlign: TextAlign.center,
            style: t.bodySmall,
          ),
        ],
      ),
    );
  }
}

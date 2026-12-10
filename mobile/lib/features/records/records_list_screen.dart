import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';

import '../../app/providers.dart';
import '../../app/theme.dart';
import '../../core/db/app_database.dart';

class RecordsListScreen extends ConsumerStatefulWidget {
  const RecordsListScreen({super.key, required this.projectUuid});

  final String projectUuid;

  @override
  ConsumerState<RecordsListScreen> createState() => _RecordsListScreenState();
}

class _RecordsListScreenState extends ConsumerState<RecordsListScreen> {
  bool _onlyMine = true;
  String _query = '';

  @override
  Widget build(BuildContext context) {
    final all = ref.watch(recordsProvider(widget.projectUuid)).value ?? const <Record>[];
    final q = _query.toLowerCase();
    final records = all
        .where((r) => !_onlyMine || r.isMine)
        .where((r) => q.isEmpty || recordTitle(r).toLowerCase().contains(q) || displayCode(r).toLowerCase().contains(q))
        .toList();

    return Column(children: [
      Padding(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
        child: TextField(
          decoration: const InputDecoration(prefixIcon: Icon(Icons.search), hintText: 'Procurar código ou local'),
          onChanged: (v) => setState(() => _query = v),
        ),
      ),
      Padding(
        padding: const EdgeInsets.symmetric(horizontal: 16),
        child: SegmentedButton<bool>(
          segments: const [
            ButtonSegment(value: true, label: Text('Os meus')),
            ButtonSegment(value: false, label: Text('Equipa')),
          ],
          selected: {_onlyMine},
          onSelectionChanged: (s) => setState(() => _onlyMine = s.first),
        ),
      ),
      Expanded(
        child: RefreshIndicator(
          onRefresh: () => ref.read(syncProvider.notifier).syncNow(),
          child: records.isEmpty
              ? ListView(children: const [
                  SizedBox(height: 100),
                  Center(child: Text('Sem registos.')),
                ])
              : ListView.separated(
                  itemCount: records.length,
                  separatorBuilder: (_, _) => const Divider(height: 1),
                  itemBuilder: (_, i) => _RecordTile(record: records[i], showAuthor: !_onlyMine),
                ),
        ),
      ),
    ]);
  }
}

String displayCode(Record r) => r.code ?? r.localCode ?? '—';

/// Título legível: estabelecimento / nome HORECA / localidade, conforme o que existir.
String recordTitle(Record r) {
  final d = decodeJson(r.formDataJson);
  for (final k in const ['estabelecimento', 'horeca_nome', 'localidade', 'freguesia']) {
    final v = d[k];
    if (v is String && v.trim().isNotEmpty) return v;
  }
  return 'Registo';
}

class _RecordTile extends StatelessWidget {
  const _RecordTile({required this.record, required this.showAuthor});

  final Record record;
  final bool showAuthor;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    final when = DateFormat('d MMM, HH:mm', 'pt_PT').format(record.clientCreatedAt);
    final (icon, tone, label) = switch (record.syncState) {
      SyncState.synced => (Icons.cloud_done_outlined, GeoTone.ok, 'Sincronizado'),
      SyncState.pending => (Icons.schedule, GeoTone.warn, 'Por sincronizar'),
      SyncState.error => (Icons.error_outline, GeoTone.danger, 'Erro'),
      SyncState.conflict => (Icons.rate_review_outlined, GeoTone.warn, 'Em revisão'),
    };
    final error = record.syncState == SyncState.error ? record.syncError : null;

    return Material(
      color: Theme.of(context).colorScheme.surface,
      child: InkWell(
        onTap: () => context.push('/record/${record.uuid}'),
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 8, 12),
          child: Row(children: [
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(displayCode(record), style: t.titleMedium?.copyWith(fontWeight: FontWeight.w800)),
                const SizedBox(height: 2),
                Text([recordTitle(record), when, if (showAuthor) record.userName].join(' · '), style: t.bodySmall),
                if (error != null) ...[
                  const SizedBox(height: 2),
                  Text(error, style: t.bodySmall?.copyWith(color: AppTheme.toneText(context, GeoTone.danger))),
                ],
                const SizedBox(height: 8),
                Wrap(spacing: 6, runSpacing: 6, children: [
                  if (record.status == 'draft') const GeoBadge('Rascunho'),
                  GeoBadge(label, tone: tone, icon: icon),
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

/// Código da fotografia: código do registo + número dado pelo servidor (SV-2026-000040-1).
/// Antes de o servidor o confirmar: "Foto N · por sincronizar" (N = ordem no registo).
String photoCode(Record r, Photo p, {required int index}) =>
    r.code != null && p.number != null ? '${r.code}-${p.number}' : 'Foto ${index + 1} · por sincronizar';

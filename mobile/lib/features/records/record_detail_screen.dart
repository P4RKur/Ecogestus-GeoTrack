import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';
import 'package:latlong2/latlong.dart';

import '../../app/providers.dart';
import '../../core/auth/permissions.dart';
import '../../core/db/app_database.dart';
import '../../core/forms/form_schema.dart';
import '../../shared/widgets/geo_map.dart';
import '../../shared/layout.dart';
import 'records_list_screen.dart';

class RecordDetailScreen extends ConsumerWidget {
  const RecordDetailScreen({super.key, required this.recordUuid});

  final String recordUuid;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final record = ref.watch(recordProvider(recordUuid)).value;
    final photos = ref.watch(recordPhotosProvider(recordUuid)).value ?? const <Photo>[];

    if (record == null) return const Scaffold(body: Center(child: CircularProgressIndicator()));

    final schema = ref.watch(recordSchemaProvider((record.projectUuid, record.formVersion))).value;
    final data = decodeJson(record.formDataJson);
    final t = Theme.of(context).textTheme;
    final project = ref.watch(projectProvider(record.projectUuid)).value;
    final canEdit = project?.canEdit(record) ?? record.isMine;

    return Scaffold(
      appBar: AppBar(
        title: Text(displayCode(record)),
        actions: [
          if (canEdit && schema != null)
            TextButton.icon(
              onPressed: () => context.push('/record/$recordUuid/edit'),
              icon: const Icon(Icons.edit_outlined),
              label: const Text('Editar'),
            ),
        ],
      ),
      body: ListView(padding: EdgeInsets.only(bottom: bottomScrollInset(context)), children: [
        if (photos.isNotEmpty)
          SizedBox(
            height: 220,
            child: PageView(children: [
              for (final p in photos)
                p.localPath != null && File(p.localPath!).existsSync()
                    ? GestureDetector(
                        onTap: () => _openPhoto(context, p.localPath!),
                        child: Image.file(File(p.localPath!), fit: BoxFit.cover, cacheWidth: 1000),
                      )
                    : Container(
                        color: Theme.of(context).colorScheme.surfaceContainerHighest,
                        alignment: Alignment.center,
                        child: const Text('Fotografia no servidor'),
                      ),
            ]),
          ),
        Padding(
          padding: const EdgeInsets.all(16),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(recordTitle(record), style: t.titleLarge?.copyWith(fontWeight: FontWeight.w700)),
            const SizedBox(height: 4),
            Text('${record.userName} · ${DateFormat('d MMM y, HH:mm', 'pt_PT').format(record.clientCreatedAt)}'),
            Text('${photos.length} fotografia(s)'),
            if (record.status == 'draft') const Text('Rascunho', style: TextStyle(fontWeight: FontWeight.w700)),
            if (record.syncState == SyncState.error && record.syncError != null)
              Text(humanSyncError(record.syncError!, schema), style: TextStyle(color: Theme.of(context).colorScheme.error)),
          ]),
        ),
        if (record.latitude != null && record.longitude != null) ...[
          SizedBox(
            height: 180,
            child: GeoMap(
              center: LatLng(record.latitude!, record.longitude!),
              children: [
                MarkerLayer(markers: [
                  Marker(
                    point: LatLng(record.latitude!, record.longitude!),
                    width: 44,
                    height: 44,
                    alignment: Alignment.topCenter,
                    child: const PinMarker(),
                  ),
                ]),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
            child: Text(
              '${record.latitude!.toStringAsFixed(6)}, ${record.longitude!.toStringAsFixed(6)}'
              '${record.gpsAccuracy != null ? '  ·  ±${record.gpsAccuracy!.toStringAsFixed(0)} m' : ''}'
              '${record.locationSource == 'manual' ? '  ·  ajustada manualmente' : ''}',
            ),
          ),
        ],
        if (schema != null)
          for (final section in schema.sections) ..._section(context, section, data),
      ]),
    );
  }

  List<Widget> _section(BuildContext context, FormSection section, Map<String, dynamic> data) {
    const validator = FormValidator();
    final rows = [
      for (final f in section.fields)
        if (!f.type.storedOutsideFormData && validator.isVisible(f, data) && data[f.key] != null)
          ListTile(dense: true, title: Text(f.label), subtitle: Text(_format(f, data[f.key]))),
    ];
    if (rows.isEmpty) return const [];
    return [
      Padding(
        padding: const EdgeInsets.fromLTRB(16, 20, 16, 0),
        child: Text(section.label.toUpperCase(),
            style: TextStyle(color: Theme.of(context).colorScheme.primary, fontWeight: FontWeight.w700)),
      ),
      ...rows,
    ];
  }

  String _format(FormFieldDef f, Object? v) {
    String label(Object? x) => f.options.where((o) => o.value == x).firstOrNull?.label ?? '$x';
    return switch (f.type) {
      FieldType.boolean => v == true ? 'Sim' : 'Não',
      FieldType.singleSelect => label(v),
      FieldType.multiSelect => (v as List).map(label).join(', '),
      FieldType.date => DateFormat('d MMM y', 'pt_PT').format(DateTime.parse(v as String)),
      FieldType.rating => '$v / ${f.ratingMax}',
      FieldType.slider => '$v ${f.unit ?? '%'}',
      FieldType.integer || FieldType.decimal || FieldType.counter => f.unit == null ? '$v' : '$v ${f.unit}',
      _ => '$v',
    };
  }

  void _openPhoto(BuildContext context, String path) => Navigator.of(context).push(MaterialPageRoute<void>(
        builder: (_) => Scaffold(
          backgroundColor: Colors.black,
          appBar: AppBar(backgroundColor: Colors.black, foregroundColor: Colors.white),
          body: InteractiveViewer(maxScale: 6, child: Center(child: Image.file(File(path)))),
        ),
      ));
}

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../app/providers.dart';
import '../../core/forms/form_schema.dart';
import '../forms/dynamic_form.dart';

/// Edição do formulário de um registo próprio. Volta à fila de sincronização;
/// se alguém o alterou entretanto no servidor, a alteração fica "em revisão".
class RecordEditScreen extends ConsumerStatefulWidget {
  const RecordEditScreen({super.key, required this.recordUuid});

  final String recordUuid;

  @override
  ConsumerState<RecordEditScreen> createState() => _RecordEditScreenState();
}

class _RecordEditScreenState extends ConsumerState<RecordEditScreen> {
  Map<String, dynamic>? _data;
  Map<String, String> _errors = {};
  bool _saving = false;

  @override
  Widget build(BuildContext context) {
    final record = ref.watch(recordProvider(widget.recordUuid)).value;
    final schema = record == null
        ? null
        : ref.watch(recordSchemaProvider((record.projectUuid, record.formVersion))).value;

    if (record == null || schema == null) return const Scaffold(body: Center(child: CircularProgressIndicator()));

    final data = _data ??= decodeJson(record.formDataJson);

    Future<void> save({required bool complete}) async {
      const v = FormValidator();
      final errors = v.validate(schema, data, requireComplete: complete);
      if (errors.isNotEmpty) return setState(() => _errors = errors);
      setState(() => _saving = true);
      try {
        await ref
            .read(recordsRepositoryProvider)
            .updateForm(widget.recordUuid, v.normalize(schema, data), complete: complete);
      } catch (_) {
        // ex.: telemóvel sem espaço. As respostas continuam no ecrã para tentar de novo.
        if (!context.mounted) return;
        setState(() => _saving = false);
        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
          content: Text('Não foi possível guardar as alterações. Verifique o espaço livre no telemóvel e tente de novo.'),
          duration: Duration(seconds: 6),
        ));
        return;
      }
      ref.read(syncProvider.notifier).syncNow();
      if (context.mounted) context.pop();
    }

    return Scaffold(
      appBar: AppBar(title: Text('Editar ${record.code ?? record.localCode ?? ''}')),
      body: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(16, 0, 16, 24),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            if (!record.isMine)
              Card(
                margin: const EdgeInsets.only(top: 12),
                child: ListTile(
                  leading: const Icon(Icons.supervisor_account_outlined),
                  title: Text('Registo de ${record.userName}'),
                  subtitle: const Text('Está a corrigir como gestor do projeto. O autor do registo mantém-se.'),
                ),
              ),
            DynamicForm(
              schema: schema,
              data: data,
              errors: _errors,
              onChanged: (d) => setState(() {
                _data = d;
                if (_errors.isNotEmpty) _errors = const FormValidator().validate(schema, d);
              }),
            ),
          ],
        ),
      ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
          child: Row(
            children: [
              if (record.status == 'draft') ...[
                // como no ecrã de novo registo: 2:3 e margens curtas para "Rascunho" não se partir
                Expanded(
                  flex: 2,
                  child: OutlinedButton(
                    onPressed: _saving ? null : () => save(complete: false),
                    style: OutlinedButton.styleFrom(padding: const EdgeInsets.symmetric(horizontal: 12)),
                    child: const FittedBox(fit: BoxFit.scaleDown, child: Text('Rascunho', maxLines: 1, softWrap: false)),
                  ),
                ),
                const SizedBox(width: 12),
              ],
              Expanded(
                flex: 3,
                child: FilledButton.icon(
                  onPressed: _saving ? null : () => save(complete: true),
                  icon: const Icon(Icons.check),
                  label: const Text('GUARDAR'),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

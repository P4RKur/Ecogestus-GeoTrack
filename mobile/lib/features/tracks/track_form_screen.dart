import 'package:flutter/material.dart';

import '../../core/forms/form_schema.dart';
import '../forms/dynamic_form.dart';

/// Respostas ao formulário do percurso (docs/FORMULARIOS.md §Formulário do percurso).
class TrackFormResult {
  const TrackFormResult({required this.version, required this.uuid, required this.data});

  final int version;
  final String uuid;
  final Map<String, dynamic> data;
}

/// Formulário do percurso, mostrado ao carregar em "Iniciar percurso": o percurso só começa depois de
/// respondidas as perguntas obrigatórias, tal como um registo só se guarda completo.
/// Devolve [TrackFormResult] ao confirmar, ou null se o técnico voltar atrás.
class TrackFormScreen extends StatefulWidget {
  const TrackFormScreen({super.key, required this.schema, required this.version, required this.uuid});

  final FormSchema schema;
  final int version;
  final String uuid;

  @override
  State<TrackFormScreen> createState() => _TrackFormScreenState();
}

class _TrackFormScreenState extends State<TrackFormScreen> {
  static const _validator = FormValidator();

  late Map<String, dynamic> _data = Map.of(FormDefaults.forNewRecord(widget.schema));
  Map<String, String> _errors = const {};

  void _start() {
    final errors = _validator.validate(widget.schema, _data);
    if (errors.isNotEmpty) {
      setState(() => _errors = errors);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Faltam ${errors.length} campo(s) obrigatório(s).')),
      );
      return;
    }
    Navigator.of(context).pop(TrackFormResult(
      version: widget.version,
      uuid: widget.uuid,
      data: _validator.normalize(widget.schema, _data),
    ));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Antes de iniciar o percurso')),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(20, 4, 20, 24),
        children: [
          DynamicForm(
            schema: widget.schema,
            data: _data,
            errors: _errors,
            onChanged: (d) => setState(() {
              _data = d;
              if (_errors.isNotEmpty) _errors = _validator.validate(widget.schema, d);
            }),
          ),
        ],
      ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
          child: SizedBox(
            height: 60,
            child: FilledButton.icon(
              onPressed: _start,
              icon: const Icon(Icons.play_arrow_rounded, size: 30),
              label: const Text('INICIAR PERCURSO', style: TextStyle(fontSize: 18)),
            ),
          ),
        ),
      ),
    );
  }
}

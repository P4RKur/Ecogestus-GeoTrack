import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../core/forms/form_schema.dart';

/// Desenha qualquer formulário publicado para um projeto (São Vicente, Faro, Aveiro…).
/// Campos e secções ocultos pela lógica condicional desaparecem em tempo real.
class DynamicForm extends StatelessWidget {
  const DynamicForm({
    super.key,
    required this.schema,
    required this.data,
    required this.onChanged,
    this.errors = const {},
  });

  final FormSchema schema;
  final Map<String, dynamic> data;
  final ValueChanged<Map<String, dynamic>> onChanged;
  final Map<String, String> errors;

  static const _validator = FormValidator();

  void _set(String key, Object? value) {
    final next = Map<String, dynamic>.of(data);
    if (value == null) {
      next.remove(key);
    } else {
      next[key] = value;
    }
    onChanged(next);
  }

  @override
  Widget build(BuildContext context) {
    final children = <Widget>[];

    for (final section in schema.sections) {
      final visible = section.fields
          .where((f) => !f.type.storedOutsideFormData && _validator.isVisible(f, data))
          .toList();
      if (visible.isEmpty) continue;

      children.add(Padding(
        padding: const EdgeInsets.fromLTRB(4, 24, 4, 8),
        child: Text(section.label.toUpperCase(),
            style: Theme.of(context).textTheme.labelLarge?.copyWith(
                  color: Theme.of(context).colorScheme.primary,
                  fontWeight: FontWeight.w700,
                  letterSpacing: 0.8,
                )),
      ));

      for (final f in visible) {
        children.add(Padding(
          padding: const EdgeInsets.only(bottom: 18),
          child: _FieldInput(field: f, value: data[f.key], error: errors[f.key], onChanged: (v) => _set(f.key, v)),
        ));
      }
    }

    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: children);
  }
}

class _FieldInput extends StatelessWidget {
  const _FieldInput({required this.field, required this.value, required this.onChanged, this.error});

  final FormFieldDef field;
  final Object? value;
  final String? error;
  final ValueChanged<Object?> onChanged;

  @override
  Widget build(BuildContext context) {
    final label = field.required ? '${field.label} *' : field.label;

    return switch (field.type) {
      FieldType.text || FieldType.longText || FieldType.integer || FieldType.decimal => _TextInput(
          key: ValueKey(field.key),
          field: field,
          label: label,
          value: value,
          error: error,
          onChanged: onChanged,
        ),
      _ => _Labeled(
          label: label,
          help: field.helpText,
          error: error,
          child: switch (field.type) {
            FieldType.boolean => _BoolInput(value: value as bool?, onChanged: onChanged),
            FieldType.singleSelect => Wrap(spacing: 8, runSpacing: 8, children: [
                for (final o in field.options)
                  ChoiceChip(
                    label: Text(o.label),
                    selected: value == o.value,
                    padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 10),
                    onSelected: (sel) => onChanged(sel ? o.value : null),
                  ),
              ]),
            FieldType.multiSelect => Wrap(spacing: 8, runSpacing: 8, children: [
                for (final o in field.options)
                  FilterChip(
                    label: Text(o.label),
                    selected: (value as List?)?.contains(o.value) ?? false,
                    padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 10),
                    onSelected: (sel) {
                      final list = [...?(value as List?)?.cast<String>()];
                      sel ? list.add(o.value) : list.remove(o.value);
                      onChanged(list.isEmpty ? null : list);
                    },
                  ),
              ]),
            FieldType.date => _PickerButton(
                icon: Icons.event,
                text: value is String ? DateFormat('d MMM y', 'pt_PT').format(DateTime.parse(value as String)) : null,
                onTap: () async {
                  final d = await showDatePicker(
                    context: context,
                    initialDate: value is String ? DateTime.parse(value as String) : DateTime.now(),
                    firstDate: DateTime(2000),
                    lastDate: DateTime(2100),
                  );
                  if (d != null) onChanged(DateFormat('yyyy-MM-dd').format(d));
                },
                onClear: value == null ? null : () => onChanged(null),
              ),
            FieldType.time => _PickerButton(
                icon: Icons.schedule,
                text: value as String?,
                onTap: () async {
                  final t = await showTimePicker(context: context, initialTime: TimeOfDay.now());
                  if (t != null) {
                    onChanged('${t.hour.toString().padLeft(2, '0')}:${t.minute.toString().padLeft(2, '0')}');
                  }
                },
                onClear: value == null ? null : () => onChanged(null),
              ),
            FieldType.unknown => const _UpdateAppNotice(),
            _ => const SizedBox.shrink(),
          },
        ),
    };
  }
}

class _UpdateAppNotice extends StatelessWidget {
  const _UpdateAppNotice();

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(color: scheme.errorContainer, borderRadius: BorderRadius.circular(12)),
      child: Row(children: [
        Icon(Icons.system_update, color: scheme.onErrorContainer),
        const SizedBox(width: 10),
        Expanded(
          child: Text('Esta pergunta precisa de uma versão mais recente da aplicação. Atualize a app GeoTrack.',
              style: TextStyle(color: scheme.onErrorContainer)),
        ),
      ]),
    );
  }
}

class _Labeled extends StatelessWidget {
  const _Labeled({required this.label, required this.child, this.help, this.error});

  final String label;
  final String? help;
  final String? error;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Text(label, style: t.titleSmall?.copyWith(fontWeight: FontWeight.w600)),
      if (help != null) Text(help!, style: t.bodySmall),
      const SizedBox(height: 8),
      child,
      if (error != null)
        Padding(
          padding: const EdgeInsets.only(top: 6),
          child: Text(error!, style: TextStyle(color: Theme.of(context).colorScheme.error)),
        ),
    ]);
  }
}

class _BoolInput extends StatelessWidget {
  const _BoolInput({required this.value, required this.onChanged});

  final bool? value;
  final ValueChanged<Object?> onChanged;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: double.infinity,
      child: SegmentedButton<bool>(
        emptySelectionAllowed: true,
        showSelectedIcon: false,
        style: const ButtonStyle(visualDensity: VisualDensity(vertical: 1)),
        segments: const [
          ButtonSegment(value: true, label: Text('Sim')),
          ButtonSegment(value: false, label: Text('Não')),
        ],
        selected: {?value},
        onSelectionChanged: (s) => onChanged(s.isEmpty ? null : s.first),
      ),
    );
  }
}

class _PickerButton extends StatelessWidget {
  const _PickerButton({required this.icon, required this.text, required this.onTap, this.onClear});

  final IconData icon;
  final String? text;
  final VoidCallback onTap;
  final VoidCallback? onClear;

  @override
  Widget build(BuildContext context) => Row(children: [
        Expanded(
          child: OutlinedButton.icon(
            onPressed: onTap,
            icon: Icon(icon),
            label: Text(text ?? 'Escolher'),
            style: OutlinedButton.styleFrom(alignment: Alignment.centerLeft),
          ),
        ),
        if (onClear != null) IconButton(onPressed: onClear, icon: const Icon(Icons.clear)),
      ]);
}

/// Texto/número com controlador próprio (preserva o cursor enquanto o formulário se redesenha).
class _TextInput extends StatefulWidget {
  const _TextInput({
    super.key,
    required this.field,
    required this.label,
    required this.value,
    required this.onChanged,
    this.error,
  });

  final FormFieldDef field;
  final String label;
  final Object? value;
  final String? error;
  final ValueChanged<Object?> onChanged;

  @override
  State<_TextInput> createState() => _TextInputState();
}

class _TextInputState extends State<_TextInput> {
  late final _ctrl = TextEditingController(text: widget.value?.toString() ?? '');

  @override
  void dispose() {
    _ctrl.dispose();
    super.dispose();
  }

  Object? _parse(String s) {
    final t = s.trim();
    if (t.isEmpty) return null;
    return switch (widget.field.type) {
      FieldType.integer => int.tryParse(t) ?? t,
      FieldType.decimal => double.tryParse(t.replaceAll(',', '.')) ?? t,
      _ => s,
    };
  }

  @override
  Widget build(BuildContext context) {
    final type = widget.field.type;
    final numeric = type == FieldType.integer || type == FieldType.decimal;

    return TextField(
      controller: _ctrl,
      minLines: type == FieldType.longText ? 3 : 1,
      maxLines: type == FieldType.longText ? 8 : 1,
      keyboardType: switch (type) {
        FieldType.integer => TextInputType.number,
        FieldType.decimal => const TextInputType.numberWithOptions(decimal: true),
        FieldType.longText => TextInputType.multiline,
        _ => TextInputType.text,
      },
      textCapitalization: numeric ? TextCapitalization.none : TextCapitalization.sentences,
      decoration: InputDecoration(labelText: widget.label, helperText: widget.field.helpText, errorText: widget.error),
      onChanged: (s) => widget.onChanged(_parse(s)),
    );
  }
}

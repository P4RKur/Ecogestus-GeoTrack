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
          .where((f) => (!f.type.storedOutsideFormData || f.type == FieldType.note) && _validator.isVisible(f, data))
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

    // Opções ocultadas pelo administrador não se oferecem em registos novos (mas mantêm-se se já escolhidas).
    bool offered(FieldOption o) =>
        !o.hidden || value == o.value || ((value is List) && (value as List).contains(o.value));

    return switch (field.type) {
      FieldType.note => _NoteCard(title: field.label, body: field.helpText),
      FieldType.text ||
      FieldType.longText ||
      FieldType.integer ||
      FieldType.decimal ||
      FieldType.phone ||
      FieldType.email =>
        _TextInput(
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
                for (final o in field.options.where(offered))
                  ChoiceChip(
                    label: Text(o.label),
                    selected: value == o.value,
                    padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 10),
                    onSelected: (sel) => onChanged(sel ? o.value : null),
                  ),
              ]),
            FieldType.multiSelect => Wrap(spacing: 8, runSpacing: 8, children: [
                for (final o in field.options.where(offered))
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
            FieldType.rating => _RatingInput(field: field, value: value as int?, onChanged: onChanged),
            FieldType.slider => _SliderInput(field: field, value: value as num?, onChanged: onChanged),
            FieldType.counter => _CounterInput(field: field, value: value as int?, onChanged: onChanged),
            FieldType.unknown => const _UpdateAppNotice(),
            _ => const SizedBox.shrink(),
          },
        ),
    };
  }
}

/// Texto de instrução para o técnico, sem resposta.
class _NoteCard extends StatelessWidget {
  const _NoteCard({required this.title, this.body});

  final String title;
  final String? body;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(color: scheme.secondaryContainer, borderRadius: BorderRadius.circular(12)),
      child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Icon(Icons.info_outline, color: scheme.onSecondaryContainer),
        const SizedBox(width: 10),
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(title, style: TextStyle(fontWeight: FontWeight.w700, color: scheme.onSecondaryContainer)),
            if (body != null) Text(body!, style: TextStyle(color: scheme.onSecondaryContainer)),
          ]),
        ),
      ]),
    );
  }
}

/// Classificação 1..N com estrelas grandes (N configurável, 5 por omissão).
class _RatingInput extends StatelessWidget {
  const _RatingInput({required this.field, required this.value, required this.onChanged});

  final FormFieldDef field;
  final int? value;
  final ValueChanged<Object?> onChanged;

  @override
  Widget build(BuildContext context) {
    final max = field.ratingMax;
    final low = field.config['low_label'] as String?;
    final high = field.config['high_label'] as String?;
    final color = Theme.of(context).colorScheme.primary;

    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Wrap(children: [
        for (var i = 1; i <= max; i++)
          IconButton(
            iconSize: max > 7 ? 30 : 38,
            visualDensity: VisualDensity.compact,
            tooltip: '$i',
            icon: Icon((value ?? 0) >= i ? Icons.star_rounded : Icons.star_outline_rounded, color: color),
            // tocar outra vez na mesma estrela limpa a resposta
            onPressed: () => onChanged(value == i ? null : i),
          ),
      ]),
      if (low != null || high != null)
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 8),
          child: Row(children: [
            Text(low ?? '', style: Theme.of(context).textTheme.bodySmall),
            const Spacer(),
            Text(high ?? '', style: Theme.of(context).textTheme.bodySmall),
          ]),
        ),
    ]);
  }
}

/// Percentagem / escala com barra deslizante (ex: nível de enchimento 0–100 %, passo 25).
class _SliderInput extends StatelessWidget {
  const _SliderInput({required this.field, required this.value, required this.onChanged});

  final FormFieldDef field;
  final num? value;
  final ValueChanged<Object?> onChanged;

  @override
  Widget build(BuildContext context) {
    final min = (field.min ?? 0).toDouble();
    final max = (field.max ?? 100).toDouble();
    final step = (field.config['step'] as num?)?.toDouble();
    final divisions = step != null && step > 0 ? ((max - min) / step).round() : null;
    final unit = field.unit ?? '%';
    String fmt(num v) => '${v % 1 == 0 ? v.toInt() : v.toStringAsFixed(1)} $unit';

    return Row(children: [
      Expanded(
        child: Slider(
          min: min,
          max: max,
          divisions: divisions,
          value: (value ?? min).toDouble().clamp(min, max),
          label: value == null ? null : fmt(value!),
          onChanged: (v) => onChanged(step != null && step % 1 == 0 ? v.round() : double.parse(v.toStringAsFixed(2))),
        ),
      ),
      SizedBox(
        width: 72,
        child: Text(value == null ? '—' : fmt(value!),
            textAlign: TextAlign.end, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
      ),
      if (value != null) IconButton(onPressed: () => onChanged(null), icon: const Icon(Icons.clear)),
    ]);
  }
}

/// Contador − / + com botões grandes (usável com luvas).
class _CounterInput extends StatelessWidget {
  const _CounterInput({required this.field, required this.value, required this.onChanged});

  final FormFieldDef field;
  final int? value;
  final ValueChanged<Object?> onChanged;

  @override
  Widget build(BuildContext context) {
    final min = (field.min ?? 0).toInt();
    final max = field.max?.toInt();
    final v = value;

    return Row(children: [
      IconButton.filledTonal(
        iconSize: 30,
        onPressed: v == null || v <= min ? null : () => onChanged(v - 1),
        icon: const Icon(Icons.remove),
      ),
      SizedBox(
        width: 96,
        child: Text(v == null ? '—' : '$v${field.unit != null ? ' ${field.unit}' : ''}',
            textAlign: TextAlign.center, style: Theme.of(context).textTheme.headlineSmall),
      ),
      IconButton.filled(
        iconSize: 30,
        onPressed: max != null && (v ?? min) >= max ? null : () => onChanged(v == null ? min : v + 1),
        icon: const Icon(Icons.add),
      ),
      if (v != null) IconButton(onPressed: () => onChanged(null), icon: const Icon(Icons.clear)),
    ]);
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
  final _focus = FocusNode();

  @override
  void initState() {
    super.initState();
    // Ao tocar num "N/A" pré-preenchido, fica todo selecionado: escrever substitui-o.
    _focus.addListener(() {
      if (_focus.hasFocus && _ctrl.text == kNotApplicable) {
        _ctrl.selection = TextSelection(baseOffset: 0, extentOffset: _ctrl.text.length);
      }
    });
  }

  @override
  void dispose() {
    _ctrl.dispose();
    _focus.dispose();
    super.dispose();
  }

  Object? _parse(String s) {
    final t = s.trim();
    if (t.isEmpty) return null;
    if (t.toUpperCase() == kNotApplicable && widget.field.type.acceptsNotApplicable) return kNotApplicable;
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
      focusNode: _focus,
      minLines: type == FieldType.longText ? 3 : 1,
      maxLines: type == FieldType.longText ? 8 : 1,
      keyboardType: switch (type) {
        FieldType.integer => TextInputType.number,
        FieldType.decimal => const TextInputType.numberWithOptions(decimal: true),
        FieldType.phone => TextInputType.phone,
        FieldType.email => TextInputType.emailAddress,
        FieldType.longText => TextInputType.multiline,
        _ => TextInputType.text,
      },
      textCapitalization: numeric || type == FieldType.email || type == FieldType.phone
          ? TextCapitalization.none
          : TextCapitalization.sentences,
      maxLength: (widget.field.config['max_length'] as num?)?.toInt(),
      decoration: InputDecoration(
        labelText: widget.label,
        helperText: widget.field.helpText,
        errorText: widget.error,
        suffixText: widget.field.unit,
        // Volta a "N/A" com um toque (o teclado numérico não tem letras).
        suffixIcon: widget.field.required && type.acceptsNotApplicable && _ctrl.text != kNotApplicable
            ? TextButton(
                onPressed: () {
                  _ctrl.text = kNotApplicable;
                  widget.onChanged(kNotApplicable);
                  setState(() {});
                },
                child: const Text(kNotApplicable),
              )
            : null,
      ),
      onChanged: (s) {
        widget.onChanged(_parse(s));
        setState(() {}); // mostra/esconde o botão N/A
      },
    );
  }
}

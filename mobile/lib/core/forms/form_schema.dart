import 'condition_evaluator.dart';

/// Snapshot de formulário publicado pelo servidor (ver docs/ARQUITETURA.md §4.3).
class FormSchema {
  FormSchema({required this.version, required this.sections});

  final int version;
  final List<FormSection> sections;

  factory FormSchema.fromJson(Map<String, dynamic> j) => FormSchema(
        version: (j['version'] as num?)?.toInt() ?? 1,
        sections: ((j['sections'] as List?) ?? const [])
            .map((s) => FormSection.fromJson((s as Map).cast<String, dynamic>()))
            .toList(),
      );

  Iterable<FormFieldDef> get fields => sections.expand((s) => s.fields);
}

class FormSection {
  FormSection({required this.key, required this.label, required this.fields});

  final String key;
  final String label;
  final List<FormFieldDef> fields;

  factory FormSection.fromJson(Map<String, dynamic> j) => FormSection(
        key: j['key'] as String,
        label: j['label'] as String,
        fields: ((j['fields'] as List?) ?? const [])
            .map((f) => FormFieldDef.fromJson((f as Map).cast<String, dynamic>()))
            .toList(),
      );
}

class FieldOption {
  const FieldOption(this.value, this.label);
  final String value;
  final String label;
}

enum FieldType {
  text,
  longText,
  integer,
  decimal,
  boolean,
  singleSelect,
  multiSelect,
  date,
  time,
  photo,
  gps,
  unknown;

  static FieldType parse(String? v) => switch (v) {
        'text' => text,
        'long_text' => longText,
        'integer' => integer,
        'decimal' => decimal,
        'boolean' => boolean,
        'single_select' => singleSelect,
        'multi_select' => multiSelect,
        'date' => date,
        'time' => time,
        'photo' => photo,
        'gps' => gps,
        _ => unknown,
      };

  /// Estes tipos vivem nas colunas do registo / tabela de fotos, não em form_data.
  bool get storedOutsideFormData => this == photo || this == gps;
}

class FormFieldDef {
  FormFieldDef({
    required this.key,
    required this.label,
    required this.type,
    required this.required,
    required this.options,
    this.showIf,
    this.helpText,
  });

  final String key;
  final String label;
  final FieldType type;
  final bool required;
  final List<FieldOption> options;
  final Map<String, dynamic>? showIf;
  final String? helpText;

  factory FormFieldDef.fromJson(Map<String, dynamic> j) => FormFieldDef(
        key: j['key'] as String,
        label: j['label'] as String,
        type: FieldType.parse(j['type'] as String?),
        required: j['required'] == true,
        options: ((j['options'] as List?) ?? const [])
            .map((o) => FieldOption('${(o as Map)['value']}', '${o['label']}'))
            .toList(),
        showIf: (j['show_if'] as Map?)?.cast<String, dynamic>(),
        helpText: j['help_text'] as String?,
      );
}

/// Validação local — mesmas regras que backend/app/Services/Forms/FormDataValidator.php,
/// para o técnico corrigir no terreno em vez de receber uma recusa na sincronização.
class FormValidator {
  const FormValidator([this._conditions = const ConditionEvaluator()]);

  final ConditionEvaluator _conditions;

  bool isVisible(FormFieldDef f, Map<String, dynamic> data) => _conditions.passes(f.showIf, data);

  /// Remove campos ocultos e vazios — é isto que se guarda e envia.
  Map<String, dynamic> normalize(FormSchema schema, Map<String, dynamic> data) => {
        for (final f in schema.fields)
          if (!f.type.storedOutsideFormData && isVisible(f, data) && !_isEmpty(data[f.key])) f.key: data[f.key],
      };

  /// Devolve field_key → mensagem. Vazio = válido.
  Map<String, String> validate(FormSchema schema, Map<String, dynamic> data, {bool requireComplete = true}) {
    final errors = <String, String>{};
    for (final f in schema.fields) {
      if (f.type.storedOutsideFormData || !isVisible(f, data)) continue;
      final v = data[f.key];
      // Tipo criado no servidor que esta versão da app não conhece: nunca saltar a pergunta em silêncio.
      if (f.type == FieldType.unknown) {
        if (requireComplete && f.required && _isEmpty(v)) errors[f.key] = 'Atualize a aplicação para responder';
        continue;
      }
      if (_isEmpty(v)) {
        if (requireComplete && f.required) errors[f.key] = 'Obrigatório';
        continue;
      }
      final ok = switch (f.type) {
        FieldType.integer => v is int,
        FieldType.decimal => v is num,
        FieldType.boolean => v is bool,
        FieldType.singleSelect => f.options.any((o) => o.value == v),
        FieldType.multiSelect => v is List && v.every((x) => f.options.any((o) => o.value == x)),
        _ => true,
      };
      if (!ok) errors[f.key] = 'Valor inválido';
    }
    return errors;
  }

  bool _isEmpty(Object? v) => v == null || (v is String && v.trim().isEmpty) || (v is List && v.isEmpty);
}

/// Troca as chaves técnicas numa mensagem de erro do servidor pelo nome da pergunta:
/// "Dados inválidos: contentor_capacidade" → "Dados inválidos: Capacidade (L)".
String humanSyncError(String error, FormSchema? schema) {
  if (schema == null) return error;
  var out = error;
  for (final f in schema.fields) {
    out = out.replaceAll(RegExp(r'\b' + RegExp.escape(f.key) + r'\b'), f.label);
  }
  return out;
}

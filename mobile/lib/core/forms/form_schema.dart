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
  const FieldOption(this.value, this.label, {this.hidden = false});
  final String value;
  final String label;

  /// Retirada depois de haver respostas: não é oferecida em registos novos.
  final bool hidden;
}

enum FieldType {
  text,
  longText,
  integer,
  decimal,
  boolean,
  singleSelect,
  multiSelect,
  rating,
  slider,
  counter,
  date,
  time,
  phone,
  email,
  note,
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
        'rating' => rating,
        'slider' => slider,
        'counter' => counter,
        'date' => date,
        'time' => time,
        'phone' => phone,
        'email' => email,
        'note' => note,
        'photo' => photo,
        'gps' => gps,
        _ => unknown,
      };

  /// Estes tipos vivem nas colunas do registo / tabela de fotos, ou não têm resposta (nota).
  bool get storedOutsideFormData => this == photo || this == gps || this == note;

  /// Aceitam "N/A" ("não se aplica") como resposta — igual a FieldType::acceptsNotApplicable no servidor.
  bool get acceptsNotApplicable =>
      this == integer || this == decimal || this == text || this == longText || this == phone || this == email;
}

/// Resposta "não se aplica" (docs/FORMULARIOS.md).
const kNotApplicable = 'N/A';

/// Valores por omissão das perguntas OBRIGATÓRIAS num registo novo (docs/FORMULARIOS.md, "Valores por omissão").
/// O técnico pode sempre alterá-los; perguntas opcionais começam vazias.
class FormDefaults {
  const FormDefaults._();

  static Map<String, dynamic> forNewRecord(FormSchema schema, {DateTime? now}) {
    final t = now ?? DateTime.now();
    String two(int n) => n.toString().padLeft(2, '0');
    final out = <String, dynamic>{};

    for (final f in schema.fields) {
      if (!f.required || f.type.storedOutsideFormData) continue;
      final offered = f.options.where((o) => !o.hidden);

      // Valor escolhido pelo administrador (config.default), se ainda for válido para a pergunta.
      final custom = _custom(f, offered);
      if (custom != null) {
        out[f.key] = custom;
        continue;
      }

      final value = switch (f.type) {
        FieldType.counter => (f.min ?? 0).toInt(),
        FieldType.slider => f.min ?? 0,
        FieldType.integer => f.min?.toInt() ?? kNotApplicable,
        FieldType.decimal => f.min ?? kNotApplicable,
        FieldType.boolean => false,
        FieldType.singleSelect => offered.isEmpty ? null : offered.first.value,
        FieldType.multiSelect => offered.isEmpty ? null : [offered.first.value],
        FieldType.date => '${t.year}-${two(t.month)}-${two(t.day)}',
        FieldType.time => '${two(t.hour)}:${two(t.minute)}',
        FieldType.text || FieldType.longText || FieldType.phone || FieldType.email => kNotApplicable,
        _ => null, // classificação, tipos desconhecidos: o técnico escolhe
      };
      if (value != null) out[f.key] = value;
    }
    return out;
  }

  /// config.default da pergunta, no formato da resposta; null se não houver ou já não for válido
  /// (ex.: uma opção entretanto ocultada) — nesse caso aplica-se a regra automática.
  static Object? _custom(FormFieldDef f, Iterable<FieldOption> offered) {
    final d = f.config['default'];
    if (d == null) return null;
    bool inRange(num n, num? min, num? max) => (min == null || n >= min) && (max == null || n <= max);
    final ok = offered.map((o) => o.value).toSet();

    return switch (f.type) {
      FieldType.singleSelect => ok.contains('$d') ? '$d' : null,
      FieldType.multiSelect => d is List && d.isNotEmpty && d.every((x) => ok.contains('$x')) ? [for (final x in d) '$x'] : null,
      FieldType.boolean => d is bool ? d : null,
      FieldType.rating => d is num && d % 1 == 0 && inRange(d, 1, f.ratingMax) ? d.toInt() : null,
      FieldType.counter => d is num && d % 1 == 0 && inRange(d, f.min ?? 0, f.max) ? d.toInt() : null,
      FieldType.slider => d is num && inRange(d, f.min ?? 0, f.max ?? 100) ? d : null,
      FieldType.integer => d == kNotApplicable ? d : (d is num && d % 1 == 0 && inRange(d, f.min, f.max) ? d.toInt() : null),
      FieldType.decimal => d == kNotApplicable ? d : (d is num && inRange(d, f.min, f.max) ? d : null),
      FieldType.text || FieldType.longText || FieldType.phone || FieldType.email => d is String && d.trim().isNotEmpty ? d.trim() : null,
      _ => null,
    };
  }
}

class FormFieldDef {
  FormFieldDef({
    required this.key,
    required this.label,
    required this.type,
    required this.required,
    required this.options,
    this.config = const {},
    this.showIf,
    this.helpText,
  });

  final String key;
  final String label;
  final FieldType type;
  final bool required;
  final List<FieldOption> options;

  /// Configuração por tipo: min, max, step, unit, max_length, low_label, high_label.
  final Map<String, dynamic> config;
  final Map<String, dynamic>? showIf;
  final String? helpText;

  num? get min => config['min'] as num?;
  num? get max => config['max'] as num?;
  String? get unit => config['unit'] as String?;

  /// Escala da classificação (1..N), 5 por omissão.
  int get ratingMax => (config['max'] as num?)?.toInt() ?? 5;

  factory FormFieldDef.fromJson(Map<String, dynamic> j) => FormFieldDef(
        key: j['key'] as String,
        label: j['label'] as String,
        type: FieldType.parse(j['type'] as String?),
        required: j['required'] == true,
        options: ((j['options'] as List?) ?? const [])
            .map((o) => FieldOption('${(o as Map)['value']}', '${o['label']}', hidden: o['hidden'] == true))
            .toList(),
        config: (j['config'] as Map?)?.cast<String, dynamic>() ?? const {},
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
      bool inRange(num n, num? min, num? max) => (min == null || n >= min) && (max == null || n <= max);
      if (v == kNotApplicable && f.type.acceptsNotApplicable) continue;
      final ok = switch (f.type) {
        FieldType.integer => v is int && inRange(v, f.min, f.max),
        FieldType.counter => v is int && inRange(v, f.min ?? 0, f.max),
        FieldType.decimal => v is num && inRange(v, f.min, f.max),
        FieldType.slider => v is num && inRange(v, f.min ?? 0, f.max ?? 100),
        FieldType.rating => v is int && inRange(v, 1, f.ratingMax),
        FieldType.boolean => v is bool,
        FieldType.singleSelect => f.options.any((o) => o.value == v),
        FieldType.multiSelect => v is List && v.every((x) => f.options.any((o) => o.value == x)),
        FieldType.phone => v is String && RegExp(r'^\+?[0-9 ()\-]{6,20}$').hasMatch(v.trim()),
        FieldType.email => v is String && RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(v.trim()),
        FieldType.text || FieldType.longText =>
          v is String && (f.config['max_length'] == null || v.length <= (f.config['max_length'] as num)),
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

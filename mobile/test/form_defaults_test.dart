import 'package:flutter_test/flutter_test.dart';
import 'package:geotrack/core/forms/form_schema.dart';

/// Regras de docs/FORMULARIOS.md, "Valores por omissão" (mesmas que o servidor aceita).
void main() {
  Map<String, dynamic> f(String key, String type, {bool req = true, Map<String, dynamic>? config, List<String>? opts}) => {
        'key': key, 'label': key, 'type': type, 'required': req,
        'config': ?config,
        if (opts != null) 'options': [for (final o in opts) {'value': o, 'label': o}],
      };
  FormSchema schema(List<Map<String, dynamic>> fields) =>
      FormSchema.fromJson({'version': 1, 'sections': [{'key': 's', 'label': 'S', 'fields': fields}]});

  test('obrigatórias recebem o valor por omissão do seu tipo', () {
    final d = FormDefaults.forNewRecord(schema([
      f('c', 'counter', config: {'min': 0}), f('i', 'integer'), f('i1', 'integer', config: {'min': 1}),
      f('b', 'boolean'), f('u', 'single_select', opts: ['a', 'b']), f('m', 'multi_select', opts: ['x', 'y']),
      f('t', 'text'), f('e', 'email'), f('d', 'date'), f('h', 'time'), f('r', 'rating'), f('o', 'text', req: false),
    ]), now: DateTime(2026, 10, 2, 9, 5));

    expect(d, {
      'c': 0, 'i': kNotApplicable, 'i1': 1, 'b': false, 'u': 'a', 'm': ['x'],
      't': kNotApplicable, 'e': kNotApplicable, 'd': '2026-10-02', 'h': '09:05',
    });
  });

  test('N/A só é válido em números e textos', () {
    final s = schema([f('i', 'integer'), f('c', 'counter')]);
    final errors = const FormValidator().validate(s, {'i': kNotApplicable, 'c': kNotApplicable});
    expect(errors.containsKey('i'), isFalse);
    expect(errors['c'], 'Valor inválido');
  });

  test('valor escolhido pelo administrador ganha à regra automática, se for válido', () {
    final s = FormSchema.fromJson({'version': 1, 'sections': [{'key': 's', 'label': 'S', 'fields': [
      {'key': 'v', 'label': 'v', 'type': 'single_select', 'required': true, 'config': {'default': '800_l'},
       'options': [{'value': '120_l', 'label': '120 L'}, {'value': '800_l', 'label': '800 L'}]},
      {'key': 'oculta', 'label': 'o', 'type': 'single_select', 'required': true, 'config': {'default': 'x'},
       'options': [{'value': 'x', 'label': 'X', 'hidden': true}, {'value': 'y', 'label': 'Y'}]},
      {'key': 'c', 'label': 'c', 'type': 'counter', 'required': true, 'config': {'min': 0, 'max': 10, 'default': 2}},
      {'key': 'fora', 'label': 'f', 'type': 'counter', 'required': true, 'config': {'min': 0, 'max': 10, 'default': 99}},
      {'key': 'b', 'label': 'b', 'type': 'boolean', 'required': true, 'config': {'default': true}},
      {'key': 'opcional', 'label': 'p', 'type': 'text', 'required': false, 'config': {'default': 'ignorado'}},
    ]}]});
    expect(FormDefaults.forNewRecord(s), {'v': '800_l', 'oculta': 'y', 'c': 2, 'fora': 0, 'b': true});
  });
}

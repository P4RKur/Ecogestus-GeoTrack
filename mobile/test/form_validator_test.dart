import 'package:flutter_test/flutter_test.dart';
import 'package:geotrack/core/forms/form_schema.dart';

void main() {
  // Excerto do formulário São Vicente (backend/database/seeders/Forms/SaoVicenteContentoresForm.php).
  final schema = FormSchema.fromJson({
    'version': 1,
    'sections': [
      {
        'key': 'identificacao',
        'label': 'Identificação',
        'fields': [
          {
            'key': 'tipo_local',
            'label': 'Tipo de local',
            'type': 'single_select',
            'required': true,
            'options': [
              {'value': 'horeca', 'label': 'HORECA'},
              {'value': 'via_publica', 'label': 'Via pública'},
            ],
          },
          {'key': 'freguesia', 'label': 'Freguesia', 'type': 'text', 'required': true},
        ],
      },
      {
        'key': 'horeca',
        'label': 'HORECA',
        'fields': [
          {
            'key': 'horeca_nome',
            'label': 'Nome',
            'type': 'text',
            'required': true,
            'show_if': {
              'all': [
                {'field': 'tipo_local', 'op': 'eq', 'value': 'horeca'},
              ],
            },
          },
        ],
      },
      {
        'key': 'contentor',
        'label': 'Contentor',
        'fields': [
          {'key': 'contentor_numero', 'label': 'Número', 'type': 'integer', 'required': false},
        ],
      },
    ],
  });
  const v = FormValidator();

  test('campo oculto não é obrigatório e é descartado', () {
    final data = {'tipo_local': 'via_publica', 'freguesia': 'Luz', 'horeca_nome': 'Bar X'};
    expect(v.validate(schema, data), isEmpty);
    expect(v.normalize(schema, data).containsKey('horeca_nome'), isFalse);
  });

  test('campo condicional visível passa a obrigatório', () {
    expect(v.validate(schema, {'tipo_local': 'horeca', 'freguesia': 'Luz'}), {'horeca_nome': 'Obrigatório'});
  });

  test('rascunho ignora obrigatórios', () {
    expect(v.validate(schema, {}, requireComplete: false), isEmpty);
    expect(v.validate(schema, {}).keys, containsAll(['tipo_local', 'freguesia']));
  });

  test('tipos inválidos são assinalados', () {
    final errors = v.validate(schema, {'tipo_local': 'praia', 'freguesia': 'Luz', 'contentor_numero': '3a'});
    expect(errors.keys, containsAll(['tipo_local', 'contentor_numero']));
  });

  test('texto só com espaços conta como vazio', () {
    expect(v.validate(schema, {'tipo_local': 'via_publica', 'freguesia': '   '}), {'freguesia': 'Obrigatório'});
  });

  test('tipo desconhecido obrigatório pede atualização da app', () {
    final future = FormSchema.fromJson({
      'sections': [
        {
          'key': 's',
          'label': 'S',
          'fields': [
            {'key': 'assinatura', 'label': 'Assinatura', 'type': 'signature', 'required': true},
          ],
        },
      ],
    });
    expect(v.validate(future, {}), {'assinatura': 'Atualize a aplicação para responder'});
    expect(v.validate(future, {}, requireComplete: false), isEmpty);
  });

  test('erro do servidor mostra o nome da pergunta', () {
    expect(humanSyncError('Dados inválidos: tipo_local, contentor_numero', schema),
        'Dados inválidos: Tipo de local, Número');
    expect(humanSyncError('Sem acesso a este projeto', null), 'Sem acesso a este projeto');
  });
}

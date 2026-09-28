/// Avalia a lógica condicional dos campos (show_if).
///
/// Espelho de backend/app/Services/Forms/ConditionEvaluator.php — ambos são
/// testados com docs/fixtures/conditions.json. Alterar um implica alterar o outro.
class ConditionEvaluator {
  const ConditionEvaluator();

  bool passes(Map<String, dynamic>? condition, Map<String, dynamic> data) {
    if (condition == null || condition.isEmpty) return true;

    final all = condition['all'];
    if (all is List) return all.every((c) => passes((c as Map).cast<String, dynamic>(), data));

    final any = condition['any'];
    if (any is List) return any.any((c) => passes((c as Map).cast<String, dynamic>(), data));

    return _rule(condition, data);
  }

  bool _rule(Map<String, dynamic> rule, Map<String, dynamic> data) {
    final actual = data[rule['field'] ?? ''];
    final expected = rule['value'];

    return switch (rule['op'] ?? 'eq') {
      'eq' => _equals(actual, expected),
      'neq' => !_equals(actual, expected),
      'in' => _intersects(actual, _list(expected)),
      'not_in' => !_intersects(actual, _list(expected)),
      'gt' => actual is num && expected is num && actual > expected,
      'gte' => actual is num && expected is num && actual >= expected,
      'lt' => actual is num && expected is num && actual < expected,
      'lte' => actual is num && expected is num && actual <= expected,
      'filled' => !_isEmpty(actual),
      'empty' => _isEmpty(actual),
      _ => false,
    };
  }

  /// Para multi_select, "eq" significa "contém o valor".
  bool _equals(Object? actual, Object? expected) =>
      actual is List ? actual.contains(expected) : actual == expected && actual.runtimeType == expected.runtimeType;

  bool _intersects(Object? actual, List<Object?> expected) =>
      (actual is List ? actual : [actual]).any(expected.contains);

  List<Object?> _list(Object? v) => v is List ? v : [v];

  bool _isEmpty(Object? v) => v == null || v == '' || (v is List && v.isEmpty);
}

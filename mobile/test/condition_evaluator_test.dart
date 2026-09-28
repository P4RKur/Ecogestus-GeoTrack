import 'dart:convert';
import 'dart:io';

import 'package:flutter_test/flutter_test.dart';
import 'package:geotrack/core/forms/condition_evaluator.dart';

/// Mesmos casos que backend/tests/Unit/ConditionEvaluatorTest.php.
void main() {
  final cases = (jsonDecode(File('../docs/fixtures/conditions.json').readAsStringSync()) as List)
      .cast<Map<String, dynamic>>();

  for (final c in cases) {
    test(c['name'], () {
      final condition = (c['condition'] as Map?)?.cast<String, dynamic>();
      final data = (c['data'] as Map).cast<String, dynamic>();
      expect(const ConditionEvaluator().passes(condition, data), c['expected']);
    });
  }
}

import 'package:dio/dio.dart';

import '../config.dart';

/// Erros que a UI sabe explicar ao técnico, sem jargão técnico.
sealed class ApiFailure implements Exception {
  const ApiFailure(this.message);
  final String message;

  @override
  String toString() => message;
}

class OfflineFailure extends ApiFailure {
  const OfflineFailure() : super('Sem ligação ao servidor.');
}

class UnauthorizedFailure extends ApiFailure {
  const UnauthorizedFailure() : super('A sessão expirou. Entre novamente.');
}

class ValidationFailure extends ApiFailure {
  const ValidationFailure(super.message);
}

class ServerFailure extends ApiFailure {
  const ServerFailure([super.message = 'O servidor não conseguiu responder. Tente mais tarde.']);
}

class ApiClient {
  ApiClient({String? token, Dio? dio})
      : _dio = dio ??
            Dio(BaseOptions(
              baseUrl: AppConfig.apiBase,
              connectTimeout: const Duration(seconds: 10),
              receiveTimeout: const Duration(seconds: 60),
              headers: {'Accept': 'application/json'},
            )) {
    if (token != null) _dio.options.headers['Authorization'] = 'Bearer $token';
  }

  final Dio _dio;

  Future<Map<String, dynamic>> login({
    required String email,
    required String password,
    required String deviceId,
    required String deviceName,
  }) =>
      _post('/auth/login', {
        'email': email.trim().toLowerCase(),
        'password': password,
        'device_id': deviceId,
        'device_name': deviceName,
      });

  Future<void> logout() => _post('/auth/logout', const {});

  Future<Map<String, dynamic>> pull({required Map<String, int> cursors, required List<String> knownForms}) =>
      _post('/sync/pull', {'cursors': cursors, 'known_forms': knownForms});

  Future<Map<String, dynamic>> push({required String deviceId, required List<Map<String, dynamic>> records}) =>
      _post('/sync/push', {'device_id': deviceId, 'records': records});

  Future<Map<String, dynamic>> _post(String path, Object body) async {
    try {
      final res = await _dio.post<Map<String, dynamic>>(path, data: body);
      return res.data ?? const {};
    } on DioException catch (e) {
      throw _map(e);
    }
  }

  ApiFailure _map(DioException e) {
    final status = e.response?.statusCode;
    if (status == null) return const OfflineFailure();
    if (status == 401) return const UnauthorizedFailure();
    if (status == 422) {
      final data = e.response?.data;
      final errors = data is Map ? data['errors'] : null;
      final first = errors is Map && errors.isNotEmpty ? (errors.values.first as List).first : null;
      return ValidationFailure((first ?? (data is Map ? data['message'] : null) ?? 'Dados inválidos.').toString());
    }
    if (status == 429) return const ServerFailure('Demasiadas tentativas. Aguarde um minuto.');
    return const ServerFailure();
  }
}

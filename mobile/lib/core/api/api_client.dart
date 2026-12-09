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

enum PhotoUploadResult { uploaded, recordNotSynced, checksumMismatch, forbidden, retryLater }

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

  /// Devolve o utilizador atualizado (must_change_password = false).
  Future<Map<String, dynamic>> changePassword({required String current, required String password}) async {
    final res = await _post('/auth/password', {
      'current_password': current,
      'password': password,
      'password_confirmation': password,
    });
    return ((res['data'] as Map?) ?? res).cast<String, dynamic>();
  }

  Future<Map<String, dynamic>> pull({required Map<String, int> cursors, required List<String> knownForms}) =>
      _post('/sync/pull', {'cursors': cursors, 'known_forms': knownForms});

  Future<Map<String, dynamic>> push({required String deviceId, required List<Map<String, dynamic>> records}) =>
      _post('/sync/push', {'device_id': deviceId, 'records': records});

  /// Endereço temporário (30 min) de uma foto que está no servidor (de um colega, ou própria já sem o original).
  Future<String> photoUrl(String uuid, {bool thumb = false}) async {
    try {
      final res = await _dio.get<Map<String, dynamic>>('/photos/$uuid/url', queryParameters: {if (thumb) 'thumb': 1});
      return res.data!['url'] as String;
    } on DioException catch (e) {
      throw _map(e);
    }
  }

  /// Um percurso finalizado (docs/PERCURSOS.md). Recusado → [ValidationFailure] com o motivo.
  Future<Map<String, dynamic>> pushTrack(Map<String, dynamic> track) => _post('/tracks', track);

  /// Envia o ficheiro de uma foto (os metadados já seguiram no push).
  Future<PhotoUploadResult> uploadPhoto(String uuid, String path) async {
    try {
      final res = await _dio.post<Map<String, dynamic>>(
        '/photos/$uuid/file',
        data: FormData.fromMap({
          'file': await MultipartFile.fromFile(path, filename: '$uuid.jpg', contentType: DioMediaType('image', 'jpeg')),
        }),
        options: Options(sendTimeout: const Duration(minutes: 3)),
      );
      return res.statusCode == 200 ? PhotoUploadResult.uploaded : PhotoUploadResult.retryLater;
    } on DioException catch (e) {
      return switch (e.response?.statusCode) {
        409 => PhotoUploadResult.recordNotSynced,
        422 => PhotoUploadResult.checksumMismatch,
        403 => PhotoUploadResult.forbidden,
        401 => throw const UnauthorizedFailure(),
        null => throw const OfflineFailure(),
        _ => PhotoUploadResult.retryLater,
      };
    }
  }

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

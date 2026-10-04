import 'dart:convert';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:uuid/uuid.dart';

class SessionUser {
  const SessionUser({
    required this.uuid,
    required this.name,
    required this.email,
    required this.role,
    required this.initials,
    this.mustChangePassword = false,
  });

  final String uuid;
  final String name;
  final String email;
  final String role;
  final String initials;

  /// Palavra-passe definida por um administrador: tem de a trocar antes de usar a app.
  final bool mustChangePassword;

  bool get isAdmin => role == 'admin';

  factory SessionUser.fromJson(Map<String, dynamic> j) => SessionUser(
        uuid: j['uuid'] as String,
        name: j['name'] as String,
        email: j['email'] as String,
        role: j['role'] as String,
        initials: (j['initials'] as String?) ?? '',
        mustChangePassword: j['must_change_password'] == true,
      );

  SessionUser copyWith({bool? mustChangePassword}) => SessionUser(
        uuid: uuid,
        name: name,
        email: email,
        role: role,
        initials: initials,
        mustChangePassword: mustChangePassword ?? this.mustChangePassword,
      );

  Map<String, dynamic> toJson() =>
      {'uuid': uuid, 'name': name, 'email': email, 'role': role, 'initials': initials, 'must_change_password': mustChangePassword};
}

class Session {
  const Session({required this.token, required this.user});

  final String token;
  final SessionUser user;
}

/// Guarda o token no Keystore (Android) / Keychain (iOS).
///
/// A sessão sobrevive a reinícios e funciona offline: a app só pede login
/// quando não há sessão, ou quando o servidor responde 401.
class SessionStore {
  SessionStore([FlutterSecureStorage? storage]) : _storage = storage ?? const FlutterSecureStorage();

  final FlutterSecureStorage _storage;

  static const _tokenKey = 'token';
  static const _userKey = 'user';
  static const _deviceKey = 'device_id';

  Future<Session?> load() async {
    final token = await _storage.read(key: _tokenKey);
    final user = await _storage.read(key: _userKey);
    if (token == null || user == null) return null;
    return Session(token: token, user: SessionUser.fromJson(jsonDecode(user) as Map<String, dynamic>));
  }

  /// Último utilizador que entrou neste dispositivo (mesmo com o token expirado).
  Future<SessionUser?> lastUser() async {
    final user = await _storage.read(key: _userKey);
    return user == null ? null : SessionUser.fromJson(jsonDecode(user) as Map<String, dynamic>);
  }

  Future<void> save(Session s) async {
    await _storage.write(key: _tokenKey, value: s.token);
    await _storage.write(key: _userKey, value: jsonEncode(s.user.toJson()));
  }

  /// Remove só o token: o utilizador e os dados locais ficam (reautenticação após 401).
  Future<void> clearToken() => _storage.delete(key: _tokenKey);

  Future<void> clear() async {
    await _storage.delete(key: _tokenKey);
    await _storage.delete(key: _userKey);
  }

  /// Identificador estável desta instalação.
  Future<String> deviceId() async {
    final existing = await _storage.read(key: _deviceKey);
    if (existing != null) return existing;
    final id = const Uuid().v4();
    await _storage.write(key: _deviceKey, value: id);
    return id;
  }
}

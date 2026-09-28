/// Configuração de compilação.
///
/// Em desenvolvimento, apontar para o PC na mesma rede Wi-Fi:
///   flutter run --dart-define=API_URL=http://192.168.1.50:8000
class AppConfig {
  static const apiUrl = String.fromEnvironment('API_URL', defaultValue: 'http://10.0.2.2:8000');

  static String get apiBase => '$apiUrl/api/v1';
}

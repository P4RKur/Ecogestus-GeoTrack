/// Configuração de compilação.
///
/// Em desenvolvimento, apontar para o PC na mesma rede Wi-Fi:
///   flutter run --dart-define=API_URL=http://192.168.1.50:8000
class AppConfig {
  static const apiUrl = String.fromEnvironment('API_URL', defaultValue: 'http://10.0.2.2:8000');

  static String get apiBase => '$apiUrl/api/v1';

  /// Mosaicos dos mapas. OpenStreetMap serve para pouco tráfego; com mais uso, um fornecedor
  /// com chave, ex.: --dart-define=TILES_URL=https://api.maptiler.com/maps/streets-v2/256/{z}/{x}/{y}.png?key=…
  static const tilesUrl = String.fromEnvironment('TILES_URL', defaultValue: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png');

  static const tilesAttribution = String.fromEnvironment('TILES_ATTRIBUTION', defaultValue: '© OpenStreetMap');
}

import 'dart:async';

import 'package:geolocator/geolocator.dart';

/// Leitura GPS pronta a gravar num registo.
class GpsFix {
  const GpsFix({
    required this.latitude,
    required this.longitude,
    required this.accuracy,
    this.altitude,
    required this.timestamp,
    this.manual = false,
  });

  final double latitude;
  final double longitude;
  final double accuracy;
  final double? altitude;
  final DateTime timestamp;

  /// Posição ajustada à mão no mapa pelo técnico.
  final bool manual;

  factory GpsFix.fromPosition(Position p) => GpsFix(
        latitude: p.latitude,
        longitude: p.longitude,
        accuracy: p.accuracy,
        altitude: p.altitude == 0 ? null : p.altitude,
        timestamp: p.timestamp,
      );

  GpsFix movedTo(double lat, double lng) =>
      GpsFix(latitude: lat, longitude: lng, accuracy: accuracy, altitude: altitude, timestamp: DateTime.now(), manual: true);
}

enum GpsAvailability { ok, serviceDisabled, denied, deniedForever }

/// GPS com "aquecimento": começa a ouvir ao abrir a captura, guarda a melhor
/// leitura recente e, na primeira foto, fixa-a (ver docs/ARQUITETURA.md §5).
/// Funciona sem Internet — o GNSS não precisa de rede.
class GpsService {
  StreamSubscription<Position>? _sub;
  final _controller = StreamController<GpsFix>.broadcast();
  GpsFix? _best;

  Stream<GpsFix> get updates => _controller.stream;
  GpsFix? get best => _best;

  Future<GpsAvailability> ensurePermission() async {
    if (!await Geolocator.isLocationServiceEnabled()) return GpsAvailability.serviceDisabled;
    var p = await Geolocator.checkPermission();
    if (p == LocationPermission.denied) p = await Geolocator.requestPermission();
    return switch (p) {
      LocationPermission.denied => GpsAvailability.denied,
      LocationPermission.deniedForever => GpsAvailability.deniedForever,
      _ => GpsAvailability.ok,
    };
  }

  void start() {
    _sub ??= Geolocator.getPositionStream(
      locationSettings: AndroidSettings(
        accuracy: LocationAccuracy.best,
        distanceFilter: 0,
        intervalDuration: const Duration(seconds: 1),
      ),
    ).listen((p) {
      final fix = GpsFix.fromPosition(p);
      final b = _best;
      // Fica com a mais precisa, mas não com leituras antigas (> 30 s): o técnico pode estar a andar.
      if (b == null ||
          fix.accuracy <= b.accuracy ||
          DateTime.now().difference(b.timestamp) > const Duration(seconds: 30)) {
        _best = fix;
      }
      _controller.add(fix);
    }, onError: (_) {});
  }

  /// Espera até [maxWait] por uma leitura com precisão ≤ [goodAccuracy]; devolve a melhor obtida.
  Future<GpsFix?> bestFix({required double goodAccuracy, Duration maxWait = const Duration(seconds: 10)}) async {
    start();
    if (_best != null && _best!.accuracy <= goodAccuracy) return _best;
    try {
      await updates.firstWhere((f) => f.accuracy <= goodAccuracy).timeout(maxWait);
    } on TimeoutException {
      // devolve o que houver
    } on StateError {
      // stream fechado
    }
    return _best;
  }

  Future<void> dispose() async {
    await _sub?.cancel();
    await _controller.close();
  }
}

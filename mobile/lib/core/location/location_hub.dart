import 'dart:async';
import 'dart:io';

import 'package:geolocator/geolocator.dart';

/// Para que é preciso o GPS.
enum LocationDemand {
  /// Captura de um registo: posições frequentes, só com a app aberta.
  capture,

  /// Percurso: contínuo, também com o ecrã desligado (serviço em primeiro plano + notificação).
  tracking,
}

enum GpsAvailability { ok, serviceDisabled, denied, deniedForever }

/// Único dono do fluxo de posições da app.
///
/// O plugin de GPS só mantém UM fluxo de cada vez: se a captura e o percurso abrissem
/// fluxos próprios, um anularia o outro (e o percurso perderia o serviço em primeiro plano).
/// Aqui, cada funcionalidade pede o que precisa (`acquire`) e o hub escolhe a configuração
/// mais exigente: com um percurso ativo, a captura partilha o mesmo fluxo contínuo.
class LocationHub {
  final _out = StreamController<Position>.broadcast();
  final _demands = <Object, LocationDemand>{};
  StreamSubscription<Position>? _sub;
  LocationDemand? _active;

  Stream<Position> get positions => _out.stream;

  /// Última posição recebida (ponto azul "estou aqui", botão "a minha localização").
  Position? get last => _last;
  Position? _last;

  bool get isTracking => _active == LocationDemand.tracking;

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

  /// Regista uma necessidade; devolve o "bilhete" a entregar em [release].
  Object acquire(LocationDemand demand) {
    final token = Object();
    _demands[token] = demand;
    _reconfigure();
    return token;
  }

  void release(Object token) {
    _demands.remove(token);
    _reconfigure();
  }

  void _reconfigure() {
    final want = _demands.isEmpty
        ? null
        : (_demands.containsValue(LocationDemand.tracking) ? LocationDemand.tracking : LocationDemand.capture);
    if (want == _active) return;

    _sub?.cancel();
    _sub = null;
    _active = want;
    if (want == null) return;

    _sub = Geolocator.getPositionStream(locationSettings: _settings(want)).listen(
      (p) {
        _last = p;
        _out.add(p);
      },
      onError: (Object e) {
        // Serviço de localização desligado a meio, etc.: os ouvintes decidem o que mostrar.
        _out.addError(e);
      },
    );
  }

  LocationSettings _settings(LocationDemand demand) {
    final tracking = demand == LocationDemand.tracking;
    if (Platform.isIOS) {
      return AppleSettings(
        accuracy: LocationAccuracy.best,
        distanceFilter: 0,
        pauseLocationUpdatesAutomatically: false,
        allowBackgroundLocationUpdates: tracking,
        showBackgroundLocationIndicator: tracking,
        activityType: ActivityType.fitness,
      );
    }
    return AndroidSettings(
      accuracy: LocationAccuracy.best,
      distanceFilter: 0,
      intervalDuration: Duration(seconds: tracking ? 2 : 1),
      foregroundNotificationConfig: tracking
          ? const ForegroundNotificationConfig(
              notificationTitle: 'GeoTrack · percurso em curso',
              notificationText: 'A registar o seu percurso. Toque para abrir a app.',
              notificationChannelName: 'Percurso em curso',
              enableWakeLock: true,
              setOngoing: true,
            )
          : null,
    );
  }

  Future<void> dispose() async {
    await _sub?.cancel();
    await _out.close();
  }
}

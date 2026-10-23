import 'dart:async';
import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:geolocator/geolocator.dart';
import 'package:latlong2/latlong.dart';

import '../../app/providers.dart';
import '../../core/location/location_hub.dart';

/// Azul "estou aqui" (o mesmo tom do Google Maps).
const kMyLocationBlue = Color(0xFF1A73E8);

/// Sem posição nova há mais do que isto: o ponto fica cinzento (posição desatualizada).
const _stale = Duration(seconds: 30);

/// Abaixo desta velocidade não se mostra a direção (parado, o rumo do GPS não é fiável).
const _minHeadingSpeedMs = 1.0;

/// Ponto azul com a posição atual do técnico, em tempo real, ao estilo do Google Maps: círculo de
/// precisão, ponto com contorno branco, leque com a direção do movimento e deslocação suave.
///
/// Vai como filho de um FlutterMap. Enquanto estiver no ecrã pede posições ao [LocationHub] (partilha o
/// fluxo com a captura e o percurso); ao sair liberta-o. Sem permissão de localização não mostra nada
/// e não a pede — quem precisa da localização (captura, percurso) é que a pede.
class MyLocationLayer extends ConsumerStatefulWidget {
  const MyLocationLayer({super.key});

  @override
  ConsumerState<MyLocationLayer> createState() => _MyLocationLayerState();
}

class _MyLocationLayerState extends ConsumerState<MyLocationLayer> with SingleTickerProviderStateMixin {
  late final LocationHub _hub = ref.read(locationHubProvider);
  Object? _token;
  StreamSubscription<Position>? _sub;
  Timer? _staleTimer;

  Position? _pos;
  LatLng? _from;
  LatLng? _to;
  bool _isStale = false;
  late final AnimationController _move = AnimationController(vsync: this, duration: const Duration(milliseconds: 700));

  @override
  void initState() {
    super.initState();
    _start();
    // a cada 5 s: posição desatualizada? e, se ainda não arrancou (sem permissão/GPS desligado), tenta de novo
    _staleTimer = Timer.periodic(const Duration(seconds: 5), (_) {
      _checkStale();
      if (_token == null) _start();
    });
  }

  bool _starting = false;

  Future<void> _start() async {
    if (_starting || _token != null) return;
    _starting = true;
    try {
      final permission = await Geolocator.checkPermission();
      if (!mounted || permission == LocationPermission.denied || permission == LocationPermission.deniedForever) return;
      if (!await Geolocator.isLocationServiceEnabled() || !mounted) return;

      if (_hub.last != null) _onPosition(_hub.last!, animate: false);
      _token = _hub.acquire(LocationDemand.capture);
      _sub = _hub.positions.listen(_onPosition, onError: (_) {});
    } finally {
      _starting = false;
    }
  }

  void _onPosition(Position p, {bool animate = true}) {
    if (!mounted) return;
    final next = LatLng(p.latitude, p.longitude);
    setState(() {
      _from = animate && _to != null ? _current : next;
      _to = next;
      _pos = p;
      _isStale = false;
    });
    animate ? _move.forward(from: 0) : _move.value = 1;
  }

  void _checkStale() {
    final p = _pos;
    final stale = p == null || DateTime.now().difference(p.timestamp) > _stale;
    if (stale != _isStale && mounted) setState(() => _isStale = stale);
  }

  LatLng get _current {
    final a = _from!, b = _to!;
    final t = Curves.easeOut.transform(_move.value);
    return LatLng(a.latitude + (b.latitude - a.latitude) * t, a.longitude + (b.longitude - a.longitude) * t);
  }

  @override
  void dispose() {
    _staleTimer?.cancel();
    _sub?.cancel();
    if (_token != null) _hub.release(_token!);
    _move.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final p = _pos;
    if (p == null || _to == null) return const SizedBox.shrink();
    final color = _isStale ? Colors.grey : kMyLocationBlue;
    final showHeading = !_isStale && p.speed >= _minHeadingSpeedMs && p.heading >= 0;

    return AnimatedBuilder(
      animation: _move,
      builder: (context, _) {
        final at = _current;
        return Stack(children: [
          // precisão (em metros, acompanha o zoom)
          CircleLayer(circles: [
            CircleMarker(
              point: at,
              radius: p.accuracy.clamp(3, 500).toDouble(),
              useRadiusInMeter: true,
              color: color.withValues(alpha: .15),
              borderColor: color.withValues(alpha: .35),
              borderStrokeWidth: 1,
            ),
          ]),
          MarkerLayer(markers: [
            if (showHeading)
              Marker(
                point: at,
                width: 72,
                height: 72,
                child: IgnorePointer(
                  child: Transform.rotate(
                    angle: p.heading * math.pi / 180,
                    child: const CustomPaint(painter: _HeadingPainter(kMyLocationBlue)),
                  ),
                ),
              ),
            Marker(
              point: at,
              width: 22,
              height: 22,
              child: IgnorePointer(
                child: Container(
                  decoration: BoxDecoration(
                    color: color,
                    shape: BoxShape.circle,
                    border: Border.all(color: Colors.white, width: 3),
                    boxShadow: const [BoxShadow(color: Colors.black38, blurRadius: 4, offset: Offset(0, 1))],
                  ),
                ),
              ),
            ),
          ]),
        ]);
      },
    );
  }
}

/// Leque da direção do movimento, a apontar para cima (norte) antes de rodar.
class _HeadingPainter extends CustomPainter {
  const _HeadingPainter(this.color);

  final Color color;

  @override
  void paint(Canvas canvas, Size size) {
    final c = size.center(Offset.zero);
    final r = size.width / 2;
    final rect = Rect.fromCircle(center: c, radius: r);
    final paint = Paint()
      ..shader = RadialGradient(colors: [color.withValues(alpha: .45), color.withValues(alpha: 0)]).createShader(rect);
    const spread = 50 * math.pi / 180;
    canvas.drawArc(rect, -math.pi / 2 - spread / 2, spread, true, paint);
  }

  @override
  bool shouldRepaint(covariant _HeadingPainter old) => old.color != color;
}

/// Botão "a minha localização": centra o mapa na posição atual (ponto azul).
class MyLocationButton extends ConsumerWidget {
  const MyLocationButton({super.key, required this.controller, this.zoom = 17, this.onCentered});

  final MapController controller;
  final double zoom;

  /// Ex.: voltar a seguir a posição no percurso em direto.
  final VoidCallback? onCentered;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return FloatingActionButton.small(
      heroTag: null,
      tooltip: 'A minha localização',
      backgroundColor: Colors.white,
      foregroundColor: kMyLocationBlue,
      onPressed: () async {
        final hub = ref.read(locationHubProvider);
        var p = hub.last;
        if (p == null) {
          final availability = await hub.ensurePermission();
          if (availability != GpsAvailability.ok) {
            if (context.mounted) {
              ScaffoldMessenger.of(context).showSnackBar(SnackBar(
                content: Text(availability == GpsAvailability.serviceDisabled
                    ? 'A localização do telemóvel está desligada.'
                    : 'Sem permissão de localização. Autorize nas definições do telemóvel.'),
              ));
            }
            return;
          }
          try {
            p = await Geolocator.getCurrentPosition(
              locationSettings: const LocationSettings(accuracy: LocationAccuracy.high, timeLimit: Duration(seconds: 10)),
            );
          } catch (_) {
            if (context.mounted) {
              ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Ainda sem posição GPS. Tente de novo.')));
            }
            return;
          }
        }
        try {
          controller.move(LatLng(p.latitude, p.longitude), math.max(controller.camera.zoom, zoom));
        } catch (_) {}
        onCentered?.call();
      },
      child: const Icon(Icons.my_location),
    );
  }
}

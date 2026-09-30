import 'package:intl/intl.dart';

/// "1 h 05 min", "12 min", "4 min 50 s", "40 s" (abaixo de 10 min os segundos contam)
String formatDuration(int seconds) {
  final h = seconds ~/ 3600;
  final m = (seconds % 3600) ~/ 60;
  final s = seconds % 60;
  if (h > 0) return '$h h ${m.toString().padLeft(2, '0')} min';
  if (m >= 10) return '$m min';
  if (m > 0) return s > 0 ? '$m min $s s' : '$m min';
  return '$seconds s';
}

/// Cronómetro "01:23:45".
String formatClock(Duration d) {
  String two(int n) => n.toString().padLeft(2, '0');
  return '${two(d.inHours)}:${two(d.inMinutes % 60)}:${two(d.inSeconds % 60)}';
}

final _km = NumberFormat('#,##0.00', 'pt_PT');
final _m = NumberFormat('#,##0', 'pt_PT');
final _speed = NumberFormat('0.0', 'pt_PT');

/// "1,25 km" · "420 m"
String formatDistance(double meters) => meters >= 1000 ? '${_km.format(meters / 1000)} km' : '${_m.format(meters)} m';

String formatSpeed(double kmh) => '${_speed.format(kmh)} km/h';

String formatTime(DateTime t) => DateFormat('HH:mm', 'pt_PT').format(t.toLocal());

String formatDay(DateTime t) => DateFormat("d MMM, HH:mm", 'pt_PT').format(t.toLocal());

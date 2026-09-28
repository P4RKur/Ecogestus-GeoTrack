import 'package:flutter/material.dart';

import '../../app/theme.dart';

/// Semáforo de precisão GPS, com limiares definidos por projeto.
({Color color, String label}) gpsQuality(double? accuracy, {required double good, required double max}) {
  if (accuracy == null) return (color: Colors.grey, label: 'Sem GPS');
  final m = '${accuracy.toStringAsFixed(0)} m';
  if (accuracy <= good) return (color: AppTheme.ok, label: 'Boa · $m');
  if (accuracy <= max) return (color: AppTheme.warn, label: 'Razoável · $m');
  return (color: AppTheme.danger, label: 'Fraca · $m');
}

class GpsChip extends StatelessWidget {
  const GpsChip({super.key, required this.accuracy, required this.good, required this.max, this.searching = false});

  final double? accuracy;
  final double good;
  final double max;
  final bool searching;

  @override
  Widget build(BuildContext context) {
    final q = gpsQuality(accuracy, good: good, max: max);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
      decoration: BoxDecoration(color: Colors.black.withValues(alpha: 0.6), borderRadius: BorderRadius.circular(20)),
      child: Row(mainAxisSize: MainAxisSize.min, children: [
        if (searching && accuracy == null)
          const SizedBox.square(dimension: 14, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
        else
          Icon(Icons.gps_fixed, size: 16, color: q.color),
        const SizedBox(width: 6),
        Text(searching && accuracy == null ? 'A procurar GPS…' : 'GPS: ${q.label}',
            style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w600)),
      ]),
    );
  }
}

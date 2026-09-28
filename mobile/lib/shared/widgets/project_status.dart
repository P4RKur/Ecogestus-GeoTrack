import 'package:flutter/material.dart';

import '../../app/theme.dart';

({String label, Color color}) projectStatus(String status) => switch (status) {
      'active' => (label: 'Ativo', color: AppTheme.ok),
      'paused' => (label: 'Em pausa', color: AppTheme.warn),
      'completed' => (label: 'Concluído', color: Colors.blueGrey),
      _ => (label: 'Rascunho', color: Colors.grey),
    };

class ProjectStatusChip extends StatelessWidget {
  const ProjectStatusChip(this.status, {super.key});

  final String status;

  @override
  Widget build(BuildContext context) {
    final s = projectStatus(status);
    return Row(mainAxisSize: MainAxisSize.min, children: [
      Container(width: 10, height: 10, decoration: BoxDecoration(color: s.color, shape: BoxShape.circle)),
      const SizedBox(width: 6),
      Text(s.label, style: TextStyle(color: s.color, fontWeight: FontWeight.w600)),
    ]);
  }
}

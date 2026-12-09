import 'package:flutter/material.dart';

import '../../app/theme.dart';

({String label, GeoTone tone}) projectStatus(String status) => switch (status) {
      'active' => (label: 'Ativo', tone: GeoTone.ok),
      'paused' => (label: 'Em pausa', tone: GeoTone.warn),
      'completed' => (label: 'Concluído', tone: GeoTone.info),
      _ => (label: 'Rascunho', tone: GeoTone.neutral),
    };

class ProjectStatusChip extends StatelessWidget {
  const ProjectStatusChip(this.status, {super.key});

  final String status;

  @override
  Widget build(BuildContext context) {
    final s = projectStatus(status);
    return GeoBadge(s.label, tone: s.tone);
  }
}

/// Quadrado com o prefixo do código do projeto (ex.: "SV"), como os cartões de projeto do painel.
class ProjectMonogram extends StatelessWidget {
  const ProjectMonogram(this.prefix, {super.key, this.size = 48, this.onDark = false});

  final String prefix;
  final double size;

  /// Sobre o cabeçalho escuro do projeto.
  final bool onDark;

  @override
  Widget build(BuildContext context) {
    final dark = onDark || Theme.of(context).brightness == Brightness.dark;
    final text = prefix.length > 3 ? prefix.substring(0, 3) : prefix;
    return Container(
      width: size,
      height: size,
      alignment: Alignment.center,
      decoration: BoxDecoration(
        color: dark ? const Color(0x2662C6A6) : AppTheme.brandPale,
        borderRadius: BorderRadius.circular(size * 0.28),
      ),
      child: Text(
        text.toUpperCase(),
        style: TextStyle(
          fontFamily: AppTheme.headingFont,
          fontWeight: FontWeight.w800,
          fontSize: size * (text.length > 2 ? 0.3 : 0.36),
          color: dark ? AppTheme.brandLight : AppTheme.brandDark,
        ),
      ),
    );
  }
}

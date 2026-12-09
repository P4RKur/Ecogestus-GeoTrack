import 'package:flutter/material.dart';

/// Identidade EcoGestus GeoTrack, com os tokens do protótipo Figma (os mesmos do painel:
/// backend/app/Filament/Support/GeoColors.php). Verde como acento, superfícies neutras e
/// alto contraste (a app é usada ao sol). Botões grandes para uso com uma mão.
/// Modo claro/escuro segue o telemóvel.
class AppTheme {
  // Marca (Figma: --green, --green-dark, --green-pale, --sidebar)
  static const brand = Color(0xFF0D806B);
  static const brandDark = Color(0xFF075F51);
  static const brandPale = Color(0xFFE6F3EF);
  static const brandLight = Color(0xFF62C6A6); // acento sobre fundos escuros
  static const sidebar = Color(0xFF102B26);

  // Neutros (Figma: --ink, --muted, --line, --soft, --canvas)
  static const ink = Color(0xFF172521);
  static const muted = Color(0xFF6D7B77);
  static const line = Color(0xFFDFE7E3);
  static const soft = Color(0xFFF4F7F5);
  static const canvas = Color(0xFFF7F9F8);

  // Estados: tons médios, legíveis como ícone/ponto em fundo claro e escuro.
  // Para texto use GeoBadge / AppTheme.toneText, que escurecem ou clareiam conforme o modo.
  static const ok = brand;
  static const warn = Color(0xFFCA8225);
  static const danger = Color(0xFFC44F48);
  static const info = Color(0xFF2F78B7);

  static const bodyFont = 'DM Sans';
  static const headingFont = 'Manrope';

  static ThemeData light() => _build(Brightness.light);
  static ThemeData dark() => _build(Brightness.dark);

  static ColorScheme _scheme(Brightness b) {
    if (b == Brightness.light) {
      return const ColorScheme(
        brightness: Brightness.light,
        primary: brand,
        onPrimary: Colors.white,
        primaryContainer: brandPale,
        onPrimaryContainer: brandDark,
        secondary: sidebar,
        onSecondary: Colors.white,
        secondaryContainer: Color(0xFFDCEBE5),
        onSecondaryContainer: sidebar,
        tertiary: info,
        onTertiary: Colors.white,
        error: danger,
        onError: Colors.white,
        errorContainer: Color(0xFFF9E7E6),
        onErrorContainer: Color(0xFF8E2F2A),
        surface: Colors.white,
        onSurface: ink,
        onSurfaceVariant: muted,
        surfaceDim: Color(0xFFE8EEEB),
        surfaceBright: Colors.white,
        surfaceContainerLowest: Colors.white,
        surfaceContainerLow: canvas,
        surfaceContainer: soft,
        surfaceContainerHigh: Color(0xFFEEF3F1),
        surfaceContainerHighest: Color(0xFFE8EEEB),
        outline: Color(0xFFC6D2CD),
        outlineVariant: line,
        inverseSurface: ink,
        onInverseSurface: Colors.white,
        inversePrimary: brandLight,
        shadow: Colors.black,
        scrim: Colors.black,
      );
    }
    return const ColorScheme(
      brightness: Brightness.dark,
      primary: brandLight,
      onPrimary: Color(0xFF05241F),
      primaryContainer: Color(0xFF0A4D42),
      onPrimaryContainer: Color(0xFFCBE8DE),
      secondary: Color(0xFF9BD3C1),
      onSecondary: Color(0xFF05241F),
      secondaryContainer: Color(0xFF1B443B),
      onSecondaryContainer: Color(0xFFCBE8DE),
      tertiary: Color(0xFF8EBFE8),
      onTertiary: Color(0xFF0C2A44),
      error: Color(0xFFEE9A94),
      onError: Color(0xFF4A1210),
      errorContainer: Color(0xFF5A2421),
      onErrorContainer: Color(0xFFF9D9D6),
      surface: Color(0xFF13201C),
      onSurface: Color(0xFFE9EFEC),
      onSurfaceVariant: Color(0xFF9AA8A3),
      surfaceDim: Color(0xFF0C1714),
      surfaceBright: Color(0xFF26332F),
      surfaceContainerLowest: Color(0xFF0A1311),
      surfaceContainerLow: Color(0xFF0C1714),
      surfaceContainer: Color(0xFF13201C),
      surfaceContainerHigh: Color(0xFF1A2925),
      surfaceContainerHighest: Color(0xFF22322D),
      outline: Color(0xFF52605C),
      outlineVariant: Color(0xFF26332F),
      inverseSurface: Color(0xFFE9EFEC),
      onInverseSurface: ink,
      inversePrimary: brand,
      shadow: Colors.black,
      scrim: Colors.black,
    );
  }

  static TextTheme _text(TextTheme base, ColorScheme s) {
    TextStyle? heading(TextStyle? t, FontWeight w) =>
        t?.copyWith(fontFamily: headingFont, fontWeight: w, letterSpacing: -0.2, color: s.onSurface);
    final body = base.apply(fontFamily: bodyFont, bodyColor: s.onSurface, displayColor: s.onSurface);
    return body.copyWith(
      displayLarge: heading(body.displayLarge, FontWeight.w800),
      displayMedium: heading(body.displayMedium, FontWeight.w800),
      displaySmall: heading(body.displaySmall, FontWeight.w800),
      headlineLarge: heading(body.headlineLarge, FontWeight.w800),
      headlineMedium: heading(body.headlineMedium, FontWeight.w800),
      headlineSmall: heading(body.headlineSmall, FontWeight.w700),
      titleLarge: heading(body.titleLarge, FontWeight.w700),
      titleMedium: body.titleMedium?.copyWith(fontWeight: FontWeight.w600),
      titleSmall: body.titleSmall?.copyWith(fontWeight: FontWeight.w600),
      labelLarge: body.labelLarge?.copyWith(fontWeight: FontWeight.w600),
      bodySmall: body.bodySmall?.copyWith(color: s.onSurfaceVariant),
    );
  }

  static ThemeData _build(Brightness b) {
    final s = _scheme(b);
    final light = b == Brightness.light;
    final base = ThemeData(brightness: b, useMaterial3: true);
    final text = _text(base.textTheme, s);
    final radius12 = BorderRadius.circular(12);

    return ThemeData(
      colorScheme: s,
      useMaterial3: true,
      fontFamily: bodyFont,
      textTheme: text,
      visualDensity: VisualDensity.standard,
      scaffoldBackgroundColor: s.surfaceContainerLow,
      dividerTheme: DividerThemeData(color: s.outlineVariant, space: 1, thickness: 1),
      appBarTheme: AppBarTheme(
        centerTitle: false,
        backgroundColor: light ? Colors.white : s.surfaceContainerLow,
        foregroundColor: s.onSurface,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        scrolledUnderElevation: 0,
        shape: Border(bottom: BorderSide(color: s.outlineVariant)),
        titleTextStyle: text.titleLarge?.copyWith(fontSize: 20),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          minimumSize: const Size.fromHeight(56),
          textStyle: const TextStyle(fontFamily: bodyFont, fontSize: 17, fontWeight: FontWeight.w700),
          shape: RoundedRectangleBorder(borderRadius: radius12),
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          minimumSize: const Size.fromHeight(52),
          backgroundColor: light ? Colors.white : null,
          side: BorderSide(color: s.outline),
          textStyle: const TextStyle(fontFamily: bodyFont, fontSize: 16, fontWeight: FontWeight.w600),
          shape: RoundedRectangleBorder(borderRadius: radius12),
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(
          textStyle: const TextStyle(fontFamily: bodyFont, fontWeight: FontWeight.w600),
        ),
      ),
      segmentedButtonTheme: SegmentedButtonThemeData(
        style: SegmentedButton.styleFrom(
          selectedBackgroundColor: s.primaryContainer,
          selectedForegroundColor: s.onPrimaryContainer,
          side: BorderSide(color: s.outline),
          textStyle: const TextStyle(fontFamily: bodyFont, fontWeight: FontWeight.w600),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: light ? Colors.white : s.surfaceContainerHigh,
        border: OutlineInputBorder(borderRadius: radius12, borderSide: BorderSide(color: s.outline)),
        enabledBorder: OutlineInputBorder(borderRadius: radius12, borderSide: BorderSide(color: s.outline)),
        focusedBorder: OutlineInputBorder(borderRadius: radius12, borderSide: BorderSide(color: s.primary, width: 2)),
        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
      ),
      cardTheme: CardThemeData(
        elevation: 0,
        margin: EdgeInsets.zero,
        color: s.surface,
        surfaceTintColor: Colors.transparent,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(16),
          side: BorderSide(color: s.outlineVariant),
        ),
      ),
      listTileTheme: ListTileThemeData(
        titleTextStyle: text.titleMedium,
        subtitleTextStyle: text.bodySmall?.copyWith(fontSize: 13.5),
      ),
      chipTheme: ChipThemeData(
        side: BorderSide(color: s.outlineVariant),
        labelStyle: text.labelLarge,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(999)),
      ),
      navigationBarTheme: NavigationBarThemeData(
        height: 68,
        backgroundColor: light ? Colors.white : s.surfaceContainerLow,
        surfaceTintColor: Colors.transparent,
        indicatorColor: s.primaryContainer,
        iconTheme: WidgetStateProperty.resolveWith((st) => IconThemeData(
              color: st.contains(WidgetState.selected) ? s.onPrimaryContainer : s.onSurfaceVariant,
            )),
        labelTextStyle: WidgetStateProperty.resolveWith((st) => TextStyle(
              fontFamily: bodyFont,
              fontSize: 12.5,
              fontWeight: st.contains(WidgetState.selected) ? FontWeight.w700 : FontWeight.w500,
              color: st.contains(WidgetState.selected) ? s.onSurface : s.onSurfaceVariant,
            )),
      ),
      floatingActionButtonTheme: FloatingActionButtonThemeData(
        backgroundColor: s.primary,
        foregroundColor: s.onPrimary,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      ),
      snackBarTheme: SnackBarThemeData(
        behavior: SnackBarBehavior.floating,
        shape: RoundedRectangleBorder(borderRadius: radius12),
      ),
      dialogTheme: DialogThemeData(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
        titleTextStyle: text.titleLarge,
      ),
    );
  }

  /// Cor de texto de um estado, com contraste suficiente no modo atual
  /// (os tons médios de [ok]/[warn]/[danger] ficam fracos como texto ao sol).
  static Color toneText(BuildContext context, GeoTone tone) => _tone(Theme.of(context).brightness, tone).text;

  static ({Color bg, Color text, Color dot}) _tone(Brightness b, GeoTone tone) {
    final light = b == Brightness.light;
    return switch (tone) {
      GeoTone.ok => light
          ? (bg: brandPale, text: brandDark, dot: brand)
          : (bg: const Color(0x2662C6A6), text: const Color(0xFF9BD3C1), dot: brandLight),
      GeoTone.warn => light
          ? (bg: const Color(0xFFFBF1E3), text: const Color(0xFF8A5310), dot: warn)
          : (bg: const Color(0x26CA8225), text: const Color(0xFFEBB66A), dot: const Color(0xFFE0A04B)),
      GeoTone.danger => light
          ? (bg: const Color(0xFFF9E7E6), text: const Color(0xFF9C3832), dot: danger)
          : (bg: const Color(0x26C44F48), text: const Color(0xFFEE9A94), dot: const Color(0xFFE27B74)),
      GeoTone.info => light
          ? (bg: const Color(0xFFE5EFF8), text: const Color(0xFF1F5A8C), dot: info)
          : (bg: const Color(0x262F78B7), text: const Color(0xFF8EBFE8), dot: const Color(0xFF6AA6DA)),
      GeoTone.neutral => light
          ? (bg: const Color(0xFFEEF3F1), text: const Color(0xFF52605C), dot: const Color(0xFF9AA8A3))
          : (bg: const Color(0x1AFFFFFF), text: const Color(0xFFB8C4C0), dot: const Color(0xFF9AA8A3)),
    };
  }
}

enum GeoTone { ok, warn, danger, info, neutral }

/// Etiqueta de estado com ponto, igual às do painel (ex.: "● Rascunho").
class GeoBadge extends StatelessWidget {
  const GeoBadge(this.label, {super.key, this.tone = GeoTone.neutral, this.icon});

  final String label;
  final GeoTone tone;
  final IconData? icon;

  @override
  Widget build(BuildContext context) {
    final c = AppTheme._tone(Theme.of(context).brightness, tone);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
      decoration: BoxDecoration(color: c.bg, borderRadius: BorderRadius.circular(999)),
      child: Row(mainAxisSize: MainAxisSize.min, children: [
        if (icon != null)
          Icon(icon, size: 14, color: c.dot)
        else
          Container(width: 7, height: 7, decoration: BoxDecoration(color: c.dot, shape: BoxShape.circle)),
        const SizedBox(width: 6),
        Flexible(
          child: Text(label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(color: c.text, fontSize: 12.5, fontWeight: FontWeight.w700)),
        ),
      ]),
    );
  }
}

/// Sobretítulo em maiúsculas verdes, como nos cabeçalhos do painel ("DADOS DE CAMPO").
class GeoEyebrow extends StatelessWidget {
  const GeoEyebrow(this.text, {super.key, this.color});

  final String text;
  final Color? color;

  @override
  Widget build(BuildContext context) => Text(
        text.toUpperCase(),
        style: TextStyle(
          fontSize: 11.5,
          fontWeight: FontWeight.w800,
          letterSpacing: 1.4,
          color: color ?? Theme.of(context).colorScheme.primary,
        ),
      );
}

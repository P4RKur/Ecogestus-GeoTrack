import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/date_symbol_data_local.dart';

import 'app/providers.dart';
import 'app/router.dart';
import 'app/theme.dart';
import 'core/config.dart';
import 'core/media/photo_storage.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await initializeDateFormatting('pt_PT');
  await PhotoStorage.init();

  // Um APK de produção compilado sem --dart-define=API_URL=https://… apontaria para o PC de desenvolvimento
  // por http. Em vez de falhar em silêncio no terreno, mostra logo o erro.
  if (kReleaseMode && !AppConfig.apiUrl.startsWith('https://')) {
    runApp(const _MisconfiguredApp());
    return;
  }

  runApp(const ProviderScope(child: GeoTrackApp()));
}

class _MisconfiguredApp extends StatelessWidget {
  const _MisconfiguredApp();

  @override
  Widget build(BuildContext context) => const MaterialApp(
        debugShowCheckedModeBanner: false,
        home: Scaffold(
          body: Center(
            child: Padding(
              padding: EdgeInsets.all(32),
              child: Text(
                'Esta versão da app foi compilada sem o endereço seguro do servidor (API_URL https). '
                'Contacte o administrador para instalar a versão correta.',
                textAlign: TextAlign.center,
              ),
            ),
          ),
        ),
      );
}

class GeoTrackApp extends ConsumerWidget {
  const GeoTrackApp({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    // Mantém vivos, durante toda a sessão, o motor de sincronização e o percurso (que retoma um
    // percurso deixado a gravar se o sistema fechou a app). `listen` e não `watch`: as mudanças
    // de estado (progresso, cada posição GPS) não devem reconstruir a app inteira.
    ref.listen(syncProvider, (_, _) {});
    ref.listen(trackingProvider, (_, _) {});

    return MaterialApp.router(
      title: 'EcoGestus GeoTrack',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.light(),
      darkTheme: AppTheme.dark(),
      routerConfig: ref.watch(routerProvider),
      locale: const Locale('pt', 'PT'),
      supportedLocales: const [Locale('pt', 'PT')],
      localizationsDelegates: GlobalMaterialLocalizations.delegates,
    );
  }
}

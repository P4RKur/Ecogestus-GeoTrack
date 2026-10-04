import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../features/auth/change_password_screen.dart';
import '../features/auth/login_screen.dart';
import '../features/capture/capture_screen.dart';
import '../features/map/project_map_screen.dart';
import '../features/projects/my_projects_screen.dart';
import '../features/projects/project_home_screen.dart';
import '../features/projects/project_shell.dart';
import '../features/records/record_detail_screen.dart';
import '../features/records/record_edit_screen.dart';
import '../features/records/records_list_screen.dart';
import '../features/sync/sync_screen.dart';
import '../features/tracks/track_detail_screen.dart';
import '../features/tracks/tracks_screen.dart';
import 'providers.dart';

final routerProvider = Provider<GoRouter>((ref) {
  final refresh = ValueNotifier(0);
  ref.listen(authProvider, (_, _) => refresh.value++);
  ref.onDispose(refresh.dispose);

  return GoRouter(
    initialLocation: '/projects',
    refreshListenable: refresh,
    redirect: (context, state) {
      final auth = ref.read(authProvider);
      if (auth.isLoading) return null;
      final loggedIn = auth.value != null;
      final atLogin = state.matchedLocation == '/login';
      if (!loggedIn) return atLogin ? null : '/login';
      // Palavra-passe definida por um administrador: só este ecrã até a trocar (a sincronização continua).
      final mustChange = auth.value!.user.mustChangePassword;
      final atChange = state.matchedLocation == '/palavra-passe';
      if (mustChange) return atChange ? null : '/palavra-passe';
      if (atLogin || atChange) return '/projects';
      return null;
    },
    routes: [
      GoRoute(path: '/login', builder: (_, _) => const LoginScreen()),
      GoRoute(path: '/palavra-passe', builder: (_, _) => const ChangePasswordScreen()),
      GoRoute(path: '/projects', builder: (_, _) => const MyProjectsScreen()),
      GoRoute(path: '/sync', builder: (_, _) => const SyncScreen()),
      GoRoute(path: '/capture/:uuid', builder: (_, s) => CaptureScreen(projectUuid: s.pathParameters['uuid']!)),
      GoRoute(path: '/track/:uuid', builder: (_, s) => TrackDetailScreen(trackUuid: s.pathParameters['uuid']!)),
      GoRoute(
        path: '/record/:uuid',
        builder: (_, s) => RecordDetailScreen(recordUuid: s.pathParameters['uuid']!),
        routes: [
          GoRoute(path: 'edit', builder: (_, s) => RecordEditScreen(recordUuid: s.pathParameters['uuid']!)),
        ],
      ),
      ShellRoute(
        builder: (context, state, child) =>
            ProjectShell(projectUuid: state.pathParameters['uuid']!, location: state.matchedLocation, child: child),
        routes: [
          GoRoute(
            path: '/projects/:uuid',
            builder: (_, s) => ProjectHomeScreen(projectUuid: s.pathParameters['uuid']!),
            routes: [
              GoRoute(path: 'map', builder: (_, s) => ProjectMapScreen(projectUuid: s.pathParameters['uuid']!)),
              GoRoute(path: 'records', builder: (_, s) => RecordsListScreen(projectUuid: s.pathParameters['uuid']!)),
              GoRoute(path: 'percurso', builder: (_, s) => TracksScreen(projectUuid: s.pathParameters['uuid']!)),
            ],
          ),
        ],
      ),
    ],
  );
});

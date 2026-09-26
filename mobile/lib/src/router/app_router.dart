import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:provider/provider.dart';

import '../features/auth/presentation/controllers/auth_controller.dart';
import '../core/storage/kasir_attempt_storage.dart';
import '../features/auth/presentation/pages/login_page.dart';
import '../features/kasir/domain/repositories/kasir_repository.dart';
import '../features/kasir/domain/repositories/pesanan_online_repository.dart';
import '../features/kasir/presentation/controllers/kasir_controller.dart';
import '../features/kasir/presentation/controllers/pesanan_online_controller.dart';
import '../features/kasir/presentation/pages/kasir_page.dart';

GoRouter buatRouter(AuthController authController) {
  return GoRouter(
    initialLocation: '/kasir',
    refreshListenable: authController,
    redirect: (context, state) {
      final lokasi = state.matchedLocation;

      if (authController.sedangMemuat) {
        return lokasi == '/splash' ? null : '/splash';
      }

      if (!authController.sudahMasuk) {
        return lokasi == '/login' ? null : '/login';
      }

      if (lokasi == '/login' || lokasi == '/splash') {
        return '/kasir';
      }

      return null;
    },
    routes: [
      GoRoute(
        path: '/splash',
        builder: (context, state) =>
            const Scaffold(body: Center(child: CircularProgressIndicator())),
      ),
      GoRoute(path: '/login', builder: (context, state) => const LoginPage()),
      GoRoute(
        path: '/kasir',
        builder: (context, state) {
          final token = context.read<AuthController>().token;

          if (token == null) {
            return const Scaffold(
              body: Center(child: CircularProgressIndicator()),
            );
          }

          return MultiProvider(
            providers: [
              ChangeNotifierProvider<KasirController>(
                create: (context) => KasirController(
                  repository: context.read<KasirRepository>(),
                  token: token,
                  attemptStorage: context.read<KasirAttemptStorage>(),
                )..muatData(),
              ),
              ChangeNotifierProvider<PesananOnlineController>(
                create: (context) => PesananOnlineController(
                  repository: context.read<PesananOnlineRepository>(),
                  token: token,
                ),
              ),
            ],
            child: const KasirPage(),
          );
        },
      ),
    ],
  );
}

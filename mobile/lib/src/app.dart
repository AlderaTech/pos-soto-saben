import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import 'core/network/api_client.dart';
import 'core/storage/session_storage.dart';
import 'core/storage/kasir_attempt_storage.dart';
import 'core/theme/app_theme.dart';
import 'features/auth/data/datasources/auth_remote_data_source.dart';
import 'features/auth/data/repositories/auth_repository_impl.dart';
import 'features/auth/domain/repositories/auth_repository.dart';
import 'features/auth/presentation/controllers/auth_controller.dart';
import 'features/kasir/data/datasources/kasir_remote_data_source.dart';
import 'features/kasir/data/repositories/kasir_repository_impl.dart';
import 'features/kasir/data/repositories/pesanan_online_repository_impl.dart';
import 'features/kasir/domain/repositories/kasir_repository.dart';
import 'features/kasir/domain/repositories/pesanan_online_repository.dart';
import 'router/app_router.dart';

class AplikasiPos extends StatefulWidget {
  const AplikasiPos({super.key});

  @override
  State<AplikasiPos> createState() => _AplikasiPosState();
}

class _AplikasiPosState extends State<AplikasiPos> {
  late final apiClient = ApiClient();
  late final sessionStorage = SessionStorage();
  late final kasirAttemptStorage = KasirAttemptStorage();
  late final AuthRepository authRepository = AuthRepositoryImpl(
    remoteDataSource: AuthRemoteDataSource(apiClient),
    sessionStorage: sessionStorage,
  );
  late final KasirRepository kasirRepository = KasirRepositoryImpl(
    KasirRemoteDataSource(apiClient),
  );
  late final PesananOnlineRepository pesananOnlineRepository =
      PesananOnlineRepositoryImpl(apiClient);
  late final authController = AuthController(authRepository)..muatToken();
  late final router = buatRouter(authController);

  @override
  void dispose() {
    authController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return MultiProvider(
      providers: [
        Provider<ApiClient>.value(value: apiClient),
        Provider<SessionStorage>.value(value: sessionStorage),
        Provider<KasirAttemptStorage>.value(value: kasirAttemptStorage),
        Provider<AuthRepository>.value(value: authRepository),
        Provider<KasirRepository>.value(value: kasirRepository),
        Provider<PesananOnlineRepository>.value(value: pesananOnlineRepository),
        ChangeNotifierProvider<AuthController>.value(value: authController),
      ],
      child: MaterialApp.router(
        title: 'Kasir Soto Saben',
        debugShowCheckedModeBanner: false,
        theme: buatTemaAplikasi(),
        routerConfig: router,
      ),
    );
  }
}

import '../../../../core/storage/session_storage.dart';
import '../../domain/repositories/auth_repository.dart';
import '../datasources/auth_remote_data_source.dart';

class AuthRepositoryImpl implements AuthRepository {
  AuthRepositoryImpl({
    required AuthRemoteDataSource remoteDataSource,
    required SessionStorage sessionStorage,
  }) : _remoteDataSource = remoteDataSource,
       _sessionStorage = sessionStorage;

  final AuthRemoteDataSource _remoteDataSource;
  final SessionStorage _sessionStorage;

  @override
  Future<String?> ambilToken() => _sessionStorage.ambilToken();

  @override
  Future<String> masuk(String email, String password) {
    return _remoteDataSource.masuk(email, password);
  }

  @override
  Future<void> simpanToken(String token) => _sessionStorage.simpanToken(token);

  @override
  Future<void> keluar(String? token) async {
    if (token != null) {
      try {
        await _remoteDataSource.keluar(token);
      } catch (_) {
        // Token lokal tetap dibersihkan agar kasir tidak terkunci saat API gagal.
      }
    }

    await _sessionStorage.hapusToken();
  }
}

abstract class AuthRepository {
  Future<String?> ambilToken();

  Future<String> masuk(String email, String password);

  Future<void> simpanToken(String token);

  Future<void> keluar(String? token);
}

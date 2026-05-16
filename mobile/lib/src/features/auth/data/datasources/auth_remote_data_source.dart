import '../../../../core/network/api_client.dart';

class AuthRemoteDataSource {
  AuthRemoteDataSource(this._client);

  final ApiClient _client;

  Future<String> masuk(String email, String password) async {
    final data = await _client.postJson(
      '/masuk',
      data: {'email': email, 'password': password},
      pesanFallback: 'Gagal masuk.',
    );

    return data['token'] as String;
  }

  Future<void> keluar(String token) async {
    await _client.postJson(
      '/keluar',
      token: token,
      pesanFallback: 'Gagal keluar dari server.',
    );
  }
}

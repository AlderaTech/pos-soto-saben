import 'package:shared_preferences/shared_preferences.dart';

class SessionStorage {
  static const _kunciToken = 'token';

  Future<String?> ambilToken() async {
    final preferensi = await SharedPreferences.getInstance();

    return preferensi.getString(_kunciToken);
  }

  Future<void> simpanToken(String token) async {
    final preferensi = await SharedPreferences.getInstance();
    await preferensi.setString(_kunciToken, token);
  }

  Future<void> hapusToken() async {
    final preferensi = await SharedPreferences.getInstance();
    await preferensi.remove(_kunciToken);
  }
}

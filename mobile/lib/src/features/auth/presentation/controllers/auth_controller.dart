import 'package:flutter/foundation.dart';

import '../../domain/repositories/auth_repository.dart';

class AuthController extends ChangeNotifier {
  AuthController(this._repository);

  final AuthRepository _repository;

  String? _token;
  bool _sedangMemuat = true;

  String? get token => _token;

  bool get sedangMemuat => _sedangMemuat;

  bool get sudahMasuk => _token != null;

  Future<void> muatToken() async {
    _sedangMemuat = true;
    notifyListeners();

    _token = await _repository.ambilToken();
    _sedangMemuat = false;
    notifyListeners();
  }

  Future<void> masuk(String email, String password) async {
    final tokenBaru = await _repository.masuk(email, password);
    await _repository.simpanToken(tokenBaru);
    _token = tokenBaru;
    notifyListeners();
  }

  Future<void> keluar() async {
    final tokenAktif = _token;
    _token = null;
    notifyListeners();
    await _repository.keluar(tokenAktif);
  }
}

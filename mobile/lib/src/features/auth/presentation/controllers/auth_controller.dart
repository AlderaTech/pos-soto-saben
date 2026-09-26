import 'package:flutter/foundation.dart';

import '../../domain/repositories/auth_repository.dart';

class AuthController extends ChangeNotifier {
  AuthController(this._repository);

  final AuthRepository _repository;

  String? _token;
  String? _galatSesi;
  bool _sedangMemuat = true;

  String? get token => _token;

  String? get galatSesi => _galatSesi;

  bool get sedangMemuat => _sedangMemuat;

  bool get sudahMasuk => _token != null;

  Future<void> muatToken() async {
    _sedangMemuat = true;
    notifyListeners();

    try {
      _token = await _repository.ambilToken();
      _galatSesi = null;
    } catch (_) {
      _token = null;
      _galatSesi = 'Sesi tidak dapat dibaca dari penyimpanan perangkat. Coba muat ulang atau masuk kembali.';
    } finally {
      _sedangMemuat = false;
      notifyListeners();
    }
  }

  Future<void> masuk(String email, String password) async {
    final tokenBaru = await _repository.masuk(email, password);
    await _repository.simpanToken(tokenBaru);
    _token = tokenBaru;
    _galatSesi = null;
    notifyListeners();
  }

  Future<void> keluar() async {
    final tokenAktif = _token;
    _token = null;
    notifyListeners();
    try {
      await _repository.keluar(tokenAktif);
      _galatSesi = null;
    } catch (_) {
      _galatSesi =
          'Sesi aplikasi ditutup, tetapi penyimpanan lokal gagal diperbarui.';
    }
    notifyListeners();
  }
}

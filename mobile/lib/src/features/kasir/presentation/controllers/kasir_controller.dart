import 'package:flutter/foundation.dart';

import '../../domain/entities/menu_kasir.dart';
import '../../domain/entities/rincian_kirim.dart';
import '../../domain/entities/transaksi_kasir.dart';
import '../../domain/repositories/kasir_repository.dart';

class KasirController extends ChangeNotifier {
  KasirController({required KasirRepository repository, required String token})
    : _repository = repository,
      _token = token;

  final KasirRepository _repository;
  final String _token;

  final Map<int, int> keranjang = {};
  List<MenuKasir> daftarMenu = [];
  List<TransaksiKasir> daftarTransaksi = [];
  String? galatMenu;
  String? galatTransaksi;
  bool sedangMemuat = true;

  int get totalKeranjang {
    var total = 0;
    for (final menu in daftarMenu) {
      total += menu.hargaJual * (keranjang[menu.id] ?? 0);
    }

    return total;
  }

  int get jumlahItem =>
      keranjang.values.fold(0, (total, jumlah) => total + jumlah);

  List<MenuKasir> get menuKeranjang =>
      daftarMenu.where((menu) => (keranjang[menu.id] ?? 0) > 0).toList();

  Future<void> muatData() async {
    sedangMemuat = true;
    notifyListeners();

    List<MenuKasir>? hasilMenu;
    List<TransaksiKasir>? hasilTransaksi;
    String? pesanGalatMenu;
    String? pesanGalatTransaksi;

    try {
      hasilMenu = await _repository.ambilMenu(_token);
    } catch (error) {
      pesanGalatMenu = error.toString().replaceFirst('Exception: ', '');
    }

    try {
      hasilTransaksi = await _repository.ambilTransaksi(_token);
    } catch (error) {
      pesanGalatTransaksi = error.toString().replaceFirst('Exception: ', '');
    }

    if (hasilMenu != null) {
      daftarMenu = hasilMenu;
    }
    if (hasilTransaksi != null) {
      daftarTransaksi = hasilTransaksi;
    }
    galatMenu = pesanGalatMenu;
    galatTransaksi = pesanGalatTransaksi;
    sedangMemuat = false;
    notifyListeners();
  }

  void ubahJumlah(MenuKasir menu, int perubahan) {
    final jumlahSekarang = keranjang[menu.id] ?? 0;
    final jumlahBaru = (jumlahSekarang + perubahan).clamp(0, menu.stokMenu);

    if (jumlahBaru == 0) {
      keranjang.remove(menu.id);
    } else {
      keranjang[menu.id] = jumlahBaru;
    }

    notifyListeners();
  }

  void kosongkanKeranjang() {
    keranjang.clear();
    notifyListeners();
  }

  Future<TransaksiKasir> ambilDetailTransaksi(int id) {
    return _repository.ambilDetailTransaksi(_token, id);
  }

  Future<TransaksiKasir> simpanTransaksi({
    required int uangDiterima,
    required String metodePembayaran,
  }) async {
    final transaksi = await _repository.simpanTransaksi(
      token: _token,
      rincian: keranjang.entries
          .map((item) => RincianKirim(menuId: item.key, jumlah: item.value))
          .toList(),
      uangDiterima: uangDiterima,
      metodePembayaran: metodePembayaran,
    );

    keranjang.clear();
    await muatData();

    return transaksi;
  }
}

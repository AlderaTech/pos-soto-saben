import 'package:flutter/foundation.dart';

import '../../domain/entities/menu_kasir.dart';
import '../../domain/entities/halaman_data.dart';
import '../../domain/entities/pembayaran_qris_duitku.dart';
import '../../domain/entities/rincian_kirim.dart';
import '../../domain/entities/transaksi_kasir.dart';
import '../../domain/repositories/kasir_repository.dart';

class KasirController extends ChangeNotifier {
  KasirController({required KasirRepository repository, required String token})
    : _repository = repository,
      _token = token;

  final KasirRepository _repository;
  final String _token;
  var _disposed = false;
  int _menuRequest = 0;
  int _transaksiRequest = 0;
  int _refreshRequest = 0;
  int _menuPage = 0;
  int _transaksiPage = 0;

  final Map<int, int> keranjang = {};
  final Map<int, MenuKasir> _menuCache = {};
  final Map<int, String> _kategoriMenu = {};
  List<MenuKasir> daftarMenu = [];
  List<TransaksiKasir> daftarTransaksi = [];
  String? galatMenu;
  String? galatTransaksi;
  String? pesanKeranjang;
  String pencarianMenu = '';
  int? kategoriMenuId;
  String pencarianTransaksi = '';
  String statusTransaksi = 'semua';
  bool sedangMemuat = true;
  bool sedangMemuatMenu = true;
  bool sedangMemuatTransaksi = true;
  bool memuatMenuLanjutan = false;
  bool memuatTransaksiLanjutan = false;
  bool menuMemilikiLanjutan = false;
  bool transaksiMemilikiLanjutan = false;
  PembayaranQrisDuitku? _pembayaranQrisAktif;

  bool get pembayaranQrisMenunggu =>
      _pembayaranQrisAktif?.menunggu == true ||
      _pembayaranQrisAktif?.berhasil == true;

  List<MapEntry<int, String>> get kategoriMenu => _kategoriMenu.entries.toList()
    ..sort((a, b) => a.value.toLowerCase().compareTo(b.value.toLowerCase()));

  int get totalKeranjang {
    var total = 0;
    for (final entry in keranjang.entries) {
      total += (_menuCache[entry.key]?.hargaJual ?? 0) * entry.value;
    }
    return total;
  }

  int get jumlahItem =>
      keranjang.values.fold(0, (total, jumlah) => total + jumlah);

  List<MenuKasir> get menuKeranjang => keranjang.keys
      .map((id) => _menuCache[id])
      .whereType<MenuKasir>()
      .toList();

  Future<void> muatData() async {
    final refresh = ++_refreshRequest;
    sedangMemuat = true;
    _notify();
    await Future.wait([_muatMenu(reset: true), _muatTransaksi(reset: true)]);
    if (!_disposed && refresh == _refreshRequest) {
      sedangMemuat = false;
      _notify();
    }
  }

  Future<void> aturFilterMenu({required String search, int? kategoriId}) async {
    final keyword = search.trim();
    if (keyword == pencarianMenu && kategoriId == kategoriMenuId) return;
    pencarianMenu = keyword;
    kategoriMenuId = kategoriId;
    final request = ++_menuRequest;
    daftarMenu = [];
    _menuPage = 0;
    menuMemilikiLanjutan = false;
    sedangMemuatMenu = true;
    galatMenu = null;
    _notify();
    await _muatMenuPage(1, request: request, append: false);
  }

  Future<void> muatMenuLanjutan() async {
    if (!menuMemilikiLanjutan || memuatMenuLanjutan || sedangMemuatMenu) return;
    await _muatMenuPage(_menuPage + 1, request: _menuRequest, append: true);
  }

  Future<void> _muatMenu({required bool reset}) async {
    final request = ++_menuRequest;
    if (reset) _menuPage = 0;
    sedangMemuatMenu = true;
    galatMenu = null;
    _notify();
    await _muatMenuPage(1, request: request, append: false);
  }

  Future<void> _muatMenuPage(
    int page, {
    required int request,
    required bool append,
  }) async {
    if (append) {
      memuatMenuLanjutan = true;
    } else {
      sedangMemuatMenu = true;
    }
    galatMenu = null;
    _notify();

    try {
      final result = _repository is KasirRepositoryBerhalaman
          ? await (_repository as KasirRepositoryBerhalaman).ambilMenuHalaman(
              _token,
              page: page,
              perPage: 50,
              search: pencarianMenu,
              kategoriId: kategoriMenuId,
            )
          : await _legacyMenuPage(page);
      if (_disposed || request != _menuRequest) return;

      if (!append) pesanKeranjang = null;
      final items = result.data;
      daftarMenu = append
          ? _gabungMenu(daftarMenu, items)
          : List<MenuKasir>.of(items);
      _menuPage = result.currentPage;
      menuMemilikiLanjutan = result.hasMore;
      _kategoriMenu
        ..clear()
        ..addEntries(result.categories);
      _ingatMenu(items);
      _selaraskanKeranjang(
        daftarMenu,
        katalogLengkap:
            !result.hasMore && pencarianMenu.isEmpty && kategoriMenuId == null,
      );
      if (!append && keranjang.isNotEmpty) {
        await _perbaruiMenuKeranjang(request);
      }
      if (_disposed || request != _menuRequest) return;
      galatMenu = null;
    } catch (error) {
      if (_disposed || request != _menuRequest) return;
      galatMenu = _pesan(error);
    } finally {
      if (!_disposed && request == _menuRequest) {
        sedangMemuatMenu = false;
        memuatMenuLanjutan = false;
        _notify();
      }
    }
  }

  Future<void> aturFilterTransaksi({
    required String search,
    required String status,
  }) async {
    final keyword = search.trim();
    if (keyword == pencarianTransaksi && status == statusTransaksi) return;
    pencarianTransaksi = keyword;
    statusTransaksi = status;
    daftarTransaksi = [];
    _transaksiPage = 0;
    transaksiMemilikiLanjutan = false;
    final request = ++_transaksiRequest;
    sedangMemuatTransaksi = true;
    galatTransaksi = null;
    _notify();
    await _muatTransaksiPage(1, request: request, append: false);
  }

  Future<void> muatTransaksiLanjutan() async {
    if (!transaksiMemilikiLanjutan ||
        memuatTransaksiLanjutan ||
        sedangMemuatTransaksi) {
      return;
    }
    await _muatTransaksiPage(
      _transaksiPage + 1,
      request: _transaksiRequest,
      append: true,
    );
  }

  Future<void> _muatTransaksi({required bool reset}) async {
    final request = ++_transaksiRequest;
    if (reset) _transaksiPage = 0;
    sedangMemuatTransaksi = true;
    galatTransaksi = null;
    _notify();
    await _muatTransaksiPage(1, request: request, append: false);
  }

  Future<void> _muatTransaksiPage(
    int page, {
    required int request,
    required bool append,
  }) async {
    if (append) {
      memuatTransaksiLanjutan = true;
    } else {
      sedangMemuatTransaksi = true;
    }
    galatTransaksi = null;
    _notify();
    try {
      final result = _repository is KasirRepositoryBerhalaman
          ? await (_repository as KasirRepositoryBerhalaman)
                .ambilTransaksiHalaman(
                  _token,
                  page: page,
                  perPage: 25,
                  search: pencarianTransaksi,
                  status: statusTransaksi,
                )
          : await _legacyTransactionPage(page);
      if (_disposed || request != _transaksiRequest) return;
      daftarTransaksi = append
          ? _gabungTransaksi(daftarTransaksi, result.data)
          : List<TransaksiKasir>.of(result.data);
      _transaksiPage = result.currentPage;
      transaksiMemilikiLanjutan = result.hasMore;
    } catch (error) {
      if (_disposed || request != _transaksiRequest) return;
      galatTransaksi = _pesan(error);
    } finally {
      if (!_disposed && request == _transaksiRequest) {
        sedangMemuatTransaksi = false;
        memuatTransaksiLanjutan = false;
        _notify();
      }
    }
  }

  void _ingatMenu(List<MenuKasir> menus) {
    for (final menu in menus) {
      final oldMenu = _menuCache[menu.id];
      if (keranjang.containsKey(menu.id) &&
          oldMenu != null &&
          oldMenu.hargaJual != menu.hargaJual) {
        pesanKeranjang =
            'Harga menu berubah. Total keranjang sudah diperbarui.';
      }
      _menuCache[menu.id] = menu;
      if (menu.kategoriId != null && menu.kategori?.trim().isNotEmpty == true) {
        _kategoriMenu[menu.kategoriId!] = menu.kategori!.trim();
      }
    }
  }

  Future<HalamanData<MenuKasir>> _legacyMenuPage(int page) async {
    final data = page == 1
        ? await _repository.ambilMenu(_token)
        : <MenuKasir>[];
    return HalamanData(
      data: data,
      currentPage: page,
      perPage: data.length,
      hasMore: false,
    );
  }

  Future<HalamanData<TransaksiKasir>> _legacyTransactionPage(int page) async {
    final data = page == 1
        ? await _repository.ambilTransaksi(_token)
        : <TransaksiKasir>[];
    return HalamanData(
      data: data,
      currentPage: page,
      perPage: data.length,
      hasMore: false,
    );
  }

  void _selaraskanKeranjang(
    List<MenuKasir> menus, {
    required bool katalogLengkap,
  }) {
    final idsReturned = menus.map((menu) => menu.id).toSet();
    var adjusted = false;
    for (final menu in menus) {
      final selected = keranjang[menu.id];
      if (selected == null) continue;
      if (menu.stokMenu <= 0) {
        keranjang.remove(menu.id);
        adjusted = true;
      } else if (selected > menu.stokMenu) {
        keranjang[menu.id] = menu.stokMenu;
        adjusted = true;
      }
    }

    if (katalogLengkap) {
      final removed = keranjang.keys
          .where((id) => !idsReturned.contains(id))
          .toList();
      if (removed.isNotEmpty) {
        for (final id in removed) {
          keranjang.remove(id);
          _menuCache.remove(id);
        }
        adjusted = true;
      }
      _menuCache.removeWhere((id, _) => !idsReturned.contains(id));
    }

    if (adjusted) {
      pesanKeranjang =
          'Stok atau ketersediaan menu berubah. Jumlah keranjang sudah disesuaikan.';
    }
  }

  Future<void> _perbaruiMenuKeranjang(int request) async {
    final ids = keranjang.keys.toList();
    if (ids.isEmpty) return;

    final active = <MenuKasir>[];
    try {
      for (var start = 0; start < ids.length; start += 50) {
        final end = start + 50 < ids.length ? start + 50 : ids.length;
        final chunk = ids.sublist(start, end);
        if (_repository is KasirRepositoryBerhalaman) {
          active.addAll(
            await (_repository as KasirRepositoryBerhalaman).ambilMenuUntukId(
              _token,
              chunk,
            ),
          );
        } else {
          final allMenus = await _repository.ambilMenu(_token);
          final chunkIds = chunk.toSet();
          active.addAll(allMenus.where((menu) => chunkIds.contains(menu.id)));
        }
      }
    } catch (_) {
      if (request == _menuRequest) {
        pesanKeranjang =
            'Stok belum bisa diperbarui. Periksa kembali sebelum menyimpan transaksi.';
      }
      return;
    }
    if (_disposed || request != _menuRequest) return;

    final activeById = {for (final menu in active) menu.id: menu};
    var adjusted = false;
    for (final id in ids) {
      final updated = activeById[id];
      if (updated == null || updated.stokMenu <= 0) {
        keranjang.remove(id);
        _menuCache.remove(id);
        adjusted = true;
        continue;
      }

      final old = _menuCache[id];
      final quantity = keranjang[id] ?? 0;
      _menuCache[id] = updated;
      if (quantity > updated.stokMenu) {
        keranjang[id] = updated.stokMenu;
        adjusted = true;
      }
      if (old != null && old.hargaJual != updated.hargaJual) {
        adjusted = true;
      }
    }

    if (adjusted) {
      pesanKeranjang =
          'Harga atau stok menu berubah. Keranjang sudah diperbarui.';
    }
  }

  List<MenuKasir> _gabungMenu(List<MenuKasir> current, List<MenuKasir> next) {
    final byId = {for (final menu in current) menu.id: menu};
    for (final menu in next) {
      byId[menu.id] = menu;
    }
    return byId.values.toList();
  }

  List<TransaksiKasir> _gabungTransaksi(
    List<TransaksiKasir> current,
    List<TransaksiKasir> next,
  ) {
    final byId = {for (final item in current) item.id: item};
    for (final item in next) {
      byId[item.id] = item;
    }
    return byId.values.toList();
  }

  void ubahJumlah(MenuKasir menu, int perubahan) {
    if (pembayaranQrisMenunggu) {
      pesanKeranjang =
          'Keranjang dikunci selama pembayaran QRIS masih menunggu.';
      _notify();
      return;
    }
    _menuCache[menu.id] = menu;
    final jumlahSekarang = keranjang[menu.id] ?? 0;
    final jumlahBaru = (jumlahSekarang + perubahan).clamp(0, menu.stokMenu);

    if (jumlahBaru == 0) {
      keranjang.remove(menu.id);
    } else {
      keranjang[menu.id] = jumlahBaru;
    }

    _notify();
  }

  void kosongkanKeranjang() {
    if (pembayaranQrisMenunggu) {
      pesanKeranjang =
          'Keranjang dikunci selama pembayaran QRIS masih menunggu.';
      _notify();
      return;
    }
    keranjang.clear();
    pesanKeranjang = null;
    _notify();
  }

  void bersihkanPesanKeranjang() {
    pesanKeranjang = null;
    _notify();
  }

  Future<TransaksiKasir> ambilDetailTransaksi(int id) {
    return _repository.ambilDetailTransaksi(_token, id);
  }

  Future<TransaksiKasir> simpanTransaksi({
    required int uangDiterima,
    required String metodePembayaran,
  }) async {
    if (pembayaranQrisMenunggu) {
      throw StateError(
        'Selesaikan atau tunggu QRIS yang masih aktif sebelum menerima pembayaran lain.',
      );
    }
    final rincian = keranjang.entries
        .map((item) => RincianKirim(menuId: item.key, jumlah: item.value))
        .toList();
    final transaksi = await _repository.simpanTransaksi(
      token: _token,
      rincian: rincian,
      uangDiterima: uangDiterima,
      metodePembayaran: metodePembayaran,
    );

    keranjang.clear();
    pesanKeranjang = null;
    _notify();
    await muatData();

    return transaksi;
  }

  Future<PembayaranQrisDuitku> mulaiPembayaranQris() async {
    if (keranjang.isEmpty) {
      throw StateError('Keranjang kosong. Tambahkan menu sebelum membayar.');
    }
    final repository = _repository;
    if (repository is! KasirRepositoryDenganQris) {
      throw StateError('Pembayaran QRIS Duitku belum tersedia.');
    }

    final aktif = _pembayaranQrisAktif;
    if (aktif?.menunggu == true || aktif?.berhasil == true) {
      final terbaru = await periksaPembayaranDuitku(aktif!);
      if (terbaru.menunggu || terbaru.berhasil) return terbaru;
    }

    final rincian = keranjang.entries
        .map((item) => RincianKirim(menuId: item.key, jumlah: item.value))
        .toList(growable: false);
    final payment = await repository.mulaiPembayaranQris(
      token: _token,
      rincian: rincian,
    );
    _pembayaranQrisAktif = payment;
    _notify();
    return payment;
  }

  Future<PembayaranQrisDuitku> periksaPembayaranDuitku(
    PembayaranQrisDuitku pembayaran,
  ) async {
    final repository = _repository;
    if (repository is! KasirRepositoryDenganQris) {
      throw StateError('Pembayaran QRIS Duitku belum tersedia.');
    }
    final payment = await repository.periksaPembayaranDuitku(
      token: _token,
      pembayaran: pembayaran,
    );
    _pembayaranQrisAktif = payment.menunggu || payment.berhasil
        ? payment
        : null;
    _notify();
    return payment;
  }

  Future<TransaksiKasir> selesaikanPembayaranQris(
    PembayaranQrisDuitku payment,
  ) async {
    if (!payment.berhasil || payment.transaksi == null) {
      throw StateError('Duitku belum mengonfirmasi pembayaran QRIS.');
    }
    final transaction = payment.transaksi!;
    _pembayaranQrisAktif = null;
    keranjang.clear();
    pesanKeranjang = null;
    _notify();
    await muatData();
    return transaction;
  }

  String _pesan(Object error) =>
      error.toString().replaceFirst('Exception: ', '');

  void _notify() {
    if (!_disposed) notifyListeners();
  }

  @override
  void dispose() {
    _disposed = true;
    super.dispose();
  }
}

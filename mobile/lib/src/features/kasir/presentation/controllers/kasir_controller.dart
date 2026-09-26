import 'dart:async';
import 'dart:math';

import 'package:flutter/foundation.dart';

import '../../../../core/error/api_exception.dart';
import '../../../../core/storage/kasir_attempt_storage.dart';
import '../../domain/entities/menu_kasir.dart';
import '../../domain/entities/halaman_data.dart';
import '../../domain/entities/pembayaran_duitku.dart';
import '../../domain/entities/rincian_kirim.dart';
import '../../domain/entities/transaksi_kasir.dart';
import '../../domain/repositories/kasir_repository.dart';

class KasirController extends ChangeNotifier {
  KasirController({
    required KasirRepository repository,
    required String token,
    KasirAttemptStorage? attemptStorage,
  }) : _repository = repository,
       _token = token,
       _attemptStorage = attemptStorage,
       pemulihanPembayaranSelesai = attemptStorage == null;

  final KasirRepository _repository;
  final String _token;
  final KasirAttemptStorage? _attemptStorage;
  int? _cashierId;
  Future<void>? _restoreFuture;
  bool pemulihanPembayaranSelesai;
  String? galatPemulihanPembayaran;
  var _disposed = false;
  int _menuRequest = 0;
  int _transaksiRequest = 0;
  int _refreshRequest = 0;
  int _menuPage = 0;
  int _transaksiPage = 0;
  Timer? _menuFilterDebounce;
  Timer? _transaksiFilterDebounce;
  String _draftPencarianMenu = '';
  int? _draftKategoriMenuId;
  String _draftPencarianTransaksi = '';
  String _draftStatusTransaksi = 'semua';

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
  PembayaranDuitku? _pembayaranDuitkuAktif;
  _PercobaanTransaksiPos? _percobaanTransaksiPos;
  _PercobaanDuitkuKasir? _percobaanDuitkuKasir;

  bool get pembayaranDuitkuMenunggu =>
      _pembayaranDuitkuAktif?.menunggu == true ||
      _pembayaranDuitkuAktif?.berhasil == true ||
      _percobaanDuitkuKasir != null ||
      _percobaanTransaksiPos?.conflictPaymentId != null;

  bool get pembayaranDigitalKasirDapatDilanjutkan =>
      _percobaanDuitkuKasir != null ||
      _percobaanTransaksiPos?.conflictPaymentId != null ||
      _pembayaranDuitkuAktif?.menunggu == true ||
      _pembayaranDuitkuAktif?.berhasil == true;

  bool get transaksiPosMenungguRekonsiliasi =>
      _percobaanTransaksiPos != null || pembayaranDigitalKasirDapatDilanjutkan;

  String? get metodeTransaksiPosTertunda =>
      pembayaranDigitalKasirDapatDilanjutkan
      ? 'duitku'
      : _percobaanTransaksiPos?.metodePembayaran;

  bool get pembayaranDigitalKonflikTunaiDapatDilanjutkan =>
      _percobaanTransaksiPos?.conflictPaymentId != null;

  int? get uangDiterimaTransaksiPosTertunda =>
      _percobaanTransaksiPos?.uangDiterima;

  String get draftPencarianMenu => _draftPencarianMenu;

  int? get draftKategoriMenuId => _draftKategoriMenuId;

  String get draftPencarianTransaksi => _draftPencarianTransaksi;

  String get draftStatusTransaksi => _draftStatusTransaksi;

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
    try {
      await _pastikanPercobaanDipulihkan();
    } catch (error) {
      galatPemulihanPembayaran = _pesan(error);
      if (!_disposed && refresh == _refreshRequest) {
        sedangMemuat = false;
        _notify();
      }
      return;
    }
    await Future.wait([_muatMenu(reset: true), _muatTransaksi(reset: true)]);
    if (!_disposed && refresh == _refreshRequest) {
      sedangMemuat = false;
      _notify();
    }
  }

  Future<void> _pastikanPercobaanDipulihkan() async {
    if (pemulihanPembayaranSelesai) return;
    final existing = _restoreFuture;
    if (existing != null) return existing;
    final future = _pulihkanPercobaan();
    _restoreFuture = future;
    try {
      await future;
    } finally {
      _restoreFuture = null;
    }
  }

  Future<void> _pulihkanPercobaan() async {
    final storage = _attemptStorage;
    if (storage == null) {
      pemulihanPembayaranSelesai = true;
      return;
    }
    if (_repository is! KasirRepositoryDenganIdentitas) {
      throw StateError('Repository tidak dapat memverifikasi identitas kasir.');
    }
    final id = await (_repository as KasirRepositoryDenganIdentitas)
        .ambilIdKasir(_token);
    _cashierId = id;
    final record = await storage.read(id);
    if (record != null) {
      final rawItems = record['rincian'];
      if (rawItems is! List || rawItems.isEmpty) {
        throw StateError(
          'Data pemulihan pembayaran rusak. Hubungi administrator sebelum menerima pembayaran baru.',
        );
      }
      final items = rawItems
          .whereType<Map>()
          .map(
            (item) => RincianKirim(
              menuId: int.parse('${item['menu_id']}'),
              jumlah: int.parse('${item['jumlah']}'),
            ),
          )
          .toList(growable: false);
      final kind = record['type']?.toString();
      if (items.length != rawItems.length ||
          items.any((item) => item.menuId <= 0 || item.jumlah <= 0)) {
        throw StateError(
          'Rincian pemulihan pembayaran tidak valid. Hubungi administrator.',
        );
      }
      if (kind == 'cash_debit') {
        final method = record['metode_pembayaran']?.toString();
        final received = int.tryParse('${record['uang_diterima']}');
        final key = record['idempotency_key']?.toString();
        if (method == null ||
            (method != 'tunai' && method != 'debit') ||
            received == null ||
            !_validIdempotencyKey(key)) {
          throw StateError(
            'Data pemulihan pembayaran tunai/debit tidak lengkap. Hubungi administrator.',
          );
        }
        _percobaanTransaksiPos = _PercobaanTransaksiPos(
          idempotencyKey: key!,
          rincian: items,
          uangDiterima: received,
          metodePembayaran: method,
          conflictPaymentId: int.tryParse('${record['conflict_payment_id']}'),
        );
        _hydrateMenuSnapshot(record['menu_snapshot']);
        final rawPayment = record['payment'] ?? record['qris_payment'];
        if (rawPayment is Map) {
          _pembayaranDuitkuAktif = _paymentFromMap(
            Map<String, dynamic>.from(rawPayment),
          );
        }
        keranjang
          ..clear()
          ..addEntries(items.map((item) => MapEntry(item.menuId, item.jumlah)));
      } else if (kind == 'qris' || kind == 'pop') {
        final key = record['idempotency_key']?.toString();
        if (!_validIdempotencyKey(key)) {
          throw StateError(
            'Data pemulihan QRIS tidak lengkap. Hubungi administrator.',
          );
        }
        if (key != null) {
          _percobaanDuitkuKasir = _PercobaanDuitkuKasir(
            items,
            idempotencyKey: key,
            legacyQris: kind == 'qris',
            conflictPaymentId: int.tryParse('${record['conflict_payment_id']}'),
          );
          _hydrateMenuSnapshot(record['menu_snapshot']);
          keranjang
            ..clear()
            ..addEntries(
              items.map((item) => MapEntry(item.menuId, item.jumlah)),
            );
          final rawPayment = record['payment'];
          if (rawPayment is Map) {
            _pembayaranDuitkuAktif = _paymentFromMap(
              Map<String, dynamic>.from(rawPayment),
            );
          }
        }
      } else {
        throw StateError(
          'Jenis pemulihan pembayaran tidak dikenali. Hubungi administrator.',
        );
      }
    }
    pemulihanPembayaranSelesai = true;
    galatPemulihanPembayaran = null;
    _notify();
  }

  Future<void> _simpanPercobaan(Map<String, dynamic>? record) async {
    final storage = _attemptStorage;
    final id = _cashierId;
    if (storage == null || id == null) return;
    if (record == null) {
      await storage.clear(id);
    } else {
      await storage.write(id, record);
    }
  }

  Future<void> _persistCashAttempt({PembayaranDuitku? pembayaranDuitku}) async {
    final attempt = _percobaanTransaksiPos;
    if (attempt == null) return;
    await _simpanPercobaan({
      'type': 'cash_debit',
      ..._rincianJson(attempt.rincian),
      'metode_pembayaran': attempt.metodePembayaran,
      'uang_diterima': attempt.uangDiterima,
      'idempotency_key': attempt.idempotencyKey,
      if (attempt.conflictPaymentId != null)
        'conflict_payment_id': attempt.conflictPaymentId,
      'menu_snapshot': _menuSnapshot(attempt.rincian),
      if (pembayaranDuitku != null || _pembayaranDuitkuAktif != null)
        'payment': _paymentMap(pembayaranDuitku ?? _pembayaranDuitkuAktif!),
    });
  }

  Map<String, dynamic> _rincianJson(List<RincianKirim> items) => {
    'rincian': items
        .map((item) => {'menu_id': item.menuId, 'jumlah': item.jumlah})
        .toList(),
  };

  List<Map<String, dynamic>> _menuSnapshot(List<RincianKirim> items) => items
      .map((item) => _menuCache[item.menuId])
      .whereType<MenuKasir>()
      .map(
        (menu) => {
          'id': menu.id,
          'nama': menu.nama,
          'harga_jual': menu.hargaJual,
          'stok_menu': menu.stokMenu,
          'kategori': menu.kategori,
          'kategori_id': menu.kategoriId,
          'gambar_url': menu.gambarUrl,
        },
      )
      .toList(growable: false);

  void _hydrateMenuSnapshot(Object? raw) {
    if (raw is! List) return;
    for (final item in raw.whereType<Map>()) {
      final map = Map<String, dynamic>.from(item);
      final id = int.tryParse('${map['id']}');
      final price = int.tryParse('${map['harga_jual']}');
      final stock = int.tryParse('${map['stok_menu']}');
      if (id == null || price == null || stock == null || map['nama'] == null) {
        continue;
      }
      _menuCache.putIfAbsent(
        id,
        () => MenuKasir(
          id: id,
          nama: '${map['nama']}',
          hargaJual: price,
          stokMenu: stock,
          kategori: map['kategori']?.toString(),
          kategoriId: int.tryParse('${map['kategori_id']}'),
          gambarUrl: map['gambar_url']?.toString(),
        ),
      );
    }
  }

  Map<String, dynamic> _paymentMap(PembayaranDuitku payment) => {
    'id': payment.id,
    'status': payment.status,
    'merchant_order_id': payment.merchantOrderId,
    'amount': payment.amount,
    'expires_at': payment.expiresAt?.toIso8601String(),
    'reference': payment.reference,
    'metode': payment.metode,
    'qr_string': payment.qrString,
    'payment_url': payment.paymentUrl,
  };

  PembayaranDuitku _paymentFromMap(Map<String, dynamic> map) =>
      PembayaranDuitku(
        id: int.parse('${map['id']}'),
        status: '${map['status']}',
        merchantOrderId: '${map['merchant_order_id'] ?? ''}',
        amount: int.tryParse('${map['amount']}') ?? 0,
        expiresAt: DateTime.tryParse('${map['expires_at']}'),
        reference: map['reference']?.toString(),
        metode: map['metode']?.toString(),
        qrString: map['qr_string']?.toString(),
        paymentUrl: map['payment_url']?.toString(),
      );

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

  void catatDraftFilterMenu({required String search, int? kategoriId}) {
    _draftPencarianMenu = search;
    _draftKategoriMenuId = kategoriId;
    _menuFilterDebounce?.cancel();
    _menuFilterDebounce = Timer(const Duration(milliseconds: 350), () {
      _menuFilterDebounce = null;
      unawaited(
        aturFilterMenu(
          search: _draftPencarianMenu,
          kategoriId: _draftKategoriMenuId,
        ),
      );
    });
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
          ? await _repository.ambilMenuHalaman(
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

  void catatDraftFilterTransaksi({
    required String search,
    required String status,
  }) {
    _draftPencarianTransaksi = search;
    _draftStatusTransaksi = status;
    _transaksiFilterDebounce?.cancel();
    _transaksiFilterDebounce = Timer(const Duration(milliseconds: 350), () {
      _transaksiFilterDebounce = null;
      unawaited(
        aturFilterTransaksi(
          search: _draftPencarianTransaksi,
          status: _draftStatusTransaksi,
        ),
      );
    });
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
          ? await _repository.ambilTransaksiHalaman(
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
      if (_keranjangTerkunci && keranjang.containsKey(menu.id)) {
        continue;
      }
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
    if (_keranjangTerkunci) return;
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
          active.addAll(await _repository.ambilMenuUntukId(_token, chunk));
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
    if (_keranjangTerkunci) {
      for (final menu in active) {
        _menuCache.putIfAbsent(menu.id, () => menu);
      }
      _notify();
      return;
    }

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
    if (_keranjangTerkunci) {
      pesanKeranjang =
          'Pembayaran sebelumnya belum terkonfirmasi. Selesaikan atau verifikasi pembayaran yang sama sebelum mengubah keranjang.';
      _notify();
      return;
    }
    if (pembayaranDuitkuMenunggu) {
      pesanKeranjang =
          'Keranjang dikunci selama pembayaran Duitku masih menunggu.';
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
    if (_keranjangTerkunci) {
      pesanKeranjang =
          'Pembayaran sebelumnya belum terkonfirmasi. Selesaikan atau verifikasi pembayaran yang sama sebelum mengosongkan keranjang.';
      _notify();
      return;
    }
    if (pembayaranDuitkuMenunggu) {
      pesanKeranjang =
          'Keranjang dikunci selama pembayaran Duitku masih menunggu.';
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
    if (!pemulihanPembayaranSelesai) {
      throw StateError(
        galatPemulihanPembayaran ?? 'Identitas kasir belum diverifikasi.',
      );
    }
    final attempt = _percobaanTransaksiPos;
    if (pembayaranDigitalKasirDapatDilanjutkan &&
        !(attempt != null &&
            attempt.conflictPaymentId == null &&
            _percobaanDuitkuKasir == null &&
            _pembayaranDuitkuAktif == null)) {
      throw StateError(
        'Pembayaran Duitku masih aktif atau belum pasti. Selesaikan atau verifikasi pembayaran sebelum memilih metode lain.',
      );
    }
    if (attempt != null &&
        (attempt.metodePembayaran != metodePembayaran ||
            attempt.uangDiterima != uangDiterima ||
            !_rincianSama(attempt.rincian, _rincianKeranjang()))) {
      throw StateError(
        'Hasil pembayaran sebelumnya belum pasti. Ulangi dengan keranjang, metode, dan nominal yang sama.',
      );
    }
    if (pembayaranDuitkuMenunggu) {
      throw StateError(
        'Selesaikan atau tunggu pembayaran Duitku yang masih aktif sebelum menerima pembayaran lain.',
      );
    }
    final currentRincian = _rincianKeranjang();
    final percobaan =
        attempt ??
        _PercobaanTransaksiPos(
          idempotencyKey: _buatIdempotencyKey(),
          rincian: currentRincian,
          uangDiterima: uangDiterima,
          metodePembayaran: metodePembayaran,
        );
    _percobaanTransaksiPos = percobaan;
    await _persistCashAttempt();
    _notify();

    late final TransaksiKasir transaksi;
    try {
      transaksi = await _repository.simpanTransaksi(
        token: _token,
        rincian: percobaan.rincian,
        uangDiterima: percobaan.uangDiterima,
        metodePembayaran: percobaan.metodePembayaran,
        idempotencyKey: percobaan.idempotencyKey,
      );
    } catch (error) {
      if (error is ApiException &&
          (error.code == 'pending_digital_payment' ||
              error.code == 'pending_qris_payment') &&
          error.paymentId != null) {
        percobaan.conflictPaymentId = error.paymentId;
        await _persistCashAttempt();
        try {
          final payment = await _ambilStatusDuitkuKasir(error.paymentId!);
          await _persistCashAttempt(pembayaranDuitku: payment);
        } catch (_) {
          // Keep the attempt locked and retry status recovery from the dialog.
        }
        _notify();
        rethrow;
      }
      if (error is ApiException && error.definiteClientRejection) {
        await _simpanPercobaan(null);
        _percobaanTransaksiPos = null;
        _notify();
      }
      rethrow;
    }

    await _simpanPercobaan(null);
    _percobaanTransaksiPos = null;
    keranjang.clear();
    pesanKeranjang = null;
    _notify();
    await muatData();

    return transaksi;
  }

  Future<PembayaranDuitku> _ambilStatusDuitkuKasir(int id) async {
    final repository = _repository;
    if (repository is! KasirRepositoryDenganDuitku) {
      throw StateError('Pemulihan status Duitku belum tersedia.');
    }
    final duitkuRepository = repository as KasirRepositoryDenganDuitku;
    final payment = await duitkuRepository.periksaPembayaranDuitku(
      token: _token,
      pembayaran: PembayaranDuitku(
        id: id,
        status: 'pending',
        merchantOrderId: '',
        amount: 0,
        expiresAt: null,
      ),
    );
    _pembayaranDuitkuAktif = payment.menunggu || payment.berhasil
        ? payment
        : null;
    _notify();
    return payment;
  }

  Future<PembayaranDuitku> ambilPembayaranDigitalKonflikTunai() async {
    final id = _percobaanTransaksiPos?.conflictPaymentId;
    if (id == null) {
      throw StateError(
        'Tidak ada pembayaran Duitku tertunda yang terkait dengan transaksi ini.',
      );
    }
    final payment = await _ambilStatusDuitkuKasir(id);
    if (payment.kedaluwarsa || payment.gagal) {
      await tandaiPembayaranDigitalKonflikTunaiSelesai(payment);
    } else {
      await _persistCashAttempt(pembayaranDuitku: payment);
    }
    return payment;
  }

  Future<void> tandaiPembayaranDigitalKonflikTunaiSelesai(
    PembayaranDuitku payment,
  ) async {
    final attempt = _percobaanTransaksiPos;
    if (attempt == null ||
        attempt.conflictPaymentId != payment.id ||
        !payment.terminal) {
      throw StateError('Status pembayaran Duitku belum dapat direkonsiliasi.');
    }
    attempt.conflictPaymentId = null;
    _pembayaranDuitkuAktif = null;
    await _persistCashAttempt();
    _notify();
  }

  Future<PembayaranDuitku> mulaiPembayaranDigital() async {
    if (!pemulihanPembayaranSelesai) {
      throw StateError(
        galatPemulihanPembayaran ?? 'Identitas kasir belum diverifikasi.',
      );
    }
    if (_percobaanTransaksiPos != null) {
      throw StateError(
        'Hasil pembayaran tunai/debit sebelumnya belum pasti. Ulangi pembayaran yang sama sebelum memilih Duitku.',
      );
    }
    var attempt = _percobaanDuitkuKasir;
    var active = _pembayaranDuitkuAktif;
    if (attempt == null && active != null && keranjang.isEmpty) {
      if (active.memilikiInstruksiPembayaran) return active;
      throw StateError(
        'Keranjang tidak tersedia untuk memulihkan checkout Duitku. Hubungi administrator sebelum membuat pembayaran baru.',
      );
    }
    if (keranjang.isEmpty && attempt == null && active == null) {
      throw StateError('Keranjang kosong. Tambahkan menu sebelum membayar.');
    }
    final repository = _repository;
    if (repository is! KasirRepositoryDenganDuitku) {
      throw StateError('Pembayaran Duitku belum tersedia.');
    }
    final duitkuRepository = repository as KasirRepositoryDenganDuitku;

    attempt ??= _PercobaanDuitkuKasir(
      _rincianKeranjang(),
      idempotencyKey: _buatIdempotencyKey(),
    );
    _percobaanDuitkuKasir ??= attempt;
    attempt = _percobaanDuitkuKasir!;
    await _persistDuitkuAttempt();
    _notify();

    final conflictId = attempt.conflictPaymentId;
    if (conflictId != null) {
      final recovered = await _reconcilePaymentId(conflictId);
      if (recovered != null && (recovered.menunggu || recovered.berhasil)) {
        return recovered;
      }
      // The cached active value predates reconciliation. After a terminal
      // foreign invoice, checking it again would clear this local attempt.
      active = null;
    }

    final activePayment = active;
    if (activePayment != null &&
        (activePayment.menunggu || activePayment.berhasil)) {
      PembayaranDuitku? latest;
      try {
        latest = await periksaPembayaranDuitku(activePayment);
      } catch (_) {
        if (activePayment.memilikiInstruksiPembayaran) return activePayment;
      }
      final checkedPayment = latest;
      if (checkedPayment?.berhasil == true) return checkedPayment!;
      if (checkedPayment != null &&
          checkedPayment.menunggu &&
          checkedPayment.memilikiInstruksiPembayaran) {
        return checkedPayment;
      }
      if (checkedPayment?.terminal == true) {
        // The verified terminal invoice released its key. Start a fresh
        // attempt for the still-current basket with a new key.
        final previousAttempt = _percobaanDuitkuKasir ?? attempt;
        attempt = _PercobaanDuitkuKasir(
          previousAttempt.rincian,
          idempotencyKey: _buatIdempotencyKey(),
        );
        _percobaanDuitkuKasir = attempt;
      }
    }

    _percobaanDuitkuKasir ??= attempt;
    attempt = _percobaanDuitkuKasir!;
    // Persist immediately before every POST, including after status recovery
    // may have cleared an attempt record.
    await _persistDuitkuAttempt();
    _notify();
    try {
      final payment = await duitkuRepository.mulaiPembayaranDigital(
        token: _token,
        rincian: attempt.rincian,
        idempotencyKey: attempt.idempotencyKey,
      );
      _pembayaranDuitkuAktif = payment.menunggu || payment.berhasil
          ? payment
          : null;
      if (payment.kedaluwarsa || payment.gagal) {
        await _simpanPercobaan(null);
        _percobaanDuitkuKasir = null;
      } else {
        await _persistDuitkuAttempt();
      }
      _notify();
      return payment;
    } catch (error) {
      if (error is ApiException &&
          error.statusCode == 409 &&
          error.paymentId != null) {
        _percobaanDuitkuKasir!.conflictPaymentId = error.paymentId;
        await _persistDuitkuAttempt();
        final recovered = await _reconcilePaymentId(error.paymentId!);
        if (recovered != null) {
          if (recovered.terminal) {
            final previousAttempt = _percobaanDuitkuKasir!;
            _percobaanDuitkuKasir = _PercobaanDuitkuKasir(
              previousAttempt.rincian,
              idempotencyKey: _buatIdempotencyKey(),
            );
            _pembayaranDuitkuAktif = null;
            await _persistDuitkuAttempt();
          }
          return recovered;
        }
      } else if (error is ApiException && error.definiteClientRejection) {
        await _simpanPercobaan(null);
        _percobaanDuitkuKasir = null;
        _pembayaranDuitkuAktif = null;
        _notify();
      }
      rethrow;
    }
  }

  Future<PembayaranDuitku> periksaPembayaranDuitku(
    PembayaranDuitku pembayaran,
  ) async {
    final repository = _repository;
    if (repository is! KasirRepositoryDenganDuitku) {
      throw StateError('Pembayaran Duitku belum tersedia.');
    }
    final duitkuRepository = repository as KasirRepositoryDenganDuitku;
    final payment = await duitkuRepository.periksaPembayaranDuitku(
      token: _token,
      pembayaran: pembayaran,
    );
    _pembayaranDuitkuAktif = payment.menunggu || payment.berhasil
        ? payment
        : null;
    final cashAttempt = _percobaanTransaksiPos;
    if (cashAttempt?.conflictPaymentId == payment.id) {
      if (payment.kedaluwarsa || payment.gagal) {
        cashAttempt!.conflictPaymentId = null;
        _pembayaranDuitkuAktif = null;
        await _persistCashAttempt();
      } else {
        await _persistCashAttempt(pembayaranDuitku: payment);
      }
      _notify();
      return payment;
    }
    if (payment.kedaluwarsa || payment.gagal) {
      final attempt = _percobaanDuitkuKasir;
      if (attempt?.conflictPaymentId == payment.id) {
        attempt!.conflictPaymentId = null;
        _pembayaranDuitkuAktif = null;
        await _persistDuitkuAttempt();
      } else {
        await _simpanPercobaan(null);
        _percobaanDuitkuKasir = null;
      }
    } else if (_percobaanDuitkuKasir != null) {
      await _persistDuitkuAttempt(payment: payment);
    }
    _notify();
    return payment;
  }

  Future<TransaksiKasir> selesaikanPembayaranDuitku(
    PembayaranDuitku payment,
  ) async {
    if (!payment.berhasil || payment.transaksi == null) {
      throw StateError('Duitku belum mengonfirmasi pembayaran.');
    }
    final transaction = payment.transaksi!;
    final attempt = _percobaanDuitkuKasir;
    final foreignPayment = attempt?.conflictPaymentId == payment.id;
    _pembayaranDuitkuAktif = null;
    if (foreignPayment) {
      attempt!.conflictPaymentId = null;
      await _persistDuitkuAttempt();
    } else {
      await _simpanPercobaan(null);
      _percobaanDuitkuKasir = null;
      keranjang.clear();
      pesanKeranjang = null;
    }
    _notify();
    await muatData();
    return transaction;
  }

  Future<void> _persistDuitkuAttempt({PembayaranDuitku? payment}) async {
    final attempt = _percobaanDuitkuKasir;
    if (attempt == null) return;
    await _simpanPercobaan({
      'type': attempt.legacyQris ? 'qris' : 'pop',
      ..._rincianJson(attempt.rincian),
      'idempotency_key': attempt.idempotencyKey,
      'menu_snapshot': _menuSnapshot(attempt.rincian),
      if (attempt.conflictPaymentId != null)
        'conflict_payment_id': attempt.conflictPaymentId,
      if (payment != null || _pembayaranDuitkuAktif != null)
        'payment': _paymentMap(payment ?? _pembayaranDuitkuAktif!),
    });
  }

  Future<PembayaranDuitku?> _reconcilePaymentId(int id) async {
    final repository = _repository;
    if (repository is! KasirRepositoryDenganDuitku) return null;
    final duitkuRepository = repository as KasirRepositoryDenganDuitku;
    final placeholder = PembayaranDuitku(
      id: id,
      status: 'pending',
      merchantOrderId: '',
      amount: 0,
      expiresAt: null,
    );
    final payment = await duitkuRepository.periksaPembayaranDuitku(
      token: _token,
      pembayaran: placeholder,
    );
    _pembayaranDuitkuAktif = payment.menunggu || payment.berhasil
        ? payment
        : null;
    if (payment.kedaluwarsa || payment.gagal) {
      final attempt = _percobaanDuitkuKasir;
      if (attempt?.conflictPaymentId == id) {
        attempt!.conflictPaymentId = null;
        await _persistDuitkuAttempt();
      }
    } else {
      await _persistDuitkuAttempt(payment: payment);
    }
    _notify();
    return payment;
  }

  String _pesan(Object error) =>
      error.toString().replaceFirst('Exception: ', '');

  String _buatIdempotencyKey() => List<int>.generate(
    16,
    (_) => Random.secure().nextInt(256),
  ).map((byte) => byte.toRadixString(16).padLeft(2, '0')).join();

  bool _validIdempotencyKey(String? key) =>
      key != null && RegExp(r'^[0-9a-f]{32}$').hasMatch(key);

  List<RincianKirim> _rincianKeranjang() => keranjang.entries
      .map((item) => RincianKirim(menuId: item.key, jumlah: item.value))
      .toList(growable: false);

  bool _rincianSama(List<RincianKirim> first, List<RincianKirim> second) {
    if (first.length != second.length) return false;
    for (var index = 0; index < first.length; index++) {
      if (first[index].menuId != second[index].menuId ||
          first[index].jumlah != second[index].jumlah) {
        return false;
      }
    }
    return true;
  }

  bool get _keranjangTerkunci =>
      !pemulihanPembayaranSelesai ||
      _percobaanTransaksiPos != null ||
      pembayaranDigitalKasirDapatDilanjutkan;

  void _notify() {
    if (!_disposed) notifyListeners();
  }

  @override
  void dispose() {
    _disposed = true;
    _menuFilterDebounce?.cancel();
    _transaksiFilterDebounce?.cancel();
    super.dispose();
  }
}

class _PercobaanTransaksiPos {
  _PercobaanTransaksiPos({
    required this.idempotencyKey,
    required List<RincianKirim> rincian,
    required this.uangDiterima,
    required this.metodePembayaran,
    this.conflictPaymentId,
  }) : rincian = List.unmodifiable(rincian);

  final String idempotencyKey;
  final List<RincianKirim> rincian;
  final int uangDiterima;
  final String metodePembayaran;
  int? conflictPaymentId;
}

class _PercobaanDuitkuKasir {
  _PercobaanDuitkuKasir(
    List<RincianKirim> rincian, {
    required this.idempotencyKey,
    this.legacyQris = false,
    this.conflictPaymentId,
  }) : rincian = List.unmodifiable(rincian);

  final List<RincianKirim> rincian;
  final String idempotencyKey;
  final bool legacyQris;
  int? conflictPaymentId;
}

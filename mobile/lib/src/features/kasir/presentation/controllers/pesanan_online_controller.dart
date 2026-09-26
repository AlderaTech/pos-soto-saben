import 'package:flutter/foundation.dart';

import '../../../../core/error/api_exception.dart';
import '../../domain/entities/pesanan_online.dart';
import '../../domain/entities/pembayaran_qris_duitku.dart';
import '../../domain/entities/transaksi_kasir.dart';
import '../../domain/repositories/pesanan_online_repository.dart';

class PesananOnlineController extends ChangeNotifier {
  PesananOnlineController({
    required PesananOnlineRepository repository,
    required String token,
  }) : _repository = repository,
       _token = token;

  final PesananOnlineRepository _repository;
  final String _token;
  final Map<StatusPesananOnline, _DaftarPesanan> _daftar = {
    StatusPesananOnline.menungguVerifikasi: _DaftarPesanan(),
    StatusPesananOnline.diterima: _DaftarPesanan(),
  };
  final Set<int> _aksiBerjalan = {};
  final Map<int, PembayaranQrisDuitku> _pembayaranQrisAktif = {};
  var _disposed = false;
  var _refreshSequence = 0;

  List<PesananOnline> pesanan(StatusPesananOnline status) =>
      List.unmodifiable(_daftar[status]!.items);

  bool sedangMemuat(StatusPesananOnline status) =>
      _daftar[status]!.loading && _daftar[status]!.items.isEmpty;

  bool sedangMemuatLanjutan(StatusPesananOnline status) =>
      _daftar[status]!.loadingMore;

  bool sedangMemuatUlang(StatusPesananOnline status) =>
      _daftar[status]!.loading && _daftar[status]!.items.isNotEmpty;

  String? error(StatusPesananOnline status) => _daftar[status]!.error;

  bool memilikiLanjutan(StatusPesananOnline status) => _daftar[status]!.hasMore;

  bool sedangMemproses(int id) => _aksiBerjalan.contains(id);

  Future<void> muatAwal() => muatSemua();

  Future<void> muatSemua() async {
    final sequence = ++_refreshSequence;
    await Future.wait([
      muat(StatusPesananOnline.menungguVerifikasi, sequence: sequence),
      muat(StatusPesananOnline.diterima, sequence: sequence),
    ]);
  }

  Future<void> muat(StatusPesananOnline status, {int? sequence}) async {
    final bucket = _daftar[status]!;
    final request = ++bucket.requestSequence;
    bucket
      ..loading = true
      ..loadingMore = false
      ..error = null;
    _notify();

    try {
      final page = await _repository.ambilPesanan(
        token: _token,
        status: status,
        page: 1,
        perPage: 25,
      );
      if (!_isCurrent(bucket, request) ||
          (sequence != null && sequence != _refreshSequence)) {
        return;
      }
      bucket
        ..items = List.of(page.data)
        ..page = page.currentPage
        ..hasMore = page.hasMore
        ..error = null;
    } catch (error) {
      if (!_isCurrent(bucket, request)) return;
      bucket.error = pesanError(error);
    } finally {
      if (_isCurrent(bucket, request)) {
        bucket.loading = false;
        _notify();
      }
    }
  }

  Future<void> muatLanjutan(StatusPesananOnline status) async {
    final bucket = _daftar[status]!;
    if (!bucket.hasMore || bucket.loading || bucket.loadingMore) return;
    final request = bucket.requestSequence;
    bucket
      ..loadingMore = true
      ..error = null;
    _notify();

    try {
      final page = await _repository.ambilPesanan(
        token: _token,
        status: status,
        page: bucket.page + 1,
        perPage: 25,
      );
      if (!_isCurrent(bucket, request)) return;
      final seenIds = bucket.items.map((item) => item.id).toSet();
      bucket
        ..items.addAll(page.data.where((item) => seenIds.add(item.id)))
        ..page = page.currentPage
        ..hasMore = page.hasMore;
    } catch (error) {
      if (!_isCurrent(bucket, request)) return;
      bucket.error = pesanError(error);
    } finally {
      if (_isCurrent(bucket, request)) {
        bucket.loadingMore = false;
        _notify();
      }
    }
  }

  Future<void> terima(
    PesananOnline order, {
    required bool kontakTerverifikasi,
  }) async {
    if (!kontakTerverifikasi) {
      throw StateError('Hubungi dan verifikasi customer sebelum menerima.');
    }
    if (!_mulaiAksi(order.id)) return;
    try {
      await _repository.terima(token: _token, id: order.id);
      _hapus(StatusPesananOnline.menungguVerifikasi, order.id);
      await _muatUlangSetelahAksi();
    } finally {
      _selesaiAksi(order.id);
    }
  }

  Future<void> tolak(PesananOnline order, {String? alasan}) async {
    if (!_mulaiAksi(order.id)) return;
    try {
      await _repository.tolak(token: _token, id: order.id, alasan: alasan);
      _hapus(StatusPesananOnline.menungguVerifikasi, order.id);
      _notify();
    } finally {
      _selesaiAksi(order.id);
    }
  }

  Future<void> batalkan(PesananOnline order, {String? alasan}) async {
    if (_pesananMemilikiPembayaranAktif(order)) {
      throw StateError(
        'Pesanan tidak dapat dibatalkan saat pembayaran Duitku masih aktif.',
      );
    }
    if (!_mulaiAksi(order.id)) return;
    try {
      await _repository.batalkan(token: _token, id: order.id, alasan: alasan);
      _hapus(StatusPesananOnline.diterima, order.id);
      _notify();
    } finally {
      _selesaiAksi(order.id);
    }
  }

  Future<TransaksiKasir?> bayar({
    required PesananOnline order,
    required String metodePembayaran,
    required int uangDiterima,
  }) async {
    if (_pesananMemilikiPembayaranAktif(order)) {
      throw StateError(
        'Pembayaran Duitku masih menunggu. Selesaikan atau tunggu sebelum memilih pembayaran lain.',
      );
    }
    if (!_mulaiAksi(order.id)) return null;
    try {
      final transaction = await _repository.bayar(
        token: _token,
        id: order.id,
        metodePembayaran: metodePembayaran,
        uangDiterima: uangDiterima,
      );
      _hapus(StatusPesananOnline.diterima, order.id);
      _notify();
      return transaction;
    } finally {
      _selesaiAksi(order.id);
    }
  }

  Future<PembayaranQrisDuitku> mulaiPembayaranQris(PesananOnline order) async {
    if (order.pembayaranAktif?.pending == true &&
        order.pembayaranAktif?.qris != true) {
      throw StateError(
        'Checkout Duitku pelanggan masih aktif. Tunggu pembayaran selesai sebelum memilih metode lain.',
      );
    }
    if (!_mulaiAksi(order.id)) {
      throw StateError('Pesanan sedang diproses. Coba lagi sebentar.');
    }
    final repository = _repository;
    try {
      if (repository is! PesananOnlineRepositoryDenganQris) {
        throw StateError('Pembayaran QRIS Duitku belum tersedia.');
      }
      final qrisRepository = repository as PesananOnlineRepositoryDenganQris;
      final aktif = _pembayaranQrisAktif[order.id];
      if (aktif?.menunggu == true || aktif?.berhasil == true) {
        PembayaranQrisDuitku? terbaru;
        try {
          terbaru = await periksaPembayaranDuitku(order.id, aktif!);
        } catch (_) {
          if (aktif!.memilikiInstruksiPembayaran) return aktif;
        }
        final checkedPayment = terbaru;
        if (checkedPayment?.berhasil == true) return checkedPayment!;
        if (checkedPayment != null &&
            checkedPayment.menunggu &&
            checkedPayment.memilikiInstruksiPembayaran) {
          return checkedPayment;
        }
      }
      final payment = await qrisRepository.mulaiPembayaranQrisPesanan(
        token: _token,
        id: order.id,
      );
      _pembayaranQrisAktif[order.id] = payment;
      _notify();
      return payment;
    } finally {
      _selesaiAksi(order.id);
    }
  }

  Future<PembayaranQrisDuitku> periksaPembayaranDuitku(
    int orderId,
    PembayaranQrisDuitku pembayaran,
  ) async {
    final repository = _repository;
    if (repository is! PesananOnlineRepositoryDenganQris) {
      throw StateError('Pembayaran QRIS Duitku belum tersedia.');
    }
    final qrisRepository = repository as PesananOnlineRepositoryDenganQris;
    final payment = await qrisRepository.periksaPembayaranDuitku(
      token: _token,
      pembayaran: pembayaran,
    );
    if (payment.menunggu || payment.berhasil) {
      _pembayaranQrisAktif[orderId] = payment;
    } else {
      _pembayaranQrisAktif.remove(orderId);
    }
    _notify();
    return payment;
  }

  Future<TransaksiKasir> selesaikanPembayaranQris(
    int orderId,
    PembayaranQrisDuitku payment,
  ) async {
    if (!payment.berhasil || payment.transaksi == null) {
      throw StateError('Duitku belum mengonfirmasi pembayaran QRIS.');
    }
    _pembayaranQrisAktif.remove(orderId);
    _hapus(StatusPesananOnline.diterima, orderId);
    _notify();
    await muat(StatusPesananOnline.diterima);
    return payment.transaksi!;
  }

  bool _pesananMemilikiPembayaranAktif(PesananOnline order) {
    final cached = _pembayaranQrisAktif[order.id];
    return order.pembayaranAktif?.pending == true ||
        cached?.menunggu == true ||
        cached?.berhasil == true;
  }

  Future<void> _muatUlangSetelahAksi() async {
    final sequence = ++_refreshSequence;
    await Future.wait([
      muat(StatusPesananOnline.menungguVerifikasi, sequence: sequence),
      muat(StatusPesananOnline.diterima, sequence: sequence),
    ]);
  }

  bool _mulaiAksi(int id) {
    if (!_aksiBerjalan.add(id)) return false;
    _notify();
    return true;
  }

  void _selesaiAksi(int id) {
    _aksiBerjalan.remove(id);
    _notify();
  }

  void _hapus(StatusPesananOnline status, int id) {
    _daftar[status]!.items.removeWhere((order) => order.id == id);
  }

  bool _isCurrent(_DaftarPesanan bucket, int request) =>
      !_disposed && request == bucket.requestSequence;

  void _notify() {
    if (!_disposed) notifyListeners();
  }

  @override
  void dispose() {
    _disposed = true;
    super.dispose();
  }
}

class _DaftarPesanan {
  List<PesananOnline> items = [];
  int page = 0;
  int requestSequence = 0;
  bool hasMore = false;
  bool loading = false;
  bool loadingMore = false;
  String? error;
}

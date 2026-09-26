import '../../domain/entities/menu_kasir.dart';
import '../../domain/entities/halaman_data.dart';
import '../../domain/entities/pembayaran_qris_duitku.dart';
import '../../domain/entities/rincian_kirim.dart';
import '../../domain/entities/transaksi_kasir.dart';
import '../../domain/repositories/kasir_repository.dart';
import '../datasources/kasir_remote_data_source.dart';

class KasirRepositoryImpl
    implements
        KasirRepositoryBerhalaman,
        KasirRepositoryDenganQris,
        KasirRepositoryDenganIdentitas {
  KasirRepositoryImpl(this._remoteDataSource);

  final KasirRemoteDataSource _remoteDataSource;

  @override
  Future<int> ambilIdKasir(String token) =>
      _remoteDataSource.ambilIdKasir(token);

  @override
  Future<List<MenuKasir>> ambilMenu(String token) {
    return _remoteDataSource.ambilMenu(token);
  }

  @override
  Future<HalamanData<MenuKasir>> ambilMenuHalaman(
    String token, {
    int page = 1,
    int perPage = 50,
    String? search,
    int? kategoriId,
  }) {
    return _remoteDataSource.ambilMenuHalaman(
      token,
      page: page,
      perPage: perPage,
      search: search,
      kategoriId: kategoriId,
    );
  }

  @override
  Future<List<MenuKasir>> ambilMenuUntukId(String token, List<int> ids) {
    return _remoteDataSource.ambilMenuUntukId(token, ids);
  }

  @override
  Future<List<TransaksiKasir>> ambilTransaksi(String token) {
    return _remoteDataSource.ambilTransaksi(token);
  }

  @override
  Future<HalamanData<TransaksiKasir>> ambilTransaksiHalaman(
    String token, {
    int page = 1,
    int perPage = 25,
    String? search,
    String? status,
  }) {
    return _remoteDataSource.ambilTransaksiHalaman(
      token,
      page: page,
      perPage: perPage,
      search: search,
      status: status,
    );
  }

  @override
  Future<TransaksiKasir> ambilDetailTransaksi(String token, int id) {
    return _remoteDataSource.ambilDetailTransaksi(token, id);
  }

  @override
  Future<TransaksiKasir> simpanTransaksi({
    required String token,
    required List<RincianKirim> rincian,
    required int uangDiterima,
    required String metodePembayaran,
    String? idempotencyKey,
  }) {
    return _remoteDataSource.simpanTransaksi(
      token: token,
      rincian: rincian,
      uangDiterima: uangDiterima,
      metodePembayaran: metodePembayaran,
      idempotencyKey: idempotencyKey,
    );
  }

  @override
  Future<PembayaranQrisDuitku> mulaiPembayaranQris({
    required String token,
    required List<RincianKirim> rincian,
    required String idempotencyKey,
  }) {
    return _remoteDataSource.mulaiPembayaranQris(
      token: token,
      rincian: rincian,
      idempotencyKey: idempotencyKey,
    );
  }

  @override
  Future<PembayaranQrisDuitku> periksaPembayaranDuitku({
    required String token,
    required PembayaranQrisDuitku pembayaran,
  }) {
    return _remoteDataSource.periksaPembayaranDuitku(
      token: token,
      pembayaran: pembayaran,
    );
  }
}

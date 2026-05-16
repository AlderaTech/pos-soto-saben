import '../../domain/entities/menu_kasir.dart';
import '../../domain/entities/rincian_kirim.dart';
import '../../domain/entities/transaksi_kasir.dart';
import '../../domain/repositories/kasir_repository.dart';
import '../datasources/kasir_remote_data_source.dart';

class KasirRepositoryImpl implements KasirRepository {
  KasirRepositoryImpl(this._remoteDataSource);

  final KasirRemoteDataSource _remoteDataSource;

  @override
  Future<List<MenuKasir>> ambilMenu(String token) {
    return _remoteDataSource.ambilMenu(token);
  }

  @override
  Future<List<TransaksiKasir>> ambilTransaksi(String token) {
    return _remoteDataSource.ambilTransaksi(token);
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
  }) {
    return _remoteDataSource.simpanTransaksi(
      token: token,
      rincian: rincian,
      uangDiterima: uangDiterima,
      metodePembayaran: metodePembayaran,
    );
  }
}

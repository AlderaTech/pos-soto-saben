import '../entities/menu_kasir.dart';
import '../entities/rincian_kirim.dart';
import '../entities/transaksi_kasir.dart';

abstract class KasirRepository {
  Future<List<MenuKasir>> ambilMenu(String token);

  Future<List<TransaksiKasir>> ambilTransaksi(String token);

  Future<TransaksiKasir> ambilDetailTransaksi(String token, int id);

  Future<TransaksiKasir> simpanTransaksi({
    required String token,
    required List<RincianKirim> rincian,
    required int uangDiterima,
    required String metodePembayaran,
  });
}

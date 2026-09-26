import '../entities/menu_kasir.dart';
import '../entities/halaman_data.dart';
import '../entities/rincian_kirim.dart';
import '../entities/transaksi_kasir.dart';
import '../entities/pembayaran_qris_duitku.dart';

abstract class KasirRepository {
  Future<List<MenuKasir>> ambilMenu(String token);

  Future<List<TransaksiKasir>> ambilTransaksi(String token);

  Future<TransaksiKasir> ambilDetailTransaksi(String token, int id);

  Future<TransaksiKasir> simpanTransaksi({
    required String token,
    required List<RincianKirim> rincian,
    required int uangDiterima,
    required String metodePembayaran,
    String? idempotencyKey,
  });
}

abstract interface class KasirRepositoryBerhalaman implements KasirRepository {
  Future<HalamanData<MenuKasir>> ambilMenuHalaman(
    String token, {
    int page = 1,
    int perPage = 50,
    String? search,
    int? kategoriId,
  });

  Future<List<MenuKasir>> ambilMenuUntukId(String token, List<int> ids);

  Future<HalamanData<TransaksiKasir>> ambilTransaksiHalaman(
    String token, {
    int page = 1,
    int perPage = 25,
    String? search,
    String? status,
  });
}

abstract interface class KasirRepositoryDenganIdentitas {
  Future<int> ambilIdKasir(String token);
}

/// Capability interface kept separate so existing repository fakes and
/// integrations that only support cash/debit remain source-compatible.
abstract interface class KasirRepositoryDenganQris {
  Future<PembayaranQrisDuitku> mulaiPembayaranQris({
    required String token,
    required List<RincianKirim> rincian,
    required String idempotencyKey,
  });

  Future<PembayaranQrisDuitku> periksaPembayaranDuitku({
    required String token,
    required PembayaranQrisDuitku pembayaran,
  });
}

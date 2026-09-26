import '../entities/pesanan_online.dart';
import '../entities/pembayaran_qris_duitku.dart';
import '../entities/transaksi_kasir.dart';

abstract interface class PesananOnlineRepository {
  Future<HalamanPesananOnline> ambilPesanan({
    required String token,
    required StatusPesananOnline status,
    int page = 1,
    int perPage = 25,
  });

  Future<void> terima({required String token, required int id});

  Future<void> tolak({required String token, required int id, String? alasan});

  Future<void> batalkan({
    required String token,
    required int id,
    String? alasan,
  });

  Future<TransaksiKasir> bayar({
    required String token,
    required int id,
    required String metodePembayaran,
    required int uangDiterima,
  });
}

abstract interface class PesananOnlineRepositoryDenganQris {
  Future<PembayaranQrisDuitku> mulaiPembayaranQrisPesanan({
    required String token,
    required int id,
  });

  Future<PembayaranQrisDuitku> periksaPembayaranDuitku({
    required String token,
    required PembayaranQrisDuitku pembayaran,
  });
}

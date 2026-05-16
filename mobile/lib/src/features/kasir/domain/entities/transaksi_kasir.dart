class TransaksiKasir {
  const TransaksiKasir({
    required this.id,
    required this.kodeTransaksi,
    required this.subtotal,
    required this.diskon,
    required this.totalBayar,
    required this.uangDiterima,
    required this.uangKembali,
    required this.metodePembayaran,
    required this.status,
    required this.tanggalTransaksi,
    this.catatan,
    this.alasanPembatalan,
    this.rincian = const [],
  });

  final int id;
  final String kodeTransaksi;
  final int subtotal;
  final int diskon;
  final int totalBayar;
  final int uangDiterima;
  final int uangKembali;
  final String metodePembayaran;
  final String status;
  final DateTime tanggalTransaksi;
  final String? catatan;
  final String? alasanPembatalan;
  final List<RincianTransaksiKasir> rincian;
}

class RincianTransaksiKasir {
  const RincianTransaksiKasir({
    required this.namaMenu,
    required this.hargaJual,
    required this.jumlah,
    required this.subtotal,
  });

  final String namaMenu;
  final int hargaJual;
  final int jumlah;
  final int subtotal;
}

class PesananOnline {
  const PesananOnline({
    required this.id,
    required this.kode,
    required this.nama,
    required this.nomorTelepon,
    required this.jadwalAmbil,
    required this.status,
    required this.subtotal,
    required this.totalBayar,
    required this.rincian,
    this.catatan,
    this.pembayaranAktif,
  });

  final int id;
  final String kode;
  final String nama;
  final String nomorTelepon;
  final String jadwalAmbil;
  final String? catatan;
  final String status;
  final int subtotal;
  final int totalBayar;
  final List<RincianPesananOnline> rincian;
  final PembayaranAktifPesanan? pembayaranAktif;

  PesananOnline copyWith({String? status}) => PesananOnline(
    id: id,
    kode: kode,
    nama: nama,
    nomorTelepon: nomorTelepon,
    jadwalAmbil: jadwalAmbil,
    catatan: catatan,
    status: status ?? this.status,
    subtotal: subtotal,
    totalBayar: totalBayar,
    rincian: rincian,
    pembayaranAktif: pembayaranAktif,
  );
}

class PembayaranAktifPesanan {
  const PembayaranAktifPesanan({
    required this.id,
    required this.metode,
    required this.status,
    this.expiresAt,
    this.paymentUrl,
  });

  final int id;
  final String metode;
  final String status;
  final DateTime? expiresAt;
  final String? paymentUrl;

  bool get pending => status == 'pending';
  bool get qris => metode == 'qris';
  bool get pop => metode == 'pop';
}

class RincianPesananOnline {
  const RincianPesananOnline({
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

class HalamanPesananOnline {
  const HalamanPesananOnline({
    required this.data,
    required this.currentPage,
    required this.hasMore,
  });

  final List<PesananOnline> data;
  final int currentPage;
  final bool hasMore;
}

enum StatusPesananOnline { menungguVerifikasi, diterima }

extension StatusPesananOnlineValue on StatusPesananOnline {
  String get apiValue => switch (this) {
    StatusPesananOnline.menungguVerifikasi => 'menunggu_verifikasi',
    StatusPesananOnline.diterima => 'diterima',
  };

  String get label => switch (this) {
    StatusPesananOnline.menungguVerifikasi => 'Perlu diverifikasi',
    StatusPesananOnline.diterima => 'Siap dibayar',
  };
}

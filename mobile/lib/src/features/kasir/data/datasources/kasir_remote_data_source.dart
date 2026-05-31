import '../../../../core/network/api_client.dart';
import '../../domain/entities/menu_kasir.dart';
import '../../domain/entities/rincian_kirim.dart';
import '../../domain/entities/transaksi_kasir.dart';

class KasirRemoteDataSource {
  KasirRemoteDataSource(this._client);

  final ApiClient _client;

  Future<List<MenuKasir>> ambilMenu(String token) async {
    final data = await _client.getJson('/menu', token: token);

    return (data['data'] as List<dynamic>)
        .map((item) => _menuDariJson(item as Map<String, dynamic>))
        .toList();
  }

  Future<List<TransaksiKasir>> ambilTransaksi(String token) async {
    final data = await _client.getJson('/transaksi', token: token);

    return (data['data'] as List<dynamic>)
        .map((item) => _transaksiDariJson(item as Map<String, dynamic>))
        .toList();
  }

  Future<TransaksiKasir> ambilDetailTransaksi(String token, int id) async {
    final data = await _client.getJson('/transaksi/$id', token: token);

    return _transaksiDariJson(data['data'] as Map<String, dynamic>);
  }

  Future<TransaksiKasir> simpanTransaksi({
    required String token,
    required List<RincianKirim> rincian,
    required int uangDiterima,
    required String metodePembayaran,
  }) async {
    final data = await _client.postJson(
      '/transaksi',
      token: token,
      data: {
        'rincian': rincian
            .map((item) => {'menu_id': item.menuId, 'jumlah': item.jumlah})
            .toList(),
        'uang_diterima': uangDiterima,
        'diskon': 0,
        'metode_pembayaran': metodePembayaran,
      },
      pesanFallback: 'Transaksi gagal disimpan.',
    );

    return _transaksiDariJson(data['data'] as Map<String, dynamic>);
  }

  MenuKasir _menuDariJson(Map<String, dynamic> json) {
    final kategoriJson = json['kategori'];

    return MenuKasir(
      id: json['id'] as int,
      nama: json['nama'] as String,
      hargaJual: int.parse(json['harga_jual'].toString().split('.').first),
      stokMenu: json['stok_menu'] as int,
      kategori: kategoriJson is Map<String, dynamic>
          ? kategoriJson['nama'] as String?
          : null,
      gambarUrl: json['gambar_url'] as String?,
    );
  }

  TransaksiKasir _transaksiDariJson(Map<String, dynamic> json) {
    final rincian = json['rincian'];

    return TransaksiKasir(
      id: json['id'] as int,
      kodeTransaksi: json['kode_transaksi'] as String,
      subtotal: _angkaUang(json['subtotal']),
      diskon: _angkaUang(json['diskon']),
      totalBayar: _angkaUang(json['total_bayar']),
      uangDiterima: _angkaUang(json['uang_diterima']),
      uangKembali: _angkaUang(json['uang_kembali']),
      metodePembayaran: json['metode_pembayaran'] as String? ?? 'tunai',
      status: json['status'] as String,
      tanggalTransaksi: tanggalWibDariApi(json['tanggal_transaksi'] as String),
      catatan: json['catatan'] as String?,
      alasanPembatalan: json['alasan_pembatalan'] as String?,
      rincian: rincian is List<dynamic>
          ? rincian
                .map((item) => _rincianDariJson(item as Map<String, dynamic>))
                .toList()
          : const [],
    );
  }

  RincianTransaksiKasir _rincianDariJson(Map<String, dynamic> json) {
    return RincianTransaksiKasir(
      namaMenu: json['nama_menu'] as String,
      hargaJual: _angkaUang(json['harga_jual']),
      jumlah: json['jumlah'] as int,
      subtotal: _angkaUang(json['subtotal']),
    );
  }

  int _angkaUang(Object? nilai) {
    return int.parse((nilai ?? 0).toString().split('.').first);
  }
}

DateTime tanggalWibDariApi(String nilai) {
  final parsed = DateTime.parse(nilai);
  final hasTimezone = RegExp(r'(Z|[+-]\d{2}:?\d{2})$').hasMatch(nilai);

  if (!hasTimezone) {
    return parsed;
  }

  final wib = parsed.toUtc().add(const Duration(hours: 7));

  return DateTime(
    wib.year,
    wib.month,
    wib.day,
    wib.hour,
    wib.minute,
    wib.second,
    wib.millisecond,
    wib.microsecond,
  );
}

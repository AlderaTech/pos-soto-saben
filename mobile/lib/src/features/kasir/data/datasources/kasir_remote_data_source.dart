import '../../../../core/network/api_client.dart';
import '../../domain/entities/menu_kasir.dart';
import '../../domain/entities/halaman_data.dart';
import '../../domain/entities/pembayaran_duitku.dart';
import '../../domain/entities/rincian_kirim.dart';
import '../../domain/entities/transaksi_kasir.dart';

class KasirRemoteDataSource {
  KasirRemoteDataSource(this._client);

  final ApiClient _client;

  Future<int> ambilIdKasir(String token) async {
    final data = await _client.getJson('/saya', token: token);
    final user = data['data'];
    if (user is! Map || int.tryParse('${user['id']}') == null) {
      throw StateError('Identitas kasir tidak dapat diverifikasi.');
    }
    return int.parse('${user['id']}');
  }

  Future<List<MenuKasir>> ambilMenu(String token) async {
    final page = await ambilMenuHalaman(token);
    return page.data;
  }

  Future<HalamanData<MenuKasir>> ambilMenuHalaman(
    String token, {
    int page = 1,
    int perPage = 50,
    String? search,
    int? kategoriId,
  }) async {
    final normalizedSearch = search?.trim();
    final data = await _client.getJson(
      '/menu',
      token: token,
      queryParameters: {
        'page': page,
        'per_page': perPage,
        'search': ?(normalizedSearch?.isNotEmpty == true
            ? normalizedSearch
            : null),
        'kategori_id': ?kategoriId,
      },
    );

    final meta = _meta(data, fallbackPerPage: perPage);
    return HalamanData(
      data: (data['data'] as List<dynamic>)
          .map((item) => _menuDariJson(item as Map<String, dynamic>))
          .toList(),
      currentPage: meta.$1,
      perPage: meta.$2,
      hasMore: meta.$3,
      categories: _kategoriDariJson(data['categories']),
    );
  }

  Future<List<MenuKasir>> ambilMenuUntukId(String token, List<int> ids) async {
    if (ids.isEmpty) return const [];
    final result = await _client.getJson(
      '/menu',
      token: token,
      queryParameters: {'ids[]': ids},
    );
    return (result['data'] as List<dynamic>)
        .map((item) => _menuDariJson(item as Map<String, dynamic>))
        .toList();
  }

  Future<List<TransaksiKasir>> ambilTransaksi(String token) async {
    final page = await ambilTransaksiHalaman(token);
    return page.data;
  }

  Future<HalamanData<TransaksiKasir>> ambilTransaksiHalaman(
    String token, {
    int page = 1,
    int perPage = 25,
    String? search,
    String? status,
  }) async {
    final data = await _client.getJson(
      '/transaksi',
      token: token,
      queryParameters: {
        'page': page,
        'per_page': perPage,
        if (search?.trim().isNotEmpty == true) 'cari': search!.trim(),
        if (status?.isNotEmpty == true && status != 'semua') 'status': status,
      },
    );

    final meta = _meta(data, fallbackPerPage: perPage);
    return HalamanData(
      data: (data['data'] as List<dynamic>)
          .map((item) => _transaksiDariJson(item as Map<String, dynamic>))
          .toList(),
      currentPage: meta.$1,
      perPage: meta.$2,
      hasMore: meta.$3,
    );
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
    String? idempotencyKey,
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
        'idempotency_key': ?idempotencyKey,
      },
      pesanFallback: 'Transaksi gagal disimpan.',
    );

    return _transaksiDariJson(data['data'] as Map<String, dynamic>);
  }

  Future<PembayaranDuitku> mulaiPembayaranDigital({
    required String token,
    required List<RincianKirim> rincian,
    required String idempotencyKey,
  }) async {
    final response = await _client.postJson(
      '/transaksi/pop',
      token: token,
      data: {
        'rincian': rincian
            .map((item) => {'menu_id': item.menuId, 'jumlah': item.jumlah})
            .toList(),
        'uang_diterima': 0,
        'diskon': 0,
        'idempotency_key': idempotencyKey,
      },
      pesanFallback: 'Checkout Duitku gagal dibuat.',
    );
    return _pembayaranDariJson(_map(response['data']));
  }

  Future<PembayaranDuitku> periksaPembayaranDuitku({
    required String token,
    required PembayaranDuitku pembayaran,
  }) async {
    final response = await _client.getJson(
      '/pembayaran-duitku/${pembayaran.id}/status',
      token: token,
    );
    return _pembayaranDariJson(_map(response['data']), fallback: pembayaran);
  }

  PembayaranDuitku _pembayaranDariJson(
    Map<String, dynamic> json, {
    PembayaranDuitku? fallback,
  }) {
    final rawTransaction = json['transaksi'];
    final rawExpiresAt = json['expires_at'];
    return PembayaranDuitku(
      id: json['id'] == null ? fallback?.id ?? 0 : _angkaUang(json['id']),
      status: json['status']?.toString() ?? fallback?.status ?? 'pending',
      merchantOrderId:
          json['merchant_order_id']?.toString() ??
          fallback?.merchantOrderId ??
          '',
      reference: json['reference']?.toString() ?? fallback?.reference,
      metode: json['metode']?.toString() ?? fallback?.metode,
      qrString: json['qr_string']?.toString() ?? fallback?.qrString,
      paymentUrl: json['payment_url']?.toString() ?? fallback?.paymentUrl,
      amount: json['amount'] == null
          ? fallback?.amount ?? 0
          : _angkaUang(json['amount']),
      expiresAt: rawExpiresAt == null
          ? fallback?.expiresAt
          : DateTime.tryParse('$rawExpiresAt')?.toLocal() ??
                fallback?.expiresAt,
      transaksi: rawTransaction is Map
          ? _transaksiDariJson(Map<String, dynamic>.from(rawTransaction))
          : null,
    );
  }

  Map<String, dynamic> _map(Object? value) {
    if (value is Map<String, dynamic>) return value;
    if (value is Map) return Map<String, dynamic>.from(value);
    return const {};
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
      kategoriId: kategoriJson is Map<String, dynamic>
          ? int.tryParse('${kategoriJson['id']}')
          : int.tryParse('${json['kategori_id']}'),
      gambarUrl: json['gambar_url'] as String?,
    );
  }

  TransaksiKasir _transaksiDariJson(Map<String, dynamic> json) {
    final rincian = json['rincian'];
    final rawDate = json['tanggal_transaksi'] ?? json['created_at'];

    return TransaksiKasir(
      id: int.tryParse('${json['id']}') ?? 0,
      kodeTransaksi: json['kode_transaksi']?.toString() ?? '',
      subtotal: _angkaUang(json['subtotal']),
      diskon: _angkaUang(json['diskon']),
      totalBayar: _angkaUang(json['total_bayar']),
      uangDiterima: _angkaUang(json['uang_diterima']),
      uangKembali: _angkaUang(json['uang_kembali']),
      metodePembayaran: json['metode_pembayaran'] as String? ?? 'tunai',
      status: json['status']?.toString() ?? 'menunggu_pembayaran',
      tanggalTransaksi: rawDate is String
          ? tanggalWibDariApi(rawDate)
          : DateTime.now(),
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

  (int, int, bool) _meta(
    Map<String, dynamic> response, {
    required int fallbackPerPage,
  }) {
    final meta = response['meta'];
    if (meta is! Map) return (1, fallbackPerPage, false);
    final currentPage = int.tryParse('${meta['current_page']}') ?? 1;
    final perPage = int.tryParse('${meta['per_page']}') ?? fallbackPerPage;
    return (currentPage, perPage, meta['has_more'] == true);
  }

  List<MapEntry<int, String>> _kategoriDariJson(Object? json) {
    if (json is! List) return const [];
    return json
        .whereType<Map>()
        .map((item) {
          final map = Map<String, dynamic>.from(item);
          return MapEntry(
            int.tryParse('${map['id']}') ?? 0,
            map['nama']?.toString() ?? '',
          );
        })
        .where((item) => item.key > 0 && item.value.isNotEmpty)
        .toList();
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

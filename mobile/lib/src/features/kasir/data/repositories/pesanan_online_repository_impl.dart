import '../../../../core/error/api_exception.dart';
import '../../../../core/network/api_client.dart';
import '../../domain/entities/pesanan_online.dart';
import '../../domain/entities/pembayaran_duitku.dart';
import '../../domain/entities/transaksi_kasir.dart';
import '../../domain/repositories/pesanan_online_repository.dart';

class PesananOnlineRepositoryImpl
    implements PesananOnlineRepository, PesananOnlineRepositoryDenganDuitku {
  PesananOnlineRepositoryImpl(this._client);

  final ApiClient _client;

  @override
  Future<HalamanPesananOnline> ambilPesanan({
    required String token,
    required StatusPesananOnline status,
    int page = 1,
    int perPage = 25,
  }) async {
    final response = await _client.getJson(
      '/pesanan-online',
      token: token,
      queryParameters: {
        'status': status.apiValue,
        'page': page,
        'per_page': perPage,
      },
    );
    final rawItems = response['data'];
    if (rawItems is! List) {
      throw ApiException('Format daftar pesanan tidak valid.');
    }

    final meta = response['meta'];
    final currentPage = meta is Map
        ? int.tryParse('${meta['current_page']}') ?? page
        : page;
    final hasMore = _hasMore(meta, rawItems.length, perPage);

    return HalamanPesananOnline(
      data: rawItems
          .whereType<Map>()
          .map((item) => _pesananDariJson(Map<String, dynamic>.from(item)))
          .toList(growable: false),
      currentPage: currentPage,
      hasMore: hasMore,
    );
  }

  @override
  Future<void> terima({required String token, required int id}) async {
    await _client.postJson(
      '/pesanan-online/$id/terima',
      token: token,
      data: const {'kontak_terverifikasi': true},
      pesanFallback: 'Pesanan gagal diterima.',
    );
  }

  @override
  Future<void> tolak({
    required String token,
    required int id,
    String? alasan,
  }) async {
    await _client.postJson(
      '/pesanan-online/$id/tolak',
      token: token,
      data: {if (alasan?.trim().isNotEmpty == true) 'alasan': alasan!.trim()},
      pesanFallback: 'Pesanan gagal ditolak.',
    );
  }

  @override
  Future<void> batalkan({
    required String token,
    required int id,
    String? alasan,
  }) async {
    await _client.postJson(
      '/pesanan-online/$id/batalkan',
      token: token,
      data: {if (alasan?.trim().isNotEmpty == true) 'alasan': alasan!.trim()},
      pesanFallback: 'Pesanan gagal dibatalkan.',
    );
  }

  @override
  Future<TransaksiKasir> bayar({
    required String token,
    required int id,
    required String metodePembayaran,
    required int uangDiterima,
  }) async {
    final response = await _client.postJson(
      '/pesanan-online/$id/bayar',
      token: token,
      data: {
        'metode_pembayaran': metodePembayaran,
        'uang_diterima': uangDiterima,
      },
      pesanFallback: 'Pembayaran pesanan gagal disimpan.',
    );
    final transaction = response['data'];
    if (transaction is! Map) {
      throw ApiException('Format transaksi pembayaran tidak valid.');
    }
    return _transaksiDariJson(Map<String, dynamic>.from(transaction));
  }

  @override
  Future<PembayaranDuitku> mulaiPembayaranDigitalPesanan({
    required String token,
    required int id,
  }) async {
    final response = await _client.postJson(
      '/pesanan-online/$id/bayar-pop',
      token: token,
      data: const {},
      pesanFallback: 'Checkout Duitku untuk pesanan gagal dibuat.',
    );
    return _pembayaranDariJson(_map(response['data']));
  }

  @override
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
      id: json['id'] == null ? fallback?.id ?? 0 : _angka(json['id']),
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
          : _uang(json['amount']),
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

  PesananOnline _pesananDariJson(Map<String, dynamic> json) {
    final rawDetails = json['rincian'];
    final rawActivePayment = json['pembayaran_aktif'];
    final details = rawDetails is List
        ? rawDetails
              .whereType<Map>()
              .map((item) => _rincianDariJson(Map<String, dynamic>.from(item)))
              .toList(growable: false)
        : const <RincianPesananOnline>[];

    return PesananOnline(
      id: _angka(json['id']),
      kode: json['kode']?.toString() ?? 'Pesanan #${json['id']}',
      nama: json['nama']?.toString() ?? 'Customer',
      nomorTelepon: json['nomor_telepon']?.toString() ?? '',
      jadwalAmbil: json['jadwal_ambil']?.toString() ?? '',
      catatan: json['catatan']?.toString(),
      status: json['status']?.toString() ?? '',
      subtotal: _uang(json['subtotal']),
      totalBayar: _uang(json['total_bayar']),
      rincian: details,
      pembayaranAktif: rawActivePayment is Map
          ? _pembayaranAktifDariJson(
              Map<String, dynamic>.from(rawActivePayment),
            )
          : null,
    );
  }

  PembayaranAktifPesanan _pembayaranAktifDariJson(Map<String, dynamic> json) {
    return PembayaranAktifPesanan(
      id: _angka(json['id']),
      metode: json['metode']?.toString() ?? '',
      status: json['status']?.toString() ?? '',
      expiresAt: DateTime.tryParse('${json['expires_at'] ?? ''}')?.toLocal(),
      paymentUrl: json['payment_url']?.toString(),
    );
  }

  RincianPesananOnline _rincianDariJson(Map<String, dynamic> json) {
    return RincianPesananOnline(
      namaMenu: json['nama_menu']?.toString() ?? 'Menu',
      hargaJual: _uang(json['harga_jual']),
      jumlah: _angka(json['jumlah']),
      subtotal: _uang(json['subtotal']),
    );
  }

  TransaksiKasir _transaksiDariJson(Map<String, dynamic> json) {
    final rawDetails = json['rincian'];
    final details = rawDetails is List
        ? rawDetails
              .whereType<Map>()
              .map((item) {
                final detail = Map<String, dynamic>.from(item);
                return RincianTransaksiKasir(
                  namaMenu: detail['nama_menu']?.toString() ?? 'Menu',
                  hargaJual: _uang(detail['harga_jual']),
                  jumlah: _angka(detail['jumlah']),
                  subtotal: _uang(detail['subtotal']),
                );
              })
              .toList(growable: false)
        : const <RincianTransaksiKasir>[];
    final dateRaw = json['tanggal_transaksi'] ?? json['created_at'];
    final transactionDate = dateRaw is String
        ? _tanggalDariApi(dateRaw)
        : DateTime.now();
    final total = _uang(json['total_bayar']);
    final received = _uang(json['uang_diterima'] ?? total);

    return TransaksiKasir(
      id: _angka(json['id']),
      kodeTransaksi: json['kode_transaksi']?.toString() ?? '',
      subtotal: _uang(json['subtotal'] ?? total),
      diskon: _uang(json['diskon']),
      totalBayar: total,
      uangDiterima: received,
      uangKembali: _uang(json['uang_kembali'] ?? (received - total)),
      metodePembayaran: json['metode_pembayaran']?.toString() ?? 'tunai',
      status: json['status']?.toString() ?? 'menunggu_pembayaran',
      tanggalTransaksi: transactionDate,
      catatan: json['catatan']?.toString(),
      alasanPembatalan: json['alasan_pembatalan']?.toString(),
      rincian: details,
    );
  }

  DateTime _tanggalDariApi(String value) {
    final parsed = DateTime.tryParse(value);
    if (parsed == null) return DateTime.now();
    final hasTimezone = RegExp(r'(Z|[+-]\d{2}:?\d{2})$').hasMatch(value);
    if (!hasTimezone) return parsed;
    return parsed.toUtc().add(const Duration(hours: 7));
  }

  int _angka(Object? value) {
    if (value is num) return value.toInt();
    return int.tryParse('${value ?? 0}') ?? 0;
  }

  bool _hasMore(Object? meta, int itemCount, int perPage) {
    if (meta is! Map) return itemCount >= perPage;
    final hasMore = meta['has_more'];
    if (hasMore is bool) return hasMore;
    if (hasMore is num) return hasMore != 0;
    if (meta['next_page_url'] != null) return true;
    final currentPage = _angka(meta['current_page']);
    final lastPage = _angka(meta['last_page']);
    if (lastPage > 0) return currentPage < lastPage;
    return itemCount >= perPage;
  }

  int _uang(Object? value) {
    if (value is num) return value.round();
    final text = '${value ?? 0}'.trim();
    final parsed = num.tryParse(text);
    if (parsed != null) return parsed.round();
    return int.tryParse(text.replaceAll(RegExp(r'[^0-9-]'), '')) ?? 0;
  }
}

import 'transaksi_kasir.dart';

class PembayaranDuitku {
  const PembayaranDuitku({
    required this.id,
    required this.status,
    required this.merchantOrderId,
    required this.amount,
    required this.expiresAt,
    this.reference,
    this.metode,
    this.qrString,
    this.paymentUrl,
    this.transaksi,
  });

  final int id;
  final String status;
  final String merchantOrderId;
  final int amount;
  final DateTime? expiresAt;
  final String? reference;
  final String? metode;
  final String? qrString;
  final String? paymentUrl;
  final TransaksiKasir? transaksi;

  bool get menunggu => status == 'pending';
  bool get berhasil => status == 'success';
  bool get kedaluwarsa => status == 'expired';
  bool get gagal => status == 'failed';
  bool get pop => metode == 'pop';
  bool get terminal => berhasil || kedaluwarsa || gagal;
  bool get memilikiInstruksiPembayaran =>
      qrString?.trim().isNotEmpty == true ||
      paymentUrl?.trim().isNotEmpty == true;
}

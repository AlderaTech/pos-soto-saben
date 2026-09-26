import 'dart:convert';
import 'dart:typed_data';

import '../../../../core/error/api_exception.dart';
import '../../../../core/network/api_client.dart';

class StrukTransaksiService {
  StrukTransaksiService(this._client);

  final ApiClient _client;

  Future<Uint8List> ambilPdf(String token, int idTransaksi) async {
    final bytes = await _client.getBytes(
      '/transaksi/$idTransaksi/struk',
      token: token,
      pesanFallback: 'Struk transaksi gagal diunduh.',
    );

    if (bytes.length < 5 || ascii.decode(bytes.take(5).toList()) != '%PDF-') {
      throw ApiException('Server tidak mengirim struk PDF yang valid.');
    }

    return bytes;
  }
}

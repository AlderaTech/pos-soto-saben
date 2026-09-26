import 'package:file_saver/file_saver.dart';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../../../core/error/api_exception.dart';
import '../../../../core/network/api_client.dart';
import '../../../auth/presentation/controllers/auth_controller.dart';
import '../../data/services/struk_transaksi_service.dart';

class TombolUnduhStruk extends StatefulWidget {
  const TombolUnduhStruk({
    required this.idTransaksi,
    required this.kodeTransaksi,
    super.key,
  });

  final int idTransaksi;
  final String kodeTransaksi;

  @override
  State<TombolUnduhStruk> createState() => _TombolUnduhStrukState();
}

class _TombolUnduhStrukState extends State<TombolUnduhStruk> {
  bool _sedangMengunduh = false;

  Future<void> _unduh() async {
    if (_sedangMengunduh) return;

    final token = context.read<AuthController>().token;
    if (token == null) {
      _tampilkanPesan('Sesi kasir berakhir. Silakan masuk kembali.');
      return;
    }

    setState(() => _sedangMengunduh = true);

    try {
      final api = context.read<ApiClient>();
      final bytes = await StrukTransaksiService(api)
          .ambilPdf(token, widget.idTransaksi);

      if (!mounted) return;
      final savedPath = await FileSaver.instance.saveAs(
        name: 'struk-${widget.kodeTransaksi}',
        bytes: bytes,
        fileExtension: 'pdf',
        mimeType: MimeType.pdf,
      );

      if (!mounted) return;
      _tampilkanPesan(
        savedPath == null
            ? 'Penyimpanan struk dibatalkan.'
            : 'Struk berhasil disimpan.',
      );
    } catch (error) {
      if (!mounted) return;
      _tampilkanPesan('Struk gagal diunduh: ${pesanError(error)}');
    } finally {
      if (mounted) setState(() => _sedangMengunduh = false);
    }
  }

  void _tampilkanPesan(String pesan) {
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(pesan)));
  }

  @override
  Widget build(BuildContext context) {
    return OutlinedButton.icon(
      onPressed: _sedangMengunduh ? null : _unduh,
      icon: _sedangMengunduh
          ? const SizedBox.square(
              dimension: 18,
              child: CircularProgressIndicator(strokeWidth: 2),
            )
          : const Icon(Icons.download_outlined),
      label: Text(_sedangMengunduh ? 'Menyiapkan struk…' : 'Unduh struk PDF'),
    );
  }
}

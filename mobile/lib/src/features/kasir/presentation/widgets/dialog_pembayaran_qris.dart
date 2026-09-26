import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:qr_flutter/qr_flutter.dart';

import '../../../../core/utils/currency_input.dart';
import '../../domain/entities/pembayaran_qris_duitku.dart';

Future<PembayaranQrisDuitku?> tampilkanDialogPembayaranQris(
  BuildContext context, {
  required PembayaranQrisDuitku pembayaran,
  required Future<PembayaranQrisDuitku> Function(
    PembayaranQrisDuitku pembayaran,
  )
  periksaStatus,
}) {
  return showDialog<PembayaranQrisDuitku>(
    context: context,
    barrierDismissible: true,
    builder: (context) => _DialogPembayaranQris(
      pembayaran: pembayaran,
      periksaStatus: periksaStatus,
    ),
  );
}

class _DialogPembayaranQris extends StatefulWidget {
  const _DialogPembayaranQris({
    required this.pembayaran,
    required this.periksaStatus,
  });

  final PembayaranQrisDuitku pembayaran;
  final Future<PembayaranQrisDuitku> Function(PembayaranQrisDuitku pembayaran)
  periksaStatus;

  @override
  State<_DialogPembayaranQris> createState() => _DialogPembayaranQrisState();
}

class _DialogPembayaranQrisState extends State<_DialogPembayaranQris> {
  late PembayaranQrisDuitku pembayaran = widget.pembayaran;
  Timer? _timer;
  var _ticks = 0;
  var _sedangMemeriksa = false;
  String? _galatPemeriksaan;

  @override
  void initState() {
    super.initState();
    _timer = Timer.periodic(const Duration(seconds: 1), (_) {
      if (!mounted) return;
      setState(() => _ticks++);
      if (_ticks % 4 == 0 &&
          (pembayaran.menunggu ||
              (pembayaran.berhasil && pembayaran.transaksi == null))) {
        _periksa();
      }
    });
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final isPending = pembayaran.menunggu;
    final isSuccess = pembayaran.berhasil;
    final title = isSuccess
        ? 'Pembayaran berhasil'
        : pembayaran.kedaluwarsa
        ? 'QRIS kedaluwarsa'
        : pembayaran.gagal
        ? 'Pembayaran gagal'
        : 'Bayar dengan QRIS';
    final color = isSuccess
        ? const Color(0xFF047857)
        : isPending
        ? const Color(0xFFB45309)
        : Theme.of(context).colorScheme.error;

    return AlertDialog(
      title: Row(
        children: [
          Icon(
            isSuccess
                ? Icons.check_circle_outline
                : isPending
                ? Icons.qr_code_2
                : Icons.error_outline,
            color: color,
          ),
          const SizedBox(width: 10),
          Expanded(child: Text(title)),
        ],
      ),
      content: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(
              formatRupiah.format(pembayaran.amount),
              style: Theme.of(context).textTheme.titleLarge?.copyWith(
                color: const Color(0xFF047857),
                fontWeight: FontWeight.w800,
              ),
            ),
            const SizedBox(height: 12),
            if (isPending && pembayaran.qrString?.isNotEmpty == true) ...[
              DecoratedBox(
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: const Color(0xFFE4E7E5)),
                ),
                child: Padding(
                  padding: const EdgeInsets.all(12),
                  child: QrImageView(
                    data: pembayaran.qrString!,
                    version: QrVersions.auto,
                    size: 224,
                    gapless: false,
                    errorStateBuilder: (context, error) => const SizedBox(
                      width: 224,
                      height: 224,
                      child: Center(
                        child: Text('QRIS tidak dapat ditampilkan.'),
                      ),
                    ),
                  ),
                ),
              ),
              const SizedBox(height: 14),
              const Text(
                'Pindai QR ini menggunakan aplikasi pembayaran customer.',
                textAlign: TextAlign.center,
              ),
            ] else if (isPending &&
                pembayaran.paymentUrl?.trim().isNotEmpty == true) ...[
              SelectableText(
                pembayaran.paymentUrl!,
                textAlign: TextAlign.center,
              ),
              TextButton.icon(
                onPressed: () async {
                  await Clipboard.setData(
                    ClipboardData(text: pembayaran.paymentUrl!),
                  );
                  if (!context.mounted) return;
                  ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(content: Text('Tautan pembayaran disalin.')),
                  );
                },
                icon: const Icon(Icons.copy_outlined),
                label: const Text('Salin tautan pembayaran'),
              ),
            ] else ...[
              Icon(
                isSuccess
                    ? Icons.verified_rounded
                    : Icons.hourglass_top_rounded,
                size: 54,
                color: color,
              ),
              const SizedBox(height: 10),
              Text(
                isSuccess
                    ? 'Duitku mengonfirmasi pembayaran.'
                    : pembayaran.kedaluwarsa
                    ? 'QR telah berakhir. Buat pembayaran QRIS baru untuk mencoba lagi.'
                    : pembayaran.gagal
                    ? 'Pembayaran belum berhasil. Anda dapat mencoba kembali.'
                    : 'QR pembayaran belum tersedia. Periksa status atau tutup dialog untuk mencoba lagi.',
                textAlign: TextAlign.center,
              ),
            ],
            if (isPending) ...[
              const SizedBox(height: 14),
              Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  const SizedBox(
                    width: 16,
                    height: 16,
                    child: CircularProgressIndicator(strokeWidth: 2),
                  ),
                  const SizedBox(width: 9),
                  Flexible(
                    child: Text(
                      _sisaWaktu == null
                          ? 'Menunggu konfirmasi pembayaran…'
                          : 'Menunggu pembayaran · $_sisaWaktu',
                      textAlign: TextAlign.center,
                      style: const TextStyle(fontWeight: FontWeight.w600),
                    ),
                  ),
                ],
              ),
              if (_galatPemeriksaan != null) ...[
                const SizedBox(height: 10),
                Text(
                  _galatPemeriksaan!,
                  textAlign: TextAlign.center,
                  style: TextStyle(color: Theme.of(context).colorScheme.error),
                ),
                TextButton(
                  onPressed: _sedangMemeriksa ? null : _periksa,
                  child: const Text('Periksa lagi'),
                ),
              ],
              const SizedBox(height: 10),
              const Text(
                'Menutup dialog tidak membatalkan pembayaran. QRIS tetap aktif sampai statusnya selesai atau kedaluwarsa.',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 12, color: Colors.black54),
              ),
            ],
          ],
        ),
      ),
      actions: [
        if (isPending)
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Tutup, pembayaran tetap aktif'),
          ),
        if (isSuccess)
          FilledButton(
            onPressed: pembayaran.transaksi == null
                ? (_sedangMemeriksa ? null : _periksa)
                : () => Navigator.pop(context, pembayaran),
            child: Text(
              pembayaran.transaksi == null
                  ? 'Memeriksa transaksi'
                  : 'Selesaikan pembayaran',
            ),
          ),
        if (!isPending && !isSuccess)
          FilledButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Tutup'),
          ),
      ],
    );
  }

  String? get _sisaWaktu {
    final expiresAt = pembayaran.expiresAt;
    if (expiresAt == null) return null;
    final remaining = expiresAt.difference(DateTime.now());
    if (remaining.isNegative) return 'memeriksa masa berlaku';
    final minutes = remaining.inMinutes.toString().padLeft(2, '0');
    final seconds = (remaining.inSeconds % 60).toString().padLeft(2, '0');
    return '$minutes:$seconds';
  }

  Future<void> _periksa() async {
    if (_sedangMemeriksa) return;
    setState(() {
      _sedangMemeriksa = true;
      _galatPemeriksaan = null;
    });
    try {
      final latest = await widget.periksaStatus(pembayaran);
      if (!mounted) return;
      setState(() {
        pembayaran = latest;
        _galatPemeriksaan = null;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _galatPemeriksaan = 'Status belum dapat diperiksa. Periksa kembali.';
      });
    } finally {
      if (mounted) setState(() => _sedangMemeriksa = false);
    }
  }
}

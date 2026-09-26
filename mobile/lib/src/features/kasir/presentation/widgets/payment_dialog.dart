import 'package:flutter/material.dart';

import '../../../../core/error/api_exception.dart';
import '../../../../core/utils/currency_input.dart';
import '../../../../core/widgets/field_uang.dart';
import '../../domain/entities/transaksi_kasir.dart';
import '../controllers/kasir_controller.dart';
import 'dialog_pembayaran_duitku.dart';

Future<TransaksiKasir?> showPaymentDialog(
  BuildContext context,
  KasirController controller,
) async {
  final width = MediaQuery.sizeOf(context).width;
  final compact = width < 340;
  final receivedMoney = TextEditingController(
    text: formatInputUang(
      controller.uangDiterimaTransaksiPosTertunda ?? controller.totalKeranjang,
    ),
  );
  TransaksiKasir? transaction;

  final success = await showDialog<bool>(
    context: context,
    builder: (context) => _PaymentDialogContent(
      controller: controller,
      receivedMoney: receivedMoney,
      compact: compact,
      onSaved: (value) => transaction = value,
    ),
  );

  receivedMoney.dispose();

  if (success == true) {
    return transaction;
  }

  return null;
}

class _PaymentDialogContent extends StatefulWidget {
  const _PaymentDialogContent({
    required this.controller,
    required this.receivedMoney,
    required this.compact,
    required this.onSaved,
  });

  final KasirController controller;
  final TextEditingController receivedMoney;
  final bool compact;
  final ValueChanged<TransaksiKasir> onSaved;

  @override
  State<_PaymentDialogContent> createState() => _PaymentDialogContentState();
}

class _PaymentDialogContentState extends State<_PaymentDialogContent> {
  late String paymentMethod;
  var isSaving = false;
  String? paymentMessage;

  @override
  void initState() {
    super.initState();
    paymentMethod = widget.controller.metodeTransaksiPosTertunda ?? 'tunai';
  }

  @override
  Widget build(BuildContext context) {
    final padding = widget.compact ? 16.0 : 20.0;
    final screenWidth = MediaQuery.sizeOf(context).width;
    final dialogInsets = widget.compact ? 24.0 : 40.0;
    final contentWidth = (screenWidth - dialogInsets - padding * 2).clamp(
      0.0,
      420.0,
    );
    final scaledText = MediaQuery.textScalerOf(context).scale(16);
    final attemptPending = widget.controller.transaksiPosMenungguRekonsiliasi;

    return AlertDialog(
      constraints: const BoxConstraints(maxWidth: 460),
      insetPadding: EdgeInsets.symmetric(
        horizontal: widget.compact ? 12 : 20,
        vertical: 12,
      ),
      titlePadding: EdgeInsets.fromLTRB(padding, padding, padding, 0),
      contentPadding: EdgeInsets.fromLTRB(padding, 12, padding, 0),
      actionsPadding: EdgeInsets.fromLTRB(padding, 12, padding, padding),
      title: Row(
        children: [
          Container(
            width: 36,
            height: 36,
            decoration: BoxDecoration(
              color: const Color(0xFFEFF6F1),
              borderRadius: BorderRadius.circular(10),
            ),
            child: const Icon(Icons.payments_outlined, size: 20),
          ),
          const SizedBox(width: 10),
          const Expanded(child: Text('Pembayaran')),
        ],
      ),
      content: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            _PaymentSummary(controller: widget.controller),
            if (attemptPending) ...[
              const SizedBox(height: 12),
              const _PaymentError(
                message:
                    'Hasil pembayaran sebelumnya belum dapat dipastikan. Ulangi dengan metode dan nominal yang sama untuk memeriksa transaksi.',
              ),
            ],
            if (paymentMessage != null) ...[
              const SizedBox(height: 12),
              _PaymentError(message: paymentMessage!),
            ],
            const SizedBox(height: 14),
            if (paymentMethod != 'duitku')
              FieldUang(
                controller: widget.receivedMoney,
                labelText: 'Uang Diterima',
                enabled: !isSaving && !attemptPending,
              ),
            const SizedBox(height: 12),
            Text(
              'Metode Pembayaran',
              style: Theme.of(
                context,
              ).textTheme.labelLarge?.copyWith(color: const Color(0xFF52525B)),
            ),
            const SizedBox(height: 8),
            if (contentWidth < 340 || scaledText > 20)
              DropdownButtonFormField<String>(
                initialValue: paymentMethod,
                decoration: const InputDecoration(
                  labelText: 'Pilih metode pembayaran',
                ),
                items: const [
                  DropdownMenuItem(value: 'tunai', child: Text('Tunai')),
                  DropdownMenuItem(
                    value: 'duitku',
                    child: Text('Pembayaran Digital'),
                  ),
                ],
                onChanged: isSaving || attemptPending
                    ? null
                    : (value) {
                        if (value != null) {
                          setState(() => paymentMethod = value);
                        }
                      },
              )
            else
              SegmentedButton<String>(
                segments: const [
                  ButtonSegment(
                    value: 'tunai',
                    label: Text('Tunai'),
                    icon: Icon(Icons.payments_outlined),
                  ),
                  ButtonSegment(
                    value: 'duitku',
                    label: Text('Digital'),
                    icon: Icon(Icons.open_in_browser),
                  ),
                ],
                selected: {paymentMethod},
                showSelectedIcon: false,
                onSelectionChanged: isSaving || attemptPending
                    ? null
                    : (value) => setState(() => paymentMethod = value.first),
              ),
          ],
        ),
      ),
      actions: [
        Wrap(
          alignment: WrapAlignment.end,
          spacing: 10,
          runSpacing: 8,
          children: [
            OutlinedButton(
              onPressed: isSaving ? null : () => Navigator.pop(context, false),
              child: const Text('Batal'),
            ),
            FilledButton(
              onPressed: isSaving ? null : _save,
              child: isSaving
                  ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : Text(
                      attemptPending
                          ? 'Coba lagi dengan metode ini'
                          : paymentMethod == 'duitku'
                          ? 'Lanjut ke Duitku'
                          : 'Simpan',
                    ),
            ),
          ],
        ),
      ],
    );
  }

  Future<void> _save() async {
    if (widget.controller.keranjang.isEmpty &&
        !(paymentMethod == 'duitku' &&
            widget.controller.pembayaranDigitalKasirDapatDilanjutkan)) {
      setState(() {
        paymentMessage = 'Keranjang kosong. Tambahkan menu sebelum membayar.';
      });
      return;
    }
    final received = nilaiInputUang(widget.receivedMoney.text);
    if (paymentMethod != 'duitku' &&
        received < widget.controller.totalKeranjang) {
      setState(() {
        paymentMessage = 'Uang diterima kurang dari total bayar.';
      });
      return;
    }

    setState(() {
      isSaving = true;
      paymentMessage = null;
    });

    try {
      if (paymentMethod == 'duitku' &&
          widget.controller.pembayaranDigitalKonflikTunaiDapatDilanjutkan) {
        final payment = await widget.controller
            .ambilPembayaranDigitalKonflikTunai();
        if (!mounted) return;
        if (payment.kedaluwarsa || payment.gagal) {
          setState(() {
            paymentMethod =
                widget.controller.metodeTransaksiPosTertunda ?? 'tunai';
            paymentMessage =
                'Pembayaran sebelumnya sudah tidak aktif. Periksa transaksi kasir sebelum mencoba kembali.';
            isSaving = false;
          });
          return;
        }
        final completed = await tampilkanDialogPembayaranDuitku(
          context,
          pembayaran: payment,
          periksaStatus: widget.controller.periksaPembayaranDuitku,
        );
        if (!mounted) return;
        if (completed == null) {
          final conflictStillActive =
              widget.controller.pembayaranDigitalKonflikTunaiDapatDilanjutkan;
          setState(() {
            if (!conflictStillActive) {
              paymentMethod =
                  widget.controller.metodeTransaksiPosTertunda ?? 'tunai';
            }
            paymentMessage = conflictStillActive
                ? 'Checkout Duitku tetap aktif. Keranjang dan pembayaran kasir tersimpan; buka kembali untuk melanjutkan pembayaran.'
                : 'Pembayaran Duitku sudah tidak aktif. Keranjang dan percobaan kasir tetap tersimpan.';
            isSaving = false;
          });
          return;
        }
        await widget.controller.tandaiPembayaranDigitalKonflikTunaiSelesai(
          completed,
        );
        setState(() {
          paymentMethod =
              widget.controller.metodeTransaksiPosTertunda ?? 'tunai';
          paymentMessage =
              'Status Duitku telah diverifikasi. Keranjang dan pembayaran kasir tetap tersimpan; periksa transaksi sebelum melanjutkan.';
          isSaving = false;
        });
        return;
      }

      if (paymentMethod == 'duitku') {
        final payment = await widget.controller.mulaiPembayaranDigital();
        if (!mounted) return;
        final completed = await tampilkanDialogPembayaranDuitku(
          context,
          pembayaran: payment,
          periksaStatus: widget.controller.periksaPembayaranDuitku,
        );
        if (!mounted) return;
        if (completed == null) {
          setState(() {
            paymentMessage =
                'Checkout ditutup. Jika pembayaran masih menunggu, keranjang tetap terkunci sampai statusnya terkonfirmasi atau kedaluwarsa.';
            isSaving = false;
          });
          return;
        }
        final transaction = await widget.controller.selesaikanPembayaranDuitku(
          completed,
        );
        widget.onSaved(transaction);
        if (mounted) Navigator.pop(context, true);
        return;
      }

      final transaction = await widget.controller.simpanTransaksi(
        uangDiterima: received,
        metodePembayaran: paymentMethod,
      );
      widget.onSaved(transaction);
      if (mounted) {
        Navigator.pop(context, true);
      }
    } catch (error) {
      if (!mounted) return;
      setState(() {
        if (error is ApiException &&
            (error.code == 'pending_digital_payment' ||
                error.code == 'pending_qris_payment') &&
            error.paymentId != null) {
          paymentMethod = 'duitku';
        }
        paymentMessage =
            error is ApiException &&
                (error.code == 'pending_digital_payment' ||
                    error.code == 'pending_qris_payment')
            ? 'Ada checkout Duitku yang masih aktif di sesi kasir ini. Buka pembayaran digital untuk memeriksa atau melanjutkannya; keranjang tetap tersimpan.'
            : pesanError(error);
        isSaving = false;
      });
    }
  }
}

class _PaymentSummary extends StatelessWidget {
  const _PaymentSummary({required this.controller});

  final KasirController controller;

  @override
  Widget build(BuildContext context) {
    return DecoratedBox(
      decoration: BoxDecoration(
        color: const Color(0xFFF4FBF7),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFD8EBDD)),
      ),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const Text(
              'Total Bayar',
              style: TextStyle(
                color: Colors.black54,
                fontSize: 12,
                fontWeight: FontWeight.w600,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              formatRupiah.format(controller.totalKeranjang),
              style: Theme.of(context).textTheme.headlineMedium?.copyWith(
                color: const Color(0xFF047857),
                fontWeight: FontWeight.w900,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              '${controller.jumlahItem} item dipilih',
              style: const TextStyle(
                color: Colors.black54,
                fontSize: 12,
                fontWeight: FontWeight.w600,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _PaymentError extends StatelessWidget {
  const _PaymentError({required this.message});

  final String message;

  @override
  Widget build(BuildContext context) {
    return DecoratedBox(
      decoration: BoxDecoration(
        color: const Color(0xFFFEF2F2),
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: const Color(0xFFFECACA)),
      ),
      child: Padding(
        padding: const EdgeInsets.all(10),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Icon(
              Icons.error_outline,
              size: 18,
              color: Theme.of(context).colorScheme.error,
            ),
            const SizedBox(width: 8),
            Expanded(
              child: Text(
                message,
                style: TextStyle(
                  color: Theme.of(context).colorScheme.error,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

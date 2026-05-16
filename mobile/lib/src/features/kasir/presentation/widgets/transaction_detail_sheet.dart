import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../../../core/error/api_exception.dart';
import '../../../../core/utils/currency_input.dart';
import '../../domain/entities/transaksi_kasir.dart';
import '../controllers/kasir_controller.dart';
import 'status_message.dart';

Future<void> showTransactionDetailSheet(
  BuildContext context,
  KasirController controller,
  TransaksiKasir transaction,
) {
  return showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    builder: (context) => _TransactionDetailContent(
      controller: controller,
      transaction: transaction,
    ),
  );
}

class _TransactionDetailContent extends StatelessWidget {
  const _TransactionDetailContent({
    required this.controller,
    required this.transaction,
  });

  final KasirController controller;
  final TransaksiKasir transaction;

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      child: Padding(
        padding: EdgeInsets.fromLTRB(
          16,
          14,
          16,
          MediaQuery.viewInsetsOf(context).bottom + 16,
        ),
        child: FutureBuilder<TransaksiKasir>(
          future: controller.ambilDetailTransaksi(transaction.id),
          builder: (context, snapshot) {
            if (snapshot.connectionState != ConnectionState.done) {
              return const SizedBox(
                height: 220,
                child: Center(child: CircularProgressIndicator()),
              );
            }

            if (snapshot.hasError || !snapshot.hasData) {
              return SizedBox(
                height: 220,
                child: StatusMessage(
                  title: 'Detail gagal dimuat.',
                  detail: pesanError(snapshot.error ?? 'Gagal memuat detail.'),
                ),
              );
            }

            return _TransactionDetailBody(detail: snapshot.data!);
          },
        ),
      ),
    );
  }
}

class _TransactionDetailBody extends StatelessWidget {
  const _TransactionDetailBody({required this.detail});

  final TransaksiKasir detail;

  @override
  Widget build(BuildContext context) {
    return ConstrainedBox(
      constraints: BoxConstraints(
        maxHeight: MediaQuery.sizeOf(context).height * 0.86,
      ),
      child: ListView(
        shrinkWrap: true,
        children: [
          Text(
            detail.kodeTransaksi,
            style: Theme.of(
              context,
            ).textTheme.titleLarge?.copyWith(fontWeight: FontWeight.w900),
          ),
          const SizedBox(height: 4),
          Text(
            DateFormat(
              'dd MMM yyyy HH:mm',
              'id_ID',
            ).format(detail.tanggalTransaksi),
            style: const TextStyle(color: Colors.black54),
          ),
          const SizedBox(height: 14),
          _DetailRow(label: 'Status', value: detail.status),
          _DetailRow(
            label: 'Metode',
            value: detail.metodePembayaran.toUpperCase(),
          ),
          if (detail.catatan?.trim().isNotEmpty == true)
            _DetailRow(label: 'Catatan', value: detail.catatan!),
          if (detail.alasanPembatalan?.trim().isNotEmpty == true)
            _DetailRow(label: 'Alasan batal', value: detail.alasanPembatalan!),
          const Divider(height: 24),
          for (final item in detail.rincian) _TransactionItem(item: item),
          const Divider(height: 24),
          _MoneyRow(label: 'Subtotal', value: detail.subtotal),
          _MoneyRow(label: 'Diskon', value: detail.diskon),
          _MoneyRow(label: 'Total', value: detail.totalBayar, bold: true),
          _MoneyRow(label: 'Uang diterima', value: detail.uangDiterima),
          _MoneyRow(label: 'Kembali', value: detail.uangKembali),
        ],
      ),
    );
  }
}

class _TransactionItem extends StatelessWidget {
  const _TransactionItem({required this.item});

  final RincianTransaksiKasir item;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  item.namaMenu,
                  style: const TextStyle(fontWeight: FontWeight.w800),
                ),
                Text(
                  '${formatRupiah.format(item.hargaJual)} x ${item.jumlah}',
                  style: const TextStyle(color: Colors.black54, fontSize: 12),
                ),
              ],
            ),
          ),
          Text(
            formatRupiah.format(item.subtotal),
            style: const TextStyle(fontWeight: FontWeight.w800),
          ),
        ],
      ),
    );
  }
}

class _DetailRow extends StatelessWidget {
  const _DetailRow({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 110,
            child: Text(label, style: const TextStyle(color: Colors.black54)),
          ),
          Expanded(
            child: Text(
              value,
              textAlign: TextAlign.right,
              style: const TextStyle(fontWeight: FontWeight.w700),
            ),
          ),
        ],
      ),
    );
  }
}

class _MoneyRow extends StatelessWidget {
  const _MoneyRow({
    required this.label,
    required this.value,
    this.bold = false,
  });

  final String label;
  final int value;
  final bool bold;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        children: [
          Expanded(
            child: Text(
              label,
              style: TextStyle(fontWeight: bold ? FontWeight.w800 : null),
            ),
          ),
          Text(
            formatRupiah.format(value),
            style: TextStyle(
              fontWeight: bold ? FontWeight.w900 : FontWeight.w600,
            ),
          ),
        ],
      ),
    );
  }
}

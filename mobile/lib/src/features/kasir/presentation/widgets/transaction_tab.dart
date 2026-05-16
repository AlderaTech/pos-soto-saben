import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../../../core/utils/currency_input.dart';
import '../../domain/entities/transaksi_kasir.dart';
import '../controllers/kasir_controller.dart';
import 'status_message.dart';
import 'transaction_detail_sheet.dart';

class TransactionTab extends StatefulWidget {
  const TransactionTab({required this.controller, super.key});

  final KasirController controller;

  @override
  State<TransactionTab> createState() => _TransactionTabState();
}

class _TransactionTabState extends State<TransactionTab> {
  final searchController = TextEditingController();
  String status = 'semua';

  @override
  void dispose() {
    searchController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final controller = widget.controller;

    if (controller.galatTransaksi != null &&
        controller.daftarTransaksi.isEmpty) {
      return StatusMessage(
        title: 'Transaksi gagal dimuat.',
        detail: controller.galatTransaksi!,
        onRetry: controller.muatData,
      );
    }

    if (controller.daftarTransaksi.isEmpty) {
      return const Center(child: Text('Belum ada transaksi.'));
    }

    final width = MediaQuery.sizeOf(context).width;
    final compact = width < 340;
    final keyword = searchController.text.trim().toLowerCase();
    final filtered = controller.daftarTransaksi.where((transaction) {
      final matchStatus = status == 'semua' || transaction.status == status;
      final matchKeyword =
          keyword.isEmpty ||
          transaction.kodeTransaksi.toLowerCase().contains(keyword) ||
          transaction.status.toLowerCase().contains(keyword);

      return matchStatus && matchKeyword;
    }).toList();

    return ListView(
      padding: EdgeInsets.all(compact ? 10 : 16),
      children: [
        _TransactionFilter(
          controller: searchController,
          status: status,
          filteredCount: filtered.length,
          totalCount: controller.daftarTransaksi.length,
          onChanged: () => setState(() {}),
          onStatusChanged: (value) => setState(() => status = value),
        ),
        SizedBox(height: compact ? 10 : 12),
        if (filtered.isEmpty)
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 80),
            child: Center(child: Text('Tidak ada transaksi yang cocok.')),
          )
        else
          for (final transaction in filtered) ...[
            _TransactionCard(
              controller: controller,
              transaction: transaction,
              compact: compact,
            ),
            SizedBox(height: compact ? 8 : 12),
          ],
      ],
    );
  }
}

class _TransactionFilter extends StatelessWidget {
  const _TransactionFilter({
    required this.controller,
    required this.status,
    required this.filteredCount,
    required this.totalCount,
    required this.onChanged,
    required this.onStatusChanged,
  });

  final TextEditingController controller;
  final String status;
  final int filteredCount;
  final int totalCount;
  final VoidCallback onChanged;
  final ValueChanged<String> onStatusChanged;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            TextField(
              controller: controller,
              textInputAction: TextInputAction.search,
              onChanged: (_) => onChanged(),
              decoration: InputDecoration(
                labelText: 'Cari transaksi',
                hintText: 'Kode atau status transaksi',
                prefixIcon: const Icon(Icons.search),
                suffixIcon: controller.text.isEmpty
                    ? null
                    : IconButton(
                        onPressed: () {
                          controller.clear();
                          onChanged();
                        },
                        icon: const Icon(Icons.close),
                        tooltip: 'Bersihkan pencarian',
                      ),
              ),
            ),
            const SizedBox(height: 12),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                _StatusChip(
                  label: 'Semua',
                  value: 'semua',
                  selected: status,
                  onSelected: onStatusChanged,
                ),
                _StatusChip(
                  label: 'Selesai',
                  value: 'selesai',
                  selected: status,
                  onSelected: onStatusChanged,
                ),
                _StatusChip(
                  label: 'Dibatalkan',
                  value: 'dibatalkan',
                  selected: status,
                  onSelected: onStatusChanged,
                ),
              ],
            ),
            const SizedBox(height: 10),
            Text(
              '$filteredCount dari $totalCount transaksi',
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

class _StatusChip extends StatelessWidget {
  const _StatusChip({
    required this.label,
    required this.value,
    required this.selected,
    required this.onSelected,
  });

  final String label;
  final String value;
  final String selected;
  final ValueChanged<String> onSelected;

  @override
  Widget build(BuildContext context) {
    return ChoiceChip(
      label: Text(label),
      selected: selected == value,
      onSelected: (_) => onSelected(value),
    );
  }
}

class _TransactionCard extends StatelessWidget {
  const _TransactionCard({
    required this.controller,
    required this.transaction,
    required this.compact,
  });

  final KasirController controller;
  final TransaksiKasir transaction;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: () =>
            showTransactionDetailSheet(context, controller, transaction),
        child: Padding(
          padding: EdgeInsets.all(compact ? 12 : 16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(
                transaction.kodeTransaksi,
                style: Theme.of(context).textTheme.titleMedium,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
              const SizedBox(height: 4),
              Text(
                DateFormat(
                  'dd MMM yyyy HH:mm',
                  'id_ID',
                ).format(transaction.tanggalTransaksi),
                style: const TextStyle(
                  color: Colors.black54,
                  fontWeight: FontWeight.w600,
                ),
              ),
              const SizedBox(height: 10),
              Wrap(
                alignment: WrapAlignment.spaceBetween,
                crossAxisAlignment: WrapCrossAlignment.center,
                spacing: 8,
                runSpacing: 6,
                children: [
                  Text(
                    formatRupiah.format(transaction.totalBayar),
                    style: const TextStyle(fontWeight: FontWeight.w800),
                  ),
                  _TransactionStatusBadge(status: transaction.status),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _TransactionStatusBadge extends StatelessWidget {
  const _TransactionStatusBadge({required this.status});

  final String status;

  @override
  Widget build(BuildContext context) {
    return DecoratedBox(
      decoration: BoxDecoration(
        color: const Color(0xFFEFF6F1),
        borderRadius: BorderRadius.circular(6),
        border: Border.all(color: const Color(0xFFD8EBDD)),
      ),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
        child: Text(
          status,
          style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700),
        ),
      ),
    );
  }
}

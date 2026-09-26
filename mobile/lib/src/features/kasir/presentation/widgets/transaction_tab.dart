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
  void initState() {
    super.initState();
    searchController.text = widget.controller.draftPencarianTransaksi;
    status = widget.controller.draftStatusTransaksi;
  }

  @override
  void dispose() {
    searchController.dispose();
    super.dispose();
  }

  void _scheduleSearch() {
    widget.controller.catatDraftFilterTransaksi(
      search: searchController.text,
      status: status,
    );
    setState(() {});
  }

  void _chooseStatus(String value) {
    setState(() => status = value);
    widget.controller.catatDraftFilterTransaksi(
      search: searchController.text,
      status: value,
    );
  }

  @override
  Widget build(BuildContext context) {
    final controller = widget.controller;
    final compact = MediaQuery.sizeOf(context).width < 340;

    if (controller.galatTransaksi != null &&
        controller.daftarTransaksi.isEmpty &&
        !controller.sedangMemuatTransaksi) {
      return StatusMessage(
        title: 'Transaksi gagal dimuat.',
        detail: controller.galatTransaksi!,
        onRetry: controller.muatData,
      );
    }

    if (controller.daftarTransaksi.isEmpty &&
        controller.sedangMemuatTransaksi) {
      return const Center(child: CircularProgressIndicator());
    }

    if (controller.daftarTransaksi.isEmpty &&
        controller.galatTransaksi == null) {
      final isFiltered =
          searchController.text.trim().isNotEmpty || status != 'semua';
      return ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        children: [
          _TransactionFilter(
            controller: searchController,
            status: status,
            onSearchChanged: _scheduleSearch,
            onStatusChanged: _chooseStatus,
          ),
          EmptyStateMessage(
            icon: isFiltered ? Icons.search_off_outlined : Icons.receipt_long,
            title: isFiltered
                ? 'Transaksi tidak ditemukan'
                : 'Belum ada transaksi',
            detail: isFiltered
                ? 'Coba kata pencarian atau status lain.'
                : 'Transaksi yang berhasil disimpan akan muncul di sini.',
            actionLabel: isFiltered ? 'Hapus filter' : null,
            onAction: isFiltered
                ? () {
                    searchController.clear();
                    _chooseStatus('semua');
                    _scheduleSearch();
                  }
                : null,
          ),
        ],
      );
    }

    return ListView.builder(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: EdgeInsets.all(compact ? 10 : 16),
      itemCount: controller.daftarTransaksi.length + 2,
      itemBuilder: (context, index) {
        if (index == 0) {
          return Column(
            children: [
              _TransactionFilter(
                controller: searchController,
                status: status,
                onSearchChanged: _scheduleSearch,
                onStatusChanged: _chooseStatus,
              ),
              if (controller.galatTransaksi != null) ...[
                const SizedBox(height: 10),
                _RefreshError(
                  message: controller.galatTransaksi!,
                  onRetry: controller.muatData,
                ),
              ],
              if (controller.sedangMemuatTransaksi &&
                  !controller.sedangMemuat) ...[
                const SizedBox(height: 10),
                const LinearProgressIndicator(minHeight: 2),
              ],
              SizedBox(height: compact ? 10 : 12),
            ],
          );
        }

        final transactionIndex = index - 1;
        if (transactionIndex < controller.daftarTransaksi.length) {
          return Padding(
            padding: EdgeInsets.only(bottom: compact ? 8 : 12),
            child: _TransactionCard(
              controller: controller,
              transaction: controller.daftarTransaksi[transactionIndex],
              compact: compact,
            ),
          );
        }

        return _TransactionPagination(controller: controller);
      },
    );
  }
}

class _TransactionFilter extends StatelessWidget {
  const _TransactionFilter({
    required this.controller,
    required this.status,
    required this.onSearchChanged,
    required this.onStatusChanged,
  });

  final TextEditingController controller;
  final String status;
  final VoidCallback onSearchChanged;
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
              onChanged: (_) => onSearchChanged(),
              decoration: InputDecoration(
                labelText: 'Cari transaksi',
                hintText: 'Kode transaksi atau catatan',
                prefixIcon: const Icon(Icons.search),
                suffixIcon: controller.text.isEmpty
                    ? null
                    : IconButton(
                        onPressed: () {
                          controller.clear();
                          onSearchChanged();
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
              'Menampilkan transaksi terbaru sesuai filter',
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

class _TransactionPagination extends StatelessWidget {
  const _TransactionPagination({required this.controller});

  final KasirController controller;

  @override
  Widget build(BuildContext context) {
    if (controller.galatTransaksi != null) {
      return _RefreshError(
        message: controller.galatTransaksi!,
        onRetry: controller.muatData,
      );
    }
    if (!controller.transaksiMemilikiLanjutan) {
      return const Padding(
        padding: EdgeInsets.symmetric(vertical: 16),
        child: Center(
          child: Text('Semua transaksi untuk filter ini sudah ditampilkan.'),
        ),
      );
    }
    return Center(
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 12),
        child: OutlinedButton.icon(
          onPressed: controller.memuatTransaksiLanjutan
              ? null
              : controller.muatTransaksiLanjutan,
          icon: controller.memuatTransaksiLanjutan
              ? const SizedBox(
                  width: 16,
                  height: 16,
                  child: CircularProgressIndicator(strokeWidth: 2),
                )
              : const Icon(Icons.expand_more),
          label: Text(
            controller.memuatTransaksiLanjutan
                ? 'Memuat transaksi...'
                : 'Muat transaksi sebelumnya',
          ),
        ),
      ),
    );
  }
}

class _RefreshError extends StatelessWidget {
  const _RefreshError({required this.message, required this.onRetry});

  final String message;
  final Future<void> Function() onRetry;

  @override
  Widget build(BuildContext context) {
    return Card(
      color: const Color(0xFFFFF7ED),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
        child: Row(
          children: [
            const Icon(Icons.cloud_off_outlined, color: Color(0xFFB45309)),
            const SizedBox(width: 10),
            Expanded(
              child: Text(
                'Pembaruan gagal: $message',
                style: const TextStyle(fontSize: 12),
              ),
            ),
            TextButton(onPressed: onRetry, child: const Text('Coba lagi')),
          ],
        ),
      ),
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
    final isDone = status == 'selesai';
    final color = isDone ? const Color(0xFF047857) : const Color(0xFFB91C1C);
    return DecoratedBox(
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(999),
      ),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 5),
        child: Text(
          isDone ? 'Selesai' : 'Dibatalkan',
          style: TextStyle(color: color, fontWeight: FontWeight.w800),
        ),
      ),
    );
  }
}

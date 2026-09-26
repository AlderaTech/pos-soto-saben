import 'dart:async';

import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../../../core/error/api_exception.dart';
import '../../../../core/utils/currency_input.dart';
import '../../../../core/widgets/field_uang.dart';
import '../../../../core/widgets/responsive_alert_dialog.dart';
import '../../domain/entities/pesanan_online.dart';
import '../../domain/entities/transaksi_kasir.dart';
import '../controllers/pesanan_online_controller.dart';
import '../widgets/dialog_pembayaran_duitku.dart';
import '../widgets/status_message.dart';

class PesananOnlinePage extends StatefulWidget {
  const PesananOnlinePage({
    required this.controller,
    this.onTransaksiDibayar,
    super.key,
  });

  final PesananOnlineController controller;
  final FutureOr<void> Function(TransaksiKasir transaksi)? onTransaksiDibayar;

  @override
  State<PesananOnlinePage> createState() => _PesananOnlinePageState();
}

class _PesananOnlinePageState extends State<PesananOnlinePage> {
  static const _intervalRefresh = Duration(seconds: 30);

  var status = StatusPesananOnline.menungguVerifikasi;
  Timer? _timerRefresh;

  @override
  void initState() {
    super.initState();
    widget.controller.addListener(_onChanged);
    _muatAwalSetelahBuild(widget.controller);
    _mulaiTimerRefresh();
  }

  @override
  void didUpdateWidget(covariant PesananOnlinePage oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.controller != widget.controller) {
      oldWidget.controller.removeListener(_onChanged);
      widget.controller.addListener(_onChanged);
      _muatAwalSetelahBuild(widget.controller);
      _mulaiTimerRefresh();
    }
  }

  void _muatAwalSetelahBuild(PesananOnlineController controller) {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted || widget.controller != controller) return;
      unawaited(controller.muatAwal());
    });
  }

  @override
  void dispose() {
    _timerRefresh?.cancel();
    widget.controller.removeListener(_onChanged);
    super.dispose();
  }

  void _mulaiTimerRefresh() {
    _timerRefresh?.cancel();
    _timerRefresh = Timer.periodic(_intervalRefresh, (_) {
      if (!mounted || _sedangMemuat) return;
      unawaited(widget.controller.muatSemua());
    });
  }

  bool get _sedangMemuat => StatusPesananOnline.values.any((status) {
    return widget.controller.sedangMemuat(status) ||
        widget.controller.sedangMemuatUlang(status) ||
        widget.controller.sedangMemuatLanjutan(status);
  });

  void _onChanged() {
    if (mounted) setState(() {});
  }

  @override
  Widget build(BuildContext context) {
    final controller = widget.controller;
    final orders = controller.pesanan(status);
    final compact = MediaQuery.sizeOf(context).width < 370;

    return Column(
      children: [
        Padding(
          padding: EdgeInsets.fromLTRB(
            compact ? 12 : 16,
            12,
            compact ? 12 : 16,
            8,
          ),
          child: _StatusPicker(
            selected: status,
            onSelected: (value) => setState(() => status = value),
          ),
        ),
        Expanded(
          child: RefreshIndicator(
            onRefresh: controller.muatSemua,
            child: ListView(
              key: PageStorageKey(status),
              physics: const AlwaysScrollableScrollPhysics(),
              padding: EdgeInsets.fromLTRB(
                compact ? 12 : 16,
                4,
                compact ? 12 : 16,
                24,
              ),
              children: [
                if (controller.sedangMemuat(status) && orders.isEmpty)
                  const Padding(
                    padding: EdgeInsets.only(top: 100),
                    child: Center(child: CircularProgressIndicator()),
                  )
                else if (controller.error(status) != null && orders.isEmpty)
                  _OrderError(
                    message: controller.error(status)!,
                    onRetry: () => controller.muat(status),
                  )
                else if (orders.isEmpty)
                  EmptyStateMessage(
                    icon: status == StatusPesananOnline.menungguVerifikasi
                        ? Icons.mark_email_read_outlined
                        : Icons.shopping_bag_outlined,
                    title: status == StatusPesananOnline.menungguVerifikasi
                        ? 'Belum ada pesanan baru'
                        : 'Belum ada pesanan diterima',
                    detail: status == StatusPesananOnline.menungguVerifikasi
                        ? 'Pesanan customer dari website akan tampil di sini.'
                        : 'Pesanan yang sudah diverifikasi dan menunggu pembayaran akan tampil di sini.',
                  )
                else ...[
                  if (controller.error(status) != null) ...[
                    _RefreshError(
                      message: controller.error(status)!,
                      onRetry: () => controller.muat(status),
                    ),
                    const SizedBox(height: 10),
                  ],
                  if (controller.sedangMemuatUlang(status)) ...[
                    const LinearProgressIndicator(minHeight: 2),
                    const SizedBox(height: 10),
                  ],
                  ...orders.map(
                    (order) => Padding(
                      padding: const EdgeInsets.only(bottom: 10),
                      child: _PesananCard(
                        order: order,
                        status: status,
                        controller: controller,
                        onAccept: () => _terima(order),
                        onReject: () => _tolak(order),
                        onCancel: () => _batalkan(order),
                        onPay: () => _bayar(order),
                      ),
                    ),
                  ),
                  if (controller.memilikiLanjutan(status))
                    Padding(
                      padding: const EdgeInsets.only(top: 4),
                      child: OutlinedButton.icon(
                        onPressed: controller.sedangMemuatLanjutan(status)
                            ? null
                            : () => controller.muatLanjutan(status),
                        icon: controller.sedangMemuatLanjutan(status)
                            ? const SizedBox.square(
                                dimension: 16,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                ),
                              )
                            : const Icon(Icons.expand_more),
                        label: Text(
                          controller.sedangMemuatLanjutan(status)
                              ? 'Memuat pesanan…'
                              : 'Muat pesanan berikutnya',
                        ),
                      ),
                    ),
                ],
              ],
            ),
          ),
        ),
      ],
    );
  }

  Future<void> _terima(PesananOnline order) async {
    final verified = await showDialog<bool>(
      context: context,
      builder: (context) => const _VerificationDialog(),
    );
    if (verified != true || !mounted) return;
    try {
      await widget.controller.terima(
        order,
        kontakTerverifikasi: verified == true,
      );
      if (mounted) _showMessage('Pesanan ${order.kode} diterima.');
    } catch (error) {
      if (mounted) _showMessage(pesanError(error));
    }
  }

  Future<void> _tolak(PesananOnline order) async {
    final result = await _askReason(
      title: 'Tolak pesanan?',
      description: 'Pesanan ${order.kode} akan ditolak.',
      confirmLabel: 'Tolak pesanan',
    );
    if (result == null || !mounted) return;
    try {
      await widget.controller.tolak(order, alasan: result);
      if (mounted) _showMessage('Pesanan ${order.kode} ditolak.');
    } catch (error) {
      if (mounted) _showMessage(pesanError(error));
    }
  }

  Future<void> _batalkan(PesananOnline order) async {
    final result = await _askReason(
      title: 'Batalkan pesanan?',
      description:
          'Stok yang sudah dialokasikan untuk ${order.kode} akan dilepas kembali.',
      confirmLabel: 'Batalkan pesanan',
    );
    if (result == null || !mounted) return;
    try {
      await widget.controller.batalkan(order, alasan: result);
      if (mounted) _showMessage('Pesanan ${order.kode} dibatalkan.');
    } catch (error) {
      if (mounted) _showMessage(pesanError(error));
    }
  }

  Future<void> _bayar(PesananOnline order) async {
    final activePayment = order.pembayaranAktif;
    if (activePayment?.pending == true) {
      await _bayarDenganDuitku(order);
      return;
    }

    final input = await showDialog<_DataPembayaran>(
      context: context,
      builder: (context) => _PembayaranPesananDialog(order: order),
    );
    if (input == null || !mounted) return;
    try {
      TransaksiKasir? transaction;
      if (input.metode == 'duitku') {
        await _bayarDenganDuitku(order);
        return;
      } else {
        transaction = await widget.controller.bayar(
          order: order,
          metodePembayaran: input.metode,
          uangDiterima: input.uangDiterima,
        );
      }
      if (transaction == null || !mounted) return;
      await widget.onTransaksiDibayar?.call(transaction);
      if (mounted) {
        _showMessage('Pembayaran ${order.kode} selesai.');
      }
    } catch (error) {
      if (mounted) _showMessage(pesanError(error));
    }
  }

  Future<void> _bayarDenganDuitku(PesananOnline order) async {
    try {
      final payment = await widget.controller.mulaiPembayaranDigital(order);
      if (!mounted) return;
      final completed = await tampilkanDialogPembayaranDuitku(
        context,
        pembayaran: payment,
        periksaStatus: (payment) =>
            widget.controller.periksaPembayaranDuitku(order.id, payment),
      );
      if (completed == null) {
        if (mounted) {
          _showMessage(
            'Checkout Duitku ${order.kode} tetap aktif sampai pembayaran terkonfirmasi atau kedaluwarsa. Reservasi stok tetap ditahan.',
          );
        }
        return;
      }
      final transaction = await widget.controller.selesaikanPembayaranDuitku(
        order.id,
        completed,
      );
      if (!mounted) return;
      await widget.onTransaksiDibayar?.call(transaction);
      if (mounted) _showMessage('Pembayaran ${order.kode} selesai.');
    } catch (error) {
      if (mounted) _showMessage(pesanError(error));
    }
  }

  Future<String?> _askReason({
    required String title,
    required String description,
    required String confirmLabel,
  }) async {
    final reasonController = TextEditingController();
    final result = await showDialog<_KeputusanPesanan>(
      context: context,
      builder: (context) => ResponsiveAlertDialog(
        title: Text(title),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(description),
              const SizedBox(height: 14),
              TextField(
                controller: reasonController,
                minLines: 2,
                maxLines: 4,
                maxLength: 250,
                decoration: const InputDecoration(
                  labelText: 'Alasan (opsional)',
                  alignLabelWithHint: true,
                  border: OutlineInputBorder(),
                ),
              ),
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Kembali'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(
              context,
              _KeputusanPesanan(reasonController.text.trim()),
            ),
            child: Text(confirmLabel),
          ),
        ],
      ),
    );
    reasonController.dispose();
    return result?.alasan;
  }

  void _showMessage(String message) {
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(SnackBar(content: Text(message)));
  }
}

class _StatusPicker extends StatelessWidget {
  const _StatusPicker({required this.selected, required this.onSelected});

  final StatusPesananOnline selected;
  final ValueChanged<StatusPesananOnline> onSelected;

  @override
  Widget build(BuildContext context) {
    return Wrap(
      spacing: 8,
      runSpacing: 8,
      children: StatusPesananOnline.values
          .map((status) {
            return ChoiceChip(
              label: Text(status.label),
              selected: selected == status,
              onSelected: (_) => onSelected(status),
            );
          })
          .toList(growable: false),
    );
  }
}

class _PesananCard extends StatelessWidget {
  const _PesananCard({
    required this.order,
    required this.status,
    required this.controller,
    required this.onAccept,
    required this.onReject,
    required this.onCancel,
    required this.onPay,
  });

  final PesananOnline order;
  final StatusPesananOnline status;
  final PesananOnlineController controller;
  final VoidCallback onAccept;
  final VoidCallback onReject;
  final VoidCallback onCancel;
  final VoidCallback onPay;

  @override
  Widget build(BuildContext context) {
    final isBusy = controller.sedangMemproses(order.id);
    final colorScheme = Theme.of(context).colorScheme;
    final activePayment = order.pembayaranAktif;
    final hasPendingPayment = activePayment?.pending == true;
    final qrisPending = hasPendingPayment && activePayment?.qris == true;
    final popPending = hasPendingPayment && activePayment?.pop == true;
    final hasCheckoutUrl = activePayment?.paymentUrl?.trim().isNotEmpty == true;

    return Card(
      clipBehavior: Clip.antiAlias,
      child: ExpansionTile(
        key: PageStorageKey<String>(
          'pesanan-online-${status.apiValue}-${order.id}',
        ),
        tilePadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
        childrenPadding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
        title: Text(
          order.kode,
          style: const TextStyle(fontWeight: FontWeight.w800),
        ),
        subtitle: Padding(
          padding: const EdgeInsets.only(top: 6),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(order.nama, style: const TextStyle(color: Colors.black87)),
              const SizedBox(height: 3),
              Text(
                '${_jadwal(order.jadwalAmbil)}  ·  ${formatRupiah.format(order.totalBayar)}',
                style: const TextStyle(color: Colors.black54, fontSize: 12),
              ),
              if (hasPendingPayment) ...[
                const SizedBox(height: 5),
                Text(
                  qrisPending
                      ? 'QRIS lama aktif · menunggu pembayaran'
                      : 'Checkout customer aktif · menunggu pembayaran',
                  style: TextStyle(
                    color: const Color(0xFFB45309),
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ],
            ],
          ),
        ),
        trailing: Icon(Icons.expand_more, color: colorScheme.primary),
        children: [
          const Divider(height: 12),
          _InfoLine(
            icon: Icons.phone_outlined,
            label: 'Telepon customer',
            value: order.nomorTelepon.isEmpty
                ? 'Tidak tersedia'
                : order.nomorTelepon,
          ),
          _InfoLine(
            icon: Icons.schedule_outlined,
            label: 'Jadwal pengambilan',
            value: _jadwal(order.jadwalAmbil),
          ),
          const SizedBox(height: 8),
          for (final item in order.rincian)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 5),
              child: Row(
                children: [
                  Expanded(
                    child: Text(
                      '${item.namaMenu}  ×  ${item.jumlah}',
                      style: const TextStyle(fontWeight: FontWeight.w600),
                    ),
                  ),
                  Text(formatRupiah.format(item.subtotal)),
                ],
              ),
            ),
          const Divider(height: 22),
          _MoneyRow(label: 'Subtotal', value: order.subtotal),
          _MoneyRow(label: 'Total', value: order.totalBayar, bold: true),
          if (hasPendingPayment) ...[
            const SizedBox(height: 10),
            _PembayaranAktifNotice(
              qris: qrisPending,
              expiresAt: activePayment?.expiresAt,
            ),
          ],
          if (order.catatan?.trim().isNotEmpty == true) ...[
            const SizedBox(height: 8),
            Align(
              alignment: Alignment.centerLeft,
              child: Text('Catatan: ${order.catatan}'),
            ),
          ],
          const SizedBox(height: 14),
          if (isBusy)
            const LinearProgressIndicator(minHeight: 2)
          else if (status == StatusPesananOnline.menungguVerifikasi)
            IntrinsicHeight(
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Expanded(
                    flex: 2,
                    child: FilledButton.icon(
                      onPressed: onAccept,
                      icon: const Icon(Icons.verified_outlined),
                      label: const Text('Verifikasi & terima'),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: onReject,
                      icon: const Icon(Icons.close),
                      label: const Text('Tolak'),
                    ),
                  ),
                ],
              ),
            )
          else
            IntrinsicHeight(
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Expanded(
                    flex: 2,
                    child: FilledButton.icon(
                      onPressed: popPending && !hasCheckoutUrl ? null : onPay,
                      icon: Icon(
                        qrisPending
                            ? Icons.qr_code_2
                            : popPending
                            ? Icons.open_in_browser
                            : Icons.payments_outlined,
                      ),
                      label: Text(
                        popPending
                            ? hasCheckoutUrl
                                  ? 'Buka checkout Duitku'
                                  : 'Menunggu customer'
                            : qrisPending
                            ? 'Lanjutkan pembayaran'
                            : 'Catat pembayaran',
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: hasPendingPayment ? null : onCancel,
                      icon: const Icon(Icons.cancel_outlined),
                      label: const Text('Batalkan'),
                    ),
                  ),
                ],
              ),
            ),
        ],
      ),
    );
  }

  String _jadwal(String value) {
    final date = DateTime.tryParse(value);
    if (date == null) return value.isEmpty ? 'Jadwal belum tersedia' : value;
    return DateFormat('dd MMM yyyy, HH:mm', 'id_ID').format(date);
  }
}

class _PembayaranAktifNotice extends StatelessWidget {
  const _PembayaranAktifNotice({required this.qris, this.expiresAt});

  final bool qris;
  final DateTime? expiresAt;

  @override
  Widget build(BuildContext context) {
    final deadline = expiresAt;
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: const Color(0xFFFFF7ED),
        border: Border.all(color: const Color(0xFFFED7AA)),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(
            qris ? Icons.qr_code_2 : Icons.open_in_browser,
            color: const Color(0xFFB45309),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  qris ? 'QRIS lama masih aktif' : 'Checkout Duitku aktif',
                  style: const TextStyle(fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: 3),
                Text(
                  qris
                      ? 'Pembayaran QRIS sebelumnya belum selesai. Metode lain dikunci sampai statusnya dikonfirmasi.'
                      : 'Pembayaran ini masih menunggu. Buka checkout untuk melanjutkan, atau tunggu customer menyelesaikannya.',
                  style: const TextStyle(fontSize: 12, color: Colors.black87),
                ),
                if (deadline != null) ...[
                  const SizedBox(height: 5),
                  Text(
                    'Batas waktu ${DateFormat('dd MMM, HH:mm', 'id_ID').format(deadline)}',
                    style: const TextStyle(
                      fontSize: 12,
                      color: Color(0xFF7C2D12),
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _InfoLine extends StatelessWidget {
  const _InfoLine({
    required this.icon,
    required this.label,
    required this.value,
  });

  final IconData icon;
  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, size: 18, color: Colors.black54),
          const SizedBox(width: 8),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  label,
                  style: const TextStyle(color: Colors.black54, fontSize: 12),
                ),
                Text(
                  value,
                  style: const TextStyle(fontWeight: FontWeight.w700),
                ),
              ],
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
      padding: const EdgeInsets.only(bottom: 7),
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
            style: TextStyle(fontWeight: bold ? FontWeight.w800 : null),
          ),
        ],
      ),
    );
  }
}

class _VerificationDialog extends StatefulWidget {
  const _VerificationDialog();

  @override
  State<_VerificationDialog> createState() => _VerificationDialogState();
}

class _VerificationDialogState extends State<_VerificationDialog> {
  bool verified = false;

  @override
  Widget build(BuildContext context) {
    return ResponsiveAlertDialog(
      title: const Text('Verifikasi customer'),
      content: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const Text(
              'Hubungi customer melalui nomor yang tercantum. Pastikan identitas, menu, dan jadwal pengambilan sebelum menerima pesanan.',
            ),
            const SizedBox(height: 8),
            CheckboxListTile(
              contentPadding: EdgeInsets.zero,
              value: verified,
              controlAffinity: ListTileControlAffinity.leading,
              title: const Text(
                'Saya sudah menghubungi dan memverifikasi customer.',
              ),
              onChanged: (value) => setState(() => verified = value == true),
            ),
          ],
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context, false),
          child: const Text('Kembali'),
        ),
        FilledButton(
          onPressed: verified ? () => Navigator.pop(context, true) : null,
          child: const Text('Terima pesanan'),
        ),
      ],
    );
  }
}

class _PembayaranPesananDialog extends StatefulWidget {
  const _PembayaranPesananDialog({required this.order});

  final PesananOnline order;

  @override
  State<_PembayaranPesananDialog> createState() =>
      _PembayaranPesananDialogState();
}

class _PembayaranPesananDialogState extends State<_PembayaranPesananDialog> {
  late final TextEditingController uangController = TextEditingController(
    text: formatInputUang(widget.order.totalBayar),
  );
  var metode = 'tunai';
  String? error;

  @override
  void dispose() {
    uangController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return ResponsiveAlertDialog(
      title: const Text('Selesaikan pembayaran'),
      content: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              widget.order.kode,
              style: const TextStyle(color: Colors.black54),
            ),
            const SizedBox(height: 4),
            Text(
              formatRupiah.format(widget.order.totalBayar),
              style: Theme.of(context).textTheme.titleLarge?.copyWith(
                color: const Color(0xFF047857),
                fontWeight: FontWeight.w800,
              ),
            ),
            const SizedBox(height: 16),
            DropdownButtonFormField<String>(
              initialValue: metode,
              decoration: const InputDecoration(labelText: 'Metode pembayaran'),
              items: const [
                DropdownMenuItem(value: 'tunai', child: Text('Tunai')),
                DropdownMenuItem(
                  value: 'duitku',
                  child: Text('Pembayaran Digital (Duitku)'),
                ),
              ],
              onChanged: (value) {
                if (value != null) setState(() => metode = value);
              },
            ),
            if (metode != 'duitku') ...[
              const SizedBox(height: 12),
              FieldUang(controller: uangController, labelText: 'Uang diterima'),
            ],
            if (error != null) ...[
              const SizedBox(height: 10),
              Text(
                error!,
                style: TextStyle(color: Theme.of(context).colorScheme.error),
              ),
            ],
          ],
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: const Text('Kembali'),
        ),
        FilledButton(onPressed: _save, child: const Text('Simpan pembayaran')),
      ],
    );
  }

  void _save() {
    final received = nilaiInputUang(uangController.text);
    if (metode != 'duitku' && received < widget.order.totalBayar) {
      setState(() => error = 'Uang diterima kurang dari total pembayaran.');
      return;
    }
    Navigator.pop(
      context,
      _DataPembayaran(metode: metode, uangDiterima: received),
    );
  }
}

class _DataPembayaran {
  const _DataPembayaran({required this.metode, required this.uangDiterima});

  final String metode;
  final int uangDiterima;
}

class _KeputusanPesanan {
  const _KeputusanPesanan(this.alasan);

  final String alasan;
}

class _OrderError extends StatelessWidget {
  const _OrderError({required this.message, required this.onRetry});

  final String message;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(top: 88),
      child: Column(
        children: [
          Icon(
            Icons.error_outline,
            size: 42,
            color: Theme.of(context).colorScheme.error,
          ),
          const SizedBox(height: 12),
          Text(
            'Pesanan gagal dimuat.',
            style: Theme.of(context).textTheme.titleMedium,
          ),
          const SizedBox(height: 6),
          Text(message, textAlign: TextAlign.center),
          const SizedBox(height: 14),
          FilledButton.icon(
            onPressed: onRetry,
            icon: const Icon(Icons.refresh),
            label: const Text('Coba lagi'),
          ),
        ],
      ),
    );
  }
}

class _RefreshError extends StatelessWidget {
  const _RefreshError({required this.message, required this.onRetry});

  final String message;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Theme.of(context).colorScheme.errorContainer,
      borderRadius: BorderRadius.circular(10),
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Row(
          children: [
            Expanded(child: Text('Pembaruan gagal: $message')),
            IconButton(onPressed: onRetry, icon: const Icon(Icons.refresh)),
          ],
        ),
      ),
    );
  }
}

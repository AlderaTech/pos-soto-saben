import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../../../core/utils/currency_input.dart';
import '../controllers/kasir_controller.dart';
import 'menu_image.dart';
import 'quantity_control.dart';
import 'status_message.dart';

Future<bool> showCartSheet(
  BuildContext context,
  KasirController controller,
) async {
  final result = await showModalBottomSheet<bool>(
    context: context,
    isScrollControlled: true,
    builder: (context) => ChangeNotifierProvider<KasirController>.value(
      value: controller,
      child: const _CartSheetContent(),
    ),
  );

  return result == true;
}

class _CartSheetContent extends StatelessWidget {
  const _CartSheetContent();

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      child: Consumer<KasirController>(
        builder: (context, controller, _) {
          final cartMenu = controller.menuKeranjang;

          return Padding(
            padding: EdgeInsets.fromLTRB(
              16,
              14,
              16,
              MediaQuery.viewInsetsOf(context).bottom + 16,
            ),
            child: ConstrainedBox(
              constraints: BoxConstraints(
                maxHeight: MediaQuery.sizeOf(context).height * 0.82,
              ),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          'Keranjang',
                          style: Theme.of(context).textTheme.titleLarge
                              ?.copyWith(fontWeight: FontWeight.w900),
                        ),
                      ),
                      TextButton(
                        onPressed: controller.keranjang.isEmpty ||
                                controller.transaksiPosMenungguRekonsiliasi
                            ? null
                            : controller.kosongkanKeranjang,
                        child: const Text('Kosongkan'),
                      ),
                    ],
                  ),
                  if (controller.transaksiPosMenungguRekonsiliasi) ...[
                    const SizedBox(height: 6),
                    const Text(
                      'Pembayaran sebelumnya belum terkonfirmasi. Selesaikan percobaan yang sama sebelum mengubah keranjang.',
                      style: TextStyle(color: Color(0xFFB45309), fontSize: 12),
                    ),
                  ],
                  if (controller.pesanKeranjang != null) ...[
                    const SizedBox(height: 6),
                    Material(
                      color: const Color(0xFFFFF7ED),
                      borderRadius: BorderRadius.circular(10),
                      child: Padding(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 10,
                          vertical: 6,
                        ),
                        child: Row(
                          children: [
                            const Icon(
                              Icons.info_outline,
                              size: 18,
                              color: Color(0xFFB45309),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: Text(
                                controller.pesanKeranjang!,
                                style: const TextStyle(fontSize: 12),
                              ),
                            ),
                            IconButton(
                              visualDensity: VisualDensity.compact,
                              onPressed: controller.bersihkanPesanKeranjang,
                              icon: const Icon(Icons.close, size: 18),
                              tooltip: 'Tutup pemberitahuan',
                            ),
                          ],
                        ),
                      ),
                    ),
                  ],
                  const SizedBox(height: 8),
                  Flexible(
                    child: cartMenu.isEmpty
                        ? const Center(
                            child: EmptyStateMessage(
                              icon: Icons.shopping_basket_outlined,
                              title: 'Keranjang kosong',
                              detail: 'Pilih menu untuk memulai transaksi.',
                            ),
                          )
                        : ListView.separated(
                            shrinkWrap: true,
                            itemCount: cartMenu.length,
                            separatorBuilder: (context, index) =>
                                const Divider(height: 1),
                            itemBuilder: (context, index) {
                              final menu = cartMenu[index];
                              final quantity =
                                  controller.keranjang[menu.id] ?? 0;

                              return Padding(
                                padding: const EdgeInsets.symmetric(
                                  vertical: 10,
                                ),
                                child: Row(
                                  children: [
                                    MenuImage(menu, size: 54),
                                    const SizedBox(width: 10),
                                    Expanded(
                                      child: Column(
                                        crossAxisAlignment:
                                            CrossAxisAlignment.start,
                                        children: [
                                          Text(
                                            menu.nama,
                                            maxLines: 2,
                                            overflow: TextOverflow.ellipsis,
                                            style: const TextStyle(
                                              fontWeight: FontWeight.w800,
                                            ),
                                          ),
                                          const SizedBox(height: 3),
                                          Text(
                                            '${formatRupiah.format(menu.hargaJual)} x $quantity',
                                            style: const TextStyle(
                                              color: Colors.black54,
                                              fontSize: 12,
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                    SizedBox(
                                      width: 112,
                                      child: QuantityControl(
                                        controller: controller,
                                        menu: menu,
                                        quantity: quantity,
                                      ),
                                    ),
                                  ],
                                ),
                              );
                            },
                          ),
                  ),
                  const SizedBox(height: 12),
                  _CartTotal(controller: controller),
                  const SizedBox(height: 12),
                  FilledButton.icon(
                    onPressed: controller.keranjang.isEmpty
                        ? null
                        : () => Navigator.pop(context, true),
                    icon: const Icon(Icons.payments_outlined),
                    label: const Text('Lanjut Pembayaran'),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }
}

class _CartTotal extends StatelessWidget {
  const _CartTotal({required this.controller});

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
        padding: const EdgeInsets.all(12),
        child: Row(
          children: [
            Expanded(
              child: Text(
                '${controller.jumlahItem} item',
                style: const TextStyle(fontWeight: FontWeight.w700),
              ),
            ),
            Text(
              formatRupiah.format(controller.totalKeranjang),
              style: const TextStyle(
                color: Color(0xFF047857),
                fontWeight: FontWeight.w900,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

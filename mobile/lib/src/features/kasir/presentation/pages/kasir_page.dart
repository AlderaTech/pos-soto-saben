import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../../../core/config/app_config.dart';
import '../../../../core/utils/currency_input.dart';
import '../../../auth/presentation/controllers/auth_controller.dart';
import '../../domain/entities/transaksi_kasir.dart';
import '../controllers/kasir_controller.dart';
import '../widgets/cart_sheet.dart';
import '../widgets/menu_tab.dart';
import '../widgets/payment_dialog.dart';
import '../widgets/transaction_tab.dart';

class KasirPage extends StatefulWidget {
  const KasirPage({super.key});

  @override
  State<KasirPage> createState() => _KasirPageState();
}

class _KasirPageState extends State<KasirPage> {
  int pageIndex = 0;

  Future<void> _openCart(KasirController controller) async {
    if (controller.keranjang.isEmpty) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(const SnackBar(content: Text('Keranjang masih kosong.')));
      return;
    }

    final continuePayment = await showCartSheet(context, controller);
    if (!continuePayment || !mounted) {
      return;
    }

    final transaction = await showPaymentDialog(context, controller);
    if (transaction == null || !mounted) {
      return;
    }

    _showTransactionSuccess(transaction);
  }

  Future<void> _logout() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Keluar dari aplikasi?'),
        content: const Text(
          'Sesi kasir akan diakhiri dan Anda perlu masuk kembali untuk menggunakan aplikasi.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Keluar'),
          ),
        ],
      ),
    );

    if (confirmed != true || !mounted) {
      return;
    }

    await context.read<AuthController>().keluar();
  }

  void _showTransactionSuccess(TransaksiKasir transaction) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(
          'Transaksi ${transaction.kodeTransaksi} berhasil. Kembali ${formatRupiah.format(transaction.uangKembali)}',
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Consumer<KasirController>(
      builder: (context, controller, _) {
        final width = MediaQuery.sizeOf(context).width;
        final page = pageIndex == 0
            ? MenuTab(controller: controller)
            : TransactionTab(controller: controller);
        final initialLoading =
            controller.sedangMemuat &&
            controller.daftarMenu.isEmpty &&
            controller.daftarTransaksi.isEmpty;

        return Scaffold(
          appBar: AppBar(
            title: _KasirAppTitle(compact: width < 340),
            actions: [
              IconButton(
                onPressed: controller.muatData,
                icon: const Icon(Icons.refresh),
                tooltip: 'Muat ulang',
              ),
              IconButton(
                onPressed: _logout,
                icon: const Icon(Icons.logout),
                tooltip: 'Keluar',
              ),
            ],
          ),
          body: AnimatedSwitcher(
            duration: const Duration(milliseconds: 220),
            switchInCurve: Curves.easeOutCubic,
            switchOutCurve: Curves.easeInCubic,
            child: initialLoading
                ? const Center(
                    key: ValueKey('memuat'),
                    child: CircularProgressIndicator(),
                  )
                : Stack(
                    key: ValueKey(pageIndex),
                    children: [
                      RefreshIndicator(
                        onRefresh: controller.muatData,
                        child: page,
                      ),
                      if (controller.sedangMemuat)
                        const Positioned(
                          top: 0,
                          left: 0,
                          right: 0,
                          child: LinearProgressIndicator(minHeight: 2),
                        ),
                    ],
                  ),
          ),
          bottomNavigationBar: NavigationBar(
            selectedIndex: pageIndex,
            onDestinationSelected: (value) => setState(() => pageIndex = value),
            destinations: const [
              NavigationDestination(
                icon: Icon(Icons.restaurant_menu),
                label: 'Menu',
              ),
              NavigationDestination(
                icon: Icon(Icons.receipt_long),
                label: 'Transaksi',
              ),
            ],
          ),
          floatingActionButton: pageIndex == 0
              ? _CartButton(
                  compact: width < 340,
                  controller: controller,
                  onPressed: () => _openCart(controller),
                )
              : null,
        );
      },
    );
  }
}

class _KasirAppTitle extends StatelessWidget {
  const _KasirAppTitle({required this.compact});

  final bool compact;

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        ClipRRect(
          borderRadius: BorderRadius.circular(8),
          child: Image.asset(
            asetLogo,
            width: 32,
            height: 32,
            fit: BoxFit.cover,
          ),
        ),
        const SizedBox(width: 10),
        Flexible(child: Text(compact ? 'Kasir' : 'Kasir Soto Saben')),
      ],
    );
  }
}

class _CartButton extends StatelessWidget {
  const _CartButton({
    required this.compact,
    required this.controller,
    required this.onPressed,
  });

  final bool compact;
  final KasirController controller;
  final VoidCallback onPressed;

  @override
  Widget build(BuildContext context) {
    final label =
        '${controller.jumlahItem} item - ${formatRupiah.format(controller.totalKeranjang)}';

    if (compact) {
      return FloatingActionButton(
        onPressed: onPressed,
        tooltip: label,
        child: const Icon(Icons.shopping_cart_checkout),
      );
    }

    return FloatingActionButton.extended(
      onPressed: onPressed,
      icon: const Icon(Icons.shopping_cart_checkout),
      label: Text(label),
    );
  }
}

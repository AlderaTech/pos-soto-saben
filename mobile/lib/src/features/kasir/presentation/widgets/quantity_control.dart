import 'package:flutter/material.dart';

import '../../domain/entities/menu_kasir.dart';
import '../controllers/kasir_controller.dart';

class QuantityControl extends StatelessWidget {
  const QuantityControl({
    required this.controller,
    required this.menu,
    required this.quantity,
    super.key,
  });

  final KasirController controller;
  final MenuKasir menu;
  final int quantity;

  @override
  Widget build(BuildContext context) {
    final locked = controller.transaksiPosMenungguRekonsiliasi;
    return Row(
      children: [
        _QuantityButton(
          icon: Icons.remove,
          tooltip: 'Kurangi',
          onPressed: locked || quantity == 0
              ? null
              : () => controller.ubahJumlah(menu, -1),
        ),
        Expanded(
          child: Text(
            '$quantity',
            textAlign: TextAlign.center,
            style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
          ),
        ),
        _QuantityButton(
          icon: Icons.add,
          tooltip: 'Tambah',
          onPressed: locked || menu.stokMenu == 0
              ? null
              : () => controller.ubahJumlah(menu, 1),
        ),
      ],
    );
  }
}

class _QuantityButton extends StatelessWidget {
  const _QuantityButton({
    required this.icon,
    required this.tooltip,
    required this.onPressed,
  });

  final IconData icon;
  final String tooltip;
  final VoidCallback? onPressed;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: 34,
      height: 34,
      child: IconButton.filledTonal(
        onPressed: onPressed,
        icon: Icon(icon, size: 18),
        tooltip: tooltip,
        padding: EdgeInsets.zero,
        style: IconButton.styleFrom(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
        ),
      ),
    );
  }
}

import 'package:flutter/material.dart';

import '../../../../core/utils/currency_input.dart';
import '../../domain/entities/menu_kasir.dart';
import '../controllers/kasir_controller.dart';
import 'menu_image.dart';
import 'quantity_control.dart';

class CategoryHeader extends StatelessWidget {
  const CategoryHeader({required this.name, required this.count, super.key});

  final String name;
  final int count;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Expanded(
          child: Text(
            name,
            style: Theme.of(context).textTheme.titleMedium?.copyWith(
              color: const Color(0xFF18181B),
              fontWeight: FontWeight.w800,
            ),
          ),
        ),
        DecoratedBox(
          decoration: BoxDecoration(
            color: const Color(0xFFEFF6F1),
            borderRadius: BorderRadius.circular(999),
            border: Border.all(color: const Color(0xFFD8EBDD)),
          ),
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
            child: Text(
              '$count menu',
              style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700),
            ),
          ),
        ),
      ],
    );
  }
}

class MenuGrid extends StatelessWidget {
  const MenuGrid({
    required this.controller,
    required this.menu,
    required this.compact,
    super.key,
  });

  final KasirController controller;
  final List<MenuKasir> menu;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    return GridView.builder(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: 2,
        crossAxisSpacing: compact ? 8 : 12,
        mainAxisSpacing: compact ? 8 : 12,
        childAspectRatio: compact ? 0.62 : 0.68,
      ),
      itemCount: menu.length,
      itemBuilder: (context, index) {
        final item = menu[index];

        return MenuCard(
          controller: controller,
          menu: item,
          quantity: controller.keranjang[item.id] ?? 0,
        );
      },
    );
  }
}

class MenuCard extends StatelessWidget {
  const MenuCard({
    super.key,
    required this.controller,
    required this.menu,
    required this.quantity,
  });

  final KasirController controller;
  final MenuKasir menu;
  final int quantity;

  @override
  Widget build(BuildContext context) {
    final selected = quantity > 0;
    final outOfStock = menu.stokMenu <= 0;

    return Card(
      clipBehavior: Clip.antiAlias,
      elevation: selected ? 2 : 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(12),
        side: BorderSide(
          color: selected ? const Color(0xFF10B981) : const Color(0xFFE4E4E7),
          width: selected ? 1.5 : 1,
        ),
      ),
      child: InkWell(
        onTap: outOfStock || controller.transaksiPosMenungguRekonsiliasi
            ? null
            : () => controller.ubahJumlah(menu, 1),
        child: Padding(
          padding: const EdgeInsets.all(8),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Expanded(
                flex: 5,
                child: Stack(
                  children: [
                    Positioned.fill(child: MenuImage(menu)),
                    if (outOfStock) const _MenuBadge(label: 'Habis', left: 6),
                    if (selected) _MenuBadge(label: '$quantity', right: 6),
                  ],
                ),
              ),
              const SizedBox(height: 8),
              Expanded(flex: 3, child: _MenuInfo(menu: menu)),
              const SizedBox(height: 6),
              QuantityControl(
                controller: controller,
                menu: menu,
                quantity: quantity,
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _MenuBadge extends StatelessWidget {
  const _MenuBadge({required this.label, this.left, this.right});

  final String label;
  final double? left;
  final double? right;

  @override
  Widget build(BuildContext context) {
    return Positioned(
      left: left,
      right: right,
      top: 6,
      child: DecoratedBox(
        decoration: BoxDecoration(
          color: right == null
              ? const Color(0xFFB91C1C)
              : const Color(0xFF047857),
          borderRadius: BorderRadius.circular(999),
        ),
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
          child: Text(
            label,
            style: const TextStyle(
              color: Colors.white,
              fontSize: 11,
              fontWeight: FontWeight.w800,
            ),
          ),
        ),
      ),
    );
  }
}

class _MenuInfo extends StatelessWidget {
  const _MenuInfo({required this.menu});

  final MenuKasir menu;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          menu.nama,
          style: Theme.of(context).textTheme.titleSmall?.copyWith(
            color: const Color(0xFF18181B),
            fontWeight: FontWeight.w800,
          ),
          maxLines: 2,
          overflow: TextOverflow.ellipsis,
        ),
        const SizedBox(height: 4),
        Text(
          '${formatRupiah.format(menu.hargaJual)} - Stok ${menu.stokMenu}',
          style: const TextStyle(fontSize: 12, color: Colors.black54),
          maxLines: 2,
          overflow: TextOverflow.ellipsis,
        ),
      ],
    );
  }
}

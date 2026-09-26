import 'package:flutter/material.dart';

import '../../domain/entities/menu_kasir.dart';

class MenuImage extends StatelessWidget {
  const MenuImage(this.menu, {this.size, this.height, super.key});

  final MenuKasir menu;
  final double? size;
  final double? height;

  @override
  Widget build(BuildContext context) {
    final imageUrl = menu.gambarUrl?.trim();
    final borderRadius = BorderRadius.circular(12);
    final placeholder = SizedBox(
      width: size,
      height: height ?? size,
      child: DecoratedBox(
        decoration: BoxDecoration(
          color: const Color(0xFFEFF6F1),
          borderRadius: borderRadius,
        ),
        child: const Icon(Icons.restaurant_menu, color: Color(0xFF047857)),
      ),
    );

    if (imageUrl == null || imageUrl.isEmpty) {
      return placeholder;
    }

    return LayoutBuilder(
      builder: (context, constraints) {
        final devicePixelRatio = MediaQuery.devicePixelRatioOf(context);
        final logicalWidth = size ?? constraints.maxWidth;
        final logicalHeight = height ?? size ?? constraints.maxHeight;
        final cacheWidth = logicalWidth.isFinite && logicalWidth > 0
            ? (logicalWidth * devicePixelRatio).round().clamp(1, 1600).toInt()
            : null;
        final cacheHeight = logicalHeight.isFinite && logicalHeight > 0
            ? (logicalHeight * devicePixelRatio).round().clamp(1, 1600).toInt()
            : null;

        return ClipRRect(
          borderRadius: borderRadius,
          child: Image.network(
            imageUrl,
            width: size,
            height: height ?? size,
            cacheWidth: cacheWidth,
            cacheHeight: cacheHeight,
            fit: BoxFit.cover,
            errorBuilder: (context, error, stackTrace) => placeholder,
            loadingBuilder: (context, child, progress) {
              if (progress == null) {
                return child;
              }

              return placeholder;
            },
          ),
        );
      },
    );
  }
}

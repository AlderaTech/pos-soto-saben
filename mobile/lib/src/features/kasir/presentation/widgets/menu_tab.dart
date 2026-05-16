import 'package:flutter/material.dart';

import '../../domain/entities/menu_kasir.dart';
import '../controllers/kasir_controller.dart';
import 'menu_filter.dart';
import 'menu_grid.dart';
import 'status_message.dart';

class MenuTab extends StatefulWidget {
  const MenuTab({required this.controller, super.key});

  final KasirController controller;

  @override
  State<MenuTab> createState() => _MenuTabState();
}

class _MenuTabState extends State<MenuTab> {
  final searchController = TextEditingController();
  String selectedCategory = 'semua';

  @override
  void dispose() {
    searchController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final controller = widget.controller;

    if (controller.galatMenu != null && controller.daftarMenu.isEmpty) {
      return StatusMessage(
        title: 'Menu gagal dimuat.',
        detail: controller.galatMenu!,
        onRetry: controller.muatData,
      );
    }

    if (controller.daftarMenu.isEmpty) {
      return const Center(child: Text('Belum ada menu aktif.'));
    }

    final width = MediaQuery.sizeOf(context).width;
    final compact = width < 340;
    final categories = _categories(controller.daftarMenu);
    final filtered = _filteredMenu(controller.daftarMenu);
    final groupedMenu = _groupMenu(filtered);

    return ListView(
      padding: EdgeInsets.fromLTRB(
        compact ? 10 : 16,
        compact ? 10 : 16,
        compact ? 10 : 16,
        96,
      ),
      children: [
        MenuFilter(
          controller: searchController,
          categories: categories,
          selectedCategory: selectedCategory,
          filteredCount: filtered.length,
          totalCount: controller.daftarMenu.length,
          onChanged: () => setState(() {}),
          onCategoryChanged: (value) =>
              setState(() => selectedCategory = value),
        ),
        SizedBox(height: compact ? 10 : 12),
        if (filtered.isEmpty)
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 80),
            child: Center(child: Text('Tidak ada menu yang cocok.')),
          ),
        for (final entry in groupedMenu.entries) ...[
          CategoryHeader(name: entry.key, count: entry.value.length),
          SizedBox(height: compact ? 8 : 10),
          MenuGrid(controller: controller, menu: entry.value, compact: compact),
          SizedBox(height: compact ? 14 : 18),
        ],
      ],
    );
  }

  List<String> _categories(List<MenuKasir> menu) {
    return menu.map(_categoryName).toSet().toList()..sort();
  }

  List<MenuKasir> _filteredMenu(List<MenuKasir> menu) {
    final keyword = searchController.text.trim().toLowerCase();

    return menu.where((item) {
      final category = _categoryName(item);
      final matchCategory =
          selectedCategory == 'semua' || category == selectedCategory;
      final matchKeyword =
          keyword.isEmpty ||
          item.nama.toLowerCase().contains(keyword) ||
          category.toLowerCase().contains(keyword);

      return matchCategory && matchKeyword;
    }).toList();
  }

  Map<String, List<MenuKasir>> _groupMenu(List<MenuKasir> menu) {
    final grouped = <String, List<MenuKasir>>{};

    for (final item in menu) {
      grouped.putIfAbsent(_categoryName(item), () => []).add(item);
    }

    return grouped;
  }

  String _categoryName(MenuKasir menu) {
    return menu.kategori?.trim().isNotEmpty == true
        ? menu.kategori!.trim()
        : 'Tanpa kategori';
  }
}

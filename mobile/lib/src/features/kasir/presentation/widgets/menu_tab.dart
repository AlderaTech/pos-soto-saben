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
  int? selectedCategoryId;

  @override
  void initState() {
    super.initState();
    searchController.text = widget.controller.draftPencarianMenu;
    selectedCategoryId = widget.controller.draftKategoriMenuId;
  }

  void _scheduleFilter({int? categoryId, bool categoryChanged = false}) {
    if (categoryChanged) selectedCategoryId = categoryId;
    setState(() {});
    widget.controller.catatDraftFilterMenu(
      search: searchController.text,
      kategoriId: selectedCategoryId,
    );
  }

  @override
  void dispose() {
    searchController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final controller = widget.controller;
    final width = MediaQuery.sizeOf(context).width;
    final compact = width < 340;
    final columnCount = width >= 900
        ? 4
        : width >= 600
        ? 3
        : 2;
    final groupedMenu = _groupMenu(controller.daftarMenu);

    if (controller.galatMenu != null && controller.daftarMenu.isEmpty) {
      return StatusMessage(
        title: 'Menu gagal dimuat.',
        detail: controller.galatMenu!,
        onRetry: controller.muatData,
      );
    }

    return CustomScrollView(
      physics: const AlwaysScrollableScrollPhysics(),
      slivers: [
        SliverPadding(
          padding: EdgeInsets.fromLTRB(
            compact ? 10 : 16,
            compact ? 10 : 16,
            compact ? 10 : 16,
            compact ? 10 : 16,
          ),
          sliver: SliverList(
            delegate: SliverChildListDelegate([
              MenuFilter(
                controller: searchController,
                categories: controller.kategoriMenu,
                selectedCategoryId: selectedCategoryId,
                loadedCount: controller.daftarMenu.length,
                hasMore: controller.menuMemilikiLanjutan,
                onChanged: () => _scheduleFilter(),
                onCategoryChanged: (value) =>
                    _scheduleFilter(categoryId: value, categoryChanged: true),
              ),
              if (controller.galatMenu != null &&
                  controller.daftarMenu.isNotEmpty) ...[
                const SizedBox(height: 10),
                _RefreshError(
                  message: controller.galatMenu!,
                  onRetry: controller.muatData,
                ),
              ],
              if (controller.sedangMemuatMenu &&
                  !controller.sedangMemuat &&
                  controller.daftarMenu.isNotEmpty) ...[
                const SizedBox(height: 10),
                const LinearProgressIndicator(minHeight: 2),
              ],
              SizedBox(height: compact ? 10 : 12),
            ]),
          ),
        ),
        if (controller.daftarMenu.isEmpty && controller.sedangMemuatMenu)
          const SliverFillRemaining(
            hasScrollBody: false,
            child: Center(child: CircularProgressIndicator()),
          )
        else if (controller.daftarMenu.isEmpty)
          SliverFillRemaining(
            hasScrollBody: false,
            child: EmptyStateMessage(
              icon:
                  searchController.text.trim().isNotEmpty ||
                      selectedCategoryId != null
                  ? Icons.search_off_outlined
                  : Icons.restaurant_menu_outlined,
              title:
                  searchController.text.trim().isNotEmpty ||
                      selectedCategoryId != null
                  ? 'Menu tidak ditemukan'
                  : 'Belum ada menu aktif',
              detail:
                  searchController.text.trim().isNotEmpty ||
                      selectedCategoryId != null
                  ? 'Coba kata pencarian atau kategori lain.'
                  : 'Menu aktif yang bisa dijual akan muncul di sini.',
              actionLabel:
                  searchController.text.trim().isNotEmpty ||
                      selectedCategoryId != null
                  ? 'Hapus filter'
                  : null,
              onAction:
                  searchController.text.trim().isNotEmpty ||
                      selectedCategoryId != null
                  ? () {
                      searchController.clear();
                      _scheduleFilter(categoryChanged: true, categoryId: null);
                    }
                  : null,
            ),
          )
        else ...[
          for (final entry in groupedMenu.entries) ...[
            SliverPadding(
              padding: EdgeInsets.fromLTRB(
                compact ? 10 : 16,
                0,
                compact ? 10 : 16,
                compact ? 8 : 10,
              ),
              sliver: SliverToBoxAdapter(
                child: CategoryHeader(
                  name: entry.key,
                  count: entry.value.length,
                ),
              ),
            ),
            SliverPadding(
              padding: EdgeInsets.symmetric(horizontal: compact ? 10 : 16),
              sliver: SliverGrid(
                gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
                  crossAxisCount: columnCount,
                  crossAxisSpacing: compact ? 8 : 12,
                  mainAxisSpacing: compact ? 8 : 12,
                  childAspectRatio: compact
                      ? 0.62
                      : width >= 600
                      ? 0.78
                      : 0.68,
                ),
                delegate: SliverChildBuilderDelegate(
                  (context, index) => MenuCard(
                    controller: controller,
                    menu: entry.value[index],
                    quantity: controller.keranjang[entry.value[index].id] ?? 0,
                  ),
                  childCount: entry.value.length,
                ),
              ),
            ),
            SliverToBoxAdapter(child: SizedBox(height: compact ? 14 : 18)),
          ],
          SliverPadding(
            padding: EdgeInsets.fromLTRB(
              compact ? 10 : 16,
              0,
              compact ? 10 : 16,
              100,
            ),
            sliver: SliverToBoxAdapter(
              child: _MenuPagination(controller: controller),
            ),
          ),
        ],
      ],
    );
  }

  Map<String, List<MenuKasir>> _groupMenu(List<MenuKasir> menu) {
    final grouped = <String, List<MenuKasir>>{};
    for (final item in menu) {
      final category = item.kategori?.trim().isNotEmpty == true
          ? item.kategori!.trim()
          : 'Tanpa kategori';
      grouped.putIfAbsent(category, () => []).add(item);
    }
    return grouped;
  }
}

class _MenuPagination extends StatelessWidget {
  const _MenuPagination({required this.controller});

  final KasirController controller;

  @override
  Widget build(BuildContext context) {
    if (!controller.menuMemilikiLanjutan && controller.galatMenu == null) {
      return const SizedBox.shrink();
    }
    if (controller.galatMenu != null) {
      return _RefreshError(
        message: controller.galatMenu!,
        onRetry: controller.muatData,
      );
    }

    return Center(
      child: OutlinedButton.icon(
        onPressed: controller.memuatMenuLanjutan
            ? null
            : controller.muatMenuLanjutan,
        icon: controller.memuatMenuLanjutan
            ? const SizedBox(
                width: 16,
                height: 16,
                child: CircularProgressIndicator(strokeWidth: 2),
              )
            : const Icon(Icons.expand_more),
        label: Text(
          controller.memuatMenuLanjutan
              ? 'Memuat menu...'
              : 'Muat menu lainnya',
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

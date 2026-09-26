import 'package:flutter/material.dart';

class MenuFilter extends StatelessWidget {
  const MenuFilter({
    required this.controller,
    required this.categories,
    required this.selectedCategoryId,
    required this.loadedCount,
    required this.hasMore,
    required this.onChanged,
    required this.onCategoryChanged,
    super.key,
  });

  final TextEditingController controller;
  final List<MapEntry<int, String>> categories;
  final int? selectedCategoryId;
  final int loadedCount;
  final bool hasMore;
  final VoidCallback onChanged;
  final ValueChanged<int?> onCategoryChanged;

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
                labelText: 'Cari menu',
                hintText: 'Nama atau kategori menu',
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
            SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: Row(
                children: [
                  _CategoryChip(
                    label: 'Semua',
                    value: null,
                    selectedCategoryId: selectedCategoryId,
                    onSelected: onCategoryChanged,
                  ),
                  for (final category in categories)
                    _CategoryChip(
                      label: category.value,
                      value: category.key,
                      selectedCategoryId: selectedCategoryId,
                      onSelected: onCategoryChanged,
                    ),
                ],
              ),
            ),
            const SizedBox(height: 10),
            Text(
              hasMore
                  ? '$loadedCount menu dimuat · masih ada menu lainnya'
                  : '$loadedCount menu ditampilkan',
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

class _CategoryChip extends StatelessWidget {
  const _CategoryChip({
    required this.label,
    required this.value,
    required this.selectedCategoryId,
    required this.onSelected,
  });

  final String label;
  final int? value;
  final int? selectedCategoryId;
  final ValueChanged<int?> onSelected;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: ChoiceChip(
        label: Text(label),
        selected: selectedCategoryId == value,
        onSelected: (_) => onSelected(value),
      ),
    );
  }
}

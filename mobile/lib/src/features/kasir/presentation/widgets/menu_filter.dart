import 'package:flutter/material.dart';

class MenuFilter extends StatelessWidget {
  const MenuFilter({
    required this.controller,
    required this.categories,
    required this.selectedCategory,
    required this.filteredCount,
    required this.totalCount,
    required this.onChanged,
    required this.onCategoryChanged,
    super.key,
  });

  final TextEditingController controller;
  final List<String> categories;
  final String selectedCategory;
  final int filteredCount;
  final int totalCount;
  final VoidCallback onChanged;
  final ValueChanged<String> onCategoryChanged;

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
                    value: 'semua',
                    selectedCategory: selectedCategory,
                    onSelected: onCategoryChanged,
                  ),
                  for (final category in categories)
                    _CategoryChip(
                      label: category,
                      value: category,
                      selectedCategory: selectedCategory,
                      onSelected: onCategoryChanged,
                    ),
                ],
              ),
            ),
            const SizedBox(height: 10),
            Text(
              '$filteredCount dari $totalCount menu',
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
    required this.selectedCategory,
    required this.onSelected,
  });

  final String label;
  final String value;
  final String selectedCategory;
  final ValueChanged<String> onSelected;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: ChoiceChip(
        label: Text(label),
        selected: selectedCategory == value,
        onSelected: (_) => onSelected(value),
      ),
    );
  }
}

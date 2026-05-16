import 'package:flutter/material.dart';

import '../utils/currency_input.dart';

class FieldUang extends StatelessWidget {
  const FieldUang({
    super.key,
    required this.controller,
    required this.labelText,
    this.enabled = true,
  });

  final TextEditingController controller;
  final String labelText;
  final bool enabled;

  @override
  Widget build(BuildContext context) {
    return TextField(
      controller: controller,
      keyboardType: TextInputType.number,
      inputFormatters: [FormatterInputUang()],
      enabled: enabled,
      decoration: InputDecoration(
        labelText: labelText,
        prefixText: 'Rp ',
        border: const OutlineInputBorder(),
      ),
    );
  }
}

import 'package:flutter/services.dart';
import 'package:intl/intl.dart';

final _formatAngkaIndonesia = NumberFormat.decimalPattern('id_ID');
final formatRupiah = NumberFormat.currency(
  locale: 'id_ID',
  symbol: 'Rp ',
  decimalDigits: 0,
);

String formatInputUang(int nilai) => _formatAngkaIndonesia.format(nilai);

int nilaiInputUang(String nilai) {
  return int.tryParse(nilai.replaceAll(RegExp(r'\D'), '')) ?? 0;
}

class FormatterInputUang extends TextInputFormatter {
  @override
  TextEditingValue formatEditUpdate(
    TextEditingValue oldValue,
    TextEditingValue newValue,
  ) {
    final digit = newValue.text.replaceAll(RegExp(r'\D'), '');

    if (digit.isEmpty) {
      return const TextEditingValue(
        text: '',
        selection: TextSelection.collapsed(offset: 0),
      );
    }

    final teks = formatInputUang(int.parse(digit));

    return TextEditingValue(
      text: teks,
      selection: TextSelection.collapsed(offset: teks.length),
    );
  }
}

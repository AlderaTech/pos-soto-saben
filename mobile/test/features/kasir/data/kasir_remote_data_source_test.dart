import 'package:flutter_test/flutter_test.dart';
import 'package:mobile/src/features/kasir/data/datasources/kasir_remote_data_source.dart';

void main() {
  group('tanggalWibDariApi', () {
    test('mengubah timestamp UTC dari API menjadi jam WIB', () {
      final tanggal = tanggalWibDariApi('2026-05-31T08:27:00.000000Z');

      expect(tanggal.year, 2026);
      expect(tanggal.month, 5);
      expect(tanggal.day, 31);
      expect(tanggal.hour, 15);
      expect(tanggal.minute, 27);
    });

    test(
      'mempertahankan timestamp tanpa timezone sebagai waktu lokal bisnis',
      () {
        final tanggal = tanggalWibDariApi('2026-05-31 15:27:00');

        expect(tanggal.hour, 15);
        expect(tanggal.minute, 27);
      },
    );
  });
}

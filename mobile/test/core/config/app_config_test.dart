import 'package:flutter_test/flutter_test.dart';
import 'package:mobile/src/core/config/app_config.dart';

void main() {
  group('normalisasiBaseUrlApi', () {
    test('menerima domain tanpa path api', () {
      expect(normalisasiBaseUrlApi('example.com'), 'https://example.com/api');
    });

    test('menerima domain dengan protocol dan path api', () {
      expect(
        normalisasiBaseUrlApi('https://example.com/api'),
        'https://example.com/api',
      );
    });

    test('menghapus trailing slash dan menambahkan api sekali saja', () {
      expect(
        normalisasiBaseUrlApi('http://localhost:8000/api/'),
        'http://localhost:8000/api',
      );
      expect(
        normalisasiBaseUrlApi('http://localhost:8000/'),
        'http://localhost:8000/api',
      );
    });
  });
}

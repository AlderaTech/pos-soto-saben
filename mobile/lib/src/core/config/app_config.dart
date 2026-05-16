import 'package:flutter_dotenv/flutter_dotenv.dart';

const asetLogo = 'assets/images/logo-soto-saben.png';

String get alamatApi {
  if (!dotenv.isInitialized) {
    return '';
  }

  return normalisasiBaseUrlApi(dotenv.maybeGet('API_BASE_URL', fallback: '')!);
}

String normalisasiBaseUrlApi(String nilai) {
  var baseUrl = nilai.trim();

  if (baseUrl.isEmpty) {
    return '';
  }

  if (!baseUrl.startsWith(RegExp(r'https?://'))) {
    baseUrl = 'http://$baseUrl';
  }

  baseUrl = baseUrl.replaceAll(RegExp(r'/+$'), '');

  final uri = Uri.parse(baseUrl);
  final path = uri.path.replaceAll(RegExp(r'/+$'), '');

  if (path == '/api' || path.endsWith('/api')) {
    return baseUrl;
  }

  return '$baseUrl/api';
}

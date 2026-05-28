import 'package:flutter_dotenv/flutter_dotenv.dart';

const asetLogo = 'assets/images/logo-soto-saben.png';
const _apiBaseUrl = String.fromEnvironment('API_BASE_URL');

String get alamatApi {
  if (_apiBaseUrl.trim().isNotEmpty) {
    return normalisasiBaseUrlApi(_apiBaseUrl);
  }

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
    baseUrl = '${_isLocalBaseUrl(baseUrl) ? 'http' : 'https'}://$baseUrl';
  }

  baseUrl = baseUrl.replaceAll(RegExp(r'/+$'), '');

  final uri = Uri.parse(baseUrl);
  final path = uri.path.replaceAll(RegExp(r'/+$'), '');

  if (path == '/api' || path.endsWith('/api')) {
    return baseUrl;
  }

  return '$baseUrl/api';
}

bool _isLocalBaseUrl(String value) {
  final host = value.split('/').first;
  return host.startsWith('localhost') ||
      host.startsWith('127.') ||
      RegExp(r'^\d{1,3}(\.\d{1,3}){3}(:\d+)?$').hasMatch(host);
}

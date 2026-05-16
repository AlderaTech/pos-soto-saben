import 'package:dio/dio.dart';

import '../config/app_config.dart';
import '../error/api_exception.dart';

class ApiClient {
  ApiClient({Dio? dio})
    : _dio =
          dio ??
          Dio(
            BaseOptions(
              baseUrl: alamatApi,
              headers: const {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
              },
              responseType: ResponseType.json,
            ),
          );

  final Dio _dio;

  Future<Map<String, dynamic>> getJson(String path, {String? token}) async {
    try {
      final response = await _dio.get<dynamic>(
        path,
        options: Options(headers: _headers(token)),
      );

      return _bacaRespons(response, 'Gagal memuat data.');
    } on DioException catch (error) {
      throw ApiException(_pesanDariDio(error, 'Gagal memuat data.'));
    }
  }

  Future<Map<String, dynamic>> postJson(
    String path, {
    Object? data,
    String? token,
    String pesanFallback = 'Permintaan gagal diproses.',
  }) async {
    try {
      final response = await _dio.post<dynamic>(
        path,
        data: data,
        options: Options(headers: _headers(token)),
      );

      return _bacaRespons(response, pesanFallback);
    } on DioException catch (error) {
      throw ApiException(_pesanDariDio(error, pesanFallback));
    }
  }

  Map<String, String> _headers(String? token) => {
    if (token != null) 'Authorization': 'Bearer $token',
  };

  Map<String, dynamic> _bacaRespons(
    Response<dynamic> response,
    String pesanFallback,
  ) {
    final data = response.data;

    if (data is Map<String, dynamic>) {
      return data;
    }

    if (data is Map) {
      return Map<String, dynamic>.from(data);
    }

    if ((response.statusCode ?? 500) >= 400) {
      throw ApiException(pesanFallback);
    }

    return <String, dynamic>{};
  }

  String _pesanDariDio(DioException error, String pesanFallback) {
    final data = error.response?.data;

    if (data is Map) {
      return _pesanDariRespons(Map<String, dynamic>.from(data), pesanFallback);
    }

    if (error.type == DioExceptionType.connectionError) {
      return 'Tidak dapat terhubung ke server.';
    }

    return pesanFallback;
  }

  String _pesanDariRespons(Map<String, dynamic> data, String pesanFallback) {
    final pesan = data['message'];
    if (pesan is String && pesan.isNotEmpty) {
      return pesan;
    }

    final errors = data['errors'];
    if (errors is Map) {
      for (final error in errors.values) {
        if (error is List && error.isNotEmpty) {
          return error.first.toString();
        }
        if (error is String && error.isNotEmpty) {
          return error;
        }
      }
    }

    if (errors != null) {
      return errors.toString();
    }

    return pesanFallback;
  }
}

import 'dart:convert';
import 'dart:typed_data';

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
              connectTimeout: const Duration(seconds: 15),
              receiveTimeout: const Duration(seconds: 30),
              sendTimeout: const Duration(seconds: 30),
              headers: const {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
              },
              responseType: ResponseType.json,
            ),
          );

  final Dio _dio;

  Future<Map<String, dynamic>> getJson(
    String path, {
    String? token,
    Map<String, dynamic>? queryParameters,
  }) async {
    try {
      final response = await _dio.get<dynamic>(
        path,
        queryParameters: queryParameters,
        options: Options(headers: _headers(token)),
      );

      return _bacaRespons(response, 'Gagal memuat data.');
    } on DioException catch (error) {
      throw ApiException(
        _pesanDariDio(error, 'Gagal memuat data.'),
        statusCode: error.response?.statusCode,
        code: _kodeDariDio(error),
        paymentId: _paymentIdDariDio(error),
      );
    }
  }

  Future<Uint8List> getBytes(
    String path, {
    String? token,
    String pesanFallback = 'Gagal mengunduh berkas.',
  }) async {
    try {
      final response = await _dio.get<List<int>>(
        path,
        options: Options(
          responseType: ResponseType.bytes,
          headers: {..._headers(token), 'Accept': 'application/pdf'},
        ),
      );
      final data = response.data;

      if (data == null || data.isEmpty) {
        throw ApiException('Server mengirim berkas kosong.');
      }

      return Uint8List.fromList(data);
    } on DioException catch (error) {
      throw ApiException(
        _pesanDariBerkas(error, pesanFallback),
        statusCode: error.response?.statusCode,
        code: _kodeDariDio(error),
        paymentId: _paymentIdDariDio(error),
      );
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
      throw ApiException(
        _pesanDariDio(error, pesanFallback),
        statusCode: error.response?.statusCode,
        code: _kodeDariDio(error),
        paymentId: _paymentIdDariDio(error),
      );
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

    if ((response.statusCode ?? 500) >= 400) {
      final message = data is Map
          ? _pesanDariRespons(Map<String, dynamic>.from(data), pesanFallback)
          : pesanFallback;
      throw ApiException(
        message,
        statusCode: response.statusCode,
        code: data is Map ? data['code']?.toString() : null,
        paymentId: data is Map ? int.tryParse('${data['payment_id']}') : null,
      );
    }

    if (data is Map<String, dynamic>) {
      return data;
    }

    if (data is Map) {
      return Map<String, dynamic>.from(data);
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

    if (error.type == DioExceptionType.connectionTimeout ||
        error.type == DioExceptionType.sendTimeout ||
        error.type == DioExceptionType.receiveTimeout) {
      return 'Permintaan memerlukan waktu terlalu lama. Coba lagi.';
    }

    return pesanFallback;
  }

  String? _kodeDariDio(DioException error) {
    final data = error.response?.data;
    if (data is Map && data['code'] != null) {
      return data['code'].toString();
    }
    return null;
  }

  int? _paymentIdDariDio(DioException error) {
    final data = error.response?.data;
    return data is Map ? int.tryParse('${data['payment_id']}') : null;
  }

  String _pesanDariBerkas(DioException error, String pesanFallback) {
    final data = error.response?.data;

    if (data is List<int>) {
      try {
        final json = jsonDecode(utf8.decode(data));
        if (json is Map) {
          return _pesanDariRespons(
            Map<String, dynamic>.from(json),
            pesanFallback,
          );
        }
      } on FormatException {
        // Binary error bodies do not contain an API message.
      }
    }

    return _pesanDariDio(error, pesanFallback);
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

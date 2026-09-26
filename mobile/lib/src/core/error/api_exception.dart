class ApiException implements Exception {
  ApiException(this.message, {this.statusCode, this.code, this.paymentId});

  final String message;
  final int? statusCode;
  final String? code;
  final int? paymentId;

  bool get definiteClientRejection =>
      statusCode != null && statusCode! >= 400 && statusCode! < 500;

  @override
  String toString() => message;
}

String pesanError(Object error) {
  if (error is ApiException) {
    return error.message;
  }

  return error.toString().replaceFirst('Exception: ', '');
}

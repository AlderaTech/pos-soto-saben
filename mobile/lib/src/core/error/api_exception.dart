class ApiException implements Exception {
  ApiException(this.message);

  final String message;

  @override
  String toString() => message;
}

String pesanError(Object error) {
  if (error is ApiException) {
    return error.message;
  }

  return error.toString().replaceFirst('Exception: ', '');
}

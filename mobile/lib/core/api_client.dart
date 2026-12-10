import 'dart:convert';
import 'dart:io';

import 'package:dio/dio.dart';

import 'config.dart';
import 'storage.dart';

/// Error returned by the API (or by the network layer), mapped from the
/// `{ "error": { code, message, fields, request_id } }` envelope.
class ApiException implements Exception {
  const ApiException({
    required this.code,
    required this.message,
    this.fields = const {},
    this.requestId,
    this.statusCode,
    this.retryAfterSeconds,
  });

  final String code;
  final String message;
  final Map<String, List<String>> fields;
  final String? requestId;
  final int? statusCode;
  final int? retryAfterSeconds;

  bool get isUnauthenticated => statusCode == 401 || code == 'unauthenticated';
  bool get isValidation => code == 'validation_failed';
  bool get isNetwork => code == 'network_error' || code == 'timeout';

  /// True when the server refused because KYC is not approved yet.
  bool get isKycRequired {
    if (code.toLowerCase().contains('kyc')) return true;
    if (fields.keys.any((k) => k.toLowerCase().contains('kyc'))) return true;
    return message.toLowerCase().contains('kyc');
  }

  /// First validation message for [field], if any.
  String? fieldError(String field) {
    final list = fields[field];
    return (list == null || list.isEmpty) ? null : list.first;
  }

  factory ApiException.fromDio(DioException e) {
    final response = e.response;
    final requestId = response?.headers.value('x-request-id');
    final status = response?.statusCode;

    switch (e.type) {
      case DioExceptionType.connectionTimeout:
      case DioExceptionType.sendTimeout:
      case DioExceptionType.receiveTimeout:
        return ApiException(
          code: 'timeout',
          message: 'The request took too long. Please try again.',
          requestId: requestId,
        );
      case DioExceptionType.connectionError:
        return const ApiException(
          code: 'network_error',
          message: "Can't reach TrivCash. Check your internet connection.",
        );
      case DioExceptionType.cancel:
        return const ApiException(code: 'cancelled', message: 'Request cancelled.');
      case DioExceptionType.badCertificate:
        return const ApiException(
          code: 'network_error',
          message: 'Secure connection failed. Please try again later.',
        );
      default:
        // badResponse, unknown and any newer Dio types fall through to body parsing.
        break;
    }

    if (response == null) {
      if (e.error is SocketException) {
        return const ApiException(
          code: 'network_error',
          message: "Can't reach TrivCash. Check your internet connection.",
        );
      }
      return ApiException(
        code: 'server_error',
        message: 'Something went wrong. Please try again.',
        requestId: requestId,
      );
    }

    final retryAfter = int.tryParse(response.headers.value('retry-after') ?? '');
    final body = _decodeBody(response.data);
    final error = body is Map ? body['error'] : null;

    if (error is Map) {
      final code = error['code']?.toString() ?? _codeForStatus(status);
      var message = error['message']?.toString() ?? _messageForStatus(status);
      if (code == 'rate_limited' && retryAfter != null) {
        message = '$message (try again in ${retryAfter}s)';
      }
      return ApiException(
        code: code,
        message: message,
        fields: _parseFields(error['fields']),
        requestId: error['request_id']?.toString() ?? requestId,
        statusCode: status,
        retryAfterSeconds: retryAfter,
      );
    }

    return ApiException(
      code: _codeForStatus(status),
      message: _messageForStatus(status),
      requestId: requestId,
      statusCode: status,
      retryAfterSeconds: retryAfter,
    );
  }

  static dynamic _decodeBody(dynamic data) {
    if (data is Map) return data;
    try {
      if (data is String && data.isNotEmpty) return jsonDecode(data);
      if (data is List<int> && data.isNotEmpty) {
        return jsonDecode(utf8.decode(data, allowMalformed: true));
      }
    } catch (_) {
      // Not JSON (e.g. an HTML error page from a proxy).
    }
    return null;
  }

  static Map<String, List<String>> _parseFields(dynamic raw) {
    if (raw is! Map) return const {};
    final out = <String, List<String>>{};
    raw.forEach((key, value) {
      if (value is List) {
        out[key.toString()] = value.map((v) => v.toString()).toList();
      } else if (value != null) {
        out[key.toString()] = [value.toString()];
      }
    });
    return out;
  }

  static String _codeForStatus(int? status) {
    switch (status) {
      case 401:
        return 'unauthenticated';
      case 403:
        return 'forbidden';
      case 404:
        return 'not_found';
      case 409:
        return 'conflict';
      case 422:
        return 'validation_failed';
      case 429:
        return 'rate_limited';
      case 503:
        return 'service_unavailable';
      default:
        return 'server_error';
    }
  }

  static String _messageForStatus(int? status) {
    switch (status) {
      case 401:
        return 'Please sign in to continue.';
      case 403:
        return "You don't have access to this.";
      case 404:
        return 'Not found.';
      case 409:
        return 'This conflicts with existing data.';
      case 422:
        return 'Please check the highlighted fields.';
      case 429:
        return 'Too many requests. Please slow down and try again shortly.';
      case 503:
        return 'This feature is temporarily unavailable.';
      default:
        return 'Something went wrong. Please try again.';
    }
  }

  @override
  String toString() => 'ApiException($code, $statusCode): $message'
      '${requestId == null ? '' : ' [request $requestId]'}';
}

/// Unwrapped success envelope `{ data, meta }`.
class ApiResponse {
  const ApiResponse({required this.data, required this.meta, this.requestId});

  final dynamic data;
  final Map<String, dynamic> meta;
  final String? requestId;

  Map<String, dynamic> get dataMap =>
      data is Map ? Map<String, dynamic>.from(data as Map) : <String, dynamic>{};

  List<dynamic> get dataList => data is List ? data as List : const [];
}

class ApiClient {
  ApiClient({
    required TokenStorage tokens,
    required void Function() onUnauthorized,
    Dio? dio,
  })  : _tokens = tokens,
        dio = dio ??
            Dio(
              BaseOptions(
                baseUrl: Env.apiBaseUrl,
                connectTimeout: Env.connectTimeout,
                receiveTimeout: Env.receiveTimeout,
                sendTimeout: Env.connectTimeout,
                headers: const {
                  'Accept': 'application/json',
                  'Content-Type': 'application/json',
                },
              ),
            ) {
    this.dio.interceptors.add(_BearerInterceptor(_tokens));
    this.dio.interceptors.add(_ErrorInterceptor(_tokens, onUnauthorized));
  }

  final Dio dio;
  final TokenStorage _tokens;

  String get baseUrl => dio.options.baseUrl;

  Future<ApiResponse> get(String path, {Map<String, dynamic>? query}) =>
      _send(() => dio.get<dynamic>(path, queryParameters: _clean(query)));

  Future<ApiResponse> post(String path, {Object? body}) =>
      _send(() => dio.post<dynamic>(path, data: body ?? const <String, dynamic>{}));

  Future<ApiResponse> put(String path, {Object? body}) =>
      _send(() => dio.put<dynamic>(path, data: body ?? const <String, dynamic>{}));

  Future<ApiResponse> delete(String path) =>
      _send(() => dio.delete<dynamic>(path));

  /// Downloads a binary resource (e.g. a trip PDF) with the bearer token.
  Future<List<int>> getBytes(String path, {String accept = 'application/pdf'}) async {
    try {
      final res = await dio.get<List<int>>(
        path,
        options: Options(
          responseType: ResponseType.bytes,
          headers: {'Accept': accept},
        ),
      );
      return res.data ?? const [];
    } on DioException catch (e) {
      throw _toApiException(e);
    }
  }

  Future<ApiResponse> _send(Future<Response<dynamic>> Function() request) async {
    try {
      final res = await request();
      final body = res.data;
      final requestId = res.headers.value('x-request-id');
      if (body is Map) {
        final meta = body['meta'];
        return ApiResponse(
          data: body.containsKey('data') ? body['data'] : body,
          meta: meta is Map ? Map<String, dynamic>.from(meta) : <String, dynamic>{},
          requestId: requestId,
        );
      }
      return ApiResponse(data: body, meta: const {}, requestId: requestId);
    } on DioException catch (e) {
      throw _toApiException(e);
    }
  }

  ApiException _toApiException(DioException e) {
    final err = e.error;
    if (err is ApiException) return err;
    return ApiException.fromDio(e);
  }

  static Map<String, dynamic>? _clean(Map<String, dynamic>? query) {
    if (query == null) return null;
    final out = <String, dynamic>{};
    query.forEach((key, value) {
      if (value == null) return;
      if (value is String && value.trim().isEmpty) return;
      out[key] = value;
    });
    return out;
  }
}

class _BearerInterceptor extends Interceptor {
  _BearerInterceptor(this._tokens);

  final TokenStorage _tokens;

  @override
  Future<void> onRequest(
    RequestOptions options,
    RequestInterceptorHandler handler,
  ) async {
    final token = await _tokens.readToken();
    if (token != null && token.isNotEmpty) {
      options.headers['Authorization'] = 'Bearer $token';
    }
    handler.next(options);
  }
}

class _ErrorInterceptor extends Interceptor {
  _ErrorInterceptor(this._tokens, this._onUnauthorized);

  final TokenStorage _tokens;
  final void Function() _onUnauthorized;

  @override
  Future<void> onError(DioException err, ErrorInterceptorHandler handler) async {
    final apiError = ApiException.fromDio(err);
    final sentToken = err.requestOptions.headers.containsKey('Authorization');
    if (apiError.statusCode == 401 && sentToken) {
      // Token missing/expired: drop it and let the auth state send the user to login.
      await _tokens.clear();
      _onUnauthorized();
    }
    handler.next(
      DioException(
        requestOptions: err.requestOptions,
        response: err.response,
        type: err.type,
        error: apiError,
        stackTrace: err.stackTrace,
        message: apiError.message,
      ),
    );
  }
}

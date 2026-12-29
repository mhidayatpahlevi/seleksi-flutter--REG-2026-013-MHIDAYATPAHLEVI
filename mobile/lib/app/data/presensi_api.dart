import 'package:flutter/foundation.dart';
import 'package:get/get.dart';

typedef Json = Map<String, dynamic>;

class ApiError implements Exception {
  final String message;
  final bool expired;
  const ApiError(this.message, {this.expired = false});
}

class PresensiApi {
  final _client = GetConnect(timeout: const Duration(seconds: 12));
  String? token;

  String get base {
    const configured = String.fromEnvironment('API_BASE_URL');
    if (configured.isNotEmpty) return configured;
    final android = !kIsWeb && defaultTargetPlatform == TargetPlatform.android;
    return 'http://${android ? '10.0.2.2' : '127.0.0.1'}:8000/api/v1';
  }

  Future<Json> call(String path, {Json? body}) async {
    final response = await _client.request<dynamic>(
      '$base/$path',
      body == null ? 'GET' : 'POST',
      body: body,
      headers: {
        'Accept': 'application/json',
        if (token != null) 'Authorization': 'Bearer $token',
      },
    );
    final data = response.body;
    if (response.statusCode == 204) return {};
    if (response.isOk && data is Json) return data;
    if (response.statusCode == 401) {
      final expired = path != 'login';
      throw ApiError(
        expired
            ? 'Sesi berakhir. Silakan masuk kembali.'
            : 'Email atau kata sandi salah.',
        expired: expired,
      );
    }
    if (response.statusCode == 429) {
      throw const ApiError('Terlalu banyak permintaan. Tunggu sebentar.');
    }
    if ([403, 409, 422].contains(response.statusCode) && data is Json) {
      throw ApiError(
        data['message']?.toString() ?? 'Periksa kembali data Anda.',
      );
    }
    throw const ApiError(
      'Tidak dapat menghubungi server. Periksa koneksi Anda.',
    );
  }
}

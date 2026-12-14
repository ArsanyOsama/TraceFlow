import 'dart:convert';
import 'dart:math';

import 'package:http/http.dart' as http;
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

class ApiFailure implements Exception {
  final String message;
  final bool uncertain;
  ApiFailure(this.message, {this.uncertain = false});
  @override
  String toString() => message;
}

class ApiClient {
  final FlutterSecureStorage storage;
  ApiClient({http.Client? client, FlutterSecureStorage? storage})
    : client = client ?? http.Client(),
      storage = storage ?? const FlutterSecureStorage();
  final String operations = const String.fromEnvironment(
    'OPS_URL',
    defaultValue: 'http://10.0.2.2:8000',
  );
  final String quality = const String.fromEnvironment(
    'QUALITY_URL',
    defaultValue: 'http://10.0.2.2:8001',
  );
  final http.Client client;
  String? token;
  String? userId;
  List<String> roles = [];
  bool mustChangePassword = false;
  bool get canStock =>
      roles.any((role) => ['operator', 'manager'].contains(role));
  bool get canQuality => roles.contains('quality');
  void rememberIdentity(Map<String, dynamic> user) {
    userId = user['id'] as String;
    roles = List<String>.from(user['roles'] as List);
    mustChangePassword = user['must_change_password'] == true;
  }

  static String requestId() {
    final random = Random.secure();
    final bytes = List<int>.generate(16, (_) => random.nextInt(256));
    bytes[6] = (bytes[6] & 15) | 64;
    bytes[8] = (bytes[8] & 63) | 128;
    final hex = bytes.map((b) => b.toRadixString(16).padLeft(2, '0')).join();
    return '${hex.substring(0, 8)}-${hex.substring(8, 12)}-${hex.substring(12, 16)}-${hex.substring(16, 20)}-${hex.substring(20)}';
  }

  Future<void> restore() async {
    token = await storage.read(key: 'token');
    if (token != null) rememberIdentity(await send('identity/me'));
  }

  Future<void> login(String email, String password) async {
    final result = await send(
      'identity/login',
      data: {'email': email, 'password': password},
    );
    token = result['token'] as String;
    rememberIdentity(Map<String, dynamic>.from(result['user'] as Map));
    await storage.write(key: 'token', value: token);
  }

  Future<void> logout() async {
    if (await storage.read(key: 'pending') != null) {
      throw ApiFailure(
        'Resolve the pending command before signing out.',
        uncertain: true,
      );
    }
    // Do not report logout success if server revocation is uncertain.
    await send('identity/logout', data: {});
    token = null;
    roles = [];
    userId = null;
    await storage.delete(key: 'token');
  }

  Future<Map<String, dynamic>> send(
    String path, {
    Map<String, dynamic>? data,
    bool toQuality = false,
  }) async {
    final url = Uri.parse('${toQuality ? quality : operations}/api/v1/$path');
    final headers = {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      if (token != null) 'Authorization': 'Bearer $token',
    };
    http.Response response;
    try {
      response =
          await (data == null
                  ? client.get(url, headers: headers)
                  : client.post(url, headers: headers, body: jsonEncode(data)))
              .timeout(const Duration(seconds: 12));
    } catch (_) {
      throw ApiFailure(
        'Network unavailable. No success assumed. Retry the original command.',
        uncertain: data != null,
      );
    }
    Map<String, dynamic> decoded;
    try {
      final value = jsonDecode(response.body);
      if (value is! Map<String, dynamic>)
        throw const FormatException('Expected object');
      decoded = value;
    } catch (_) {
      throw ApiFailure(
        'Invalid server response. No success assumed; preserve the original command.',
        uncertain: data != null,
      );
    }
    if (response.statusCode < 400 &&
        response.headers['x-traceflow-contract'] != '1') {
      throw ApiFailure(
        'Incompatible server contract. Reconcile before retrying.',
        uncertain: data != null,
      );
    }
    if (response.statusCode >= 400)
      throw ApiFailure(
        decoded['message']?.toString() ?? 'Request rejected',
        uncertain: response.statusCode >= 500 && data != null,
      );
    return decoded;
  }

  Future<Map<String, dynamic>> mutate(
    String path,
    Map<String, dynamic> fields, {
    bool toQuality = false,
  }) async {
    // Persist a single pending command before IO, including exact payload and destination.
    final old = await storage.read(key: 'pending');
    Map<String, dynamic> command;
    if (old != null) {
      command = jsonDecode(old) as Map<String, dynamic>;
      if (command['path'] != path ||
          command['quality'] != toQuality ||
          jsonEncode(command['fields']) != jsonEncode(fields)) {
        throw ApiFailure(
          'A pending command exists. Use Resume pending command before entering another mutation.',
          uncertain: true,
        );
      }
    } else {
      command = {
        'path': path,
        'quality': toQuality,
        'fields': fields,
        'request_id': requestId(),
        'actor': userId,
      };
      await storage.write(key: 'pending', value: jsonEncode(command));
    }
    return _execute(command);
  }

  Future<Map<String, dynamic>> resume() async {
    final pending = await storage.read(key: 'pending');
    if (pending == null) throw ApiFailure('No pending command.');
    return _execute(jsonDecode(pending) as Map<String, dynamic>);
  }

  Future<void> replacePassword(
    String current,
    String password,
    String confirmation,
  ) async {
    if (await storage.read(key: 'pending') != null)
      throw ApiFailure(
        'Resolve the pending command before changing password.',
        uncertain: true,
      );
    await send(
      'identity/password',
      data: {
        'current_password': current,
        'password': password,
        'password_confirmation': confirmation,
      },
    );
    token = null;
    userId = null;
    roles = [];
    mustChangePassword = false;
    await storage.delete(key: 'token');
  }

  Future<Map<String, dynamic>> _execute(Map<String, dynamic> command) async {
    if (command['actor'] != userId)
      throw ApiFailure(
        'This pending command belongs to another account. Sign in as the original operator.',
        uncertain: true,
      );
    try {
      final result = await send(
        command['path'] as String,
        toQuality: command['quality'] as bool,
        data: {
          ...command['fields'] as Map<String, dynamic>,
          'request_id': command['request_id'],
        },
      );
      await storage.delete(key: 'pending');
      return result;
    } on ApiFailure catch (e) {
      if (!e.uncertain) await storage.delete(key: 'pending');
      rethrow;
    }
  }
}

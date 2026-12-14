import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:traceflow_mobile/services/api_client.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  setUp(() => FlutterSecureStorage.setMockInitialValues({}));
  test('UUID command identifiers have correct version and unique values', () {
    final ids = List.generate(100, (_) => ApiClient.requestId());
    expect(ids.toSet().length, 100);
    expect(
      ids.every(
        (id) => RegExp(
          r'^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$',
        ).hasMatch(id),
      ),
      isTrue,
    );
  });
  test(
    'Uncertain retry preserves the exact mutation UUID and payload',
    () async {
      final requests = <String>[];
      var calls = 0;
      final api = ApiClient(
        client: MockClient((request) async {
          requests.add(request.body);
          calls++;
          expect(request.url.path, '/api/v1/receipts');
          if (calls == 1) throw http.ClientException('Synthetic lost response');
          return http.Response(
            jsonEncode({'id': 'confirmed'}),
            200,
            headers: {'x-traceflow-contract': '1'},
          );
        }),
      );
      await expectLater(
        api.mutate('receipts', {'qty': 1}),
        throwsA(
          isA<ApiFailure>().having((e) => e.uncertain, 'uncertain', true),
        ),
      );
      expect(await api.storage.read(key: 'pending'), isNotNull);
      await expectLater(
        api.mutate('receipts', {'qty': 2}),
        throwsA(isA<ApiFailure>()),
      );
      await api.resume();
      expect(requests.length, 2);
      expect(requests[0], requests[1]);
      expect(await api.storage.read(key: 'pending'), isNull);
      api.client.close();
    },
  );
  test('Malformed success response retains pending command', () async {
    final api = ApiClient(
      client: MockClient(
        (_) async => http.Response('<html>invalid</html>', 200),
      ),
    );
    await expectLater(
      api.mutate('receipts', {'qty': 1}),
      throwsA(isA<ApiFailure>().having((e) => e.uncertain, 'uncertain', true)),
    );
    expect(await api.storage.read(key: 'pending'), isNotNull);
    api.client.close();
  });
  test('Definitive validation rejection clears pending command', () async {
    final api = ApiClient(
      client: MockClient(
        (_) async => http.Response('{"message":"Rejected"}', 422),
      ),
    );
    await expectLater(
      api.mutate('receipts', {'qty': 0}),
      throwsA(isA<ApiFailure>().having((e) => e.uncertain, 'uncertain', false)),
    );
    expect(await api.storage.read(key: 'pending'), isNull);
    api.client.close();
  });
}

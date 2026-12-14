import 'package:flutter_test/flutter_test.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:traceflow_mobile/main.dart';

void main() {
  setUp(() => FlutterSecureStorage.setMockInitialValues({}));
  testWidgets('Unauthenticated operator sees the TraceFlow sign-in form', (
    tester,
  ) async {
    await tester.pumpWidget(const TraceFlowApp());
    await tester.pump();
    expect(find.text('Email'), findsOneWidget);
    expect(find.text('Password'), findsOneWidget);
    expect(find.text('Sign in'), findsOneWidget);
    expect(find.text('Resume pending command'), findsNothing);
  });
}

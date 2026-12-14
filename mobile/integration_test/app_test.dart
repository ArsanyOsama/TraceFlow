import 'dart:convert';
import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:integration_test/integration_test.dart';
import 'package:traceflow_mobile/main.dart' as app;
import 'package:traceflow_mobile/services/api_client.dart';

void main() {
 final binding=IntegrationTestWidgetsFlutterBinding.ensureInitialized();
 testWidgets('Physical Android login, known batch, receipt and new-batch lookup',(tester)async{
  Future<void> waitFor(Finder finder)async {
   for(var attempt=0;attempt<150;attempt++){
    await tester.pump(const Duration(milliseconds:200));
    if(finder.evaluate().isNotEmpty)return;
    await Future<void>.delayed(const Duration(milliseconds:100));
   }
   fail('Timed out waiting for '+finder.toString());
  }
  Future<void> choose(int index,String label)async {
   final dropdown=find.byType(DropdownButtonFormField<String>).at(index);
   await tester.ensureVisible(dropdown);await tester.tap(dropdown);await tester.pumpAndSettle();
   await tester.tap(find.text(label).last);await tester.pumpAndSettle();
  }
  Future<void> navigate(String label)async {
   await tester.tap(find.byTooltip('Open navigation menu'));await tester.pumpAndSettle();
   await tester.tap(find.text(label).last);await tester.pumpAndSettle();
  }
  final session=ApiClient();
  try {
   await session.restore();
   if(await session.storage.read(key:'pending')!=null)throw StateError('Resolve the existing pending test command before rerunning.');
   if(session.token!=null)await session.logout();
  } finally {session.client.close();}
  app.main();await tester.pumpAndSettle();
  await waitFor(find.text('Sign in'));
  await tester.enterText(find.byType(TextField).at(0),'manager@traceflow.test');
  await tester.enterText(find.byType(TextField).at(1),'TraceFlow-demo-2026!');
  await tester.tap(find.text('Sign in'));
  await waitFor(find.text('Internal batch UUID'));
  const baseline=String.fromEnvironment('TEST_BATCH_ID');
  await tester.enterText(find.byType(TextField).first,baseline);
  await tester.tap(find.text('Look up'));
  await waitFor(find.textContaining('TF-1042'));
  expect(find.textContaining('QUARANTINE'),findsOneWidget);
  expect(find.textContaining('HELD'),findsOneWidget);
  await navigate('Receive');
  await waitFor(find.byType(DropdownButtonFormField<String>).at(2));
  // Wait for real catalog HTTP responses before opening menus.
  for(var attempt=0;attempt<100;attempt++){
   await tester.pump(const Duration(milliseconds:200));
   final button=tester.widget<FilledButton>(find.widgetWithText(FilledButton,'Review command'));
   if(button.onPressed!=null)break;
   await Future<void>.delayed(const Duration(milliseconds:100));
  }
  await choose(0,'Valley Foods / Tomato sauce cartons');
  await choose(1,'Delta Foods Manufacturing');
  await choose(2,'A-01 / Dry storage / A-01');
  final lot='MOBILE-'+DateTime.now().millisecondsSinceEpoch.toString();
  await tester.enterText(find.byType(TextField).at(0),lot);
  await tester.enterText(find.byType(TextField).at(1),'2027-12-31');
  await tester.enterText(find.byType(TextField).at(2),'2');
  final review=find.text('Review command');await tester.ensureVisible(review);await tester.tap(review);await tester.pumpAndSettle();
  await tester.tap(find.text('Confirm'));await waitFor(find.textContaining('Confirmed:'));
  final confirmedWidget=find.byWidgetPredicate((widget)=>widget is SelectableText && (widget.data ?? '').startsWith('Confirmed:'));
  final text=tester.widget<SelectableText>(confirmedWidget).data!;
  final receipt=jsonDecode(text.substring('Confirmed: '.length))as Map<String,dynamic>;
  expect(receipt['qty'],2);expect(receipt['id'],isNotEmpty);
  await navigate('Batches');
  await tester.enterText(find.byType(TextField).first,receipt['id']as String);await tester.tap(find.text('Look up'));
  await waitFor(find.textContaining(lot));expect(find.textContaining('"qty": 2'),findsOneWidget);
  await tester.tap(find.byTooltip('Sign out'));
  await waitFor(find.text('Sign in'));
  await tester.enterText(find.byType(TextField).at(0),'quality@traceflow.test');
  await tester.enterText(find.byType(TextField).at(1),'TraceFlow-demo-2026!');
  await tester.tap(find.text('Sign in'));
  await waitFor(find.text('Internal batch UUID'));
  await navigate('Quality cases');
  await waitFor(find.textContaining('TF-1042'));
  expect(find.text('ACTIVE / hold ACTIVE'),findsOneWidget);
  binding.reportData={'status':'PASS','platform':'Physical Android 16 / arm64','checks':['login','TF-1042 held/quarantine lookup','named catalog pickers','confirmed receipt','new-batch lookup','Quality subsystem case lookup'],'receipt_batch':receipt['id'],'receipt_lot':lot,'qty':2,'method':'Automated Flutter integration test on actual phone; not human manual testing'};
  debugPrint('TRACEFLOW_DEVICE_RESULT '+jsonEncode(binding.reportData));
 });
}


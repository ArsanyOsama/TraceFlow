import 'dart:convert';

import 'package:material_ui/material_ui.dart';
import 'package:mobile_scanner/mobile_scanner.dart';

import '../services/api_client.dart';

class BatchLookup extends StatefulWidget {
  final ApiClient api;
  const BatchLookup({super.key, required this.api});
  @override
  State<BatchLookup> createState() => _BatchLookupState();
}

class _BatchLookupState extends State<BatchLookup> {
  final input = TextEditingController();
  String result = 'Scan the internal batch label or enter the batch UUID.';
  @override
  void dispose() {
    input.dispose();
    super.dispose();
  }

  Future<void> lookup() async {
    try {
      final stock = await widget.api.send('stock');
      final rows = (stock['data'] as List)
          .where((row) => row['batch_id'] == input.text.trim())
          .toList();
      if (mounted)
        setState(
          () => result = rows.isEmpty
              ? 'Batch not found.'
              : const JsonEncoder.withIndent('  ').convert(rows),
        );
    } catch (e) {
      if (mounted) setState(() => result = e.toString());
    }
  }

  Future<void> scan() async {
    final id = await Navigator.of(context)
        .push<String>(MaterialPageRoute(builder: (_) => const ScanScreen()));
    if (id != null && mounted) {
      input.text = id;
      await lookup();
    }
  }

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.all(20),
    child: Column(
      children: [
        TextField(
          controller: input,
          decoration: const InputDecoration(labelText: 'Internal batch UUID'),
        ),
        Row(
          children: [
            FilledButton(onPressed: lookup, child: const Text('Look up')),
            TextButton(onPressed: scan, child: const Text('Scan QR')),
          ],
        ),
        Expanded(child: SingleChildScrollView(child: SelectableText(result))),
      ],
    ),
  );
}

class ScanScreen extends StatefulWidget {
  const ScanScreen({super.key});
  @override
  State<ScanScreen> createState() => _ScanState();
}

class _ScanState extends State<ScanScreen> {
  final camera = MobileScannerController();
  bool found = false;
  @override
  void dispose() {
    camera.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Scan internal batch label')),
    body: MobileScanner(
      controller: camera,
      onDetect: (capture) {
        if (found) return;
        for (final barcode in capture.barcodes) {
          final value = barcode.rawValue;
          if (value != null && RegExp(r'^[0-9a-fA-F-]{36}$').hasMatch(value)) {
            found = true;
            Navigator.pop(context, value);
            break;
          }
        }
      },
    ),
  );
}

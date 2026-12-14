import 'dart:convert';

import 'package:material_ui/material_ui.dart';

import '../services/api_client.dart';

class CommandForm extends StatefulWidget {
  final ApiClient api;
  final String title, path;
  final List<String> fields;
  final bool quality;
  const CommandForm({
    super.key,
    required this.api,
    required this.title,
    required this.path,
    required this.fields,
    this.quality = false,
  });
  @override
  State<CommandForm> createState() => _CommandFormState();
}

class _CommandFormState extends State<CommandForm> {
  late final inputs = {
    for (final name in widget.fields) name: TextEditingController(),
  };
  final choices = <String, Map<String, String>>{};
  List<Map<String, dynamic>> records = [];
  String feedback = '';
  bool busy = false, loading = true;
  @override
  void initState() {
    super.initState();
    loadOptions();
  }

  @override
  void dispose() {
    for (final controller in inputs.values) controller.dispose();
    super.dispose();
  }

  Future<void> loadOptions() async {
    try {
      for (final table in ['products', 'partners', 'locations']) {
        final related = table == 'products'
            ? ['product_id']
            : table == 'partners'
            ? ['supplier_id']
            : ['location_id', 'from_location', 'to_location'];
        if (!widget.fields.any(related.contains)) continue;
        final response = await widget.api.send('catalog/' + table);
        final rows = (response['data'] as List)
            .cast<Map<String, dynamic>>()
            .where((row) => row['active'] != false);
        for (final name in related.where(widget.fields.contains)) {
          choices[name] = {
            for (final row in rows.where(
              (row) =>
                  name != 'supplier_id' ||
                  ['SUPPLIER', 'BOTH'].contains(row['role']),
            ))
              if (!(widget.quality && name == 'location_id') ||
                  row['kind'] == 'QUARANTINE')
                row['id'] as String:
                    row['name'].toString() +
                    (row['code'] == null ? '' : ' / ' + row['code'].toString()),
          };
        }
      }
      if (widget.fields.contains('batch_id')) {
        final response = await widget.api.send('stock');
        choices['batch_id'] = {
          for (final row in response['data'] as List)
            row['batch_id'] as String:
                row['lot'].toString() + ' / v' + row['version'].toString(),
        };
      }
      if (widget.fields.contains('id')) {
        final response = await widget.api.send(
          widget.quality ? 'cases' : 'dispatches',
          toQuality: widget.quality,
        );
        records = (response['data'] as List).cast<Map<String, dynamic>>();
        if (!widget.quality)
          records = records.where((row) => row['state'] == 'RESERVED').toList();
        else
          records = records.where((row) => row['state'] == 'ACTIVE').toList();
        choices['id'] = {
          for (final row in records)
            row['id'] as String:
                (widget.quality
                    ? row['reason'].toString()
                    : 'Dispatch ' + row['qty'].toString()) +
                ' / ' +
                row['id'].toString().substring(0, 8),
        };
      }
      if (widget.fields.contains('state'))
        choices['state'] = {
          'ACKNOWLEDGED': 'Acknowledged',
          'RESOLVED': 'Resolved',
        };
    } catch (error) {
      feedback = error.toString();
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  Future<void> selected(String name, String? value) async {
    if (value == null) return;
    setState(() => inputs[name]!.text = value);
    if (name == 'id') {
      final record = records.firstWhere((row) => row['id'] == value);
      inputs['expected_version']?.text = record['version'].toString();
      if (widget.quality) {
        try {
          final detail = await widget.api.send(
            'cases/' + value,
            toQuality: true,
          );
          final followups = (detail['followups'] as List)
              .cast<Map<String, dynamic>>();
          choices['followup_id'] = {
            for (final row in followups.where(
              (row) => row['state'] != 'RESOLVED',
            ))
              row['id'] as String:
                  'Recipient ' +
                  row['destination_id'].toString().substring(0, 8) +
                  ' / ' +
                  row['state'].toString(),
          };
          choices['allocation_id'] = {
            for (final row in followups)
              row['allocation_id'] as String:
                  'Shipment ' +
                  row['allocation_id'].toString().substring(0, 8) +
                  ' / ' +
                  row['shipped_snapshot'].toString() +
                  ' shipped',
          };
          inputs['followup_id']?.clear();
          inputs['allocation_id']?.clear();
        } catch (error) {
          feedback = error.toString();
        }
      }
    }
    if (name == 'batch_id' && inputs.containsKey('expected_version')) {
      try {
        final stock = await widget.api.send('stock');
        final row = (stock['data'] as List).firstWhere(
          (row) => row['batch_id'] == value,
        );
        inputs['expected_version']!.text = row['version'].toString();
      } catch (error) {
        feedback = error.toString();
      }
    }
    if (mounted) setState(() {});
  }

  Future<void> submit() async {
    if (inputs.values.any((controller) => controller.text.trim().isEmpty)) {
      setState(() => feedback = 'Complete all fields first.');
      return;
    }
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text('Confirm ' + widget.title.toLowerCase()),
        content: const Text(
          'The server will validate stock, permissions and versions. Confirm only after checking the selected records and quantity.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Cancel'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Confirm'),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;
    setState(() => busy = true);
    try {
      var path = widget.path;
      final data = <String, dynamic>{};
      for (final entry in inputs.entries) {
        if (entry.key == 'id') {
          path = path.replaceAll('{id}', entry.value.text.trim());
          continue;
        }
        data[entry.key] = ['qty', 'expected_version'].contains(entry.key)
            ? int.parse(entry.value.text)
            : entry.value.text.trim();
      }
      final result = await widget.api.mutate(
        path,
        data,
        toQuality: widget.quality,
      );
      if (mounted)
        setState(() => feedback = 'Confirmed: ' + jsonEncode(result));
      await loadOptions();
    } catch (error) {
      if (mounted) setState(() => feedback = error.toString());
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Widget field(String name) {
    final options = choices[name];
    if (options != null)
      return Padding(
        padding: const EdgeInsets.only(bottom: 12),
        child: DropdownButtonFormField<String>(
          initialValue: options.containsKey(inputs[name]!.text)
              ? inputs[name]!.text
              : null,
          isExpanded: true,
          decoration: InputDecoration(
            labelText: name.replaceAll('_', ' '),
            border: const OutlineInputBorder(),
          ),
          items: options.entries
              .map(
                (entry) => DropdownMenuItem(
                  value: entry.key,
                  child: Text(entry.value, overflow: TextOverflow.ellipsis),
                ),
              )
              .toList(),
          onChanged: busy ? null : (value) => selected(name, value),
        ),
      );
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: TextField(
        controller: inputs[name],
        decoration: InputDecoration(
          labelText: name.replaceAll('_', ' '),
          border: const OutlineInputBorder(),
          hintText: name.endsWith('date') ? 'YYYY-MM-DD' : null,
        ),
        keyboardType: ['qty', 'expected_version'].contains(name)
            ? TextInputType.number
            : TextInputType.text,
      ),
    );
  }

  @override
  Widget build(BuildContext context) => Card(
    child: Padding(
      padding: const EdgeInsets.all(20),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(widget.title, style: Theme.of(context).textTheme.titleLarge),
          const SizedBox(height: 12),
          if (loading) const LinearProgressIndicator(),
          for (final name in widget.fields) field(name),
          FilledButton(
            onPressed: busy || loading ? null : submit,
            child: Text(busy ? 'Awaiting confirmation...' : 'Review command'),
          ),
          if (feedback.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 12),
              child: SelectableText(feedback),
            ),
        ],
      ),
    ),
  );
}

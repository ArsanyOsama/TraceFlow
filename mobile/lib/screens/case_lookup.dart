import 'package:material_ui/material_ui.dart';

import '../services/api_client.dart';

class CaseLookup extends StatefulWidget {
  final ApiClient api;
  const CaseLookup({super.key, required this.api});
  @override
  State<CaseLookup> createState() => _CaseLookupState();
}

class _CaseLookupState extends State<CaseLookup> {
  List<Map<String, dynamic>> cases = [];
  String message = '', query = '';
  @override
  void initState() {
    super.initState();
    load();
  }

  Future<void> load() async {
    try {
      final response = await widget.api.send('cases', toQuality: true);
      if (mounted)
        setState(
          () => cases = (response['data'] as List).cast<Map<String, dynamic>>(),
        );
    } catch (error) {
      if (mounted) setState(() => message = error.toString());
    }
  }

  Future<void> detail(Map<String, dynamic> item) async {
    try {
      final response = await widget.api.send(
        'cases/' + item['id'].toString(),
        toQuality: true,
      );
      if (!mounted) return;
      await showDialog<void>(
        context: context,
        builder: (context) => AlertDialog(
          title: Text(item['reason'].toString()),
          content: SizedBox(
            width: 400,
            child: SingleChildScrollView(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisSize: MainAxisSize.min,
                children: [
                  SelectableText(
                    'Case: ' +
                        item['id'].toString() +
                        '\nBatch: ' +
                        item['batch_id'].toString() +
                        '\nState: ' +
                        item['state'].toString() +
                        '\nHold: ' +
                        item['hold_state'].toString(),
                  ),
                  const Divider(),
                  const Text('Historical recipient follow-up'),
                  for (final row in response['followups'] as List)
                    Padding(
                      padding: const EdgeInsets.symmetric(vertical: 8),
                      child: Text(
                        'Destination ' +
                            row['destination_id'].toString().substring(0, 8) +
                            ' / shipped ' +
                            row['shipped_snapshot'].toString() +
                            ' / ' +
                            row['state'].toString(),
                      ),
                    ),
                  const Text(
                    'Closing coordination does not release stock. Use the web workspace for final closure and release.',
                  ),
                ],
              ),
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: const Text('Close'),
            ),
          ],
        ),
      );
    } catch (error) {
      if (mounted) setState(() => message = error.toString());
    }
  }

  @override
  Widget build(BuildContext context) => RefreshIndicator(
    onRefresh: load,
    child: ListView(
      padding: const EdgeInsets.all(16),
      children: [
        TextField(
          decoration: const InputDecoration(
            labelText: 'Find a quality case',
            prefixIcon: Icon(Icons.search),
          ),
          onChanged: (value) => setState(() => query = value.toLowerCase()),
        ),
        if (message.isNotEmpty) Text(message),
        for (final item in cases.where(
          (item) => item.values.join(' ').toLowerCase().contains(query),
        ))
          Card(
            child: ListTile(
              leading: Icon(
                Icons.shield_outlined,
                color: item['state'] == 'BLOCKING'
                    ? const Color(0xffbd7e1c)
                    : const Color(0xff258f80),
              ),
              title: Text(item['reason'].toString()),
              subtitle: Text(
                item['state'].toString() +
                    ' / hold ' +
                    item['hold_state'].toString(),
              ),
              trailing: const Icon(Icons.chevron_right),
              onTap: () => detail(item),
            ),
          ),
        if (cases.isEmpty)
          const Padding(
            padding: EdgeInsets.all(24),
            child: Text(
              'No quality cases yet. Open a case in the web workspace.',
            ),
          ),
      ],
    ),
  );
}

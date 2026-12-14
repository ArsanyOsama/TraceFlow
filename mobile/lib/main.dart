import 'dart:convert';

import 'package:material_ui/material_ui.dart';

import 'services/api_client.dart';
import 'widgets/command_form.dart';
import 'screens/batch_lookup.dart';
import 'screens/case_lookup.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  runApp(const TraceFlowApp());
}

class TraceFlowApp extends StatelessWidget {
  const TraceFlowApp({super.key});
  @override
  Widget build(BuildContext context) => MaterialApp(
    title: 'TraceFlow',
    theme: ThemeData(
      colorScheme: ColorScheme.fromSeed(seedColor: const Color(0xff258f80)),
      scaffoldBackgroundColor: const Color(0xfff2f5f4),
      useMaterial3: true,
    ),
    home: const Workspace(),
  );
}

class Workspace extends StatefulWidget {
  const Workspace({super.key});
  @override
  State<Workspace> createState() => _WorkspaceState();
}

class _WorkspaceState extends State<Workspace> {
  final api = ApiClient();
  final email = TextEditingController(), password = TextEditingController();
  final currentPassword = TextEditingController(),
      newPassword = TextEditingController(),
      confirmation = TextEditingController();
  String message = '', page = 'Batches';
  bool busy = false;
  @override
  void initState() {
    super.initState();
    restore();
  }

  Future<void> restore() async {
    try {
      await api.restore();
    } catch (error) {
      message = error.toString();
    }
    if (mounted) setState(() {});
  }

  @override
  void dispose() {
    for (final c in [
      email,
      password,
      currentPassword,
      newPassword,
      confirmation,
    ])
      c.dispose();
    api.client.close();
    super.dispose();
  }

  Future<void> login() async {
    setState(() => busy = true);
    try {
      await api.login(email.text.trim(), password.text);
      password.clear();
      page = api.mustChangePassword ? 'Password' : 'Batches';
      message = '';
    } catch (error) {
      message = error.toString();
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Future<void> replacePassword() async {
    setState(() => busy = true);
    try {
      await api.replacePassword(
        currentPassword.text,
        newPassword.text,
        confirmation.text,
      );
      currentPassword.clear();
      newPassword.clear();
      confirmation.clear();
      message = 'Password replaced. Sign in again.';
    } catch (error) {
      message = error.toString();
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Widget forms(List<Widget> children) => ListView(
    key: ValueKey(page),
    padding: const EdgeInsets.all(12),
    children: children,
  );
  Widget content() {
    if (api.mustChangePassword || page == 'Password')
      return forms([
        const Padding(
          padding: EdgeInsets.all(12),
          child: Text(
            'Replace your password. Success revokes existing sessions; sign in again.',
          ),
        ),
        for (final entry in {
          'Current password': currentPassword,
          'New password (12+ characters)': newPassword,
          'Confirm new password': confirmation,
        }.entries)
          Padding(
            padding: const EdgeInsets.all(8),
            child: TextField(
              controller: entry.value,
              obscureText: true,
              decoration: InputDecoration(labelText: entry.key),
            ),
          ),
        FilledButton(
          onPressed: busy ? null : replacePassword,
          child: const Text('Replace password'),
        ),
      ]);
    if (page == 'Batches') return BatchLookup(api: api);
    if (page == 'Quality cases') return CaseLookup(api: api);
    if (page == 'Receive')
      return forms([
        CommandForm(
          api: api,
          title: 'Receive batch',
          path: 'receipts',
          fields: const [
            'product_id',
            'supplier_id',
            'supplier_lot',
            'expiry_date',
            'location_id',
            'qty',
          ],
        ),
      ]);
    if (page == 'Transfer')
      return forms([
        CommandForm(
          api: api,
          title: 'Transfer available stock',
          path: 'transfers',
          fields: const [
            'batch_id',
            'expected_version',
            'from_location',
            'to_location',
            'qty',
          ],
        ),
      ]);
    if (page == 'Dispatch')
      return forms([
        CommandForm(
          api: api,
          title: 'Confirm reserved dispatch',
          path: 'dispatches/{id}/confirm',
          fields: const ['id', 'expected_version'],
        ),
      ]);
    return forms([
      CommandForm(
        key: const ValueKey('followup'),
        api: api,
        title: 'Recipient follow-up',
        path: 'cases/{id}/followup',
        quality: true,
        fields: const [
          'id',
          'expected_version',
          'followup_id',
          'state',
          'evidence',
        ],
      ),
      CommandForm(
        key: const ValueKey('return'),
        api: api,
        title: 'Verified quarantine return',
        path: 'cases/{id}/returned',
        quality: true,
        fields: const ['id', 'allocation_id', 'location_id', 'qty'],
      ),
    ]);
  }

  @override
  Widget build(BuildContext context) {
    if (api.token == null)
      return Scaffold(
        appBar: AppBar(title: const Text('TraceFlow')),
        body: SingleChildScrollView(
          padding: const EdgeInsets.all(24),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(
                'Every batch. Every movement. Accounted for.',
                style: Theme.of(context).textTheme.headlineSmall,
              ),
              const SizedBox(height: 24),
              TextField(
                controller: email,
                keyboardType: TextInputType.emailAddress,
                decoration: const InputDecoration(labelText: 'Email'),
              ),
              TextField(
                controller: password,
                obscureText: true,
                decoration: const InputDecoration(labelText: 'Password'),
              ),
              const SizedBox(height: 16),
              FilledButton(
                onPressed: busy ? null : login,
                child: Text(busy ? 'Signing in...' : 'Sign in'),
              ),
              if (message.isNotEmpty)
                Padding(
                  padding: const EdgeInsets.only(top: 16),
                  child: Text(message),
                ),
            ],
          ),
        ),
      );
    final pages = [
      'Batches',
      if (api.canStock) ...['Receive', 'Transfer', 'Dispatch'],
      if (api.canQuality) ...['Quality cases', 'Recovery'],
      'Password',
    ];
    return Scaffold(
      appBar: AppBar(
        title: Text('TraceFlow / ' + page),
        actions: [
          IconButton(
            tooltip: 'Resume pending command',
            icon: const Icon(Icons.sync),
            onPressed: () async {
              try {
                final result = await api.resume();
                message = 'Confirmed: ' + jsonEncode(result);
              } catch (error) {
                message = error.toString();
              }
              if (mounted) setState(() {});
            },
          ),
          IconButton(
            tooltip: 'Sign out',
            icon: const Icon(Icons.logout),
            onPressed: () async {
              try {
                await api.logout();
                message = '';
                page = 'Batches';
              } catch (error) {
                message = error.toString();
              }
              if (mounted) setState(() {});
            },
          ),
        ],
      ),
      drawer: Drawer(
        child: SafeArea(
          child: ListView(
            children: [
              const DrawerHeader(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'TraceFlow',
                      style: TextStyle(
                        fontSize: 30,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    Text('Warehouse companion'),
                  ],
                ),
              ),
              for (final item in pages)
                ListTile(
                  title: Text(item),
                  selected: item == page,
                  onTap: () {
                    Navigator.pop(context);
                    setState(() {
                      page = item;
                      message = '';
                    });
                  },
                ),
            ],
          ),
        ),
      ),
      body: Column(
        children: [
          if (message.isNotEmpty)
            Padding(
              padding: const EdgeInsets.all(12),
              child: SelectableText(message),
            ),
          Expanded(child: content()),
        ],
      ),
    );
  }
}

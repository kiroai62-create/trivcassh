import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';

import '../../core/config.dart';
import '../../core/format.dart';
import '../../core/launch.dart';
import '../../models/tool.dart';
import '../../models/user.dart';
import '../../state/app_state.dart';
import '../../state/auth_state.dart';
import '../../state/providers.dart';
import '../../theme.dart';
import '../../widgets/app_card.dart';
import '../../widgets/async_views.dart';
import '../../widgets/city_field.dart';
import '../../widgets/deal_widgets.dart';
import '../../widgets/dialogs.dart';
import 'calculators.dart';
import 'tool_card.dart';
import 'tool_form.dart';

/// Renders the interactive part of a tool according to its `kind`.
class ToolKindView extends StatelessWidget {
  const ToolKindView({super.key, required this.tool});

  final Tool tool;

  @override
  Widget build(BuildContext context) {
    switch (tool.kind) {
      case ToolKind.partner:
        return PartnerToolView(tool: tool);
      case ToolKind.search:
      case ToolKind.packages:
        return SearchToolView(tool: tool);
      case ToolKind.calculator:
        return CalculatorView(tool: tool);
      case ToolKind.data:
        return DataToolView(tool: tool);
      case ToolKind.alerts:
        return AlertsToolView(tool: tool);
      case ToolKind.concierge:
        return ConciergeToolView(tool: tool);
      case ToolKind.planner:
        return ToolActionCard(
          icon: Icons.auto_awesome,
          message: 'Get a free day-by-day itinerary with estimated costs and partner options.',
          label: 'Open the AI trip planner',
          onPressed: () => context.go('/planner'),
        );
      case ToolKind.organizer:
        return ToolActionCard(
          icon: Icons.folder_copy_rounded,
          message: 'Keep bookings, PNRs and document references for each trip in one place. '
              'Sign in to save trips.',
          label: 'Open my trips',
          onPressed: () => context.go('/trips'),
        );
      case ToolKind.photo:
        return ToolActionCard(
          icon: Icons.photo_camera_rounded,
          message: 'The photo tool runs in your browser. Your photo is processed on your device '
              'and is never uploaded to TrivCash.',
          label: 'Open photo tool in browser',
          external: true,
          onPressed: () => openExternal(context, webUrlFor(tool)),
        );
      default:
        if (tool.fields.isNotEmpty) return PartnerToolView(tool: tool);
        return ToolActionCard(
          icon: Icons.open_in_new_rounded,
          message: 'This tool is available on the TrivCash website.',
          label: 'Open in browser',
          external: true,
          onPressed: () => openExternal(context, webUrlFor(tool)),
        );
    }
  }
}

String webUrlFor(Tool tool) => tool.webUrl ?? '${Env.websiteUrl}/tools/${Uri.encodeComponent(tool.slug)}';

/// Card with a short explanation and one button.
class ToolActionCard extends StatelessWidget {
  const ToolActionCard({
    super.key,
    required this.icon,
    required this.message,
    required this.label,
    required this.onPressed,
    this.external = false,
  });

  final IconData icon;
  final String message;
  final String label;
  final VoidCallback onPressed;
  final bool external;

  @override
  Widget build(BuildContext context) {
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(icon, color: AppColors.primary),
              const SizedBox(width: 12),
              Expanded(child: Text(message)),
            ],
          ),
          const SizedBox(height: 14),
          FilledButton.icon(
            onPressed: onPressed,
            icon: Icon(external ? Icons.open_in_new_rounded : Icons.arrow_forward_rounded),
            label: Text(label),
          ),
        ],
      ),
    );
  }
}

/// Partner links + sponsored listings returned by `POST /tools/{slug}/partners`.
class ToolPartnersList extends StatelessWidget {
  const ToolPartnersList({super.key, required this.result});

  final ToolPartners result;

  @override
  Widget build(BuildContext context) {
    if (result.isEmpty) {
      return const Padding(
        padding: EdgeInsets.symmetric(vertical: 16),
        child: Text(
          'No partner links for this yet. Try the official sources below.',
          style: TextStyle(color: AppColors.muted),
        ),
      );
    }
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (result.partners.isNotEmpty) ...[
          const SectionHeader('Check on partner and official sites', padding: EdgeInsets.fromLTRB(0, 20, 0, 8)),
          for (final p in result.partners) ...[
            PartnerTile(partner: p),
            const SizedBox(height: 10),
          ],
        ],
        if (result.sponsored.isNotEmpty) ...[
          const SectionHeader('Sponsored', padding: EdgeInsets.fromLTRB(0, 16, 0, 8)),
          for (final s in result.sponsored) ...[
            SponsoredCard(listing: s),
            const SizedBox(height: 12),
          ],
        ],
        const Text(
          'Links open in your browser. Prices and availability are set by the partner.',
          style: TextStyle(fontSize: 12, color: AppColors.muted),
        ),
      ],
    );
  }
}

/// `partner` tools: form → `POST /tools/{slug}/partners`.
class PartnerToolView extends ConsumerStatefulWidget {
  const PartnerToolView({super.key, required this.tool, this.submitLabel = 'Show partner links'});

  final Tool tool;
  final String submitLabel;

  @override
  ConsumerState<PartnerToolView> createState() => _PartnerToolViewState();
}

class _PartnerToolViewState extends ConsumerState<PartnerToolView> {
  ToolPartners? _result;
  Object? _error;

  Future<void> _submit(Map<String, String> values) async {
    setState(() => _error = null);
    try {
      final result = await ref
          .read(toolsRepositoryProvider)
          .partners(widget.tool.slug, toolVars(widget.tool.fields, values));
      if (!mounted) return;
      setState(() => _result = result);
    } catch (e) {
      if (!mounted) return;
      setState(() => _error = e);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        AppCard(
          child: ToolForm(
            fields: widget.tool.fields,
            submitLabel: widget.submitLabel,
            submitIcon: Icons.travel_explore_rounded,
            error: _error,
            onSubmit: _submit,
          ),
        ),
        if (_error != null) ErrorView(error: _error!, compact: true),
        if (_result != null) ToolPartnersList(result: _result!),
      ],
    );
  }
}

/// Fallback fields when a search tool defines none.
List<ToolField> defaultSearchFields(String category) {
  final needsOrigin = const ['flights', 'trains', 'bus', 'buses', 'cabs'].contains(category);
  final isStay = const ['hotels', 'stays', 'homestays'].contains(category);
  return [
    if (needsOrigin) const ToolField(key: 'origin', label: 'From', type: 'city', required: true),
    ToolField(key: 'destination', label: needsOrigin ? 'To' : 'Destination', type: 'city', required: true),
    ToolField(key: 'depart_date', label: isStay ? 'Check-in' : 'Date', type: 'date'),
    if (isStay) const ToolField(key: 'return_date', label: 'Check-out', type: 'date'),
    const ToolField(key: 'travellers', label: 'Travellers', type: 'number', min: 1, max: 20),
    if (isStay) const ToolField(key: 'rooms', label: 'Rooms', type: 'number', min: 1, max: 10),
  ];
}

/// `search` / `packages` tools: form → existing search results screen.
class SearchToolView extends StatelessWidget {
  const SearchToolView({super.key, required this.tool});

  final Tool tool;

  String get _category =>
      tool.searchCategory ?? (tool.kind == ToolKind.packages ? 'packages' : 'flights');

  @override
  Widget build(BuildContext context) {
    final fields = tool.fields.isEmpty ? defaultSearchFields(_category) : tool.fields;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        AppCard(
          child: ToolForm(
            fields: fields,
            submitLabel: tool.kind == ToolKind.packages ? 'Find packages' : 'Compare prices',
            submitIcon: Icons.search_rounded,
            onSubmit: (values) async {
              final params = toolSearchParams(_category, values);
              final query = Uri(queryParameters: params.toQuery()).query;
              context.push('/search/results?$query');
            },
          ),
        ),
        if (!tool.liveReady) ...[
          const SizedBox(height: 10),
          const Text(
            'Live prices appear when a partner price feed is connected. Until then you get '
            'pre-filled links to compare on partner sites.',
            style: TextStyle(fontSize: 12, color: AppColors.muted),
          ),
        ],
      ],
    );
  }
}

/// Readable text for one value in a data entry.
String dataValueText(dynamic v) {
  if (v == null) return '—';
  if (v is bool) return v ? 'Yes' : 'No';
  if (v is List) return v.map(dataValueText).join(', ');
  if (v is Map) return v.entries.map((e) => '${e.key}: ${dataValueText(e.value)}').join(', ');
  final s = v.toString();
  return s.isEmpty ? '—' : s;
}

/// `data` tools: filters → `GET /tools/{slug}/data`.
class DataToolView extends ConsumerStatefulWidget {
  const DataToolView({super.key, required this.tool});

  final Tool tool;

  @override
  ConsumerState<DataToolView> createState() => _DataToolViewState();
}

class _DataToolViewState extends ConsumerState<DataToolView> {
  ToolDataResult? _data;
  Object? _error;
  bool _loading = false;
  Map<String, String> _lastValues = const {};

  ToolPartners? _partners;
  Object? _partnersError;
  bool _partnersLoading = false;

  @override
  void initState() {
    super.initState();
    // Load everything up front when no filter is mandatory.
    if (!widget.tool.fields.any((f) => f.required)) {
      _loading = true;
      _fetch(const {});
    }
  }

  Future<void> _load(Map<String, String> values) {
    setState(() {
      _loading = true;
      _error = null;
      _lastValues = values;
    });
    return _fetch(values);
  }

  Future<void> _fetch(Map<String, String> values) async {
    try {
      final data = await ref
          .read(toolsRepositoryProvider)
          .data(widget.tool.slug, toolVars(widget.tool.fields, values));
      if (!mounted) return;
      setState(() {
        _data = data;
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e;
        _loading = false;
      });
    }
  }

  Future<void> _loadPartners() async {
    setState(() {
      _partnersLoading = true;
      _partnersError = null;
    });
    try {
      final result = await ref
          .read(toolsRepositoryProvider)
          .partners(widget.tool.slug, toolVars(widget.tool.fields, _lastValues));
      if (!mounted) return;
      setState(() {
        _partners = result;
        _partnersLoading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _partnersError = e;
        _partnersLoading = false;
      });
    }
  }

  Map<String, String> _labels() {
    final out = <String, String>{};
    for (final f in [...widget.tool.fields, ...widget.tool.dataFields, ...?_data?.fields]) {
      out[f.key] = f.label;
    }
    return out;
  }

  @override
  Widget build(BuildContext context) {
    final tool = widget.tool;
    final children = <Widget>[];

    if (tool.fields.isNotEmpty) {
      children.add(AppCard(
        child: ToolForm(
          fields: tool.fields,
          submitLabel: 'Check',
          submitIcon: Icons.fact_check_rounded,
          error: _error,
          onSubmit: _load,
        ),
      ));
    }

    if (_loading) {
      children.add(const Padding(padding: EdgeInsets.all(16), child: LoadingView()));
    } else if (_error != null) {
      children.add(ErrorView(error: _error!, compact: true, onRetry: () => _load(_lastValues)));
    } else if (_data != null) {
      children.add(_entries(_data!));
    }

    if (tool.partnerCategory != null && (_data != null || tool.fields.isEmpty)) {
      children.add(const SizedBox(height: 12));
      children.add(OutlinedButton.icon(
        onPressed: _partnersLoading ? null : _loadPartners,
        icon: const Icon(Icons.travel_explore_rounded),
        label: Text(_partnersLoading ? 'Loading partner links…' : 'Show partner links'),
      ));
      if (_partnersError != null) children.add(ErrorView(error: _partnersError!, compact: true));
      if (_partners != null) children.add(ToolPartnersList(result: _partners!));
    }

    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: children);
  }

  Widget _entries(ToolDataResult data) {
    if (data.entries.isEmpty) {
      final sources = widget.tool.officialSources;
      return Padding(
        padding: const EdgeInsets.only(top: 12),
        child: AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const EmptyView(
                icon: Icons.fact_check_outlined,
                title: 'No verified entries yet',
                message: 'We only show rules our team has checked. Please confirm on the official sites.',
              ),
              for (final s in sources)
                TextButton.icon(
                  onPressed: () => openExternal(context, s.url),
                  icon: const Icon(Icons.open_in_new_rounded, size: 18),
                  label: Text(s.label),
                ),
            ],
          ),
        ),
      );
    }
    final labels = _labels();
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        SectionHeader(
          '${data.entries.length} verified ${data.entries.length == 1 ? 'entry' : 'entries'}',
          padding: const EdgeInsets.fromLTRB(0, 20, 0, 8),
        ),
        for (final entry in data.entries) ...[
          _DataEntryCard(entry: entry, labels: labels),
          const SizedBox(height: 12),
        ],
      ],
    );
  }
}

class _DataEntryCard extends StatelessWidget {
  const _DataEntryCard({required this.entry, required this.labels});

  final ToolDataEntry entry;
  final Map<String, String> labels;

  @override
  Widget build(BuildContext context) {
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (entry.title.isNotEmpty) Text(entry.title, style: Theme.of(context).textTheme.titleSmall),
          for (final e in entry.data.entries)
            Padding(
              padding: const EdgeInsets.only(top: 8),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    flex: 2,
                    child: Text(
                      labels[e.key] ?? Fmt.titleCase(e.key),
                      style: const TextStyle(fontSize: 13, color: AppColors.muted),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(flex: 3, child: Text(dataValueText(e.value), style: const TextStyle(fontSize: 13))),
                ],
              ),
            ),
          const SizedBox(height: 10),
          Row(
            children: [
              const Icon(Icons.verified_outlined, size: 16, color: AppColors.success),
              const SizedBox(width: 4),
              Expanded(
                child: Text(
                  entry.verifiedAt == null ? 'Verified by our team' : 'Verified ${Fmt.date(entry.verifiedAt)}',
                  style: const TextStyle(fontSize: 12, color: AppColors.muted),
                ),
              ),
              if (entry.sourceUrl != null)
                TextButton.icon(
                  onPressed: () => openExternal(context, entry.sourceUrl),
                  icon: const Icon(Icons.open_in_new_rounded, size: 16),
                  label: const Text('Source'),
                ),
            ],
          ),
        ],
      ),
    );
  }
}

/// `alerts` tool: the user's flight price-drop alerts.
class AlertsToolView extends ConsumerWidget {
  const AlertsToolView({super.key, required this.tool});

  final Tool tool;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final auth = ref.watch(authProvider);
    final signedIn = auth.isAuthenticated;
    final children = <Widget>[];

    if (!tool.liveReady) {
      children.add(const DisclaimerBox('Price checks start when a fare data source is connected.'));
      children.add(const SizedBox(height: 12));
      children.add(PartnerToolView(tool: tool, submitLabel: 'Check fares on partner sites'));
    } else if (!signedIn) {
      children.add(AppCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const Row(
              children: [
                Icon(Icons.lock_outline_rounded, color: AppColors.primary),
                SizedBox(width: 12),
                Expanded(child: Text('Sign in to create price-drop alerts and get notified when fares fall.')),
              ],
            ),
            const SizedBox(height: 14),
            FilledButton(
              onPressed: () => context.push('/login?from=${Uri.encodeComponent(toolLocation(tool.slug))}'),
              child: const Text('Sign in'),
            ),
          ],
        ),
      ));
    } else {
      children.add(const AppCard(child: _AlertForm()));
    }

    if (signedIn) {
      children.add(const SectionHeader('Your alerts', padding: EdgeInsets.fromLTRB(0, 20, 0, 8)));
      children.add(const _AlertsList());
    }

    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: children);
  }
}

class _AlertsList extends ConsumerWidget {
  const _AlertsList();

  Future<void> _delete(BuildContext context, WidgetRef ref, PriceAlert alert) async {
    final ok = await confirmDialog(
      context,
      title: 'Delete this alert?',
      message: '${alert.origin} → ${alert.destination}',
      confirmLabel: 'Delete',
      destructive: true,
    );
    if (!ok || !context.mounted) return;
    try {
      await ref.read(toolsRepositoryProvider).deletePriceAlert(alert.id);
      if (!context.mounted) return;
      ref.invalidate(priceAlertsProvider);
      showSnack(context, 'Alert deleted');
    } catch (e) {
      if (context.mounted) showErrorSnack(context, e);
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final value = ref.watch(priceAlertsProvider);
    return value.when(
      loading: () => const Padding(padding: EdgeInsets.all(16), child: LoadingView()),
      error: (e, _) => ErrorView(error: e, compact: true, onRetry: () => ref.invalidate(priceAlertsProvider)),
      data: (alerts) {
        if (alerts.isEmpty) {
          return const Text('No alerts yet.', style: TextStyle(color: AppColors.muted));
        }
        return Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            for (final a in alerts) ...[
              AppCard(
                padding: const EdgeInsets.fromLTRB(16, 12, 4, 12),
                child: Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('${a.origin} → ${a.destination}', style: Theme.of(context).textTheme.titleSmall),
                          const SizedBox(height: 2),
                          Text(
                            '${_monthLabel(a.departMonth)} · alert below ${Fmt.money(a.targetPrice, currency: a.currency)}',
                            style: const TextStyle(fontSize: 13, color: AppColors.muted),
                          ),
                          if (a.lastPrice != null)
                            Text(
                              'Last seen ${Fmt.money(a.lastPrice, currency: a.currency)}'
                              '${a.lastCheckedAt == null ? '' : ' · ${Fmt.relative(a.lastCheckedAt)}'}',
                              style: const TextStyle(fontSize: 12, color: AppColors.muted),
                            ),
                          const SizedBox(height: 6),
                          Pill(
                            label: a.isActive ? 'Active' : 'Paused',
                            color: a.isActive ? AppColors.success : AppColors.muted,
                          ),
                        ],
                      ),
                    ),
                    IconButton(
                      tooltip: 'Delete alert',
                      icon: const Icon(Icons.delete_outline_rounded, color: AppColors.danger),
                      onPressed: () => _delete(context, ref, a),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 10),
            ],
          ],
        );
      },
    );
  }
}

String _monthLabel(String yyyyMm) {
  final d = DateTime.tryParse('$yyyyMm-01');
  return d == null ? yyyyMm : DateFormat('MMM yyyy').format(d);
}

class _AlertForm extends ConsumerStatefulWidget {
  const _AlertForm();

  @override
  ConsumerState<_AlertForm> createState() => _AlertFormState();
}

class _AlertFormState extends ConsumerState<_AlertForm> {
  final _formKey = GlobalKey<FormState>();
  final _origin = TextEditingController();
  final _destination = TextEditingController();
  final _price = TextEditingController();
  late final List<String> _months;
  late String _month;
  bool _busy = false;
  Object? _error;

  @override
  void initState() {
    super.initState();
    final now = DateTime.now();
    _months = [
      for (var i = 0; i < 12; i++) DateFormat('yyyy-MM').format(DateTime(now.year, now.month + i)),
    ];
    _month = _months.first;
  }

  @override
  void dispose() {
    _origin.dispose();
    _destination.dispose();
    _price.dispose();
    super.dispose();
  }

  Future<void> _create() async {
    FocusScope.of(context).unfocus();
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref.read(toolsRepositoryProvider).createPriceAlert(
            origin: _origin.text.trim(),
            destination: _destination.text.trim(),
            departMonth: _month,
            targetPrice: double.parse(_price.text.replaceAll(',', '').trim()),
          );
      if (!mounted) return;
      ref.invalidate(priceAlertsProvider);
      _origin.clear();
      _destination.clear();
      _price.clear();
      setState(() => _busy = false);
      showSnack(context, "Alert created. We'll notify you when the fare drops.");
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _busy = false;
        _error = e;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Form(
      key: _formKey,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text('New price alert', style: Theme.of(context).textTheme.titleSmall),
          const SizedBox(height: 12),
          CityField(controller: _origin, label: 'From', icon: Icons.flight_takeoff_rounded, required: true),
          const SizedBox(height: 12),
          CityField(controller: _destination, label: 'To', icon: Icons.flight_land_rounded, required: true),
          const SizedBox(height: 12),
          InputDecorator(
            decoration: const InputDecoration(
              labelText: 'Travel month',
              prefixIcon: Icon(Icons.calendar_month_outlined),
              contentPadding: EdgeInsets.symmetric(horizontal: 16, vertical: 6),
            ),
            child: DropdownButtonHideUnderline(
              child: DropdownButton<String>(
                value: _month,
                isExpanded: true,
                borderRadius: BorderRadius.circular(14),
                items: [
                  for (final m in _months) DropdownMenuItem(value: m, child: Text(_monthLabel(m))),
                ],
                onChanged: (v) {
                  if (v != null) setState(() => _month = v);
                },
              ),
            ),
          ),
          const SizedBox(height: 12),
          TextFormField(
            controller: _price,
            keyboardType: const TextInputType.numberWithOptions(decimal: true),
            inputFormatters: [FilteringTextInputFormatter.allow(RegExp(r'[0-9.,]'))],
            decoration: const InputDecoration(
              labelText: 'Alert me below (₹)',
              prefixIcon: Icon(Icons.currency_rupee_rounded),
            ),
            validator: (v) {
              final n = double.tryParse((v ?? '').replaceAll(',', '').trim());
              if (n == null || n <= 0) return 'Enter a target price';
              return null;
            },
          ),
          const SizedBox(height: 14),
          FilledButton.icon(
            onPressed: _busy ? null : _create,
            icon: const Icon(Icons.notifications_active_outlined),
            label: Text(_busy ? 'Creating…' : 'Create alert'),
          ),
          if (_error != null) ErrorView(error: _error!, compact: true),
        ],
      ),
    );
  }
}

/// Used when the concierge tool defines no fields.
const defaultConciergeFields = [
  ToolField(key: 'name', label: 'Your name', required: true),
  ToolField(key: 'email', label: 'Email', required: true, pattern: r'[^@\s]+@[^@\s]+\.[^@\s]+'),
  ToolField(key: 'phone', label: 'Phone (optional)'),
  ToolField(key: 'destination', label: 'Destination', type: 'city', required: true),
  ToolField(key: 'travel_dates', label: 'Travel dates (optional)', placeholder: 'e.g. 10–15 March'),
  ToolField(key: 'travellers', label: 'Travellers', type: 'number', min: 1, max: 50),
  ToolField(key: 'budget', label: 'Budget (₹, optional)', type: 'number', min: 0),
  ToolField(key: 'message', label: 'What would you like?', required: true),
];

/// `concierge` tool: request a human-planned trip.
class ConciergeToolView extends ConsumerStatefulWidget {
  const ConciergeToolView({super.key, required this.tool});

  final Tool tool;

  @override
  ConsumerState<ConciergeToolView> createState() => _ConciergeToolViewState();
}

class _ConciergeToolViewState extends ConsumerState<ConciergeToolView> {
  ConciergeResult? _result;
  Object? _error;

  List<ToolField> get _fields => widget.tool.fields.isEmpty ? defaultConciergeFields : widget.tool.fields;

  /// Pre-fills contact fields for signed-in users.
  static Map<String, String> _initialValues(User? user) {
    if (user == null) return const {};
    final email = user.email;
    final phone = user.phone;
    return {
      if (user.name.trim().isNotEmpty) 'name': user.name.trim(),
      if (email != null) 'email': email,
      if (phone != null) 'phone': phone,
    };
  }

  Future<void> _submit(Map<String, String> values) async {
    setState(() => _error = null);
    try {
      final result = await ref.read(toolsRepositoryProvider).concierge(toolVars(_fields, values));
      if (!mounted) return;
      setState(() => _result = result);
    } catch (e) {
      if (!mounted) return;
      setState(() => _error = e);
    }
  }

  @override
  Widget build(BuildContext context) {
    final result = _result;
    if (result != null) {
      return AppCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const Icon(Icons.check_circle_rounded, color: AppColors.success, size: 48),
            const SizedBox(height: 12),
            Text(
              'Request sent',
              textAlign: TextAlign.center,
              style: Theme.of(context).textTheme.titleMedium,
            ),
            const SizedBox(height: 6),
            const Text(
              'Our travel team will contact you with a plan. Bookings and payments happen on partner sites.',
              textAlign: TextAlign.center,
              style: TextStyle(color: AppColors.muted),
            ),
            if (result.reference != null) ...[
              const SizedBox(height: 12),
              GestureDetector(
                onLongPress: () {
                  Clipboard.setData(ClipboardData(text: result.reference!));
                  showSnack(context, 'Reference copied');
                },
                child: Text(
                  'Reference: ${result.reference}',
                  textAlign: TextAlign.center,
                  style: const TextStyle(fontWeight: FontWeight.w700, letterSpacing: 0.5),
                ),
              ),
            ],
            const SizedBox(height: 12),
            OutlinedButton(
              onPressed: () => setState(() => _result = null),
              child: const Text('Send another request'),
            ),
          ],
        ),
      );
    }

    final user = ref.watch(authProvider).user;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        AppCard(
          child: ToolForm(
            fields: _fields,
            submitLabel: 'Send request',
            submitIcon: Icons.send_rounded,
            error: _error,
            initial: _initialValues(user),
            onSubmit: _submit,
          ),
        ),
        if (_error != null) ErrorView(error: _error!, compact: true),
      ],
    );
  }
}

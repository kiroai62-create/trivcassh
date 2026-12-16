import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/format.dart';
import '../../core/launch.dart';
import '../../models/search_result.dart';
import '../../models/tool.dart';
import '../../state/app_state.dart';
import '../../state/providers.dart';
import '../../theme.dart';
import '../../widgets/app_card.dart';
import '../../widgets/async_views.dart';
import '../../widgets/city_field.dart';
import '../../widgets/count_stepper.dart';
import '../../widgets/deal_widgets.dart';
import '../../widgets/labeled_dropdown.dart';
import 'tool_form.dart';

/// Calculator engine for [tool]: the API `engine`, or a guess from the slug.
String calculatorEngine(Tool tool) {
  final raw = (tool.engine ?? '').toLowerCase().replaceAll('-', '_');
  final s = raw.isNotEmpty ? raw : tool.slug.toLowerCase();
  if (s.contains('currency') || s == 'fx') return 'currency';
  if (s.contains('budget')) return 'budget';
  if (s.contains('split')) return 'split';
  if (s.contains('packing')) return 'packing';
  if (s.contains('cab')) return 'cab_fare';
  return raw;
}

/// `calculator` tools: native UI per engine.
class CalculatorView extends StatelessWidget {
  const CalculatorView({super.key, required this.tool});

  final Tool tool;

  @override
  Widget build(BuildContext context) {
    switch (calculatorEngine(tool)) {
      case 'currency':
        return CurrencyCalculator(tool: tool);
      case 'budget':
        return BudgetCalculator(tool: tool);
      case 'split':
        return SplitCalculator(tool: tool);
      case 'packing':
        return PackingCalculator(tool: tool);
      case 'cab_fare':
        return CabFareCalculator(tool: tool);
      default:
        final url = tool.webUrl;
        return AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const Text('This calculator is available on the TrivCash website.'),
              const SizedBox(height: 12),
              FilledButton.icon(
                onPressed: url == null ? null : () => openExternal(context, url),
                icon: const Icon(Icons.open_in_new_rounded),
                label: const Text('Open in browser'),
              ),
            ],
          ),
        );
    }
  }
}

/// Small "Estimate" label required on estimated values.
class EstimatePill extends StatelessWidget {
  const EstimatePill({super.key});

  @override
  Widget build(BuildContext context) =>
      const Pill(label: 'Estimate', color: AppColors.deal, icon: Icons.info_outline_rounded);
}

double? _parseNum(String? v) => double.tryParse((v ?? '').replaceAll(',', '').trim());

final _decimalInput = [FilteringTextInputFormatter.allow(RegExp(r'[0-9.,]'))];

class _ResultRow extends StatelessWidget {
  const _ResultRow(this.label, this.value, {this.bold = false});

  final String label;
  final String value;
  final bool bold;

  @override
  Widget build(BuildContext context) {
    final style = TextStyle(
      fontWeight: bold ? FontWeight.w800 : FontWeight.w500,
      fontSize: bold ? 16 : 14,
      color: AppColors.ink,
    );
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 5),
      child: Row(
        children: [
          Expanded(child: Text(label, style: bold ? style : const TextStyle(color: AppColors.muted))),
          const SizedBox(width: 12),
          Text(value, style: style),
        ],
      ),
    );
  }
}

class _Bullets extends StatelessWidget {
  const _Bullets(this.items);

  final List<String> items;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        for (final t in items)
          Padding(
            padding: const EdgeInsets.only(top: 4),
            child: Text('• $t', style: const TextStyle(fontSize: 12.5, color: AppColors.muted)),
          ),
      ],
    );
  }
}

// ---------------------------------------------------------------------------
// Currency
// ---------------------------------------------------------------------------

const _popularCurrencies = ['INR', 'USD', 'EUR', 'GBP', 'AED', 'THB', 'SGD', 'JPY', 'AUD', 'CAD'];

class CurrencyCalculator extends ConsumerStatefulWidget {
  const CurrencyCalculator({super.key, required this.tool});

  final Tool tool;

  @override
  ConsumerState<CurrencyCalculator> createState() => _CurrencyCalculatorState();
}

class _CurrencyCalculatorState extends ConsumerState<CurrencyCalculator> {
  final _formKey = GlobalKey<FormState>();
  final _amount = TextEditingController(text: '100');
  String? _from;
  String? _to;
  Conversion? _result;
  Object? _error;
  bool _busy = false;

  @override
  void dispose() {
    _amount.dispose();
    super.dispose();
  }

  /// Currency choices: the tool's `from`/`to` select options, else the rate
  /// table's codes, else a built-in list.
  List<ToolOption> _options(CurrencyRates? rates) {
    for (final key in const ['from', 'to', 'currency']) {
      for (final f in widget.tool.fields) {
        if (f.key == key && f.options.isNotEmpty) return f.options;
      }
    }
    final codes = <String>{};
    if (rates != null) {
      codes.add(rates.base);
      codes.addAll(rates.rates.keys);
    }
    if (codes.isEmpty) codes.addAll(_popularCurrencies);
    final sorted = codes.toList()..sort();
    return [for (final c in sorted) ToolOption(value: c, label: c)];
  }

  String _pick(List<ToolOption> options, String? current, List<String> preferred, {String? not}) {
    if (current != null && options.any((o) => o.value == current)) return current;
    for (final p in preferred) {
      if (p != not && options.any((o) => o.value == p)) return p;
    }
    return options.firstWhere((o) => o.value != not, orElse: () => options.first).value;
  }

  Future<void> _convert(String from, String to) async {
    FocusScope.of(context).unfocus();
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final result = await ref
          .read(toolsRepositoryProvider)
          .convert(from: from, to: to, amount: _parseNum(_amount.text)!);
      if (!mounted) return;
      setState(() {
        _result = result;
        _busy = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e;
        _busy = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final ratesValue = ref.watch(currencyRatesProvider);
    final rates = ratesValue.valueOrNull;
    final options = _options(rates);
    final from = _pick(options, _from, const ['USD', 'EUR']);
    final to = _pick(options, _to, const ['INR', 'USD'], not: from);
    final items = [
      for (final o in options)
        DropdownMenuItem(value: o.value, child: Text(o.label, overflow: TextOverflow.ellipsis)),
    ];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        AppCard(
          child: Form(
            key: _formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                TextFormField(
                  controller: _amount,
                  keyboardType: const TextInputType.numberWithOptions(decimal: true),
                  inputFormatters: _decimalInput,
                  decoration: const InputDecoration(labelText: 'Amount', prefixIcon: Icon(Icons.payments_outlined)),
                  validator: (v) {
                    final n = _parseNum(v);
                    if (n == null || n <= 0) return 'Enter an amount';
                    return null;
                  },
                ),
                const SizedBox(height: 12),
                Row(
                  children: [
                    Expanded(
                      child: LabeledDropdown<String>(
                        label: 'From',
                        value: from,
                        items: items,
                        onChanged: (v) => setState(() => _from = v),
                      ),
                    ),
                    IconButton(
                      tooltip: 'Swap',
                      icon: const Icon(Icons.swap_horiz_rounded, color: AppColors.primary),
                      onPressed: () => setState(() {
                        _from = to;
                        _to = from;
                      }),
                    ),
                    Expanded(
                      child: LabeledDropdown<String>(
                        label: 'To',
                        value: to,
                        items: items,
                        onChanged: (v) => setState(() => _to = v),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 14),
                FilledButton.icon(
                  onPressed: _busy ? null : () => _convert(from, to),
                  icon: const Icon(Icons.currency_exchange_rounded),
                  label: Text(_busy ? 'Converting…' : 'Convert'),
                ),
              ],
            ),
          ),
        ),
        if (_error != null) ErrorView(error: _error!, compact: true),
        if (_result != null) ...[
          const SizedBox(height: 12),
          _ConversionCard(result: _result!),
        ],
        const SizedBox(height: 12),
        _RatesTable(value: ratesValue, codes: options.map((o) => o.value).toList()),
      ],
    );
  }
}

class _ConversionCard extends StatelessWidget {
  const _ConversionCard({required this.result});

  final Conversion result;

  @override
  Widget build(BuildContext context) {
    final date = asDateLabel(result.date);
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            '${Fmt.number(result.amount)} ${result.from} =',
            style: const TextStyle(color: AppColors.muted),
          ),
          const SizedBox(height: 4),
          Text(
            Fmt.money(result.result, currency: result.to),
            style: Theme.of(context).textTheme.headlineSmall?.copyWith(fontWeight: FontWeight.w800),
          ),
          const SizedBox(height: 8),
          Text('1 ${result.from} = ${Fmt.number(result.rate)} ${result.to}'),
          const SizedBox(height: 4),
          Text(
            [
              if (date != null) 'Rate date: $date',
              if (result.source != null) 'Source: ${result.source}',
            ].join(' · '),
            style: const TextStyle(fontSize: 12, color: AppColors.muted),
          ),
          const SizedBox(height: 10),
          DisclaimerBox(
            result.disclaimer ??
                'Reference rate only. Banks, cards and exchange counters apply their own rates and fees.',
          ),
        ],
      ),
    );
  }
}

/// Formats an API date string (`yyyy-MM-dd` or ISO) for display.
String? asDateLabel(String? raw) {
  if (raw == null) return null;
  final d = DateTime.tryParse(raw);
  return d == null ? raw : Fmt.date(d);
}

class _RatesTable extends StatelessWidget {
  const _RatesTable({required this.value, required this.codes});

  final AsyncValue<CurrencyRates> value;
  final List<String> codes;

  @override
  Widget build(BuildContext context) {
    return value.when(
      loading: () => const SizedBox.shrink(),
      error: (e, _) => ErrorView(error: e, compact: true),
      data: (rates) {
        final shown = <String>[
          for (final c in [...codes, ..._popularCurrencies])
            if (c != rates.base && rates.baseFor(c) != null) c,
        ].toSet().take(10).toList();
        if (shown.isEmpty) return const SizedBox.shrink();
        final date = asDateLabel(rates.date);
        return AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text('Reference rates', style: Theme.of(context).textTheme.titleSmall),
              const SizedBox(height: 4),
              for (final c in shown)
                _ResultRow('1 $c', Fmt.money(rates.baseFor(c), currency: rates.base)),
              const SizedBox(height: 6),
              Text(
                [
                  if (date != null) date,
                  if (rates.source != null) rates.source!,
                  'not card or cash rates',
                ].join(' · '),
                style: const TextStyle(fontSize: 12, color: AppColors.muted),
              ),
            ],
          ),
        );
      },
    );
  }
}

// ---------------------------------------------------------------------------
// Budget
// ---------------------------------------------------------------------------

/// Used when the budget tool defines no fields (keys from the API contract).
const defaultBudgetFields = [
  ToolField(key: 'days', label: 'Days', type: 'number', required: true, min: 1, max: 60),
  ToolField(key: 'nights', label: 'Nights', type: 'number', min: 0, max: 60),
  ToolField(key: 'travellers', label: 'Travellers', type: 'number', required: true, min: 1, max: 50),
  ToolField(key: 'rooms', label: 'Rooms', type: 'number', min: 0, max: 25),
  ToolField(key: 'flight_per_person', label: 'Flight / train per person (₹)', type: 'number', min: 0),
  ToolField(key: 'stay_per_night', label: 'Stay per room per night (₹)', type: 'number', min: 0),
  ToolField(key: 'food_per_person_per_day', label: 'Food per person per day (₹)', type: 'number', min: 0),
  ToolField(key: 'local_transport_per_day', label: 'Local transport per day (₹)', type: 'number', min: 0),
  ToolField(key: 'activities_total', label: 'Activities total (₹)', type: 'number', min: 0),
  ToolField(key: 'visa_per_person', label: 'Visa per person (₹)', type: 'number', min: 0),
  ToolField(key: 'insurance_per_person', label: 'Insurance per person (₹)', type: 'number', min: 0),
  ToolField(key: 'esim_total', label: 'eSIM / roaming total (₹)', type: 'number', min: 0),
  ToolField(key: 'shopping_total', label: 'Shopping total (₹)', type: 'number', min: 0),
  ToolField(key: 'contingency_percent', label: 'Contingency (%)', type: 'number', min: 0, max: 100),
];

class BudgetCalculator extends ConsumerStatefulWidget {
  const BudgetCalculator({super.key, required this.tool});

  final Tool tool;

  @override
  ConsumerState<BudgetCalculator> createState() => _BudgetCalculatorState();
}

class _BudgetCalculatorState extends ConsumerState<BudgetCalculator> {
  BudgetResult? _result;
  Object? _error;

  bool get _usesDefaults => widget.tool.fields.isEmpty;

  List<ToolField> get _fields => _usesDefaults ? defaultBudgetFields : widget.tool.fields;

  Future<void> _submit(Map<String, String> values) async {
    setState(() => _error = null);
    final currency = ref.read(configValueProvider).currency;
    try {
      final result = await ref
          .read(toolsRepositoryProvider)
          .budget({'currency': currency, ...toolVars(_fields, values)});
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
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        AppCard(
          child: ToolForm(
            fields: _fields,
            submitLabel: 'Estimate budget',
            submitIcon: Icons.calculate_rounded,
            error: _error,
            initial: _usesDefaults
                ? const {'days': '3', 'nights': '2', 'travellers': '2', 'rooms': '1', 'contingency_percent': '10'}
                : const {},
            onSubmit: _submit,
          ),
        ),
        if (_error != null) ErrorView(error: _error!, compact: true),
        if (result != null) ...[
          const SizedBox(height: 12),
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Row(
                  children: [
                    Expanded(child: Text('Estimated budget', style: Theme.of(context).textTheme.titleMedium)),
                    const EstimatePill(),
                  ],
                ),
                const SizedBox(height: 8),
                for (final line in result.lines)
                  _ResultRow(line.label, Fmt.money(line.amount, currency: result.currency)),
                const Divider(height: 20),
                _ResultRow('Total (estimate)', Fmt.money(result.total, currency: result.currency), bold: true),
                if (result.perPerson != null)
                  _ResultRow('Per person', Fmt.money(result.perPerson, currency: result.currency)),
                if (result.perDay != null)
                  _ResultRow('Per day', Fmt.money(result.perDay, currency: result.currency)),
                if (result.assumptions.isNotEmpty) ...[
                  const SizedBox(height: 8),
                  _Bullets(result.assumptions),
                ],
              ],
            ),
          ),
        ],
      ],
    );
  }
}

// ---------------------------------------------------------------------------
// Expense splitter
// ---------------------------------------------------------------------------

class SplitCalculator extends ConsumerStatefulWidget {
  const SplitCalculator({super.key, required this.tool});

  final Tool tool;

  @override
  ConsumerState<SplitCalculator> createState() => _SplitCalculatorState();
}

class _SplitCalculatorState extends ConsumerState<SplitCalculator> {
  final _memberName = TextEditingController();
  final List<String> _members = [];
  List<SplitExpense> _expenses = [];
  SplitResult? _result;
  Object? _error;
  bool _busy = false;

  @override
  void dispose() {
    _memberName.dispose();
    super.dispose();
  }

  void _addMember() {
    final name = _memberName.text.trim();
    if (name.isEmpty) return;
    if (_members.any((m) => m.toLowerCase() == name.toLowerCase())) {
      showSnack(context, '$name is already in the group');
      return;
    }
    if (_members.length >= 30) {
      showSnack(context, 'Up to 30 people per split');
      return;
    }
    setState(() {
      _members.add(name);
      _memberName.clear();
      _result = null;
    });
  }

  void _removeMember(String name) {
    setState(() {
      _members.remove(name);
      // Drop expenses this person paid or that only they shared.
      _expenses = _expenses
          .where((e) => e.paidBy != name && !(e.splitBetween.length == 1 && e.splitBetween.first == name))
          .map((e) => e.splitBetween.contains(name)
              ? SplitExpense(
                  title: e.title,
                  amount: e.amount,
                  paidBy: e.paidBy,
                  splitBetween: e.splitBetween.where((m) => m != name).toList(),
                )
              : e)
          .toList();
      _result = null;
    });
  }

  Future<void> _addExpense() async {
    if (_members.length < 2) {
      showSnack(context, 'Add at least two people first');
      return;
    }
    final expense = await showModalBottomSheet<SplitExpense>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (context) => Padding(
        padding: EdgeInsets.only(bottom: MediaQuery.viewInsetsOf(context).bottom),
        child: _ExpenseSheet(members: List.of(_members)),
      ),
    );
    if (expense == null || !mounted) return;
    setState(() {
      _expenses = [..._expenses, expense];
      _result = null;
    });
  }

  Future<void> _compute() async {
    setState(() {
      _busy = true;
      _error = null;
    });
    final currency = ref.read(configValueProvider).currency;
    try {
      final result = await ref
          .read(toolsRepositoryProvider)
          .split(currency: currency, members: _members, expenses: _expenses);
      if (!mounted) return;
      setState(() {
        _result = result;
        _busy = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e;
        _busy = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final currency = ref.watch(configValueProvider).currency;
    final result = _result;
    final canCompute = _members.length >= 2 && _expenses.isNotEmpty && !_busy;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text('People', style: Theme.of(context).textTheme.titleSmall),
              const SizedBox(height: 8),
              Row(
                children: [
                  Expanded(
                    child: TextField(
                      controller: _memberName,
                      textCapitalization: TextCapitalization.words,
                      textInputAction: TextInputAction.done,
                      decoration: const InputDecoration(
                        labelText: 'Name',
                        prefixIcon: Icon(Icons.person_add_alt_outlined),
                      ),
                      onSubmitted: (_) => _addMember(),
                    ),
                  ),
                  const SizedBox(width: 8),
                  IconButton.filledTonal(
                    tooltip: 'Add person',
                    onPressed: _addMember,
                    icon: const Icon(Icons.add_rounded),
                  ),
                ],
              ),
              if (_members.isNotEmpty) ...[
                const SizedBox(height: 10),
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    for (final m in _members) InputChip(label: Text(m), onDeleted: () => _removeMember(m)),
                  ],
                ),
              ],
            ],
          ),
        ),
        const SizedBox(height: 12),
        AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Row(
                children: [
                  Expanded(child: Text('Expenses', style: Theme.of(context).textTheme.titleSmall)),
                  TextButton.icon(
                    onPressed: _addExpense,
                    icon: const Icon(Icons.add_rounded),
                    label: const Text('Add expense'),
                  ),
                ],
              ),
              if (_expenses.isEmpty)
                const Text('No expenses yet.', style: TextStyle(color: AppColors.muted))
              else
                for (var i = 0; i < _expenses.length; i++)
                  ListTile(
                    contentPadding: EdgeInsets.zero,
                    title: Text(_expenses[i].title),
                    subtitle: Text(
                      'Paid by ${_expenses[i].paidBy} · '
                      '${_expenses[i].splitBetween.isEmpty ? 'split between everyone' : 'split: ${_expenses[i].splitBetween.join(', ')}'}',
                    ),
                    trailing: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(
                          Fmt.money(_expenses[i].amount, currency: currency),
                          style: const TextStyle(fontWeight: FontWeight.w700),
                        ),
                        IconButton(
                          tooltip: 'Remove',
                          icon: const Icon(Icons.close_rounded, size: 18),
                          onPressed: () => setState(() {
                            _expenses = [..._expenses]..removeAt(i);
                            _result = null;
                          }),
                        ),
                      ],
                    ),
                  ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        FilledButton.icon(
          onPressed: canCompute ? _compute : null,
          icon: const Icon(Icons.calculate_rounded),
          label: Text(_busy ? 'Calculating…' : 'Split expenses'),
        ),
        if (_error != null) ErrorView(error: _error!, compact: true),
        if (result != null) ...[
          const SizedBox(height: 12),
          _SplitResultCard(result: result),
        ],
      ],
    );
  }
}

class _SplitResultCard extends StatelessWidget {
  const _SplitResultCard({required this.result});

  final SplitResult result;

  @override
  Widget build(BuildContext context) {
    String money(double v) => Fmt.money(v, currency: result.currency);
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          _ResultRow('Total spent', money(result.total), bold: true),
          const Divider(height: 20),
          Text('Balances', style: Theme.of(context).textTheme.titleSmall),
          for (final m in result.members)
            Padding(
              padding: const EdgeInsets.only(top: 8),
              child: Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(m.name, style: const TextStyle(fontWeight: FontWeight.w600)),
                        Text(
                          'Paid ${money(m.paid)} · share ${money(m.owed)}',
                          style: const TextStyle(fontSize: 12, color: AppColors.muted),
                        ),
                      ],
                    ),
                  ),
                  Text(
                    m.net >= 0 ? 'gets ${money(m.net)}' : 'owes ${money(-m.net)}',
                    style: TextStyle(
                      fontWeight: FontWeight.w700,
                      color: m.net >= 0 ? AppColors.success : AppColors.danger,
                    ),
                  ),
                ],
              ),
            ),
          const Divider(height: 24),
          Text('Settle up', style: Theme.of(context).textTheme.titleSmall),
          if (result.settlements.isEmpty)
            const Padding(
              padding: EdgeInsets.only(top: 6),
              child: Text('Everyone is settled.', style: TextStyle(color: AppColors.muted)),
            )
          else
            for (final s in result.settlements)
              Padding(
                padding: const EdgeInsets.only(top: 8),
                child: Row(
                  children: [
                    const Icon(Icons.arrow_forward_rounded, size: 18, color: AppColors.primary),
                    const SizedBox(width: 8),
                    Expanded(child: Text('${s.from} pays ${s.to}')),
                    Text(money(s.amount), style: const TextStyle(fontWeight: FontWeight.w700)),
                  ],
                ),
              ),
        ],
      ),
    );
  }
}

class _ExpenseSheet extends StatefulWidget {
  const _ExpenseSheet({required this.members});

  final List<String> members;

  @override
  State<_ExpenseSheet> createState() => _ExpenseSheetState();
}

class _ExpenseSheetState extends State<_ExpenseSheet> {
  final _formKey = GlobalKey<FormState>();
  final _title = TextEditingController();
  final _amount = TextEditingController();
  late String _paidBy = widget.members.first;
  late final Set<String> _between = widget.members.toSet();

  @override
  void dispose() {
    _title.dispose();
    _amount.dispose();
    super.dispose();
  }

  void _save() {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    if (_between.isEmpty) {
      showSnack(context, 'Pick at least one person to split with');
      return;
    }
    final all = _between.length == widget.members.length;
    Navigator.of(context).pop(SplitExpense(
      title: _title.text.trim(),
      amount: _parseNum(_amount.text)!,
      paidBy: _paidBy,
      splitBetween: all ? const [] : widget.members.where(_between.contains).toList(),
    ));
  }

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      child: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
        child: Form(
          key: _formKey,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text('Add expense', style: Theme.of(context).textTheme.titleMedium),
              const SizedBox(height: 12),
              TextFormField(
                controller: _title,
                textCapitalization: TextCapitalization.sentences,
                decoration: const InputDecoration(labelText: 'What was it?', prefixIcon: Icon(Icons.receipt_long_outlined)),
                validator: (v) => (v == null || v.trim().isEmpty) ? 'Required' : null,
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _amount,
                keyboardType: const TextInputType.numberWithOptions(decimal: true),
                inputFormatters: _decimalInput,
                decoration: const InputDecoration(labelText: 'Amount', prefixIcon: Icon(Icons.payments_outlined)),
                validator: (v) {
                  final n = _parseNum(v);
                  if (n == null || n <= 0) return 'Enter an amount';
                  return null;
                },
              ),
              const SizedBox(height: 12),
              LabeledDropdown<String>(
                label: 'Paid by',
                value: _paidBy,
                prefixIcon: const Icon(Icons.person_outline_rounded),
                items: [for (final m in widget.members) DropdownMenuItem(value: m, child: Text(m))],
                onChanged: (v) => setState(() => _paidBy = v),
              ),
              const SizedBox(height: 12),
              const Text('Split between', style: TextStyle(color: AppColors.muted)),
              const SizedBox(height: 6),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  for (final m in widget.members)
                    FilterChip(
                      label: Text(m),
                      selected: _between.contains(m),
                      onSelected: (on) => setState(() => on ? _between.add(m) : _between.remove(m)),
                    ),
                ],
              ),
              const SizedBox(height: 16),
              FilledButton(onPressed: _save, child: const Text('Add')),
            ],
          ),
        ),
      ),
    );
  }
}

// ---------------------------------------------------------------------------
// Packing checklist
// ---------------------------------------------------------------------------

const _defaultActivities = [
  ToolOption(value: 'beach', label: 'Beach'),
  ToolOption(value: 'trekking', label: 'Trekking'),
  ToolOption(value: 'sightseeing', label: 'Sightseeing'),
  ToolOption(value: 'business', label: 'Business'),
  ToolOption(value: 'snow', label: 'Snow'),
  ToolOption(value: 'religious', label: 'Temples / religious'),
  ToolOption(value: 'nightlife', label: 'Nightlife'),
  ToolOption(value: 'kids', label: 'Travelling with kids'),
];

class PackingCalculator extends ConsumerStatefulWidget {
  const PackingCalculator({super.key, required this.tool});

  final Tool tool;

  @override
  ConsumerState<PackingCalculator> createState() => _PackingCalculatorState();
}

class _PackingCalculatorState extends ConsumerState<PackingCalculator> {
  final _formKey = GlobalKey<FormState>();
  final _destination = TextEditingController();
  final _laundry = TextEditingController();
  DateTime? _start;
  int _days = 5;
  int _travellers = 1;
  final Set<String> _activities = {};
  final Set<String> _checked = {};
  PackingResult? _result;
  Object? _error;
  bool _busy = false;

  @override
  void dispose() {
    _destination.dispose();
    _laundry.dispose();
    super.dispose();
  }

  List<ToolOption> get _activityOptions {
    for (final f in widget.tool.fields) {
      if (f.key == 'activities' && f.options.isNotEmpty) return f.options;
    }
    return _defaultActivities;
  }

  Future<void> _pickStart() async {
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final picked = await showDatePicker(
      context: context,
      initialDate: _start ?? today,
      firstDate: today,
      lastDate: today.add(const Duration(days: 365)),
    );
    if (picked != null && mounted) setState(() => _start = picked);
  }

  Future<void> _generate() async {
    FocusScope.of(context).unfocus();
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    final laundry = int.tryParse(_laundry.text.trim());
    try {
      final result = await ref.read(toolsRepositoryProvider).packing({
        'destination': _destination.text.trim(),
        if (_start != null) 'start_date': Fmt.apiDate(_start!),
        'days': _days,
        'activities': _activities.toList(),
        if (laundry != null && laundry > 0) 'laundry_every_days': laundry,
        'travellers': _travellers,
      });
      if (!mounted) return;
      setState(() {
        _result = result;
        _checked.clear();
        _busy = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e;
        _busy = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final result = _result;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        AppCard(
          child: Form(
            key: _formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                CityField(controller: _destination, label: 'Destination', required: true),
                const SizedBox(height: 12),
                InkWell(
                  borderRadius: BorderRadius.circular(AppRadius.field),
                  onTap: _pickStart,
                  child: InputDecorator(
                    decoration: InputDecoration(
                      labelText: 'Start date (optional, for weather)',
                      prefixIcon: const Icon(Icons.event_outlined),
                      suffixIcon: _start == null
                          ? null
                          : IconButton(
                              icon: const Icon(Icons.close_rounded, size: 18),
                              onPressed: () => setState(() => _start = null),
                            ),
                    ),
                    child: Text(
                      _start == null ? 'Any date' : Fmt.weekday(_start),
                      style: TextStyle(color: _start == null ? AppColors.muted : AppColors.ink),
                    ),
                  ),
                ),
                const SizedBox(height: 8),
                CountStepper(
                  label: 'Days',
                  icon: Icons.date_range_outlined,
                  value: _days,
                  min: 1,
                  max: 60,
                  onChanged: (v) => setState(() => _days = v),
                ),
                CountStepper(
                  label: 'Travellers',
                  icon: Icons.people_outline_rounded,
                  value: _travellers,
                  min: 1,
                  max: 20,
                  onChanged: (v) => setState(() => _travellers = v),
                ),
                const SizedBox(height: 8),
                TextFormField(
                  controller: _laundry,
                  keyboardType: TextInputType.number,
                  inputFormatters: [FilteringTextInputFormatter.digitsOnly],
                  decoration: const InputDecoration(
                    labelText: 'Laundry every … days (optional)',
                    prefixIcon: Icon(Icons.local_laundry_service_outlined),
                  ),
                ),
                const SizedBox(height: 12),
                const Text('Activities', style: TextStyle(color: AppColors.muted)),
                const SizedBox(height: 6),
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    for (final a in _activityOptions)
                      FilterChip(
                        label: Text(a.label),
                        selected: _activities.contains(a.value),
                        onSelected: (on) =>
                            setState(() => on ? _activities.add(a.value) : _activities.remove(a.value)),
                      ),
                  ],
                ),
                const SizedBox(height: 14),
                FilledButton.icon(
                  onPressed: _busy ? null : _generate,
                  icon: const Icon(Icons.checklist_rounded),
                  label: Text(_busy ? 'Building list…' : 'Build packing list'),
                ),
              ],
            ),
          ),
        ),
        if (_error != null) ErrorView(error: _error!, compact: true),
        if (result != null) ...[
          if (result.weather != null) ...[
            const SizedBox(height: 12),
            _WeatherCard(weather: result.weather!),
          ],
          for (final g in result.groups)
            if (g.items.isNotEmpty) ...[
              const SizedBox(height: 12),
              AppCard(
                padding: const EdgeInsets.fromLTRB(8, 12, 8, 8),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 8),
                      child: Text(g.label, style: Theme.of(context).textTheme.titleSmall),
                    ),
                    for (var i = 0; i < g.items.length; i++)
                      CheckboxListTile(
                        dense: true,
                        controlAffinity: ListTileControlAffinity.leading,
                        value: _checked.contains('${g.key}|$i'),
                        title: Text(
                          g.items[i].qty == null ? g.items[i].title : '${g.items[i].title} × ${g.items[i].qty}',
                        ),
                        onChanged: (on) => setState(() {
                          final id = '${g.key}|$i';
                          if (on ?? false) {
                            _checked.add(id);
                          } else {
                            _checked.remove(id);
                          }
                        }),
                      ),
                  ],
                ),
              ),
            ],
        ],
      ],
    );
  }
}

class _WeatherCard extends StatelessWidget {
  const _WeatherCard({required this.weather});

  final PackingWeather weather;

  String _temp(double? v) => v == null ? '–' : '${v.round()}°';

  @override
  Widget build(BuildContext context) {
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.wb_sunny_outlined, color: AppColors.deal),
              const SizedBox(width: 8),
              Expanded(child: Text('Weather', style: Theme.of(context).textTheme.titleSmall)),
              if (weather.source != null)
                Text(weather.source!, style: const TextStyle(fontSize: 11, color: AppColors.muted)),
            ],
          ),
          if (weather.summary != null) ...[
            const SizedBox(height: 6),
            Text(weather.summary!),
          ],
          if (weather.days.isNotEmpty) ...[
            const SizedBox(height: 8),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                for (final d in weather.days.take(14))
                  Pill(
                    color: AppColors.primary,
                    label: '${d.date == null ? '' : '${Fmt.shortDate(d.date)} '}'
                        '${_temp(d.tMin)}/${_temp(d.tMax)}'
                        '${d.rainChance == null ? '' : ' · ${d.rainChance!.round()}% rain'}',
                  ),
              ],
            ),
          ],
        ],
      ),
    );
  }
}

// ---------------------------------------------------------------------------
// Cab fare
// ---------------------------------------------------------------------------

class CabFareCalculator extends ConsumerStatefulWidget {
  const CabFareCalculator({super.key, required this.tool});

  final Tool tool;

  @override
  ConsumerState<CabFareCalculator> createState() => _CabFareCalculatorState();
}

class _CabFareCalculatorState extends ConsumerState<CabFareCalculator> {
  final _formKey = GlobalKey<FormState>();
  final _origin = TextEditingController();
  final _destination = TextEditingController();
  final _distance = TextEditingController();
  String _trip = 'one_way';
  int _days = 1;
  bool _night = false;
  CabFareResult? _result;
  Object? _error;
  bool _busy = false;

  @override
  void dispose() {
    _origin.dispose();
    _destination.dispose();
    _distance.dispose();
    super.dispose();
  }

  Future<void> _estimate() async {
    FocusScope.of(context).unfocus();
    if (!(_formKey.currentState?.validate() ?? false)) return;
    final distance = _parseNum(_distance.text);
    final origin = _origin.text.trim();
    final destination = _destination.text.trim();
    if (distance == null && (origin.isEmpty || destination.isEmpty)) {
      showSnack(context, 'Enter both cities or the distance in km');
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final result = await ref.read(toolsRepositoryProvider).cabFare({
        if (origin.isNotEmpty) 'origin': origin,
        if (destination.isNotEmpty) 'destination': destination,
        if (distance != null) 'distance_km': distance,
        'trip': _trip,
        if (_trip == 'round_trip') 'days': _days,
        'night': _night,
      });
      if (!mounted) return;
      setState(() {
        _result = result;
        _busy = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e;
        _busy = false;
      });
    }
  }

  void _openPartners() {
    final params = SearchParams(
      category: 'cabs',
      origin: _origin.text.trim(),
      destination: _destination.text.trim(),
    );
    context.push('/search/results?${Uri(queryParameters: params.toQuery()).query}');
  }

  @override
  Widget build(BuildContext context) {
    final result = _result;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        AppCard(
          child: Form(
            key: _formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                CityField(controller: _origin, label: 'From', icon: Icons.trip_origin_rounded),
                const SizedBox(height: 12),
                CityField(controller: _destination, label: 'To', icon: Icons.place_outlined),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _distance,
                  keyboardType: const TextInputType.numberWithOptions(decimal: true),
                  inputFormatters: _decimalInput,
                  decoration: const InputDecoration(
                    labelText: 'Distance in km (optional)',
                    helperText: 'Leave empty to estimate from the cities',
                    prefixIcon: Icon(Icons.straighten_rounded),
                  ),
                  validator: (v) {
                    if ((v ?? '').trim().isEmpty) return null;
                    final n = _parseNum(v);
                    if (n == null || n <= 0 || n > 5000) return 'Enter 1–5000 km';
                    return null;
                  },
                ),
                const SizedBox(height: 12),
                Wrap(
                  spacing: 8,
                  children: [
                    ChoiceChip(
                      label: const Text('One way'),
                      selected: _trip == 'one_way',
                      onSelected: (_) => setState(() => _trip = 'one_way'),
                    ),
                    ChoiceChip(
                      label: const Text('Round trip'),
                      selected: _trip == 'round_trip',
                      onSelected: (_) => setState(() => _trip = 'round_trip'),
                    ),
                  ],
                ),
                if (_trip == 'round_trip')
                  CountStepper(
                    label: 'Days',
                    icon: Icons.date_range_outlined,
                    value: _days,
                    min: 1,
                    max: 30,
                    onChanged: (v) => setState(() => _days = v),
                  ),
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  title: const Text('Night travel'),
                  subtitle: const Text('Most operators add a night charge'),
                  value: _night,
                  onChanged: (v) => setState(() => _night = v),
                ),
                const SizedBox(height: 8),
                FilledButton.icon(
                  onPressed: _busy ? null : _estimate,
                  icon: const Icon(Icons.local_taxi_rounded),
                  label: Text(_busy ? 'Estimating…' : 'Estimate fare'),
                ),
              ],
            ),
          ),
        ),
        if (_error != null) ErrorView(error: _error!, compact: true),
        if (result != null) ...[
          const SizedBox(height: 12),
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Row(
                  children: [
                    Expanded(child: Text('Estimated fares', style: Theme.of(context).textTheme.titleMedium)),
                    const EstimatePill(),
                  ],
                ),
                if (result.distanceKm != null) ...[
                  const SizedBox(height: 4),
                  Text(
                    '${Fmt.number(result.distanceKm!.round())} km'
                    '${result.distanceEstimated ? ' (estimated distance)' : ''}',
                    style: const TextStyle(color: AppColors.muted),
                  ),
                ],
                const SizedBox(height: 8),
                for (final e in result.estimates)
                  Padding(
                    padding: const EdgeInsets.symmetric(vertical: 6),
                    child: Row(
                      children: [
                        const Icon(Icons.directions_car_outlined, color: AppColors.primary),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(e.label, style: const TextStyle(fontWeight: FontWeight.w600)),
                              if (e.seats != null)
                                Text('${e.seats} seats', style: const TextStyle(fontSize: 12, color: AppColors.muted)),
                            ],
                          ),
                        ),
                        Text(
                          '${Fmt.money(e.low)} – ${Fmt.money(e.high)}',
                          style: const TextStyle(fontWeight: FontWeight.w700),
                        ),
                      ],
                    ),
                  ),
                if (result.notes.isNotEmpty) _Bullets(result.notes),
                const SizedBox(height: 12),
                OutlinedButton.icon(
                  onPressed: _openPartners,
                  icon: const Icon(Icons.travel_explore_rounded),
                  label: const Text('See cab partners'),
                ),
              ],
            ),
          ),
        ],
      ],
    );
  }
}

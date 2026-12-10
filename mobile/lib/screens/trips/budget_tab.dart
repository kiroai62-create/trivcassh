import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../core/api_client.dart';
import '../../core/format.dart';
import '../../models/trip.dart';
import '../../theme.dart';
import '../../widgets/app_card.dart';
import '../../widgets/dialogs.dart';
import '../../widgets/labeled_dropdown.dart';
import '../auth/auth_common.dart';
import 'trip_actions.dart';

const expenseCategories = ['food', 'transport', 'stay', 'activity', 'shopping', 'other'];

class BudgetTab extends StatelessWidget {
  const BudgetTab({super.key, required this.trip, required this.actions});

  final Trip trip;
  final TripActions actions;

  Future<void> _addExpense(BuildContext context) async {
    await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      showDragHandle: true,
      builder: (context) => _ExpenseSheet(
        currency: trip.currency,
        onSave: (title, amount, category, spentOn) async {
          await actions.repo.addExpense(
            actions.tripId,
            title: title,
            amount: amount,
            category: category,
            spentOn: spentOn,
          );
          await actions.reload();
        },
      ),
    );
  }

  Future<void> _delete(BuildContext context, Expense e) async {
    final ok = await confirmDialog(
      context,
      title: 'Delete expense?',
      message: '"${e.title}" (${Fmt.money(e.amount, currency: trip.currency)}) will be removed.',
      confirmLabel: 'Delete',
      destructive: true,
    );
    if (!ok || !context.mounted) return;
    await actions.run(context, (repo) => repo.deleteExpense(actions.tripId, e.id), success: 'Expense deleted');
  }

  @override
  Widget build(BuildContext context) {
    final t = trip.totals;
    final expenses = [...trip.expenses]
      ..sort((a, b) => (b.spentOn ?? DateTime(0)).compareTo(a.spentOn ?? DateTime(0)));
    final over = t.remaining < 0;

    return RefreshIndicator(
      onRefresh: actions.reload,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 32),
        children: [
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (trip.budget != null) ...[
                  Text(
                    'Budget ${Fmt.money(trip.budget, currency: trip.currency)}',
                    style: const TextStyle(color: AppColors.muted),
                  ),
                  const SizedBox(height: 12),
                ],
                Row(
                  children: [
                    Expanded(
                      child: _Total(
                        label: 'Estimated',
                        value: Fmt.money(t.estimated, currency: trip.currency),
                        color: AppColors.primary,
                      ),
                    ),
                    Expanded(
                      child: _Total(
                        label: 'Spent',
                        value: Fmt.money(t.spent, currency: trip.currency),
                        color: AppColors.deal,
                      ),
                    ),
                    Expanded(
                      child: _Total(
                        label: 'Remaining',
                        value: Fmt.money(t.remaining, currency: trip.currency),
                        color: over ? AppColors.danger : AppColors.success,
                      ),
                    ),
                  ],
                ),
                if (trip.budget != null && trip.budget! > 0) ...[
                  const SizedBox(height: 14),
                  ClipRRect(
                    borderRadius: BorderRadius.circular(8),
                    child: LinearProgressIndicator(
                      value: (t.spent / trip.budget!).clamp(0.0, 1.0).toDouble(),
                      minHeight: 8,
                      backgroundColor: AppColors.border,
                      color: over ? AppColors.danger : AppColors.teal,
                    ),
                  ),
                ],
                const SizedBox(height: 10),
                const Text(
                  'Estimated costs come from your plan and are not quotes.',
                  style: TextStyle(fontSize: 11, color: AppColors.muted),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(child: Text('Expenses', style: Theme.of(context).textTheme.titleMedium)),
              FilledButton.tonalIcon(
                onPressed: () => _addExpense(context),
                icon: const Icon(Icons.add_rounded),
                label: const Text('Add'),
              ),
            ],
          ),
          const SizedBox(height: 8),
          if (expenses.isEmpty)
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 24),
              child: Text(
                'No expenses yet. Add what you spend to track your budget.',
                textAlign: TextAlign.center,
                style: TextStyle(color: AppColors.muted),
              ),
            )
          else
            AppCard(
              padding: EdgeInsets.zero,
              child: Column(
                children: [
                  for (final e in expenses)
                    ListTile(
                      title: Text(e.title),
                      subtitle: Text(
                        [
                          if (e.category != null) Fmt.titleCase(e.category!),
                          if (e.spentOn != null) Fmt.date(e.spentOn),
                        ].join(' · '),
                      ),
                      trailing: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text(
                            Fmt.money(e.amount, currency: trip.currency),
                            style: const TextStyle(fontWeight: FontWeight.w700),
                          ),
                          IconButton(
                            tooltip: 'Delete',
                            icon: const Icon(Icons.delete_outline_rounded, color: AppColors.muted),
                            onPressed: () => _delete(context, e),
                          ),
                        ],
                      ),
                    ),
                ],
              ),
            ),
        ],
      ),
    );
  }
}

class _Total extends StatelessWidget {
  const _Total({required this.label, required this.value, required this.color});

  final String label;
  final String value;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(label, style: const TextStyle(fontSize: 12, color: AppColors.muted)),
        const SizedBox(height: 2),
        FittedBox(
          fit: BoxFit.scaleDown,
          alignment: Alignment.centerLeft,
          child: Text(value, style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: color)),
        ),
      ],
    );
  }
}

class _ExpenseSheet extends StatefulWidget {
  const _ExpenseSheet({required this.currency, required this.onSave});

  final String currency;
  final Future<void> Function(String title, double amount, String? category, String? spentOn) onSave;

  @override
  State<_ExpenseSheet> createState() => _ExpenseSheetState();
}

class _ExpenseSheetState extends State<_ExpenseSheet> {
  final _formKey = GlobalKey<FormState>();
  final _title = TextEditingController();
  final _amount = TextEditingController();
  String _category = 'food';
  DateTime _spentOn = DateTime.now();
  bool _busy = false;
  ApiException? _error;

  @override
  void dispose() {
    _title.dispose();
    _amount.dispose();
    super.dispose();
  }

  Future<void> _pickDate() async {
    final now = DateTime.now();
    final picked = await showDatePicker(
      context: context,
      initialDate: _spentOn,
      firstDate: DateTime(now.year - 2),
      lastDate: DateTime(now.year + 2, 12, 31),
    );
    if (picked != null) setState(() => _spentOn = picked);
  }

  Future<void> _save() async {
    setState(() => _error = null);
    if (!_formKey.currentState!.validate()) return;
    setState(() => _busy = true);
    try {
      await widget.onSave(
        _title.text.trim(),
        double.parse(_amount.text.replaceAll(',', '').trim()),
        _category,
        Fmt.apiDate(_spentOn),
      );
      if (mounted) Navigator.of(context).pop(true);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final generalError = _error != null && _error!.fields.isEmpty ? _error!.message : null;
    return Padding(
      padding: EdgeInsets.only(bottom: MediaQuery.viewInsetsOf(context).bottom),
      child: Form(
        key: _formKey,
        child: ListView(
          shrinkWrap: true,
          padding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
          children: [
            Text('Add expense', style: Theme.of(context).textTheme.titleLarge),
            const SizedBox(height: 16),
            TextFormField(
              controller: _title,
              autofocus: true,
              textCapitalization: TextCapitalization.sentences,
              decoration: InputDecoration(labelText: 'What for?', errorText: _error?.fieldError('title')),
              validator: (v) => (v == null || v.trim().isEmpty) ? 'Enter a title' : null,
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _amount,
              keyboardType: const TextInputType.numberWithOptions(decimal: true),
              inputFormatters: [FilteringTextInputFormatter.allow(RegExp(r'[0-9.,]'))],
              decoration: InputDecoration(
                labelText: 'Amount (${widget.currency})',
                errorText: _error?.fieldError('amount'),
              ),
              validator: (v) {
                final n = double.tryParse((v ?? '').replaceAll(',', '').trim());
                if (n == null || n <= 0) return 'Enter an amount';
                return null;
              },
            ),
            const SizedBox(height: 12),
            LabeledDropdown<String>(
              label: 'Category',
              value: _category,
              items: [
                for (final c in expenseCategories)
                  DropdownMenuItem(value: c, child: Text(Fmt.titleCase(c))),
              ],
              onChanged: (v) => setState(() => _category = v),
            ),
            const SizedBox(height: 12),
            InkWell(
              onTap: _pickDate,
              borderRadius: BorderRadius.circular(AppRadius.field),
              child: InputDecorator(
                decoration: const InputDecoration(labelText: 'Date', prefixIcon: Icon(Icons.event_outlined)),
                child: Text(Fmt.date(_spentOn)),
              ),
            ),
            if (generalError != null) ...[
              const SizedBox(height: 12),
              Text(generalError, style: const TextStyle(color: AppColors.danger)),
            ],
            const SizedBox(height: 20),
            FilledButton(
              onPressed: _busy ? null : _save,
              child: _busy ? const ButtonSpinner() : const Text('Add expense'),
            ),
          ],
        ),
      ),
    );
  }
}

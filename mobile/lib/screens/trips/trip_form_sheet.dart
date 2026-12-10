import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../core/api_client.dart';
import '../../core/format.dart';
import '../../models/json.dart';
import '../../models/trip.dart';
import '../../theme.dart';
import '../../widgets/count_stepper.dart';
import '../auth/auth_common.dart';

/// Bottom sheet to create a blank trip or edit trip details.
///
/// [onSubmit] receives the `/trips` fields and performs the request; errors
/// it throws are shown inline. The sheet pops with the submit result.
Future<T?> showTripFormSheet<T>(
  BuildContext context, {
  Trip? initial,
  required String title,
  required String submitLabel,
  required Future<T> Function(Json fields) onSubmit,
}) {
  return showModalBottomSheet<T>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    showDragHandle: true,
    builder: (context) => _TripFormSheet<T>(
      initial: initial,
      title: title,
      submitLabel: submitLabel,
      onSubmit: onSubmit,
    ),
  );
}

class _TripFormSheet<T> extends StatefulWidget {
  const _TripFormSheet({
    required this.initial,
    required this.title,
    required this.submitLabel,
    required this.onSubmit,
  });

  final Trip? initial;
  final String title;
  final String submitLabel;
  final Future<T> Function(Json fields) onSubmit;

  @override
  State<_TripFormSheet<T>> createState() => _TripFormSheetState<T>();
}

class _TripFormSheetState<T> extends State<_TripFormSheet<T>> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _title;
  late final TextEditingController _destination;
  late final TextEditingController _origin;
  late final TextEditingController _budget;
  late final TextEditingController _notes;
  DateTime? _start;
  DateTime? _end;
  late int _travellers;
  bool _busy = false;
  ApiException? _error;

  @override
  void initState() {
    super.initState();
    final t = widget.initial;
    _title = TextEditingController(text: t?.title ?? '');
    _destination = TextEditingController(text: t?.destination ?? '');
    _origin = TextEditingController(text: t?.origin ?? '');
    _budget = TextEditingController(
      text: t?.budget == null ? '' : t!.budget!.toStringAsFixed(t.budget! % 1 == 0 ? 0 : 2),
    );
    _notes = TextEditingController(text: t?.notes ?? '');
    _start = t?.startDate;
    _end = t?.endDate;
    _travellers = t?.travellers ?? 1;
  }

  @override
  void dispose() {
    for (final c in [_title, _destination, _origin, _budget, _notes]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _pick({required bool end}) async {
    final now = DateTime.now();
    final first = DateTime(now.year - 1);
    final base = end ? (_end ?? _start ?? now) : (_start ?? now);
    final picked = await showDatePicker(
      context: context,
      initialDate: base.isBefore(first) ? first : base,
      firstDate: end && _start != null ? _start! : first,
      lastDate: DateTime(now.year + 2, 12, 31),
    );
    if (picked == null) return;
    setState(() {
      if (end) {
        _end = picked;
      } else {
        _start = picked;
        if (_end != null && _end!.isBefore(picked)) _end = null;
      }
    });
  }

  Future<void> _submit() async {
    setState(() => _error = null);
    if (!_formKey.currentState!.validate()) return;
    final budgetText = _budget.text.replaceAll(',', '').trim();
    final fields = <String, dynamic>{
      'title': _title.text.trim(),
      'destination': _destination.text.trim(),
      'origin': _origin.text.trim().isEmpty ? null : _origin.text.trim(),
      'start_date': _start == null ? null : Fmt.apiDate(_start!),
      'end_date': _end == null ? null : Fmt.apiDate(_end!),
      'travellers': _travellers,
      'budget': budgetText.isEmpty ? null : double.tryParse(budgetText),
      'notes': _notes.text.trim().isEmpty ? null : _notes.text.trim(),
    };
    setState(() => _busy = true);
    try {
      final result = await widget.onSubmit(fields);
      if (mounted) Navigator.of(context).pop(result);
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
            Text(widget.title, style: Theme.of(context).textTheme.titleLarge),
            const SizedBox(height: 16),
            TextFormField(
              controller: _title,
              textCapitalization: TextCapitalization.sentences,
              decoration: InputDecoration(labelText: 'Trip name', errorText: _error?.fieldError('title')),
              validator: (v) => (v == null || v.trim().isEmpty) ? 'Give your trip a name' : null,
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _destination,
              textCapitalization: TextCapitalization.words,
              decoration: InputDecoration(
                labelText: 'Destination',
                errorText: _error?.fieldError('destination'),
              ),
              validator: (v) => (v == null || v.trim().isEmpty) ? 'Where are you going?' : null,
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _origin,
              textCapitalization: TextCapitalization.words,
              decoration: const InputDecoration(labelText: 'Starting from (optional)'),
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(child: _dateField('Start date', _start, () => _pick(end: false))),
                const SizedBox(width: 12),
                Expanded(child: _dateField('End date', _end, () => _pick(end: true))),
              ],
            ),
            if (_error?.fieldError('end_date') != null)
              Padding(
                padding: const EdgeInsets.only(top: 6),
                child: Text(_error!.fieldError('end_date')!, style: const TextStyle(color: AppColors.danger, fontSize: 12)),
              ),
            const SizedBox(height: 8),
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
              controller: _budget,
              keyboardType: const TextInputType.numberWithOptions(decimal: true),
              inputFormatters: [FilteringTextInputFormatter.allow(RegExp(r'[0-9.,]'))],
              decoration: InputDecoration(labelText: 'Budget (optional)', errorText: _error?.fieldError('budget')),
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _notes,
              maxLines: 3,
              textCapitalization: TextCapitalization.sentences,
              decoration: const InputDecoration(labelText: 'Notes (optional)', alignLabelWithHint: true),
            ),
            if (generalError != null) ...[
              const SizedBox(height: 12),
              Text(generalError, style: const TextStyle(color: AppColors.danger)),
            ],
            const SizedBox(height: 20),
            FilledButton(
              onPressed: _busy ? null : _submit,
              child: _busy ? const ButtonSpinner() : Text(widget.submitLabel),
            ),
          ],
        ),
      ),
    );
  }

  Widget _dateField(String label, DateTime? value, VoidCallback onTap) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(AppRadius.field),
      child: InputDecorator(
        decoration: InputDecoration(labelText: label),
        child: Text(
          value == null ? 'Not set' : Fmt.date(value),
          style: TextStyle(color: value == null ? AppColors.muted : AppColors.ink),
        ),
      ),
    );
  }
}

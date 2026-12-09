import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../core/api_client.dart';
import '../../core/format.dart';
import '../../models/trip.dart';
import '../../theme.dart';
import '../../widgets/dialogs.dart';
import '../../widgets/icons.dart';
import '../../widgets/labeled_dropdown.dart';
import '../auth/auth_common.dart';

/// Add / edit an itinerary item. Pops with `true` after a successful save or delete.
Future<bool?> showTripItemSheet(
  BuildContext context, {
  TripItem? initial,
  required int defaultDay,
  required int dayCount,
  required Future<void> Function(TripItem item) onSave,
  Future<void> Function()? onDelete,
}) {
  return showModalBottomSheet<bool>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    showDragHandle: true,
    builder: (context) => _TripItemSheet(
      initial: initial,
      defaultDay: defaultDay,
      dayCount: dayCount,
      onSave: onSave,
      onDelete: onDelete,
    ),
  );
}

class _TripItemSheet extends StatefulWidget {
  const _TripItemSheet({
    required this.initial,
    required this.defaultDay,
    required this.dayCount,
    required this.onSave,
    required this.onDelete,
  });

  final TripItem? initial;
  final int defaultDay;
  final int dayCount;
  final Future<void> Function(TripItem item) onSave;
  final Future<void> Function()? onDelete;

  @override
  State<_TripItemSheet> createState() => _TripItemSheetState();
}

class _TripItemSheetState extends State<_TripItemSheet> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _title;
  late final TextEditingController _location;
  late final TextEditingController _notes;
  late final TextEditingController _cost;
  late final TextEditingController _category;
  late final TextEditingController _bookingRef;
  late final TextEditingController _bookingProvider;
  late final TextEditingController _optionsUrl;
  late final TextEditingController _sortOrder;
  late int _day;
  late String _type;
  late String _bookingStatus;
  String? _time;
  bool _busy = false;
  ApiException? _error;

  bool get _isEdit => widget.initial?.id != null;

  @override
  void initState() {
    super.initState();
    final i = widget.initial;
    _title = TextEditingController(text: i?.title ?? '');
    _location = TextEditingController(text: i?.location ?? '');
    _notes = TextEditingController(text: i?.notes ?? '');
    _cost = TextEditingController(
      text: i?.estCost == null ? '' : i!.estCost!.toStringAsFixed(i.estCost! % 1 == 0 ? 0 : 2),
    );
    _category = TextEditingController(text: i?.category ?? '');
    _bookingRef = TextEditingController(text: i?.bookingRef ?? '');
    _bookingProvider = TextEditingController(text: i?.bookingProvider ?? '');
    _optionsUrl = TextEditingController(text: i?.optionsUrl ?? '');
    _sortOrder = TextEditingController(text: '${i?.sortOrder ?? 0}');
    _day = i?.day ?? widget.defaultDay;
    _type = tripItemTypes.contains(i?.type) ? i!.type : 'activity';
    _bookingStatus = bookingStatuses.contains(i?.bookingStatus) ? i!.bookingStatus : 'none';
    _time = i?.time;
  }

  @override
  void dispose() {
    for (final c in [
      _title,
      _location,
      _notes,
      _cost,
      _category,
      _bookingRef,
      _bookingProvider,
      _optionsUrl,
      _sortOrder,
    ]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _pickTime() async {
    TimeOfDay initial = const TimeOfDay(hour: 9, minute: 0);
    final parts = _time?.split(':');
    if (parts != null && parts.length >= 2) {
      final h = int.tryParse(parts[0]);
      final m = int.tryParse(parts[1]);
      if (h != null && m != null && h >= 0 && h < 24 && m >= 0 && m < 60) {
        initial = TimeOfDay(hour: h, minute: m);
      }
    }
    final picked = await showTimePicker(context: context, initialTime: initial);
    if (picked == null) return;
    setState(() {
      _time = '${picked.hour.toString().padLeft(2, '0')}:${picked.minute.toString().padLeft(2, '0')}';
    });
  }

  String? _nullIfEmpty(TextEditingController c) {
    final s = c.text.trim();
    return s.isEmpty ? null : s;
  }

  Future<void> _save() async {
    setState(() => _error = null);
    if (!_formKey.currentState!.validate()) return;
    final costText = _cost.text.replaceAll(',', '').trim();
    final item = TripItem(
      id: widget.initial?.id,
      day: _day,
      sortOrder: int.tryParse(_sortOrder.text.trim()) ?? 0,
      time: _time,
      type: _type,
      title: _title.text.trim(),
      location: _nullIfEmpty(_location),
      notes: _nullIfEmpty(_notes),
      estCost: costText.isEmpty ? null : double.tryParse(costText),
      category: _nullIfEmpty(_category),
      bookingRef: _nullIfEmpty(_bookingRef),
      bookingProvider: _nullIfEmpty(_bookingProvider),
      bookingStatus: _bookingStatus,
      optionsUrl: _nullIfEmpty(_optionsUrl),
    );
    await _runAndClose(() => widget.onSave(item));
  }

  Future<void> _delete() async {
    final ok = await confirmDialog(
      context,
      title: 'Delete this item?',
      message: 'It will be removed from your itinerary.',
      confirmLabel: 'Delete',
      destructive: true,
    );
    if (!ok || !mounted) return;
    await _runAndClose(widget.onDelete!);
  }

  Future<void> _runAndClose(Future<void> Function() action) async {
    setState(() => _busy = true);
    try {
      await action();
      if (mounted) Navigator.of(context).pop(true);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final maxDay = [widget.dayCount, _day, 1].reduce((a, b) => a > b ? a : b);
    final generalError = _error != null && _error!.fields.isEmpty ? _error!.message : null;

    return Padding(
      padding: EdgeInsets.only(bottom: MediaQuery.viewInsetsOf(context).bottom),
      child: Form(
        key: _formKey,
        child: ListView(
          shrinkWrap: true,
          padding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    _isEdit ? 'Edit item' : 'Add item',
                    style: Theme.of(context).textTheme.titleLarge,
                  ),
                ),
                if (_isEdit && widget.onDelete != null)
                  IconButton(
                    tooltip: 'Delete',
                    onPressed: _busy ? null : _delete,
                    icon: const Icon(Icons.delete_outline_rounded, color: AppColors.danger),
                  ),
              ],
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: LabeledDropdown<int>(
                    value: _day,
                    label: 'Day',
                    items: [
                      for (var d = 1; d <= maxDay + 1; d++)
                        DropdownMenuItem(value: d, child: Text('Day $d')),
                    ],
                    onChanged: (v) => setState(() => _day = v),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: InkWell(
                    onTap: _pickTime,
                    borderRadius: BorderRadius.circular(AppRadius.field),
                    child: InputDecorator(
                      decoration: InputDecoration(
                        labelText: 'Time',
                        suffixIcon: _time == null
                            ? const Icon(Icons.schedule_rounded)
                            : IconButton(
                                icon: const Icon(Icons.close_rounded, size: 18),
                                onPressed: () => setState(() => _time = null),
                              ),
                      ),
                      child: Text(_time ?? 'Any time'),
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            LabeledDropdown<String>(
              value: _type,
              label: 'Type',
              items: [
                for (final t in tripItemTypes)
                  DropdownMenuItem(
                    value: t,
                    child: Row(
                      children: [
                        Icon(tripItemIcon(t), size: 18, color: AppColors.tealDark),
                        const SizedBox(width: 8),
                        Text(Fmt.titleCase(t)),
                      ],
                    ),
                  ),
              ],
              onChanged: (v) => setState(() => _type = v),
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _title,
              textCapitalization: TextCapitalization.sentences,
              decoration: InputDecoration(labelText: 'Title', errorText: _error?.fieldError('title')),
              validator: (v) => (v == null || v.trim().isEmpty) ? 'Enter a title' : null,
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _location,
              textCapitalization: TextCapitalization.words,
              decoration: const InputDecoration(labelText: 'Location', prefixIcon: Icon(Icons.place_outlined)),
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _notes,
              maxLines: 3,
              textCapitalization: TextCapitalization.sentences,
              decoration: const InputDecoration(labelText: 'Notes', alignLabelWithHint: true),
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: TextFormField(
                    controller: _cost,
                    keyboardType: const TextInputType.numberWithOptions(decimal: true),
                    inputFormatters: [FilteringTextInputFormatter.allow(RegExp(r'[0-9.,]'))],
                    decoration: InputDecoration(
                      labelText: 'Estimated cost',
                      errorText: _error?.fieldError('est_cost'),
                    ),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: TextFormField(
                    controller: _category,
                    decoration: const InputDecoration(labelText: 'Category'),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _sortOrder,
              keyboardType: TextInputType.number,
              inputFormatters: [FilteringTextInputFormatter.digitsOnly],
              decoration: const InputDecoration(
                labelText: 'Order within the day',
                helperText: 'Lower numbers appear first',
              ),
            ),
            const SizedBox(height: 20),
            Text('Booking', style: Theme.of(context).textTheme.titleSmall),
            const SizedBox(height: 4),
            const Text(
              'Booked on a partner site? Keep the reference here.',
              style: TextStyle(fontSize: 12, color: AppColors.muted),
            ),
            const SizedBox(height: 12),
            LabeledDropdown<String>(
              value: _bookingStatus,
              label: 'Booking status',
              items: [
                for (final s in bookingStatuses)
                  DropdownMenuItem(value: s, child: Text(s == 'none' ? 'Not booked' : Fmt.titleCase(s))),
              ],
              onChanged: (v) => setState(() => _bookingStatus = v),
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: TextFormField(
                    controller: _bookingProvider,
                    decoration: const InputDecoration(labelText: 'Booked with'),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: TextFormField(
                    controller: _bookingRef,
                    decoration: InputDecoration(
                      labelText: 'Booking ref / PNR',
                      errorText: _error?.fieldError('booking_ref'),
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _optionsUrl,
              keyboardType: TextInputType.url,
              decoration: InputDecoration(
                labelText: 'Booking link (optional)',
                errorText: _error?.fieldError('options_url'),
              ),
              validator: (v) {
                final s = v?.trim() ?? '';
                if (s.isEmpty) return null;
                final uri = Uri.tryParse(s);
                return (uri == null || !uri.hasScheme) ? 'Enter a full link starting with https://' : null;
              },
            ),
            if (generalError != null) ...[
              const SizedBox(height: 12),
              Text(generalError, style: const TextStyle(color: AppColors.danger)),
            ],
            const SizedBox(height: 20),
            FilledButton(
              onPressed: _busy ? null : _save,
              child: _busy ? const ButtonSpinner() : Text(_isEdit ? 'Save changes' : 'Add to itinerary'),
            ),
          ],
        ),
      ),
    );
  }
}

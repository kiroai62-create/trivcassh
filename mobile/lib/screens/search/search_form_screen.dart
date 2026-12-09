import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/format.dart';
import '../../models/app_config.dart';
import '../../models/search_result.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/app_card.dart';
import '../../widgets/city_field.dart';
import '../../widgets/count_stepper.dart';
import '../../widgets/icons.dart';

/// Used only if `/app/config` returned no categories.
const _defaultCategories = [
  TravelCategory(key: 'flights', label: 'Flights', icon: 'flight'),
  TravelCategory(key: 'hotels', label: 'Hotels', icon: 'hotel'),
  TravelCategory(key: 'trains', label: 'Trains', icon: 'train'),
  TravelCategory(key: 'bus', label: 'Bus', icon: 'bus'),
  TravelCategory(key: 'cabs', label: 'Cabs', icon: 'cab'),
];

class SearchFormScreen extends ConsumerStatefulWidget {
  const SearchFormScreen({super.key, this.initialCategory});

  final String? initialCategory;

  @override
  ConsumerState<SearchFormScreen> createState() => _SearchFormScreenState();
}

class _SearchFormScreenState extends ConsumerState<SearchFormScreen> {
  final _formKey = GlobalKey<FormState>();
  final _origin = TextEditingController();
  final _destination = TextEditingController();
  String? _category;
  DateTime? _depart;
  DateTime? _return;
  int _travellers = 1;
  int _rooms = 1;

  @override
  void dispose() {
    _origin.dispose();
    _destination.dispose();
    super.dispose();
  }

  List<TravelCategory> get _categories {
    final fromConfig = ref.read(configValueProvider).categories;
    return fromConfig.isEmpty ? _defaultCategories : fromConfig;
  }

  TravelCategory _current(List<TravelCategory> all) {
    final key = _category ?? widget.initialCategory;
    for (final c in all) {
      if (c.key == key) return c;
    }
    return all.first;
  }

  Future<void> _pickDate({required bool isReturn}) async {
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final first = isReturn ? (_depart ?? today) : today;
    final initial = isReturn
        ? (_return ?? first.add(const Duration(days: 1)))
        : (_depart ?? today);
    final picked = await showDatePicker(
      context: context,
      initialDate: initial.isBefore(first) ? first : initial,
      firstDate: first,
      lastDate: today.add(const Duration(days: 365)),
    );
    if (picked == null) return;
    setState(() {
      if (isReturn) {
        _return = picked;
      } else {
        _depart = picked;
        if (_return != null && _return!.isBefore(picked)) _return = null;
      }
    });
  }

  void _swap() {
    final o = _origin.text;
    _origin.text = _destination.text;
    _destination.text = o;
  }

  void _submit(TravelCategory category) {
    if (!_formKey.currentState!.validate()) return;
    final params = SearchParams(
      category: category.key,
      origin: category.needsOrigin ? _origin.text.trim() : null,
      destination: _destination.text.trim(),
      departDate: _depart == null ? null : Fmt.apiDate(_depart!),
      returnDate: _return == null ? null : Fmt.apiDate(_return!),
      travellers: _travellers,
      rooms: category.needsRooms ? _rooms : null,
    );
    final query = Uri(queryParameters: params.toQuery()).query;
    context.push('/search/results?$query');
  }

  @override
  Widget build(BuildContext context) {
    ref.watch(configValueProvider);
    final categories = _categories;
    final category = _current(categories);
    final isStay = category.needsRooms;

    return Scaffold(
      appBar: AppBar(title: const Text('Search & compare')),
      body: SafeArea(
        child: Form(
          key: _formKey,
          child: ListView(
            padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
            children: [
              SizedBox(
                height: 44,
                child: ListView.separated(
                  scrollDirection: Axis.horizontal,
                  itemCount: categories.length,
                  separatorBuilder: (_, __) => const SizedBox(width: 8),
                  itemBuilder: (context, i) {
                    final c = categories[i];
                    return ChoiceChip(
                      avatar: Icon(categoryIcon(c.icon, c.key), size: 18),
                      label: Text(c.label),
                      selected: c.key == category.key,
                      onSelected: (_) => setState(() => _category = c.key),
                    );
                  },
                ),
              ),
              const SizedBox(height: 16),
              AppCard(
                child: Column(
                  children: [
                    if (category.needsOrigin) ...[
                      CityField(
                        controller: _origin,
                        label: 'From',
                        icon: Icons.trip_origin_rounded,
                        required: true,
                      ),
                      Align(
                        alignment: Alignment.centerRight,
                        child: IconButton(
                          tooltip: 'Swap',
                          onPressed: _swap,
                          icon: const Icon(Icons.swap_vert_rounded, color: AppColors.primary),
                        ),
                      ),
                    ],
                    CityField(
                      controller: _destination,
                      label: category.needsOrigin ? 'To' : 'City, area or property',
                      icon: Icons.place_outlined,
                      required: true,
                      textInputAction: TextInputAction.done,
                    ),
                    const SizedBox(height: 12),
                    Row(
                      children: [
                        Expanded(
                          child: _DateTile(
                            label: isStay ? 'Check-in' : 'Depart',
                            value: _depart,
                            onTap: () => _pickDate(isReturn: false),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: _DateTile(
                            label: isStay ? 'Check-out' : 'Return (optional)',
                            value: _return,
                            onTap: () => _pickDate(isReturn: true),
                            onClear: _return == null ? null : () => setState(() => _return = null),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    CountStepper(
                      label: 'Travellers',
                      icon: Icons.people_outline_rounded,
                      value: _travellers,
                      min: 1,
                      max: 20,
                      onChanged: (v) => setState(() => _travellers = v),
                    ),
                    if (isStay)
                      CountStepper(
                        label: 'Rooms',
                        icon: Icons.meeting_room_outlined,
                        value: _rooms,
                        min: 1,
                        max: 10,
                        onChanged: (v) => setState(() => _rooms = v),
                      ),
                  ],
                ),
              ),
              const SizedBox(height: 20),
              FilledButton.icon(
                onPressed: () => _submit(category),
                icon: const Icon(Icons.search_rounded),
                label: const Text('Compare prices'),
              ),
              const SizedBox(height: 12),
              const Text(
                'We compare partner prices. You book and pay on the partner site.',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 12, color: AppColors.muted),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _DateTile extends StatelessWidget {
  const _DateTile({required this.label, required this.value, required this.onTap, this.onClear});

  final String label;
  final DateTime? value;
  final VoidCallback onTap;
  final VoidCallback? onClear;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(AppRadius.field),
      child: InputDecorator(
        decoration: InputDecoration(
          labelText: label,
          prefixIcon: const Icon(Icons.event_outlined),
          suffixIcon: onClear == null
              ? null
              : IconButton(icon: const Icon(Icons.close_rounded, size: 18), onPressed: onClear),
        ),
        child: Text(
          value == null ? 'Any date' : Fmt.weekday(value),
          style: TextStyle(color: value == null ? AppColors.muted : AppColors.ink),
        ),
      ),
    );
  }
}

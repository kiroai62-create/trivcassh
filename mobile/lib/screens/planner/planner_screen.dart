import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api_client.dart';
import '../../core/format.dart';
import '../../models/trip.dart';
import '../../repositories/planner_repository.dart';
import '../../state/app_state.dart';
import '../../state/providers.dart';
import '../../theme.dart';
import '../../widgets/app_card.dart';
import '../../widgets/async_views.dart';
import '../../widgets/city_field.dart';
import '../../widgets/count_stepper.dart';

const plannerInterests = [
  'Sightseeing',
  'Food',
  'Culture',
  'Nature',
  'Adventure',
  'Beaches',
  'Shopping',
  'Nightlife',
  'Temples',
  'Wildlife',
  'Family',
  'Photography',
];

class PlannerScreen extends ConsumerStatefulWidget {
  const PlannerScreen({super.key, this.initialDestination});

  final String? initialDestination;

  @override
  ConsumerState<PlannerScreen> createState() => _PlannerScreenState();
}

class _PlannerScreenState extends ConsumerState<PlannerScreen> {
  final _formKey = GlobalKey<FormState>();
  final _destination = TextEditingController();
  final _origin = TextEditingController();
  final _budget = TextEditingController();
  final _notes = TextEditingController();
  DateTime? _startDate;
  double _days = 3;
  int _travellers = 2;
  String _pace = 'balanced';
  final Set<String> _interests = {};
  bool _generating = false;
  ApiException? _error;

  @override
  void initState() {
    super.initState();
    _destination.text = widget.initialDestination ?? '';
  }

  @override
  void didUpdateWidget(covariant PlannerScreen oldWidget) {
    super.didUpdateWidget(oldWidget);
    final d = widget.initialDestination;
    if (d != null && d.isNotEmpty && d != oldWidget.initialDestination) {
      _destination.text = d;
    }
  }

  @override
  void dispose() {
    for (final c in [_destination, _origin, _budget, _notes]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _pickStart() async {
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final picked = await showDatePicker(
      context: context,
      initialDate: _startDate ?? today.add(const Duration(days: 7)),
      firstDate: today,
      lastDate: today.add(const Duration(days: 365)),
    );
    if (picked != null) setState(() => _startDate = picked);
  }

  Future<void> _generate() async {
    FocusScope.of(context).unfocus();
    setState(() => _error = null);
    if (!_formKey.currentState!.validate()) return;
    final currency = ref.read(configValueProvider).currency;
    final request = PlannerRequest(
      destination: _destination.text,
      origin: _origin.text,
      startDate: _startDate,
      days: _days.round(),
      travellers: _travellers,
      budget: double.parse(_budget.text.replaceAll(',', '').trim()),
      currency: currency,
      interests: _interests.map((i) => i.toLowerCase()).toList(),
      pace: _pace,
      notes: _notes.text,
    );
    setState(() => _generating = true);
    try {
      final draft = await ref.read(plannerRepositoryProvider).generate(request);
      if (!mounted) return;
      ref.read(plannerDraftProvider.notifier).state = draft;
      setState(() => _generating = false);
      context.go('/planner/draft');
    } on ApiException catch (e) {
      if (mounted) {
        setState(() {
          _generating = false;
          _error = e;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final config = ref.watch(configValueProvider);
    final draft = ref.watch(plannerDraftProvider);

    if (!config.features.planner) {
      return Scaffold(
        appBar: AppBar(title: const Text('AI trip planner')),
        body: const EmptyView(
          icon: Icons.auto_awesome_outlined,
          title: 'The planner is taking a break',
          message: 'The AI trip planner is switched off right now. Please check back soon.',
        ),
      );
    }

    if (_generating) {
      return Scaffold(
        appBar: AppBar(title: const Text('AI trip planner')),
        body: LoadingView(
          message: 'Planning ${_days.round()} days in ${_destination.text.trim()}…\n'
              'This can take up to a minute.',
        ),
      );
    }

    return Scaffold(
      appBar: AppBar(
        title: const Text('AI trip planner'),
        actions: [
          if (draft != null)
            TextButton(
              onPressed: () => context.go('/planner/draft'),
              child: const Text('Last plan'),
            ),
        ],
      ),
      body: SafeArea(
        child: Form(
          key: _formKey,
          child: ListView(
            padding: const EdgeInsets.fromLTRB(16, 4, 16, 32),
            children: [
              const Text(
                'Tell us about your trip. The plan is free and works without an account; sign in to save it.',
                style: TextStyle(color: AppColors.muted),
              ),
              const SizedBox(height: 16),
              AppCard(
                child: Column(
                  children: [
                    CityField(
                      controller: _destination,
                      label: 'Where to?',
                      icon: Icons.place_outlined,
                      required: true,
                    ),
                    const SizedBox(height: 12),
                    CityField(
                      controller: _origin,
                      label: 'Starting from (optional)',
                      icon: Icons.trip_origin_rounded,
                    ),
                    const SizedBox(height: 12),
                    InkWell(
                      borderRadius: BorderRadius.circular(AppRadius.field),
                      onTap: _pickStart,
                      child: InputDecorator(
                        decoration: InputDecoration(
                          labelText: 'Start date (optional)',
                          prefixIcon: const Icon(Icons.event_outlined),
                          suffixIcon: _startDate == null
                              ? null
                              : IconButton(
                                  icon: const Icon(Icons.close_rounded, size: 18),
                                  onPressed: () => setState(() => _startDate = null),
                                ),
                        ),
                        child: Text(
                          _startDate == null ? 'Flexible' : Fmt.weekday(_startDate),
                          style: TextStyle(color: _startDate == null ? AppColors.muted : AppColors.ink),
                        ),
                      ),
                    ),
                    const SizedBox(height: 16),
                    Row(
                      children: [
                        const Icon(Icons.calendar_month_outlined, color: AppColors.muted),
                        const SizedBox(width: 12),
                        const Expanded(child: Text('Days')),
                        Text('${_days.round()}', style: const TextStyle(fontWeight: FontWeight.w700)),
                      ],
                    ),
                    Slider(
                      value: _days,
                      min: 1,
                      max: 14,
                      divisions: 13,
                      label: '${_days.round()} days',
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
                      controller: _budget,
                      keyboardType: const TextInputType.numberWithOptions(decimal: true),
                      inputFormatters: [FilteringTextInputFormatter.allow(RegExp(r'[0-9.,]'))],
                      decoration: InputDecoration(
                        labelText: 'Total budget (${config.currency})',
                        prefixIcon: const Icon(Icons.currency_rupee_rounded),
                        errorText: _error?.fieldError('budget'),
                      ),
                      validator: (v) {
                        final n = double.tryParse((v ?? '').replaceAll(',', '').trim());
                        if (n == null) return 'Enter your budget';
                        if (n <= 0) return 'Budget must be more than 0';
                        return null;
                      },
                    ),
                  ],
                ),
              ),
              const SectionHeader('Interests', padding: EdgeInsets.fromLTRB(4, 20, 4, 8)),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  for (final i in plannerInterests)
                    FilterChip(
                      label: Text(i),
                      selected: _interests.contains(i),
                      onSelected: (on) => setState(() => on ? _interests.add(i) : _interests.remove(i)),
                    ),
                ],
              ),
              const SectionHeader('Pace', padding: EdgeInsets.fromLTRB(4, 20, 4, 8)),
              SegmentedButton<String>(
                segments: [
                  for (final p in tripPaces) ButtonSegment(value: p, label: Text(Fmt.titleCase(p))),
                ],
                selected: {_pace},
                onSelectionChanged: (s) => setState(() => _pace = s.first),
                showSelectedIcon: false,
              ),
              const SizedBox(height: 16),
              TextFormField(
                controller: _notes,
                maxLines: 3,
                maxLength: 500,
                textCapitalization: TextCapitalization.sentences,
                decoration: const InputDecoration(
                  labelText: 'Anything else? (optional)',
                  hintText: 'e.g. vegetarian food, travelling with grandparents, no early mornings',
                  alignLabelWithHint: true,
                ),
              ),
              if (_error != null) ...[
                const SizedBox(height: 8),
                ErrorView(error: _error!, compact: true),
              ],
              const SizedBox(height: 12),
              FilledButton.icon(
                onPressed: _generate,
                icon: const Icon(Icons.auto_awesome),
                label: const Text('Generate my plan'),
              ),
              const SizedBox(height: 8),
              const Text(
                'AI plans are suggestions. All costs are estimates.',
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

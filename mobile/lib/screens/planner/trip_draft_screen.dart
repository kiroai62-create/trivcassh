import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/format.dart';
import '../../models/trip.dart';
import '../../router.dart';
import '../../state/app_state.dart';
import '../../state/auth_state.dart';
import '../../state/providers.dart';
import '../../theme.dart';
import '../../widgets/app_card.dart';
import '../../widgets/async_views.dart';
import '../../widgets/deal_widgets.dart';
import '../../widgets/trip_item_tile.dart';
import '../auth/auth_common.dart';

/// Shows the planner output (an unsaved TripDraft) and saves it to /trips.
class TripDraftScreen extends ConsumerStatefulWidget {
  const TripDraftScreen({super.key});

  @override
  ConsumerState<TripDraftScreen> createState() => _TripDraftScreenState();
}

class _TripDraftScreenState extends ConsumerState<TripDraftScreen> {
  bool _saving = false;

  Future<void> _save(Trip draft) async {
    if (!ref.read(authProvider).isAuthenticated) {
      final ok = await context.push<bool>(loginLocation());
      if (ok != true || !mounted) return;
      if (!ref.read(authProvider).isAuthenticated) return;
    }
    setState(() => _saving = true);
    try {
      final trip = await ref.read(tripRepositoryProvider).saveDraft(draft);
      if (!mounted) return;
      ref.read(plannerDraftProvider.notifier).state = null;
      showSnack(context, 'Trip saved');
      final id = trip.id;
      context.go(id == null ? '/trips' : '/trips/$id');
    } catch (e) {
      if (mounted) showErrorSnack(context, e);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final draft = ref.watch(plannerDraftProvider);
    if (draft == null) {
      return Scaffold(
        appBar: AppBar(title: const Text('Your plan')),
        body: EmptyView(
          icon: Icons.auto_awesome_outlined,
          title: 'No plan yet',
          message: 'Generate a free AI itinerary to see it here.',
          action: FilledButton(
            onPressed: () => context.go('/planner'),
            child: const Text('Open planner'),
          ),
        ),
      );
    }

    return Scaffold(
      appBar: AppBar(
        title: const Text('Your plan'),
        actions: [
          TextButton(onPressed: () => context.go('/planner'), child: const Text('Edit inputs')),
        ],
      ),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(16, 4, 16, 120),
        children: [
          _SummaryCard(trip: draft),
          if (draft.disclaimer != null) ...[
            const SizedBox(height: 12),
            DisclaimerBox(draft.disclaimer!),
          ],
          if (draft.tips.isNotEmpty) ...[
            const SectionHeader('Tips', padding: EdgeInsets.fromLTRB(4, 20, 4, 8)),
            AppCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  for (final tip in draft.tips)
                    Padding(
                      padding: const EdgeInsets.symmetric(vertical: 4),
                      child: Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Icon(Icons.lightbulb_outline_rounded, size: 18, color: AppColors.deal),
                          const SizedBox(width: 8),
                          Expanded(child: Text(tip)),
                        ],
                      ),
                    ),
                ],
              ),
            ),
          ],
          const SectionHeader('Day by day', padding: EdgeInsets.fromLTRB(4, 20, 4, 8)),
          for (final day in draft.days) _DraftDay(day: day, currency: draft.currency),
          if (draft.checklist.isNotEmpty) ...[
            const SectionHeader('Checklist', padding: EdgeInsets.fromLTRB(4, 20, 4, 8)),
            AppCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  for (final c in draft.checklist)
                    Padding(
                      padding: const EdgeInsets.symmetric(vertical: 3),
                      child: Row(
                        children: [
                          Icon(
                            c.kind == 'essential' ? Icons.verified_outlined : Icons.backpack_outlined,
                            size: 18,
                            color: AppColors.muted,
                          ),
                          const SizedBox(width: 8),
                          Expanded(child: Text(c.title)),
                        ],
                      ),
                    ),
                ],
              ),
            ),
          ],
        ],
      ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
          child: FilledButton.icon(
            onPressed: _saving ? null : () => _save(draft),
            icon: _saving ? const ButtonSpinner() : const Icon(Icons.bookmark_add_outlined),
            label: Text(ref.watch(authProvider).isAuthenticated ? 'Save trip' : 'Sign in & save trip'),
          ),
        ),
      ),
    );
  }
}

class _SummaryCard extends StatelessWidget {
  const _SummaryCard({required this.trip});

  final Trip trip;

  @override
  Widget build(BuildContext context) {
    final days = trip.daysCount > 0 ? trip.daysCount : trip.days.length;
    return AppCard(
      gradient: const LinearGradient(
        colors: [AppColors.primary, AppColors.teal],
        begin: Alignment.topLeft,
        end: Alignment.bottomRight,
      ),
      padding: const EdgeInsets.all(20),
      child: DefaultTextStyle.merge(
        style: const TextStyle(color: Colors.white),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(trip.title, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w700, color: Colors.white)),
            const SizedBox(height: 4),
            Text(
              [
                if (trip.origin != null) '${trip.origin} → ${trip.destination}' else trip.destination,
                '$days day${days == 1 ? '' : 's'}',
                '${trip.travellers} traveller${trip.travellers == 1 ? '' : 's'}',
              ].join(' · '),
            ),
            if (trip.startDate != null) ...[
              const SizedBox(height: 2),
              Text(Fmt.dateRange(trip.startDate, trip.endDate)),
            ],
            const SizedBox(height: 16),
            Row(
              children: [
                Expanded(
                  child: _Metric(
                    label: 'Estimated total',
                    value: Fmt.money(trip.totals.estimated, currency: trip.currency),
                  ),
                ),
                if (trip.budget != null)
                  Expanded(
                    child: _Metric(
                      label: 'Your budget',
                      value: Fmt.money(trip.budget, currency: trip.currency),
                    ),
                  ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _Metric extends StatelessWidget {
  const _Metric({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(label, style: const TextStyle(fontSize: 12, color: Color(0xE6FFFFFF))),
        Text(value, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: Colors.white)),
      ],
    );
  }
}

class _DraftDay extends StatelessWidget {
  const _DraftDay({required this.day, required this.currency});

  final TripDay day;
  final String currency;

  @override
  Widget build(BuildContext context) {
    final est = day.items.fold<double>(0, (sum, i) => sum + (i.estCost ?? 0));
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: AppCard(
        padding: EdgeInsets.zero,
        child: Theme(
          data: Theme.of(context).copyWith(dividerColor: Colors.transparent),
          child: ExpansionTile(
            initiallyExpanded: day.day == 1,
            shape: const RoundedRectangleBorder(),
            collapsedShape: const RoundedRectangleBorder(),
            tilePadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
            childrenPadding: const EdgeInsets.fromLTRB(12, 0, 12, 12),
            title: Text(
              'Day ${day.day}${day.title == null ? '' : ' · ${day.title}'}',
              style: Theme.of(context).textTheme.titleSmall,
            ),
            subtitle: Text(
              [
                if (day.date != null) Fmt.weekday(day.date),
                '${day.items.length} item${day.items.length == 1 ? '' : 's'}',
                if (est > 0) 'Estimated ${Fmt.money(est, currency: currency)}',
              ].join(' · '),
              style: const TextStyle(fontSize: 12, color: AppColors.muted),
            ),
            children: [
              for (final item in day.items)
                Padding(
                  padding: const EdgeInsets.only(top: 10),
                  child: TripItemTile(item: item, currency: currency),
                ),
            ],
          ),
        ),
      ),
    );
  }
}

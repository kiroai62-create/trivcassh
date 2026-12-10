import 'package:flutter/material.dart';

import '../../core/format.dart';
import '../../models/trip.dart';
import '../../theme.dart';
import '../../widgets/async_views.dart';
import '../../widgets/trip_item_tile.dart';
import 'trip_actions.dart';
import 'trip_item_sheet.dart';

class ItineraryTab extends StatelessWidget {
  const ItineraryTab({super.key, required this.trip, required this.actions});

  final Trip trip;
  final TripActions actions;

  /// Day numbers to show: every day of the trip plus any day that has items.
  List<int> get _dayNumbers {
    final set = <int>{for (var d = 1; d <= trip.daysCount; d++) d, for (final d in trip.days) d.day};
    final list = set.toList()..sort();
    return list;
  }

  int get _dayCount {
    final days = _dayNumbers;
    return days.isEmpty ? 1 : days.last;
  }

  Future<void> _addItem(BuildContext context, int day) async {
    await showTripItemSheet(
      context,
      defaultDay: day,
      dayCount: _dayCount,
      onSave: (item) async {
        await actions.repo.addItem(actions.tripId, item);
        await actions.reload();
      },
    );
  }

  Future<void> _editItem(BuildContext context, TripItem item) async {
    final id = item.id;
    if (id == null) return;
    await showTripItemSheet(
      context,
      initial: item,
      defaultDay: item.day,
      dayCount: _dayCount,
      onSave: (updated) async {
        await actions.repo.updateItem(actions.tripId, id, updated);
        await actions.reload();
      },
      onDelete: () async {
        await actions.repo.deleteItem(actions.tripId, id);
        await actions.reload();
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    final byDay = {for (final d in trip.days) d.day: d};
    final days = _dayNumbers;

    if (days.isEmpty) {
      return EmptyView(
        icon: Icons.event_note_outlined,
        title: 'Your itinerary is empty',
        message: 'Add activities, stays, transport and food stops day by day.',
        action: FilledButton.icon(
          onPressed: () => _addItem(context, 1),
          icon: const Icon(Icons.add_rounded),
          label: const Text('Add first item'),
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: actions.reload,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 32),
        children: [
          if (trip.tips.isNotEmpty) _TipsCard(tips: trip.tips),
          for (final dayNumber in days) ...[
            _DayHeader(
              day: byDay[dayNumber] ?? TripDay(day: dayNumber, date: _dateFor(dayNumber)),
              currency: trip.currency,
              onAdd: () => _addItem(context, dayNumber),
            ),
            if ((byDay[dayNumber]?.items ?? const <TripItem>[]).isEmpty)
              const Padding(
                padding: EdgeInsets.only(bottom: 8),
                child: Text('Nothing planned yet.', style: TextStyle(color: AppColors.muted)),
              )
            else
              for (final item in byDay[dayNumber]!.items)
                Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: TripItemTile(
                    item: item,
                    currency: trip.currency,
                    onTap: () => _editItem(context, item),
                  ),
                ),
          ],
        ],
      ),
    );
  }

  DateTime? _dateFor(int day) => trip.startDate?.add(Duration(days: day - 1));
}

class _DayHeader extends StatelessWidget {
  const _DayHeader({required this.day, required this.currency, required this.onAdd});

  final TripDay day;
  final String currency;
  final VoidCallback onAdd;

  @override
  Widget build(BuildContext context) {
    final est = day.items.fold<double>(0, (sum, i) => sum + (i.estCost ?? 0));
    final sub = [
      if (day.date != null) Fmt.weekday(day.date),
      if (est > 0) 'Estimated ${Fmt.money(est, currency: currency)}',
    ].join(' · ');
    return Padding(
      padding: const EdgeInsets.fromLTRB(0, 12, 0, 8),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Day ${day.day}${day.title == null ? '' : ' · ${day.title}'}',
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                if (sub.isNotEmpty)
                  Text(sub, style: const TextStyle(fontSize: 12, color: AppColors.muted)),
              ],
            ),
          ),
          IconButton.filledTonal(
            tooltip: 'Add to day ${day.day}',
            onPressed: onAdd,
            icon: const Icon(Icons.add_rounded),
          ),
        ],
      ),
    );
  }
}

class _TipsCard extends StatelessWidget {
  const _TipsCard({required this.tips});

  final List<String> tips;

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: const EdgeInsets.only(top: 4, bottom: 8),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppColors.deal.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(AppRadius.card),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('Tips', style: TextStyle(fontWeight: FontWeight.w700)),
          const SizedBox(height: 6),
          for (final t in tips)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 2),
              child: Text('• $t'),
            ),
        ],
      ),
    );
  }
}

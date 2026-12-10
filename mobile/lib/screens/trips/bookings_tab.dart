import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../models/trip.dart';
import '../../theme.dart';
import '../../widgets/async_views.dart';
import '../../widgets/trip_item_tile.dart';
import 'trip_actions.dart';
import 'trip_item_sheet.dart';

/// Itinerary items the user has booked (status `booked` or a booking ref).
class BookingsTab extends StatelessWidget {
  const BookingsTab({super.key, required this.trip, required this.actions});

  final Trip trip;
  final TripActions actions;

  Future<void> _edit(BuildContext context, TripItem item) async {
    final id = item.id;
    if (id == null) return;
    final dayCount = trip.days.isEmpty ? trip.daysCount : trip.days.last.day;
    await showTripItemSheet(
      context,
      initial: item,
      defaultDay: item.day,
      dayCount: dayCount > trip.daysCount ? dayCount : trip.daysCount,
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
    final booked = trip.allItems.where((i) => i.isBooked).toList();

    if (booked.isEmpty) {
      return RefreshIndicator(
        onRefresh: actions.reload,
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          children: [
            const SizedBox(height: 48),
            EmptyView(
              icon: Icons.confirmation_number_outlined,
              title: 'No bookings on this trip',
              message: 'After booking on a partner site, edit the itinerary item, set the status to '
                  '"Booked" and add the booking reference to keep it here.',
              action: OutlinedButton(
                onPressed: () => context.go('/wallet'),
                child: const Text('See cashback-tracked bookings'),
              ),
            ),
          ],
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: actions.reload,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 32),
        children: [
          const Text(
            'Bookings are made and paid on partner sites. These are the references you saved.',
            style: TextStyle(fontSize: 12, color: AppColors.muted),
          ),
          const SizedBox(height: 12),
          for (final item in booked)
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Padding(
                    padding: const EdgeInsets.only(left: 4, bottom: 4),
                    child: Text('Day ${item.day}', style: const TextStyle(fontSize: 12, color: AppColors.muted)),
                  ),
                  TripItemTile(item: item, currency: trip.currency, onTap: () => _edit(context, item)),
                ],
              ),
            ),
        ],
      ),
    );
  }
}

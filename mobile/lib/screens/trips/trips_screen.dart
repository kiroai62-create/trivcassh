import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/format.dart';
import '../../models/trip.dart';
import '../../state/app_state.dart';
import '../../state/providers.dart';
import '../../theme.dart';
import '../../widgets/app_card.dart';
import '../../widgets/async_views.dart';
import '../../widgets/paginated_list.dart';
import 'trip_form_sheet.dart';

class TripsScreen extends ConsumerStatefulWidget {
  const TripsScreen({super.key});

  @override
  ConsumerState<TripsScreen> createState() => _TripsScreenState();
}

class _TripsScreenState extends ConsumerState<TripsScreen> {
  int _reload = 0;

  void _refreshList() => setState(() => _reload++);

  Future<void> _openTrip(String id) async {
    await context.push('/trips/$id');
    // The trip may have been edited or deleted.
    if (mounted) _refreshList();
  }

  Future<void> _newTrip() async {
    final planner = ref.read(configValueProvider).features.planner;
    final choice = await showModalBottomSheet<String>(
      context: context,
      showDragHandle: true,
      builder: (context) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            if (planner)
              ListTile(
                leading: const Icon(Icons.auto_awesome, color: AppColors.primary),
                title: const Text('Plan with AI'),
                subtitle: const Text('Free day-by-day itinerary in under a minute'),
                onTap: () => Navigator.of(context).pop('ai'),
              ),
            ListTile(
              leading: const Icon(Icons.edit_note_rounded, color: AppColors.tealDark),
              title: const Text('Blank trip'),
              subtitle: const Text('Start empty and add your own plans'),
              onTap: () => Navigator.of(context).pop('manual'),
            ),
            const SizedBox(height: 12),
          ],
        ),
      ),
    );
    if (!mounted || choice == null) return;
    if (choice == 'ai') {
      context.go('/planner');
      return;
    }
    final currency = ref.read(configValueProvider).currency;
    final trip = await showTripFormSheet<Trip>(
      context,
      title: 'New trip',
      submitLabel: 'Create trip',
      onSubmit: (fields) =>
          ref.read(tripRepositoryProvider).create({...fields, 'currency': currency}),
    );
    if (!mounted || trip == null) return;
    _refreshList();
    if (trip.id != null) await _openTrip(trip.id!);
  }

  @override
  Widget build(BuildContext context) {
    final repo = ref.watch(tripRepositoryProvider);
    return Scaffold(
      appBar: AppBar(title: const Text('My trips')),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _newTrip,
        icon: const Icon(Icons.add_rounded),
        label: const Text('New trip'),
      ),
      body: PaginatedListView<Trip>(
        key: ValueKey(_reload),
        fetch: (page) => repo.list(page: page),
        itemBuilder: (context, trip) => _TripCard(
          trip: trip,
          onTap: trip.id == null ? null : () => _openTrip(trip.id!),
        ),
        empty: EmptyView(
          icon: Icons.luggage_outlined,
          title: 'No trips yet',
          message: 'Plan one with AI or start a blank trip to keep your itinerary, budget and checklist together.',
          action: FilledButton.icon(
            onPressed: _newTrip,
            icon: const Icon(Icons.add_rounded),
            label: const Text('New trip'),
          ),
        ),
      ),
    );
  }
}

class _TripCard extends StatelessWidget {
  const _TripCard({required this.trip, this.onTap});

  final Trip trip;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final days = trip.daysCount;
    return AppCard(
      onTap: onTap,
      child: Row(
        children: [
          Container(
            width: 52,
            height: 52,
            decoration: BoxDecoration(
              gradient: const LinearGradient(colors: [AppColors.primary, AppColors.teal]),
              borderRadius: BorderRadius.circular(16),
            ),
            child: Icon(
              trip.source == 'ai' ? Icons.auto_awesome : Icons.luggage_rounded,
              color: Colors.white,
            ),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(trip.title, style: Theme.of(context).textTheme.titleSmall, maxLines: 1, overflow: TextOverflow.ellipsis),
                const SizedBox(height: 2),
                Text(
                  [
                    trip.destination,
                    if (days > 0) '$days day${days == 1 ? '' : 's'}',
                    '${trip.travellers} traveller${trip.travellers == 1 ? '' : 's'}',
                  ].where((s) => s.isNotEmpty).join(' · '),
                  style: const TextStyle(fontSize: 13, color: AppColors.muted),
                ),
                const SizedBox(height: 2),
                Text(
                  Fmt.dateRange(trip.startDate, trip.endDate),
                  style: const TextStyle(fontSize: 12, color: AppColors.muted),
                ),
              ],
            ),
          ),
          if (trip.isShared) const Icon(Icons.link_rounded, size: 18, color: AppColors.muted),
          const Icon(Icons.chevron_right_rounded, color: AppColors.muted),
        ],
      ),
    );
  }
}

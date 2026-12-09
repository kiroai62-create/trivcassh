import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/format.dart';
import '../../core/launch.dart';
import '../../models/trip.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/async_views.dart';
import '../../widgets/dialogs.dart';
import 'bookings_tab.dart';
import 'budget_tab.dart';
import 'checklist_tab.dart';
import 'itinerary_tab.dart';
import 'trip_actions.dart';
import 'trip_form_sheet.dart';

enum _MenuAction { edit, share, pdf, delete }

class TripDetailScreen extends ConsumerStatefulWidget {
  const TripDetailScreen({super.key, required this.tripId});

  final String tripId;

  @override
  ConsumerState<TripDetailScreen> createState() => _TripDetailScreenState();
}

class _TripDetailScreenState extends ConsumerState<TripDetailScreen> {
  late final TripActions _actions = TripActions(ref, widget.tripId);
  bool _downloading = false;

  Future<void> _onMenu(_MenuAction action, Trip trip) async {
    switch (action) {
      case _MenuAction.edit:
        await _editDetails(trip);
      case _MenuAction.share:
        await _shareSheet(trip);
      case _MenuAction.pdf:
        await _pdf(trip);
      case _MenuAction.delete:
        await _delete(trip);
    }
  }

  Future<void> _editDetails(Trip trip) async {
    final updated = await showTripFormSheet<Trip>(
      context,
      initial: trip,
      title: 'Edit trip details',
      submitLabel: 'Save',
      onSubmit: (fields) => _actions.repo.update(widget.tripId, fields),
    );
    if (updated != null && mounted) {
      ref.invalidate(tripProvider(widget.tripId));
      showSnack(context, 'Trip updated');
    }
  }

  Future<void> _shareSheet(Trip trip) async {
    await showModalBottomSheet<void>(
      context: context,
      showDragHandle: true,
      builder: (_) => _ShareSheet(trip: trip, actions: _actions),
    );
  }

  Future<void> _pdf(Trip trip) async {
    // A shared trip has a public page; open its PDF in the browser.
    if (trip.isShared) {
      await openExternal(context, _sharedPdfUrl(trip.shareUrl!));
      return;
    }
    setState(() => _downloading = true);
    try {
      final file = await _actions.repo.downloadPdf(widget.tripId, fileLabel: trip.title);
      if (!mounted) return;
      await showDialog<void>(
        context: context,
        builder: (dialogContext) => AlertDialog(
          title: const Text('PDF downloaded'),
          content: Text(
            'Saved to the app\'s storage:\n${file.path}\n\n'
            'To open it in a PDF viewer or send it to someone, turn on the share link '
            'and open the PDF in your browser.',
          ),
          actions: [
            TextButton(
              onPressed: () {
                Clipboard.setData(ClipboardData(text: file.path));
                Navigator.of(dialogContext).pop();
                showSnack(context, 'File path copied');
              },
              child: const Text('Copy path'),
            ),
            FilledButton(
              onPressed: () {
                Navigator.of(dialogContext).pop();
                _shareSheet(trip);
              },
              child: const Text('Share link'),
            ),
          ],
        ),
      );
    } catch (e) {
      if (mounted) showErrorSnack(context, e);
    } finally {
      if (mounted) setState(() => _downloading = false);
    }
  }

  Future<void> _delete(Trip trip) async {
    final ok = await confirmDialog(
      context,
      title: 'Delete "${trip.title}"?',
      message: 'This permanently removes the itinerary, budget and checklist.',
      confirmLabel: 'Delete trip',
      destructive: true,
    );
    if (!ok || !mounted) return;
    try {
      await _actions.repo.delete(widget.tripId);
      if (!mounted) return;
      showSnack(context, 'Trip deleted');
      if (context.canPop()) {
        context.pop();
      } else {
        context.go('/trips');
      }
    } catch (e) {
      if (mounted) showErrorSnack(context, e);
    }
  }

  @override
  Widget build(BuildContext context) {
    final value = ref.watch(tripProvider(widget.tripId));
    final trip = value.valueOrNull;

    return DefaultTabController(
      length: 4,
      child: Scaffold(
        appBar: AppBar(
          title: trip == null
              ? const Text('Trip')
              : Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(trip.title, maxLines: 1, overflow: TextOverflow.ellipsis),
                    Text(
                      [
                        trip.destination,
                        Fmt.dateRange(trip.startDate, trip.endDate),
                      ].where((s) => s.isNotEmpty).join(' · '),
                      style: const TextStyle(fontSize: 12, color: AppColors.muted, fontWeight: FontWeight.w400),
                    ),
                  ],
                ),
          actions: [
            if (_downloading)
              const Padding(
                padding: EdgeInsets.all(16),
                child: SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2)),
              ),
            if (trip != null)
              PopupMenuButton<_MenuAction>(
                onSelected: (a) => _onMenu(a, trip),
                itemBuilder: (_) => [
                  const PopupMenuItem(
                    value: _MenuAction.edit,
                    child: ListTile(leading: Icon(Icons.edit_outlined), title: Text('Edit trip details')),
                  ),
                  PopupMenuItem(
                    value: _MenuAction.share,
                    child: ListTile(
                      leading: const Icon(Icons.link_rounded),
                      title: Text(trip.isShared ? 'Share link (on)' : 'Share link'),
                    ),
                  ),
                  const PopupMenuItem(
                    value: _MenuAction.pdf,
                    child: ListTile(leading: Icon(Icons.picture_as_pdf_outlined), title: Text('Download PDF')),
                  ),
                  const PopupMenuItem(
                    value: _MenuAction.delete,
                    child: ListTile(
                      leading: Icon(Icons.delete_outline_rounded, color: AppColors.danger),
                      title: Text('Delete trip', style: TextStyle(color: AppColors.danger)),
                    ),
                  ),
                ],
              ),
          ],
          bottom: const TabBar(
            isScrollable: false,
            tabs: [
              Tab(text: 'Itinerary'),
              Tab(text: 'Budget'),
              Tab(text: 'Checklist'),
              Tab(text: 'Bookings'),
            ],
          ),
        ),
        body: value.when(
          loading: () => const LoadingView(),
          error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(tripProvider(widget.tripId))),
          data: (trip) => TabBarView(
            children: [
              ItineraryTab(trip: trip, actions: _actions),
              BudgetTab(trip: trip, actions: _actions),
              ChecklistTab(trip: trip, actions: _actions),
              BookingsTab(trip: trip, actions: _actions),
            ],
          ),
        ),
      ),
    );
  }
}

/// PDF of a shared trip: `{share_url}/pdf`.
String _sharedPdfUrl(String shareUrl) {
  final base = shareUrl.endsWith('/') ? shareUrl.substring(0, shareUrl.length - 1) : shareUrl;
  return '$base/pdf';
}

class _ShareSheet extends ConsumerStatefulWidget {
  const _ShareSheet({required this.trip, required this.actions});

  final Trip trip;
  final TripActions actions;

  @override
  ConsumerState<_ShareSheet> createState() => _ShareSheetState();
}

class _ShareSheetState extends ConsumerState<_ShareSheet> {
  late String? _url = widget.trip.shareUrl;
  bool _busy = false;

  Future<void> _toggle(bool enabled) async {
    setState(() => _busy = true);
    try {
      final url = await widget.actions.repo.setSharing(widget.actions.tripId, enabled: enabled);
      ref.invalidate(tripProvider(widget.actions.tripId));
      if (mounted) setState(() => _url = enabled ? url : null);
    } catch (e) {
      if (mounted) showErrorSnack(context, e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  void _copy() {
    final url = _url;
    if (url == null) return;
    Clipboard.setData(ClipboardData(text: url));
    showSnack(context, 'Link copied');
  }

  @override
  Widget build(BuildContext context) {
    final url = _url;
    return SafeArea(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('Share this trip', style: Theme.of(context).textTheme.titleLarge),
            const SizedBox(height: 8),
            SwitchListTile(
              contentPadding: EdgeInsets.zero,
              value: url != null,
              onChanged: _busy ? null : _toggle,
              title: const Text('Public link'),
              subtitle: const Text('Anyone with the link can view the itinerary (read-only).'),
            ),
            if (url != null) ...[
              const SizedBox(height: 8),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: AppColors.bg,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: AppColors.border),
                ),
                child: SelectableText(url, style: const TextStyle(fontSize: 13)),
              ),
              const SizedBox(height: 12),
              Row(
                children: [
                  Expanded(
                    child: FilledButton.icon(
                      onPressed: _copy,
                      icon: const Icon(Icons.copy_rounded),
                      label: const Text('Copy link'),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: () => openExternal(context, _sharedPdfUrl(url)),
                      icon: const Icon(Icons.picture_as_pdf_outlined),
                      label: const Text('Open PDF'),
                    ),
                  ),
                ],
              ),
            ],
          ],
        ),
      ),
    );
  }
}

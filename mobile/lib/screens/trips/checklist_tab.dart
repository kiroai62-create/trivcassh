import 'package:flutter/material.dart';

import '../../models/trip.dart';
import '../../theme.dart';
import '../../widgets/app_card.dart';
import '../../widgets/dialogs.dart';
import 'trip_actions.dart';

class ChecklistTab extends StatefulWidget {
  const ChecklistTab({super.key, required this.trip, required this.actions});

  final Trip trip;
  final TripActions actions;

  @override
  State<ChecklistTab> createState() => _ChecklistTabState();
}

class _ChecklistTabState extends State<ChecklistTab> {
  /// Optimistic checkbox values until the refreshed trip arrives.
  final Map<String, bool> _pending = {};

  @override
  void didUpdateWidget(covariant ChecklistTab oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (!identical(oldWidget.trip, widget.trip)) _pending.clear();
  }

  Future<void> _toggle(ChecklistItem item, bool checked) async {
    final id = item.id;
    if (id == null) return;
    setState(() => _pending[id] = checked);
    final ok = await widget.actions.run(
      context,
      (repo) => repo.updateChecklistItem(widget.actions.tripId, id, checked: checked),
    );
    if (!ok && mounted) setState(() => _pending.remove(id));
  }

  Future<void> _add(String kind) async {
    final title = await textInputDialog(
      context,
      title: kind == 'packing' ? 'Add to packing list' : 'Add an essential',
      label: kind == 'packing' ? 'e.g. Power bank' : 'e.g. Carry ID proof',
      confirmLabel: 'Add',
    );
    if (title == null || !mounted) return;
    await widget.actions.run(
      context,
      (repo) => repo.addChecklistItem(widget.actions.tripId, kind: kind, title: title),
    );
  }

  Future<void> _rename(ChecklistItem item) async {
    final id = item.id;
    if (id == null) return;
    final title = await textInputDialog(context, title: 'Rename', label: 'Item', initial: item.title);
    if (title == null || title == item.title || !mounted) return;
    await widget.actions.run(
      context,
      (repo) => repo.updateChecklistItem(widget.actions.tripId, id, title: title),
    );
  }

  Future<void> _delete(ChecklistItem item) async {
    final id = item.id;
    if (id == null) return;
    final ok = await confirmDialog(
      context,
      title: 'Remove "${item.title}"?',
      confirmLabel: 'Remove',
      destructive: true,
    );
    if (!ok || !mounted) return;
    await widget.actions.run(
      context,
      (repo) => repo.deleteChecklistItem(widget.actions.tripId, id),
      success: 'Removed',
    );
  }

  @override
  Widget build(BuildContext context) {
    final items = widget.trip.checklist;
    return RefreshIndicator(
      onRefresh: widget.actions.reload,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 32),
        children: [
          _section('Packing', 'packing', Icons.backpack_outlined, items),
          const SizedBox(height: 16),
          _section('Essentials', 'essential', Icons.verified_outlined, items),
        ],
      ),
    );
  }

  Widget _section(String title, String kind, IconData icon, List<ChecklistItem> all) {
    final items = all.where((i) => i.kind == kind).toList();
    final done = items.where((i) => _pending[i.id] ?? i.checked).length;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Icon(icon, color: AppColors.tealDark),
            const SizedBox(width: 8),
            Expanded(
              child: Text(
                items.isEmpty ? title : '$title  ($done/${items.length})',
                style: Theme.of(context).textTheme.titleMedium,
              ),
            ),
            TextButton.icon(
              onPressed: () => _add(kind),
              icon: const Icon(Icons.add_rounded),
              label: const Text('Add'),
            ),
          ],
        ),
        const SizedBox(height: 6),
        if (items.isEmpty)
          Padding(
            padding: const EdgeInsets.symmetric(vertical: 12),
            child: Text(
              kind == 'packing' ? 'Nothing on your packing list yet.' : 'No essentials added yet.',
              style: const TextStyle(color: AppColors.muted),
            ),
          )
        else
          AppCard(
            padding: EdgeInsets.zero,
            child: Column(
              children: [
                for (final item in items)
                  CheckboxListTile(
                    value: _pending[item.id] ?? item.checked,
                    controlAffinity: ListTileControlAffinity.leading,
                    onChanged: item.id == null ? null : (v) => _toggle(item, v ?? false),
                    title: GestureDetector(
                      onLongPress: () => _rename(item),
                      child: Text(
                        item.title,
                        style: TextStyle(
                          decoration: (_pending[item.id] ?? item.checked) ? TextDecoration.lineThrough : null,
                          color: (_pending[item.id] ?? item.checked) ? AppColors.muted : AppColors.ink,
                        ),
                      ),
                    ),
                    secondary: IconButton(
                      tooltip: 'Remove',
                      icon: const Icon(Icons.close_rounded, size: 20, color: AppColors.muted),
                      onPressed: () => _delete(item),
                    ),
                  ),
              ],
            ),
          ),
      ],
    );
  }
}

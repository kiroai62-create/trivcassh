import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/format.dart';
import '../../models/support_ticket.dart';
import '../../state/providers.dart';
import '../../theme.dart';
import '../../widgets/app_card.dart';
import '../../widgets/async_views.dart';
import '../../widgets/icons.dart';
import '../../widgets/paginated_list.dart';

class SupportListScreen extends ConsumerStatefulWidget {
  const SupportListScreen({super.key});

  @override
  ConsumerState<SupportListScreen> createState() => _SupportListScreenState();
}

class _SupportListScreenState extends ConsumerState<SupportListScreen> {
  int _reload = 0;

  Future<void> _open(String location) async {
    await context.push(location);
    if (mounted) setState(() => _reload++);
  }

  Future<void> _newTicket() async {
    final id = await context.push<String>('/profile/support/new');
    if (!mounted) return;
    setState(() => _reload++);
    if (id != null) await _open('/profile/support/${Uri.encodeComponent(id)}');
  }

  @override
  Widget build(BuildContext context) {
    final repo = ref.watch(supportRepositoryProvider);
    return Scaffold(
      appBar: AppBar(title: const Text('Help & support')),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _newTicket,
        icon: const Icon(Icons.add_comment_outlined),
        label: const Text('New ticket'),
      ),
      body: PaginatedListView<SupportTicket>(
        key: ValueKey(_reload),
        fetch: (page) => repo.tickets(page: page),
        itemBuilder: (context, t) => AppCard(
          onTap: () => _open('/profile/support/${Uri.encodeComponent(t.id)}'),
          child: Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(t.subject, style: Theme.of(context).textTheme.titleSmall),
                    const SizedBox(height: 2),
                    Text(
                      [
                        if (t.ticketNumber != null) t.ticketNumber!,
                        if (t.category != null) Fmt.titleCase(t.category!),
                        Fmt.relative(t.lastReplyAt ?? t.createdAt),
                      ].where((s) => s.isNotEmpty).join(' · '),
                      style: const TextStyle(fontSize: 12, color: AppColors.muted),
                    ),
                  ],
                ),
              ),
              Pill(label: Fmt.titleCase(t.status), color: statusColor(t.status)),
            ],
          ),
        ),
        empty: const EmptyView(
          icon: Icons.support_agent_rounded,
          title: 'No support tickets',
          message: 'Missing cashback or need help? Open a ticket and our team will reply here.',
        ),
      ),
    );
  }
}

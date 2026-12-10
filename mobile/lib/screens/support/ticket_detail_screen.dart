import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/format.dart';
import '../../models/support_ticket.dart';
import '../../state/app_state.dart';
import '../../state/providers.dart';
import '../../theme.dart';
import '../../widgets/app_card.dart';
import '../../widgets/async_views.dart';
import '../../widgets/icons.dart';

class TicketDetailScreen extends ConsumerStatefulWidget {
  const TicketDetailScreen({super.key, required this.ticketId});

  final String ticketId;

  @override
  ConsumerState<TicketDetailScreen> createState() => _TicketDetailScreenState();
}

class _TicketDetailScreenState extends ConsumerState<TicketDetailScreen> {
  final _reply = TextEditingController();
  bool _sending = false;

  @override
  void dispose() {
    _reply.dispose();
    super.dispose();
  }

  Future<void> _send() async {
    final text = _reply.text.trim();
    if (text.isEmpty) return;
    setState(() => _sending = true);
    try {
      await ref.read(supportRepositoryProvider).reply(widget.ticketId, text);
      _reply.clear();
      ref.invalidate(ticketProvider(widget.ticketId));
    } catch (e) {
      if (mounted) showErrorSnack(context, e);
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final value = ref.watch(ticketProvider(widget.ticketId));
    return Scaffold(
      appBar: AppBar(title: Text(value.valueOrNull?.ticketNumber ?? 'Ticket')),
      body: AsyncValueView<SupportTicket>(
        value: value,
        onRetry: () => ref.invalidate(ticketProvider(widget.ticketId)),
        data: (ticket) => Column(
          children: [
            Expanded(
              child: RefreshIndicator(
                onRefresh: () async {
                  ref.invalidate(ticketProvider(widget.ticketId));
                  try {
                    await ref.read(ticketProvider(widget.ticketId).future);
                  } catch (_) {
                    // Rendered by AsyncValueView.
                  }
                },
                child: ListView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsets.all(16),
                  children: [
                    AppCard(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(ticket.subject, style: Theme.of(context).textTheme.titleMedium),
                          const SizedBox(height: 6),
                          Wrap(
                            spacing: 8,
                            runSpacing: 6,
                            children: [
                              Pill(label: Fmt.titleCase(ticket.status), color: statusColor(ticket.status)),
                              if (ticket.category != null)
                                Pill(label: Fmt.titleCase(ticket.category!), color: AppColors.muted),
                            ],
                          ),
                          const SizedBox(height: 6),
                          Text(
                            'Opened ${Fmt.dateTime(ticket.createdAt)}',
                            style: const TextStyle(fontSize: 12, color: AppColors.muted),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 12),
                    if (ticket.messages.isEmpty)
                      const Padding(
                        padding: EdgeInsets.all(24),
                        child: Text('No messages yet.', textAlign: TextAlign.center, style: TextStyle(color: AppColors.muted)),
                      ),
                    for (final m in ticket.messages) _Bubble(message: m),
                  ],
                ),
              ),
            ),
            if (!ticket.isClosed)
              SafeArea(
                top: false,
                child: Container(
                  padding: const EdgeInsets.fromLTRB(12, 8, 8, 8),
                  decoration: const BoxDecoration(
                    color: Colors.white,
                    border: Border(top: BorderSide(color: AppColors.border)),
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: TextField(
                          controller: _reply,
                          minLines: 1,
                          maxLines: 4,
                          textCapitalization: TextCapitalization.sentences,
                          decoration: const InputDecoration(hintText: 'Write a reply…'),
                        ),
                      ),
                      const SizedBox(width: 8),
                      IconButton.filled(
                        onPressed: _sending ? null : _send,
                        icon: _sending
                            ? const SizedBox(
                                width: 18,
                                height: 18,
                                child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                              )
                            : const Icon(Icons.send_rounded),
                      ),
                    ],
                  ),
                ),
              )
            else
              const SafeArea(
                top: false,
                child: Padding(
                  padding: EdgeInsets.all(16),
                  child: Text(
                    'This ticket is closed. Open a new ticket if you still need help.',
                    style: TextStyle(color: AppColors.muted),
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }
}

class _Bubble extends StatelessWidget {
  const _Bubble({required this.message});

  final SupportMessage message;

  @override
  Widget build(BuildContext context) {
    final mine = !message.isStaff;
    return Align(
      alignment: mine ? Alignment.centerRight : Alignment.centerLeft,
      child: Container(
        margin: const EdgeInsets.symmetric(vertical: 6),
        padding: const EdgeInsets.all(12),
        constraints: BoxConstraints(maxWidth: MediaQuery.sizeOf(context).width * 0.8),
        decoration: BoxDecoration(
          color: mine ? AppColors.primary : Colors.white,
          borderRadius: BorderRadius.only(
            topLeft: const Radius.circular(16),
            topRight: const Radius.circular(16),
            bottomLeft: Radius.circular(mine ? 16 : 4),
            bottomRight: Radius.circular(mine ? 4 : 16),
          ),
          boxShadow: softShadow,
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              mine ? 'You' : (message.authorName ?? 'TrivCash support'),
              style: TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.w700,
                color: mine ? const Color(0xE6FFFFFF) : AppColors.tealDark,
              ),
            ),
            const SizedBox(height: 4),
            SelectableText(message.body, style: TextStyle(color: mine ? Colors.white : AppColors.ink)),
            const SizedBox(height: 4),
            Text(
              Fmt.dateTime(message.createdAt),
              style: TextStyle(fontSize: 10, color: mine ? const Color(0xCCFFFFFF) : AppColors.muted),
            ),
          ],
        ),
      ),
    );
  }
}

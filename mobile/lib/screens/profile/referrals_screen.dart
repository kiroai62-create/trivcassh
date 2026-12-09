import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/format.dart';
import '../../models/wallet.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/app_card.dart';
import '../../widgets/async_views.dart';
import '../../widgets/icons.dart';

class ReferralsScreen extends ConsumerWidget {
  const ReferralsScreen({super.key});

  void _copy(BuildContext context, String text, String what) {
    Clipboard.setData(ClipboardData(text: text));
    showSnack(context, '$what copied');
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final value = ref.watch(referralsProvider);
    return Scaffold(
      appBar: AppBar(title: const Text('Invite friends')),
      body: AsyncValueView<ReferralInfo>(
        value: value,
        onRetry: () => ref.invalidate(referralsProvider),
        data: (info) => RefreshIndicator(
          onRefresh: () async {
            ref.invalidate(referralsProvider);
            try {
              await ref.read(referralsProvider.future);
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
                    const Text('Your code', style: TextStyle(color: AppColors.muted)),
                    const SizedBox(height: 4),
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            info.referralCode,
                            style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w800, letterSpacing: 2),
                          ),
                        ),
                        IconButton(
                          tooltip: 'Copy code',
                          icon: const Icon(Icons.copy_rounded),
                          onPressed: () => _copy(context, info.referralCode, 'Code'),
                        ),
                      ],
                    ),
                    if (info.shareUrl != null) ...[
                      const SizedBox(height: 8),
                      FilledButton.icon(
                        onPressed: () => _copy(context, info.shareUrl!, 'Invite link'),
                        icon: const Icon(Icons.link_rounded),
                        label: const Text('Copy invite link'),
                      ),
                    ],
                    const SizedBox(height: 8),
                    const Text(
                      'Friends sign up with your code; rewards follow the referral terms on the website.',
                      style: TextStyle(fontSize: 12, color: AppColors.muted),
                    ),
                  ],
                ),
              ),
              const SectionHeader('Your referrals', padding: EdgeInsets.fromLTRB(4, 20, 4, 8)),
              if (info.referrals.isEmpty)
                const EmptyView(
                  icon: Icons.group_add_outlined,
                  title: 'No referrals yet',
                  message: 'Share your code to get started.',
                )
              else
                AppCard(
                  padding: EdgeInsets.zero,
                  child: Column(
                    children: [
                      for (final r in info.referrals)
                        ListTile(
                          title: Text(r.name),
                          subtitle: Text(Fmt.date(r.createdAt)),
                          trailing: Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            crossAxisAlignment: CrossAxisAlignment.end,
                            children: [
                              if (r.reward != null)
                                Text(Fmt.money(r.reward), style: const TextStyle(fontWeight: FontWeight.w700)),
                              Text(
                                Fmt.titleCase(r.status),
                                style: TextStyle(fontSize: 12, color: statusColor(r.status)),
                              ),
                            ],
                          ),
                        ),
                    ],
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }
}

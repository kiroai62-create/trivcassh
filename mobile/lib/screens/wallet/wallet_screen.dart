import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/format.dart';
import '../../models/wallet.dart';
import '../../state/app_state.dart';
import '../../state/auth_state.dart';
import '../../state/providers.dart';
import '../../theme.dart';
import '../../widgets/app_card.dart';
import '../../widgets/async_views.dart';
import '../../widgets/icons.dart';
import '../../widgets/paginated_list.dart';
import 'withdraw_sheet.dart';

class WalletScreen extends ConsumerStatefulWidget {
  const WalletScreen({super.key});

  @override
  ConsumerState<WalletScreen> createState() => _WalletScreenState();
}

class _WalletScreenState extends ConsumerState<WalletScreen> {
  int _reload = 0;

  Future<void> _withdraw(Wallet wallet) async {
    // Refresh KYC status first so the sheet can warn before submitting.
    try {
      await ref.read(authProvider.notifier).refreshUser();
    } catch (_) {
      // Non-blocking: the server still enforces KYC on submit.
    }
    if (!mounted) return;
    final created = await showWithdrawSheet(context, wallet);
    if (created == null || !mounted) return;
    showSnack(context, 'Withdrawal of ${Fmt.money(created.amount, currency: created.currency)} requested');
    ref.invalidate(walletProvider);
    setState(() => _reload++);
  }

  @override
  Widget build(BuildContext context) {
    final walletValue = ref.watch(walletProvider);
    final repo = ref.watch(walletRepositoryProvider);
    final cashbackEnabled = ref.watch(configValueProvider).features.cashback;

    return DefaultTabController(
      length: 4,
      child: Scaffold(
        appBar: AppBar(
          title: const Text('Wallet'),
          actions: [
            IconButton(
              tooltip: 'Refresh',
              icon: const Icon(Icons.refresh_rounded),
              onPressed: () {
                ref.invalidate(walletProvider);
                setState(() => _reload++);
              },
            ),
          ],
        ),
        body: Column(
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 4, 16, 8),
              child: walletValue.when(
                loading: () => const SizedBox(height: 150, child: LoadingView()),
                error: (e, _) => AppCard(
                  child: ErrorView(error: e, onRetry: () => ref.invalidate(walletProvider), compact: true),
                ),
                data: (w) => _BalanceCard(wallet: w, onWithdraw: () => _withdraw(w)),
              ),
            ),
            if (!cashbackEnabled)
              const Padding(
                padding: EdgeInsets.fromLTRB(16, 0, 16, 8),
                child: Text(
                  'New cashback is paused right now. Your existing balance is safe.',
                  style: TextStyle(fontSize: 12, color: AppColors.muted),
                ),
              ),
            const TabBar(
              isScrollable: true,
              tabAlignment: TabAlignment.start,
              tabs: [
                Tab(text: 'Cashback'),
                Tab(text: 'Transactions'),
                Tab(text: 'Bookings'),
                Tab(text: 'Withdrawals'),
              ],
            ),
            Expanded(
              child: TabBarView(
                children: [
                  PaginatedListView<Cashback>(
                    key: ValueKey('cb$_reload'),
                    fetch: (page) => repo.cashback(page: page),
                    itemBuilder: (context, c) => _CashbackTile(c),
                    empty: const EmptyView(
                      icon: Icons.savings_outlined,
                      title: 'No cashback yet',
                      message: 'Book through an eligible partner link and your cashback shows up here once the partner confirms it.',
                    ),
                  ),
                  PaginatedListView<WalletTransaction>(
                    key: ValueKey('tx$_reload'),
                    fetch: (page) => repo.transactions(page: page),
                    itemBuilder: (context, t) => _TransactionTile(t),
                    empty: const EmptyView(
                      icon: Icons.receipt_long_outlined,
                      title: 'No transactions yet',
                    ),
                  ),
                  PaginatedListView<Booking>(
                    key: ValueKey('bk$_reload'),
                    fetch: (page) => repo.bookings(page: page),
                    itemBuilder: (context, b) => _BookingTile(b),
                    empty: const EmptyView(
                      icon: Icons.confirmation_number_outlined,
                      title: 'No tracked bookings',
                      message: 'Bookings made through TrivCash partner links are tracked here. Tracking can take up to 72 hours.',
                    ),
                  ),
                  PaginatedListView<Withdrawal>(
                    key: ValueKey('wd$_reload'),
                    fetch: (page) => repo.withdrawals(page: page),
                    itemBuilder: (context, w) => _WithdrawalTile(w),
                    empty: const EmptyView(
                      icon: Icons.account_balance_outlined,
                      title: 'No withdrawals yet',
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _BalanceCard extends StatelessWidget {
  const _BalanceCard({required this.wallet, required this.onWithdraw});

  final Wallet wallet;
  final VoidCallback onWithdraw;

  @override
  Widget build(BuildContext context) {
    final belowMin = wallet.balance < wallet.minWithdrawal;
    return AppCard(
      gradient: const LinearGradient(
        colors: [AppColors.tealDark, AppColors.primary],
        begin: Alignment.topLeft,
        end: Alignment.bottomRight,
      ),
      padding: const EdgeInsets.all(20),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('Withdrawable', style: TextStyle(color: Color(0xE6FFFFFF), fontSize: 13)),
          const SizedBox(height: 2),
          Text(
            Fmt.money(wallet.balance, currency: wallet.currency),
            style: const TextStyle(color: Colors.white, fontSize: 30, fontWeight: FontWeight.w800),
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: _Mini(label: 'Pending', value: Fmt.money(wallet.pendingBalance, currency: wallet.currency)),
              ),
              Expanded(
                child: _Mini(
                  label: 'Lifetime earned',
                  value: Fmt.money(wallet.lifetimeEarned, currency: wallet.currency),
                ),
              ),
              FilledButton(
                style: FilledButton.styleFrom(
                  backgroundColor: Colors.white,
                  foregroundColor: AppColors.primary,
                  minimumSize: const Size(0, 42),
                ),
                onPressed: wallet.canWithdraw ? onWithdraw : null,
                child: const Text('Withdraw'),
              ),
            ],
          ),
          if (belowMin && wallet.minWithdrawal > 0) ...[
            const SizedBox(height: 10),
            Text(
              'You can withdraw once you have ${Fmt.money(wallet.minWithdrawal, currency: wallet.currency)}.',
              style: const TextStyle(color: Color(0xE6FFFFFF), fontSize: 12),
            ),
          ],
        ],
      ),
    );
  }
}

class _Mini extends StatelessWidget {
  const _Mini({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(label, style: const TextStyle(color: Color(0xCCFFFFFF), fontSize: 11)),
        Text(value, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w700)),
      ],
    );
  }
}

class _StatusPill extends StatelessWidget {
  const _StatusPill(this.status);

  final String status;

  @override
  Widget build(BuildContext context) =>
      Pill(label: Fmt.titleCase(status.isEmpty ? 'unknown' : status), color: statusColor(status));
}

class _CashbackTile extends StatelessWidget {
  const _CashbackTile(this.c);

  final Cashback c;

  @override
  Widget build(BuildContext context) {
    return AppCard(
      padding: const EdgeInsets.all(14),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(c.providerName, style: Theme.of(context).textTheme.titleSmall),
                const SizedBox(height: 2),
                Text(
                  [
                    if (c.category != null) Fmt.titleCase(c.category!),
                    if (c.bookingAmount != null) 'on ${Fmt.money(c.bookingAmount, currency: c.currency)}',
                    Fmt.date(c.createdAt),
                  ].join(' · '),
                  style: const TextStyle(fontSize: 12, color: AppColors.muted),
                ),
                if (c.maturesAt != null && c.status == 'pending')
                  Text(
                    'Expected by ${Fmt.date(c.maturesAt)}',
                    style: const TextStyle(fontSize: 12, color: AppColors.muted),
                  ),
              ],
            ),
          ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(
                '+${Fmt.money(c.amount, currency: c.currency)}',
                style: const TextStyle(fontWeight: FontWeight.w800, color: AppColors.tealDark),
              ),
              const SizedBox(height: 4),
              _StatusPill(c.status),
            ],
          ),
        ],
      ),
    );
  }
}

class _TransactionTile extends StatelessWidget {
  const _TransactionTile(this.t);

  final WalletTransaction t;

  @override
  Widget build(BuildContext context) {
    final credit = t.isCredit;
    return AppCard(
      padding: const EdgeInsets.all(14),
      child: Row(
        children: [
          CircleAvatar(
            radius: 18,
            backgroundColor: (credit ? AppColors.success : AppColors.danger).withValues(alpha: 0.12),
            child: Icon(
              credit ? Icons.south_west_rounded : Icons.north_east_rounded,
              size: 18,
              color: credit ? AppColors.success : AppColors.danger,
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(t.description ?? Fmt.titleCase(t.type), style: Theme.of(context).textTheme.titleSmall),
                Text(Fmt.dateTime(t.createdAt), style: const TextStyle(fontSize: 12, color: AppColors.muted)),
              ],
            ),
          ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(
                '${credit ? '+' : '−'}${Fmt.money(t.amount, currency: t.currency)}',
                style: TextStyle(
                  fontWeight: FontWeight.w800,
                  color: credit ? AppColors.success : AppColors.ink,
                ),
              ),
              if (t.balanceAfter != null)
                Text(
                  'Bal ${Fmt.money(t.balanceAfter, currency: t.currency)}',
                  style: const TextStyle(fontSize: 11, color: AppColors.muted),
                ),
            ],
          ),
        ],
      ),
    );
  }
}

class _BookingTile extends StatelessWidget {
  const _BookingTile(this.b);

  final Booking b;

  @override
  Widget build(BuildContext context) {
    return AppCard(
      padding: const EdgeInsets.all(14),
      child: Row(
        children: [
          Icon(categoryIcon(b.category), color: AppColors.primary),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(b.title ?? b.providerName, style: Theme.of(context).textTheme.titleSmall),
                Text(
                  [
                    b.providerName,
                    if (b.bookedAt != null) 'Booked ${Fmt.date(b.bookedAt)}',
                    if (b.travelDate != null) 'Travel ${Fmt.date(b.travelDate)}',
                  ].join(' · '),
                  style: const TextStyle(fontSize: 12, color: AppColors.muted),
                ),
              ],
            ),
          ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              if (b.amount != null)
                Text(Fmt.money(b.amount, currency: b.currency), style: const TextStyle(fontWeight: FontWeight.w700)),
              const SizedBox(height: 4),
              _StatusPill(b.status),
            ],
          ),
        ],
      ),
    );
  }
}

class _WithdrawalTile extends StatelessWidget {
  const _WithdrawalTile(this.w);

  final Withdrawal w;

  @override
  Widget build(BuildContext context) {
    return AppCard(
      padding: const EdgeInsets.all(14),
      child: Row(
        children: [
          const Icon(Icons.account_balance_wallet_outlined, color: AppColors.primary),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  w.method.toLowerCase() == 'upi' ? 'UPI' : Fmt.titleCase(w.method),
                  style: Theme.of(context).textTheme.titleSmall,
                ),
                Text(Fmt.dateTime(w.createdAt), style: const TextStyle(fontSize: 12, color: AppColors.muted)),
              ],
            ),
          ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(Fmt.money(w.amount, currency: w.currency), style: const TextStyle(fontWeight: FontWeight.w800)),
              const SizedBox(height: 4),
              _StatusPill(w.status),
            ],
          ),
        ],
      ),
    );
  }
}

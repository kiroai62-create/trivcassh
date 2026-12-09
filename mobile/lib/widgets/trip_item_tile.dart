import 'package:flutter/material.dart';

import '../core/format.dart';
import '../core/launch.dart';
import '../models/trip.dart';
import '../theme.dart';
import 'app_card.dart';
import 'deal_widgets.dart';
import 'icons.dart';

/// One itinerary entry: type icon, time, title, location, estimated cost,
/// booking info and (for planner drafts) partner/offer buttons.
class TripItemTile extends StatelessWidget {
  const TripItemTile({super.key, required this.item, required this.currency, this.onTap});

  final TripItem item;
  final String currency;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final options = item.options;
    return AppCard(
      onTap: onTap,
      padding: const EdgeInsets.all(14),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 38,
                height: 38,
                decoration: BoxDecoration(
                  color: AppColors.teal.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Icon(tripItemIcon(item.type), color: AppColors.tealDark, size: 20),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (item.time != null)
                      Text(
                        item.time!,
                        style: const TextStyle(fontSize: 12, color: AppColors.primary, fontWeight: FontWeight.w600),
                      ),
                    Text(item.title, style: theme.textTheme.titleSmall),
                    if (item.location != null) ...[
                      const SizedBox(height: 2),
                      Row(
                        children: [
                          const Icon(Icons.place_outlined, size: 14, color: AppColors.muted),
                          const SizedBox(width: 2),
                          Expanded(
                            child: Text(
                              item.location!,
                              style: const TextStyle(fontSize: 12.5, color: AppColors.muted),
                            ),
                          ),
                        ],
                      ),
                    ],
                    if (item.notes != null) ...[
                      const SizedBox(height: 4),
                      Text(item.notes!, style: const TextStyle(fontSize: 13)),
                    ],
                  ],
                ),
              ),
              if (onTap != null) const Icon(Icons.chevron_right_rounded, color: AppColors.muted),
            ],
          ),
          if (item.estCost != null || item.bookingStatus != 'none') ...[
            const SizedBox(height: 10),
            Wrap(
              spacing: 8,
              runSpacing: 6,
              children: [
                if (item.estCost != null)
                  Pill(
                    label: 'Estimated ${Fmt.money(item.estCost, currency: currency)}',
                    color: AppColors.muted,
                  ),
                if (item.bookingStatus != 'none')
                  Pill(
                    label: Fmt.titleCase(item.bookingStatus),
                    color: statusColor(item.bookingStatus),
                  ),
                if (item.bookingProvider != null)
                  Pill(label: item.bookingProvider!, color: AppColors.primary),
                if (item.bookingRef != null)
                  Pill(label: 'Ref ${item.bookingRef}', color: AppColors.ink),
              ],
            ),
          ],
          if (options != null && !options.isEmpty) ...[
            const SizedBox(height: 12),
            const Text('Book on a partner site', style: TextStyle(fontSize: 12, color: AppColors.muted)),
            const SizedBox(height: 6),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                for (final o in options.offers)
                  _OptionButton(
                    label: '${o.providerName} · ${Fmt.money(o.price, currency: o.currency)}',
                    sub: o.showCashback
                        ? (o.cashback > 0
                            ? '${Fmt.money(o.cashback, currency: o.currency)} cashback'
                            : 'Cashback eligible')
                        : noCashbackLabel,
                    eligible: o.showCashback,
                    url: o.goUrl,
                  ),
                for (final p in options.partners)
                  _OptionButton(
                    label: p.providerName,
                    sub: p.cashbackEligible ? (p.cashbackLabel ?? 'Cashback eligible') : noCashbackLabel,
                    eligible: p.cashbackEligible,
                    url: p.goUrl,
                  ),
              ],
            ),
          ],
          if (item.optionsUrl != null && (options == null || options.isEmpty)) ...[
            const SizedBox(height: 8),
            TextButton.icon(
              onPressed: () => openExternal(context, item.optionsUrl),
              icon: const Icon(Icons.open_in_new_rounded, size: 18),
              label: const Text('See booking options'),
            ),
          ],
        ],
      ),
    );
  }
}

class _OptionButton extends StatelessWidget {
  const _OptionButton({required this.label, required this.sub, required this.eligible, required this.url});

  final String label;
  final String sub;
  final bool eligible;
  final String url;

  @override
  Widget build(BuildContext context) {
    return OutlinedButton(
      onPressed: () => openExternal(context, url),
      style: OutlinedButton.styleFrom(
        minimumSize: const Size(0, 44),
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
        side: BorderSide(color: eligible ? AppColors.teal : AppColors.border),
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600)),
          Text(
            sub,
            style: TextStyle(fontSize: 11, color: eligible ? AppColors.tealDark : AppColors.muted),
          ),
        ],
      ),
    );
  }
}

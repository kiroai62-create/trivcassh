import 'package:flutter/material.dart';

import '../core/format.dart';
import '../core/launch.dart';
import '../models/offer.dart';
import '../models/partner_link.dart';
import '../models/sponsored_listing.dart';
import '../theme.dart';
import 'app_card.dart';
import 'net_image.dart';

const noCashbackLabel = 'No cashback on this option';

/// Cashback badge for an [Offer]. Only shows cashback when eligible.
class OfferCashbackBadge extends StatelessWidget {
  const OfferCashbackBadge(this.offer, {super.key});

  final Offer offer;

  @override
  Widget build(BuildContext context) {
    if (!offer.showCashback) {
      return const Text(noCashbackLabel, style: TextStyle(fontSize: 12, color: AppColors.muted));
    }
    final label = offer.cashback > 0
        ? '${Fmt.money(offer.cashback, currency: offer.currency)} cashback'
        : 'Cashback eligible';
    return Pill(label: label, color: AppColors.tealDark, icon: Icons.savings_outlined);
  }
}

/// Live price card. Tapping opens `go_url` in the system browser.
class OfferCard extends StatelessWidget {
  const OfferCard({super.key, required this.offer});

  final Offer offer;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final details = <String>[
      if (offer.durationMinutes != null) Fmt.duration(offer.durationMinutes),
      if (offer.stops != null) offer.stops == 0 ? 'Non-stop' : '${offer.stops} stop${offer.stops == 1 ? '' : 's'}',
      if (offer.rating != null)
        '★ ${offer.rating!.toStringAsFixed(1)}${offer.reviewCount > 0 ? ' (${Fmt.number(offer.reviewCount)})' : ''}',
    ].where((s) => s.isNotEmpty).toList();

    return AppCard(
      onTap: () => openExternal(context, offer.goUrl),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              ProviderLogo(name: offer.providerName, url: offer.logoUrl),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(offer.title, style: theme.textTheme.titleSmall, maxLines: 2, overflow: TextOverflow.ellipsis),
                    const SizedBox(height: 2),
                    Text(offer.providerName, style: const TextStyle(color: AppColors.muted, fontSize: 13)),
                    if (details.isNotEmpty) ...[
                      const SizedBox(height: 4),
                      Text(details.join(' · '), style: const TextStyle(color: AppColors.muted, fontSize: 12)),
                    ],
                  ],
                ),
              ),
              const SizedBox(width: 8),
              Text(
                Fmt.money(offer.price, currency: offer.currency),
                style: theme.textTheme.titleMedium?.copyWith(color: AppColors.ink, fontWeight: FontWeight.w800),
              ),
            ],
          ),
          if (offer.amenities.isNotEmpty) ...[
            const SizedBox(height: 10),
            Wrap(
              spacing: 6,
              runSpacing: 6,
              children: [
                for (final a in offer.amenities.take(4)) Pill(label: a, color: AppColors.muted),
              ],
            ),
          ],
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(child: Align(alignment: Alignment.centerLeft, child: OfferCashbackBadge(offer))),
              FilledButton.tonal(
                onPressed: () => openExternal(context, offer.goUrl),
                style: FilledButton.styleFrom(minimumSize: const Size(0, 38)),
                child: const Text('View deal'),
              ),
            ],
          ),
          if (offer.fetchedAt != null) ...[
            const SizedBox(height: 8),
            Text(
              'Price fetched ${Fmt.relative(offer.fetchedAt)} · may change on the partner site',
              style: const TextStyle(fontSize: 11, color: AppColors.muted),
            ),
          ],
        ],
      ),
    );
  }
}

/// Provider without a live price: the user checks the price on the partner site.
class PartnerTile extends StatelessWidget {
  const PartnerTile({super.key, required this.partner});

  final PartnerLink partner;

  @override
  Widget build(BuildContext context) {
    final label = partner.cashbackEligible
        ? (partner.cashbackLabel ?? 'Cashback eligible')
        : noCashbackLabel;
    return AppCard(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      onTap: () => openExternal(context, partner.goUrl),
      child: Row(
        children: [
          ProviderLogo(name: partner.providerName, url: partner.logoUrl, size: 36),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(partner.providerName, style: Theme.of(context).textTheme.titleSmall),
                const SizedBox(height: 4),
                partner.cashbackEligible
                    ? Pill(label: label, color: AppColors.tealDark, icon: Icons.savings_outlined)
                    : Text(label, style: const TextStyle(fontSize: 12, color: AppColors.muted)),
                if (partner.note != null) ...[
                  const SizedBox(height: 4),
                  Text(partner.note!, style: const TextStyle(fontSize: 12, color: AppColors.muted)),
                ],
              ],
            ),
          ),
          const SizedBox(width: 8),
          const Column(
            children: [
              Icon(Icons.open_in_new_rounded, color: AppColors.primary, size: 20),
              SizedBox(height: 2),
              Text('Check price', style: TextStyle(fontSize: 11, color: AppColors.primary)),
            ],
          ),
        ],
      ),
    );
  }
}

/// Sponsored listing, always marked with its `label`.
class SponsoredCard extends StatelessWidget {
  const SponsoredCard({super.key, required this.listing, this.width});

  final SponsoredListing listing;
  final double? width;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: width,
      child: AppCard(
        padding: EdgeInsets.zero,
        onTap: () => openExternal(context, listing.clickUrl),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            if (listing.imageUrl != null)
              ClipRRect(
                borderRadius: const BorderRadius.vertical(top: Radius.circular(AppRadius.card)),
                child: CoverImage(url: listing.imageUrl, height: 130, width: double.infinity, radius: 0),
              ),
            Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Pill(label: listing.label, color: AppColors.deal, icon: Icons.campaign_outlined),
                      const SizedBox(width: 8),
                      if (listing.city != null)
                        Flexible(
                          child: Text(
                            listing.city!,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(fontSize: 12, color: AppColors.muted),
                          ),
                        ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Text(listing.title, style: Theme.of(context).textTheme.titleSmall),
                  if (listing.description != null) ...[
                    const SizedBox(height: 4),
                    Text(
                      listing.description!,
                      maxLines: 3,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontSize: 13, color: AppColors.muted),
                    ),
                  ],
                  const SizedBox(height: 10),
                  OutlinedButton(
                    onPressed: () => openExternal(context, listing.clickUrl),
                    style: OutlinedButton.styleFrom(minimumSize: const Size(0, 38)),
                    child: Text(listing.ctaLabel ?? 'Learn more'),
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

/// Grey info box used for API disclaimers (rendered exactly as returned).
class DisclaimerBox extends StatelessWidget {
  const DisclaimerBox(this.text, {super.key});

  final String text;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: AppColors.primary.withValues(alpha: 0.06),
        borderRadius: BorderRadius.circular(14),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(Icons.info_outline_rounded, size: 18, color: AppColors.primary),
          const SizedBox(width: 8),
          Expanded(child: Text(text, style: const TextStyle(fontSize: 12.5, color: AppColors.ink))),
        ],
      ),
    );
  }
}

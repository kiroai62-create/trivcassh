import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/format.dart';
import '../../models/app_config.dart';
import '../../models/guide.dart';
import '../../models/paginated.dart';
import '../../models/search_result.dart';
import '../../models/tool.dart';
import '../../state/app_state.dart';
import '../../state/auth_state.dart';
import '../../theme.dart';
import '../../widgets/app_card.dart';
import '../../widgets/async_views.dart';
import '../../widgets/deal_widgets.dart';
import '../../widgets/icons.dart';
import '../../widgets/net_image.dart';
import '../tools/tool_card.dart';

class HomeScreen extends ConsumerWidget {
  const HomeScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final config = ref.watch(configValueProvider);
    final user = ref.watch(authProvider).user;
    final firstName = user?.displayName.split(' ').first;

    return Scaffold(
      body: SafeArea(
        child: RefreshIndicator(
          onRefresh: () async {
            ref.invalidate(destinationsProvider);
            ref.invalidate(homeGuidesProvider);
            ref.invalidate(homeSponsoredProvider);
            ref.invalidate(homeFaresProvider);
            ref.invalidate(toolsCatalogProvider);
            try {
              await ref.read(homeGuidesProvider.future);
            } catch (_) {
              // Each section shows its own error with a retry button.
            }
          },
          child: ListView(
            padding: const EdgeInsets.only(bottom: 24),
            children: [
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 16, 16, 4),
                child: Text(
                  firstName == null ? 'Hi there 👋' : 'Hi $firstName 👋',
                  style: Theme.of(context).textTheme.headlineSmall,
                ),
              ),
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 16),
                child: Text(
                  config.tagline ?? 'Compare travel prices and earn cashback on eligible partner bookings.',
                  style: const TextStyle(color: AppColors.muted),
                ),
              ),
              const SizedBox(height: 16),
              const _SearchEntry(),
              if (config.categories.isNotEmpty) ...[
                const SectionHeader('What are you looking for?'),
                _CategoryGrid(categories: config.categories),
              ],
              const _FaresSection(),
              const _ToolsPreview(),
              if (config.features.planner) const _PlannerBanner(),
              const _DestinationsRail(),
              if (config.features.sponsors) const _SponsoredRail(),
              const _GuidesRail(),
              const SizedBox(height: 16),
              const Padding(
                padding: EdgeInsets.symmetric(horizontal: 24),
                child: Text(
                  'TrivCash never sells bookings. You book and pay on the partner site; '
                  'cashback applies only on eligible partner links.',
                  textAlign: TextAlign.center,
                  style: TextStyle(fontSize: 12, color: AppColors.muted),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _SearchEntry extends StatelessWidget {
  const _SearchEntry();

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16),
      child: AppCard(
        onTap: () => context.push('/search'),
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
        child: const Row(
          children: [
            Icon(Icons.search_rounded, color: AppColors.primary),
            SizedBox(width: 12),
            Expanded(
              child: Text(
                'Search flights, hotels, trains, buses…',
                style: TextStyle(color: AppColors.muted, fontSize: 15),
              ),
            ),
            Icon(Icons.tune_rounded, color: AppColors.muted),
          ],
        ),
      ),
    );
  }
}

class _CategoryGrid extends StatelessWidget {
  const _CategoryGrid({required this.categories});

  final List<TravelCategory> categories;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 12),
      child: GridView.count(
        crossAxisCount: 4,
        shrinkWrap: true,
        physics: const NeverScrollableScrollPhysics(),
        childAspectRatio: 0.86,
        children: [
          for (final c in categories)
            InkWell(
              borderRadius: BorderRadius.circular(16),
              onTap: () => context.push('/search?category=${Uri.encodeComponent(c.key)}'),
              child: Padding(
                padding: const EdgeInsets.all(4),
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Container(
                      width: 54,
                      height: 54,
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(16),
                        boxShadow: softShadow,
                      ),
                      child: Icon(categoryIcon(c.icon, c.key), color: AppColors.primary),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      c.label,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w500),
                    ),
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }
}

class _PlannerBanner extends StatelessWidget {
  const _PlannerBanner();

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
      child: AppCard(
        onTap: () => context.go('/planner'),
        gradient: const LinearGradient(
          colors: [AppColors.primary, AppColors.teal],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        padding: const EdgeInsets.all(20),
        child: const Row(
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Plan a trip with AI',
                    style: TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w700),
                  ),
                  SizedBox(height: 6),
                  Text(
                    'Free day-by-day itinerary with estimated costs and partner options.',
                    style: TextStyle(color: Colors.white, fontSize: 13),
                  ),
                ],
              ),
            ),
            SizedBox(width: 12),
            CircleAvatar(
              radius: 24,
              backgroundColor: Colors.white,
              child: Icon(Icons.auto_awesome, color: AppColors.primary),
            ),
          ],
        ),
      ),
    );
  }
}

class _DestinationsRail extends ConsumerWidget {
  const _DestinationsRail();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final value = ref.watch(destinationsProvider);
    return _Rail<List<Destination>>(
      title: 'Trending destinations',
      value: value,
      height: 180,
      onRetry: () => ref.invalidate(destinationsProvider),
      isEmpty: (list) => list.isEmpty,
      builder: (list) => ListView.separated(
        scrollDirection: Axis.horizontal,
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
        itemCount: list.length,
        separatorBuilder: (_, __) => const SizedBox(width: 12),
        itemBuilder: (context, i) {
          final d = list[i];
          return GestureDetector(
            onTap: () => context.go('/planner?destination=${Uri.encodeComponent(d.name)}'),
            child: SizedBox(
              width: 140,
              child: Stack(
                children: [
                  CoverImage(url: d.imageUrl, height: 170, width: 140),
                  Positioned.fill(
                    child: DecoratedBox(
                      decoration: BoxDecoration(
                        borderRadius: BorderRadius.circular(AppRadius.card),
                        gradient: const LinearGradient(
                          begin: Alignment.topCenter,
                          end: Alignment.bottomCenter,
                          colors: [Color(0x00000000), Color(0xAA000000)],
                        ),
                      ),
                    ),
                  ),
                  Positioned(
                    left: 12,
                    right: 12,
                    bottom: 12,
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        if (d.tag != null)
                          Pill(label: d.tag!, color: AppColors.deal, filled: true),
                        const SizedBox(height: 4),
                        Text(
                          d.name,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            color: Colors.white,
                            fontWeight: FontWeight.w700,
                            fontSize: 16,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }
}

class _SponsoredRail extends ConsumerWidget {
  const _SponsoredRail();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final value = ref.watch(homeSponsoredProvider);
    // Sponsored content is optional: hide the section entirely on error or empty.
    final list = value.valueOrNull;
    if (list == null || list.isEmpty) return const SizedBox.shrink();
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const SectionHeader('Featured partners'),
        SizedBox(
          height: 370,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
            itemCount: list.length,
            separatorBuilder: (_, __) => const SizedBox(width: 12),
            itemBuilder: (context, i) => Align(
              alignment: Alignment.topCenter,
              child: SponsoredCard(listing: list[i], width: 260),
            ),
          ),
        ),
      ],
    );
  }
}

class _GuidesRail extends ConsumerWidget {
  const _GuidesRail();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final value = ref.watch(homeGuidesProvider);
    return _Rail<Paginated<Guide>>(
      title: 'Travel guides',
      value: value,
      height: 150,
      actionLabel: 'See all',
      onAction: () => context.push('/guides'),
      onRetry: () => ref.invalidate(homeGuidesProvider),
      isEmpty: (page) => page.items.isEmpty,
      builder: (page) => ListView.separated(
        scrollDirection: Axis.horizontal,
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
        itemCount: page.items.length,
        separatorBuilder: (_, __) => const SizedBox(width: 12),
        itemBuilder: (context, i) {
          final g = page.items[i];
          return SizedBox(
            width: 250,
            child: AppCard(
              onTap: () => context.push('/guides/${Uri.encodeComponent(g.slug)}'),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      const Icon(Icons.menu_book_rounded, size: 18, color: AppColors.teal),
                      const SizedBox(width: 6),
                      Expanded(
                        child: Text(
                          [g.city, g.category].whereType<String>().map(Fmt.titleCase).join(' · '),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(fontSize: 12, color: AppColors.muted),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Text(
                    g.title,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: Theme.of(context).textTheme.titleSmall,
                  ),
                  const Spacer(),
                  if (g.answer != null)
                    Text(
                      g.answer!,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontSize: 12, color: AppColors.muted),
                    ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }
}

/// Horizontal section with loading / error / empty handling.
class _Rail<T> extends StatelessWidget {
  const _Rail({
    required this.title,
    required this.value,
    required this.height,
    required this.builder,
    required this.isEmpty,
    required this.onRetry,
    this.actionLabel,
    this.onAction,
  });

  final String title;
  final AsyncValue<T> value;
  final double height;
  final Widget Function(T data) builder;
  final bool Function(T data) isEmpty;
  final VoidCallback onRetry;
  final String? actionLabel;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) {
    final data = value.valueOrNull;
    if (data != null && isEmpty(data)) return const SizedBox.shrink();
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SectionHeader(title, actionLabel: actionLabel, onAction: onAction),
        SizedBox(
          height: height,
          child: value.when(
            data: builder,
            loading: () => const Center(child: CircularProgressIndicator()),
            error: (e, _) => ErrorView(error: e, onRetry: onRetry, compact: true),
          ),
        ),
      ],
    );
  }
}

/// "Fares right now" from `GET /home/fares`: one offer rail per route with
/// offers, then the exchange-rate card. Hidden while loading, on error, or
/// when there is nothing to show.
class _FaresSection extends ConsumerWidget {
  const _FaresSection();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final fares = ref.watch(homeFaresProvider).valueOrNull;
    if (fares == null) return const SizedBox.shrink();
    final routes = fares.routesWithOffers;
    final fx = fares.fx;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (routes.isNotEmpty) ...[
          const SectionHeader('Fares right now'),
          for (final route in routes) _FareRouteRail(route: route),
        ],
        if (fx != null) _FxCard(fx: fx),
      ],
    );
  }
}

class _FareRouteRail extends StatelessWidget {
  const _FareRouteRail({required this.route});

  final FareRoute route;

  void _seeAll(BuildContext context) {
    final category = route.offers.first.category.isEmpty ? 'flights' : route.offers.first.category;
    final params = SearchParams(category: category, origin: route.origin, destination: route.destination);
    context.push('/search/results?${Uri(queryParameters: params.toQuery()).query}');
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 4, 8, 0),
          child: Row(
            children: [
              const Icon(Icons.flight_takeoff_rounded, size: 18, color: AppColors.primary),
              const SizedBox(width: 6),
              Expanded(
                child: Text(route.label, style: const TextStyle(fontWeight: FontWeight.w600)),
              ),
              TextButton(onPressed: () => _seeAll(context), child: const Text('Compare')),
            ],
          ),
        ),
        SizedBox(
          height: 290,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
            itemCount: route.offers.length,
            separatorBuilder: (_, __) => const SizedBox(width: 12),
            itemBuilder: (context, i) {
              final offer = route.offers[i];
              final cached = isCachedFare(offer);
              return SizedBox(
                width: 300,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Pill(
                      label: cached ? 'Recent fare' : 'Live price',
                      color: cached ? AppColors.muted : AppColors.success,
                      icon: cached ? Icons.history_rounded : Icons.bolt_rounded,
                    ),
                    const SizedBox(height: 6),
                    OfferCard(offer: offer),
                  ],
                ),
              );
            },
          ),
        ),
      ],
    );
  }
}

/// Reference exchange rates (`fx`, base INR): shows 1 USD = ₹x by inverting
/// the "1 INR = rate CODE" values.
class _FxCard extends StatelessWidget {
  const _FxCard({required this.fx});

  final CurrencyRates fx;

  static const _codes = ['USD', 'EUR', 'GBP', 'AED', 'THB', 'SGD'];

  @override
  Widget build(BuildContext context) {
    final codes = [
      for (final c in [..._codes, ...fx.rates.keys])
        if (c != fx.base && fx.baseFor(c) != null) c,
    ].toSet().take(6).toList();
    if (codes.isEmpty) return const SizedBox.shrink();
    final date = fx.date == null ? null : DateTime.tryParse(fx.date!);
    final meta = [
      if (fx.date != null) date == null ? fx.date! : Fmt.date(date),
      if (fx.source != null) fx.source!,
      'reference rates, not card or cash rates',
    ].join(' · ');

    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
      child: AppCard(
        onTap: () => context.go(toolLocation('currency-converter')),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Icon(Icons.currency_exchange_rounded, color: AppColors.tealDark),
                const SizedBox(width: 8),
                Expanded(child: Text('Exchange rates', style: Theme.of(context).textTheme.titleSmall)),
                const Icon(Icons.chevron_right_rounded, color: AppColors.muted),
              ],
            ),
            const SizedBox(height: 10),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                for (final c in codes)
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                    decoration: BoxDecoration(
                      color: AppColors.bg,
                      borderRadius: BorderRadius.circular(AppRadius.chip),
                      border: Border.all(color: AppColors.border),
                    ),
                    child: Text(
                      '1 $c = ${Fmt.money(fx.baseFor(c), currency: fx.base)}',
                      style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600),
                    ),
                  ),
              ],
            ),
            const SizedBox(height: 8),
            Text(meta, style: const TextStyle(fontSize: 11, color: AppColors.muted)),
          ],
        ),
      ),
    );
  }
}

/// Popular tools shown on home, in this order.
const _popularToolSlugs = [
  'pnr-status',
  'live-train-status',
  'flight-price-comparison',
  'hotel-price-comparison',
  'currency-converter',
  'trip-budget-calculator',
  'packing-checklist',
  'travel-expense-splitter',
];

class _ToolsPreview extends ConsumerWidget {
  const _ToolsPreview();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final value = ref.watch(toolsCatalogProvider);
    final catalog = value.valueOrNull;
    final count = (catalog == null || catalog.tools.isEmpty) ? 30 : catalog.tools.length;

    Widget body;
    if (catalog != null) {
      var tools = _popularToolSlugs.map(catalog.bySlug).whereType<ToolSummary>().toList();
      if (tools.isEmpty) tools = catalog.tools.take(8).toList();
      if (tools.isEmpty) return const SizedBox.shrink();
      body = Padding(
        padding: const EdgeInsets.symmetric(horizontal: 12),
        child: GridView.count(
          crossAxisCount: 4,
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          childAspectRatio: 0.78,
          children: [
            for (final t in tools)
              ToolMiniTile(tool: t, onTap: () => context.go(toolLocation(t.slug))),
          ],
        ),
      );
    } else if (value.hasError) {
      body = ErrorView(
        error: value.error!,
        compact: true,
        onRetry: () => ref.invalidate(toolsCatalogProvider),
      );
    } else {
      body = const SizedBox(height: 96, child: Center(child: CircularProgressIndicator()));
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SectionHeader('Free travel tools', actionLabel: 'See all', onAction: () => context.go('/tools')),
        body,
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16),
          child: OutlinedButton.icon(
            onPressed: () => context.go('/tools'),
            icon: const Icon(Icons.grid_view_rounded),
            label: Text('See all $count tools'),
          ),
        ),
      ],
    );
  }
}

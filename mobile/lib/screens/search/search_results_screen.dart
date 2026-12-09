import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/format.dart';
import '../../models/search_result.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/app_card.dart';
import '../../widgets/async_views.dart';
import '../../widgets/deal_widgets.dart';

class SearchResultsScreen extends ConsumerWidget {
  const SearchResultsScreen({super.key, required this.params});

  final SearchParams params;

  String get _title {
    final o = params.origin;
    final d = params.destination;
    if (o != null && o.isNotEmpty && d != null && d.isNotEmpty) return '$o → $d';
    if (d != null && d.isNotEmpty) return d;
    return Fmt.titleCase(params.category);
  }

  String get _subtitle {
    final parts = <String>[Fmt.titleCase(params.category)];
    final depart = params.departDate == null ? null : DateTime.tryParse(params.departDate!);
    final ret = params.returnDate == null ? null : DateTime.tryParse(params.returnDate!);
    if (depart != null) parts.add(Fmt.dateRange(depart, ret));
    if (params.travellers != null) {
      parts.add('${params.travellers} traveller${params.travellers == 1 ? '' : 's'}');
    }
    if (params.rooms != null) parts.add('${params.rooms} room${params.rooms == 1 ? '' : 's'}');
    return parts.join(' · ');
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final value = ref.watch(searchResultsProvider(params));

    Future<void> refresh() async {
      ref.invalidate(searchResultsProvider(params));
      try {
        await ref.read(searchResultsProvider(params).future);
      } catch (_) {
        // Error state is rendered below.
      }
    }

    return Scaffold(
      appBar: AppBar(
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(_title, maxLines: 1, overflow: TextOverflow.ellipsis),
            Text(
              _subtitle,
              style: const TextStyle(fontSize: 12, color: AppColors.muted, fontWeight: FontWeight.w400),
            ),
          ],
        ),
        actions: [
          IconButton(
            tooltip: 'Edit search',
            icon: const Icon(Icons.edit_outlined),
            onPressed: () {
              if (context.canPop()) {
                context.pop();
              } else {
                context.go('/search?category=${Uri.encodeComponent(params.category)}');
              }
            },
          ),
        ],
      ),
      body: value.when(
        loading: () => const LoadingView(message: 'Comparing partner prices…'),
        error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(searchResultsProvider(params))),
        data: (result) => RefreshIndicator(
          onRefresh: refresh,
          child: _ResultsList(result: result),
        ),
      ),
    );
  }
}

class _ResultsList extends StatelessWidget {
  const _ResultsList({required this.result});

  final SearchResult result;

  @override
  Widget build(BuildContext context) {
    final children = <Widget>[
      if (result.disclaimer != null) ...[
        DisclaimerBox(result.disclaimer!),
        const SizedBox(height: 8),
      ],
      if (result.responseMs != null)
        Text(
          '${result.count} live price${result.count == 1 ? '' : 's'} · ${result.responseMs} ms',
          style: const TextStyle(fontSize: 12, color: AppColors.muted),
        ),
    ];

    if (result.isEmpty) {
      return ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        children: [
          ...children,
          const SizedBox(height: 48),
          const EmptyView(
            icon: Icons.search_off_rounded,
            title: 'No results for this search',
            message: 'Try different dates, a nearby city or another category.',
          ),
        ],
      );
    }

    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.fromLTRB(16, 8, 16, 32),
      children: [
        ...children,
        const SectionHeader('Live prices', padding: EdgeInsets.fromLTRB(0, 16, 0, 8)),
        if (result.offers.isEmpty)
          const Text(
            'No live prices for this search. Check prices on the partner sites below.',
            style: TextStyle(color: AppColors.muted),
          )
        else
          for (final offer in result.offers) ...[
            OfferCard(offer: offer),
            const SizedBox(height: 12),
          ],
        if (result.partners.isNotEmpty) ...[
          const SectionHeader('Check price on partner site', padding: EdgeInsets.fromLTRB(0, 16, 0, 8)),
          for (final partner in result.partners) ...[
            PartnerTile(partner: partner),
            const SizedBox(height: 10),
          ],
        ],
        if (result.sponsored.isNotEmpty) ...[
          const SectionHeader('Sponsored', padding: EdgeInsets.fromLTRB(0, 16, 0, 8)),
          for (final listing in result.sponsored) ...[
            SponsoredCard(listing: listing),
            const SizedBox(height: 12),
          ],
        ],
        const SizedBox(height: 8),
        const Text(
          'Links open on the partner site in your browser. Prices and availability are set by the partner.',
          textAlign: TextAlign.center,
          style: TextStyle(fontSize: 12, color: AppColors.muted),
        ),
      ],
    );
  }
}

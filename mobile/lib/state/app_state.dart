import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../models/app_config.dart';
import '../models/guide.dart';
import '../models/paginated.dart';
import '../models/search_result.dart';
import '../models/sponsored_listing.dart';
import '../models/support_ticket.dart';
import '../models/tool.dart';
import '../models/trip.dart';
import '../models/wallet.dart';
import 'providers.dart';

/// `/app/config` (cached copy used when offline).
final appConfigProvider = FutureProvider<AppConfig>(
  (ref) => ref.watch(configRepositoryProvider).load(),
);

/// Config value for widgets that can render with defaults while loading.
final configValueProvider = Provider<AppConfig>(
  (ref) => ref.watch(appConfigProvider).valueOrNull ?? AppConfig.fallback,
);

final destinationsProvider = FutureProvider.autoDispose<List<Destination>>(
  (ref) => ref.watch(contentRepositoryProvider).destinations(),
);

final homeSponsoredProvider = FutureProvider.autoDispose<List<SponsoredListing>>(
  (ref) => ref.watch(contentRepositoryProvider).sponsored(),
);

/// First page of guides, for the home rail.
final homeGuidesProvider = FutureProvider.autoDispose<Paginated<Guide>>(
  (ref) => ref.watch(contentRepositoryProvider).guides(page: 1),
);

final guideProvider = FutureProvider.autoDispose.family<Guide, String>(
  (ref, slug) => ref.watch(contentRepositoryProvider).guide(slug),
);

final legalProvider = FutureProvider.autoDispose.family<LegalPage, String>(
  (ref, slug) => ref.watch(contentRepositoryProvider).legal(slug),
);

final searchResultsProvider = FutureProvider.autoDispose.family<SearchResult, SearchParams>(
  (ref, params) => ref.watch(searchRepositoryProvider).search(params),
);

/// The latest planner output, shown on the draft screen until saved.
final plannerDraftProvider = StateProvider<Trip?>((ref) => null);

final tripProvider = FutureProvider.autoDispose.family<Trip, String>(
  (ref, id) => ref.watch(tripRepositoryProvider).get(id),
);

final walletProvider = FutureProvider.autoDispose<Wallet>(
  (ref) => ref.watch(walletRepositoryProvider).wallet(),
);

final referralsProvider = FutureProvider.autoDispose<ReferralInfo>(
  (ref) => ref.watch(walletRepositoryProvider).referrals(),
);

final ticketProvider = FutureProvider.autoDispose.family<SupportTicket, String>(
  (ref, id) => ref.watch(supportRepositoryProvider).ticket(id),
);

/// `GET /tools` (kept while the app runs; the catalogue rarely changes).
final toolsCatalogProvider = FutureProvider<ToolsCatalog>(
  (ref) => ref.watch(toolsRepositoryProvider).tools(),
);

final toolProvider = FutureProvider.autoDispose.family<Tool, String>(
  (ref, slug) => ref.watch(toolsRepositoryProvider).tool(slug),
);

/// `GET /home/fares` for the home "Fares right now" section.
final homeFaresProvider = FutureProvider.autoDispose<HomeFares>(
  (ref) => ref.watch(toolsRepositoryProvider).homeFares(),
);

/// Reference rates for the currency converter table (base INR).
final currencyRatesProvider = FutureProvider.autoDispose<CurrencyRates>(
  (ref) => ref.watch(toolsRepositoryProvider).currencyRates(),
);

/// The signed-in user's price alerts.
final priceAlertsProvider = FutureProvider.autoDispose<List<PriceAlert>>(
  (ref) => ref.watch(toolsRepositoryProvider).priceAlerts(),
);

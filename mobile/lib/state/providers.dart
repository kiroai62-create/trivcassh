import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/api_client.dart';
import '../core/storage.dart';
import '../repositories/auth_repository.dart';
import '../repositories/config_repository.dart';
import '../repositories/content_repository.dart';
import '../repositories/planner_repository.dart';
import '../repositories/search_repository.dart';
import '../repositories/support_repository.dart';
import '../repositories/tools_repository.dart';
import '../repositories/trip_repository.dart';
import '../repositories/wallet_repository.dart';
import 'auth_state.dart';

/// Overridden in `main()` with an initialised instance.
final prefsProvider = Provider<Prefs>((ref) {
  throw UnimplementedError('prefsProvider must be overridden in main()');
});

final tokenStorageProvider = Provider<TokenStorage>((ref) => TokenStorage());

final apiClientProvider = Provider<ApiClient>((ref) {
  return ApiClient(
    tokens: ref.watch(tokenStorageProvider),
    // Read lazily: the auth notifier depends on this client, so it must not be
    // read while the client is being built.
    onUnauthorized: () => ref.read(authProvider.notifier).onSessionExpired(),
  );
});

final authRepositoryProvider = Provider<AuthRepository>(
  (ref) => AuthRepository(ref.watch(apiClientProvider), ref.watch(tokenStorageProvider)),
);

final configRepositoryProvider = Provider<ConfigRepository>(
  (ref) => ConfigRepository(ref.watch(apiClientProvider), ref.watch(prefsProvider)),
);

final searchRepositoryProvider =
    Provider<SearchRepository>((ref) => SearchRepository(ref.watch(apiClientProvider)));

final plannerRepositoryProvider =
    Provider<PlannerRepository>((ref) => PlannerRepository(ref.watch(apiClientProvider)));

final tripRepositoryProvider =
    Provider<TripRepository>((ref) => TripRepository(ref.watch(apiClientProvider)));

final walletRepositoryProvider =
    Provider<WalletRepository>((ref) => WalletRepository(ref.watch(apiClientProvider)));

final contentRepositoryProvider =
    Provider<ContentRepository>((ref) => ContentRepository(ref.watch(apiClientProvider)));

final supportRepositoryProvider =
    Provider<SupportRepository>((ref) => SupportRepository(ref.watch(apiClientProvider)));

final toolsRepositoryProvider =
    Provider<ToolsRepository>((ref) => ToolsRepository(ref.watch(apiClientProvider)));

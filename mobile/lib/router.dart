import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import 'models/search_result.dart';
import 'screens/auth/login_screen.dart';
import 'screens/auth/otp_verify_screen.dart';
import 'screens/auth/register_screen.dart';
import 'screens/guides/guide_detail_screen.dart';
import 'screens/guides/guides_screen.dart';
import 'screens/home/home_screen.dart';
import 'screens/legal/legal_detail_screen.dart';
import 'screens/legal/legal_list_screen.dart';
import 'screens/main_shell.dart';
import 'screens/planner/planner_screen.dart';
import 'screens/planner/trip_draft_screen.dart';
import 'screens/profile/edit_profile_screen.dart';
import 'screens/profile/profile_screen.dart';
import 'screens/profile/referrals_screen.dart';
import 'screens/search/search_form_screen.dart';
import 'screens/search/search_results_screen.dart';
import 'screens/splash_screen.dart';
import 'screens/support/new_ticket_screen.dart';
import 'screens/support/support_list_screen.dart';
import 'screens/support/ticket_detail_screen.dart';
import 'screens/tools/tool_detail_screen.dart';
import 'screens/tools/tools_screen.dart';
import 'screens/trips/trip_detail_screen.dart';
import 'screens/trips/trips_screen.dart';
import 'screens/wallet/wallet_screen.dart';
import 'state/auth_state.dart';

final rootNavigatorKey = GlobalKey<NavigatorState>(debugLabel: 'root');

/// Paths (and their children) that need a signed-in user.
const _protectedPrefixes = ['/trips', '/wallet', '/profile'];

bool _isProtected(String location) =>
    _protectedPrefixes.any((p) => location == p || location.startsWith('$p/'));

/// Builds a login location that returns to [from] afterwards.
String loginLocation({String? from}) =>
    from == null ? '/login' : '/login?from=${Uri.encodeComponent(from)}';

final routerProvider = Provider<GoRouter>((ref) {
  // Re-run redirects whenever the auth status changes.
  final refresh = ValueNotifier<int>(0);
  ref.listen<AuthState>(authProvider, (previous, next) {
    if (previous?.status != next.status) refresh.value++;
  });

  final router = GoRouter(
    navigatorKey: rootNavigatorKey,
    initialLocation: '/splash',
    refreshListenable: refresh,
    redirect: (context, state) {
      final auth = ref.read(authProvider);
      final location = state.matchedLocation;

      if (!auth.isKnown) {
        if (location == '/splash') return null;
        return '/splash?from=${Uri.encodeComponent(state.uri.toString())}';
      }
      if (_isProtected(location) && !auth.isAuthenticated) {
        return loginLocation(from: state.uri.toString());
      }
      return null;
    },
    routes: [
      GoRoute(
        path: '/splash',
        builder: (context, state) => SplashScreen(from: state.uri.queryParameters['from']),
      ),
      GoRoute(
        path: '/login',
        builder: (context, state) => LoginScreen(from: state.uri.queryParameters['from']),
      ),
      GoRoute(
        path: '/login-verify',
        builder: (context, state) {
          final q = state.uri.queryParameters;
          return OtpVerifyScreen(
            channel: q['channel'] ?? 'email',
            identifier: q['identifier'] ?? '',
            resendIn: int.tryParse(q['resend'] ?? '') ?? 60,
          );
        },
      ),
      GoRoute(
        path: '/register',
        builder: (context, state) => const RegisterScreen(),
      ),
      GoRoute(
        path: '/search',
        builder: (context, state) =>
            SearchFormScreen(initialCategory: state.uri.queryParameters['category']),
        routes: [
          GoRoute(
            path: 'results',
            builder: (context, state) =>
                SearchResultsScreen(params: SearchParams.fromQuery(state.uri.queryParameters)),
          ),
        ],
      ),
      GoRoute(
        path: '/guides',
        builder: (context, state) => const GuidesScreen(),
        routes: [
          GoRoute(
            path: ':slug',
            builder: (context, state) => GuideDetailScreen(slug: state.pathParameters['slug']!),
          ),
        ],
      ),
      GoRoute(
        path: '/legal',
        builder: (context, state) => const LegalListScreen(),
        routes: [
          GoRoute(
            path: ':slug',
            builder: (context, state) => LegalDetailScreen(slug: state.pathParameters['slug']!),
          ),
        ],
      ),
      StatefulShellRoute.indexedStack(
        builder: (context, state, shell) => MainShell(shell: shell),
        branches: [
          StatefulShellBranch(routes: [
            GoRoute(path: '/home', builder: (context, state) => const HomeScreen()),
          ]),
          StatefulShellBranch(routes: [
            GoRoute(
              path: '/planner',
              builder: (context, state) => PlannerScreen(
                initialDestination: state.uri.queryParameters['destination'],
              ),
              routes: [
                GoRoute(path: 'draft', builder: (context, state) => const TripDraftScreen()),
              ],
            ),
          ]),
          // Free travel tools (public, no sign-in needed).
          StatefulShellBranch(routes: [
            GoRoute(
              path: '/tools',
              builder: (context, state) => const ToolsScreen(),
              routes: [
                GoRoute(
                  path: ':slug',
                  builder: (context, state) => ToolDetailScreen(slug: state.pathParameters['slug']!),
                ),
              ],
            ),
          ]),
          StatefulShellBranch(routes: [
            GoRoute(
              path: '/trips',
              builder: (context, state) => const TripsScreen(),
              routes: [
                GoRoute(
                  path: ':id',
                  builder: (context, state) => TripDetailScreen(tripId: state.pathParameters['id']!),
                ),
              ],
            ),
          ]),
          StatefulShellBranch(routes: [
            GoRoute(path: '/wallet', builder: (context, state) => const WalletScreen()),
          ]),
          StatefulShellBranch(routes: [
            GoRoute(
              path: '/profile',
              builder: (context, state) => const ProfileScreen(),
              routes: [
                GoRoute(path: 'edit', builder: (context, state) => const EditProfileScreen()),
                GoRoute(path: 'referrals', builder: (context, state) => const ReferralsScreen()),
                GoRoute(
                  path: 'support',
                  builder: (context, state) => const SupportListScreen(),
                  routes: [
                    GoRoute(path: 'new', builder: (context, state) => const NewTicketScreen()),
                    GoRoute(
                      path: ':ticketId',
                      builder: (context, state) =>
                          TicketDetailScreen(ticketId: state.pathParameters['ticketId']!),
                    ),
                  ],
                ),
              ],
            ),
          ]),
        ],
      ),
    ],
    errorBuilder: (context, state) => Scaffold(
      appBar: AppBar(title: const Text('Not found')),
      body: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Text("This page doesn't exist."),
            const SizedBox(height: 12),
            FilledButton(onPressed: () => context.go('/home'), child: const Text('Go home')),
          ],
        ),
      ),
    ),
  );

  ref.onDispose(() {
    router.dispose();
    refresh.dispose();
  });
  return router;
});

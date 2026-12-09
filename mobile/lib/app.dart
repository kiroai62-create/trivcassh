import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'router.dart';
import 'state/auth_state.dart';
import 'theme.dart';

/// Global messenger so non-widget code (e.g. session expiry) can show SnackBars.
final rootMessengerKey = GlobalKey<ScaffoldMessengerState>();

class TrivCashApp extends ConsumerWidget {
  const TrivCashApp({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final router = ref.watch(routerProvider);

    ref.listen<AuthState>(authProvider, (previous, next) {
      if (previous?.isAuthenticated == true && next.sessionExpired) {
        rootMessengerKey.currentState?.showSnackBar(
          const SnackBar(content: Text('Your session has expired. Please sign in again.')),
        );
      }
    });

    return MaterialApp.router(
      title: 'TrivCash',
      debugShowCheckedModeBanner: false,
      theme: buildTheme(),
      themeMode: ThemeMode.light,
      scaffoldMessengerKey: rootMessengerKey,
      routerConfig: router,
    );
  }
}

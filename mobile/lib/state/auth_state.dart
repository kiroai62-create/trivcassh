import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/api_client.dart';
import '../models/auth_result.dart';
import '../models/user.dart';
import 'providers.dart';

enum AuthStatus { unknown, authenticated, unauthenticated }

@immutable
class AuthState {
  const AuthState._(this.status, this.user, {this.sessionExpired = false});

  const AuthState.unknown() : this._(AuthStatus.unknown, null);
  const AuthState.authenticated(User? user) : this._(AuthStatus.authenticated, user);
  const AuthState.unauthenticated({bool sessionExpired = false})
      : this._(AuthStatus.unauthenticated, null, sessionExpired: sessionExpired);

  final AuthStatus status;

  /// May be null right after an offline restore; call
  /// [AuthNotifier.refreshUser] to load it.
  final User? user;

  /// True when the server rejected the token (401) rather than a manual logout.
  final bool sessionExpired;

  bool get isAuthenticated => status == AuthStatus.authenticated;
  bool get isKnown => status != AuthStatus.unknown;
}

class AuthNotifier extends Notifier<AuthState> {
  Future<void>? _restoring;

  @override
  AuthState build() => const AuthState.unknown();

  /// Restores the session from the stored token. Safe to call repeatedly.
  Future<void> restore() => _restoring ??= _restore();

  Future<void> _restore() async {
    final repo = ref.read(authRepositoryProvider);
    final token = await repo.storedToken();
    if (token == null || token.isEmpty) {
      state = const AuthState.unauthenticated();
      return;
    }
    try {
      // Refresh tokens that are close to expiry so the user stays signed in.
      if (await repo.tokenExpiresWithin(const Duration(days: 7))) {
        try {
          final refreshed = await repo.refresh();
          state = AuthState.authenticated(refreshed.user);
          return;
        } on ApiException catch (e) {
          if (e.isUnauthenticated) rethrow;
        }
      }
      final user = await repo.me();
      state = AuthState.authenticated(user);
    } on ApiException catch (e) {
      if (e.isUnauthenticated) {
        await repo.clearLocal();
        state = const AuthState.unauthenticated();
      } else {
        // Offline or server trouble: keep the session; screens load data later.
        state = const AuthState.authenticated(null);
      }
    }
  }

  void signedIn(AuthResult result) {
    state = AuthState.authenticated(result.user);
  }

  void setUser(User user) {
    state = AuthState.authenticated(user);
  }

  Future<void> refreshUser() async {
    if (!state.isAuthenticated) return;
    final user = await ref.read(authRepositoryProvider).me();
    if (state.isAuthenticated) state = AuthState.authenticated(user);
  }

  Future<void> logout() async {
    await ref.read(authRepositoryProvider).logout();
    state = const AuthState.unauthenticated();
  }

  /// Called by the API client when an authenticated request returns 401.
  void onSessionExpired() {
    if (state.status == AuthStatus.unauthenticated) return;
    state = const AuthState.unauthenticated(sessionExpired: true);
  }
}

final authProvider = NotifierProvider<AuthNotifier, AuthState>(AuthNotifier.new);

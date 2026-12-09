import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../repositories/trip_repository.dart';
import '../../state/app_state.dart';
import '../../state/providers.dart';
import '../../widgets/async_views.dart';

/// Runs trip mutations and refreshes the trip afterwards, so totals and
/// ordering always come from the server.
class TripActions {
  TripActions(this._ref, this.tripId);

  final WidgetRef _ref;
  final String tripId;

  TripRepository get repo => _ref.read(tripRepositoryProvider);

  /// Re-fetches the trip (keeps showing the old data while loading).
  Future<void> reload() async {
    _ref.invalidate(tripProvider(tripId));
    try {
      await _ref.read(tripProvider(tripId).future);
    } catch (_) {
      // The screen renders the error state.
    }
  }

  /// Runs [action]; shows [success] or the error. Returns true on success.
  Future<bool> run(
    BuildContext context,
    Future<void> Function(TripRepository repo) action, {
    String? success,
  }) async {
    try {
      await action(repo);
      _ref.invalidate(tripProvider(tripId));
      if (success != null && context.mounted) showSnack(context, success);
      return true;
    } catch (e) {
      if (context.mounted) showErrorSnack(context, e);
      return false;
    }
  }
}

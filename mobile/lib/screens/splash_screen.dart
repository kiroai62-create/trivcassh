import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../core/config.dart';
import '../core/launch.dart';
import '../models/app_config.dart';
import '../state/app_state.dart';
import '../state/auth_state.dart';
import '../theme.dart';
import '../widgets/async_views.dart';

/// Loads `/app/config` and restores the saved session before entering the app.
class SplashScreen extends ConsumerStatefulWidget {
  const SplashScreen({super.key, this.from});

  final String? from;

  @override
  ConsumerState<SplashScreen> createState() => _SplashScreenState();
}

class _SplashScreenState extends ConsumerState<SplashScreen> {
  Object? _error;
  AppConfig? _updateRequired;

  @override
  void initState() {
    super.initState();
    _start();
  }

  Future<void> _start() async {
    final restore = ref.read(authProvider.notifier).restore();
    AppConfig config;
    try {
      config = await ref.read(appConfigProvider.future);
    } catch (e) {
      await restore;
      if (mounted) setState(() => _error = e);
      return;
    }
    await restore;
    if (!mounted) return;

    final min = config.minAppVersion;
    if (min != null && compareVersions(Env.appVersion, min) < 0) {
      setState(() => _updateRequired = config);
      return;
    }

    final from = widget.from;
    final target =
        (from == null || from.isEmpty || from.startsWith('/splash')) ? '/home' : from;
    context.go(target);
  }

  void _retry() {
    setState(() => _error = null);
    ref.invalidate(appConfigProvider);
    _start();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      body: SafeArea(
        child: Center(
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const _BrandMark(),
                const SizedBox(height: 12),
                const Text(
                  'Compare. Book on partner sites. Earn cashback.',
                  textAlign: TextAlign.center,
                  style: TextStyle(color: AppColors.muted),
                ),
                const SizedBox(height: 32),
                if (_updateRequired != null)
                  _UpdateRequired(config: _updateRequired!)
                else if (_error != null)
                  ErrorView(error: _error!, onRetry: _retry)
                else
                  const CircularProgressIndicator(),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _BrandMark extends StatelessWidget {
  const _BrandMark();

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Container(
          width: 72,
          height: 72,
          decoration: BoxDecoration(
            gradient: const LinearGradient(
              colors: [AppColors.primary, AppColors.teal],
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
            ),
            borderRadius: BorderRadius.circular(22),
            boxShadow: softShadow,
          ),
          child: const Icon(Icons.travel_explore_rounded, color: Colors.white, size: 38),
        ),
        const SizedBox(height: 16),
        RichText(
          text: const TextSpan(
            style: TextStyle(fontSize: 30, fontWeight: FontWeight.w800),
            children: [
              TextSpan(text: 'Triv', style: TextStyle(color: AppColors.ink)),
              TextSpan(text: 'Cash', style: TextStyle(color: AppColors.primary)),
            ],
          ),
        ),
      ],
    );
  }
}

class _UpdateRequired extends StatelessWidget {
  const _UpdateRequired({required this.config});

  final AppConfig config;

  static const _playStoreUrl =
      'https://play.google.com/store/apps/details?id=com.trivcash.trivcash';

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Text('Update required', style: Theme.of(context).textTheme.titleMedium),
        const SizedBox(height: 8),
        Text(
          'This version (${Env.appVersion}) is no longer supported. '
          'Please update to ${config.latestAppVersion ?? config.minAppVersion} or later.',
          textAlign: TextAlign.center,
          style: const TextStyle(color: AppColors.muted),
        ),
        const SizedBox(height: 16),
        FilledButton(
          onPressed: () => openExternal(context, _playStoreUrl),
          child: const Text('Update on Google Play'),
        ),
      ],
    );
  }
}

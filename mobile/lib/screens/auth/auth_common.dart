import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../theme.dart';

final emailPattern = RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$');

String? validateEmail(String? v) {
  final s = v?.trim() ?? '';
  if (s.isEmpty) return 'Enter your email';
  if (!emailPattern.hasMatch(s)) return 'Enter a valid email';
  return null;
}

/// Leaves the auth flow after a successful sign-in.
///
/// If the login screen was pushed (e.g. "Save trip" while signed out) it pops
/// back with `true` so the caller can continue; otherwise it navigates to
/// [from] or home.
void finishAuth(BuildContext context, {String? from}) {
  if (context.canPop()) {
    context.pop(true);
  } else {
    final target = (from == null || from.isEmpty || from.startsWith('/login')) ? '/home' : from;
    context.go(target);
  }
}

class AuthHeader extends StatelessWidget {
  const AuthHeader({super.key, required this.title, required this.subtitle});

  final String title;
  final String subtitle;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(title, style: Theme.of(context).textTheme.headlineSmall),
        const SizedBox(height: 6),
        Text(subtitle, style: const TextStyle(color: AppColors.muted)),
      ],
    );
  }
}

/// Small button-loading spinner.
class ButtonSpinner extends StatelessWidget {
  const ButtonSpinner({super.key});

  @override
  Widget build(BuildContext context) => const SizedBox(
        width: 20,
        height: 20,
        child: CircularProgressIndicator(strokeWidth: 2.4, color: Colors.white),
      );
}

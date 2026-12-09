import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/config.dart';
import '../../core/format.dart';
import '../../core/launch.dart';
import '../../models/user.dart';
import '../../state/app_state.dart';
import '../../state/auth_state.dart';
import '../../theme.dart';
import '../../widgets/app_card.dart';
import '../../widgets/async_views.dart';
import '../../widgets/dialogs.dart';
import '../../widgets/icons.dart';

class ProfileScreen extends ConsumerStatefulWidget {
  const ProfileScreen({super.key});

  @override
  ConsumerState<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends ConsumerState<ProfileScreen> {
  Object? _loadError;

  @override
  void initState() {
    super.initState();
    if (ref.read(authProvider).user == null) _loadUser();
  }

  Future<void> _loadUser() async {
    try {
      await ref.read(authProvider.notifier).refreshUser();
      if (mounted) setState(() => _loadError = null);
    } catch (e) {
      if (mounted) setState(() => _loadError = e);
    }
  }

  Future<void> _logout() async {
    final ok = await confirmDialog(
      context,
      title: 'Sign out?',
      message: 'You can sign back in any time with a one-time code.',
      confirmLabel: 'Sign out',
    );
    if (!ok || !mounted) return;
    // Leave protected screens first so the redirect doesn't bounce to login.
    context.go('/home');
    await ref.read(authProvider.notifier).logout();
  }

  void _copyReferral(String code) {
    Clipboard.setData(ClipboardData(text: code));
    showSnack(context, 'Referral code copied. Share it with friends!');
  }

  @override
  Widget build(BuildContext context) {
    final user = ref.watch(authProvider).user;
    final config = ref.watch(configValueProvider);
    final partnerApply = config.links.partnerApply;

    return Scaffold(
      appBar: AppBar(title: const Text('Profile')),
      body: RefreshIndicator(
        onRefresh: _loadUser,
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.fromLTRB(16, 4, 16, 32),
          children: [
            if (user == null)
              AppCard(
                child: _loadError == null
                    ? const SizedBox(height: 80, child: LoadingView())
                    : ErrorView(error: _loadError!, onRetry: _loadUser, compact: true),
              )
            else ...[
              _UserCard(user: user, onEdit: () => context.push('/profile/edit')),
              if (user.referralCode != null) ...[
                const SizedBox(height: 12),
                AppCard(
                  child: Row(
                    children: [
                      const Icon(Icons.card_giftcard_rounded, color: AppColors.deal),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text('Your referral code', style: TextStyle(fontSize: 12, color: AppColors.muted)),
                            Text(
                              user.referralCode!,
                              style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800, letterSpacing: 1.5),
                            ),
                          ],
                        ),
                      ),
                      IconButton(
                        tooltip: 'Copy code',
                        icon: const Icon(Icons.copy_rounded),
                        onPressed: () => _copyReferral(user.referralCode!),
                      ),
                      TextButton(
                        onPressed: () => context.push('/profile/referrals'),
                        child: const Text('Invites'),
                      ),
                    ],
                  ),
                ),
              ],
            ],
            const SizedBox(height: 12),
            AppCard(
              padding: const EdgeInsets.symmetric(vertical: 4),
              child: Column(
                children: [
                  _Row(
                    icon: Icons.support_agent_rounded,
                    title: 'Help & support',
                    subtitle: 'Your tickets and new requests',
                    onTap: () => context.push('/profile/support'),
                  ),
                  _Row(
                    icon: Icons.verified_user_outlined,
                    title: 'KYC verification',
                    subtitle: 'Completed on the TrivCash website',
                    external: true,
                    onTap: () => openExternal(context, Env.kycUrl),
                  ),
                  if (config.supportEmail != null)
                    _Row(
                      icon: Icons.mail_outline_rounded,
                      title: 'Email us',
                      subtitle: config.supportEmail!,
                      external: true,
                      onTap: () => openExternal(context, 'mailto:${config.supportEmail}'),
                    ),
                ],
              ),
            ),
            const SizedBox(height: 12),
            AppCard(
              padding: const EdgeInsets.symmetric(vertical: 4),
              child: Column(
                children: [
                  _Row(
                    icon: Icons.policy_outlined,
                    title: 'Legal & policies',
                    subtitle: 'Privacy, terms, cashback terms and more',
                    onTap: () => context.push('/legal'),
                  ),
                  if (partnerApply != null)
                    _Row(
                      icon: Icons.handshake_outlined,
                      title: 'Partner with us',
                      subtitle: 'List your hotel, tours or travel business',
                      external: true,
                      onTap: () => openExternal(context, partnerApply),
                    ),
                  _Row(
                    icon: Icons.menu_book_outlined,
                    title: 'Travel guides',
                    onTap: () => context.push('/guides'),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 20),
            OutlinedButton.icon(
              onPressed: _logout,
              icon: const Icon(Icons.logout_rounded, color: AppColors.danger),
              label: const Text('Sign out', style: TextStyle(color: AppColors.danger)),
            ),
            const SizedBox(height: 16),
            Text(
              '${config.name} v${Env.appVersion}',
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: 12, color: AppColors.muted),
            ),
          ],
        ),
      ),
    );
  }
}

class _UserCard extends StatelessWidget {
  const _UserCard({required this.user, required this.onEdit});

  final User user;
  final VoidCallback onEdit;

  @override
  Widget build(BuildContext context) {
    final kyc = user.kycStatus ?? 'not started';
    return AppCard(
      child: Row(
        children: [
          CircleAvatar(
            radius: 30,
            backgroundColor: AppColors.primary.withValues(alpha: 0.12),
            foregroundImage: user.avatarUrl == null ? null : CachedNetworkImageProvider(user.avatarUrl!),
            child: Text(
              user.initials,
              style: const TextStyle(color: AppColors.primary, fontWeight: FontWeight.w800, fontSize: 20),
            ),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(user.displayName, style: Theme.of(context).textTheme.titleMedium),
                if (user.email != null)
                  _Contact(icon: Icons.mail_outline_rounded, text: user.email!, verified: user.emailVerified),
                if (user.phone != null)
                  _Contact(icon: Icons.phone_android_rounded, text: user.phone!, verified: user.phoneVerified),
                const SizedBox(height: 6),
                Pill(
                  label: 'KYC: ${Fmt.titleCase(kyc)}',
                  color: statusColor(kyc),
                  icon: Icons.verified_user_outlined,
                ),
              ],
            ),
          ),
          IconButton(tooltip: 'Edit profile', onPressed: onEdit, icon: const Icon(Icons.edit_outlined)),
        ],
      ),
    );
  }
}

class _Contact extends StatelessWidget {
  const _Contact({required this.icon, required this.text, required this.verified});

  final IconData icon;
  final String text;
  final bool verified;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(top: 2),
      child: Row(
        children: [
          Icon(icon, size: 14, color: AppColors.muted),
          const SizedBox(width: 4),
          Flexible(
            child: Text(
              text,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontSize: 13, color: AppColors.muted),
            ),
          ),
          if (verified) ...[
            const SizedBox(width: 4),
            const Icon(Icons.verified_rounded, size: 14, color: AppColors.success),
          ],
        ],
      ),
    );
  }
}

class _Row extends StatelessWidget {
  const _Row({
    required this.icon,
    required this.title,
    required this.onTap,
    this.subtitle,
    this.external = false,
  });

  final IconData icon;
  final String title;
  final String? subtitle;
  final VoidCallback onTap;
  final bool external;

  @override
  Widget build(BuildContext context) {
    return ListTile(
      leading: Icon(icon, color: AppColors.primary),
      title: Text(title),
      subtitle: subtitle == null ? null : Text(subtitle!),
      trailing: Icon(
        external ? Icons.open_in_new_rounded : Icons.chevron_right_rounded,
        color: AppColors.muted,
        size: external ? 18 : 24,
      ),
      onTap: onTap,
    );
  }
}

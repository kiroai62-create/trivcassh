import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api_client.dart';
import '../../state/auth_state.dart';
import '../../state/providers.dart';
import '../../theme.dart';
import '../../widgets/async_views.dart';
import '../auth/auth_common.dart';

class EditProfileScreen extends ConsumerStatefulWidget {
  const EditProfileScreen({super.key});

  @override
  ConsumerState<EditProfileScreen> createState() => _EditProfileScreenState();
}

class _EditProfileScreenState extends ConsumerState<EditProfileScreen> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _name;
  late final TextEditingController _email;
  late final TextEditingController _phone;
  bool _busy = false;
  ApiException? _error;

  @override
  void initState() {
    super.initState();
    final user = ref.read(authProvider).user;
    _name = TextEditingController(text: user?.name ?? '');
    _email = TextEditingController(text: user?.email ?? '');
    _phone = TextEditingController(text: user?.phone ?? '');
  }

  @override
  void dispose() {
    _name.dispose();
    _email.dispose();
    _phone.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    setState(() => _error = null);
    if (!_formKey.currentState!.validate()) return;
    final current = ref.read(authProvider).user;
    String? changed(String value, String? original) {
      final v = value.trim();
      return v == (original ?? '') ? null : v;
    }

    final name = changed(_name.text, current?.name);
    final email = changed(_email.text, current?.email);
    final phone = changed(_phone.text.replaceAll(' ', ''), current?.phone);
    if (name == null && email == null && phone == null) {
      context.pop();
      return;
    }
    setState(() => _busy = true);
    try {
      final repo = ref.read(authRepositoryProvider);
      // New email/phone must be verified with a one-time code before saving.
      String? emailCode;
      String? phoneCode;
      if (email != null && email.isNotEmpty) {
        emailCode = await _verify('email', email);
        if (emailCode == null) return;
      }
      if (phone != null && phone.isNotEmpty) {
        phoneCode = await _verify('phone', phone);
        if (phoneCode == null) return;
      }
      final user = await repo.updateMe(
        name: name,
        email: email,
        phone: phone,
        emailCode: emailCode,
        phoneCode: phoneCode,
      );
      ref.read(authProvider.notifier).setUser(user);
      if (!mounted) return;
      showSnack(context, 'Profile updated');
      context.pop();
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  /// Sends a code to [identifier] and asks the user to type it. Returns null if cancelled.
  Future<String?> _verify(String channel, String identifier) async {
    final sent = await ref.read(authRepositoryProvider).sendOtp(channel: channel, identifier: identifier);
    if (!mounted) return null;
    if (sent.debugCode != null) showSnack(context, 'Dev code: ${sent.debugCode}');
    final controller = TextEditingController();
    final code = await showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(channel == 'email' ? 'Verify new email' : 'Verify new phone'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('Enter the 6-digit code sent to $identifier.'),
            const SizedBox(height: 12),
            TextField(
              controller: controller,
              keyboardType: TextInputType.number,
              maxLength: 6,
              autofocus: true,
              decoration: const InputDecoration(labelText: 'Code'),
            ),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.of(ctx).pop(), child: const Text('Cancel')),
          FilledButton(
            onPressed: () => Navigator.of(ctx).pop(controller.text.trim()),
            child: const Text('Verify'),
          ),
        ],
      ),
    );
    controller.dispose();
    return (code == null || code.length != 6) ? null : code;
  }

  @override
  Widget build(BuildContext context) {
    final generalError = _error != null && _error!.fields.isEmpty ? _error!.message : null;
    return Scaffold(
      appBar: AppBar(title: const Text('Edit profile')),
      body: SafeArea(
        child: Form(
          key: _formKey,
          child: ListView(
            padding: const EdgeInsets.all(20),
            children: [
              TextFormField(
                controller: _name,
                textCapitalization: TextCapitalization.words,
                decoration: InputDecoration(
                  labelText: 'Full name',
                  prefixIcon: const Icon(Icons.person_outline_rounded),
                  errorText: _error?.fieldError('name'),
                ),
                validator: (v) => (v == null || v.trim().isEmpty) ? 'Enter your name' : null,
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _email,
                keyboardType: TextInputType.emailAddress,
                decoration: InputDecoration(
                  labelText: 'Email',
                  prefixIcon: const Icon(Icons.mail_outline_rounded),
                  errorText: _error?.fieldError('email'),
                ),
                validator: (v) => (v == null || v.trim().isEmpty) ? null : validateEmail(v),
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _phone,
                keyboardType: TextInputType.phone,
                decoration: InputDecoration(
                  labelText: 'Mobile (with country code)',
                  hintText: '+919876543210',
                  prefixIcon: const Icon(Icons.phone_android_rounded),
                  errorText: _error?.fieldError('phone'),
                ),
                validator: (v) {
                  final s = (v ?? '').replaceAll(' ', '');
                  if (s.isEmpty) return null;
                  if (!RegExp(r'^\+[1-9]\d{6,14}$').hasMatch(s)) {
                    return 'Use international format, e.g. +919876543210';
                  }
                  return null;
                },
              ),
              const SizedBox(height: 8),
              const Text(
                'A new email or phone is verified with a one-time code before it is saved.',
                style: TextStyle(fontSize: 12, color: AppColors.muted),
              ),
              if (generalError != null) ...[
                const SizedBox(height: 12),
                Text(generalError, style: const TextStyle(color: AppColors.danger)),
              ],
              const SizedBox(height: 24),
              FilledButton(
                onPressed: _busy ? null : _save,
                child: _busy ? const ButtonSpinner() : const Text('Save'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

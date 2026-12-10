import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api_client.dart';
import '../../state/app_state.dart';
import '../../state/auth_state.dart';
import '../../state/providers.dart';
import '../../theme.dart';
import '../../widgets/async_views.dart';
import 'auth_common.dart';

class LoginScreen extends ConsumerStatefulWidget {
  const LoginScreen({super.key, this.from});

  /// Location to return to after signing in (when not pushed).
  final String? from;

  @override
  ConsumerState<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends ConsumerState<LoginScreen> {
  bool _usePassword = false;

  Future<void> _onVerified(bool? ok) async {
    if (ok == true && mounted) finishAuth(context, from: widget.from);
  }

  @override
  Widget build(BuildContext context) {
    final features = ref.watch(configValueProvider).features;
    final tabs = <Tab>[
      if (features.emailOtp) const Tab(text: 'Email OTP'),
      if (features.phoneOtp) const Tab(text: 'Phone OTP'),
    ];
    final views = <Widget>[
      if (features.emailOtp) _OtpForm(channel: 'email', onVerified: _onVerified),
      if (features.phoneOtp) _OtpForm(channel: 'phone', onVerified: _onVerified),
    ];
    final showPassword = _usePassword || tabs.isEmpty;

    return Scaffold(
      appBar: AppBar(
        leading: context.canPop()
            ? IconButton(icon: const Icon(Icons.close_rounded), onPressed: () => context.pop(false))
            : null,
        actions: [
          if (!context.canPop())
            TextButton(onPressed: () => context.go('/home'), child: const Text('Skip')),
        ],
      ),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.fromLTRB(20, 8, 20, 24),
          children: [
            const AuthHeader(
              title: 'Sign in to TrivCash',
              subtitle: 'Save trips, track cashback and withdraw your earnings.',
            ),
            const SizedBox(height: 24),
            if (showPassword)
              _PasswordForm(onSignedIn: () => finishAuth(context, from: widget.from))
            else
              DefaultTabController(
                length: tabs.length,
                child: Column(
                  children: [
                    Container(
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(14),
                        border: Border.all(color: AppColors.border),
                      ),
                      child: TabBar(
                        tabs: tabs,
                        dividerColor: Colors.transparent,
                        indicatorSize: TabBarIndicatorSize.tab,
                      ),
                    ),
                    const SizedBox(height: 20),
                    SizedBox(height: 230, child: TabBarView(children: views)),
                  ],
                ),
              ),
            const SizedBox(height: 8),
            if (tabs.isNotEmpty)
              TextButton(
                onPressed: () => setState(() => _usePassword = !_usePassword),
                child: Text(_usePassword ? 'Use a one-time code instead' : 'Sign in with email & password'),
              ),
            TextButton(
              onPressed: () async {
                final ok = await context.push<bool>('/register');
                if (ok == true && context.mounted) finishAuth(context, from: widget.from);
              },
              child: const Text('New here? Create an account'),
            ),
            const SizedBox(height: 16),
            const Text(
              'By continuing you agree to the TrivCash Terms of use and Privacy policy.',
              textAlign: TextAlign.center,
              style: TextStyle(fontSize: 12, color: AppColors.muted),
            ),
            TextButton(
              onPressed: () => context.push('/legal'),
              child: const Text('Read the policies'),
            ),
          ],
        ),
      ),
    );
  }
}

class _OtpForm extends ConsumerStatefulWidget {
  const _OtpForm({required this.channel, required this.onVerified});

  final String channel;
  final void Function(bool? ok) onVerified;

  @override
  ConsumerState<_OtpForm> createState() => _OtpFormState();
}

class _OtpFormState extends ConsumerState<_OtpForm> with AutomaticKeepAliveClientMixin {
  final _formKey = GlobalKey<FormState>();
  final _value = TextEditingController();
  final _countryCode = TextEditingController(text: '+91');
  bool _sending = false;
  String? _serverError;

  bool get _isPhone => widget.channel == 'phone';

  @override
  bool get wantKeepAlive => true;

  @override
  void dispose() {
    _value.dispose();
    _countryCode.dispose();
    super.dispose();
  }

  /// Phone in E.164 (e.g. +919876543210).
  String get _identifier {
    if (!_isPhone) return _value.text.trim().toLowerCase();
    final cc = _countryCode.text.replaceAll(RegExp(r'[^0-9]'), '');
    var number = _value.text.replaceAll(RegExp(r'[^0-9]'), '');
    if (cc == '91' && number.length == 11 && number.startsWith('0')) {
      number = number.substring(1);
    }
    return '+$cc$number';
  }

  String? _validatePhone(String? v) {
    final digits = (v ?? '').replaceAll(RegExp(r'[^0-9]'), '');
    final cc = _countryCode.text.replaceAll(RegExp(r'[^0-9]'), '');
    if (digits.isEmpty) return 'Enter your mobile number';
    if (cc.isEmpty) return 'Enter a country code';
    if (cc == '91') {
      final local = digits.length == 11 && digits.startsWith('0') ? digits.substring(1) : digits;
      if (local.length != 10) return 'Enter a 10-digit mobile number';
    } else if (cc.length + digits.length > 15 || digits.length < 6) {
      return 'Enter a valid mobile number';
    }
    return null;
  }

  Future<void> _send() async {
    setState(() => _serverError = null);
    if (!_formKey.currentState!.validate()) return;
    setState(() => _sending = true);
    final identifier = _identifier;
    try {
      final res = await ref
          .read(authRepositoryProvider)
          .sendOtp(channel: widget.channel, identifier: identifier);
      if (!mounted) return;
      if (res.debugCode != null) {
        showSnack(context, 'Dev code: ${res.debugCode}');
      }
      final query = Uri(queryParameters: {
        'channel': widget.channel,
        'identifier': identifier,
        'resend': '${res.resendIn ?? 60}',
      }).query;
      final ok = await context.push<bool>('/login-verify?$query');
      widget.onVerified(ok);
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => _serverError = e.fieldError('identifier') ?? e.message);
    } catch (e) {
      if (mounted) showErrorSnack(context, e);
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    super.build(context);
    return Form(
      key: _formKey,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          if (_isPhone)
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                SizedBox(
                  width: 84,
                  child: TextFormField(
                    controller: _countryCode,
                    keyboardType: TextInputType.phone,
                    inputFormatters: [FilteringTextInputFormatter.allow(RegExp(r'[+0-9]'))],
                    decoration: const InputDecoration(labelText: 'Code'),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: TextFormField(
                    controller: _value,
                    keyboardType: TextInputType.phone,
                    autofillHints: const [AutofillHints.telephoneNumberNational],
                    inputFormatters: [
                      FilteringTextInputFormatter.digitsOnly,
                      LengthLimitingTextInputFormatter(14),
                    ],
                    decoration: InputDecoration(
                      labelText: 'Mobile number',
                      prefixIcon: const Icon(Icons.phone_android_rounded),
                      errorText: _serverError,
                    ),
                    validator: _validatePhone,
                    onFieldSubmitted: (_) => _send(),
                  ),
                ),
              ],
            )
          else
            TextFormField(
              controller: _value,
              keyboardType: TextInputType.emailAddress,
              autofillHints: const [AutofillHints.email],
              decoration: InputDecoration(
                labelText: 'Email address',
                prefixIcon: const Icon(Icons.mail_outline_rounded),
                errorText: _serverError,
              ),
              validator: validateEmail,
              onFieldSubmitted: (_) => _send(),
            ),
          const SizedBox(height: 8),
          Text(
            _isPhone
                ? "We'll text you a 6-digit code. Standard SMS rates may apply."
                : "We'll email you a 6-digit code. No password needed.",
            style: const TextStyle(fontSize: 12, color: AppColors.muted),
          ),
          const SizedBox(height: 20),
          FilledButton(
            onPressed: _sending ? null : _send,
            child: _sending ? const ButtonSpinner() : const Text('Send code'),
          ),
        ],
      ),
    );
  }
}

class _PasswordForm extends ConsumerStatefulWidget {
  const _PasswordForm({required this.onSignedIn});

  final VoidCallback onSignedIn;

  @override
  ConsumerState<_PasswordForm> createState() => _PasswordFormState();
}

class _PasswordFormState extends ConsumerState<_PasswordForm> {
  final _formKey = GlobalKey<FormState>();
  final _email = TextEditingController();
  final _password = TextEditingController();
  bool _busy = false;
  bool _obscure = true;
  ApiException? _error;

  @override
  void dispose() {
    _email.dispose();
    _password.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    setState(() => _error = null);
    if (!_formKey.currentState!.validate()) return;
    setState(() => _busy = true);
    try {
      final result = await ref
          .read(authRepositoryProvider)
          .login(email: _email.text.trim(), password: _password.text);
      ref.read(authProvider.notifier).signedIn(result);
      if (mounted) widget.onSignedIn();
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final generalError = _error != null && _error!.fields.isEmpty ? _error!.message : null;
    return Form(
      key: _formKey,
      child: AutofillGroup(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            TextFormField(
              controller: _email,
              keyboardType: TextInputType.emailAddress,
              autofillHints: const [AutofillHints.email],
              textInputAction: TextInputAction.next,
              decoration: InputDecoration(
                labelText: 'Email address',
                prefixIcon: const Icon(Icons.mail_outline_rounded),
                errorText: _error?.fieldError('email'),
              ),
              validator: validateEmail,
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _password,
              obscureText: _obscure,
              autofillHints: const [AutofillHints.password],
              decoration: InputDecoration(
                labelText: 'Password',
                prefixIcon: const Icon(Icons.lock_outline_rounded),
                errorText: _error?.fieldError('password'),
                suffixIcon: IconButton(
                  icon: Icon(_obscure ? Icons.visibility_outlined : Icons.visibility_off_outlined),
                  onPressed: () => setState(() => _obscure = !_obscure),
                ),
              ),
              validator: (v) => (v == null || v.isEmpty) ? 'Enter your password' : null,
              onFieldSubmitted: (_) => _submit(),
            ),
            if (generalError != null) ...[
              const SizedBox(height: 12),
              Text(generalError, style: const TextStyle(color: AppColors.danger)),
            ],
            const SizedBox(height: 20),
            FilledButton(
              onPressed: _busy ? null : _submit,
              child: _busy ? const ButtonSpinner() : const Text('Sign in'),
            ),
          ],
        ),
      ),
    );
  }
}

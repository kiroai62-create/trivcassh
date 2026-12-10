import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api_client.dart';
import '../../models/auth_result.dart';
import '../../state/auth_state.dart';
import '../../state/providers.dart';
import '../../theme.dart';
import '../../widgets/async_views.dart';
import 'auth_common.dart';

/// Code entry for email/phone OTP, with a resend timer.
///
/// Pops with `true` once signed in (and, for new users, named).
class OtpVerifyScreen extends ConsumerStatefulWidget {
  const OtpVerifyScreen({
    super.key,
    required this.channel,
    required this.identifier,
    this.resendIn = 60,
  });

  final String channel;
  final String identifier;
  final int resendIn;

  @override
  ConsumerState<OtpVerifyScreen> createState() => _OtpVerifyScreenState();
}

class _OtpVerifyScreenState extends ConsumerState<OtpVerifyScreen> {
  final _code = TextEditingController();
  final _name = TextEditingController();
  Timer? _timer;
  late int _secondsLeft;
  bool _busy = false;
  bool _showName = false;
  String? _error;

  /// Set after verification when the account is new and has no name yet.
  AuthResult? _pendingNewUser;

  @override
  void initState() {
    super.initState();
    _startTimer(widget.resendIn > 0 ? widget.resendIn : 60);
  }

  @override
  void dispose() {
    _timer?.cancel();
    _code.dispose();
    _name.dispose();
    super.dispose();
  }

  void _startTimer(int seconds) {
    _timer?.cancel();
    _secondsLeft = seconds;
    _timer = Timer.periodic(const Duration(seconds: 1), (t) {
      if (!mounted) return;
      setState(() {
        _secondsLeft = _secondsLeft > 0 ? _secondsLeft - 1 : 0;
      });
      if (_secondsLeft == 0) t.cancel();
    });
  }

  Future<void> _resend() async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final res = await ref
          .read(authRepositoryProvider)
          .sendOtp(channel: widget.channel, identifier: widget.identifier);
      if (!mounted) return;
      _startTimer(res.resendIn ?? 60);
      showSnack(
        context,
        res.debugCode != null ? 'New code sent. Dev code: ${res.debugCode}' : 'A new code has been sent.',
      );
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _verify() async {
    final code = _code.text.trim();
    if (code.length < 4) {
      setState(() => _error = 'Enter the code we sent you');
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final result = await ref.read(authRepositoryProvider).verifyOtp(
            channel: widget.channel,
            identifier: widget.identifier,
            code: code,
            name: _showName ? _name.text : null,
          );
      ref.read(authProvider.notifier).signedIn(result);
      if (!mounted) return;
      if (result.isNewUser && result.user.name.trim().isEmpty) {
        // Ask for a name before entering the app; the session is already saved.
        setState(() => _pendingNewUser = result);
        return;
      }
      _complete(result);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.fieldError('code') ?? e.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _saveName() async {
    final pending = _pendingNewUser!;
    final name = _name.text.trim();
    if (name.isEmpty) {
      _complete(pending);
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final user = await ref.read(authRepositoryProvider).updateMe(name: name);
      ref.read(authProvider.notifier).setUser(user);
      if (!mounted) return;
      context.pop(true);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.fieldError('name') ?? e.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  /// The session is already active (see [_verify]); just leave the flow.
  void _complete(AuthResult result) {
    context.pop(true);
  }

  @override
  Widget build(BuildContext context) {
    final isPhone = widget.channel == 'phone';
    return PopScope(
      // Once verified, back means "skip naming", not "abort sign-in".
      canPop: _pendingNewUser == null,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop && _pendingNewUser != null) _complete(_pendingNewUser!);
      },
      child: Scaffold(
        appBar: AppBar(),
        body: SafeArea(
          child: ListView(
            padding: const EdgeInsets.fromLTRB(20, 8, 20, 24),
            children: _pendingNewUser != null ? _nameStep() : _codeStep(isPhone),
          ),
        ),
      ),
    );
  }

  List<Widget> _codeStep(bool isPhone) => [
        AuthHeader(
          title: 'Enter the code',
          subtitle: 'We sent a code to ${widget.identifier}${isPhone ? ' by SMS' : ''}.',
        ),
        const SizedBox(height: 24),
        TextField(
          controller: _code,
          autofocus: true,
          keyboardType: TextInputType.number,
          textAlign: TextAlign.center,
          autofillHints: const [AutofillHints.oneTimeCode],
          inputFormatters: [
            FilteringTextInputFormatter.digitsOnly,
            LengthLimitingTextInputFormatter(8),
          ],
          style: const TextStyle(fontSize: 26, letterSpacing: 10, fontWeight: FontWeight.w700),
          decoration: InputDecoration(hintText: '••••••', errorText: _error),
          onSubmitted: (_) => _verify(),
        ),
        const SizedBox(height: 12),
        if (_showName)
          TextField(
            controller: _name,
            textCapitalization: TextCapitalization.words,
            decoration: const InputDecoration(
              labelText: 'Your name (optional)',
              prefixIcon: Icon(Icons.person_outline_rounded),
            ),
          )
        else
          Align(
            alignment: Alignment.centerLeft,
            child: TextButton(
              onPressed: () => setState(() => _showName = true),
              child: const Text('New to TrivCash? Add your name'),
            ),
          ),
        const SizedBox(height: 20),
        FilledButton(
          onPressed: _busy ? null : _verify,
          child: _busy ? const ButtonSpinner() : const Text('Verify & continue'),
        ),
        const SizedBox(height: 12),
        Center(
          child: _secondsLeft > 0
              ? Text(
                  'Resend code in ${_secondsLeft ~/ 60}:${(_secondsLeft % 60).toString().padLeft(2, '0')}',
                  style: const TextStyle(color: AppColors.muted),
                )
              : TextButton(onPressed: _busy ? null : _resend, child: const Text('Resend code')),
        ),
        TextButton(
          onPressed: () => context.pop(false),
          child: Text(isPhone ? 'Change number' : 'Change email'),
        ),
      ];

  List<Widget> _nameStep() => [
        const AuthHeader(
          title: 'Welcome to TrivCash!',
          subtitle: 'What should we call you?',
        ),
        const SizedBox(height: 24),
        TextField(
          controller: _name,
          autofocus: true,
          textCapitalization: TextCapitalization.words,
          decoration: InputDecoration(
            labelText: 'Your name',
            prefixIcon: const Icon(Icons.person_outline_rounded),
            errorText: _error,
          ),
          onSubmitted: (_) => _saveName(),
        ),
        const SizedBox(height: 20),
        FilledButton(
          onPressed: _busy ? null : _saveName,
          child: _busy ? const ButtonSpinner() : const Text('Continue'),
        ),
        TextButton(
          onPressed: _busy ? null : () => _complete(_pendingNewUser!),
          child: const Text('Skip for now'),
        ),
      ];
}

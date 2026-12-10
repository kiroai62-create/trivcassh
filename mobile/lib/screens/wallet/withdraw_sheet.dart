import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api_client.dart';
import '../../core/config.dart';
import '../../core/format.dart';
import '../../core/launch.dart';
import '../../models/wallet.dart';
import '../../state/auth_state.dart';
import '../../state/providers.dart';
import '../../theme.dart';
import '../auth/auth_common.dart';

/// Request a payout. Pops with the created [Withdrawal] on success.
Future<Withdrawal?> showWithdrawSheet(BuildContext context, Wallet wallet) {
  return showModalBottomSheet<Withdrawal>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    showDragHandle: true,
    builder: (_) => _WithdrawSheet(wallet: wallet),
  );
}

class _WithdrawSheet extends ConsumerStatefulWidget {
  const _WithdrawSheet({required this.wallet});

  final Wallet wallet;

  @override
  ConsumerState<_WithdrawSheet> createState() => _WithdrawSheetState();
}

class _WithdrawSheetState extends ConsumerState<_WithdrawSheet> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _amount;
  final _upi = TextEditingController();
  final _accountName = TextEditingController();
  final _accountNumber = TextEditingController();
  final _ifsc = TextEditingController();
  final _paypal = TextEditingController();
  String _method = 'upi';
  bool _busy = false;
  ApiException? _error;

  @override
  void initState() {
    super.initState();
    final b = widget.wallet.balance;
    _amount = TextEditingController(text: b.toStringAsFixed(b % 1 == 0 ? 0 : 2));
  }

  @override
  void dispose() {
    for (final c in [_amount, _upi, _accountName, _accountNumber, _ifsc, _paypal]) {
      c.dispose();
    }
    super.dispose();
  }

  Map<String, String> get _payoutDetails {
    switch (_method) {
      case 'bank':
        return {
          'account_name': _accountName.text.trim(),
          'account_number': _accountNumber.text.trim(),
          'ifsc': _ifsc.text.trim().toUpperCase(),
        };
      case 'paypal':
        return {'paypal_email': _paypal.text.trim()};
      case 'upi':
      default:
        return {'upi_id': _upi.text.trim()};
    }
  }

  String? _fieldError(String key) =>
      _error?.fieldError('payout_details.$key') ?? _error?.fieldError(key);

  Future<void> _submit() async {
    setState(() => _error = null);
    if (!_formKey.currentState!.validate()) return;
    setState(() => _busy = true);
    try {
      final w = await ref.read(walletRepositoryProvider).requestWithdrawal(
            amount: double.parse(_amount.text.replaceAll(',', '').trim()),
            method: _method,
            payoutDetails: _payoutDetails,
          );
      if (mounted) Navigator.of(context).pop(w);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final wallet = widget.wallet;
    final user = ref.watch(authProvider).user;
    final kycKnownNotApproved = user != null && user.kycStatus != null && !user.isKycApproved;
    final kycError = _error != null && _error!.isKycRequired;
    final generalError = _error != null && !kycError && _error!.fields.isEmpty ? _error!.message : null;

    return Padding(
      padding: EdgeInsets.only(bottom: MediaQuery.viewInsetsOf(context).bottom),
      child: Form(
        key: _formKey,
        child: ListView(
          shrinkWrap: true,
          padding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
          children: [
            Text('Withdraw cashback', style: Theme.of(context).textTheme.titleLarge),
            const SizedBox(height: 4),
            Text(
              'Available ${Fmt.money(wallet.balance, currency: wallet.currency)} · '
              'minimum ${Fmt.money(wallet.minWithdrawal, currency: wallet.currency)}',
              style: const TextStyle(color: AppColors.muted),
            ),
            if (kycKnownNotApproved || kycError) ...[
              const SizedBox(height: 16),
              _KycBanner(
                message: kycError
                    ? _error!.message
                    : (user?.kycStatus == 'pending'
                        ? 'Your KYC is under review. Withdrawals open once it is approved.'
                        : 'Withdrawals need approved KYC. Complete it on the TrivCash website.'),
              ),
            ],
            const SizedBox(height: 16),
            TextFormField(
              controller: _amount,
              keyboardType: const TextInputType.numberWithOptions(decimal: true),
              inputFormatters: [FilteringTextInputFormatter.allow(RegExp(r'[0-9.,]'))],
              decoration: InputDecoration(
                labelText: 'Amount (${wallet.currency})',
                errorText: _error?.fieldError('amount'),
              ),
              validator: (v) {
                final n = double.tryParse((v ?? '').replaceAll(',', '').trim());
                if (n == null || n <= 0) return 'Enter an amount';
                if (n < wallet.minWithdrawal) {
                  return 'Minimum is ${Fmt.money(wallet.minWithdrawal, currency: wallet.currency)}';
                }
                if (n > wallet.balance) return 'More than your available balance';
                return null;
              },
            ),
            const SizedBox(height: 16),
            SegmentedButton<String>(
              segments: const [
                ButtonSegment(value: 'upi', label: Text('UPI'), icon: Icon(Icons.qr_code_rounded)),
                ButtonSegment(value: 'bank', label: Text('Bank'), icon: Icon(Icons.account_balance_outlined)),
                ButtonSegment(value: 'paypal', label: Text('PayPal'), icon: Icon(Icons.payments_outlined)),
              ],
              selected: {_method},
              onSelectionChanged: (s) => setState(() => _method = s.first),
            ),
            const SizedBox(height: 16),
            ..._methodFields(),
            if (generalError != null) ...[
              const SizedBox(height: 12),
              Text(generalError, style: const TextStyle(color: AppColors.danger)),
              if (_error!.requestId != null)
                Text('Request ID: ${_error!.requestId}', style: const TextStyle(fontSize: 11, color: AppColors.muted)),
            ],
            const SizedBox(height: 20),
            FilledButton(
              onPressed: _busy ? null : _submit,
              child: _busy ? const ButtonSpinner() : const Text('Request withdrawal'),
            ),
            const SizedBox(height: 8),
            const Text(
              'Payouts are processed after review. You can track the status under Withdrawals.',
              textAlign: TextAlign.center,
              style: TextStyle(fontSize: 12, color: AppColors.muted),
            ),
          ],
        ),
      ),
    );
  }

  List<Widget> _methodFields() {
    String? requiredField(String? v) => (v == null || v.trim().isEmpty) ? 'Required' : null;
    switch (_method) {
      case 'bank':
        return [
          TextFormField(
            controller: _accountName,
            textCapitalization: TextCapitalization.words,
            decoration: InputDecoration(
              labelText: 'Account holder name',
              errorText: _fieldError('account_name'),
            ),
            validator: requiredField,
          ),
          const SizedBox(height: 12),
          TextFormField(
            controller: _accountNumber,
            keyboardType: TextInputType.number,
            inputFormatters: [FilteringTextInputFormatter.digitsOnly],
            decoration: InputDecoration(
              labelText: 'Account number',
              errorText: _fieldError('account_number'),
            ),
            validator: (v) {
              final s = v?.trim() ?? '';
              if (s.isEmpty) return 'Required';
              if (s.length < 6 || s.length > 18) return 'Enter a valid account number';
              return null;
            },
          ),
          const SizedBox(height: 12),
          TextFormField(
            controller: _ifsc,
            textCapitalization: TextCapitalization.characters,
            decoration: InputDecoration(labelText: 'IFSC', errorText: _fieldError('ifsc')),
            validator: (v) {
              final s = (v ?? '').trim().toUpperCase();
              if (s.isEmpty) return 'Required';
              if (!RegExp(r'^[A-Z]{4}0[A-Z0-9]{6}$').hasMatch(s)) return 'Enter a valid IFSC (e.g. HDFC0001234)';
              return null;
            },
          ),
        ];
      case 'paypal':
        return [
          TextFormField(
            controller: _paypal,
            keyboardType: TextInputType.emailAddress,
            decoration: InputDecoration(labelText: 'PayPal email', errorText: _fieldError('paypal_email')),
            validator: validateEmail,
          ),
        ];
      case 'upi':
      default:
        return [
          TextFormField(
            controller: _upi,
            keyboardType: TextInputType.emailAddress,
            decoration: InputDecoration(
              labelText: 'UPI ID',
              hintText: 'name@bank',
              errorText: _fieldError('upi_id'),
            ),
            validator: (v) {
              final s = v?.trim() ?? '';
              if (s.isEmpty) return 'Required';
              if (!RegExp(r'^[\w.\-]{2,}@[a-zA-Z]{2,}$').hasMatch(s)) return 'Enter a valid UPI ID';
              return null;
            },
          ),
        ];
    }
  }
}

class _KycBanner extends StatelessWidget {
  const _KycBanner({required this.message});

  final String message;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppColors.deal.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(14),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Icon(Icons.verified_user_outlined, color: AppColors.deal),
              const SizedBox(width: 8),
              Expanded(child: Text(message)),
            ],
          ),
          const SizedBox(height: 8),
          Align(
            alignment: Alignment.centerRight,
            child: TextButton.icon(
              onPressed: () => openExternal(context, Env.kycUrl),
              icon: const Icon(Icons.open_in_new_rounded, size: 18),
              label: const Text('Complete KYC on website'),
            ),
          ),
        ],
      ),
    );
  }
}

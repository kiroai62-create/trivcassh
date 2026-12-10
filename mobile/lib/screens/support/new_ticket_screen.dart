import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api_client.dart';
import '../../core/format.dart';
import '../../repositories/support_repository.dart';
import '../../state/providers.dart';
import '../../theme.dart';
import '../../widgets/async_views.dart';
import '../../widgets/labeled_dropdown.dart';
import '../auth/auth_common.dart';

class NewTicketScreen extends ConsumerStatefulWidget {
  const NewTicketScreen({super.key});

  @override
  ConsumerState<NewTicketScreen> createState() => _NewTicketScreenState();
}

class _NewTicketScreenState extends ConsumerState<NewTicketScreen> {
  final _formKey = GlobalKey<FormState>();
  final _subject = TextEditingController();
  final _message = TextEditingController();
  String _category = supportCategories.first;
  bool _busy = false;
  ApiException? _error;

  @override
  void dispose() {
    _subject.dispose();
    _message.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    setState(() => _error = null);
    if (!_formKey.currentState!.validate()) return;
    setState(() => _busy = true);
    try {
      final ticket = await ref.read(supportRepositoryProvider).create(
            subject: _subject.text.trim(),
            message: _message.text.trim(),
            category: _category,
          );
      if (!mounted) return;
      showSnack(context, 'Ticket created. We usually reply within one working day.');
      // The list screen opens the new ticket with this id.
      context.pop(ticket.id.isEmpty ? null : ticket.id);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final generalError = _error != null && _error!.fields.isEmpty ? _error!.message : null;
    return Scaffold(
      appBar: AppBar(title: const Text('New ticket')),
      body: SafeArea(
        child: Form(
          key: _formKey,
          child: ListView(
            padding: const EdgeInsets.all(20),
            children: [
              LabeledDropdown<String>(
                label: 'Topic',
                value: _category,
                items: [
                  for (final c in supportCategories)
                    DropdownMenuItem(value: c, child: Text(Fmt.titleCase(c))),
                ],
                onChanged: (v) => setState(() => _category = v),
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _subject,
                textCapitalization: TextCapitalization.sentences,
                maxLength: 150,
                decoration: InputDecoration(labelText: 'Subject', errorText: _error?.fieldError('subject')),
                validator: (v) => (v == null || v.trim().isEmpty) ? 'Enter a subject' : null,
              ),
              const SizedBox(height: 4),
              TextFormField(
                controller: _message,
                maxLines: 6,
                maxLength: 5000,
                textCapitalization: TextCapitalization.sentences,
                decoration: InputDecoration(
                  labelText: 'Describe the problem',
                  hintText: 'For missing cashback, include the partner, booking date, amount and booking ID.',
                  alignLabelWithHint: true,
                  errorText: _error?.fieldError('message'),
                ),
                validator: (v) => (v == null || v.trim().length < 10) ? 'Please add a few more details' : null,
              ),
              if (generalError != null) ...[
                const SizedBox(height: 8),
                Text(generalError, style: const TextStyle(color: AppColors.danger)),
                if (_error!.requestId != null)
                  Text('Request ID: ${_error!.requestId}', style: const TextStyle(fontSize: 11, color: AppColors.muted)),
              ],
              const SizedBox(height: 16),
              FilledButton(
                onPressed: _busy ? null : _submit,
                child: _busy ? const ButtonSpinner() : const Text('Submit'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

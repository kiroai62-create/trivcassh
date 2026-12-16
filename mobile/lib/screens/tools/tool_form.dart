import 'package:flutter/material.dart';

import '../../core/api_client.dart';
import '../../core/format.dart';
import '../../models/tool.dart';
import '../../theme.dart';
import '../../widgets/city_field.dart';

/// Client-side validation for a tool [field] (required, number min/max,
/// pattern). Returns an error message or null.
String? validateToolField(ToolField field, String? raw) {
  final value = (raw ?? '').trim();
  if (value.isEmpty) return field.required ? 'Required' : null;

  if (field.isNumber) {
    final n = double.tryParse(value.replaceAll(',', ''));
    if (n == null) return 'Enter a number';
    if (field.min != null && n < field.min!) return 'Must be at least ${_plain(field.min!)}';
    if (field.max != null && n > field.max!) return 'Must be at most ${_plain(field.max!)}';
  } else if (field.isSelect && !field.options.any((o) => o.value == value)) {
    return 'Choose an option';
  }

  final pattern = field.pattern;
  if (pattern != null && pattern.isNotEmpty) {
    RegExp? re;
    try {
      // HTML `pattern` semantics: the whole value must match.
      re = RegExp('^(?:$pattern)\$');
    } on FormatException {
      re = null; // A pattern Dart can't parse is left to the server.
    }
    if (re != null && !re.hasMatch(value)) {
      final hint = field.placeholder;
      return hint == null ? 'Check the format' : 'Check the format (e.g. $hint)';
    }
  }
  return null;
}

String _plain(double v) => v == v.roundToDouble() ? v.toInt().toString() : v.toString();

/// Converts raw form strings to JSON values: number fields become numbers,
/// empty values are dropped.
Map<String, dynamic> toolVars(List<ToolField> fields, Map<String, String> raw) {
  final byKey = {for (final f in fields) f.key: f};
  final out = <String, dynamic>{};
  raw.forEach((key, value) {
    final v = value.trim();
    if (v.isEmpty) return;
    final field = byKey[key];
    if (field != null && field.isNumber) {
      final n = double.tryParse(v.replaceAll(',', ''));
      if (n != null) {
        out[key] = n == n.roundToDouble() ? n.toInt() : n;
        return;
      }
    }
    out[key] = v;
  });
  return out;
}

IconData _fieldIcon(ToolField f) {
  switch (f.type) {
    case 'date':
      return Icons.event_outlined;
    case 'city':
      return Icons.place_outlined;
    case 'airport':
      return Icons.local_airport_rounded;
    case 'country':
      return Icons.public_rounded;
    case 'number':
      return Icons.numbers_rounded;
    case 'select':
      return Icons.list_rounded;
    default:
      return Icons.short_text_rounded;
  }
}

/// Dynamic form built from a tool's `fields`. Calls [onSubmit] with the raw
/// (trimmed, non-empty) string values once client validation passes.
class ToolForm extends StatefulWidget {
  const ToolForm({
    super.key,
    required this.fields,
    required this.submitLabel,
    required this.onSubmit,
    this.submitIcon = Icons.arrow_forward_rounded,
    this.initial = const {},
    this.error,
  });

  final List<ToolField> fields;
  final String submitLabel;
  final IconData submitIcon;
  final Future<void> Function(Map<String, String> values) onSubmit;
  final Map<String, String> initial;

  /// Last API error; its field messages are shown under matching fields.
  final Object? error;

  @override
  State<ToolForm> createState() => _ToolFormState();
}

class _ToolFormState extends State<ToolForm> {
  final _formKey = GlobalKey<FormState>();
  final Map<String, TextEditingController> _controllers = {};
  final Map<String, String?> _picked = {};
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    for (final f in widget.fields) {
      final initial = widget.initial[f.key];
      if (f.isDate || f.isSelect) {
        _picked[f.key] = initial ?? (f.isSelect && f.required ? f.options.first.value : null);
      } else {
        _controllers[f.key] = TextEditingController(text: initial ?? '');
      }
    }
  }

  @override
  void dispose() {
    for (final c in _controllers.values) {
      c.dispose();
    }
    super.dispose();
  }

  TextEditingController _controller(String key) =>
      _controllers.putIfAbsent(key, () => TextEditingController());

  String? _serverError(String key) {
    final e = widget.error;
    if (e is! ApiException) return null;
    return e.fieldError(key) ?? e.fieldError('vars.$key');
  }

  Map<String, String> _values() {
    final out = <String, String>{};
    _controllers.forEach((k, c) {
      final v = c.text.trim();
      if (v.isNotEmpty) out[k] = v;
    });
    _picked.forEach((k, v) {
      if (v != null && v.isNotEmpty) out[k] = v;
    });
    return out;
  }

  Future<void> _submit() async {
    FocusScope.of(context).unfocus();
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() => _busy = true);
    try {
      await widget.onSubmit(_values());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _pickDate(ToolField f, FormFieldState<String> state) async {
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final current = DateTime.tryParse(state.value ?? '');
    final picked = await showDatePicker(
      context: context,
      initialDate: current ?? today,
      firstDate: today.subtract(const Duration(days: 365)),
      lastDate: today.add(const Duration(days: 730)),
    );
    if (picked == null || !mounted) return;
    final value = Fmt.apiDate(picked);
    state.didChange(value);
    setState(() => _picked[f.key] = value);
  }

  Widget _field(ToolField f) {
    final server = _serverError(f.key);
    if (f.isCity) {
      return CityField(
        controller: _controller(f.key),
        label: f.label,
        required: f.required,
      );
    }
    if (f.isDate) {
      return FormField<String>(
        initialValue: _picked[f.key],
        validator: (v) => (f.required && (v == null || v.isEmpty)) ? 'Required' : null,
        builder: (state) {
          final date = DateTime.tryParse(state.value ?? '');
          return InkWell(
            borderRadius: BorderRadius.circular(AppRadius.field),
            onTap: () => _pickDate(f, state),
            child: InputDecorator(
              decoration: InputDecoration(
                labelText: f.label,
                prefixIcon: Icon(_fieldIcon(f)),
                errorText: state.errorText ?? server,
                suffixIcon: date == null || f.required
                    ? null
                    : IconButton(
                        icon: const Icon(Icons.close_rounded, size: 18),
                        onPressed: () {
                          state.didChange(null);
                          setState(() => _picked[f.key] = null);
                        },
                      ),
              ),
              child: Text(
                date == null ? (f.placeholder ?? 'Pick a date') : Fmt.weekday(date),
                style: TextStyle(color: date == null ? AppColors.muted : AppColors.ink),
              ),
            ),
          );
        },
      );
    }
    if (f.isSelect) {
      return FormField<String>(
        initialValue: _picked[f.key],
        validator: (v) => validateToolField(f, v),
        builder: (state) => InputDecorator(
          decoration: InputDecoration(
            labelText: f.label,
            prefixIcon: Icon(_fieldIcon(f)),
            errorText: state.errorText ?? server,
            contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
          ),
          child: DropdownButtonHideUnderline(
            child: DropdownButton<String>(
              value: f.options.any((o) => o.value == state.value) ? state.value : null,
              isExpanded: true,
              hint: Text(f.placeholder ?? 'Select'),
              borderRadius: BorderRadius.circular(14),
              items: [
                for (final o in f.options)
                  DropdownMenuItem(value: o.value, child: Text(o.label, overflow: TextOverflow.ellipsis)),
              ],
              onChanged: (v) {
                state.didChange(v);
                setState(() => _picked[f.key] = v);
              },
            ),
          ),
        ),
      );
    }
    return TextFormField(
      controller: _controller(f.key),
      keyboardType: f.isNumber ? const TextInputType.numberWithOptions(decimal: true) : TextInputType.text,
      textCapitalization: f.type == 'airport'
          ? TextCapitalization.characters
          : (f.type == 'country' ? TextCapitalization.words : TextCapitalization.none),
      textInputAction: TextInputAction.next,
      decoration: InputDecoration(
        labelText: f.label,
        hintText: f.placeholder,
        prefixIcon: Icon(_fieldIcon(f)),
        errorText: server,
      ),
      validator: (v) => validateToolField(f, v),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Form(
      key: _formKey,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          for (final f in widget.fields) ...[
            _field(f),
            const SizedBox(height: 12),
          ],
          FilledButton.icon(
            onPressed: _busy ? null : _submit,
            icon: _busy
                ? const SizedBox(
                    width: 18,
                    height: 18,
                    child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                  )
                : Icon(widget.submitIcon),
            label: Text(widget.submitLabel),
          ),
        ],
      ),
    );
  }
}

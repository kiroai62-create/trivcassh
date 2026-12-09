import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../models/guide.dart';
import '../state/providers.dart';

/// Text field with `/cities` suggestions. Free text is always allowed.
class CityField extends ConsumerStatefulWidget {
  const CityField({
    super.key,
    required this.controller,
    required this.label,
    this.icon = Icons.place_outlined,
    this.required = false,
    this.textInputAction = TextInputAction.next,
  });

  final TextEditingController controller;
  final String label;
  final IconData icon;
  final bool required;
  final TextInputAction textInputAction;

  @override
  ConsumerState<CityField> createState() => _CityFieldState();
}

class _CityFieldState extends ConsumerState<CityField> {
  final _focus = FocusNode();

  @override
  void dispose() {
    _focus.dispose();
    super.dispose();
  }

  Future<Iterable<City>> _suggest(TextEditingValue value) async {
    final q = value.text.trim();
    if (q.length < 2) return const <City>[];
    try {
      return await ref.read(searchRepositoryProvider).cities(q);
    } catch (_) {
      // Suggestions are optional; the user can still type any city.
      return const <City>[];
    }
  }

  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(
      builder: (context, constraints) => RawAutocomplete<City>(
        textEditingController: widget.controller,
        focusNode: _focus,
        displayStringForOption: (c) => c.name,
        optionsBuilder: _suggest,
        fieldViewBuilder: (context, controller, focusNode, onSubmitted) => TextFormField(
          controller: controller,
          focusNode: focusNode,
          textInputAction: widget.textInputAction,
          textCapitalization: TextCapitalization.words,
          decoration: InputDecoration(labelText: widget.label, prefixIcon: Icon(widget.icon)),
          validator: widget.required
              ? (v) => (v == null || v.trim().isEmpty) ? 'Required' : null
              : null,
          onFieldSubmitted: (_) => onSubmitted(),
        ),
        optionsViewBuilder: (context, onSelected, options) => Align(
          alignment: Alignment.topLeft,
          child: Material(
            elevation: 6,
            borderRadius: BorderRadius.circular(14),
            child: ConstrainedBox(
              constraints: BoxConstraints(maxHeight: 260, maxWidth: constraints.maxWidth),
              child: ListView(
                padding: EdgeInsets.zero,
                shrinkWrap: true,
                children: [
                  for (final city in options)
                    ListTile(
                      dense: true,
                      leading: const Icon(Icons.location_city_outlined),
                      title: Text(city.label),
                      subtitle: city.country == null ? null : Text(city.country!),
                      onTap: () => onSelected(city),
                    ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/format.dart';
import '../../core/launch.dart';
import '../../models/guide.dart';
import '../../repositories/content_repository.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/async_views.dart';

class LegalDetailScreen extends ConsumerWidget {
  const LegalDetailScreen({super.key, required this.slug});

  final String slug;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final value = ref.watch(legalProvider(slug));
    LegalDoc? doc;
    for (final d in legalDocs) {
      if (d.slug == slug) doc = d;
    }
    final webUrl = doc == null ? null : ref.watch(configValueProvider).links[doc.linkKey];

    return Scaffold(
      appBar: AppBar(
        title: Text(value.valueOrNull?.title ?? doc?.title ?? 'Policy'),
        actions: [
          if (webUrl != null)
            IconButton(
              tooltip: 'Open on website',
              icon: const Icon(Icons.open_in_new_rounded),
              onPressed: () => openExternal(context, webUrl),
            ),
        ],
      ),
      body: AsyncValueView<LegalPage>(
        value: value,
        onRetry: () => ref.invalidate(legalProvider(slug)),
        data: (page) => ListView(
          padding: const EdgeInsets.fromLTRB(16, 4, 16, 32),
          children: [
            Text(page.title, style: Theme.of(context).textTheme.headlineSmall),
            const SizedBox(height: 6),
            Text(
              [
                if (page.version != null) 'Version ${page.version}',
                if (page.effectiveAt != null) 'Effective ${Fmt.date(page.effectiveAt)}',
              ].join(' · '),
              style: const TextStyle(fontSize: 12, color: AppColors.muted),
            ),
            const SizedBox(height: 16),
            SelectableText(
              Fmt.stripHtml(page.bodyHtml),
              style: const TextStyle(fontSize: 14.5, height: 1.55),
            ),
          ],
        ),
      ),
    );
  }
}

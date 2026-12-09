import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/format.dart';
import '../../core/launch.dart';
import '../../models/guide.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/app_card.dart';
import '../../widgets/async_views.dart';

class GuideDetailScreen extends ConsumerWidget {
  const GuideDetailScreen({super.key, required this.slug});

  final String slug;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final value = ref.watch(guideProvider(slug));
    final url = value.valueOrNull?.url;
    return Scaffold(
      appBar: AppBar(
        title: const Text('Guide'),
        actions: [
          if (url != null)
            IconButton(
              tooltip: 'Open on website',
              icon: const Icon(Icons.open_in_new_rounded),
              onPressed: () => openExternal(context, url),
            ),
        ],
      ),
      body: AsyncValueView<Guide>(
        value: value,
        onRetry: () => ref.invalidate(guideProvider(slug)),
        data: (g) {
          final body = Fmt.stripHtml(g.bodyHtml);
          return ListView(
            padding: const EdgeInsets.fromLTRB(16, 4, 16, 32),
            children: [
              Text(g.title, style: Theme.of(context).textTheme.headlineSmall),
              const SizedBox(height: 6),
              Text(
                [
                  if (g.city != null) g.city!,
                  if (g.category != null) Fmt.titleCase(g.category!),
                  if (g.updatedAt != null) 'Updated ${Fmt.date(g.updatedAt)}',
                ].join(' · '),
                style: const TextStyle(fontSize: 12, color: AppColors.muted),
              ),
              if (g.answer != null) ...[
                const SizedBox(height: 16),
                AppCard(
                  color: const Color(0xFFEFF6FF),
                  borderColor: AppColors.primary.withValues(alpha: 0.25),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Icon(Icons.tips_and_updates_outlined, color: AppColors.primary),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Text(
                          g.answer!,
                          style: const TextStyle(fontSize: 15, height: 1.45, fontWeight: FontWeight.w500),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
              if (body.isNotEmpty) ...[
                const SizedBox(height: 16),
                SelectableText(body, style: const TextStyle(fontSize: 15, height: 1.55)),
              ],
              if (g.faqs.isNotEmpty) ...[
                const SectionHeader('FAQs', padding: EdgeInsets.fromLTRB(0, 24, 0, 8)),
                AppCard(
                  padding: EdgeInsets.zero,
                  child: Theme(
                    data: Theme.of(context).copyWith(dividerColor: Colors.transparent),
                    child: Column(
                      children: [
                        for (final f in g.faqs)
                          ExpansionTile(
                            title: Text(f.q, style: const TextStyle(fontWeight: FontWeight.w600)),
                            childrenPadding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
                            expandedAlignment: Alignment.centerLeft,
                            children: [Text(Fmt.stripHtml(f.a))],
                          ),
                      ],
                    ),
                  ),
                ),
              ],
            ],
          );
        },
      ),
    );
  }
}

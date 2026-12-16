import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/launch.dart';
import '../../models/tool.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/app_card.dart';
import '../../widgets/async_views.dart';
import '../../widgets/deal_widgets.dart';
import '../../widgets/icons.dart';
import 'tool_card.dart';
import 'tool_kinds.dart';

/// `GET /tools/{slug}`: header, quick answer, the tool itself (by `kind`),
/// how-to, FAQs, official sources, disclaimer and related tools.
class ToolDetailScreen extends ConsumerWidget {
  const ToolDetailScreen({super.key, required this.slug});

  final String slug;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final value = ref.watch(toolProvider(slug));
    final tool = value.valueOrNull;
    return Scaffold(
      appBar: AppBar(
        title: Text(tool?.name ?? 'Tool', maxLines: 1, overflow: TextOverflow.ellipsis),
        actions: [
          if (tool != null)
            IconButton(
              tooltip: 'Open on the website',
              icon: const Icon(Icons.open_in_new_rounded),
              onPressed: () => openExternal(context, webUrlFor(tool)),
            ),
        ],
      ),
      body: AsyncValueView<Tool>(
        value: value,
        onRetry: () => ref.invalidate(toolProvider(slug)),
        data: (tool) => _ToolBody(tool: tool),
      ),
    );
  }
}

class _ToolBody extends StatelessWidget {
  const _ToolBody({required this.tool});

  final Tool tool;

  static const _sectionPadding = EdgeInsets.fromLTRB(0, 24, 0, 8);

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 4, 16, 32),
      children: [
        Row(
          children: [
            ToolIconBadge(tool: tool.summary, size: 48),
            const SizedBox(width: 12),
            Expanded(child: Text(tool.title, style: theme.textTheme.headlineSmall)),
          ],
        ),
        if (tool.summary.summary != null) ...[
          const SizedBox(height: 8),
          Text(tool.summary.summary!, style: const TextStyle(color: AppColors.muted)),
        ],
        if (tool.answer != null) ...[
          const SizedBox(height: 16),
          AppCard(
            color: AppColors.primary.withValues(alpha: 0.05),
            borderColor: AppColors.primary.withValues(alpha: 0.2),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Row(
                  children: [
                    Icon(Icons.bolt_rounded, color: AppColors.primary, size: 20),
                    SizedBox(width: 6),
                    Text('Quick answer', style: TextStyle(fontWeight: FontWeight.w700, color: AppColors.primary)),
                  ],
                ),
                const SizedBox(height: 6),
                Text(tool.answer!),
              ],
            ),
          ),
        ],
        const SizedBox(height: 16),
        ToolKindView(tool: tool),
        if (tool.howTo.isNotEmpty) ...[
          const SectionHeader('How to use', padding: _sectionPadding),
          AppCard(
            child: Column(
              children: [
                for (var i = 0; i < tool.howTo.length; i++)
                  Padding(
                    padding: EdgeInsets.only(top: i == 0 ? 0 : 10),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        CircleAvatar(
                          radius: 12,
                          backgroundColor: AppColors.primary.withValues(alpha: 0.12),
                          child: Text(
                            '${i + 1}',
                            style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: AppColors.primary),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(child: Text(tool.howTo[i])),
                      ],
                    ),
                  ),
              ],
            ),
          ),
        ],
        if (tool.faqs.isNotEmpty) ...[
          const SectionHeader('FAQs', padding: _sectionPadding),
          AppCard(
            padding: EdgeInsets.zero,
            child: Column(
              children: [
                for (final f in tool.faqs)
                  ExpansionTile(
                    shape: const Border(),
                    collapsedShape: const Border(),
                    title: Text(f.q, style: theme.textTheme.titleSmall),
                    childrenPadding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
                    expandedCrossAxisAlignment: CrossAxisAlignment.start,
                    children: [Text(f.a)],
                  ),
              ],
            ),
          ),
        ],
        if (tool.officialSources.isNotEmpty) ...[
          const SectionHeader('Official sources', padding: _sectionPadding),
          AppCard(
            padding: const EdgeInsets.symmetric(vertical: 4),
            child: Column(
              children: [
                for (final s in tool.officialSources)
                  ListTile(
                    leading: const Icon(Icons.account_balance_outlined, color: AppColors.primary),
                    title: Text(s.label),
                    subtitle: Text(
                      Uri.tryParse(s.url)?.host ?? s.url,
                      style: const TextStyle(fontSize: 12, color: AppColors.muted),
                    ),
                    trailing: const Icon(Icons.open_in_new_rounded, size: 18, color: AppColors.muted),
                    onTap: () => openExternal(context, s.url),
                  ),
              ],
            ),
          ),
        ],
        const SizedBox(height: 20),
        DisclaimerBox(
          tool.disclaimer ??
              'Free tool for reference. Always confirm details with the official source or partner before you travel.',
        ),
        if (tool.related.isNotEmpty) ...[
          const SectionHeader('Related tools', padding: _sectionPadding),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              for (final r in tool.related)
                ActionChip(
                  avatar: Icon(toolIcon(r.icon, r.kind), size: 18, color: AppColors.primary),
                  label: Text(r.name),
                  onPressed: () => context.push(toolLocation(r.slug)),
                ),
            ],
          ),
        ],
      ],
    );
  }
}

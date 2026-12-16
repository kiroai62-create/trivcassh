import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../models/tool.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/app_card.dart';
import '../../widgets/async_views.dart';
import '../../widgets/icons.dart';
import 'tool_card.dart';

/// All free travel tools, grouped, with group chips and a search box.
class ToolsScreen extends ConsumerStatefulWidget {
  const ToolsScreen({super.key});

  @override
  ConsumerState<ToolsScreen> createState() => _ToolsScreenState();
}

class _ToolsScreenState extends ConsumerState<ToolsScreen> {
  final _search = TextEditingController();
  String? _group;
  String _query = '';

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  Future<void> _refresh() async {
    ref.invalidate(toolsCatalogProvider);
    try {
      await ref.read(toolsCatalogProvider.future);
    } catch (_) {
      // The error view below shows the failure with a retry button.
    }
  }

  bool _matches(ToolSummary t) {
    if (_group != null && t.group != _group) return false;
    final q = _query.trim().toLowerCase();
    if (q.isEmpty) return true;
    return t.name.toLowerCase().contains(q) ||
        (t.summary ?? '').toLowerCase().contains(q) ||
        (t.groupLabel ?? '').toLowerCase().contains(q);
  }

  @override
  Widget build(BuildContext context) {
    final value = ref.watch(toolsCatalogProvider);
    return Scaffold(
      appBar: AppBar(title: const Text('Free travel tools')),
      body: AsyncValueView<ToolsCatalog>(
        value: value,
        onRetry: () => ref.invalidate(toolsCatalogProvider),
        loadingMessage: 'Loading tools…',
        data: (catalog) => RefreshIndicator(onRefresh: _refresh, child: _body(catalog)),
      ),
    );
  }

  Widget _body(ToolsCatalog catalog) {
    final groups = catalog.effectiveGroups;
    final visible = catalog.tools.where(_matches).toList();

    final sections = <Widget>[];
    for (final g in groups) {
      final tools = visible.where((t) => t.group == g.key).toList();
      if (tools.isEmpty) continue;
      sections.add(_GroupSection(group: g, tools: tools));
    }
    final ungrouped = visible.where((t) => t.group.isEmpty).toList();
    if (ungrouped.isNotEmpty) {
      sections.add(_GroupSection(group: const ToolGroup(key: '', label: 'More tools'), tools: ungrouped));
    }

    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.only(bottom: 32),
      children: [
        const Padding(
          padding: EdgeInsets.fromLTRB(16, 0, 16, 12),
          child: Text(
            'All tools are free. Prices and bookings open on partner or official sites.',
            style: TextStyle(color: AppColors.muted),
          ),
        ),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16),
          child: TextField(
            controller: _search,
            textInputAction: TextInputAction.search,
            decoration: InputDecoration(
              hintText: 'Search tools (PNR, visa, currency…)',
              prefixIcon: const Icon(Icons.search_rounded),
              suffixIcon: _query.isEmpty
                  ? null
                  : IconButton(
                      icon: const Icon(Icons.close_rounded),
                      onPressed: () {
                        _search.clear();
                        setState(() => _query = '');
                      },
                    ),
            ),
            onChanged: (v) => setState(() => _query = v),
          ),
        ),
        if (groups.isNotEmpty) ...[
          const SizedBox(height: 12),
          SizedBox(
            height: 42,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 16),
              children: [
                ChoiceChip(
                  label: const Text('All'),
                  selected: _group == null,
                  onSelected: (_) => setState(() => _group = null),
                ),
                for (final g in groups) ...[
                  const SizedBox(width: 8),
                  ChoiceChip(
                    avatar: Icon(toolIcon(g.icon), size: 18),
                    label: Text(g.label),
                    selected: _group == g.key,
                    onSelected: (_) => setState(() => _group = _group == g.key ? null : g.key),
                  ),
                ],
              ],
            ),
          ),
        ],
        if (sections.isEmpty)
          const Padding(
            padding: EdgeInsets.only(top: 32),
            child: EmptyView(
              icon: Icons.search_off_rounded,
              title: 'No tools match',
              message: 'Try another word or clear the group filter.',
            ),
          )
        else
          ...sections,
      ],
    );
  }
}

class _GroupSection extends StatelessWidget {
  const _GroupSection({required this.group, required this.tools});

  final ToolGroup group;
  final List<ToolSummary> tools;

  @override
  Widget build(BuildContext context) {
    final width = MediaQuery.sizeOf(context).width;
    final columns = width >= 900 ? 4 : (width >= 600 ? 3 : 2);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SectionHeader(group.label),
        GridView.builder(
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          padding: const EdgeInsets.symmetric(horizontal: 16),
          gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
            crossAxisCount: columns,
            mainAxisSpacing: 12,
            crossAxisSpacing: 12,
            mainAxisExtent: 176,
          ),
          itemCount: tools.length,
          itemBuilder: (context, i) => ToolCard(tool: tools[i]),
        ),
      ],
    );
  }
}

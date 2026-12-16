import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../models/tool.dart';
import '../../theme.dart';
import '../../widgets/app_card.dart';
import '../../widgets/icons.dart';

/// Location of a tool's detail screen.
String toolLocation(String slug) => '/tools/${Uri.encodeComponent(slug)}';

class ToolIconBadge extends StatelessWidget {
  const ToolIconBadge({super.key, required this.tool, this.size = 44});

  final ToolSummary tool;
  final double size;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        color: AppColors.primary.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(size * 0.32),
      ),
      child: Icon(toolIcon(tool.icon, tool.kind), color: AppColors.primary, size: size * 0.55),
    );
  }
}

/// Grid card: icon, name and summary.
class ToolCard extends StatelessWidget {
  const ToolCard({super.key, required this.tool, this.onTap});

  final ToolSummary tool;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return AppCard(
      padding: const EdgeInsets.all(14),
      onTap: onTap ?? () => context.push(toolLocation(tool.slug)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          ToolIconBadge(tool: tool, size: 40),
          const SizedBox(height: 10),
          Text(
            tool.name,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            style: Theme.of(context).textTheme.titleSmall,
          ),
          if (tool.summary != null) ...[
            const SizedBox(height: 4),
            Expanded(
              child: Text(
                tool.summary!,
                maxLines: 3,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontSize: 12, color: AppColors.muted),
              ),
            ),
          ],
        ],
      ),
    );
  }
}

/// Compact tile (icon + name) for the home preview grid.
class ToolMiniTile extends StatelessWidget {
  const ToolMiniTile({super.key, required this.tool, required this.onTap});

  final ToolSummary tool;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      borderRadius: BorderRadius.circular(16),
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.all(4),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              width: 52,
              height: 52,
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(16),
                boxShadow: softShadow,
              ),
              child: Icon(toolIcon(tool.icon, tool.kind), color: AppColors.primary),
            ),
            const SizedBox(height: 6),
            Text(
              tool.name,
              maxLines: 2,
              textAlign: TextAlign.center,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w500, height: 1.2),
            ),
          ],
        ),
      ),
    );
  }
}

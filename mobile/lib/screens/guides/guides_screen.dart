import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/format.dart';
import '../../models/guide.dart';
import '../../state/providers.dart';
import '../../theme.dart';
import '../../widgets/app_card.dart';
import '../../widgets/async_views.dart';
import '../../widgets/paginated_list.dart';

class GuidesScreen extends ConsumerWidget {
  const GuidesScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final repo = ref.watch(contentRepositoryProvider);
    return Scaffold(
      appBar: AppBar(title: const Text('Travel guides')),
      body: PaginatedListView<Guide>(
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 32),
        fetch: (page) => repo.guides(page: page),
        itemBuilder: (context, g) => AppCard(
          onTap: () => context.push('/guides/${Uri.encodeComponent(g.slug)}'),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(g.title, style: Theme.of(context).textTheme.titleSmall),
              if (g.answer != null) ...[
                const SizedBox(height: 6),
                Text(
                  g.answer!,
                  maxLines: 3,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 13, color: AppColors.muted),
                ),
              ],
              const SizedBox(height: 6),
              Text(
                [
                  if (g.city != null) g.city!,
                  if (g.category != null) Fmt.titleCase(g.category!),
                  if (g.updatedAt != null) 'Updated ${Fmt.date(g.updatedAt)}',
                ].join(' · '),
                style: const TextStyle(fontSize: 11, color: AppColors.muted),
              ),
            ],
          ),
        ),
        empty: const EmptyView(
          icon: Icons.menu_book_outlined,
          title: 'No guides yet',
          message: 'New destination guides are added regularly.',
        ),
      ),
    );
  }
}

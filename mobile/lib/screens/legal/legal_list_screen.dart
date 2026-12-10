import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../repositories/content_repository.dart';
import '../../theme.dart';
import '../../widgets/app_card.dart';

class LegalListScreen extends StatelessWidget {
  const LegalListScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Legal & policies')),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(16, 4, 16, 32),
        children: [
          AppCard(
            padding: const EdgeInsets.symmetric(vertical: 4),
            child: Column(
              children: [
                for (final doc in legalDocs)
                  ListTile(
                    leading: const Icon(Icons.description_outlined, color: AppColors.primary),
                    title: Text(doc.title),
                    trailing: const Icon(Icons.chevron_right_rounded, color: AppColors.muted),
                    onTap: () => context.push('/legal/${doc.slug}'),
                  ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          const Text(
            'TrivCash is a comparison and cashback service. Bookings and payments happen on partner sites '
            'under their terms.',
            textAlign: TextAlign.center,
            style: TextStyle(fontSize: 12, color: AppColors.muted),
          ),
        ],
      ),
    );
  }
}

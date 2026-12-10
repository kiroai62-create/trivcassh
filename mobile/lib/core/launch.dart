import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

/// Opens [url] in the system browser / external app.
///
/// Partner `go_url` and sponsor `click_url` links must never open in a
/// WebView: affiliate tracking cookies only work in the real browser, so this
/// helper always uses [LaunchMode.externalApplication].
Future<bool> openExternal(BuildContext context, String? url) async {
  final messenger = ScaffoldMessenger.maybeOf(context);
  final uri = url == null ? null : Uri.tryParse(url.trim());
  if (uri == null || !uri.hasScheme) {
    messenger?.showSnackBar(const SnackBar(content: Text('This link is not available.')));
    return false;
  }
  try {
    final ok = await launchUrl(uri, mode: LaunchMode.externalApplication);
    if (!ok) {
      messenger?.showSnackBar(
        const SnackBar(content: Text('No browser found to open this link.')),
      );
    }
    return ok;
  } catch (_) {
    messenger?.showSnackBar(
      const SnackBar(content: Text('Could not open the link. Please try again.')),
    );
    return false;
  }
}

import 'package:intl/intl.dart';

/// Formatting helpers for money and dates (Indian conventions).
class Fmt {
  const Fmt._();

  static final NumberFormat _inr0 =
      NumberFormat.currency(locale: 'en_IN', symbol: '₹', decimalDigits: 0);
  static final NumberFormat _inr2 =
      NumberFormat.currency(locale: 'en_IN', symbol: '₹', decimalDigits: 2);
  static final NumberFormat _compact = NumberFormat.decimalPattern('en_IN');

  static final DateFormat _date = DateFormat('d MMM yyyy');
  static final DateFormat _shortDate = DateFormat('d MMM');
  static final DateFormat _dateTime = DateFormat('d MMM yyyy, h:mm a');
  static final DateFormat _weekday = DateFormat('EEE, d MMM');
  static final DateFormat _apiDate = DateFormat('yyyy-MM-dd');

  /// Formats [amount] in [currency]. INR uses lakh grouping and drops paise
  /// for whole amounts.
  static String money(num? amount, {String currency = 'INR'}) {
    if (amount == null) return '—';
    final hasFraction = amount % 1 != 0;
    if (currency.toUpperCase() == 'INR') {
      return (hasFraction ? _inr2 : _inr0).format(amount);
    }
    final f = NumberFormat.simpleCurrency(
      name: currency.toUpperCase(),
      decimalDigits: hasFraction ? 2 : 0,
    );
    return f.format(amount);
  }

  static String number(num? value) => value == null ? '—' : _compact.format(value);

  static String date(DateTime? d) => d == null ? '—' : _date.format(d.toLocal());

  static String shortDate(DateTime? d) =>
      d == null ? '—' : _shortDate.format(d.toLocal());

  static String weekday(DateTime? d) =>
      d == null ? '' : _weekday.format(d.toLocal());

  static String dateTime(DateTime? d) =>
      d == null ? '—' : _dateTime.format(d.toLocal());

  /// `yyyy-MM-dd`, the format the API expects for dates.
  static String apiDate(DateTime d) => _apiDate.format(d);

  static String dateRange(DateTime? start, DateTime? end) {
    if (start == null) return 'Dates flexible';
    if (end == null || end == start) return date(start);
    return '${shortDate(start)} – ${date(end)}';
  }

  static String duration(int? minutes) {
    if (minutes == null || minutes <= 0) return '';
    final h = minutes ~/ 60;
    final m = minutes % 60;
    if (h == 0) return '${m}m';
    return m == 0 ? '${h}h' : '${h}h ${m}m';
  }

  /// "2 min ago", "3 h ago", or a date for older values.
  static String relative(DateTime? d) {
    if (d == null) return '';
    final diff = DateTime.now().difference(d.toLocal());
    if (diff.inSeconds < 60) return 'just now';
    if (diff.inMinutes < 60) return '${diff.inMinutes} min ago';
    if (diff.inHours < 24) return '${diff.inHours} h ago';
    if (diff.inDays < 7) return '${diff.inDays} d ago';
    return date(d);
  }

  static String titleCase(String s) {
    if (s.isEmpty) return s;
    return s
        .replaceAll('_', ' ')
        .replaceAll('-', ' ')
        .split(' ')
        .where((w) => w.isNotEmpty)
        .map((w) => w[0].toUpperCase() + w.substring(1))
        .join(' ');
  }

  /// Converts simple HTML into readable plain text (no html package needed).
  static String stripHtml(String? html) {
    if (html == null || html.isEmpty) return '';
    var text = html
        .replaceAll(RegExp(r'<(script|style)[^>]*>[\s\S]*?</\1>', caseSensitive: false), '')
        .replaceAll(RegExp(r'<br\s*/?>', caseSensitive: false), '\n')
        .replaceAll(RegExp(r'<li[^>]*>', caseSensitive: false), '\n• ')
        .replaceAll(
            RegExp(r'</(p|div|h[1-6]|ul|ol|li|tr|table|section|article|blockquote)>',
                caseSensitive: false),
            '\n\n')
        .replaceAll(RegExp(r'<[^>]+>'), '');
    text = text
        .replaceAll('&nbsp;', ' ')
        .replaceAll('&amp;', '&')
        .replaceAll('&lt;', '<')
        .replaceAll('&gt;', '>')
        .replaceAll('&quot;', '"')
        .replaceAll('&#39;', "'")
        .replaceAll('&#039;', "'")
        .replaceAll('&rsquo;', '’')
        .replaceAll('&lsquo;', '‘')
        .replaceAll('&rdquo;', '”')
        .replaceAll('&ldquo;', '“')
        .replaceAll('&ndash;', '–')
        .replaceAll('&mdash;', '—')
        .replaceAll('&rupee;', '₹')
        .replaceAll('&#8377;', '₹');
    text = text
        .split('\n')
        .map((l) => l.replaceAll(RegExp(r'[ \t]+'), ' ').trim())
        .join('\n')
        .replaceAll(RegExp(r'\n{3,}'), '\n\n');
    return text.trim();
  }
}

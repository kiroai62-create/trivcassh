import 'json.dart';

class TravelCategory {
  const TravelCategory({required this.key, required this.label, this.icon});

  final String key;
  final String label;

  /// Icon name hint from the server (e.g. `flight`, `hotel`).
  final String? icon;

  /// Categories whose search needs an origin (from → to).
  bool get needsOrigin => const ['flights', 'trains', 'bus', 'buses', 'cabs'].contains(key);

  /// Categories that ask for a number of rooms.
  bool get needsRooms => const ['hotels', 'stays', 'homestays'].contains(key);

  factory TravelCategory.fromJson(Json json) => TravelCategory(
        key: asString(json['key']),
        label: asString(json['label'], asString(json['key'])),
        icon: asStringOrNull(json['icon']),
      );
}

class AppFeatures {
  const AppFeatures({
    this.planner = true,
    this.cashback = true,
    this.sponsors = true,
    this.googleLogin = false,
    this.emailOtp = true,
    this.phoneOtp = true,
  });

  final bool planner;
  final bool cashback;
  final bool sponsors;
  final bool googleLogin;
  final bool emailOtp;
  final bool phoneOtp;

  factory AppFeatures.fromJson(Json json) => AppFeatures(
        planner: asBool(json['planner'], true),
        cashback: asBool(json['cashback'], true),
        sponsors: asBool(json['sponsors'], true),
        googleLogin: asBool(json['google_login']),
        emailOtp: asBool(json['email_otp'], true),
        phoneOtp: asBool(json['phone_otp'], true),
      );
}

class AppLinks {
  const AppLinks(this._links);

  final Map<String, String> _links;

  /// Look up a link by its config key (e.g. `privacy`, `affiliate_disclosure`).
  String? operator [](String key) => _links[key];

  String? get partnerApply => _links['partner_apply'];

  factory AppLinks.fromJson(Json json) {
    final out = <String, String>{};
    json.forEach((k, v) {
      final s = asStringOrNull(v);
      if (s != null) out[k] = s;
    });
    return AppLinks(out);
  }
}

class AppConfig {
  const AppConfig({
    required this.name,
    this.tagline,
    this.domain,
    this.supportEmail,
    this.currency = 'INR',
    this.categories = const [],
    this.features = const AppFeatures(),
    this.links = const AppLinks({}),
    this.minAppVersion,
    this.latestAppVersion,
  });

  final String name;
  final String? tagline;
  final String? domain;
  final String? supportEmail;
  final String currency;
  final List<TravelCategory> categories;
  final AppFeatures features;
  final AppLinks links;
  final String? minAppVersion;
  final String? latestAppVersion;

  /// Fallback used only when the config could not be loaded and nothing is cached.
  static const fallback = AppConfig(name: 'TrivCash');

  TravelCategory? categoryByKey(String key) {
    for (final c in categories) {
      if (c.key == key) return c;
    }
    return null;
  }

  factory AppConfig.fromJson(Json json) => AppConfig(
        name: asString(json['name'], 'TrivCash'),
        tagline: asStringOrNull(json['tagline']),
        domain: asStringOrNull(json['domain']),
        supportEmail: asStringOrNull(json['support_email']),
        currency: asString(json['currency'], 'INR'),
        categories: asModelList(json['categories'], TravelCategory.fromJson),
        features: AppFeatures.fromJson(asMap(json['features'])),
        links: AppLinks.fromJson(asMap(json['links'])),
        minAppVersion: asStringOrNull(json['min_app_version']),
        latestAppVersion: asStringOrNull(json['latest_app_version']),
      );
}

/// Compares dotted versions such as `1.2.10` and `1.10.0`.
int compareVersions(String a, String b) {
  List<int> parts(String v) =>
      v.split(RegExp(r'[.+-]')).map((p) => int.tryParse(p) ?? 0).toList();
  final pa = parts(a);
  final pb = parts(b);
  for (var i = 0; i < 3; i++) {
    final x = i < pa.length ? pa[i] : 0;
    final y = i < pb.length ? pb[i] : 0;
    if (x != y) return x.compareTo(y);
  }
  return 0;
}

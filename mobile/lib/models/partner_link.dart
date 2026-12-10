import 'json.dart';

/// Provider without a live price: the user checks the price on the partner site.
class PartnerLink {
  const PartnerLink({
    required this.providerSlug,
    required this.providerName,
    required this.category,
    required this.mode,
    required this.goUrl,
    this.logoUrl,
    this.cashbackEligible = false,
    this.cashbackLabel,
    this.note,
  });

  final String providerSlug;
  final String providerName;
  final String? logoUrl;
  final String category;

  /// `affiliate` or `link`.
  final String mode;
  final bool cashbackEligible;
  final String? cashbackLabel;
  final String goUrl;
  final String? note;

  factory PartnerLink.fromJson(Json json) => PartnerLink(
        providerSlug: asString(json['provider_slug']),
        providerName: asString(json['provider_name'], 'Partner'),
        logoUrl: asStringOrNull(json['logo_url']),
        category: asString(json['category']),
        mode: asString(json['mode'], 'link'),
        cashbackEligible: asBool(json['cashback_eligible']),
        cashbackLabel: asStringOrNull(json['cashback_label']),
        goUrl: asString(json['go_url']),
        note: asStringOrNull(json['note']),
      );
}

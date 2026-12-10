import 'json.dart';

class SponsoredListing {
  const SponsoredListing({
    required this.id,
    required this.title,
    required this.clickUrl,
    required this.label,
    this.category,
    this.city,
    this.description,
    this.imageUrl,
    this.ctaLabel,
  });

  final int id;
  final String title;
  final String? category;
  final String? city;
  final String? description;
  final String? imageUrl;
  final String? ctaLabel;
  final String clickUrl;

  /// Always rendered on the card (usually "Sponsored").
  final String label;

  factory SponsoredListing.fromJson(Json json) => SponsoredListing(
        id: asInt(json['id']),
        title: asString(json['title']),
        category: asStringOrNull(json['category']),
        city: asStringOrNull(json['city']),
        description: asStringOrNull(json['description']),
        imageUrl: asStringOrNull(json['image_url']),
        ctaLabel: asStringOrNull(json['cta_label']),
        clickUrl: asString(json['click_url']),
        label: asString(json['label'], 'Sponsored'),
      );
}

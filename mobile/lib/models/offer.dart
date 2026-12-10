import 'json.dart';

/// Live price from an official provider API.
class Offer {
  const Offer({
    required this.providerSlug,
    required this.providerName,
    required this.category,
    required this.title,
    required this.price,
    required this.currency,
    required this.goUrl,
    this.logoUrl,
    this.cashback = 0,
    this.cashbackEligible = false,
    this.rating,
    this.reviewCount = 0,
    this.images = const [],
    this.amenities = const [],
    this.stops,
    this.durationMinutes,
    this.attributes = const {},
    this.fetchedAt,
  });

  final String providerSlug;
  final String providerName;
  final String? logoUrl;
  final String category;
  final String title;
  final double price;
  final String currency;
  final double cashback;
  final bool cashbackEligible;
  final double? rating;
  final int reviewCount;
  final List<String> images;
  final List<String> amenities;
  final int? stops;
  final int? durationMinutes;
  final Json attributes;
  final String goUrl;
  final DateTime? fetchedAt;

  /// Cashback is only shown when the API marks the offer eligible.
  bool get showCashback => cashbackEligible;

  factory Offer.fromJson(Json json) => Offer(
        providerSlug: asString(json['provider_slug']),
        providerName: asString(json['provider_name'], 'Partner'),
        logoUrl: asStringOrNull(json['logo_url']),
        category: asString(json['category']),
        title: asString(json['title']),
        price: asDouble(json['price']),
        currency: asString(json['currency'], 'INR'),
        cashback: asDouble(json['cashback']),
        cashbackEligible: asBool(json['cashback_eligible']),
        rating: asDoubleOrNull(json['rating']),
        reviewCount: asInt(json['review_count']),
        images: asStringList(json['images']),
        amenities: asStringList(json['amenities']),
        stops: asIntOrNull(json['stops']),
        durationMinutes: asIntOrNull(json['duration_minutes']),
        attributes: asMap(json['attributes']),
        goUrl: asString(json['go_url']),
        fetchedAt: asDate(json['fetched_at']),
      );
}

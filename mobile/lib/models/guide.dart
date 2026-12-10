import 'json.dart';

class Faq {
  const Faq({required this.q, required this.a});

  final String q;
  final String a;

  factory Faq.fromJson(Json json) => Faq(q: asString(json['q']), a: asString(json['a']));
}

/// A guide as returned by `/guides` (summary) or `/guides/{slug}` (full).
class Guide {
  const Guide({
    required this.slug,
    required this.title,
    this.answer,
    this.bodyHtml,
    this.faqs = const [],
    this.city,
    this.category,
    this.updatedAt,
    this.url,
  });

  final String slug;
  final String title;

  /// Short direct answer, highlighted at the top of the guide.
  final String? answer;
  final String? bodyHtml;
  final List<Faq> faqs;
  final String? city;
  final String? category;
  final DateTime? updatedAt;

  /// Public web URL of the guide.
  final String? url;

  factory Guide.fromJson(Json json) => Guide(
        slug: asString(json['slug']),
        title: asString(json['title']),
        answer: asStringOrNull(json['answer']),
        bodyHtml: asStringOrNull(json['body_html']),
        faqs: asModelList(json['faqs'], Faq.fromJson),
        city: asStringOrNull(json['city']),
        category: asStringOrNull(json['category']),
        updatedAt: asDate(json['updated_at']),
        url: asStringOrNull(json['url']),
      );
}

class Destination {
  const Destination({
    required this.name,
    required this.slug,
    this.tag,
    this.imageUrl,
    this.category,
  });

  final String name;
  final String slug;
  final String? tag;
  final String? imageUrl;
  final String? category;

  factory Destination.fromJson(Json json) => Destination(
        name: asString(json['name']),
        slug: asString(json['slug']),
        tag: asStringOrNull(json['tag']),
        imageUrl: asStringOrNull(json['image_url']),
        category: asStringOrNull(json['category']),
      );
}

class LegalPage {
  const LegalPage({
    required this.slug,
    required this.title,
    required this.bodyHtml,
    this.version,
    this.effectiveAt,
  });

  final String slug;
  final String title;
  final String bodyHtml;
  final String? version;
  final DateTime? effectiveAt;

  factory LegalPage.fromJson(Json json) => LegalPage(
        slug: asString(json['slug']),
        title: asString(json['title']),
        bodyHtml: asString(json['body_html']),
        version: asStringOrNull(json['version']),
        effectiveAt: asDate(json['effective_at']),
      );
}

class City {
  const City({required this.name, this.code, this.country});

  final String name;
  final String? code;
  final String? country;

  String get label => code == null || code!.isEmpty ? name : '$name ($code)';

  factory City.fromJson(Json json) => City(
        name: asString(json['name']),
        code: asStringOrNull(json['code']),
        country: asStringOrNull(json['country']),
      );
}

import '../core/api_client.dart';
import '../models/guide.dart';
import '../models/json.dart';
import '../models/paginated.dart';
import '../models/sponsored_listing.dart';

/// A legal document the app lists, with the `/app/config` links key that
/// points to the same page on the website.
class LegalDoc {
  const LegalDoc(this.slug, this.title, this.linkKey);

  final String slug;
  final String title;
  final String linkKey;
}

const legalDocs = <LegalDoc>[
  LegalDoc('privacy', 'Privacy policy', 'privacy'),
  LegalDoc('terms', 'Terms of use', 'terms'),
  LegalDoc('refund', 'Refund policy', 'refund'),
  LegalDoc('cookies', 'Cookie policy', 'cookies'),
  LegalDoc('disclaimer', 'Disclaimer', 'disclaimer'),
  LegalDoc('affiliate-disclosure', 'Affiliate disclosure', 'affiliate_disclosure'),
  LegalDoc('cashback-terms', 'Cashback terms', 'cashback_terms'),
  LegalDoc('sponsor-terms', 'Sponsor terms', 'sponsor_terms'),
  LegalDoc('grievance', 'Grievance redressal', 'grievance'),
];

class ContentRepository {
  ContentRepository(this._api);

  final ApiClient _api;

  Future<Paginated<Guide>> guides({int page = 1}) async {
    final res = await _api.get('/guides', query: {'page': page});
    return Paginated.fromJson(res.data, res.meta, Guide.fromJson);
  }

  Future<Guide> guide(String slug) async {
    final res = await _api.get('/guides/${Uri.encodeComponent(slug)}');
    return Guide.fromJson(res.dataMap);
  }

  Future<List<Destination>> destinations() async {
    final res = await _api.get('/destinations');
    return asModelList(res.data, Destination.fromJson);
  }

  Future<LegalPage> legal(String slug) async {
    final res = await _api.get('/legal/${Uri.encodeComponent(slug)}');
    return LegalPage.fromJson(res.dataMap);
  }

  Future<List<SponsoredListing>> sponsored({String? city, String? category}) async {
    final res = await _api.get('/sponsored', query: {'city': city, 'category': category});
    return asModelList(res.data, SponsoredListing.fromJson);
  }
}

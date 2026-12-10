import 'json.dart';
import 'offer.dart';
import 'partner_link.dart';
import 'sponsored_listing.dart';

/// Parameters for `GET /search`.
class SearchParams {
  const SearchParams({
    required this.category,
    this.origin,
    this.destination,
    this.departDate,
    this.returnDate,
    this.travellers,
    this.rooms,
    this.sort,
  });

  final String category;
  final String? origin;
  final String? destination;

  /// `yyyy-MM-dd`.
  final String? departDate;
  final String? returnDate;
  final int? travellers;
  final int? rooms;
  final String? sort;

  Map<String, String> toQuery() {
    final q = <String, String>{'category': category};
    void put(String k, Object? v) {
      if (v == null) return;
      final s = v.toString().trim();
      if (s.isNotEmpty) q[k] = s;
    }

    put('origin', origin);
    put('destination', destination);
    put('depart_date', departDate);
    put('return_date', returnDate);
    put('travellers', travellers);
    put('rooms', rooms);
    put('sort', sort);
    return q;
  }

  factory SearchParams.fromQuery(Map<String, String> q) => SearchParams(
        category: q['category'] ?? 'flights',
        origin: q['origin'],
        destination: q['destination'],
        departDate: q['depart_date'],
        returnDate: q['return_date'],
        travellers: int.tryParse(q['travellers'] ?? ''),
        rooms: int.tryParse(q['rooms'] ?? ''),
        sort: q['sort'],
      );

  SearchParams copyWith({String? sort}) => SearchParams(
        category: category,
        origin: origin,
        destination: destination,
        departDate: departDate,
        returnDate: returnDate,
        travellers: travellers,
        rooms: rooms,
        sort: sort ?? this.sort,
      );

  @override
  bool operator ==(Object other) =>
      other is SearchParams && _mapEquals(other.toQuery(), toQuery());

  @override
  int get hashCode => Object.hashAllUnordered(
      toQuery().entries.map((e) => Object.hash(e.key, e.value)));

  static bool _mapEquals(Map<String, String> a, Map<String, String> b) {
    if (a.length != b.length) return false;
    for (final e in a.entries) {
      if (b[e.key] != e.value) return false;
    }
    return true;
  }
}

class SearchResult {
  const SearchResult({
    this.offers = const [],
    this.partners = const [],
    this.sponsored = const [],
    this.count = 0,
    this.responseMs,
    this.disclaimer,
  });

  final List<Offer> offers;
  final List<PartnerLink> partners;
  final List<SponsoredListing> sponsored;
  final int count;
  final int? responseMs;

  /// Shown exactly as returned.
  final String? disclaimer;

  bool get isEmpty => offers.isEmpty && partners.isEmpty && sponsored.isEmpty;

  factory SearchResult.fromJson(Json data, Json meta) {
    final offers = asModelList(data['offers'], Offer.fromJson);
    return SearchResult(
      offers: offers,
      partners: asModelList(data['partners'], PartnerLink.fromJson),
      sponsored: asModelList(data['sponsored'], SponsoredListing.fromJson),
      count: asInt(meta['count'], offers.length),
      responseMs: asIntOrNull(meta['response_ms']),
      disclaimer: asStringOrNull(meta['disclaimer']),
    );
  }
}

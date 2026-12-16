import 'guide.dart';
import 'json.dart';
import 'offer.dart';
import 'partner_link.dart';
import 'search_result.dart';
import 'sponsored_listing.dart';

/// Models for the free travel tools (`docs/09-TOOLS-API.md`).

/// Tool group from `GET /tools` `meta.groups`.
class ToolGroup {
  const ToolGroup({required this.key, required this.label, this.icon});

  final String key;
  final String label;
  final String? icon;

  factory ToolGroup.fromJson(Json json) => ToolGroup(
        key: asString(json['key']),
        label: asString(json['label'], asString(json['key'])),
        icon: asStringOrNull(json['icon']),
      );
}

/// Tool kinds the app knows how to render (`kind` in the API).
class ToolKind {
  const ToolKind._();

  static const partner = 'partner';
  static const search = 'search';
  static const calculator = 'calculator';
  static const data = 'data';
  static const photo = 'photo';
  static const planner = 'planner';
  static const organizer = 'organizer';
  static const alerts = 'alerts';
  static const concierge = 'concierge';
  static const packages = 'packages';
}

class ToolSummary {
  const ToolSummary({
    required this.slug,
    required this.name,
    required this.kind,
    this.group = '',
    this.groupLabel,
    this.icon,
    this.engine,
    this.searchCategory,
    this.summary,
    this.webUrl,
  });

  final String slug;
  final String name;
  final String group;
  final String? groupLabel;

  /// Lucide-style icon name (e.g. `train-front`); see `toolIcon()`.
  final String? icon;
  final String kind;

  /// Calculator engine (`currency`, `budget`, `split`, `packing`, `cab_fare`).
  final String? engine;
  final String? searchCategory;
  final String? summary;
  final String? webUrl;

  factory ToolSummary.fromJson(Json json) => ToolSummary(
        slug: asString(json['slug']),
        name: asString(json['name'], _titleCase(asString(json['slug']))),
        group: asString(json['group']),
        groupLabel: asStringOrNull(json['group_label']),
        icon: asStringOrNull(json['icon']),
        kind: asString(json['kind'], ToolKind.partner).toLowerCase(),
        engine: asStringOrNull(json['engine'])?.toLowerCase(),
        searchCategory: asStringOrNull(json['search_category']),
        summary: asStringOrNull(json['summary']),
        webUrl: asStringOrNull(json['web_url']),
      );
}

/// Title-cases a slug without depending on `intl` (models stay pure Dart).
String _titleCase(String slug) => slug
    .replaceAll('_', ' ')
    .replaceAll('-', ' ')
    .split(' ')
    .where((w) => w.isNotEmpty)
    .map((w) => w[0].toUpperCase() + w.substring(1))
    .join(' ');

class ToolOption {
  const ToolOption({required this.value, required this.label});

  final String value;
  final String label;

  factory ToolOption.fromJson(Json json) {
    final value = asString(json['value']);
    return ToolOption(value: value, label: asString(json['label'], value));
  }
}

/// Form field definition. `type` is one of text, number, date, select, city,
/// airport, country (unknown types are rendered as text).
class ToolField {
  const ToolField({
    required this.key,
    required this.label,
    this.type = 'text',
    this.required = false,
    this.placeholder,
    this.pattern,
    this.options = const [],
    this.min,
    this.max,
  });

  final String key;
  final String label;
  final String type;
  final bool required;
  final String? placeholder;
  final String? pattern;
  final List<ToolOption> options;
  final double? min;
  final double? max;

  bool get isNumber => type == 'number';
  bool get isDate => type == 'date';
  bool get isSelect => type == 'select' && options.isNotEmpty;
  bool get isCity => type == 'city';

  factory ToolField.fromJson(Json json) {
    final options = <ToolOption>[];
    for (final o in asList(json['options'])) {
      if (o is Map) {
        options.add(ToolOption.fromJson(Map<String, dynamic>.from(o)));
      } else if (o != null) {
        // Tolerate plain string options.
        options.add(ToolOption(value: o.toString(), label: o.toString()));
      }
    }
    final key = asString(json['key']);
    return ToolField(
      key: key,
      label: asString(json['label'], _titleCase(key)),
      type: asString(json['type'], 'text').toLowerCase(),
      required: asBool(json['required']),
      placeholder: asStringOrNull(json['placeholder']),
      pattern: asStringOrNull(json['pattern']),
      options: options,
      min: asDoubleOrNull(json['min']),
      max: asDoubleOrNull(json['max']),
    );
  }
}

class ToolSource {
  const ToolSource({required this.label, required this.url});

  final String label;
  final String url;

  factory ToolSource.fromJson(Json json) {
    final url = asString(json['url']);
    return ToolSource(label: asString(json['label'], url), url: url);
  }
}

/// Full tool from `GET /tools/{slug}`.
class Tool {
  const Tool({
    required this.summary,
    this.h1,
    this.answer,
    this.howTo = const [],
    this.faqs = const [],
    this.fields = const [],
    this.officialSources = const [],
    this.disclaimer,
    this.related = const [],
    this.liveReady = false,
    this.partnerCategory,
    this.dataFields = const [],
  });

  final ToolSummary summary;
  final String? h1;
  final String? answer;
  final List<String> howTo;
  final List<Faq> faqs;
  final List<ToolField> fields;
  final List<ToolSource> officialSources;
  final String? disclaimer;
  final List<ToolSummary> related;
  final bool liveReady;

  /// Optional (not in the v1 table): partner category for `data` tools that
  /// can also show partner links.
  final String? partnerCategory;

  /// Optional (not in the v1 table): labels for `data` entry keys.
  final List<ToolField> dataFields;

  String get slug => summary.slug;
  String get name => summary.name;
  String get kind => summary.kind;
  String? get engine => summary.engine;
  String? get searchCategory => summary.searchCategory;
  String? get webUrl => summary.webUrl;
  String get title => h1 ?? summary.name;

  factory Tool.fromJson(Json json) => Tool(
        summary: ToolSummary.fromJson(json),
        h1: asStringOrNull(json['h1']),
        answer: asStringOrNull(json['answer']),
        howTo: asStringList(json['how_to']),
        faqs: asModelList(json['faqs'], Faq.fromJson),
        fields: asModelList(json['fields'], ToolField.fromJson).where((f) => f.key.isNotEmpty).toList(),
        officialSources:
            asModelList(json['official_sources'], ToolSource.fromJson).where((s) => s.url.isNotEmpty).toList(),
        disclaimer: asStringOrNull(json['disclaimer']),
        related: asModelList(json['related'], ToolSummary.fromJson).where((t) => t.slug.isNotEmpty).toList(),
        liveReady: asBool(json['live_ready']),
        partnerCategory: asStringOrNull(json['partner_category']),
        dataFields: asModelList(json['data_fields'], ToolField.fromJson),
      );
}

/// `GET /tools`: summaries plus `meta.groups`.
class ToolsCatalog {
  const ToolsCatalog({this.tools = const [], this.groups = const []});

  final List<ToolSummary> tools;
  final List<ToolGroup> groups;

  ToolSummary? bySlug(String slug) {
    for (final t in tools) {
      if (t.slug == slug) return t;
    }
    return null;
  }

  /// Groups from meta, plus any group used by a tool but missing from meta.
  List<ToolGroup> get effectiveGroups {
    final out = [...groups];
    final known = out.map((g) => g.key).toSet();
    for (final t in tools) {
      if (t.group.isNotEmpty && known.add(t.group)) {
        out.add(ToolGroup(key: t.group, label: t.groupLabel ?? _titleCase(t.group)));
      }
    }
    return out;
  }

  factory ToolsCatalog.fromJson(dynamic data, Json meta) => ToolsCatalog(
        tools: asModelList(data, ToolSummary.fromJson).where((t) => t.slug.isNotEmpty).toList(),
        groups: asModelList(meta['groups'], ToolGroup.fromJson).where((g) => g.key.isNotEmpty).toList(),
      );
}

/// `POST /tools/{slug}/partners`.
class ToolPartners {
  const ToolPartners({this.partners = const [], this.sponsored = const []});

  final List<PartnerLink> partners;
  final List<SponsoredListing> sponsored;

  bool get isEmpty => partners.isEmpty && sponsored.isEmpty;

  factory ToolPartners.fromJson(Json json) => ToolPartners(
        partners: asModelList(json['partners'], PartnerLink.fromJson),
        sponsored: asModelList(json['sponsored'], SponsoredListing.fromJson),
      );
}

class ToolDataEntry {
  const ToolDataEntry({
    required this.id,
    required this.title,
    this.data = const {},
    this.sourceUrl,
    this.verifiedAt,
  });

  final String id;
  final String title;
  final Json data;
  final String? sourceUrl;
  final DateTime? verifiedAt;

  factory ToolDataEntry.fromJson(Json json) => ToolDataEntry(
        id: asString(json['id']),
        title: asString(json['title']),
        data: asMap(json['data']),
        sourceUrl: asStringOrNull(json['source_url']),
        verifiedAt: asDate(json['verified_at']),
      );
}

/// `GET /tools/{slug}/data`.
class ToolDataResult {
  const ToolDataResult({this.fields = const [], this.entries = const []});

  final List<ToolField> fields;
  final List<ToolDataEntry> entries;

  factory ToolDataResult.fromJson(Json json) => ToolDataResult(
        fields: asModelList(json['fields'], ToolField.fromJson),
        entries: asModelList(json['entries'], ToolDataEntry.fromJson),
      );
}

Map<String, double> _rates(dynamic v) {
  final out = <String, double>{};
  asMap(v).forEach((k, value) {
    final d = asDoubleOrNull(value);
    if (d != null) out[k.toUpperCase()] = d;
  });
  return out;
}

/// `GET /tools/currency/rates`: `1 base = rates[CODE] CODE`.
class CurrencyRates {
  const CurrencyRates({required this.base, this.date, this.source, this.rates = const {}});

  final String base;
  final String? date;
  final String? source;
  final Map<String, double> rates;

  /// How many units of [base] one unit of [code] costs (inverts the rate),
  /// e.g. with base INR: `1 USD = ₹83.2`. Null when unknown or zero.
  double? baseFor(String code) {
    final r = rates[code.toUpperCase()];
    if (r == null || r <= 0) return null;
    return 1 / r;
  }

  factory CurrencyRates.fromJson(Json json) => CurrencyRates(
        base: asString(json['base'], 'INR').toUpperCase(),
        date: asStringOrNull(json['date']),
        source: asStringOrNull(json['source']),
        rates: _rates(json['rates']),
      );
}

/// `GET /tools/currency/convert`.
class Conversion {
  const Conversion({
    required this.from,
    required this.to,
    required this.amount,
    required this.rate,
    required this.result,
    this.date,
    this.source,
    this.disclaimer,
  });

  final String from;
  final String to;
  final double amount;
  final double rate;
  final double result;
  final String? date;
  final String? source;
  final String? disclaimer;

  factory Conversion.fromJson(Json json) => Conversion(
        from: asString(json['from']).toUpperCase(),
        to: asString(json['to']).toUpperCase(),
        amount: asDouble(json['amount']),
        rate: asDouble(json['rate']),
        result: asDouble(json['result']),
        date: asStringOrNull(json['date']),
        source: asStringOrNull(json['source']),
        disclaimer: asStringOrNull(json['disclaimer']),
      );
}

class BudgetLine {
  const BudgetLine({required this.key, required this.label, required this.amount});

  final String key;
  final String label;
  final double amount;

  factory BudgetLine.fromJson(Json json) {
    final key = asString(json['key']);
    return BudgetLine(
      key: key,
      label: asString(json['label'], _titleCase(key)),
      amount: asDouble(json['amount']),
    );
  }
}

/// `POST /tools/budget`.
class BudgetResult {
  const BudgetResult({
    this.currency = 'INR',
    this.lines = const [],
    this.total = 0,
    this.perPerson,
    this.perDay,
    this.assumptions = const [],
  });

  final String currency;
  final List<BudgetLine> lines;
  final double total;
  final double? perPerson;
  final double? perDay;
  final List<String> assumptions;

  factory BudgetResult.fromJson(Json json) => BudgetResult(
        currency: asString(json['currency'], 'INR'),
        lines: asModelList(json['lines'], BudgetLine.fromJson),
        total: asDouble(json['total']),
        perPerson: asDoubleOrNull(json['per_person']),
        perDay: asDoubleOrNull(json['per_day']),
        assumptions: asStringList(json['assumptions']),
      );
}

/// One expense in a `POST /tools/split` body.
class SplitExpense {
  const SplitExpense({
    required this.title,
    required this.amount,
    required this.paidBy,
    this.splitBetween = const [],
  });

  final String title;
  final double amount;
  final String paidBy;

  /// Empty = split between all members.
  final List<String> splitBetween;

  Json toJson() => {
        'title': title,
        'amount': amount,
        'paid_by': paidBy,
        'split_between': splitBetween,
      };
}

class SplitMember {
  const SplitMember({required this.name, this.paid = 0, this.owed = 0, this.net = 0});

  final String name;
  final double paid;
  final double owed;

  /// Positive: gets money back. Negative: owes money.
  final double net;

  factory SplitMember.fromJson(Json json) => SplitMember(
        name: asString(json['name']),
        paid: asDouble(json['paid']),
        owed: asDouble(json['owed']),
        net: asDouble(json['net']),
      );
}

class Settlement {
  const Settlement({required this.from, required this.to, required this.amount});

  final String from;
  final String to;
  final double amount;

  factory Settlement.fromJson(Json json) => Settlement(
        from: asString(json['from']),
        to: asString(json['to']),
        amount: asDouble(json['amount']),
      );
}

/// `POST /tools/split`.
class SplitResult {
  const SplitResult({
    this.currency = 'INR',
    this.members = const [],
    this.settlements = const [],
    this.total = 0,
  });

  final String currency;
  final List<SplitMember> members;
  final List<Settlement> settlements;
  final double total;

  factory SplitResult.fromJson(Json json) => SplitResult(
        currency: asString(json['currency'], 'INR'),
        members: asModelList(json['members'], SplitMember.fromJson),
        settlements: asModelList(json['settlements'], Settlement.fromJson),
        total: asDouble(json['total']),
      );
}

class WeatherDay {
  const WeatherDay({this.date, this.tMin, this.tMax, this.rainChance});

  final DateTime? date;
  final double? tMin;
  final double? tMax;
  final double? rainChance;

  factory WeatherDay.fromJson(Json json) => WeatherDay(
        date: asDate(json['date']),
        tMin: asDoubleOrNull(json['t_min']),
        tMax: asDoubleOrNull(json['t_max']),
        rainChance: asDoubleOrNull(json['rain_chance']),
      );
}

class PackingWeather {
  const PackingWeather({this.source, this.summary, this.days = const []});

  final String? source;
  final String? summary;
  final List<WeatherDay> days;

  factory PackingWeather.fromJson(Json json) => PackingWeather(
        source: asStringOrNull(json['source']),
        summary: asStringOrNull(json['summary']),
        days: asModelList(json['days'], WeatherDay.fromJson),
      );
}

class PackingItem {
  const PackingItem({required this.title, this.qty});

  final String title;
  final int? qty;

  factory PackingItem.fromJson(Json json) =>
      PackingItem(title: asString(json['title']), qty: asIntOrNull(json['qty']));
}

class PackingGroup {
  const PackingGroup({required this.key, required this.label, this.items = const []});

  final String key;
  final String label;
  final List<PackingItem> items;

  factory PackingGroup.fromJson(Json json) {
    final key = asString(json['key']);
    return PackingGroup(
      key: key,
      label: asString(json['label'], _titleCase(key)),
      items: asModelList(json['items'], PackingItem.fromJson),
    );
  }
}

/// `POST /tools/packing`.
class PackingResult {
  const PackingResult({this.weather, this.groups = const []});

  final PackingWeather? weather;
  final List<PackingGroup> groups;

  factory PackingResult.fromJson(Json json) => PackingResult(
        weather: json['weather'] is Map ? PackingWeather.fromJson(asMap(json['weather'])) : null,
        groups: asModelList(json['groups'], PackingGroup.fromJson),
      );
}

class CabEstimate {
  const CabEstimate({required this.vehicle, required this.label, this.seats, this.low = 0, this.high = 0});

  final String vehicle;
  final String label;
  final int? seats;
  final double low;
  final double high;

  factory CabEstimate.fromJson(Json json) {
    final vehicle = asString(json['vehicle']);
    return CabEstimate(
      vehicle: vehicle,
      label: asString(json['label'], _titleCase(vehicle)),
      seats: asIntOrNull(json['seats']),
      low: asDouble(json['low']),
      high: asDouble(json['high']),
    );
  }
}

/// `POST /tools/cab-fare`.
class CabFareResult {
  const CabFareResult({this.distanceKm, this.distanceSource, this.estimates = const [], this.notes = const []});

  final double? distanceKm;

  /// `user` or `estimated`.
  final String? distanceSource;
  final List<CabEstimate> estimates;
  final List<String> notes;

  bool get distanceEstimated => distanceSource == 'estimated';

  factory CabFareResult.fromJson(Json json) => CabFareResult(
        distanceKm: asDoubleOrNull(json['distance_km']),
        distanceSource: asStringOrNull(json['distance_source']),
        estimates: asModelList(json['estimates'], CabEstimate.fromJson),
        notes: asStringList(json['notes']),
      );
}

class PriceAlert {
  const PriceAlert({
    required this.id,
    required this.origin,
    required this.destination,
    required this.departMonth,
    required this.targetPrice,
    this.currency = 'INR',
    this.lastPrice,
    this.lastCheckedAt,
    this.lastNotifiedAt,
    this.isActive = true,
  });

  final String id;
  final String origin;
  final String destination;

  /// `YYYY-MM`.
  final String departMonth;
  final double targetPrice;
  final String currency;
  final double? lastPrice;
  final DateTime? lastCheckedAt;
  final DateTime? lastNotifiedAt;
  final bool isActive;

  factory PriceAlert.fromJson(Json json) => PriceAlert(
        id: asString(json['id']),
        origin: asString(json['origin']),
        destination: asString(json['destination']),
        departMonth: asString(json['depart_month']),
        targetPrice: asDouble(json['target_price']),
        currency: asString(json['currency'], 'INR'),
        lastPrice: asDoubleOrNull(json['last_price']),
        lastCheckedAt: asDate(json['last_checked_at']),
        lastNotifiedAt: asDate(json['last_notified_at']),
        isActive: asBool(json['is_active'], true),
      );
}

/// `POST /tools/concierge`.
class ConciergeResult {
  const ConciergeResult({required this.ok, this.reference});

  final bool ok;
  final String? reference;

  factory ConciergeResult.fromJson(Json json) =>
      ConciergeResult(ok: asBool(json['ok'], true), reference: asStringOrNull(json['reference']));
}

class FareRoute {
  const FareRoute({required this.origin, required this.destination, required this.label, this.offers = const []});

  final String origin;
  final String destination;
  final String label;
  final List<Offer> offers;

  factory FareRoute.fromJson(Json json) {
    final origin = asString(json['origin']);
    final destination = asString(json['destination']);
    return FareRoute(
      origin: origin,
      destination: destination,
      label: asString(json['label'], '$origin → $destination'),
      offers: asModelList(json['offers'], Offer.fromJson),
    );
  }
}

/// `GET /home/fares`.
class HomeFares {
  const HomeFares({this.routes = const [], this.fx});

  final List<FareRoute> routes;
  final CurrencyRates? fx;

  /// Routes that have at least one offer (empty routes are hidden).
  List<FareRoute> get routesWithOffers => routes.where((r) => r.offers.isNotEmpty).toList();

  factory HomeFares.fromJson(Json json) {
    final fx = asMap(json['fx']);
    return HomeFares(
      routes: asModelList(json['routes'], FareRoute.fromJson),
      fx: fx.isEmpty ? null : CurrencyRates.fromJson(fx),
    );
  }
}

/// Whether [offer] is a cached (recent, not live) fare.
bool isCachedFare(Offer offer) => asString(offer.attributes['price_type']).toLowerCase() == 'cached';

/// Maps a search/packages tool's form values to the existing `/search`
/// parameters. Common aliases are accepted because field keys are defined
/// per tool on the server.
SearchParams toolSearchParams(String category, Map<String, String> values) {
  String? pick(List<String> keys) {
    for (final k in keys) {
      final v = values[k]?.trim();
      if (v != null && v.isNotEmpty) return v;
    }
    return null;
  }

  return SearchParams(
    category: category,
    origin: pick(const ['origin', 'from', 'from_city', 'source', 'pickup']),
    destination: pick(const ['destination', 'to', 'to_city', 'city', 'location', 'drop']),
    departDate: pick(const ['depart_date', 'date', 'check_in', 'checkin', 'start_date', 'travel_date', 'journey_date']),
    returnDate: pick(const ['return_date', 'check_out', 'checkout', 'end_date']),
    travellers: asIntOrNull(pick(const ['travellers', 'travelers', 'passengers', 'adults', 'guests', 'pax'])),
    rooms: asIntOrNull(pick(const ['rooms'])),
  );
}

import '../core/format.dart';
import 'json.dart';
import 'offer.dart';
import 'partner_link.dart';

const tripItemTypes = ['activity', 'stay', 'transport', 'food', 'note'];
const bookingStatuses = ['none', 'planned', 'booked', 'cancelled'];
const checklistKinds = ['packing', 'essential'];
const tripPaces = ['relaxed', 'balanced', 'packed'];

/// Booking options attached to a planner (draft) item.
class TripItemOptions {
  const TripItemOptions({this.offers = const [], this.partners = const []});

  final List<Offer> offers;
  final List<PartnerLink> partners;

  bool get isEmpty => offers.isEmpty && partners.isEmpty;

  factory TripItemOptions.fromJson(Json json) => TripItemOptions(
        offers: asModelList(json['offers'], Offer.fromJson),
        partners: asModelList(json['partners'], PartnerLink.fromJson),
      );
}

class TripItem {
  const TripItem({
    this.id,
    required this.day,
    this.sortOrder = 0,
    this.time,
    this.type = 'activity',
    required this.title,
    this.location,
    this.notes,
    this.estCost,
    this.category,
    this.bookingRef,
    this.bookingProvider,
    this.bookingStatus = 'none',
    this.optionsUrl,
    this.options,
  });

  final String? id;
  final int day;
  final int sortOrder;

  /// Local time of day as sent by the API, e.g. `09:30`.
  final String? time;

  /// `activity` | `stay` | `transport` | `food` | `note`.
  final String type;
  final String title;
  final String? location;
  final String? notes;
  final double? estCost;
  final String? category;
  final String? bookingRef;
  final String? bookingProvider;

  /// `none` | `planned` | `booked` | `cancelled`.
  final String bookingStatus;
  final String? optionsUrl;

  /// Only present on planner drafts.
  final TripItemOptions? options;

  bool get isBooked =>
      bookingStatus == 'booked' || (bookingRef != null && bookingRef!.isNotEmpty);

  factory TripItem.fromJson(Json json) {
    final opts = json['options'];
    return TripItem(
      id: asStringOrNull(json['id']),
      day: asInt(json['day'], 1),
      sortOrder: asInt(json['sort_order']),
      time: asStringOrNull(json['time']),
      type: asString(json['type'], 'activity'),
      title: asString(json['title']),
      location: asStringOrNull(json['location']),
      notes: asStringOrNull(json['notes']),
      estCost: asDoubleOrNull(json['est_cost']),
      category: asStringOrNull(json['category']),
      bookingRef: asStringOrNull(json['booking_ref']),
      bookingProvider: asStringOrNull(json['booking_provider']),
      bookingStatus: asString(json['booking_status'], 'none'),
      optionsUrl: asStringOrNull(json['options_url']),
      options: opts is Map ? TripItemOptions.fromJson(asMap(opts)) : null,
    );
  }

  /// Body for creating/updating an item (never includes `id` or `options`).
  Json toJson() => {
        'day': day,
        'sort_order': sortOrder,
        'time': time,
        'type': type,
        'title': title,
        'location': location,
        'notes': notes,
        'est_cost': estCost,
        'category': category,
        'booking_ref': bookingRef,
        'booking_provider': bookingProvider,
        'booking_status': bookingStatus,
        'options_url': optionsUrl,
      };
}

class TripDay {
  const TripDay({required this.day, this.date, this.title, this.items = const []});

  final int day;
  final DateTime? date;
  final String? title;
  final List<TripItem> items;

  factory TripDay.fromJson(Json json) {
    final day = asInt(json['day'], 1);
    final items = asModelList(json['items'], TripItem.fromJson)
      ..sort((a, b) => a.sortOrder.compareTo(b.sortOrder));
    return TripDay(
      day: day,
      date: asDate(json['date']),
      title: asStringOrNull(json['title']),
      items: items,
    );
  }

  Json toJson() => {
        'day': day,
        'date': date == null ? null : Fmt.apiDate(date!),
        'title': title,
        'items': items.map((i) => i.toJson()).toList(),
      };
}

class Expense {
  const Expense({
    required this.id,
    required this.title,
    required this.amount,
    this.category,
    this.spentOn,
  });

  final String id;
  final String title;
  final String? category;
  final double amount;
  final DateTime? spentOn;

  factory Expense.fromJson(Json json) => Expense(
        id: asString(json['id']),
        title: asString(json['title']),
        category: asStringOrNull(json['category']),
        amount: asDouble(json['amount']),
        spentOn: asDate(json['spent_on']),
      );
}

class ChecklistItem {
  const ChecklistItem({
    this.id,
    required this.kind,
    required this.title,
    this.checked = false,
  });

  final String? id;

  /// `packing` | `essential`.
  final String kind;
  final String title;
  final bool checked;

  factory ChecklistItem.fromJson(Json json) => ChecklistItem(
        id: asStringOrNull(json['id']),
        kind: asString(json['kind'], 'packing'),
        title: asString(json['title']),
        checked: asBool(json['checked']),
      );

  Json toJson() => {'kind': kind, 'title': title, 'checked': checked};
}

class Totals {
  const Totals({this.estimated = 0, this.spent = 0, this.remaining = 0});

  /// AI/user estimate; always labelled "Estimated" in the UI.
  final double estimated;
  final double spent;
  final double remaining;

  factory Totals.fromJson(Json json) => Totals(
        estimated: asDouble(json['estimated']),
        spent: asDouble(json['spent']),
        remaining: asDouble(json['remaining']),
      );
}

/// A saved trip, or a planner draft (`id == null`, with [disclaimer]).
class Trip {
  const Trip({
    this.id,
    required this.title,
    required this.destination,
    this.origin,
    this.startDate,
    this.endDate,
    this.daysCount = 0,
    this.travellers = 1,
    this.budget,
    this.currency = 'INR',
    this.notes,
    this.source = 'manual',
    this.shareUrl,
    this.createdAt,
    this.updatedAt,
    this.days = const [],
    this.expenses = const [],
    this.checklist = const [],
    this.tips = const [],
    this.totals = const Totals(),
    this.disclaimer,
  });

  final String? id;
  final String title;
  final String destination;
  final String? origin;
  final DateTime? startDate;
  final DateTime? endDate;
  final int daysCount;
  final int travellers;
  final double? budget;
  final String currency;
  final String? notes;

  /// `ai` | `manual`.
  final String source;
  final String? shareUrl;
  final DateTime? createdAt;
  final DateTime? updatedAt;
  final List<TripDay> days;
  final List<Expense> expenses;
  final List<ChecklistItem> checklist;
  final List<String> tips;
  final Totals totals;

  /// Only present on planner drafts; shown exactly as returned.
  final String? disclaimer;

  bool get isDraft => id == null;
  bool get isShared => shareUrl != null && shareUrl!.isNotEmpty;

  List<TripItem> get allItems => [for (final d in days) ...d.items];

  factory Trip.fromJson(Json json) {
    final days = asModelList(json['days'], TripDay.fromJson)
      ..sort((a, b) => a.day.compareTo(b.day));
    return Trip(
      id: asStringOrNull(json['id']),
      title: asString(json['title'], 'Untitled trip'),
      destination: asString(json['destination']),
      origin: asStringOrNull(json['origin']),
      startDate: asDate(json['start_date']),
      endDate: asDate(json['end_date']),
      daysCount: asInt(json['days_count'], days.length),
      travellers: asInt(json['travellers'], 1),
      budget: asDoubleOrNull(json['budget']),
      currency: asString(json['currency'], 'INR'),
      notes: asStringOrNull(json['notes']),
      source: asString(json['source'], 'manual'),
      shareUrl: asStringOrNull(json['share_url']),
      createdAt: asDate(json['created_at']),
      updatedAt: asDate(json['updated_at']),
      days: days,
      expenses: asModelList(json['expenses'], Expense.fromJson),
      checklist: asModelList(json['checklist'], ChecklistItem.fromJson),
      tips: asStringList(json['tips']),
      totals: Totals.fromJson(asMap(json['totals'])),
      disclaimer: asStringOrNull(json['disclaimer']),
    );
  }

  /// Body for `POST /trips` when saving a planner draft.
  Json toCreateJson() => {
        'title': title,
        'destination': destination,
        'origin': origin,
        'start_date': startDate == null ? null : Fmt.apiDate(startDate!),
        'end_date': endDate == null ? null : Fmt.apiDate(endDate!),
        'travellers': travellers,
        'budget': budget,
        'currency': currency,
        'notes': notes,
        'source': source,
        'days': days.map((d) => d.toJson()).toList(),
        'checklist': checklist.map((c) => c.toJson()).toList(),
        'tips': tips,
      };
}

import '../core/api_client.dart';
import '../core/format.dart';
import '../models/trip.dart';

/// Input for `POST /planner/generate`.
class PlannerRequest {
  const PlannerRequest({
    required this.destination,
    required this.days,
    required this.travellers,
    required this.budget,
    this.origin,
    this.startDate,
    this.currency = 'INR',
    this.interests = const [],
    this.pace = 'balanced',
    this.notes,
  });

  final String destination;
  final String? origin;
  final DateTime? startDate;

  /// 1–14.
  final int days;

  /// 1–20.
  final int travellers;
  final double budget;
  final String currency;
  final List<String> interests;

  /// `relaxed` | `balanced` | `packed`.
  final String pace;
  final String? notes;

  Map<String, dynamic> toJson() {
    final body = <String, dynamic>{
      'destination': destination.trim(),
      'days': days.clamp(1, 14),
      'travellers': travellers.clamp(1, 20),
      'budget': budget,
      'currency': currency,
      'pace': pace,
    };
    if (origin != null && origin!.trim().isNotEmpty) body['origin'] = origin!.trim();
    if (startDate != null) body['start_date'] = Fmt.apiDate(startDate!);
    if (interests.isNotEmpty) body['interests'] = interests;
    if (notes != null && notes!.trim().isNotEmpty) body['notes'] = notes!.trim();
    return body;
  }
}

class PlannerRepository {
  PlannerRepository(this._api);

  final ApiClient _api;

  /// Returns an unsaved TripDraft (`id == null`). Works without login.
  Future<Trip> generate(PlannerRequest request) async {
    final res = await _api.post('/planner/generate', body: request.toJson());
    return Trip.fromJson(res.dataMap);
  }
}

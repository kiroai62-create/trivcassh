import 'dart:io';

import 'package:path_provider/path_provider.dart';

import '../core/api_client.dart';
import '../models/json.dart';
import '../models/paginated.dart';
import '../models/trip.dart';

class TripRepository {
  TripRepository(this._api);

  final ApiClient _api;

  Future<Paginated<Trip>> list({int page = 1}) async {
    final res = await _api.get('/trips', query: {'page': page});
    return Paginated.fromJson(res.data, res.meta, Trip.fromJson);
  }

  Future<Trip> get(String id) async {
    final res = await _api.get('/trips/$id');
    return Trip.fromJson(res.dataMap);
  }

  /// Saves a planner draft (with its days, checklist and tips).
  Future<Trip> saveDraft(Trip draft) async {
    final res = await _api.post('/trips', body: draft.toCreateJson());
    return Trip.fromJson(res.dataMap);
  }

  /// Creates an empty manual trip.
  Future<Trip> create(Json fields) async {
    final res = await _api.post('/trips', body: {'source': 'manual', ...fields});
    return Trip.fromJson(res.dataMap);
  }

  Future<Trip> update(String id, Json fields) async {
    final res = await _api.put('/trips/$id', body: fields);
    return Trip.fromJson(res.dataMap);
  }

  Future<void> delete(String id) => _api.delete('/trips/$id');

  Future<TripItem> addItem(String tripId, TripItem item) async {
    final res = await _api.post('/trips/$tripId/items', body: item.toJson());
    return TripItem.fromJson(res.dataMap);
  }

  Future<TripItem> updateItem(String tripId, String itemId, TripItem item) async {
    final res = await _api.put('/trips/$tripId/items/$itemId', body: item.toJson());
    return TripItem.fromJson(res.dataMap);
  }

  Future<void> deleteItem(String tripId, String itemId) =>
      _api.delete('/trips/$tripId/items/$itemId');

  Future<Expense> addExpense(
    String tripId, {
    required String title,
    required double amount,
    String? category,
    String? spentOn,
  }) async {
    final body = <String, dynamic>{'title': title, 'amount': amount};
    if (category != null && category.isNotEmpty) body['category'] = category;
    if (spentOn != null) body['spent_on'] = spentOn;
    final res = await _api.post('/trips/$tripId/expenses', body: body);
    return Expense.fromJson(res.dataMap);
  }

  Future<void> deleteExpense(String tripId, String expenseId) =>
      _api.delete('/trips/$tripId/expenses/$expenseId');

  Future<ChecklistItem> addChecklistItem(
    String tripId, {
    required String kind,
    required String title,
  }) async {
    final res = await _api.post('/trips/$tripId/checklist', body: {'kind': kind, 'title': title});
    return ChecklistItem.fromJson(res.dataMap);
  }

  Future<ChecklistItem> updateChecklistItem(
    String tripId,
    String itemId, {
    String? title,
    bool? checked,
  }) async {
    final body = <String, dynamic>{};
    if (title != null) body['title'] = title;
    if (checked != null) body['checked'] = checked;
    final res = await _api.put('/trips/$tripId/checklist/$itemId', body: body);
    return ChecklistItem.fromJson(res.dataMap);
  }

  Future<void> deleteChecklistItem(String tripId, String itemId) =>
      _api.delete('/trips/$tripId/checklist/$itemId');

  /// Enables/disables the public share link. Returns the new `share_url` (or null).
  Future<String?> setSharing(String tripId, {required bool enabled}) async {
    final res = await _api.post('/trips/$tripId/share', body: {'enabled': enabled});
    return asStringOrNull(res.dataMap['share_url']);
  }

  /// Downloads `GET /trips/{id}/pdf` with the bearer token into the app's
  /// temporary directory and returns the saved file.
  Future<File> downloadPdf(String tripId, {required String fileLabel}) async {
    final bytes = await _api.getBytes('/trips/$tripId/pdf');
    if (bytes.isEmpty) {
      throw const ApiException(code: 'server_error', message: 'The PDF was empty. Please try again.');
    }
    final dir = await getTemporaryDirectory();
    final safe = fileLabel
        .toLowerCase()
        .replaceAll(RegExp(r'[^a-z0-9]+'), '-')
        .replaceAll(RegExp(r'^-+|-+$'), '');
    final file = File('${dir.path}/trivcash-${safe.isEmpty ? tripId : safe}.pdf');
    await file.writeAsBytes(bytes, flush: true);
    return file;
  }
}

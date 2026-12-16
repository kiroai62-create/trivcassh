import '../core/api_client.dart';
import '../models/json.dart';
import '../models/tool.dart';

/// Free travel tools (`docs/09-TOOLS-API.md`).
class ToolsRepository {
  ToolsRepository(this._api);

  final ApiClient _api;

  static String _slug(String slug) => Uri.encodeComponent(slug);

  /// `GET /tools`: summaries plus `meta.groups`.
  Future<ToolsCatalog> tools() async {
    final res = await _api.get('/tools');
    return ToolsCatalog.fromJson(res.data, res.meta);
  }

  /// `GET /tools/{slug}`.
  Future<Tool> tool(String slug) async {
    final res = await _api.get('/tools/${_slug(slug)}');
    return Tool.fromJson(res.dataMap);
  }

  /// `POST /tools/{slug}/partners` with `{ vars }`.
  Future<ToolPartners> partners(String slug, Map<String, dynamic> vars) async {
    final res = await _api.post('/tools/${_slug(slug)}/partners', body: {'vars': vars});
    return ToolPartners.fromJson(res.dataMap);
  }

  /// `GET /tools/{slug}/data` with field keys as filters.
  Future<ToolDataResult> data(String slug, Map<String, dynamic> filters) async {
    final res = await _api.get('/tools/${_slug(slug)}/data', query: filters);
    return ToolDataResult.fromJson(res.dataMap);
  }

  /// `GET /tools/currency/rates`.
  Future<CurrencyRates> currencyRates({String base = 'INR'}) async {
    final res = await _api.get('/tools/currency/rates', query: {'base': base});
    return CurrencyRates.fromJson(res.dataMap);
  }

  /// `GET /tools/currency/convert`.
  Future<Conversion> convert({required String from, required String to, required double amount}) async {
    final res = await _api.get('/tools/currency/convert', query: {
      'from': from,
      'to': to,
      'amount': amount,
    });
    return Conversion.fromJson(res.dataMap);
  }

  /// `POST /tools/budget`. Missing numbers count as 0 on the server.
  Future<BudgetResult> budget(Map<String, dynamic> body) async {
    final res = await _api.post('/tools/budget', body: body);
    return BudgetResult.fromJson(res.dataMap);
  }

  /// `POST /tools/split`.
  Future<SplitResult> split({
    required String currency,
    required List<String> members,
    required List<SplitExpense> expenses,
  }) async {
    final res = await _api.post('/tools/split', body: {
      'currency': currency,
      'members': members,
      'expenses': expenses.map((e) => e.toJson()).toList(),
    });
    return SplitResult.fromJson(res.dataMap);
  }

  /// `POST /tools/packing`.
  Future<PackingResult> packing(Map<String, dynamic> body) async {
    final res = await _api.post('/tools/packing', body: body);
    return PackingResult.fromJson(res.dataMap);
  }

  /// `POST /tools/cab-fare`.
  Future<CabFareResult> cabFare(Map<String, dynamic> body) async {
    final res = await _api.post('/tools/cab-fare', body: body);
    return CabFareResult.fromJson(res.dataMap);
  }

  /// `GET /tools/price-alerts` (auth).
  Future<List<PriceAlert>> priceAlerts() async {
    final res = await _api.get('/tools/price-alerts');
    return asModelList(res.data, PriceAlert.fromJson);
  }

  /// `POST /tools/price-alerts` (auth).
  Future<PriceAlert> createPriceAlert({
    required String origin,
    required String destination,
    required String departMonth,
    required double targetPrice,
  }) async {
    final res = await _api.post('/tools/price-alerts', body: {
      'origin': origin,
      'destination': destination,
      'depart_month': departMonth,
      'target_price': targetPrice,
    });
    return PriceAlert.fromJson(res.dataMap);
  }

  /// `DELETE /tools/price-alerts/{id}` (auth).
  Future<void> deletePriceAlert(String id) async {
    await _api.delete('/tools/price-alerts/${Uri.encodeComponent(id)}');
  }

  /// `POST /tools/concierge`.
  Future<ConciergeResult> concierge(Map<String, dynamic> body) async {
    final res = await _api.post('/tools/concierge', body: body);
    return ConciergeResult.fromJson(res.dataMap);
  }

  /// `GET /home/fares`.
  Future<HomeFares> homeFares() async {
    final res = await _api.get('/home/fares');
    return HomeFares.fromJson(res.dataMap);
  }
}

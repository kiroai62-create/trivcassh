import 'dart:convert';

import '../core/api_client.dart';
import '../core/storage.dart';
import '../models/app_config.dart';
import '../models/json.dart';

class ConfigRepository {
  ConfigRepository(this._api, this._prefs);

  final ApiClient _api;
  final Prefs _prefs;

  /// Loads `/app/config`, caching it so the app still starts offline.
  /// Falls back to the cached copy when the network call fails.
  Future<AppConfig> load() async {
    try {
      final res = await _api.get('/app/config');
      final data = res.dataMap;
      await _prefs.setCachedConfigJson(jsonEncode(data));
      return AppConfig.fromJson(data);
    } on ApiException {
      final cached = _readCached();
      if (cached != null) return cached;
      rethrow;
    }
  }

  AppConfig? _readCached() {
    final raw = _prefs.cachedConfigJson;
    if (raw == null) return null;
    try {
      return AppConfig.fromJson(asMap(jsonDecode(raw)));
    } catch (_) {
      return null;
    }
  }
}

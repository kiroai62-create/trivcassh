import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Stores the bearer token in the Android Keystore-backed secure storage.
class TokenStorage {
  TokenStorage([FlutterSecureStorage? storage])
      : _storage = storage ??
            const FlutterSecureStorage(
              aOptions: AndroidOptions(encryptedSharedPreferences: true),
            );

  static const _tokenKey = 'auth_token';
  static const _expiresKey = 'auth_expires_at';

  final FlutterSecureStorage _storage;

  // Cached in memory so every request does not hit the keystore.
  String? _cachedToken;
  bool _loaded = false;

  Future<String?> readToken() async {
    if (_loaded) return _cachedToken;
    try {
      _cachedToken = await _storage.read(key: _tokenKey);
    } catch (_) {
      // Corrupted keystore entries can throw; treat as signed out.
      _cachedToken = null;
    }
    _loaded = true;
    return _cachedToken;
  }

  Future<DateTime?> readExpiresAt() async {
    try {
      final raw = await _storage.read(key: _expiresKey);
      return raw == null ? null : DateTime.tryParse(raw);
    } catch (_) {
      return null;
    }
  }

  Future<void> saveToken(String token, {DateTime? expiresAt}) async {
    _cachedToken = token;
    _loaded = true;
    await _storage.write(key: _tokenKey, value: token);
    if (expiresAt != null) {
      await _storage.write(key: _expiresKey, value: expiresAt.toIso8601String());
    } else {
      await _storage.delete(key: _expiresKey);
    }
  }

  Future<void> clear() async {
    _cachedToken = null;
    _loaded = true;
    try {
      await _storage.delete(key: _tokenKey);
      await _storage.delete(key: _expiresKey);
    } catch (_) {
      // Nothing else to do; the in-memory token is already gone.
    }
  }
}

/// Small non-secret key/value cache (e.g. last known app config).
class Prefs {
  Prefs(this._prefs);

  final SharedPreferences _prefs;

  static const _configKey = 'cached_app_config';

  String? get cachedConfigJson => _prefs.getString(_configKey);

  Future<void> setCachedConfigJson(String json) =>
      _prefs.setString(_configKey, json);
}

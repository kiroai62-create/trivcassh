import '../core/api_client.dart';
import '../core/config.dart';
import '../core/storage.dart';
import '../models/auth_result.dart';
import '../models/user.dart';

class AuthRepository {
  AuthRepository(this._api, this._tokens);

  final ApiClient _api;
  final TokenStorage _tokens;

  Future<String?> storedToken() => _tokens.readToken();

  Future<OtpSendResult> sendOtp({required String channel, required String identifier}) async {
    final res = await _api.post('/auth/otp/send', body: {
      'channel': channel,
      'identifier': identifier,
    });
    return OtpSendResult.fromJson(res.dataMap);
  }

  Future<AuthResult> verifyOtp({
    required String channel,
    required String identifier,
    required String code,
    String? name,
  }) async {
    final body = <String, dynamic>{
      'channel': channel,
      'identifier': identifier,
      'code': code,
      'device_name': Env.deviceName,
    };
    if (name != null && name.trim().isNotEmpty) body['name'] = name.trim();
    final res = await _api.post('/auth/otp/verify', body: body);
    return _persist(AuthResult.fromJson(res.dataMap));
  }

  Future<AuthResult> login({required String email, required String password}) async {
    final res = await _api.post('/auth/login', body: {
      'email': email,
      'password': password,
      'device_name': Env.deviceName,
    });
    return _persist(AuthResult.fromJson(res.dataMap));
  }

  Future<AuthResult> register({
    required String name,
    required String email,
    required String password,
    required String passwordConfirmation,
    String? referralCode,
  }) async {
    final body = <String, dynamic>{
      'name': name,
      'email': email,
      'password': password,
      'password_confirmation': passwordConfirmation,
      'device_name': Env.deviceName,
    };
    if (referralCode != null && referralCode.trim().isNotEmpty) {
      body['referral_code'] = referralCode.trim();
    }
    final res = await _api.post('/auth/register', body: body);
    return _persist(AuthResult.fromJson(res.dataMap));
  }

  Future<User> me() async {
    final res = await _api.get('/auth/me');
    return User.fromJson(res.dataMap);
  }

  /// A changed email/phone must be proven with a code from [sendOtp]
  /// (pass it as [emailCode] / [phoneCode]).
  Future<User> updateMe({
    String? name,
    String? email,
    String? phone,
    String? emailCode,
    String? phoneCode,
  }) async {
    final body = <String, dynamic>{};
    if (name != null) body['name'] = name;
    if (email != null) body['email'] = email;
    if (phone != null) body['phone'] = phone;
    if (emailCode != null) body['email_code'] = emailCode;
    if (phoneCode != null) body['phone_code'] = phoneCode;
    final res = await _api.put('/auth/me', body: body);
    return User.fromJson(res.dataMap);
  }

  /// Exchanges the current token for a fresh one.
  Future<AuthResult> refresh() async {
    final res = await _api.post('/auth/refresh', body: {'device_name': Env.deviceName});
    return _persist(AuthResult.fromJson(res.dataMap));
  }

  /// True when the stored token expires within [window].
  Future<bool> tokenExpiresWithin(Duration window) async {
    final expires = await _tokens.readExpiresAt();
    if (expires == null) return false;
    return expires.difference(DateTime.now()) < window;
  }

  /// Revokes the token server-side (best effort) and always clears it locally.
  Future<void> logout() async {
    try {
      await _api.post('/auth/logout');
    } on ApiException {
      // Token may already be invalid; local sign-out still proceeds.
    } finally {
      await _tokens.clear();
    }
  }

  Future<void> clearLocal() => _tokens.clear();

  Future<AuthResult> _persist(AuthResult result) async {
    if (result.token.isEmpty) {
      throw const ApiException(
        code: 'server_error',
        message: 'Sign-in failed: no token received. Please try again.',
      );
    }
    await _tokens.saveToken(result.token, expiresAt: result.expiresAt);
    return result;
  }
}

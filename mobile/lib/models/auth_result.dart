import 'json.dart';
import 'user.dart';

class AuthResult {
  const AuthResult({
    required this.token,
    required this.tokenType,
    required this.user,
    this.expiresAt,
    this.isNewUser = false,
  });

  final String token;
  final String tokenType;
  final DateTime? expiresAt;
  final bool isNewUser;
  final User user;

  factory AuthResult.fromJson(Json json) => AuthResult(
        token: asString(json['token']),
        tokenType: asString(json['token_type'], 'Bearer'),
        expiresAt: asDate(json['expires_at']),
        isNewUser: asBool(json['is_new_user']),
        user: User.fromJson(asMap(json['user'])),
      );
}

/// Response of `POST /auth/otp/send`.
class OtpSendResult {
  const OtpSendResult({
    required this.sent,
    required this.channel,
    this.expiresIn,
    this.resendIn,
    this.debugCode,
  });

  final bool sent;
  final String channel;
  final int? expiresIn;
  final int? resendIn;

  /// Only returned outside production.
  final String? debugCode;

  factory OtpSendResult.fromJson(Json json) => OtpSendResult(
        sent: asBool(json['sent'], true),
        channel: asString(json['channel']),
        expiresIn: asIntOrNull(json['expires_in']),
        resendIn: asIntOrNull(json['resend_in']),
        debugCode: asStringOrNull(json['debug_code']),
      );
}

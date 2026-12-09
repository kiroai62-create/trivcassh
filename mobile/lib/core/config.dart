/// Build-time configuration.
///
/// Override the API host per build:
/// `flutter run --dart-define=API_BASE_URL=https://staging.trivcash.com/api/v1`
class Env {
  const Env._();

  static const String _rawApiBaseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'https://trivcash.com/api/v1',
  );

  /// API base URL without a trailing slash.
  static String get apiBaseUrl => _rawApiBaseUrl.endsWith('/')
      ? _rawApiBaseUrl.substring(0, _rawApiBaseUrl.length - 1)
      : _rawApiBaseUrl;

  /// Website pages the app links out to.
  static const String websiteUrl = 'https://trivcash.com';
  static const String kycUrl = 'https://trivcash.com/dashboard/kyc';

  /// Sent as `device_name` on login so the user can recognise the session.
  static const String deviceName = 'TrivCash Android';

  /// Version of this build, compared against `min_app_version` from /app/config.
  static const String appVersion = '1.0.0';

  static const Duration connectTimeout = Duration(seconds: 15);

  /// The AI planner can take a while, so allow a generous receive timeout.
  static const Duration receiveTimeout = Duration(seconds: 90);
}

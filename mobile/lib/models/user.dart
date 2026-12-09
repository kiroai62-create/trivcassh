import 'json.dart';

class User {
  const User({
    required this.id,
    required this.name,
    this.email,
    this.phone,
    this.avatarUrl,
    this.referralCode,
    this.kycStatus,
    this.emailVerified = false,
    this.phoneVerified = false,
    this.createdAt,
  });

  final int id;
  final String name;
  final String? email;
  final String? phone;
  final String? avatarUrl;
  final String? referralCode;

  /// e.g. `none`, `pending`, `approved`, `rejected`.
  final String? kycStatus;
  final bool emailVerified;
  final bool phoneVerified;
  final DateTime? createdAt;

  bool get isKycApproved => kycStatus == 'approved';

  String get displayName {
    if (name.trim().isNotEmpty) return name.trim();
    return email ?? phone ?? 'Traveller';
  }

  String get initials {
    final parts = displayName.split(RegExp(r'\s+')).where((p) => p.isNotEmpty).toList();
    if (parts.isEmpty) return 'T';
    if (parts.length == 1) return parts.first[0].toUpperCase();
    return (parts.first[0] + parts.last[0]).toUpperCase();
  }

  factory User.fromJson(Json json) => User(
        id: asInt(json['id']),
        name: asString(json['name']),
        email: asStringOrNull(json['email']),
        phone: asStringOrNull(json['phone']),
        avatarUrl: asStringOrNull(json['avatar_url']),
        referralCode: asStringOrNull(json['referral_code']),
        kycStatus: asStringOrNull(json['kyc_status']),
        emailVerified: asBool(json['email_verified']),
        phoneVerified: asBool(json['phone_verified']),
        createdAt: asDate(json['created_at']),
      );
}

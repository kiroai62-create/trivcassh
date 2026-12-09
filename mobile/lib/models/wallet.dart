import 'json.dart';

class Wallet {
  const Wallet({
    this.currency = 'INR',
    this.balance = 0,
    this.pendingBalance = 0,
    this.lifetimeEarned = 0,
    this.lifetimeWithdrawn = 0,
    this.minWithdrawal = 0,
  });

  final String currency;

  /// Withdrawable balance.
  final double balance;
  final double pendingBalance;
  final double lifetimeEarned;
  final double lifetimeWithdrawn;
  final double minWithdrawal;

  bool get canWithdraw => balance > 0 && balance >= minWithdrawal;

  factory Wallet.fromJson(Json json) => Wallet(
        currency: asString(json['currency'], 'INR'),
        balance: asDouble(json['balance']),
        pendingBalance: asDouble(json['pending_balance']),
        lifetimeEarned: asDouble(json['lifetime_earned']),
        lifetimeWithdrawn: asDouble(json['lifetime_withdrawn']),
        minWithdrawal: asDouble(json['min_withdrawal']),
      );
}

class WalletTransaction {
  const WalletTransaction({
    required this.id,
    required this.type,
    required this.direction,
    required this.amount,
    this.currency = 'INR',
    this.balanceAfter,
    this.description,
    this.createdAt,
  });

  final String id;
  final String type;

  /// `credit` or `debit`.
  final String direction;
  final double amount;
  final String currency;
  final double? balanceAfter;
  final String? description;
  final DateTime? createdAt;

  bool get isCredit => direction.toLowerCase() == 'credit' || direction == 'in';

  factory WalletTransaction.fromJson(Json json) => WalletTransaction(
        id: asString(json['id']),
        type: asString(json['type']),
        direction: asString(json['direction'], 'credit'),
        amount: asDouble(json['amount']),
        currency: asString(json['currency'], 'INR'),
        balanceAfter: asDoubleOrNull(json['balance_after']),
        description: asStringOrNull(json['description']),
        createdAt: asDate(json['created_at']),
      );
}

class Cashback {
  const Cashback({
    required this.id,
    required this.providerName,
    required this.amount,
    required this.status,
    this.category,
    this.bookingAmount,
    this.currency = 'INR',
    this.maturesAt,
    this.createdAt,
  });

  final String id;
  final String providerName;
  final String? category;
  final double? bookingAmount;
  final double amount;
  final String currency;
  final String status;
  final DateTime? maturesAt;
  final DateTime? createdAt;

  factory Cashback.fromJson(Json json) => Cashback(
        id: asString(json['id']),
        providerName: asString(json['provider_name'], 'Partner'),
        category: asStringOrNull(json['category']),
        bookingAmount: asDoubleOrNull(json['booking_amount']),
        amount: asDouble(json['amount']),
        currency: asString(json['currency'], 'INR'),
        status: asString(json['status'], 'pending'),
        maturesAt: asDate(json['matures_at']),
        createdAt: asDate(json['created_at']),
      );
}

/// A booking tracked through a partner postback.
class Booking {
  const Booking({
    required this.id,
    required this.providerName,
    required this.status,
    this.category,
    this.title,
    this.amount,
    this.currency = 'INR',
    this.bookedAt,
    this.travelDate,
  });

  final String id;
  final String providerName;
  final String? category;
  final String? title;
  final double? amount;
  final String currency;
  final String status;
  final DateTime? bookedAt;
  final DateTime? travelDate;

  factory Booking.fromJson(Json json) => Booking(
        id: asString(json['id']),
        providerName: asString(json['provider_name'], 'Partner'),
        category: asStringOrNull(json['category']),
        title: asStringOrNull(json['title']),
        amount: asDoubleOrNull(json['amount']),
        currency: asString(json['currency'], 'INR'),
        status: asString(json['status']),
        bookedAt: asDate(json['booked_at']),
        travelDate: asDate(json['travel_date']),
      );
}

class Withdrawal {
  const Withdrawal({
    required this.id,
    required this.amount,
    required this.method,
    required this.status,
    this.currency = 'INR',
    this.createdAt,
  });

  final String id;
  final double amount;
  final String currency;

  /// `upi` | `bank` | `paypal`.
  final String method;
  final String status;
  final DateTime? createdAt;

  factory Withdrawal.fromJson(Json json) => Withdrawal(
        id: asString(json['id']),
        amount: asDouble(json['amount']),
        currency: asString(json['currency'], 'INR'),
        method: asString(json['method']),
        status: asString(json['status'], 'pending'),
        createdAt: asDate(json['created_at']),
      );
}

class Referral {
  const Referral({required this.name, required this.status, this.reward, this.createdAt});

  final String name;
  final String status;
  final double? reward;
  final DateTime? createdAt;

  factory Referral.fromJson(Json json) => Referral(
        name: asString(json['name'], 'Friend'),
        status: asString(json['status']),
        reward: asDoubleOrNull(json['reward']),
        createdAt: asDate(json['created_at']),
      );
}

/// Response of `GET /referrals`.
class ReferralInfo {
  const ReferralInfo({required this.referralCode, this.shareUrl, this.referrals = const []});

  final String referralCode;
  final String? shareUrl;
  final List<Referral> referrals;

  factory ReferralInfo.fromJson(Json json) => ReferralInfo(
        referralCode: asString(json['referral_code']),
        shareUrl: asStringOrNull(json['share_url']),
        referrals: asModelList(json['referrals'], Referral.fromJson),
      );
}

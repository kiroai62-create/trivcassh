import '../core/api_client.dart';
import '../models/paginated.dart';
import '../models/wallet.dart';

class WalletRepository {
  WalletRepository(this._api);

  final ApiClient _api;

  Future<Wallet> wallet() async {
    final res = await _api.get('/wallet');
    return Wallet.fromJson(res.dataMap);
  }

  Future<Paginated<WalletTransaction>> transactions({int page = 1}) async {
    final res = await _api.get('/wallet/transactions', query: {'page': page});
    return Paginated.fromJson(res.data, res.meta, WalletTransaction.fromJson);
  }

  Future<Paginated<Cashback>> cashback({int page = 1}) async {
    final res = await _api.get('/cashback', query: {'page': page});
    return Paginated.fromJson(res.data, res.meta, Cashback.fromJson);
  }

  Future<Paginated<Booking>> bookings({int page = 1}) async {
    final res = await _api.get('/bookings', query: {'page': page});
    return Paginated.fromJson(res.data, res.meta, Booking.fromJson);
  }

  Future<Paginated<Withdrawal>> withdrawals({int page = 1}) async {
    final res = await _api.get('/withdrawals', query: {'page': page});
    return Paginated.fromJson(res.data, res.meta, Withdrawal.fromJson);
  }

  /// [method] is `upi`, `bank` or `paypal`; [payoutDetails] holds
  /// `upi_id`, or `account_name`/`account_number`/`ifsc`, or `paypal_email`.
  Future<Withdrawal> requestWithdrawal({
    required double amount,
    required String method,
    required Map<String, String> payoutDetails,
  }) async {
    final res = await _api.post('/withdrawals', body: {
      'amount': amount,
      'method': method,
      'payout_details': payoutDetails,
    });
    return Withdrawal.fromJson(res.dataMap);
  }

  Future<ReferralInfo> referrals() async {
    final res = await _api.get('/referrals');
    return ReferralInfo.fromJson(res.dataMap);
  }
}

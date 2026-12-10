import '../core/api_client.dart';
import '../models/paginated.dart';
import '../models/support_ticket.dart';

const supportCategories = ['general', 'cashback', 'withdrawal', 'account', 'trip', 'partner'];

class SupportRepository {
  SupportRepository(this._api);

  final ApiClient _api;

  Future<Paginated<SupportTicket>> tickets({int page = 1}) async {
    final res = await _api.get('/support/tickets', query: {'page': page});
    return Paginated.fromJson(res.data, res.meta, SupportTicket.fromJson);
  }

  Future<SupportTicket> ticket(String id) async {
    final res = await _api.get('/support/tickets/$id');
    return SupportTicket.fromJson(res.dataMap);
  }

  Future<SupportTicket> create({
    required String subject,
    required String message,
    String? category,
  }) async {
    final body = <String, dynamic>{'subject': subject, 'message': message};
    if (category != null && category.isNotEmpty) body['category'] = category;
    final res = await _api.post('/support/tickets', body: body);
    return SupportTicket.fromJson(res.dataMap);
  }

  Future<SupportMessage> reply(String id, String message) async {
    final res = await _api.post('/support/tickets/$id/reply', body: {'message': message});
    return SupportMessage.fromJson(res.dataMap);
  }
}

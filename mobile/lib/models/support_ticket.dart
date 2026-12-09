import 'json.dart';

class SupportMessage {
  const SupportMessage({
    required this.id,
    required this.body,
    this.isStaff = false,
    this.authorName,
    this.createdAt,
  });

  final String id;
  final String body;
  final bool isStaff;
  final String? authorName;
  final DateTime? createdAt;

  factory SupportMessage.fromJson(Json json) => SupportMessage(
        id: asString(json['id']),
        // The contract does not fix the field name; accept `body` or `message`.
        body: asString(json['body'] ?? json['message']),
        isStaff: asBool(json['is_staff']),
        authorName: asStringOrNull(json['author_name'] ?? asMap(json['user'])['name']),
        createdAt: asDate(json['created_at']),
      );
}

class SupportTicket {
  const SupportTicket({
    required this.id,
    required this.subject,
    required this.status,
    this.ticketNumber,
    this.category,
    this.priority,
    this.lastReplyAt,
    this.createdAt,
    this.messages = const [],
  });

  final String id;
  final String? ticketNumber;
  final String subject;
  final String? category;
  final String? priority;

  /// `open` | `pending` | `resolved` | `closed`.
  final String status;
  final DateTime? lastReplyAt;
  final DateTime? createdAt;
  final List<SupportMessage> messages;

  bool get isClosed => status == 'closed';

  factory SupportTicket.fromJson(Json json) => SupportTicket(
        id: asString(json['id']),
        ticketNumber: asStringOrNull(json['ticket_number']),
        subject: asString(json['subject']),
        category: asStringOrNull(json['category']),
        priority: asStringOrNull(json['priority']),
        status: asString(json['status'], 'open'),
        lastReplyAt: asDate(json['last_reply_at']),
        createdAt: asDate(json['created_at']),
        messages: asModelList(json['messages'], SupportMessage.fromJson),
      );
}

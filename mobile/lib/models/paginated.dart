import 'json.dart';

/// A page of results with the paginated `meta` block:
/// `{ current_page, last_page, per_page, total }`.
class Paginated<T> {
  const Paginated({
    required this.items,
    this.currentPage = 1,
    this.lastPage = 1,
    this.perPage = 20,
    this.total = 0,
  });

  final List<T> items;
  final int currentPage;
  final int lastPage;
  final int perPage;
  final int total;

  bool get hasMore => currentPage < lastPage;

  factory Paginated.fromJson(
    dynamic data,
    Json meta,
    T Function(Json json) parse,
  ) {
    final items = asModelList(data, parse);
    return Paginated<T>(
      items: items,
      currentPage: asInt(meta['current_page'], 1),
      lastPage: asInt(meta['last_page'], 1),
      perPage: asInt(meta['per_page'], 20),
      total: asInt(meta['total'], items.length),
    );
  }
}

import '../core/api_client.dart';
import '../models/app_config.dart';
import '../models/guide.dart';
import '../models/json.dart';
import '../models/search_result.dart';

class SearchRepository {
  SearchRepository(this._api);

  final ApiClient _api;

  Future<SearchResult> search(SearchParams params) async {
    final res = await _api.get('/search', query: params.toQuery());
    return SearchResult.fromJson(res.dataMap, res.meta);
  }

  Future<List<TravelCategory>> categories() async {
    final res = await _api.get('/categories');
    return asModelList(res.data, TravelCategory.fromJson);
  }

  Future<List<City>> cities(String q) async {
    if (q.trim().length < 2) return const [];
    final res = await _api.get('/cities', query: {'q': q.trim()});
    return asModelList(res.data, City.fromJson);
  }
}

/// Lenient JSON readers. The API may send decimals as strings (Laravel
/// decimal casts) and omit optional keys, so models parse defensively.
typedef Json = Map<String, dynamic>;

String? asStringOrNull(dynamic v) {
  if (v == null) return null;
  final s = v.toString();
  return s.isEmpty ? null : s;
}

String asString(dynamic v, [String fallback = '']) => asStringOrNull(v) ?? fallback;

double? asDoubleOrNull(dynamic v) {
  if (v == null) return null;
  if (v is num) return v.toDouble();
  if (v is String) return double.tryParse(v.trim());
  return null;
}

double asDouble(dynamic v, [double fallback = 0]) => asDoubleOrNull(v) ?? fallback;

int? asIntOrNull(dynamic v) {
  if (v == null) return null;
  if (v is int) return v;
  if (v is num) return v.toInt();
  if (v is String) return int.tryParse(v.trim()) ?? double.tryParse(v.trim())?.toInt();
  return null;
}

int asInt(dynamic v, [int fallback = 0]) => asIntOrNull(v) ?? fallback;

bool asBool(dynamic v, [bool fallback = false]) {
  if (v == null) return fallback;
  if (v is bool) return v;
  if (v is num) return v != 0;
  if (v is String) {
    final s = v.toLowerCase();
    if (s == 'true' || s == '1' || s == 'yes') return true;
    if (s == 'false' || s == '0' || s == 'no') return false;
  }
  return fallback;
}

DateTime? asDate(dynamic v) {
  if (v == null) return null;
  if (v is DateTime) return v;
  return DateTime.tryParse(v.toString());
}

Json asMap(dynamic v) => v is Map ? Map<String, dynamic>.from(v) : <String, dynamic>{};

List<dynamic> asList(dynamic v) => v is List ? v : const [];

List<String> asStringList(dynamic v) =>
    asList(v).where((e) => e != null).map((e) => e.toString()).toList();

/// Parses every map element of [v] with [parse], skipping malformed entries.
List<T> asModelList<T>(dynamic v, T Function(Json json) parse) =>
    asList(v).whereType<Map>().map((e) => parse(Map<String, dynamic>.from(e))).toList();

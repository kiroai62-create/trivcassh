import 'package:flutter/material.dart';

/// Maps a category's server icon hint (Lucide-style names such as `plane`,
/// `train-front`) or its key to a Material icon.
IconData categoryIcon(String? icon, [String? key]) {
  final fromIcon = _categoryIcon(icon);
  if (fromIcon != null || key == null) return fromIcon ?? Icons.travel_explore_rounded;
  return _categoryIcon(key) ?? Icons.travel_explore_rounded;
}

IconData? _categoryIcon(String? keyOrIcon) {
  switch ((keyOrIcon ?? '').toLowerCase()) {
    case 'flight':
    case 'flights':
    case 'plane':
      return Icons.flight_takeoff_rounded;
    case 'hotel':
    case 'hotels':
    case 'stays':
    case 'bed':
      return Icons.hotel_rounded;
    case 'train':
    case 'trains':
    case 'train-front':
      return Icons.train_rounded;
    case 'bus':
    case 'buses':
    case 'bus-front':
      return Icons.directions_bus_rounded;
    case 'cab':
    case 'cabs':
    case 'car':
    case 'taxi':
    case 'car-taxi-front':
    case 'car-front':
      return Icons.local_taxi_rounded;
    case 'holiday':
    case 'holidays':
    case 'packages':
    case 'palmtree':
    case 'tree-palm':
      return Icons.beach_access_rounded;
    case 'activity':
    case 'activities':
    case 'tours':
    case 'ticket':
      return Icons.local_activity_rounded;
    case 'homestay':
    case 'homestays':
      return Icons.cottage_rounded;
    case 'insurance':
      return Icons.health_and_safety_rounded;
    case 'visa':
      return Icons.badge_rounded;
    case 'forex':
      return Icons.currency_exchange_rounded;
    case 'guide':
    case 'guides':
    case 'compass':
      return Icons.tour_rounded;
    case 'rental':
    case 'rentals':
    case 'bike':
      return Icons.two_wheeler_rounded;
    case 'cruise':
      return Icons.directions_boat_rounded;
    case 'transfers':
    case 'luggage':
      return Icons.airport_shuttle_rounded;
    default:
      return null;
  }
}

/// Icon for an itinerary item type.
IconData tripItemIcon(String type) {
  switch (type) {
    case 'stay':
      return Icons.hotel_rounded;
    case 'transport':
      return Icons.directions_transit_rounded;
    case 'food':
      return Icons.restaurant_rounded;
    case 'note':
      return Icons.sticky_note_2_outlined;
    case 'activity':
    default:
      return Icons.local_activity_rounded;
  }
}

Color statusColor(String status) {
  switch (status.toLowerCase()) {
    case 'approved':
    case 'confirmed':
    case 'paid':
    case 'completed':
    case 'booked':
    case 'credited':
    case 'resolved':
    case 'success':
      return const Color(0xFF16A34A);
    case 'rejected':
    case 'declined':
    case 'cancelled':
    case 'failed':
    case 'closed':
      return const Color(0xFFEF4444);
    case 'pending':
    case 'processing':
    case 'tracked':
    case 'open':
    case 'planned':
      return const Color(0xFFFF8A00);
    default:
      return const Color(0xFF64748B);
  }
}

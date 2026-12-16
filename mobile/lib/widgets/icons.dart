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

/// Maps a tool's Lucide-style icon name (from `/tools`) to a Material icon.
/// Falls back to the category icons, then to a kind-based icon.
IconData toolIcon(String? icon, [String? kind]) {
  final name = (icon ?? '').toLowerCase().trim();
  final mapped = _toolIcon(name) ?? _categoryIcon(name);
  if (mapped != null) return mapped;
  switch (kind) {
    case 'calculator':
      return Icons.calculate_rounded;
    case 'data':
      return Icons.fact_check_rounded;
    case 'alerts':
      return Icons.notifications_active_rounded;
    case 'photo':
      return Icons.photo_camera_rounded;
    case 'planner':
      return Icons.auto_awesome;
    case 'organizer':
      return Icons.folder_copy_rounded;
    case 'concierge':
      return Icons.support_agent_rounded;
    case 'packages':
      return Icons.beach_access_rounded;
    case 'search':
      return Icons.search_rounded;
    default:
      return Icons.travel_explore_rounded;
  }
}

IconData? _toolIcon(String name) {
  switch (name) {
    case 'ticket-check':
    case 'ticket-search':
    case 'scan-search':
    case 'scan-line':
      return Icons.confirmation_number_rounded;
    case 'train-track':
    case 'tram-front':
    case 'map-pin-check':
    case 'locate':
    case 'navigation':
      return Icons.share_location_rounded;
    case 'armchair':
    case 'sofa':
    case 'armchair-check':
      return Icons.event_seat_rounded;
    case 'plane-takeoff':
    case 'plane-landing':
      return Icons.flight_rounded;
    case 'radar':
    case 'radio-tower':
    case 'clock':
    case 'timer':
    case 'clock-alert':
      return Icons.schedule_rounded;
    case 'stamp':
    case 'passport':
    case 'book-user':
    case 'id-card':
      return Icons.badge_rounded;
    case 'file-check':
    case 'file-text':
    case 'clipboard-list':
    case 'clipboard-check':
    case 'list-checks':
      return Icons.checklist_rounded;
    case 'shield':
    case 'shield-check':
    case 'shield-plus':
    case 'heart-pulse':
      return Icons.health_and_safety_rounded;
    case 'smartphone':
    case 'sim-card':
    case 'cpu':
      return Icons.sim_card_rounded;
    case 'signal':
    case 'wifi':
    case 'phone':
      return Icons.signal_cellular_alt_rounded;
    case 'arrow-left-right':
    case 'repeat':
    case 'coins':
    case 'banknote':
    case 'currency':
    case 'indian-rupee':
    case 'dollar-sign':
      return Icons.currency_exchange_rounded;
    case 'shuttle':
    case 'van':
      return Icons.airport_shuttle_rounded;
    case 'coffee':
    case 'lamp':
    case 'lounge':
      return Icons.weekend_rounded;
    case 'landmark':
    case 'castle':
    case 'ferris-wheel':
    case 'tickets':
      return Icons.attractions_rounded;
    case 'camera':
    case 'image':
    case 'scan-face':
    case 'user-square':
      return Icons.photo_camera_rounded;
    case 'sparkles':
    case 'wand':
    case 'bot':
      return Icons.auto_awesome;
    case 'calculator':
    case 'wallet':
    case 'piggy-bank':
    case 'receipt':
      return Icons.calculate_rounded;
    case 'bell':
    case 'bell-ring':
    case 'bell-plus':
    case 'trending-down':
      return Icons.notifications_active_rounded;
    case 'briefcase':
    case 'suitcase':
    case 'baggage-claim':
    case 'weight':
      return Icons.work_rounded;
    case 'split':
    case 'users':
    case 'divide':
    case 'hand-coins':
      return Icons.groups_rounded;
    case 'folder':
    case 'folder-open':
    case 'files':
    case 'archive':
      return Icons.folder_copy_rounded;
    case 'alarm-clock':
    case 'alert-triangle':
    case 'triangle-alert':
    case 'plane-off':
      return Icons.warning_amber_rounded;
    case 'backpack':
    case 'shirt':
    case 'package-check':
      return Icons.backpack_rounded;
    case 'map':
    case 'map-pin':
    case 'mountain':
    case 'tent':
      return Icons.explore_rounded;
    case 'headset':
    case 'headphones':
    case 'concierge-bell':
    case 'message-circle':
      return Icons.support_agent_rounded;
    case 'package':
    case 'gift':
      return Icons.card_travel_rounded;
    case 'globe':
    case 'earth':
      return Icons.public_rounded;
    case 'search':
      return Icons.search_rounded;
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

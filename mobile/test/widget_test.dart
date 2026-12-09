// Pure-Dart parsing tests for the API models (no network, no widgets).
import 'package:flutter_test/flutter_test.dart';
import 'package:trivcash/models/app_config.dart';
import 'package:trivcash/models/auth_result.dart';
import 'package:trivcash/models/offer.dart';
import 'package:trivcash/models/paginated.dart';
import 'package:trivcash/models/partner_link.dart';
import 'package:trivcash/models/search_result.dart';
import 'package:trivcash/models/trip.dart';
import 'package:trivcash/models/wallet.dart';

void main() {
  group('AuthResult', () {
    test('parses token and nested user', () {
      final r = AuthResult.fromJson({
        'token': 'abc',
        'token_type': 'Bearer',
        'expires_at': '2030-01-01T00:00:00Z',
        'is_new_user': true,
        'user': {
          'id': 7,
          'name': 'Asha Rao',
          'email': 'asha@example.com',
          'phone': '+919876543210',
          'referral_code': 'ASHA7',
          'kyc_status': 'approved',
          'email_verified': true,
          'phone_verified': false,
        },
      });
      expect(r.token, 'abc');
      expect(r.isNewUser, isTrue);
      expect(r.expiresAt, DateTime.utc(2030));
      expect(r.user.id, 7);
      expect(r.user.initials, 'AR');
      expect(r.user.isKycApproved, isTrue);
    });
  });

  group('Offer / PartnerLink', () {
    test('cashback is only shown when eligible; numeric strings are accepted', () {
      final eligible = Offer.fromJson({
        'provider_slug': 'p1',
        'provider_name': 'Partner One',
        'category': 'hotels',
        'title': 'Sea view room',
        'price': '4599.00',
        'currency': 'INR',
        'cashback': 120,
        'cashback_eligible': true,
        'go_url': 'https://trivcash.com/go/1',
        'images': ['https://img/1.jpg'],
        'attributes': {'stars': 4},
      });
      expect(eligible.price, 4599.0);
      expect(eligible.showCashback, isTrue);
      expect(eligible.attributes['stars'], 4);

      final notEligible = Offer.fromJson({
        'provider_name': 'Partner Two',
        'price': 999,
        'cashback': 50,
        'cashback_eligible': false,
        'go_url': 'https://trivcash.com/go/2',
      });
      expect(notEligible.showCashback, isFalse);

      final link = PartnerLink.fromJson({
        'provider_slug': 'irctc',
        'provider_name': 'IRCTC',
        'category': 'trains',
        'mode': 'link',
        'cashback_eligible': false,
        'go_url': 'https://trivcash.com/go/irctc',
      });
      expect(link.mode, 'link');
      expect(link.cashbackEligible, isFalse);
    });
  });

  group('SearchResult', () {
    test('reads sections and meta disclaimer', () {
      final r = SearchResult.fromJson(
        {
          'offers': [
            {'provider_name': 'A', 'price': 100, 'go_url': 'https://a'},
          ],
          'partners': [
            {'provider_name': 'B', 'go_url': 'https://b', 'cashback_eligible': true, 'cashback_label': 'Up to 5%'},
          ],
          'sponsored': [
            {'id': 3, 'title': 'Resort', 'click_url': 'https://c', 'label': 'Sponsored'},
          ],
        },
        {'count': 1, 'response_ms': 820, 'disclaimer': 'Prices may change.'},
      );
      expect(r.offers, hasLength(1));
      expect(r.partners.single.cashbackLabel, 'Up to 5%');
      expect(r.sponsored.single.label, 'Sponsored');
      expect(r.disclaimer, 'Prices may change.');
      expect(r.responseMs, 820);
    });

    test('SearchParams round-trips through query parameters', () {
      const p = SearchParams(category: 'flights', origin: 'DEL', destination: 'GOI', travellers: 2);
      final back = SearchParams.fromQuery(p.toQuery());
      expect(back, p);
      expect(p.toQuery().containsKey('rooms'), isFalse);
    });
  });

  group('Trip', () {
    final draftJson = {
      'id': null,
      'title': '3 days in Goa',
      'destination': 'Goa',
      'start_date': '2025-12-01',
      'days_count': 3,
      'travellers': 2,
      'budget': '30000',
      'currency': 'INR',
      'source': 'ai',
      'share_url': null,
      'disclaimer': 'AI-generated plan. Costs are estimates.',
      'days': [
        {
          'day': 2,
          'date': '2025-12-02',
          'title': 'North Goa',
          'items': [
            {'id': null, 'day': 2, 'sort_order': 2, 'type': 'food', 'title': 'Lunch', 'est_cost': 800},
            {
              'id': null,
              'day': 2,
              'sort_order': 1,
              'time': '09:00',
              'type': 'activity',
              'title': 'Fort Aguada',
              'booking_status': 'none',
              'options': {
                'offers': [
                  {'provider_name': 'Tours Co', 'price': 1500, 'cashback_eligible': true, 'go_url': 'https://t'},
                ],
                'partners': [],
              },
            },
          ],
        },
        {'day': 1, 'title': 'Arrive', 'items': []},
      ],
      'checklist': [
        {'id': null, 'kind': 'packing', 'title': 'Sunscreen', 'checked': false},
      ],
      'tips': ['Carry cash for shacks'],
      'totals': {'estimated': 24500, 'spent': 0, 'remaining': 30000},
    };

    test('parses a planner draft with sorted days and items', () {
      final t = Trip.fromJson(draftJson);
      expect(t.isDraft, isTrue);
      expect(t.disclaimer, isNotNull);
      expect(t.budget, 30000);
      expect(t.days.map((d) => d.day), [1, 2]);
      final day2 = t.days[1];
      expect(day2.items.first.title, 'Fort Aguada');
      expect(day2.items.first.options!.offers.single.showCashback, isTrue);
      expect(t.totals.estimated, 24500);
      expect(t.tips.single, 'Carry cash for shacks');
    });

    test('toCreateJson keeps days and checklist but drops item ids and options', () {
      final body = Trip.fromJson(draftJson).toCreateJson();
      expect(body['start_date'], '2025-12-01');
      final days = body['days'] as List;
      expect(days, hasLength(2));
      final item = ((days[1] as Map)['items'] as List).first as Map;
      expect(item.containsKey('id'), isFalse);
      expect(item.containsKey('options'), isFalse);
      expect((body['checklist'] as List).single, {'kind': 'packing', 'title': 'Sunscreen', 'checked': false});
    });

    test('isBooked uses booking status or reference', () {
      expect(const TripItem(day: 1, title: 'x', bookingStatus: 'booked').isBooked, isTrue);
      expect(const TripItem(day: 1, title: 'x', bookingRef: 'PNR1').isBooked, isTrue);
      expect(const TripItem(day: 1, title: 'x').isBooked, isFalse);
    });
  });

  group('Wallet & pagination', () {
    test('parses wallet amounts and paginated cashback', () {
      final w = Wallet.fromJson({
        'currency': 'INR',
        'balance': '250.50',
        'pending_balance': 100,
        'lifetime_earned': 900,
        'lifetime_withdrawn': 400,
        'min_withdrawal': 100,
      });
      expect(w.balance, 250.5);
      expect(w.canWithdraw, isTrue);

      final page = Paginated.fromJson(
        [
          {'id': 1, 'provider_name': 'P', 'amount': 20, 'status': 'pending'},
        ],
        {'current_page': 1, 'last_page': 3, 'per_page': 20, 'total': 41},
        Cashback.fromJson,
      );
      expect(page.items.single.id, '1');
      expect(page.hasMore, isTrue);
      expect(page.total, 41);
    });
  });

  group('AppConfig', () {
    test('reads categories, features and links', () {
      final c = AppConfig.fromJson({
        'name': 'TrivCash',
        'currency': 'INR',
        'categories': [
          {'key': 'flights', 'label': 'Flights', 'icon': 'flight'},
          {'key': 'hotels', 'label': 'Hotels', 'icon': 'hotel'},
        ],
        'features': {'planner': true, 'cashback': false, 'phone_otp': false},
        'links': {'partner_apply': 'https://trivcash.com/partners/apply', 'affiliate_disclosure': 'https://x'},
        'min_app_version': '1.0.0',
      });
      expect(c.categories.first.needsOrigin, isTrue);
      expect(c.categoryByKey('hotels')!.needsRooms, isTrue);
      expect(c.features.cashback, isFalse);
      expect(c.features.phoneOtp, isFalse);
      expect(c.features.emailOtp, isTrue);
      expect(c.links.partnerApply, 'https://trivcash.com/partners/apply');
      expect(c.links['affiliate_disclosure'], 'https://x');
    });

    test('compareVersions orders dotted versions numerically', () {
      expect(compareVersions('1.2.10', '1.10.0'), lessThan(0));
      expect(compareVersions('1.0.0', '1.0.0'), 0);
      expect(compareVersions('2.0', '1.9.9'), greaterThan(0));
    });
  });
}

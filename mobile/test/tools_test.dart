// Pure-Dart parsing tests for the free travel tools models (no network, no widgets).
import 'package:flutter_test/flutter_test.dart';
import 'package:trivcash/models/tool.dart';
import 'package:trivcash/screens/tools/tool_form.dart';

void main() {
  group('Tool', () {
    test('parses summary fields, form fields, sources and related tools', () {
      final t = Tool.fromJson({
        'slug': 'pnr-status',
        'name': 'PNR Status Checker',
        'group': 'trains',
        'group_label': 'Trains',
        'icon': 'ticket-check',
        'kind': 'partner',
        'engine': null,
        'search_category': null,
        'summary': 'Check your Indian Railways PNR status.',
        'web_url': 'https://trivcash.com/tools/pnr-status',
        'h1': 'Check PNR status',
        'answer': 'Enter your 10-digit PNR to open the official status page.',
        'how_to': ['Find the PNR on your ticket', 'Enter it below'],
        'faqs': [
          {'q': 'What is a PNR?', 'a': 'A 10-digit booking reference.'},
        ],
        'fields': [
          {
            'key': 'pnr',
            'label': 'PNR number',
            'type': 'text',
            'required': true,
            'placeholder': '1234567890',
            'pattern': r'\d{10}',
            'options': null,
            'min': null,
            'max': null,
          },
          {
            'key': 'class',
            'label': 'Class',
            'type': 'select',
            'required': false,
            'options': [
              {'value': 'SL', 'label': 'Sleeper'},
              {'value': '3A', 'label': 'AC 3 tier'},
            ],
          },
          {'key': 'travellers', 'label': 'Travellers', 'type': 'number', 'min': '1', 'max': 6},
        ],
        'official_sources': [
          {'label': 'Indian Railways', 'url': 'https://www.indianrail.gov.in'},
          {'label': 'Broken', 'url': ''},
        ],
        'disclaimer': 'Status comes from the official site.',
        'related': [
          {'slug': 'live-train-status', 'name': 'Live Train Status', 'kind': 'partner', 'icon': 'train-front'},
        ],
        'live_ready': '1',
      });

      expect(t.slug, 'pnr-status');
      expect(t.kind, ToolKind.partner);
      expect(t.engine, isNull);
      expect(t.title, 'Check PNR status');
      expect(t.howTo, hasLength(2));
      expect(t.faqs.single.q, 'What is a PNR?');
      expect(t.fields, hasLength(3));
      expect(t.fields.first.required, isTrue);
      expect(t.fields[1].isSelect, isTrue);
      expect(t.fields[1].options.last.label, 'AC 3 tier');
      expect(t.fields[2].min, 1);
      expect(t.fields[2].max, 6);
      expect(t.officialSources, hasLength(1), reason: 'sources without a URL are dropped');
      expect(t.related.single.slug, 'live-train-status');
      expect(t.liveReady, isTrue);
    });

    test('missing keys fall back to safe defaults', () {
      final t = Tool.fromJson({'slug': 'visa-checker', 'kind': 'DATA'});
      expect(t.name, 'Visa Checker');
      expect(t.kind, 'data');
      expect(t.fields, isEmpty);
      expect(t.liveReady, isFalse);
      expect(t.title, 'Visa Checker');
    });

    test('catalog reads meta groups and adds groups missing from meta', () {
      final c = ToolsCatalog.fromJson(
        [
          {'slug': 'a', 'name': 'A', 'group': 'trains', 'kind': 'partner'},
          {'slug': 'b', 'name': 'B', 'group': 'money', 'group_label': 'Money', 'kind': 'calculator', 'engine': 'currency'},
        ],
        {
          'groups': [
            {'key': 'trains', 'label': 'Trains', 'icon': 'train-front'},
          ],
        },
      );
      expect(c.tools, hasLength(2));
      expect(c.bySlug('b')!.engine, 'currency');
      expect(c.effectiveGroups.map((g) => g.label), ['Trains', 'Money']);
    });

    test('field validation follows required, pattern and min/max', () {
      const pnr = ToolField(key: 'pnr', label: 'PNR', required: true, pattern: r'\d{10}');
      expect(validateToolField(pnr, ''), 'Required');
      expect(validateToolField(pnr, '12345'), isNotNull);
      expect(validateToolField(pnr, '1234567890'), isNull);

      const n = ToolField(key: 'n', label: 'N', type: 'number', min: 1, max: 5);
      expect(validateToolField(n, ''), isNull);
      expect(validateToolField(n, 'x'), 'Enter a number');
      expect(validateToolField(n, '0'), isNotNull);
      expect(validateToolField(n, '3'), isNull);

      final vars = toolVars([n, pnr], {'n': '3', 'pnr': ' 1234567890 ', 'empty': ' '});
      expect(vars, {'n': 3, 'pnr': '1234567890'});
    });

    test('search tool values map to search params', () {
      final p = toolSearchParams('hotels', {'city': 'Goa', 'check_in': '2026-01-10', 'guests': '2', 'rooms': '1'});
      expect(p.category, 'hotels');
      expect(p.destination, 'Goa');
      expect(p.departDate, '2026-01-10');
      expect(p.travellers, 2);
      expect(p.rooms, 1);
    });
  });

  group('SplitResult', () {
    test('parses members, settlements and string amounts', () {
      final r = SplitResult.fromJson({
        'currency': 'INR',
        'members': [
          {'name': 'Asha', 'paid': '3000.00', 'owed': 1000, 'net': 2000},
          {'name': 'Ravi', 'paid': 0, 'owed': '1000.00', 'net': -1000},
          {'name': 'Meera', 'paid': 0, 'owed': 1000, 'net': '-1000'},
        ],
        'settlements': [
          {'from': 'Ravi', 'to': 'Asha', 'amount': 1000},
          {'from': 'Meera', 'to': 'Asha', 'amount': '1000.00'},
        ],
        'total': '3000',
      });
      expect(r.currency, 'INR');
      expect(r.total, 3000);
      expect(r.members.first.paid, 3000);
      expect(r.members[1].net, -1000);
      expect(r.members[2].net, -1000);
      expect(r.settlements, hasLength(2));
      expect(r.settlements.last.amount, 1000);
      expect(r.settlements.first.from, 'Ravi');
    });

    test('expense body uses API keys', () {
      const e = SplitExpense(title: 'Dinner', amount: 1200.5, paidBy: 'Asha', splitBetween: ['Asha', 'Ravi']);
      expect(e.toJson(), {
        'title': 'Dinner',
        'amount': 1200.5,
        'paid_by': 'Asha',
        'split_between': ['Asha', 'Ravi'],
      });
    });
  });

  group('HomeFares', () {
    test('parses routes with offers and inverts INR-based fx rates', () {
      final f = HomeFares.fromJson({
        'routes': [
          {
            'origin': 'DEL',
            'destination': 'BOM',
            'label': 'Delhi → Mumbai',
            'offers': [
              {
                'provider_name': 'Air Partner',
                'category': 'flights',
                'title': 'DEL → BOM',
                'price': '4520',
                'currency': 'INR',
                'go_url': 'https://trivcash.com/go/x',
                'attributes': {'price_type': 'cached'},
              },
              {
                'provider_name': 'Live Air',
                'price': 4999,
                'go_url': 'https://trivcash.com/go/y',
              },
            ],
          },
          {'origin': 'BLR', 'destination': 'GOI', 'label': 'Bengaluru → Goa', 'offers': []},
        ],
        'fx': {
          'base': 'INR',
          'date': '2026-01-05',
          'source': 'ECB',
          'rates': {'USD': 0.0125, 'EUR': '0.0115', 'GBP': 0, 'THB': 0.4},
        },
      });

      expect(f.routes, hasLength(2));
      expect(f.routesWithOffers, hasLength(1));
      final offers = f.routesWithOffers.single.offers;
      expect(offers.first.price, 4520);
      expect(isCachedFare(offers.first), isTrue);
      expect(isCachedFare(offers.last), isFalse);

      final fx = f.fx!;
      expect(fx.base, 'INR');
      expect(fx.source, 'ECB');
      expect(fx.baseFor('USD'), closeTo(80, 1e-9));
      expect(fx.baseFor('eur'), closeTo(86.9565, 1e-3));
      expect(fx.baseFor('GBP'), isNull, reason: 'zero rates cannot be inverted');
      expect(fx.baseFor('AED'), isNull);
    });

    test('missing fx and routes are tolerated', () {
      final f = HomeFares.fromJson({});
      expect(f.routes, isEmpty);
      expect(f.fx, isNull);
    });
  });
}

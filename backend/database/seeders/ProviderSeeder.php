<?php

namespace Database\Seeders;

use App\Models\AffiliateNetwork;
use App\Models\CashbackRule;
use App\Models\Provider;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Seeds the partner directory shown in every search.
 *
 * Every provider starts in "link" mode with cashback OFF: users see the partner and
 * a pre-filled link to its own site, with "No cashback on this option". An admin then
 * upgrades each partner in Admin → Providers:
 *   - "affiliate": paste the affiliate tracking template (EarnKaro / Travelpayouts /
 *     Cuelinks / direct program) and tick "cashback eligible" ONLY after confirming
 *     sub-id tracking works and the program allows cashback/incentive traffic;
 *   - "api": add the official API base URL + key for live prices.
 *
 * Search URL templates are only seeded where the public URL format is well known.
 * Verify them with a real search after deployment; partners change URLs.
 */
class ProviderSeeder extends Seeder
{
    public function run(): void
    {
        $networks = [];
        foreach (['travelpayouts' => 'Travelpayouts', 'earnkaro' => 'EarnKaro', 'cuelinks' => 'Cuelinks', 'impact' => 'Impact', 'cj' => 'CJ Affiliate'] as $slug => $name) {
            $networks[$slug] = AffiliateNetwork::firstOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'postback_secret' => Str::random(40), 'is_active' => true]
            )->id;
        }

        $booking = 'https://www.booking.com/searchresults.html?ss={city}&checkin={checkin}&checkout={checkout}&group_adults={adults}&no_rooms={rooms}';
        $agoda = 'https://www.agoda.com/search?textToSearch={city}&checkIn={checkin}&checkOut={checkout}&rooms={rooms}&adults={adults}';

        $providers = [
            // name, slug, categories, website, templates, priority, commission % (edit to your real rates)
            ['Booking.com', 'booking-com', ['hotels'], 'https://www.booking.com/', ['hotels' => $booking], 10, 4.0],
            ['Agoda', 'agoda', ['hotels'], 'https://www.agoda.com/', ['hotels' => $agoda], 12, 4.0],
            ['MakeMyTrip', 'makemytrip', ['hotels', 'flights', 'trains', 'buses', 'packages', 'cabs'], 'https://www.makemytrip.com/', [], 15, 3.0],
            ['Goibibo', 'goibibo', ['hotels', 'flights', 'trains', 'buses'], 'https://www.goibibo.com/', [], 20, 3.0],
            ['Cleartrip', 'cleartrip', ['hotels', 'flights', 'trains'], 'https://www.cleartrip.com/', [], 22, 2.0],
            ['ixigo', 'ixigo', ['flights', 'trains', 'buses', 'hotels'], 'https://www.ixigo.com/', [], 24, 2.0],
            ['EaseMyTrip', 'easemytrip', ['flights', 'hotels', 'buses', 'packages'], 'https://www.easemytrip.com/', [], 26, 2.0],
            ['Yatra', 'yatra', ['flights', 'hotels', 'packages'], 'https://www.yatra.com/', [], 28, 2.0],
            ['Expedia', 'expedia', ['hotels', 'flights', 'packages'], 'https://www.expedia.co.in/', [], 30, 3.0],
            ['Trip.com', 'trip-com', ['hotels', 'flights', 'trains'], 'https://in.trip.com/', [], 32, 3.0],
            ['IRCTC', 'irctc', ['trains'], 'https://www.irctc.co.in/', [], 35, 0.0],
            ['redBus', 'redbus', ['buses', 'trains'], 'https://www.redbus.in/', [], 36, 2.0],
            ['Uber', 'uber', ['cabs', 'transfers'], 'https://m.uber.com/', [], 40, 0.0],
            ['Ola', 'ola', ['cabs'], 'https://www.olacabs.com/', [], 42, 0.0],
            ['Rapido', 'rapido', ['cabs'], 'https://www.rapido.bike/', [], 44, 0.0],
            ['Klook', 'klook', ['activities', 'transfers'], 'https://www.klook.com/en-IN/', [], 50, 3.0],
            ['GetYourGuide', 'getyourguide', ['activities', 'guides'], 'https://www.getyourguide.com/', [], 52, 4.0],
            ['Tripadvisor', 'tripadvisor', ['activities', 'guides', 'hotels'], 'https://www.tripadvisor.in/', [], 60, 2.0],

            // ---- Partners for the free tools (link mode; verify templates after deploy) ----
            ['Aviasales (Travelpayouts)', 'aviasales', ['flights'], 'https://www.aviasales.com/', [], 18, 1.0],
            ['ConfirmTkt', 'confirmtkt', ['trains', 'tool_pnr', 'tool_train_status', 'tool_train_availability'], 'https://www.confirmtkt.com/',
                ['tool_pnr' => 'https://www.confirmtkt.com/pnr-status/{pnr}', 'tool_train_status' => 'https://www.confirmtkt.com/train-running-status/{train}'], 37, 0.0],
            ['RailYatri', 'railyatri', ['trains', 'tool_pnr', 'tool_train_status', 'tool_train_availability'], 'https://www.railyatri.in/',
                ['tool_pnr' => 'https://www.railyatri.in/pnr-status/{pnr}', 'tool_train_status' => 'https://www.railyatri.in/live-train-status/{train}'], 38, 0.0],
            ['Indian Railways (official)', 'indianrail', ['tool_pnr'], 'https://www.indianrail.gov.in/enquiry/PNR/PnrEnquiry.html?locale=en', [], 5, 0.0],
            ['NTES (official)', 'ntes', ['tool_train_status'], 'https://enquiry.indianrail.gov.in/mntes/', [], 5, 0.0],
            ['FlightAware', 'flightaware', ['tool_flight_status', 'tool_flight_alerts'], 'https://www.flightaware.com/',
                ['tool_flight_status' => 'https://www.flightaware.com/live/flight/{flight}'], 10, 0.0],
            ['Flightradar24', 'flightradar24', ['tool_flight_status'], 'https://www.flightradar24.com/',
                ['tool_flight_status' => 'https://www.flightradar24.com/data/flights/{flight}'], 12, 0.0],
            ['Skyscanner', 'skyscanner', ['flights', 'tool_price_alerts'], 'https://www.skyscanner.co.in/', [], 34, 0.0],
            ['Google Flights', 'google-flights', ['tool_price_alerts', 'tool_flight_alerts'], 'https://www.google.com/travel/flights', [], 36, 0.0],
            ['Policybazaar', 'policybazaar', ['tool_insurance'], 'https://www.policybazaar.com/travel-insurance/', [], 10, 0.0],
            ['ACKO', 'acko', ['tool_insurance'], 'https://www.acko.com/travel-insurance/', [], 12, 0.0],
            ['Tata AIG', 'tata-aig', ['tool_insurance'], 'https://www.tataaig.com/travel-insurance', [], 14, 0.0],
            ['ICICI Lombard', 'icici-lombard', ['tool_insurance'], 'https://www.icicilombard.com/travel-insurance', [], 16, 0.0],
            ['Digit Insurance', 'digit', ['tool_insurance'], 'https://www.godigit.com/travel-insurance', [], 18, 0.0],
            ['Airalo', 'airalo', ['tool_esim'], 'https://www.airalo.com/', [], 10, 0.0],
            ['Holafly', 'holafly', ['tool_esim'], 'https://esim.holafly.com/', [], 12, 0.0],
            ['Matrix', 'matrix', ['tool_esim'], 'https://matrix.in/', [], 14, 0.0],
            ['Priority Pass', 'priority-pass', ['tool_lounges'], 'https://www.prioritypass.com/', [], 10, 0.0],
            ['DreamFolks', 'dreamfolks', ['tool_lounges'], 'https://www.dreamfolks.in/', [], 12, 0.0],
            ['Airtel', 'airtel', ['tool_roaming'], 'https://www.airtel.in/', [], 10, 0.0],
            ['Jio', 'jio', ['tool_roaming'], 'https://www.jio.com/', [], 12, 0.0],
            ['Vi', 'vi', ['tool_roaming'], 'https://www.myvi.in/', [], 14, 0.0],
            ['Air India', 'air-india', ['tool_baggage'], 'https://www.airindia.com/in/en/travel-information/baggage-guidelines/baggage-calculator.html', [], 10, 0.0],
            ['IndiGo', 'indigo', ['tool_baggage'], 'https://www.goindigo.in/', [], 12, 0.0],
            ['Akasa Air', 'akasa-air', ['tool_baggage'], 'https://www.akasaair.com/', [], 14, 0.0],
            ['SpiceJet', 'spicejet', ['tool_baggage'], 'https://www.spicejet.com/', [], 16, 0.0],
            ['Air India Express', 'air-india-express', ['tool_baggage'], 'https://www.airindiaexpress.com/', [], 18, 0.0],
            ['Viator', 'viator', ['activities', 'tool_experiences'], 'https://www.viator.com/',
                ['tool_experiences' => 'https://www.viator.com/searchResults/all?text={city}'], 54, 4.0],
            ['Tiqets', 'tiqets', ['activities'], 'https://www.tiqets.com/', [], 56, 4.0],
            ['Thomas Cook India', 'thomas-cook', ['packages'], 'https://www.thomascook.in/', [], 40, 0.0],
            ['SOTC', 'sotc', ['packages'], 'https://www.sotc.in/', [], 42, 0.0],
            ['Veena World', 'veena-world', ['packages'], 'https://www.veenaworld.com/', [], 44, 0.0],
            ['Pickyourtrail', 'pickyourtrail', ['packages'], 'https://pickyourtrail.com/', [], 46, 0.0],
            ['GetTransfer', 'gettransfer', ['transfers'], 'https://gettransfer.com/', [], 30, 0.0],
            ['Welcome Pickups', 'welcome-pickups', ['transfers'], 'https://www.welcomepickups.com/', [], 32, 0.0],
        ];

        // Existing partners that also serve tool categories.
        $toolExtras = [
            'irctc' => ['tool_train_availability'],
            'ixigo' => ['tool_pnr', 'tool_train_status', 'tool_train_availability'],
            'klook' => ['tool_experiences'],
            'getyourguide' => ['tool_experiences'],
            'tripadvisor' => ['tool_experiences'],
        ];
        $extraTemplates = ['getyourguide' => ['tool_experiences' => 'https://www.getyourguide.com/s/?q={city}']];

        foreach ($providers as [$name, $slug, $cats, $website, $templates, $priority, $commission]) {
            $existing = Provider::withTrashed()->where('slug', $slug)->first();
            $cats = array_values(array_unique(array_merge($cats, $toolExtras[$slug] ?? [])));
            $templates = $templates + ($extraTemplates[$slug] ?? []);
            if ($existing) {
                // Re-seeding must never undo an admin's affiliate/cashback/API setup:
                // only add missing tool categories / templates.
                $newToolCats = array_filter($cats, fn ($c) => str_starts_with($c, 'tool_'));
                $existing->fill([
                    'website_url' => $existing->website_url ?: $website,
                    'categories' => array_values(array_unique(array_merge($existing->categories ?? [], $newToolCats))),
                    'search_url_templates' => ($existing->search_url_templates ?? []) + $templates ?: null,
                ])->save();

                continue;
            }

            $provider = Provider::create([
                'name' => $name,
                'slug' => $slug,
                'adapter' => match ($slug) {
                    'booking-com' => 'booking_com',
                    'makemytrip' => 'makemytrip',
                    'aviasales' => 'travelpayouts_flights',
                    default => 'generic_rest',
                },
                'link_mode' => 'link',
                'cashback_eligible' => false,
                'categories' => $cats,
                'is_active' => true,
                'priority' => $priority,
                'commission_percent' => $commission,
                'website_url' => $website,
                'search_url_templates' => $templates ?: null,
                'logo_url' => null,
                'tracking_template' => null,
                'affiliate_network_id' => null,
            ]);

            foreach (['production', 'sandbox'] as $env) {
                $provider->configurations()->firstOrCreate(
                    ['environment' => $env],
                    ['config' => [
                        'demo_mode' => $slug !== 'aviasales',
                        // Aviasales: paste the Travelpayouts API token + marker in Admin → Providers and set mode "api".
                        'base_url' => $slug === 'aviasales' ? 'https://api.travelpayouts.com' : null,
                        'api_key' => null, 'secret_key' => null, 'affiliate_id' => null,
                        'search_path' => '/search', 'host' => parse_url($website, PHP_URL_HOST),
                    ], 'is_active' => true]
                );
            }
        }

        // --- Cashback rules (most specific wins; never exceeds earned commission) ---
        CashbackRule::firstOrCreate(
            ['name' => 'Global default'],
            ['provider_id' => null, 'category' => null, 'type' => 'percentage', 'value' => 40, 'priority' => 1000, 'is_active' => true]
        );
        CashbackRule::firstOrCreate(
            ['name' => 'Hotels boost'],
            ['provider_id' => null, 'category' => 'hotels', 'type' => 'percentage', 'value' => 50, 'priority' => 500, 'is_active' => true]
        );
        // The old flat ₹250 MMT flights rule paid out more than the commission on cheap fares.
        CashbackRule::where('name', 'MMT flights flat')->delete();
    }
}

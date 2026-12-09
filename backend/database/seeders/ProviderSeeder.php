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
        ];

        foreach ($providers as [$name, $slug, $cats, $website, $templates, $priority, $commission]) {
            $existing = Provider::withTrashed()->where('slug', $slug)->first();
            if ($existing) {
                // Re-seeding must never undo an admin's affiliate/cashback/API setup.
                $existing->fill([
                    'website_url' => $existing->website_url ?: $website,
                    'search_url_templates' => $existing->search_url_templates ?: ($templates ?: null),
                ])->save();

                continue;
            }

            $provider = Provider::create([
                'name' => $name,
                'slug' => $slug,
                'adapter' => $slug === 'booking-com' ? 'booking_com' : ($slug === 'makemytrip' ? 'makemytrip' : 'generic_rest'),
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
                    ['config' => ['demo_mode' => true, 'base_url' => null, 'api_key' => null, 'secret_key' => null, 'search_path' => '/search', 'host' => parse_url($website, PHP_URL_HOST)], 'is_active' => true]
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

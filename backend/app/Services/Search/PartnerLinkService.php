<?php

namespace App\Services\Search;

use App\DTO\SearchQuery;
use App\Models\CashbackRule;
use App\Models\Provider;
use App\Services\Cashback\CashbackRuleResolver;
use App\Services\Providers\ProviderManager;
use Illuminate\Support\Facades\URL;

/**
 * Builds "check the price on the partner site" entries for every active provider
 * of a category that has no live price for this search. The link pre-fills the
 * user's city/dates/travellers using the provider's admin-defined URL template and
 * goes through the signed /go route so clicks are tracked (and cashback can be
 * attributed when the provider is cashback-eligible).
 *
 * Template placeholders: {origin} {destination} {city} {checkin} {checkout} {date}
 * {return_date} {travellers} {adults} {rooms}. Values are URL-encoded.
 */
class PartnerLinkService
{
    public function __construct(
        private readonly ProviderManager $providers,
        private readonly CashbackRuleResolver $rules,
    ) {}

    /**
     * @param  array<int,string>  $exceptSlugs  providers that already returned live offers
     * @return array<int, array>
     */
    public function linksFor(SearchQuery $query, array $exceptSlugs = []): array
    {
        $links = [];
        foreach ($this->providers->activeFor($query->category) as $provider) {
            if (in_array($provider->slug, $exceptSlugs, true)) {
                continue;
            }
            $target = $this->targetUrl($provider, $query);
            if (! $target) {
                continue;
            }
            $eligible = $provider->offersCashback();

            $links[] = [
                'provider_slug' => $provider->slug,
                'provider_name' => $provider->name,
                'logo_url' => $provider->logo_url,
                'category' => $query->category,
                'mode' => $provider->link_mode === 'link' ? 'link' : 'affiliate',
                'cashback_eligible' => $eligible,
                'cashback_label' => $eligible ? $this->cashbackLabel($provider, $query->category) : null,
                'note' => $eligible
                    ? ($provider->cashback_note ?: 'Book through this link to track cashback.')
                    : 'No cashback on this option.',
                'go_url' => URL::signedRoute('go', [
                    'provider' => $provider->slug,
                    'category' => $query->category,
                    'link' => 1,
                    'url' => $target,
                ]),
            ];
        }

        // Cashback-eligible partners first, then admin priority (already ordered).
        usort($links, fn ($a, $b) => (int) $b['cashback_eligible'] <=> (int) $a['cashback_eligible']);

        return $links;
    }

    /**
     * Links for a tool partner category with arbitrary form values ({pnr}, {train},
     * {flight}, {country}, {date}...). Same eligibility and tracking rules as search.
     *
     * @return array<int, array>
     */
    public function linksForVars(string $category, array $vars): array
    {
        $links = [];
        foreach ($this->providers->activeFor($category) as $provider) {
            $target = $this->fill($provider->searchTemplateFor($category), $vars) ?: ($provider->website_url ?: null);
            if (! $target) {
                continue;
            }
            $eligible = $provider->offersCashback();
            $links[] = [
                'provider_slug' => $provider->slug,
                'provider_name' => $provider->name,
                'logo_url' => $provider->logo_url,
                'category' => $category,
                'mode' => $provider->link_mode === 'link' ? 'link' : 'affiliate',
                'cashback_eligible' => $eligible,
                'cashback_label' => $eligible ? $this->cashbackLabel($provider, $category) : null,
                'note' => $eligible ? ($provider->cashback_note ?: 'Book through this link to track cashback.') : 'No cashback on this option.',
                'go_url' => URL::signedRoute('go', ['provider' => $provider->slug, 'category' => $category, 'link' => 1, 'url' => $target]),
            ];
        }
        usort($links, fn ($a, $b) => (int) $b['cashback_eligible'] <=> (int) $a['cashback_eligible']);

        return $links;
    }

    /** Fill a URL template; returns null if the result is not a valid https URL or a required value is missing. */
    private function fill(?string $template, array $vars): ?string
    {
        if (! $template) {
            return null;
        }
        $map = [];
        foreach ($vars as $k => $v) {
            if (is_scalar($v)) {
                $map['{'.$k.'}'] = rawurlencode(trim((string) $v));
            }
        }
        $url = strtr($template, $map);
        // Unfilled placeholders mean the template needs a value the user did not give.
        if (preg_match('/\{[a-z_]+\}/', $url)) {
            return null;
        }

        return filter_var($url, FILTER_VALIDATE_URL) && str_starts_with($url, 'https://') ? $url : null;
    }

    public function targetUrl(Provider $provider, SearchQuery $query): ?string
    {
        $template = $provider->searchTemplateFor($query->category);
        if (! $template) {
            return $provider->website_url ?: null;
        }

        $vars = [
            '{origin}' => $query->origin,
            '{destination}' => $query->destination,
            '{city}' => $query->destination,
            '{checkin}' => $query->departDate,
            '{checkout}' => $query->returnDate,
            '{date}' => $query->departDate,
            '{return_date}' => $query->returnDate,
            '{travellers}' => (string) $query->travellers,
            '{adults}' => (string) $query->travellers,
            '{rooms}' => (string) $query->rooms,
        ];
        $url = strtr($template, array_map(fn ($v) => rawurlencode((string) ($v ?? '')), $vars));

        return filter_var($url, FILTER_VALIDATE_URL) && str_starts_with($url, 'https://') ? $url : ($provider->website_url ?: null);
    }

    /** Human label such as "Up to 2.4% cashback" or "₹150 cashback" (estimate). */
    public function cashbackLabel(Provider $provider, string $category): ?string
    {
        $rule = $this->rules->resolve($provider->id, $category, 10000);
        $commission = (float) $provider->commission_percent;

        if ($rule && $rule->type === CashbackRule::FIXED) {
            return '₹'.number_format((float) $rule->value).' cashback (est.)';
        }
        $share = $rule ? (float) $rule->value : (float) config('tripcash.cashback.default_share_percent', 40);
        $pct = round($commission * $share / 100, 1);

        return $pct > 0 ? "Up to {$pct}% cashback (est.)" : null;
    }
}

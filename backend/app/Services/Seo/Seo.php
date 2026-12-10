<?php

namespace App\Services\Seo;

use App\Models\Setting;

/**
 * Per-request SEO/AEO/GEO state. Controllers call set*() and the layout renders
 * title, description, canonical, robots, Open Graph/Twitter and JSON-LD.
 */
class Seo
{
    private ?string $title = null;

    private ?string $description = null;

    private ?string $canonical = null;

    private ?string $image = null;

    private string $type = 'website';

    private bool $noindex = false;

    /** @var array<int, array> */
    private array $schemas = [];

    /** @var array<int, array{name:string,url:string}> */
    private array $breadcrumbs = [];

    public function title(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function description(?string $description): static
    {
        $this->description = $description ? mb_substr(trim(strip_tags($description)), 0, 300) : null;

        return $this;
    }

    public function canonical(?string $url): static
    {
        $this->canonical = $url;

        return $this;
    }

    public function image(?string $url): static
    {
        $this->image = $url;

        return $this;
    }

    public function type(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function noindex(bool $noindex = true): static
    {
        $this->noindex = $noindex;

        return $this;
    }

    public function schema(array $schema): static
    {
        $this->schemas[] = $schema;

        return $this;
    }

    public function breadcrumb(string $name, string $url): static
    {
        $this->breadcrumbs[] = ['name' => $name, 'url' => $url];

        return $this;
    }

    /** FAQPage JSON-LD from [{q, a}]. */
    public function faq(array $faqs): static
    {
        $faqs = array_values(array_filter($faqs, fn ($f) => filled($f['q'] ?? null) && filled($f['a'] ?? null)));
        if ($faqs) {
            $this->schema([
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => array_map(fn ($f) => [
                    '@type' => 'Question',
                    'name' => strip_tags((string) $f['q']),
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => strip_tags((string) $f['a'])],
                ], $faqs),
            ]);
        }

        return $this;
    }

    public function siteName(): string
    {
        return (string) (Setting::get('site.name') ?: config('app.name', 'TrivCash'));
    }

    public function resolvedTitle(): string
    {
        $site = $this->siteName();
        if (! $this->title) {
            return $site.' — Compare travel, plan trips free, earn cashback';
        }

        return str_contains($this->title, $site) ? $this->title : $this->title.' | '.$site;
    }

    public function resolvedDescription(): string
    {
        return $this->description
            ?: (string) Setting::get('seo.meta_description', 'Compare hotels, flights, trains, buses and cabs across trusted travel sites, plan your trip free with AI, and earn cashback on eligible bookings.');
    }

    public function resolvedCanonical(): string
    {
        if ($this->canonical) {
            return $this->canonical;
        }
        // Canonical never carries tracking/utm parameters.
        return url()->current();
    }

    public function resolvedImage(): string
    {
        return $this->image ?: asset('icons/icon-512.png');
    }

    public function isNoindex(): bool
    {
        return $this->noindex || ! app()->environment('production') && (bool) config('tripcash.seo.noindex_non_production', true);
    }

    public function ogType(): string
    {
        return $this->type;
    }

    /** @return array<int, array> all JSON-LD blocks including site-wide ones */
    public function allSchemas(): array
    {
        $base = rtrim(config('app.url'), '/');
        $site = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'Organization',
                '@id' => $base.'/#organization',
                'name' => $this->siteName(),
                'url' => $base.'/',
                'logo' => asset('icons/icon-512.png'),
                'email' => (string) (Setting::get('site.support_email') ?: 'support@trivcash.com'),
                'sameAs' => array_values(array_filter(array_map('trim', explode(',', (string) Setting::get('seo.same_as', ''))))),
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                '@id' => $base.'/#website',
                'name' => $this->siteName(),
                'url' => $base.'/',
                'inLanguage' => 'en-IN',
                'publisher' => ['@id' => $base.'/#organization'],
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => ['@type' => 'EntryPoint', 'urlTemplate' => $base.'/search?category=hotels&destination={search_term_string}'],
                    'query-input' => 'required name=search_term_string',
                ],
            ],
        ];

        if ($this->breadcrumbs) {
            $items = [['name' => 'Home', 'url' => $base.'/'], ...$this->breadcrumbs];
            $site[] = [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => array_map(fn ($b, $i) => [
                    '@type' => 'ListItem', 'position' => $i + 1, 'name' => $b['name'], 'item' => $b['url'],
                ], $items, array_keys($items)),
            ];
        }

        return [...$site, ...$this->schemas];
    }
}

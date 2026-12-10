<?php

namespace App\Http\Controllers;

use App\DTO\SearchQuery;
use App\Models\SeoPage;
use App\Services\Search\PartnerLinkService;
use App\Services\Seo\Seo;
use App\Services\Sponsor\SponsoredListingService;
use Illuminate\Contracts\View\View;

class GuideController extends Controller
{
    public function index(Seo $seo): View
    {
        $seo->title('Travel guides, budgets & trip plans for India')
            ->description('Practical travel guides with budgets, best time to visit, where to stay and how to get around — written for Indian travellers.')
            ->breadcrumb('Guides', route('guides.index'));

        return view('guides.index', [
            'guides' => SeoPage::published()->where('noindex', false)->latest('published_at')->paginate(18),
        ]);
    }

    public function show(SeoPage $page, Seo $seo, PartnerLinkService $partners, SponsoredListingService $sponsored): View
    {
        abort_unless($page->status === 'published' && $page->published_at && $page->published_at->isPast(), 404);

        $seo->title($page->title)
            ->description($page->meta_description)
            ->canonical(route('guides.show', $page->slug))
            ->image($page->image_url)
            ->type('article')
            ->noindex($page->noindex)
            ->breadcrumb('Guides', route('guides.index'))
            ->breadcrumb($page->h1, route('guides.show', $page->slug))
            ->faq($page->faqList())
            ->schema([
                '@context' => 'https://schema.org',
                '@type' => 'Article',
                'headline' => $page->h1,
                'description' => $page->meta_description,
                'image' => $page->image_url ? [$page->image_url] : null,
                'datePublished' => $page->published_at?->toAtomString(),
                'dateModified' => $page->updated_at?->toAtomString(),
                'author' => ['@type' => $page->author_name ? 'Person' : 'Organization', 'name' => $page->author_name ?: config('tripcash.brand')],
                'publisher' => ['@id' => rtrim(config('app.url'), '/').'/#organization'],
                'mainEntityOfPage' => route('guides.show', $page->slug),
            ]);

        $links = [];
        if ($page->category && ($page->destination || $page->city)) {
            $links = array_slice($partners->linksFor(SearchQuery::fromArray([
                'category' => $page->category,
                'destination' => $page->destination ?: $page->city,
                'origin' => $page->origin,
            ])), 0, 6);
        }

        return view('guides.show', [
            'page' => $page,
            'partners' => $links,
            'sponsored' => $sponsored->for('guides', $page->category, $page->city ?: $page->destination, 2),
            'related' => SeoPage::published()->where('id', '!=', $page->id)
                ->when($page->city, fn ($q) => $q->where('city', $page->city))
                ->latest('published_at')->limit(4)->get(['slug', 'h1', 'answer']),
        ]);
    }
}

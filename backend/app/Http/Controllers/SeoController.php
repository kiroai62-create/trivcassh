<?php

namespace App\Http\Controllers;

use App\Models\LegalPage;
use App\Models\SeoPage;
use App\Models\Setting;
use App\Models\Trip;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * Technical SEO + GEO endpoints: XML sitemap, robots.txt (explicitly welcoming
 * AI search crawlers), llms.txt / llms-full.txt (plain-language site summary for
 * LLMs; an emerging convention, not a standard).
 */
class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $xml = Cache::remember('seo:sitemap', 3600, function () {
            $urls = [];
            $add = function (string $loc, ?string $lastmod = null, string $freq = 'weekly', string $priority = '0.6') use (&$urls) {
                $urls[] = compact('loc', 'lastmod', 'freq', 'priority');
            };

            $add(route('home'), null, 'daily', '1.0');
            $add(route('planner'), null, 'weekly', '0.9');
            $add(route('tools.index'), null, 'weekly', '0.9');
            foreach (array_keys(config('tools.tools', [])) as $toolSlug) {
                $add(route('tools.show', $toolSlug), null, 'monthly', '0.8');
            }
            $add(route('guides.index'), null, 'daily', '0.8');
            $add(route('destinations'), null, 'weekly', '0.7');
            $add(route('partners.index'), null, 'monthly', '0.5');
            $add(route('assistant'), null, 'monthly', '0.5');
            $add(route('about'), null, 'monthly', '0.4');
            $add(route('contact'), null, 'monthly', '0.3');

            foreach (array_keys(config('tripcash.categories')) as $cat) {
                $add(route('search', ['category' => $cat]), null, 'weekly', '0.6');
            }
            foreach (SeoPage::published()->where('noindex', false)->orderByDesc('updated_at')->limit(5000)->get(['slug', 'updated_at']) as $p) {
                $add(route('guides.show', $p->slug), $p->updated_at?->toAtomString(), 'weekly', '0.8');
            }
            foreach (LegalPage::where('is_published', true)->get(['slug', 'updated_at']) as $l) {
                $add(route('legal.show', $l->slug), $l->updated_at?->toAtomString(), 'yearly', '0.2');
            }

            $out = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
            foreach ($urls as $u) {
                $out .= '  <url><loc>'.e($u['loc']).'</loc>'
                    .($u['lastmod'] ? '<lastmod>'.e($u['lastmod']).'</lastmod>' : '')
                    .'<changefreq>'.$u['freq'].'</changefreq><priority>'.$u['priority'].'</priority></url>'."\n";
            }

            return $out.'</urlset>';
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = [];
        if (! app()->environment('production')) {
            $lines = ['User-agent: *', 'Disallow: /'];
        } else {
            $private = ['/admin', '/dashboard', '/go/', '/s/', '/login', '/register', '/partners/pay/', '/partners/status/', '/planner/draft', '/api/'];
            // Search and AI-answer crawlers are explicitly welcome on public pages (GEO).
            $welcome = ['OAI-SearchBot', 'ChatGPT-User', 'GPTBot', 'PerplexityBot', 'Perplexity-User', 'ClaudeBot', 'Claude-User',
                'Claude-SearchBot', 'Google-Extended', 'Applebot-Extended', 'Bingbot', 'Googlebot', 'DuckAssistBot', 'Amazonbot', 'meta-externalagent'];
            if (! (bool) (Setting::get('seo.allow_ai_training_bots') ?? true)) {
                // Owner opted out of model training: block training-only crawlers, keep search/answer bots.
                $lines = array_merge($lines, ['User-agent: GPTBot', 'User-agent: Google-Extended', 'User-agent: CCBot', 'User-agent: Applebot-Extended', 'Disallow: /', '']);
                $welcome = array_diff($welcome, ['GPTBot', 'Google-Extended', 'Applebot-Extended']);
            }
            foreach ($welcome as $bot) {
                $lines[] = 'User-agent: '.$bot;
            }
            $lines[] = 'User-agent: *';
            $lines[] = 'Allow: /';
            foreach ($private as $p) {
                $lines[] = 'Disallow: '.$p;
            }
            $lines[] = 'Disallow: /*?*utm_';
            $lines[] = '';
            $lines[] = 'Sitemap: '.route('seo.sitemap');
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function llms(): Response
    {
        $site = config('tripcash.brand', 'TrivCash');
        $guides = SeoPage::published()->where('noindex', false)->latest('published_at')->limit(60)->get(['slug', 'h1', 'answer']);
        $categories = collect(config('tripcash.categories'))->pluck('label')->implode(', ');

        $md = "# {$site}\n\n"
            ."> {$site} ({$this->domain()}) is an Indian travel comparison site with a free AI trip planner and cashback on eligible bookings. "
            ."It shows travel options from partner sites ({$categories}). It does not sell or book travel: users book and pay on the partner's own website.\n\n"
            ."## How it works\n\n"
            ."- Live prices are shown only when a partner provides them through an official API, with the time they were fetched.\n"
            ."- For other partners, {$site} links to the partner's search page with the traveller's city and dates pre-filled.\n"
            ."- Cashback is shown only on partners where booking tracking is confirmed. Cashback becomes withdrawable after the partner confirms the booking and a hold period.\n"
            ."- The AI trip planner is free. It creates a day-by-day plan with estimated costs, packing list and tips. Users can save, edit, share and download it as a PDF.\n"
            ."- Sponsored listings are always labelled \"Sponsored\".\n\n"
            ."## Key pages\n\n"
            .'- [AI trip planner]('.route('planner').")\n"
            .'- [Travel guides]('.route('guides.index').")\n"
            .'- [Free travel tools]('.route('tools.index').")\n"
            .'- [Search hotels]('.route('search', ['category' => 'hotels']).")\n"
            .'- [How cashback works]('.route('legal.show', 'cashback-terms').")\n"
            .'- [Partner with us]('.route('partners.index').")\n"
            .'- [About]('.route('about').")\n\n";

        $md .= "## Free travel tools\n\n";
        foreach ((array) config('tools.tools', []) as $toolSlug => $t) {
            $md .= '- ['.$t['name'].']('.route('tools.show', $toolSlug).'): '.$t['summary']."\n";
        }
        $md .= "\n";

        if ($guides->isNotEmpty()) {
            $md .= "## Guides\n\n";
            foreach ($guides as $g) {
                $md .= '- ['.$g->h1.']('.route('guides.show', $g->slug).'): '.str_replace("\n", ' ', mb_substr(strip_tags($g->answer), 0, 200))."\n";
            }
        }

        return response($md, 200, ['Content-Type' => 'text/markdown; charset=UTF-8']);
    }

    public function llmsFull(): Response
    {
        $md = (string) $this->llms()->getContent();
        foreach ((array) config('tools.tools', []) as $toolSlug => $t) {
            $md .= "\n---\n\n# {$t['h1']}\n\nURL: ".route('tools.show', $toolSlug)."\n\n{$t['answer']}\n\nHow to use:\n";
            foreach ($t['how_to'] as $i => $step) {
                $md .= ($i + 1).". {$step}\n";
            }
            foreach ($t['faqs'] as $f) {
                $md .= "\n**Q: {$f['q']}**\n\n{$f['a']}\n";
            }
        }
        foreach (SeoPage::published()->where('noindex', false)->latest('published_at')->limit(40)->get() as $g) {
            $md .= "\n---\n\n# {$g->h1}\n\nURL: ".route('guides.show', $g->slug)."\nUpdated: ".$g->updated_at?->toDateString()."\n\n"
                .strip_tags($g->answer)."\n\n".strip_tags($g->body)."\n";
            foreach ($g->faqList() as $f) {
                $md .= "\n**Q: {$f['q']}**\n\n{$f['a']}\n";
            }
        }

        return response($md, 200, ['Content-Type' => 'text/markdown; charset=UTF-8']);
    }

    private function domain(): string
    {
        return (string) (Setting::get('site.domain') ?: config('tripcash.domain'));
    }
}

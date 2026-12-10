<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SeoPage;
use App\Services\Ai\AiGateway;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * SEO/AEO/GEO content. AI can write a DRAFT; a human must review and publish it
 * (mass-published unreviewed AI pages hurt rankings and trust).
 */
class SeoPageController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.seo-pages.index', [
            'pages' => SeoPage::query()
                ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
                ->when($request->query('q'), fn ($q, $term) => $q->where('h1', 'like', '%'.$term.'%'))
                ->latest('updated_at')->paginate(30)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('admin.seo-pages.form', ['page' => new SeoPage(['type' => 'guide', 'status' => 'draft', 'faqs' => []])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $page = SeoPage::create($this->validated($request, null));
        Cache::forget('seo:sitemap');

        return redirect()->route('admin.seo-pages.edit', $page)->with('status', 'Page saved.');
    }

    public function edit(SeoPage $seoPage): View
    {
        return view('admin.seo-pages.form', ['page' => $seoPage]);
    }

    public function update(Request $request, SeoPage $seoPage): RedirectResponse
    {
        $seoPage->update($this->validated($request, $seoPage));
        Cache::forget('seo:sitemap');

        return back()->with('status', 'Page saved.');
    }

    public function destroy(SeoPage $seoPage): RedirectResponse
    {
        $seoPage->delete();
        Cache::forget('seo:sitemap');

        return redirect()->route('admin.seo-pages.index')->with('status', 'Page deleted.');
    }

    /** Ask the AI for a draft guide. Saved as draft for human review. */
    public function generate(Request $request, AiGateway $ai): RedirectResponse
    {
        $data = $request->validate([
            'topic' => ['required', 'string', 'max:160'],
            'type' => ['required', 'in:'.implode(',', SeoPage::TYPES)],
            'city' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'in:'.implode(',', array_keys(config('tripcash.categories')))],
        ]);

        try {
            $r = $ai->chat([
                ['role' => 'system', 'content' => 'You write accurate, practical travel guides for Indian travellers for the site TrivCash. '
                    .'Write in clear simple English. Do not invent prices from specific booking sites, hotel star ratings, phone numbers or statistics. '
                    .'Give typical ranges only and say they vary by season. Reply with ONE JSON object: '
                    .'{"title": "<= 60 chars SEO title", "h1": string, "meta_description": "<= 155 chars", '
                    .'"answer": "2-4 sentence direct answer to the main question", "body": "markdown with ## headings, 600-1000 words", '
                    .'"faqs": [{"q": string, "a": "1-3 sentences"}] (4-6 items)}'],
                ['role' => 'user', 'content' => 'Topic: '.$data['topic'].($data['city'] ? "\nCity: ".$data['city'] : '')],
            ], ['json' => true, 'max_tokens' => 3500, 'feature' => 'seo_draft', 'user_id' => $request->user()->id]);
        } catch (\Throwable $e) {
            return back()->withErrors(['topic' => 'AI draft failed: '.mb_substr($e->getMessage(), 0, 200)]);
        }

        $j = AiGateway::decodeJson($r->content);
        if (! $j || empty($j['body'])) {
            return back()->withErrors(['topic' => 'The AI response could not be read. Try again.']);
        }

        $slug = Str::slug(Str::limit($j['h1'] ?? $data['topic'], 80, ''));
        if (SeoPage::where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        $page = SeoPage::create([
            'slug' => $slug,
            'type' => $data['type'],
            'title' => mb_substr((string) ($j['title'] ?? $data['topic']), 0, 190),
            'h1' => mb_substr((string) ($j['h1'] ?? $data['topic']), 0, 190),
            'meta_description' => mb_substr((string) ($j['meta_description'] ?? ''), 0, 300),
            'answer' => (string) ($j['answer'] ?? ''),
            'body' => (string) $j['body'],
            'faqs' => collect((array) ($j['faqs'] ?? []))->filter(fn ($f) => is_array($f) && filled($f['q'] ?? null))->take(8)
                ->map(fn ($f) => ['q' => (string) $f['q'], 'a' => (string) ($f['a'] ?? '')])->values()->all(),
            'city' => $data['city'],
            'destination' => $data['city'],
            'category' => $data['category'],
            'status' => 'draft',
            'ai_generated' => true,
        ]);

        return redirect()->route('admin.seo-pages.edit', $page)->with('status', 'AI draft created. Review facts, add your experience, then publish.');
    }

    private function validated(Request $request, ?SeoPage $page): array
    {
        $data = $request->validate([
            'slug' => ['required', 'alpha_dash', 'max:190', Rule::unique('seo_pages', 'slug')->ignore($page?->id)],
            'type' => ['required', 'in:'.implode(',', SeoPage::TYPES)],
            'title' => ['required', 'string', 'max:190'],
            'h1' => ['required', 'string', 'max:190'],
            'meta_description' => ['required', 'string', 'max:300'],
            'answer' => ['required', 'string', 'max:1500'],
            'body' => ['required', 'string', 'max:100000'],
            'faqs' => ['nullable', 'array', 'max:15'],
            'faqs.*.q' => ['nullable', 'string', 'max:300'],
            'faqs.*.a' => ['nullable', 'string', 'max:1500'],
            'city' => ['nullable', 'string', 'max:120'],
            'origin' => ['nullable', 'string', 'max:120'],
            'destination' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'in:'.implode(',', array_keys(config('tripcash.categories')))],
            'image_url' => ['nullable', 'url:http,https', 'max:1024'],
            'author_name' => ['nullable', 'string', 'max:120'],
            'status' => ['required', 'in:draft,published'],
        ]);
        $data['faqs'] = collect($data['faqs'] ?? [])->filter(fn ($f) => filled($f['q'] ?? null) && filled($f['a'] ?? null))->values()->all();
        $data['noindex'] = $request->boolean('noindex');
        if ($data['status'] === 'published') {
            $data['published_at'] = $page?->published_at ?? now();
            $data['reviewed_by'] = $request->user()->id;
        }

        return $data;
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Models\Destination;
use App\Models\LegalPage;
use App\Models\SeoPage;
use App\Services\Sponsor\SponsoredListingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContentApiController extends Controller
{
    use ApiResponses;

    public function destinations(): JsonResponse
    {
        return $this->ok(Destination::active()->orderBy('sort_order')->get()->map(fn ($d) => [
            'name' => $d->name, 'slug' => $d->slug, 'tag' => $d->tag, 'image_url' => $d->image_url, 'category' => $d->category,
        ])->values());
    }

    public function guides(): JsonResponse
    {
        return $this->paginated(
            SeoPage::published()->where('noindex', false)->latest('published_at')->paginate(20),
            fn (SeoPage $p) => [
                'slug' => $p->slug, 'title' => $p->h1, 'answer' => $p->answer, 'city' => $p->city,
                'category' => $p->category, 'updated_at' => $p->updated_at?->toIso8601String(), 'url' => route('guides.show', $p->slug),
            ]
        );
    }

    public function guide(string $slug): JsonResponse
    {
        $p = SeoPage::published()->where('slug', $slug)->firstOrFail();

        return $this->ok([
            'slug' => $p->slug, 'title' => $p->h1, 'answer' => $p->answer, 'body_html' => $p->bodyHtml(),
            'faqs' => $p->faqList(), 'city' => $p->city, 'category' => $p->category,
            'updated_at' => $p->updated_at?->toIso8601String(), 'url' => route('guides.show', $p->slug),
        ]);
    }

    public function legal(string $slug): JsonResponse
    {
        $p = LegalPage::where('slug', $slug)->where('is_published', true)->firstOrFail();

        return $this->ok([
            'slug' => $p->slug, 'title' => $p->title, 'body_html' => $p->bodyHtml(),
            'version' => $p->version, 'effective_at' => $p->effective_at?->toDateString(),
        ]);
    }

    public function sponsored(Request $request, SponsoredListingService $sponsored): JsonResponse
    {
        $data = $request->validate(['city' => ['nullable', 'string', 'max:120'], 'category' => ['nullable', 'string', 'max:30']]);

        return $this->ok($sponsored->for('home', $data['category'] ?? null, $data['city'] ?? null, 6));
    }
}

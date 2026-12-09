<?php

namespace App\Http\Controllers;

use App\Models\SponsoredListing;
use App\Services\Analytics\AnalyticsService;
use Illuminate\Http\RedirectResponse;

class SponsoredClickController extends Controller
{
    public function __invoke(string $slug, AnalyticsService $analytics): RedirectResponse
    {
        $listing = SponsoredListing::live()->where('slug', $slug)->firstOrFail();
        $listing->increment('clicks');
        $analytics->track('sponsored_click', ['listing_id' => $listing->id, 'category' => $listing->category, 'city' => $listing->city]);

        abort_unless(str_starts_with($listing->target_url, 'https://') || str_starts_with($listing->target_url, 'http://'), 404);

        return redirect()->away($listing->target_url);
    }
}

<?php

namespace App\Services\Sponsor;

use App\Models\SponsoredListing;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Serves approved, live sponsored listings for a placement and counts impressions.
 * Sponsored content is always labelled "Sponsored" by the views/API.
 */
class SponsoredListingService
{
    /** @return array<int, array> */
    public function for(string $placement, ?string $category = null, ?string $city = null, int $limit = 3): array
    {
        $version = (int) Cache::get('sponsored:version', 1);
        $key = "sponsored:{$version}:".md5(json_encode([$placement, $category, $city ? mb_strtolower($city) : null, $limit]));

        $listings = Cache::remember($key, 120, fn () => SponsoredListing::query()
            ->for($placement, $category, $city)
            ->limit($limit)
            ->get());

        if ($listings->isNotEmpty()) {
            try {
                DB::table('sponsored_listings')->whereIn('id', $listings->pluck('id'))->increment('impressions');
            } catch (\Throwable) {
                // counters must never break a page
            }
        }

        return $listings->map->toPublicArray()->values()->all();
    }

    public static function flush(): void
    {
        // Bump the version so every cached placement is rebuilt on next read.
        Cache::forever('sponsored:version', (int) Cache::get('sponsored:version', 1) + 1);
    }
}

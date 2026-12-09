<?php

namespace App\Services\Sponsor;

use App\Models\Setting;
use App\Models\SponsorApplication;
use App\Models\SponsoredListing;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SponsorApplicationService
{
    /** Admin-configurable fee (default USD 9). 0 or disabled = free submission. */
    public function fee(): array
    {
        $enabled = (bool) (Setting::get('sponsor.fee_enabled') ?? true);
        $amount = $enabled ? max(0, (float) (Setting::get('sponsor.fee_amount') ?? 9)) : 0.0;

        return ['amount' => round($amount, 2), 'currency' => strtoupper((string) (Setting::get('sponsor.fee_currency') ?: 'USD'))];
    }

    public function create(array $data, Request $request): SponsorApplication
    {
        $fee = $this->fee();

        return SponsorApplication::create([
            'user_id' => optional($request->user())->id,
            'type' => $data['type'],
            'category' => $data['category'] ?? null,
            'business_name' => $data['business_name'],
            'contact_name' => $data['contact_name'],
            'email' => mb_strtolower($data['email']),
            'phone' => $data['phone'] ?? null,
            'website' => $data['website'] ?? null,
            'city' => $data['city'] ?? null,
            'country' => $data['country'] ?? 'India',
            'description' => $data['description'],
            'details' => $data['details'] ?? [],
            'fee_amount' => $fee['amount'],
            'fee_currency' => $fee['currency'],
            'payment_status' => $fee['amount'] > 0 ? 'unpaid' : 'waived',
            'status' => $fee['amount'] > 0 ? 'draft' : 'submitted',
            'submitted_at' => $fee['amount'] > 0 ? null : now(),
            'accepted_terms' => true,
            'terms_version' => (string) (Setting::get('sponsor.terms_version') ?: '1.0'),
            'ip_address' => $request->ip(),
        ]);
    }

    /** Approve and publish a listing built from the application (admin can edit after). */
    public function approve(SponsorApplication $app, User $admin, array $listing, ?string $note = null): SponsoredListing
    {
        return DB::transaction(function () use ($app, $admin, $listing, $note) {
            $app->update([
                'status' => 'approved',
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'review_note' => $note,
            ]);

            $created = $app->listings()->create([
                'title' => $listing['title'] ?? $app->business_name,
                'category' => $listing['category'] ?? $app->category,
                'city' => $listing['city'] ?? $app->city,
                'description' => $listing['description'] ?? mb_substr($app->description, 0, 600),
                'image_url' => $listing['image_url'] ?? null,
                'target_url' => $listing['target_url'] ?? $app->website,
                'cta_label' => $listing['cta_label'] ?? 'View details',
                'placement' => $listing['placement'] ?? 'all',
                'priority' => (int) ($listing['priority'] ?? 100),
                'starts_at' => $listing['starts_at'] ?? now(),
                'ends_at' => $listing['ends_at'] ?? null,
                'is_active' => true,
            ]);
            SponsoredListingService::flush();

            return $created;
        });
    }

    public function reject(SponsorApplication $app, User $admin, string $note): void
    {
        $app->update(['status' => 'rejected', 'reviewed_by' => $admin->id, 'reviewed_at' => now(), 'review_note' => $note]);
    }
}

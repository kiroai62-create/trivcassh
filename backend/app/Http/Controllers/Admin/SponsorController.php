<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\SponsorApplication;
use App\Models\SponsoredListing;
use App\Services\Sponsor\SponsorApplicationService;
use App\Services\Sponsor\SponsoredListingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Admin review of partner applications and management of sponsored listings.
 */
class SponsorController extends Controller
{
    public function __construct(private readonly SponsorApplicationService $service) {}

    public function index(Request $request): View
    {
        $status = $request->query('status');
        $q = SponsorApplication::query()->latest();
        if ($status && in_array($status, SponsorApplication::STATUSES, true)) {
            $q->where('status', $status);
        } else {
            $q->where('status', '!=', 'draft');
        }

        return view('admin.sponsors.index', [
            'applications' => $q->paginate(25)->withQueryString(),
            'counts' => SponsorApplication::selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status'),
            'status' => $status,
            'fee' => $this->service->fee(),
            'feeEnabled' => (bool) (Setting::get('sponsor.fee_enabled') ?? true),
        ]);
    }

    public function show(SponsorApplication $application): View
    {
        return view('admin.sponsors.show', [
            'application' => $application->load('payments', 'listings', 'reviewer:id,name'),
        ]);
    }

    public function review(SponsorApplication $application): RedirectResponse
    {
        $application->update(['status' => 'under_review', 'reviewed_by' => auth()->id()]);

        return back()->with('status', 'Marked as under review.');
    }

    public function approve(Request $request, SponsorApplication $application): RedirectResponse
    {
        abort_unless($application->isPaid() || $request->boolean('waive_fee'), 422, 'The review fee is not paid. Tick "waive fee" to approve anyway.');
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'category' => ['nullable', 'string', 'max:30'],
            'city' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:600'],
            'image_url' => ['nullable', 'url:http,https', 'max:1024'],
            'target_url' => ['required', 'url:http,https', 'max:1024'],
            'cta_label' => ['nullable', 'string', 'max:40'],
            'placement' => ['required', 'in:'.implode(',', SponsoredListing::PLACEMENTS)],
            'priority' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'review_note' => ['nullable', 'string', 'max:2000'],
        ]);
        if ($request->boolean('waive_fee') && ! $application->isPaid()) {
            $application->update(['payment_status' => 'waived']);
        }
        $this->service->approve($application, $request->user(), $data, $data['review_note'] ?? null);

        return redirect()->route('admin.sponsors.show', $application)->with('status', 'Approved. The sponsored listing is live.');
    }

    public function reject(Request $request, SponsorApplication $application): RedirectResponse
    {
        $data = $request->validate(['review_note' => ['required', 'string', 'max:2000']]);
        $this->service->reject($application, $request->user(), $data['review_note']);

        return back()->with('status', 'Application rejected. Please email the applicant with the reason.');
    }

    public function markPaid(Request $request, SponsorApplication $application): RedirectResponse
    {
        $data = $request->validate(['payment_status' => ['required', 'in:paid,waived,refunded']]);
        $application->update([
            'payment_status' => $data['payment_status'],
            'status' => $application->status === 'draft' && $data['payment_status'] !== 'refunded' ? 'submitted' : $application->status,
            'submitted_at' => $application->submitted_at ?? now(),
        ]);

        return back()->with('status', 'Payment status updated to '.$data['payment_status'].'.');
    }

    public function listings(): View
    {
        return view('admin.sponsors.listings', [
            'listings' => SponsoredListing::with('application:id,uuid,business_name')->orderBy('priority')->latest()->paginate(30),
        ]);
    }

    public function updateListing(Request $request, SponsoredListing $listing): RedirectResponse
    {
        $listing->update($request->validate([
            'title' => ['required', 'string', 'max:160'],
            'city' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:600'],
            'image_url' => ['nullable', 'url:http,https', 'max:1024'],
            'target_url' => ['required', 'url:http,https', 'max:1024'],
            'cta_label' => ['nullable', 'string', 'max:40'],
            'placement' => ['required', 'in:'.implode(',', SponsoredListing::PLACEMENTS)],
            'priority' => ['required', 'integer', 'min:1', 'max:10000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
        ]));
        SponsoredListingService::flush();

        return back()->with('status', 'Listing updated.');
    }

    public function toggleListing(SponsoredListing $listing): RedirectResponse
    {
        $listing->update(['is_active' => ! $listing->is_active]);
        SponsoredListingService::flush();

        return back()->with('status', 'Listing '.($listing->is_active ? 'activated' : 'paused').'.');
    }
}

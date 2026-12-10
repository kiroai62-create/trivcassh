<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\SponsorApplication;
use App\Services\Analytics\AnalyticsService;
use App\Services\Payments\PaymentService;
use App\Services\Payments\PayPalCheckout;
use App\Services\Payments\RazorpayCheckout;
use App\Services\Seo\Seo;
use App\Services\Sponsor\SponsorApplicationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * "Partner with TrivCash": businesses apply for a listing (hotels, homestays,
 * tour/activity operators, guides, transfers...) or a sponsorship. A one-time,
 * non-refundable review fee (admin-configurable, default USD 9) is collected,
 * then staff review and approve. Approval publishes a labelled Sponsored listing.
 */
class PartnerController extends Controller
{
    /** Listing categories businesses can apply for. */
    public const LISTING_CATEGORIES = [
        'hotels' => 'Hotel / resort / homestay',
        'activities' => 'Activities & experiences',
        'guides' => 'Local guide',
        'packages' => 'Tour operator / packages',
        'transfers' => 'Airport transfers / car rental',
        'cabs' => 'Taxi / cab service',
        'buses' => 'Bus operator',
    ];

    public const PLACEMENTS = ['search' => 'Search results', 'planner' => 'AI trip planner', 'guides' => 'Travel guides', 'home' => 'Home page'];

    public function __construct(
        private readonly SponsorApplicationService $applications,
        private readonly PaymentService $payments,
        private readonly AnalyticsService $analytics,
    ) {}

    public function index(Seo $seo): View
    {
        $seo->title('Partner with TrivCash — list your business or sponsor')
            ->description('Hotels, homestays, tour operators, guides and travel brands can apply for a listing or sponsorship on TrivCash. Reviewed by our team, clearly labelled, shown to travellers planning trips.')
            ->breadcrumb('Partner with us', route('partners.index'));

        return view('partners.index', ['fee' => $this->applications->fee()]);
    }

    public function create(Request $request, Seo $seo): View
    {
        $type = $request->query('type') === 'sponsorship' ? 'sponsorship' : 'listing';
        $seo->title($type === 'listing' ? 'Apply for a TrivCash listing' : 'Apply for TrivCash sponsorship')->noindex();

        return view('partners.apply', [
            'type' => $type,
            'fee' => $this->applications->fee(),
            'categories' => self::LISTING_CATEGORIES,
            'placements' => self::PLACEMENTS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $type = $request->input('type') === 'sponsorship' ? 'sponsorship' : 'listing';
        $rules = [
            'type' => ['required', 'in:listing,sponsorship'],
            'business_name' => ['required', 'string', 'max:160'],
            'contact_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['required', 'string', 'max:32'],
            'website' => ['nullable', 'url:http,https', 'max:512'],
            'city' => ['required', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'max:80'],
            'description' => ['required', 'string', 'min:40', 'max:3000'],
            'accept_terms' => ['accepted'],
            'company_website' => ['prohibited'], // honeypot
            'details' => ['nullable', 'array'],
            'details.gstin' => ['nullable', 'string', 'max:20'],
            'details.registration_number' => ['nullable', 'string', 'max:80'],
        ];

        if ($type === 'listing') {
            $rules += [
                'category' => ['required', 'in:'.implode(',', array_keys(self::LISTING_CATEGORIES))],
                'details.property_type' => ['nullable', 'string', 'max:60'],
                'details.rooms_count' => ['nullable', 'integer', 'min:1', 'max:10000'],
                'details.star_rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
                'details.price_from' => ['nullable', 'numeric', 'min:0'],
                'details.price_to' => ['nullable', 'numeric', 'min:0'],
                'details.languages' => ['nullable', 'string', 'max:200'],
                'details.address' => ['nullable', 'string', 'max:300'],
                'details.booking_url' => ['nullable', 'url:http,https', 'max:512'],
                'details.booking_engine' => ['nullable', 'string', 'max:120'],
                'details.channel_manager' => ['nullable', 'string', 'max:120'],
                'details.has_api' => ['nullable', 'in:yes,no,not_sure'],
                'details.api_type' => ['nullable', 'in:rest,soap,ical,channel_manager,other'],
                'details.api_docs_url' => ['nullable', 'url:http,https', 'max:512'],
                'details.api_base_url' => ['nullable', 'url:http,https', 'max:512'],
                'details.api_contact_email' => ['nullable', 'email', 'max:190'],
                'details.affiliate_program' => ['nullable', 'string', 'max:300'],
                'details.commission_offered' => ['nullable', 'numeric', 'min:0', 'max:100'],
            ];
        } else {
            $rules += [
                'category' => ['nullable', 'in:'.implode(',', array_keys(config('tripcash.categories')))],
                'details.placements' => ['required', 'array', 'min:1'],
                'details.placements.*' => ['in:'.implode(',', array_keys(self::PLACEMENTS))],
                'details.target_cities' => ['nullable', 'string', 'max:300'],
                'details.monthly_budget' => ['nullable', 'numeric', 'min:0'],
                'details.budget_currency' => ['nullable', 'in:INR,USD'],
                'details.campaign_start' => ['nullable', 'date', 'after_or_equal:today'],
                'details.campaign_end' => ['nullable', 'date', 'after_or_equal:details.campaign_start'],
                'details.landing_url' => ['required', 'url:https', 'max:512'],
                'details.creative_url' => ['nullable', 'url:http,https', 'max:512'],
                'details.audience' => ['nullable', 'string', 'max:300'],
            ];
        }

        $data = $request->validate($rules);
        $data['type'] = $type;
        $data['details'] = array_filter((array) ($data['details'] ?? []), fn ($v) => $v !== null && $v !== '');

        $app = $this->applications->create($data, $request);
        $this->analytics->track('partner_apply', ['type' => $type, 'category' => $app->category]);

        return $app->needsPayment()
            ? redirect()->route('partners.pay', $app)
            : redirect()->route('partners.status', $app)->with('status', 'Application submitted. Our team will review it.');
    }

    public function pay(SponsorApplication $application): View|RedirectResponse
    {
        if (! $application->needsPayment()) {
            return redirect()->route('partners.status', $application);
        }

        return view('partners.pay', [
            'application' => $application,
            'gateways' => $this->payments->gateways(),
        ]);
    }

    public function startPayment(Request $request, SponsorApplication $application): View|RedirectResponse
    {
        if (! $application->needsPayment()) {
            return redirect()->route('partners.status', $application);
        }
        $data = $request->validate(['gateway' => ['required', 'string', 'in:'.implode(',', array_keys($this->payments->gateways()) ?: ['none'])]]);

        try {
            $result = $this->payments->startForApplication($application, $data['gateway']);
        } catch (\Throwable $e) {
            Log::error('Partner payment start failed', ['application' => $application->uuid, 'error' => $e->getMessage()]);

            return back()->withErrors(['gateway' => 'We could not start the payment. Please try again or choose another method.']);
        }

        if (($result['checkout']['type'] ?? '') === 'redirect') {
            return redirect()->away($result['checkout']['url']);
        }

        return view('partners.razorpay', ['application' => $application, 'payment' => $result['payment'], 'checkout' => $result['checkout']]);
    }

    /** Razorpay checkout success handler (signature verified server-side, then order state re-checked). */
    public function razorpayVerify(Request $request, Payment $payment, RazorpayCheckout $razorpay): RedirectResponse
    {
        $data = $request->validate([
            'razorpay_order_id' => ['required', 'string', 'max:190'],
            'razorpay_payment_id' => ['required', 'string', 'max:190'],
            'razorpay_signature' => ['required', 'string', 'max:256'],
        ]);
        $application = $payment->payable;
        abort_unless($application instanceof SponsorApplication && $payment->gateway === 'razorpay', 404);

        if ($data['razorpay_order_id'] !== $payment->gateway_order_id
            || ! $razorpay->verifyCheckoutSignature($data['razorpay_order_id'], $data['razorpay_payment_id'], $data['razorpay_signature'])) {
            $this->payments->markFailed($payment, 'Invalid checkout signature');

            return redirect()->route('partners.pay', $application)->withErrors(['gateway' => 'Payment could not be verified.']);
        }

        try {
            $order = $razorpay->fetchOrder($payment->gateway_order_id);
            if (($order['status'] ?? '') === 'paid') {
                $this->payments->markPaid($payment, $data['razorpay_payment_id'], (int) ($order['amount_paid'] ?? 0), (string) ($order['currency'] ?? ''), ['order' => $order]);
            }
            // Otherwise the signed webhook (order.paid) completes it shortly.
        } catch (\Throwable $e) {
            Log::warning('Razorpay order lookup failed; awaiting webhook', ['payment' => $payment->uuid, 'error' => $e->getMessage()]);
        }

        return redirect()->route('partners.status', $application)->with('status', $payment->fresh()->status === 'paid'
            ? 'Thanks! Payment received. Your application is now in review.'
            : 'Thanks! We are confirming your payment with Razorpay. This page will show "paid" within a few minutes.');
    }

    public function paypalReturn(Request $request, Payment $payment, PayPalCheckout $paypal): RedirectResponse
    {
        $application = $payment->payable;
        abort_unless($application instanceof SponsorApplication && $payment->gateway === 'paypal', 404);
        if ($request->query('token') && $request->query('token') !== $payment->gateway_order_id) {
            abort(404);
        }

        try {
            $result = $paypal->capture((string) $payment->gateway_order_id);
            $capture = data_get($result, 'purchase_units.0.payments.captures.0');
            if (($result['status'] ?? '') === 'COMPLETED' && ($capture['status'] ?? '') === 'COMPLETED') {
                $minor = (int) round(((float) data_get($capture, 'amount.value', 0)) * 100);
                $this->payments->markPaid($payment, (string) $capture['id'], $minor, (string) data_get($capture, 'amount.currency_code', ''), ['capture' => $capture]);

                return redirect()->route('partners.status', $application)->with('status', 'Thanks! Payment received. Your application is now in review.');
            }
            $this->payments->markFailed($payment, 'PayPal status '.($result['status'] ?? 'unknown'), ['result' => $result]);
        } catch (\Throwable $e) {
            Log::error('PayPal capture failed', ['payment' => $payment->uuid, 'error' => $e->getMessage()]);
        }

        return redirect()->route('partners.pay', $application)->withErrors(['gateway' => 'The PayPal payment was not completed. You have not been charged twice; please try again.']);
    }

    public function paypalCancel(Payment $payment): RedirectResponse
    {
        $application = $payment->payable;
        abort_unless($application instanceof SponsorApplication && $payment->gateway === 'paypal', 404);
        $this->payments->markFailed($payment, 'Cancelled by payer');

        return redirect()->route('partners.pay', $application)->withErrors(['gateway' => 'Payment cancelled.']);
    }

    public function status(SponsorApplication $application, Seo $seo): View
    {
        $seo->title('Application status')->noindex();

        return view('partners.status', ['application' => $application]);
    }
}

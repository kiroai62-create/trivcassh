<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\AccountService;
use App\Services\Auth\OtpService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Passwordless sign-in / sign-up with a one-time code sent by email or to a
 * mobile number (SMS or WhatsApp, whichever the admin configured).
 * A new identifier creates a customer account after the code is verified.
 */
class OtpController extends Controller
{
    public function __construct(
        private readonly OtpService $otp,
        private readonly AccountService $accounts,
    ) {}

    public function showRequest(Request $request): View
    {
        return view('auth.otp-request', ['channel' => $request->query('channel') === 'phone' ? 'phone' : 'email']);
    }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'channel' => ['required', 'in:email,phone'],
            'identifier' => ['required', 'string', 'max:190'],
            'ref' => ['nullable', 'string', 'max:12'],
        ]);

        $result = $this->otp->send($data['channel'], $data['identifier']);
        [$channel, $identifier] = $this->otp->normalise($data['channel'], $data['identifier']);

        session([
            'otp.channel' => $channel,
            'otp.identifier' => $identifier,
            'otp.ref' => $data['ref'] ?? session('otp.ref'),
        ]);
        if (isset($result['debug_code'])) {
            session()->flash('otp_demo', $result['debug_code']); // never set in production
        }

        return redirect()->route('login.otp.verify.show')
            ->with('status', $channel === 'email' ? 'We sent a 6-digit code to your email.' : 'We sent a 6-digit code to your phone.');
    }

    public function showVerify(): View|RedirectResponse
    {
        if (! session('otp.identifier')) {
            return redirect()->route('login.otp');
        }
        session()->keep(['otp_demo']);

        return view('auth.otp-verify', [
            'channel' => session('otp.channel'),
            'identifier' => session('otp.identifier'),
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'size:6'],
            'name' => ['nullable', 'string', 'max:120'],
        ]);
        $channel = (string) session('otp.channel');
        $identifier = (string) session('otp.identifier');
        if ($identifier === '') {
            return redirect()->route('login.otp');
        }

        [$channel, $identifier] = $this->otp->verify($channel, $identifier, $data['code']);
        [$user, $isNew] = $this->accounts->findOrCreateByIdentifier($channel, $identifier, $data['name'] ?? null, session('otp.ref'));

        Auth::login($user, true);
        $request->session()->regenerate();
        $request->session()->forget(['otp.channel', 'otp.identifier', 'otp.ref']);
        $this->accounts->recordLogin($user, $request, 'web');

        return redirect()->intended(route('dashboard.index'))
            ->with('status', $isNew ? 'Welcome to TrivCash! Your account is ready.' : 'Signed in.');
    }
}

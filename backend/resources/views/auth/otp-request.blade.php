@extends('layouts.app')
@section('title', 'Sign in or create account — '.config('app.name'))

@section('content')
<div class="max-w-md mx-auto px-4 py-16">
    <div class="card p-8 fade-up" x-data="{ channel: @js((string) old('channel', $channel)) }">
        <div class="w-11 h-11 rounded-2xl grid place-items-center text-white mb-4" style="background:linear-gradient(150deg,#0F62FE,#00B8A9)">
            <i data-lucide="key-round" class="w-5 h-5"></i>
        </div>
        <h1 class="font-display text-2xl font-extrabold">Sign in or sign up</h1>
        <p class="text-muted text-sm mt-1">We'll send a 6-digit code. New here? Your free account is created automatically.</p>

        @if (session('status'))
            <div class="mt-4 rounded-xl text-sm p-3" style="background:rgba(0,184,169,.1);color:#009688">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="mt-4 rounded-xl bg-danger/10 text-danger text-sm p-3">{{ $errors->first() }}</div>
        @endif

        <div class="mt-6 grid grid-cols-2 gap-2 p-1 rounded-xl bg-slate-100" role="tablist">
            <button type="button" role="tab" @click="channel='email'" :class="channel==='email' ? 'bg-white shadow-soft text-ink' : 'text-muted'" class="rounded-lg py-2 text-sm font-semibold"><i data-lucide="mail" class="w-4 h-4 inline"></i> Email</button>
            <button type="button" role="tab" @click="channel='phone'" :class="channel==='phone' ? 'bg-white shadow-soft text-ink' : 'text-muted'" class="rounded-lg py-2 text-sm font-semibold"><i data-lucide="smartphone" class="w-4 h-4 inline"></i> Mobile</button>
        </div>

        <form method="POST" action="{{ route('login.otp.send') }}" class="space-y-4 mt-5">
            @csrf
            <input type="hidden" name="channel" :value="channel">
            <input type="hidden" name="ref" value="{{ request('ref') }}">
            <div x-show="channel==='email'">
                <label class="text-sm font-semibold" for="otp-email">Email</label>
                <input id="otp-email" type="email" :name="channel==='email' ? 'identifier' : ''" :required="channel==='email'" value="{{ old('channel', $channel) === 'email' ? old('identifier') : '' }}" autocomplete="email" class="input mt-1" placeholder="you@example.com">
            </div>
            <div x-show="channel==='phone'" x-cloak>
                <label class="text-sm font-semibold" for="otp-phone">Mobile number</label>
                <input id="otp-phone" type="tel" :name="channel==='phone' ? 'identifier' : ''" :required="channel==='phone'" value="{{ old('channel') === 'phone' ? old('identifier') : '' }}" autocomplete="tel" inputmode="tel" class="input mt-1" placeholder="+91 98765 43210">
                <p class="text-xs text-muted mt-1">Indian numbers can be entered without +91.</p>
            </div>
            <button class="btn btn-primary w-full justify-center"><i data-lucide="send" class="w-4 h-4"></i> Send code</button>
        </form>

        @if (config('services.google.client_id'))
            <a href="{{ route('auth.google') }}" class="btn btn-ghost w-full justify-center border border-slate-200 mt-3">Continue with Google</a>
        @endif
        <p class="text-sm text-muted text-center mt-6">Prefer a password? <a href="{{ route('login') }}" class="text-pay font-semibold">Sign in with password</a></p>
        <p class="text-xs text-muted text-center mt-3">By continuing you agree to the <a href="{{ route('terms') }}" class="underline">Terms</a> and <a href="{{ route('privacy') }}" class="underline">Privacy Policy</a>.</p>
    </div>
</div>
@endsection

@extends('layouts.app')
@section('title', 'Enter code — '.config('app.name'))

@section('content')
<div class="max-w-md mx-auto px-4 py-16">
    <div class="card p-8 fade-up">
        <h1 class="font-display text-2xl font-extrabold">Enter your code</h1>
        <p class="text-muted text-sm mt-1">Sent to <span class="font-semibold text-ink">{{ $identifier }}</span> · <a href="{{ route('login.otp', ['channel' => $channel]) }}" class="text-primary">change</a></p>

        @if (session('status'))
            <div class="mt-4 rounded-xl text-sm p-3" style="background:rgba(0,184,169,.1);color:#009688">{{ session('status') }}</div>
        @endif
        @if (session('otp_demo'))
            <div class="mt-3 rounded-xl bg-warning/10 text-warning text-sm p-3">
                <b>Development mode:</b> code <span class="font-mono font-bold">{{ session('otp_demo') }}</span> (never shown in production)
            </div>
        @endif
        @if ($errors->any())
            <div class="mt-3 rounded-xl bg-danger/10 text-danger text-sm p-3">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login.otp.verify') }}" class="space-y-4 mt-6">
            @csrf
            <div>
                <label class="text-sm font-semibold" for="code">6-digit code</label>
                <input id="code" name="code" inputmode="numeric" pattern="[0-9]*" maxlength="6" required autofocus autocomplete="one-time-code"
                       class="input mt-1 text-center text-2xl font-bold tracking-[0.4em] font-mono" placeholder="••••••">
            </div>
            <div>
                <label class="text-sm font-semibold" for="name">Your name <span class="text-muted font-normal">(for new accounts)</span></label>
                <input id="name" name="name" maxlength="120" class="input mt-1" autocomplete="name">
            </div>
            <button class="btn btn-primary w-full justify-center">Verify &amp; continue</button>
        </form>

        <form method="POST" action="{{ route('login.otp.send') }}" class="mt-4 text-center" x-data="{ wait: {{ (int) config('tripcash.auth.otp_resend_seconds', 60) }} }" x-init="let t = setInterval(() => { wait > 0 ? wait-- : clearInterval(t) }, 1000)">
            @csrf
            <input type="hidden" name="channel" value="{{ $channel }}">
            <input type="hidden" name="identifier" value="{{ $identifier }}">
            <button class="text-sm text-muted hover:text-ink disabled:opacity-50" :disabled="wait > 0" x-text="wait > 0 ? 'Resend code in ' + wait + 's' : 'Resend code'">Resend code</button>
        </form>
    </div>
</div>
@endsection

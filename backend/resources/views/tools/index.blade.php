@extends('layouts.app')

@section('content')
<section class="hero-aurora">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 pt-10 pb-6 text-center">
        <span class="pill pill-brand"><i data-lucide="sparkles" class="w-3.5 h-3.5"></i> Free · No sign-up needed</span>
        <h1 class="mt-4 font-display text-3xl sm:text-5xl font-extrabold tracking-tight">{{ $count }} free travel tools</h1>
        <p class="mt-3 text-muted text-lg max-w-2xl mx-auto">PNR and train status, flight and hotel comparison, visa checklists, currency, budget, packing and more — in one place, free to use.</p>
    </div>
</section>

<div class="max-w-6xl mx-auto px-4 sm:px-6 pb-16" x-data="{ q: '' }">
    <div class="max-w-md mx-auto -mt-2 mb-8 relative">
        <i data-lucide="search" class="w-4 h-4 text-muted absolute left-3 top-1/2 -translate-y-1/2"></i>
        <input x-model="q" type="search" class="input pl-9" placeholder="Search tools, e.g. PNR, visa, currency" aria-label="Search tools">
    </div>

    <nav class="flex flex-wrap justify-center gap-2 mb-8" aria-label="Tool groups">
        @foreach ($grouped as $key => $tools)
            <a href="#{{ $key }}" class="pill pill-muted hover:bg-slate-200"><i data-lucide="{{ $groups[$key]['icon'] }}" class="w-3.5 h-3.5"></i> {{ $groups[$key]['label'] }}</a>
        @endforeach
    </nav>

    @foreach ($grouped as $key => $tools)
        <section id="{{ $key }}" class="mb-10 scroll-mt-24">
            <h2 class="font-display text-xl font-bold flex items-center gap-2"><i data-lucide="{{ $groups[$key]['icon'] }}" class="w-5 h-5 text-brand"></i> {{ $groups[$key]['label'] }}</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($tools as $t)
                    <div x-show="q === '' || {{ \Illuminate\Support\Js::from(mb_strtolower($t['name'].' '.$t['summary'].' '.implode(' ', $t['keywords']))) }}.includes(q.toLowerCase())">
                        <x-tool-card :tool="$t" />
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach

    <div class="card p-5 text-sm text-muted">
        TrivCash does not sell tickets, insurance or visas. Tools give you information and send you to official or partner sites to complete anything. Some partner links earn us a commission; it never changes your price. <a href="{{ route('affiliate-disclosure') }}" class="text-primary font-semibold">How we earn</a>
    </div>
</div>
@endsection

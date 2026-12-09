@extends('layouts.admin')
@section('title', 'Operations')
@section('heading', 'Operations')

@section('content')
@php
    $failingChecks = collect($checks)->where('ok', false)->count();
    $warnChecks = collect($checks)->filter(fn ($c) => $c['ok'] === null)->count();
@endphp

<div class="grid gap-4 sm:grid-cols-3 mb-5">
    <a href="{{ route('admin.ops.errors.index') }}" class="card p-5 hover:border-danger/30 transition">
        <p class="text-xs text-muted">Open incidents</p>
        <p class="font-display text-3xl font-bold {{ $openErrors > 0 ? 'text-danger' : 'text-success' }}">{{ number_format($openErrors) }}</p>
        <p class="text-xs text-primary mt-1">Open error inbox →</p>
    </a>
    <a href="{{ route('admin.ops.errors.index', ['status' => 'all']) }}" class="card p-5 hover:border-warning/30 transition">
        <p class="text-xs text-muted">Error occurrences, last 24 h</p>
        <p class="font-display text-3xl font-bold">{{ number_format($errors24h) }}</p>
        <p class="text-xs text-primary mt-1">See all errors →</p>
    </a>
    <div class="card p-5">
        <p class="text-xs text-muted">Health checks</p>
        <p class="font-display text-3xl font-bold {{ $failingChecks ? 'text-danger' : ($warnChecks ? 'text-warning' : 'text-success') }}">
            {{ count($checks) - $failingChecks - $warnChecks }}/{{ count($checks) }}
        </p>
        <p class="text-xs text-muted mt-1">{{ $failingChecks }} failing · {{ $warnChecks }} warnings</p>
    </div>
</div>

<div class="grid gap-5 lg:grid-cols-3">
    <div class="lg:col-span-2 space-y-5">
        <div class="card p-5">
            <h2 class="font-display font-bold mb-3">Health checks</h2>
            <ul class="divide-y divide-slate-100">
                @foreach ($checks as $c)
                    <li class="py-2.5 flex items-start gap-3 text-sm">
                        @if ($c['ok'] === true)
                            <i data-lucide="check-circle-2" class="w-5 h-5 text-success shrink-0" aria-hidden="true"></i><span class="sr-only">OK:</span>
                        @elseif ($c['ok'] === false)
                            <i data-lucide="x-circle" class="w-5 h-5 text-danger shrink-0" aria-hidden="true"></i><span class="sr-only">Failing:</span>
                        @else
                            <i data-lucide="alert-triangle" class="w-5 h-5 text-warning shrink-0" aria-hidden="true"></i><span class="sr-only">Warning:</span>
                        @endif
                        <div class="min-w-0">
                            <p class="font-medium">{{ $c['name'] }}</p>
                            <p class="text-xs text-muted break-words">{{ \Illuminate\Support\Str::limit($c['detail'], 300) }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="card p-5">
            <h2 class="font-display font-bold mb-1">Travel provider APIs, last 24 h</h2>
            <p class="text-xs text-muted mb-3">Live search calls to provider APIs. A high error rate usually means an expired key or a changed endpoint.</p>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-left text-muted border-b border-slate-100">
                        <tr><th class="py-2 pr-3 font-semibold">Provider</th><th class="py-2 pr-3 font-semibold text-right">Calls</th><th class="py-2 pr-3 font-semibold text-right">Errors</th><th class="py-2 pr-3 font-semibold text-right">Error rate</th><th class="py-2 pr-3 font-semibold text-right">Avg ms</th><th class="py-2 font-semibold text-right">Max ms</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($providerHealth as $row)
                            @php $rate = (int) $row->calls > 0 ? (int) $row->errors / (int) $row->calls * 100 : 0; @endphp
                            <tr class="border-b border-slate-50">
                                <td class="py-2 pr-3">{{ $row->provider?->name ?? 'Deleted provider #'.$row->provider_id }}</td>
                                <td class="py-2 pr-3 text-right">{{ number_format((int) $row->calls) }}</td>
                                <td class="py-2 pr-3 text-right">{{ number_format((int) $row->errors) }}</td>
                                <td class="py-2 pr-3 text-right font-semibold {{ $rate >= 20 ? 'text-danger' : ($rate >= 5 ? 'text-warning' : 'text-success') }}">{{ number_format($rate, 1) }}%</td>
                                <td class="py-2 pr-3 text-right">{{ number_format((float) $row->avg_ms) }}</td>
                                <td class="py-2 text-right">{{ number_format((float) $row->max_ms) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-6 text-center text-muted">No provider API calls in the last 24 hours.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card p-5">
            <div class="flex justify-between items-center mb-3">
                <h2 class="font-display font-bold">AI providers, last 24 h</h2>
                @if (auth()->user()->hasPermission('settings.manage'))
                    <a href="{{ route('admin.ai-providers.index') }}" class="text-sm text-primary hover:underline">Manage</a>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-left text-muted border-b border-slate-100">
                        <tr><th class="py-2 pr-3 font-semibold">Provider</th><th class="py-2 pr-3 font-semibold">Status</th><th class="py-2 pr-3 font-semibold text-right">Calls</th><th class="py-2 pr-3 font-semibold text-right">Errors</th><th class="py-2 font-semibold text-right">Avg ms</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($aiHealth as $h)
                            <tr class="border-b border-slate-50">
                                <td class="py-2 pr-3">{{ $h['provider']->name }} <span class="text-xs text-muted font-mono">{{ $h['provider']->model }}</span></td>
                                <td class="py-2 pr-3">
                                    @if (! $h['provider']->is_active)
                                        <span class="pill pill-muted">Disabled</span>
                                    @elseif (! $h['provider']->hasKey())
                                        <span class="pill pill-deal">No key</span>
                                    @else
                                        <span class="pill pill-cashback">Active</span>
                                    @endif
                                </td>
                                <td class="py-2 pr-3 text-right">{{ number_format($h['calls']) }}</td>
                                <td class="py-2 pr-3 text-right {{ $h['errors'] > 0 ? 'text-danger font-semibold' : '' }}">{{ number_format($h['errors']) }}</td>
                                <td class="py-2 text-right">{{ number_format($h['avg_ms']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-muted">No AI providers configured.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card p-5">
            <h2 class="font-display font-bold mb-1">Failed jobs</h2>
            <p class="text-xs text-muted mb-3">Latest 10. Retry with <code>php artisan queue:retry &lt;uuid&gt;</code> after fixing the cause.</p>
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse ($failedJobs as $job)
                    <li class="py-2.5">
                        <div class="flex flex-wrap justify-between gap-2">
                            <span class="font-mono text-xs">#{{ $job->id }} · {{ $job->queue }}</span>
                            <span class="text-xs text-muted">{{ $job->failed_at ? \Illuminate\Support\Carbon::parse($job->failed_at)->diffForHumans() : '—' }}</span>
                        </div>
                        <p class="text-xs text-danger break-words mt-0.5">{{ \Illuminate\Support\Str::limit(trim(explode("\n", (string) $job->exception)[0]), 240) }}</p>
                        @if (! empty($job->uuid))<p class="text-[11px] text-muted font-mono mt-0.5">{{ $job->uuid }}</p>@endif
                    </li>
                @empty
                    <li class="py-6 text-center text-muted">No failed jobs.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <aside class="card p-5 h-fit">
        <h2 class="font-display font-bold mb-3 flex items-center gap-2"><i data-lucide="book-open" class="w-4 h-4 text-brand"></i> Runbook</h2>
        <div class="space-y-4 text-sm">
            <div>
                <h3 class="font-semibold">Database down</h3>
                <ul class="list-disc pl-5 text-muted text-xs space-y-1 mt-1">
                    <li>Check the DB server is running and reachable from the app host.</li>
                    <li>Verify DB_HOST, DB_DATABASE, DB_USERNAME and DB_PASSWORD in <code>.env</code>, then run <code>php artisan config:clear</code>.</li>
                    <li>Check disk space and the max connections limit on the DB server.</li>
                </ul>
            </div>
            <div>
                <h3 class="font-semibold">Cache failing</h3>
                <ul class="list-disc pl-5 text-muted text-xs space-y-1 mt-1">
                    <li>If using Redis, confirm the Redis service is up and REDIS_HOST/password are correct.</li>
                    <li>Temporarily set CACHE_STORE=file or database to keep the site running.</li>
                    <li>Run <code>php artisan cache:clear</code> once it is reachable again.</li>
                </ul>
            </div>
            <div>
                <h3 class="font-semibold">Queue stuck or jobs failing</h3>
                <ul class="list-disc pl-5 text-muted text-xs space-y-1 mt-1">
                    <li>Make sure a worker is running (<code>php artisan queue:work</code> under Supervisor or similar).</li>
                    <li>Read the first failed job's exception above and fix the cause.</li>
                    <li>Retry with <code>php artisan queue:retry all</code>, then restart workers with <code>php artisan queue:restart</code> after deploys.</li>
                </ul>
            </div>
            <div>
                <h3 class="font-semibold">AI not answering</h3>
                <ul class="list-disc pl-5 text-muted text-xs space-y-1 mt-1">
                    <li>Open AI providers and press Test on each active provider.</li>
                    <li>Check for expired keys, exhausted credits or a reached daily token limit.</li>
                    <li>Enable a second provider with a different priority so fallback works.</li>
                </ul>
            </div>
            <div>
                <h3 class="font-semibold">Payments failing</h3>
                <ul class="list-disc pl-5 text-muted text-xs space-y-1 mt-1">
                    <li>Check the gateway's status page and dashboard for declined or failed attempts.</li>
                    <li>Verify the gateway keys in Settings → payments (or .env) and that the gateway is listed in the enabled gateways; test-mode keys do not take real payments.</li>
                    <li>If a partner paid but the status did not update, confirm in the gateway dashboard and set the payment status by hand on the application.</li>
                </ul>
            </div>
        </div>
    </aside>
</div>
@endsection

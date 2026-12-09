{{-- Rendered by mPDF (limited CSS: tables + simple block styles only). --}}
@php $cur = $trip['currency'] === 'INR' ? 'Rs. ' : $trip['currency'].' '; @endphp
<html>
<head>
<meta charset="utf-8">
<style>
    body { font-family: sans-serif; color: #1E293B; font-size: 10.5pt; }
    h1 { font-size: 20pt; margin: 0 0 4px 0; color: #0B1220; }
    h2 { font-size: 12.5pt; margin: 14px 0 6px 0; color: #0F62FE; border-bottom: 1px solid #E2E8F0; padding-bottom: 3px; }
    .muted { color: #64748B; }
    .brand { color: #00B8A9; font-weight: bold; }
    table { width: 100%; border-collapse: collapse; }
    td { vertical-align: top; padding: 4px 6px; border-bottom: 0.5px solid #F1F5F9; }
    .time { width: 13%; color: #64748B; }
    .type { width: 12%; color: #009688; font-size: 9pt; text-transform: uppercase; }
    .cost { width: 15%; text-align: right; }
    .box { background: #F8FAFC; padding: 8px 10px; }
    .small { font-size: 8.5pt; }
</style>
</head>
<body>
    <p class="brand">{{ $siteName }}</p>
    <h1>{{ $trip['title'] }}</h1>
    <p class="muted">
        {{ $trip['destination'] }}@if ($trip['origin']) · from {{ $trip['origin'] }}@endif
        · {{ $trip['days_count'] }} days · {{ $trip['travellers'] }} travellers
        @if ($trip['start_date']) · {{ \Illuminate\Support\Carbon::parse($trip['start_date'])->format('d M Y') }}@if ($trip['end_date']) – {{ \Illuminate\Support\Carbon::parse($trip['end_date'])->format('d M Y') }}@endif @endif
    </p>

    <table class="box" style="margin-top:8px">
        <tr>
            <td>Budget<br><b>{{ $trip['budget'] !== null ? $cur.number_format($trip['budget']) : '—' }}</b></td>
            <td>Estimated plan cost<br><b>{{ $cur }}{{ number_format($trip['totals']['estimated']) }}</b></td>
            <td>Spent so far<br><b>{{ $cur }}{{ number_format($trip['totals']['spent']) }}</b></td>
        </tr>
    </table>

    @foreach ($trip['days'] as $day)
        <h2>Day {{ $day['day'] }} — {{ $day['title'] }}@if ($day['date']) <span class="muted small">({{ \Illuminate\Support\Carbon::parse($day['date'])->format('D, d M') }})</span>@endif</h2>
        @if (count($day['items']))
            <table>
                @foreach ($day['items'] as $item)
                    <tr>
                        <td class="time">{{ $item['time'] ?? '' }}</td>
                        <td class="type">{{ $item['type'] }}</td>
                        <td>
                            <b>{{ $item['title'] }}</b>
                            @if ($item['location'])<br><span class="muted small">{{ $item['location'] }}</span>@endif
                            @if ($item['notes'])<br><span class="small">{{ $item['notes'] }}</span>@endif
                            @if ($item['booking_ref'] || $item['booking_provider'])<br><span class="small">Booking: {{ $item['booking_provider'] }} {{ $item['booking_ref'] }} ({{ $item['booking_status'] }})</span>@endif
                        </td>
                        <td class="cost">{{ $item['est_cost'] !== null ? $cur.number_format($item['est_cost']) : '' }}</td>
                    </tr>
                @endforeach
            </table>
        @else
            <p class="muted">Free day.</p>
        @endif
    @endforeach

    @if (count($trip['checklist']))
        <h2>Checklist</h2>
        <table>
            @foreach ($trip['checklist'] as $c)
                <tr><td style="width:6%">{{ $c['checked'] ? '[x]' : '[ ]' }}</td><td>{{ $c['title'] }} <span class="muted small">({{ $c['kind'] }})</span></td></tr>
            @endforeach
        </table>
    @endif

    @if (count($trip['tips']))
        <h2>Tips</h2>
        @foreach ($trip['tips'] as $t)<p>• {{ $t }}</p>@endforeach
    @endif

    @if (count($trip['expenses']))
        <h2>Expenses</h2>
        <table>
            @foreach ($trip['expenses'] as $e)
                <tr><td>{{ $e['spent_on'] }}</td><td>{{ $e['title'] }} <span class="muted small">({{ $e['category'] }})</span></td><td class="cost">{{ $cur }}{{ number_format($e['amount'], 2) }}</td></tr>
            @endforeach
        </table>
    @endif

    <p class="muted small" style="margin-top:16px">Costs are estimates for planning. Check prices, timings and availability on the partner site before booking. {{ $siteName }} does not sell travel. Made free at {{ $domain }}.</p>
</body>
</html>

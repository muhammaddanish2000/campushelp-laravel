@extends('tickets.layout')
@section('title', 'SLA report')
@section('content')
<style>
.report-head,.report-head form,.metric-row{display:flex;flex-wrap:wrap;align-items:center;gap:12px;justify-content:space-between}
.report-head form{align-items:end}.report-head label{margin:0;font-size:14px}
.report-head input{padding:7px}.report-head h1{margin:4px 0}
.report-head{margin:14px 0 22px}.report-head strong{font-size:12px;letter-spacing:2px;color:#32618e}
.metrics{display:grid;gap:16px;grid-template-columns:repeat(2,minmax(0,1fr));margin:18px 0}
.metric-value{font-size:34px;letter-spacing:-1px;font-weight:700}
.band{display:flex;background:#edf1f6;border-radius:8px;height:10px;overflow:hidden;margin:16px 0}
.breakdown{width:100%;border-collapse:collapse;font-size:14px}
.breakdown th,.breakdown td{padding:12px 8px;border-bottom:1px solid #e3eaf2;text-align:right}
.breakdown th:first-child{text-align:left}.breakdown thead{background:#f2f6fa}
.breakdown tfoot{font-weight:700}.scroll{overflow:auto}.breakdown th{white-space:nowrap}
.summary{background:#113354;color:white;border-radius:12px;padding:16px 22px}
@media(max-width:680px){.metrics{grid-template-columns:1fr}.report-head form{justify-content:start}.report-head input{max-width:185px}}
</style>
@php
    $all = $stats['all'];
    $rate = function ($row) {
        $n = $row['met'] + $row['missed'];
        return $n ? number_format(100 * $row['met'] / $n, 1).'%' : '—';
    };
@endphp
<div class="report-head">
    <div>
        <strong>ADMINISTRATION</strong>
        <h1>SLA compliance</h1>
        <small>Updated {{ $now->setTimezone($zone)->format('d M Y, H:i') }} · {{ $zone }}</small>
    </div>
    <form method="get" action="{{ route('admin.sla') }}">
        <label>Ticket creation month<input type="month" name="month" value="{{ $month }}" required></label>
        <button>Apply</button>
    </form>
</div>
<div class="summary metric-row">
    <b>{{ $all['total'] }} {{ \Illuminate\Support\Str::plural('ticket', $all['total']) }} opened</b>
    <span>{{ $all['escalated'] }} escalated at least once</span>
</div>
@if (!$all['total'])
    <p role="status">No tickets opened this month. Try a different month.</p>
@endif
<div class="metrics">
@foreach (['response' => 'First response', 'resolution' => 'Resolution'] as $key => $title)
    @php($row = $all[$key])
    <article>
        <h2>{{ $title }}</h2>
        <div class="metric-row">
            <span class="metric-value">{{ $rate($row) }}</span>
            <small>{{ $row['met'] + $row['missed'] }} assessed</small>
        </div>
        <div class="band" aria-hidden="true">
            @foreach (['met'=>'#158067','missed'=>'#bd3f4a','pending'=>'#d39a23','excluded'=>'#adbccc'] as $field=>$color)
                <span style="background:{{ $color }};width:{{ 100 * $row[$field] / max(1, $all['total']) }}%"></span>
            @endforeach
        </div>
        <div class="metric-row">
            <b style="color:#12694e">{{ $row['met'] }} met</b>
            <b style="color:#a02c42">{{ $row['missed'] }} missed</b>
            <span>{{ $row['pending'] }} pending</span>
            <span>{{ $row['excluded'] }} untargeted</span>
        </div>
    </article>
@endforeach
</div>
<article>
    <h2>Performance by priority</h2>
    <div class="scroll" tabindex="0" role="region" aria-label="Priority breakdown">
        <table class="breakdown">
            <thead><tr><th>Priority</th><th>Tickets</th><th>Response met</th><th>Resolution met</th><th>Escalated</th></tr></thead>
            <tbody>
            @foreach (['critical','high','medium','low'] as $priority)
                @php($group = $stats[$priority])
                <tr><th scope="row">{{ ucfirst($priority) }}</th><td>{{ $group['total'] }}</td>
                <td>{{ $rate($group['response']) }}</td><td>{{ $rate($group['resolution']) }}</td><td>{{ $group['escalated'] }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <p>Compliance = met ÷ (met + missed). A dash means no assessed targets.</p>
    <small>Current outcomes for non-archived tickets opened in the selected month. Pending targets and missing deadlines are excluded. A completed ticket with a response deadline but no public staff reply counts as missed. Recorded breaches remain missed after reopening.</small>
</article>
@endsection

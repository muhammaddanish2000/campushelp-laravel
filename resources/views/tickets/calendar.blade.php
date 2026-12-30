@extends('tickets.layout')
@section('title', 'Service calendar')
@section('content')
<style>
.cal-intro{margin:22px 0}.cal-intro h1{margin:0}
.cal-shift{background:#123960;color:white;padding:18px 22px;border-radius:12px;margin:18px 0}
.cal-shift small{color:#d1e2f6}
.week{display:grid;grid-template-columns:repeat(7,1fr);gap:5px;margin:16px 0}
.week span{background:#edf1f6;color:#53677f;border-radius:7px;padding:8px 0;text-align:center;font-size:12px}
.week .open{background:#d7f3ea;color:#115e50;font-weight:700}
.holiday{border-top:1px solid #dce4ee;display:flex;align-items:center;gap:14px;padding:14px 0}
.holiday time{background:#edf4fc;color:#14375e;padding:6px;border-radius:8px;min-width:60px;text-align:center;font-size:13px}
.holiday form{margin-left:auto}.holiday button{background:white;color:#9d263c;border-color:#e6bdc6;font-size:13px;padding:6px 10px}
.holiday button:hover{background:#fff0ef}
</style>
<div class="cal-intro"><small>ADMINISTRATION &nbsp; / &nbsp; SERVICE LEVELS</small>
<h1>Service calendar</h1>Closures apply to new tickets only.</div>
<div class="cal-shift">
    <strong>{{ config('sla.calculation.opens') }} – {{ config('sla.calculation.closes') }} · {{ config('sla.timezone') }}</strong>
    <small>Business hours apply to {{ config('sla.calculation.mode') === 'mixed' ? implode(', ', config('sla.calculation.business_priorities')) : 'no' }} priorities. Other priorities run 24/7.</small>
</div>
<div class="columns">
<article>
    <h2>Weekly hours</h2>
    <div class="week">
        @foreach(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $day)
            @php($active = in_array($loop->iteration, config('sla.calculation.weekdays'), true))
            <span class="{{ $active ? 'open' : '' }}">{{ $day }}<br>{{ $active ? 'Open' : 'Off' }}</span>
        @endforeach
    </div>
    <h2>Closure dates ({{ $holidays->count() }})</h2>
    @forelse($holidays as $holiday)
        @php($date = \Carbon\CarbonImmutable::parse($holiday->closed_on))
        <div class="holiday">
            <time datetime="{{ $holiday->closed_on }}">{{ $date->format('d M') }}<br>{{ $date->year }}</time>
            <div><strong>{{ $holiday->name }}</strong><small>{{ $date->format('l') }} · {{ $holiday->replacement ? 'Replacement day' : 'Closure' }}</small></div>
            <form action="{{ route('calendar.destroy', $holiday->id) }}" method="post" onsubmit="return confirm('Remove this date for future tickets?')">
                @csrf
                @method('DELETE')
                <button aria-label="Remove {{ $holiday->closed_on }}">Remove</button>
            </form>
        </div>
    @empty
        <p>No closures yet. Only the weekly schedule applies.</p>
    @endforelse
</article>
<aside>
    <h2>Add a closure</h2>
    <form method="post" action="{{ route('calendar.store') }}">
        @csrf
        <label>Closure date<input name="closed_on" type="date" required value="{{ old('closed_on') }}"></label>
        <label>Name<input name="name" placeholder="e.g. Campus holiday" maxlength="100" required value="{{ old('name') }}"></label>
        <label><input type="checkbox" name="replacement" value="1" @checked(old('replacement'))> Replacement day</label>
        <button>Add closure</button>
    </form>
    <hr><small>Enter each observed date separately. Replacement days are never inferred automatically.</small>
</aside>
</div>
@endsection

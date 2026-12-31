@extends('tickets.layout')
@section('title', 'SLA settings')
@section('content')
<style>
.policy-head,.policy-actions,.policy-history summary{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.policy-head{margin:18px 0}.policy-head h1{margin:2px 0}.policy-head small{letter-spacing:2px;font-size:12px}
.policy-chip{background:#d9f1e9;color:#095b47;padding:6px 14px;border-radius:24px;font-size:14px;font-weight:650}
.policy-intro{margin:-6px 0 18px;color:#49627f}
.policy-grid{display:grid;grid-template-columns:1.1fr repeat(3,1fr);align-items:center;gap:16px;border-top:1px solid #dae2ed;padding:14px 0}
.policy-grid label{margin:0;font-size:14px}.policy-grid input{font-size:16px;font-weight:400;min-width:0}
.policy-grid b{border-left:4px solid var(--mark);padding-left:10px}
.policy-grid small{margin-left:14px}.policy-actions button:first-child{background:white;color:#154477}
.policy-history{margin:20px 0}.policy-history details{border-top:1px solid #dce4ee;padding:12px 0}
.policy-history summary{cursor:pointer;color:#17598f}.policy-history summary:after{content:"+"}.policy-history details[open] summary:after{content:"−"}
.policy-history summary small{margin-right:auto}.policy-history p{margin:8px 0}
@media(max-width:740px){.policy-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.policy-grid label:last-child{grid-column:1/-1}.policy-actions button{width:100%}}
</style>
<div class="policy-head">
    <div><small>ADMINISTRATION</small><h1>SLA settings</h1></div>
    <span class="policy-chip">{{ $version ? "Active version $version" : 'Configuration defaults' }}</span>
</div>
<article>
    <h2>Priority targets</h2>
    <p class="policy-intro">Changes apply to new tickets only. Enter 1–43,200 minutes. Resolution must allow at least as much time as the first response.</p>
    @if(!config('sla.enabled'))<p class="note">SLA is disabled. New tickets will have no deadlines until it is enabled.</p>@endif
    @if($errors->has('version'))
        <a href="{{ route('sla.settings') }}">Load latest settings</a>
    @else
    <form method="post" action="{{ route('sla.settings.update') }}" id="policy">
        @csrf
        @method('PUT')
        <input type="hidden" name="version" value="{{ old('version', $version) }}">
        @foreach(\App\Services\SlaPolicyStore::PRIORITIES as $key)
            <div class="policy-grid" role="group" aria-label="{{ ucfirst($key) }}">
                <div><b style="--mark:{{ config('sla.priorities.'.$key.'.colour') }}">{{ ucfirst($key) }}</b>
                    <small>{{ config('sla.calculation.mode') === 'mixed' && in_array($key, config('sla.calculation.business_priorities'), true) ? 'Business hours' : '24/7' }}</small>
                </div>
                @foreach(['first_response_minutes'=>'First reply (min)', 'resolution_minutes'=>'Resolution (min)', 'warning_percentage'=>'Warning (%)'] as $field=>$label)
                    <label>{{ $label }}
                        <input type="number" min="1" max="{{ $field === 'warning_percentage' ? 99 : 43200 }}" required
                            aria-label="{{ ucfirst($key).' '.$label }}" name="targets[{{ $key }}][{{ $field }}]"
                            data-default="{{ $defaults[$key][$field] }}"
                            value="{{ old('targets.'.$key.'.'.$field, $targets[$key][$field]) }}">
                    </label>
                @endforeach
            </div>
        @endforeach
        <small>Warnings use elapsed time to the calculated deadline. Working hours are shown on the Calendar page.</small>
        <hr>
        <label>Reason for change
            <input name="reason" required maxlength="200" value="{{ old('reason') }}" placeholder="Explain why the service target is changing">
        </label>
        <div class="policy-actions">
            <button type="button" id="defaults">Load defaults</button>
            <button>Save targets</button>
        </div>
        <small id="feedback" role="status"></small>
    </form>
    <script>
    document.getElementById('defaults').addEventListener('click', () => {
        document.querySelectorAll('#policy [data-default]').forEach(el => el.value = el.dataset.default);
        document.getElementById('feedback').textContent = 'Defaults loaded. Review and save to apply them.';
    });
    </script>
    @endif
</article>
<article class="policy-history">
    <h2>Change history</h2>
    @forelse($history as $row)
        <details>
            <summary><strong>Version {{ $row->id }}</strong>
                <small>{{ $row->editor ?? 'Former administrator' }} · {{ \Carbon\CarbonImmutable::parse($row->created_at)->timezone(config('sla.timezone'))->format('d M Y, H:i T') }}</small>
            </summary>
            <p>{{ $row->reason }}</p>
            @foreach(json_decode($row->targets, true) as $key=>$values)
                <small>{{ ucfirst($key) }} · Reply {{ $values['first_response_minutes'] }} min · Resolution {{ $values['resolution_minutes'] }} min · Warning {{ $values['warning_percentage'] }}%</small>
            @endforeach
        </details>
    @empty
        <small>No changes yet. The current targets come from config/sla.php.</small>
    @endforelse
    <div class="paging">
        @if($history->previousPageUrl())<a href="{{ $history->previousPageUrl() }}">Newer</a>@endif
        @if($history->nextPageUrl())<a href="{{ $history->nextPageUrl() }}">Older</a>@endif
    </div>
</article>
@endsection

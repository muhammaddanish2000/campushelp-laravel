@once
<style>
.sla{font-size:14px;margin:12px 0 4px;line-height:1.5}
.sla-panel{padding:16px;background:#f6f9fd;border:1px solid #dde7f1;border-radius:12px;margin:20px 0}
.sla h3{font-size:16px;margin:0}
.sla-metric+.sla-metric,.sla-history{border-top:1px solid #dce4ee;margin-top:16px;padding-top:14px}
.sla-line{display:flex;align-items:center;justify-content:space-between;gap:6px;flex-wrap:wrap;margin:8px 0}
.sla small{font-size:13px}
.sla-badge{padding:3px 10px;background:var(--bg);color:var(--ink);border-radius:16px;font-weight:650;font-size:12px}
.sla progress{display:block;width:100%;appearance:none;border:0;border-radius:8px;background:#dae4ee;height:6px;overflow:hidden}
.sla progress::-webkit-progress-bar{background:#dae4ee}
.sla progress::-webkit-progress-value{background:var(--ink);border-radius:8px}
.sla progress::-moz-progress-bar{background:var(--ink)}
.sla-clock{font-variant-numeric:tabular-nums;font-weight:650;color:var(--ink)}
.sla-history ol{padding:0 0 0 16px;margin:8px 0 0;border-left:2px solid #c7d9ea}
.sla-history li{margin:10px 0;list-style:none;position:relative}
.sla-history li:before{content:"";position:absolute;left:-21px;top:7px;width:8px;height:8px;background:#195989;border-radius:50%}
</style>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const palette = @json(config('sla.indicators'));
    const offset = {{ now()->getTimestamp() }} * 1000 - Date.now();
    const clocks = document.querySelectorAll('[data-sla-clock]');
    function tick() {
        const now = Math.floor((Date.now() + offset) / 1000);
        clocks.forEach(el => {
            const {start, due, warning} = el.dataset;
            const remaining = due - now;
            const percent = Math.min(100, Math.max(0, 100 * (now - start) / Math.max(1, due - start)));
            const state = remaining < 0 ? 'overdue' : percent >= warning ? 'warning' : 'on_track';
            const theme = palette[state];
            el.style.setProperty('--ink', theme.colour);
            el.style.setProperty('--bg', theme.background);
            el.querySelector('.sla-badge').textContent = theme.label;
            el.querySelector('progress').value = percent;
            const seconds = Math.abs(remaining);
            const time = [Math.floor(seconds / 3600), Math.floor(seconds / 60) % 60, seconds % 60]
                .map(v => String(v).padStart(2, '0')).join(':');
            el.querySelector('.sla-clock').textContent = time + (remaining < 0 ? ' overdue' : ' left');
        });
    }
    if (clocks.length) {
        tick();
        setInterval(tick, 1000);
    }
});
</script>
@endonce

@php
    $zone = config('sla.timezone', 'Asia/Kuala_Lumpur');
    $finished = in_array($record->status, config('sla.statuses.completed'), true);
    $end = $record->resolved_at ?? $record->closed_at;
    $threshold = $record->sla_warning_percent ?? config("sla.priorities.{$record->priority}.warning_percentage", 75);
    $metrics = [];
    if ($detail && config('sla.monitoring.track_first_response')) {
        $metrics[] = ['First response', $record->first_response_due_at, $record->first_response_at, $record->first_response_breached_at];
    }
    if (config('sla.monitoring.track_resolution')) {
        $metrics[] = ['Resolution', $record->sla_due_at, $finished ? $end : null, $record->resolution_breached_at];
    }
@endphp

<section class="sla {{ $detail ? 'sla-panel' : '' }}" aria-label="Service levels">
    @if ($detail)
        <h3>Service levels</h3>
    @endif
    @if (!config('sla.enabled'))
        <small>SLA disabled</small>
    @else
        @foreach ($metrics as [$title, $deadline, $actual, $breach])
            @if (!$deadline)
                <div class="sla-metric"><small>{{ $title }} · No target recorded</small></div>
                @continue
            @endif
            @php
                $start = $record->created_at->getTimestamp();
                $due = $deadline->getTimestamp();
                $stop = ($actual ?? ($finished ? $end : null) ?? now())->getTimestamp();
                $percent = min(100, max(0, 100 * ($stop - $start) / max(1, $due - $start)));
                $live = !$actual && !$finished;
                $late = $breach || $stop > $due;
                $state = $late ? 'overdue' : ($live ? ($percent >= $threshold ? 'warning' : 'on_track') : 'completed');
                $theme = config("sla.indicators.$state");
                $label = $live ? $theme['label'] : ($actual ? ($late ? 'Completed late' : 'Completed on time') : ($late ? 'Missed target' : 'No reply recorded'));
            @endphp
            <div class="sla-metric" style="--ink:{{ $theme['colour'] }};--bg:{{ $theme['background'] }}"
                 @if($live) data-sla-clock data-start="{{ $start }}" data-due="{{ $due }}" data-warning="{{ $threshold }}" @endif>
                <div class="sla-line">
                    <strong>{{ $title }}</strong>
                    <span class="sla-badge">{{ $label }}</span>
                </div>
                <progress max="100" value="{{ $percent }}" aria-label="{{ $title }} time used"></progress>
                <div class="sla-line">
                    <small>Due {{ $deadline->copy()->timezone($zone)->format('d M Y, H:i') }} {{ $zone === 'Asia/Kuala_Lumpur' ? 'MYT' : $zone }}</small>
                    @if($live)<span class="sla-clock"></span>@endif
                </div>
                @if($actual && $detail)
                    <small>Recorded {{ $actual->copy()->timezone($zone)->format('d M Y, H:i') }} local time</small>
                @endif
            </div>
        @endforeach
    @endif
    @if($detail && $canManage)
        @php($events = $record->escalations()->get())
        <div class="sla-history">
            <h3>Escalation history</h3>
            @if($events->isEmpty())
                <small>No escalations recorded</small>
            @else
                <strong>Latest level {{ $events->max('level') }}</strong>
                <ol>
                    @foreach ($events as $event)
                        <li>Level {{ $event->level }} · {{ config("sla.escalation.levels.{$event->level}.name", 'Escalation') }}
                            <small>{{ $event->escalated_at->copy()->timezone($zone)->format('d M Y, H:i') }} {{ $zone }}</small>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    @endif
</section>

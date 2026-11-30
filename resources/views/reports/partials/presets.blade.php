{{-- Quick date ranges. Params: $fromName, $toName, $from, $to --}}
<div class="rpt-presets">
    <span class="lbl">Quick range</span>
    @foreach(\App\Support\ReportDates::presets() as $key => $p)
        <a class="rpt-chip {{ $from === $p['from'] && $to === $p['to'] ? 'active' : '' }}"
           href="{{ request()->fullUrlWithQuery([$fromName => $p['from'], $toName => $p['to']]) }}">{{ $p['label'] }}</a>
    @endforeach
</div>

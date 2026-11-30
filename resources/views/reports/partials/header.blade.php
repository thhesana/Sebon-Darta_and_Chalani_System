{{-- Params: $title (Nepali), $subtitle --}}
<div class="rpt-head no-print">
    <div>
        <div class="rpt-title">{{ $title }}</div>
        <div class="rpt-sub">{{ $subtitle }}</div>
    </div>
    <nav class="rpt-switch" aria-label="Report type">
        <a href="{{ route('darta.report') }}" class="{{ request()->routeIs('darta.report') ? 'active' : '' }}">📥 Darta Report</a>
        <a href="{{ route('chalani.report') }}" class="{{ request()->routeIs('chalani.report') ? 'active' : '' }}">📤 Chalani Report</a>
    </nav>
</div>

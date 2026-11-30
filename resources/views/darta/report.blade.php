@extends('layouts.app')

@section('title', 'Darta Report')
@section('lang', 'ne')

@section('content')
@include('reports.partials.styles')

@php
    $fyName = '';
    foreach ($fyList as $f) {
        if ((string) $f->fiscal_year_master_id === (string) $fyFilter) { $fyName = $f->fy; break; }
    }
    $rangeBs = $dartaMitiTo !== '' && $dartaMitiTo !== $dartaMitiFrom
        ? \App\Support\NepaliDate::adToBs($dartaMitiFrom, '…').' देखि '.\App\Support\NepaliDate::adToBs($dartaMitiTo, '…').' सम्म'
        : \App\Support\NepaliDate::adToBs($dartaMitiFrom, '…');
@endphp

<div class="rpt">

    @include('reports.partials.header', [
        'title' => 'चिठी पुर्जी दर्ता किताब',
        'subtitle' => 'Darta Report — incoming letters registered in the selected period',
    ])

    @if(!empty($sqlErrors))
        <div class="rpt-error no-print"><strong>Database error:</strong> @foreach($sqlErrors as $e){{ $e }} @endforeach</div>
    @endif

    @if(request()->has('debug'))
        <div class="rpt-error no-print" style="font-family:var(--ff-mono);font-size:12px;background:#fffbeb;border-color:#fcd34d;color:#92400e;">
            FY: {{ count($fyList) }} rows {{ implode(' ', $fyErrors) }} ·
            Office: {{ count($officeList) }} rows {{ implode(' ', $officeErrors) }} ·
            Users: {{ count($userList) }} rows {{ implode(' ', $userErrors) }} ·
            DB: {{ $dbConnected ? 'connected' : 'NOT connected' }}
        </div>
    @endif

    {{-- ── Filters ───────────────────────────────────────── --}}
    <div class="rpt-card rpt-filters no-print">
        <form method="GET" action="{{ route('darta.report') }}" data-rpt-form>

            @include('reports.partials.presets', [
                'fromName' => 'darta_miti_from', 'toName' => 'darta_miti_to',
                'from' => $dartaMitiFrom, 'to' => $dartaMitiTo,
            ])

            <div class="rpt-grid">
                <div class="rpt-field">
                    <label>From <span class="nep">(दर्ता मिति देखि)</span></label>
                    <input type="date" name="darta_miti_from" class="rpt-input" value="{{ $dartaMitiFrom }}">
                </div>
                <div class="rpt-field">
                    <label>To <span class="nep">(सम्म)</span></label>
                    <input type="date" name="darta_miti_to" class="rpt-input" value="{{ $dartaMitiTo }}">
                </div>
                <div class="rpt-field">
                    <label>Fiscal Year <span class="nep">(आ.व.)</span></label>
                    <select name="fy" class="rpt-select" data-placeholder="— All years —">
                        <option value=""></option>
                        @foreach($fyList as $f)
                            <option value="{{ $f->fiscal_year_master_id }}" {{ (string) $fyFilter === (string) $f->fiscal_year_master_id ? 'selected' : '' }}>{{ $f->fy }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="rpt-field">
                    <label>Entered By <span class="nep">(प्रविष्टकर्ता)</span></label>
                    <select name="darta_user" class="rpt-select" data-placeholder="— All users —">
                        <option value=""></option>
                        @foreach($userList as $u)
                            <option value="{{ $u->darta_user_id }}" {{ (string) $userFilter === (string) $u->darta_user_id ? 'selected' : '' }}>{{ $u->username }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="rpt-field span-2">
                    <label>Search</label>
                    <input type="search" name="search" class="rpt-input" value="{{ $search }}"
                           placeholder="Darta no., subject or patra sankhya…" autocomplete="off">
                </div>
                <div class="rpt-field span-2">
                    <label>Sender Office <span class="nep">(पठाउने कार्यालय)</span></label>
                    <select name="office" class="rpt-select" data-bilingual data-placeholder="— All offices —">
                        <option value=""></option>
                        @foreach($officeList as $o)
                            <option value="{{ $o->OfficeList_id }}" data-eng="{{ $o->officeList_engName }}" data-nep="{{ $o->officeList_NepaliName }}"
                                {{ (string) $officeFilter === (string) $o->OfficeList_id ? 'selected' : '' }}>{{ $o->officeDisplayName }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="rpt-actions">
                <span class="hint">Dates are in BS (Bikram Sambat). No date selected = yesterday.</span>
                <a href="{{ route('darta.report') }}" class="rpt-btn rpt-btn-ghost">↺ Reset</a>
                <button type="submit" class="rpt-btn rpt-btn-primary">🔍 Search</button>
            </div>
        </form>
    </div>

    {{-- ── Results ───────────────────────────────────────── --}}
    <div class="rpt-card">

        <div class="print-only print-head">
            <div class="org">नेपाल धितोपत्र बोर्ड</div>
            <div class="name">चिठी पुर्जी दर्ता किताब</div>
            <div class="meta">
                @if($fyName !== '')<span>आ.व.: <strong>{{ $fyName }}</strong></span>@endif
                <span>मिति: <strong>{{ $rangeBs }}</strong></span>
                <span>जम्मा रेकर्ड: <strong>{{ count($records) }}</strong></span>
            </div>
        </div>

        <div class="rpt-bar no-print">
            <div class="rpt-stats">
                <span class="rpt-stat"><strong>{{ count($records) }}</strong> record(s)</span>
                <span class="rpt-range">📅 {{ $rangeBs }}</span>
                @if($fyName !== '')<span class="rpt-fy">आ.व. {{ $fyName }}</span>@endif
            </div>
            @if(count($records) > 0)
                <div class="rpt-tools">
                    <button type="button" class="rpt-btn rpt-btn-ghost rpt-btn-sm" data-export-csv="darta-report-{{ $dartaMitiFrom }}_{{ $dartaMitiTo }}.csv">⬇ Excel (CSV)</button>
                    <button type="button" class="rpt-btn rpt-btn-primary rpt-btn-sm" onclick="window.print()">🖨 Print</button>
                </div>
            @endif
        </div>

        @if(count($records) === 0)
            <div class="rpt-empty">
                <div class="ico">📭</div>
                <h3>No Darta records found</h3>
                <p>Try a different date range using the quick buttons above, or clear some filters.</p>
            </div>
        @else
            <div class="rpt-table-wrap">
                <table class="rpt-table">
                    <thead>
                        <tr>
                            <th class="c-sn">क्र.सं.</th>
                            <th>आ.व.</th>
                            <th>दर्ता नं.</th>
                            <th>दर्ता मिति</th>
                            <th>पत्र संख्या</th>
                            <th>पत्र मिति</th>
                            <th>पठाउने कार्यालय</th>
                            <th>विषय</th>
                            <th>प्रविष्टकर्ता</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($records as $r)
                        @php
                            $dm = \App\Support\NepaliDate::adToBs($r->DARTA_MITI);
                            $pm = \App\Support\NepaliDate::adToBs($r->DARTA_PATRA_MITI);
                            $officeNep = trim((string) $r->OfficeNepali);
                            $officeEng = trim((string) $r->OfficeName);
                        @endphp
                        <tr>
                            <td class="c-sn">{{ $loop->iteration }}</td>
                            <td><span class="rpt-fy">{{ $r->fy }}</span></td>
                            <td class="c-num">{{ $r->DARTA_NUMBER }}</td>
                            <td class="c-date" data-csv="{{ $dm }}">{{ $dm }}<small>{{ $r->DARTA_MITI }}</small></td>
                            <td><strong>{{ $r->DARTA_PATRA_SANKHYA }}</strong></td>
                            <td class="c-date" data-csv="{{ $pm }}">{{ $pm }}<small>{{ $r->DARTA_PATRA_MITI }}</small></td>
                            <td class="c-office" data-csv="{{ $officeNep !== '' ? $officeNep : $officeEng }}">
                                @if($officeNep !== '')
                                    <span class="nep">{{ $officeNep }}</span>
                                    @if($officeEng !== '' && $officeEng !== 'N/A' && mb_strtolower($officeEng) !== mb_strtolower($officeNep))<span class="muted">{{ $officeEng }}</span>@endif
                                @else
                                    {{ $officeEng }}
                                @endif
                            </td>
                            <td class="c-subject">{{ $r->darta_subject }}</td>
                            <td>{{ $r->EnteredBy }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="print-only print-foot">नेपाल धितोपत्र बोर्ड (SEBON) | Darta &amp; Chalani System</div>
    </div>
</div>

@include('reports.partials.scripts')
@endsection

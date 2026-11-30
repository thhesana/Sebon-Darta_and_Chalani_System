@extends('layouts.app')

@section('title', 'Chalani Report')
@section('lang', 'ne')

@section('content')
@include('reports.partials.styles')

@php
    $fyName = '';
    foreach ($fyOptions as $f) {
        if ((string) $f->fiscal_year_master_id === (string) $filterFY) { $fyName = $f->fy; break; }
    }
    $rangeBs = $filterDateFrom === '' && $filterDateTo === ''
        ? 'सबै मिति'
        : ($filterDateTo !== '' && $filterDateTo !== $filterDateFrom
            ? \App\Support\NepaliDate::adToBs($filterDateFrom, '…').' देखि '.\App\Support\NepaliDate::adToBs($filterDateTo, '…').' सम्म'
            : \App\Support\NepaliDate::adToBs($filterDateFrom, '…'));
    $approved = 0;
    foreach ($rows as $r) { if (! empty($r->chalani_approved_datetime)) { $approved++; } }
    $pending = count($rows) - $approved;
    $moreActive = count(array_filter([$filterDept, $filterDivision, $filterSection], fn ($v) => $v !== ''));
@endphp

<div class="rpt">

    @include('reports.partials.header', [
        'title' => 'चलानी किताब',
        'subtitle' => 'Chalani Report — outgoing letters dispatched in the selected period',
    ])

    @if(!empty($sqlErrors))
        <div class="rpt-error no-print"><strong>Database error:</strong> @foreach($sqlErrors as $e){{ $e }} @endforeach</div>
    @endif

    {{-- ── Filters ───────────────────────────────────────── --}}
    <div class="rpt-card rpt-filters no-print">
        <form method="GET" action="{{ route('chalani.report') }}" data-rpt-form>

            @include('reports.partials.presets', [
                'fromName' => 'date_from', 'toName' => 'date_to',
                'from' => $filterDateFrom, 'to' => $filterDateTo,
            ])

            <div class="rpt-grid">
                <div class="rpt-field">
                    <label>From <span class="nep">(चलानी मिति देखि)</span></label>
                    <input type="date" name="date_from" class="rpt-input" value="{{ $filterDateFrom }}">
                </div>
                <div class="rpt-field">
                    <label>To <span class="nep">(सम्म)</span></label>
                    <input type="date" name="date_to" class="rpt-input" value="{{ $filterDateTo }}">
                </div>
                <div class="rpt-field">
                    <label>Fiscal Year <span class="nep">(आ.व.)</span></label>
                    <select name="fy" class="rpt-select" data-placeholder="— All years —">
                        <option value=""></option>
                        @foreach($fyOptions as $f)
                            <option value="{{ $f->fiscal_year_master_id }}" {{ (string) $filterFY === (string) $f->fiscal_year_master_id ? 'selected' : '' }}>{{ $f->fy }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="rpt-field">
                    <label>Entered By <span class="nep">(प्रविष्टकर्ता)</span></label>
                    <select name="sebon_user" class="rpt-select" data-placeholder="— All users —">
                        <option value=""></option>
                        @foreach($sebonOptions as $u)
                            <option value="{{ $u->user_id }}" {{ (string) $filterSebonUser === (string) $u->user_id ? 'selected' : '' }}>{{ $u->username }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="rpt-field span-2">
                    <label>Search</label>
                    <input type="search" name="search" class="rpt-input" value="{{ $search }}"
                           placeholder="Chalani no., subject, patra sankhya or receiver office…" autocomplete="off">
                </div>
                <div class="rpt-field span-2">
                    <label>Requested By <span class="nep">(चलानी माग गर्ने कर्मचारी)</span></label>
                    <select name="empCode" class="rpt-select" data-placeholder="— All employees —">
                        <option value=""></option>
                        @foreach($empOptions as $e)
                            <option value="{{ $e->EmpPersonalCode }}" {{ $filterEmpCode === (string) $e->EmpPersonalCode ? 'selected' : '' }}>{{ $e->EmpName }} ({{ $e->EmpPersonalCode }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <details class="rpt-more" {{ $moreActive ? 'open' : '' }}>
                <summary>More filters — Department / Division / Section @if($moreActive)<span class="count">{{ $moreActive }}</span>@endif</summary>
                <div class="rpt-grid">
                    <div class="rpt-field">
                        <label>Department <span class="nep">(विभाग)</span></label>
                        <select name="department" class="rpt-select" data-placeholder="— All —">
                            <option value=""></option>
                            @foreach($deptOptions as $d)
                                <option value="{{ $d->department_id }}" {{ (string) $filterDept === (string) $d->department_id ? 'selected' : '' }}>{{ $d->department_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="rpt-field">
                        <label>Division <span class="nep">(महाशाखा)</span></label>
                        <select name="division" class="rpt-select" data-placeholder="— All —">
                            <option value=""></option>
                            @foreach($divOptions as $d)
                                <option value="{{ $d->division_id }}" {{ (string) $filterDivision === (string) $d->division_id ? 'selected' : '' }}>{{ $d->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="rpt-field span-2">
                        <label>Section <span class="nep">(शाखा)</span></label>
                        <select name="section" class="rpt-select" data-placeholder="— All —">
                            <option value=""></option>
                            @foreach($secOptions as $s)
                                <option value="{{ $s->Section_id }}" {{ (string) $filterSection === (string) $s->Section_id ? 'selected' : '' }}>{{ $s->SectionName }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </details>

            <div class="rpt-actions">
                <span class="hint">Dates are in BS (Bikram Sambat). No date selected = yesterday.</span>
                <a href="{{ route('chalani.report') }}" class="rpt-btn rpt-btn-ghost">↺ Reset</a>
                <button type="submit" class="rpt-btn rpt-btn-primary">🔍 Search</button>
            </div>
        </form>
    </div>

    {{-- ── Results ───────────────────────────────────────── --}}
    <div class="rpt-card">

        <div class="print-only print-head">
            <div class="org">नेपाल धितोपत्र बोर्ड</div>
            <div class="name">चलानी किताब</div>
            <div class="meta">
                @if($fyName !== '')<span>आ.व.: <strong>{{ $fyName }}</strong></span>@endif
                <span>मिति: <strong>{{ $rangeBs }}</strong></span>
                <span>जम्मा रेकर्ड: <strong>{{ count($rows) }}</strong></span>
            </div>
        </div>

        <div class="rpt-bar no-print">
            <div class="rpt-stats">
                <span class="rpt-stat"><strong>{{ count($rows) }}</strong> record(s)</span>
                @if(count($rows) > 0)
                    <span class="rpt-stat ok"><strong>{{ $approved }}</strong> assigned</span>
                    <span class="rpt-stat warn"><strong>{{ $pending }}</strong> pending</span>
                @endif
                <span class="rpt-range">📅 {{ $rangeBs }}</span>
                @if($fyName !== '')<span class="rpt-fy">आ.व. {{ $fyName }}</span>@endif
            </div>
            @if(count($rows) > 0)
                <div class="rpt-tools">
                    <button type="button" class="rpt-btn rpt-btn-ghost rpt-btn-sm" data-export-csv="chalani-report-{{ $filterDateFrom }}_{{ $filterDateTo }}.csv">⬇ Excel (CSV)</button>
                    <button type="button" class="rpt-btn rpt-btn-primary rpt-btn-sm" onclick="window.print()">🖨 Print</button>
                </div>
            @endif
        </div>

        @if(count($rows) === 0)
            <div class="rpt-empty">
                <div class="ico">📭</div>
                <h3>No Chalani records found</h3>
                <p>Try a different date range using the quick buttons above, or clear some filters.</p>
            </div>
        @else
            <div class="rpt-table-wrap">
                <table class="rpt-table">
                    <thead>
                        <tr>
                            <th class="c-sn">क्र.सं.</th>
                            <th>आ.व.</th>
                            <th>चलानी नं.</th>
                            <th>चलानी मिति</th>
                            <th>पत्र संख्या</th>
                            <th>पत्र मिति</th>
                            <th>विषय</th>
                            <th>पाउने कार्यालय</th>
                            <th class="col-screen">माग गर्ने</th>
                            <th class="col-screen">स्थिति</th>
                            <th>प्रविष्टकर्ता</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($rows as $r)
                        @php
                            $cd = \App\Support\NepaliDate::adToBs($r->chalani_date ?? '');
                            $pd = \App\Support\NepaliDate::adToBs($r->chalani_patra_date ?? '');
                            $to = $r->patra_receiver_for_chalani ?? '';
                            $cc = $r->patra_receiver_for_chalani_AS_CC ?? '';
                            $org = implode(' › ', array_filter([$r->department_name ?? '', $r->division_name ?? '', $r->SectionName ?? '']));
                            $isApproved = ! empty($r->chalani_approved_datetime);
                        @endphp
                        <tr>
                            <td class="c-sn">{{ $loop->iteration }}</td>
                            <td><span class="rpt-fy">{{ $r->fy ?? '' }}</span></td>
                            <td class="c-num">{{ $r->chalani_number ?? '' }}</td>
                            <td class="c-date" data-csv="{{ $cd }}">{{ $cd }}<small>{{ substr((string) ($r->chalani_date ?? ''), 0, 10) }}</small></td>
                            <td><strong>{{ $r->chalani_patra_sankhya ?? '' }}</strong></td>
                            <td class="c-date" data-csv="{{ $pd }}">{{ $pd }}<small>{{ substr((string) ($r->chalani_patra_date ?? ''), 0, 10) }}</small></td>
                            <td class="c-subject">{{ $r->chalani_subject ?? '' }}</td>
                            <td class="c-office" data-csv="{{ $to }}{{ $cc ? ' | बोधार्थ: '.$cc : '' }}">
                                {{ $to }}
                                @if($cc)<span class="muted" style="display:block">बोधार्थ: {{ $cc }}</span>@endif
                            </td>
                            <td class="col-screen" data-csv="{{ ($r->EmpName ?? '') }} {{ ($r->chalani_requester_empCode ?? '') }}{{ $org ? ' | '.$org : '' }}">
                                {{ $r->EmpName ?: ($r->chalani_requester_empCode ?? '') }}
                                @if(!empty($r->EmpName) && !empty($r->chalani_requester_empCode))<span class="muted">#{{ $r->chalani_requester_empCode }}</span>@endif
                                @if($org)<span class="muted">{{ $org }}</span>@endif
                            </td>
                            <td class="col-screen" data-csv="{{ $isApproved ? 'Assigned' : 'Pending' }}">
                                <span class="rpt-badge {{ $isApproved ? 'ok' : 'warn' }}">{{ $isApproved ? 'Assigned' : 'Pending' }}</span>
                            </td>
                            <td>{{ $r->sebon_user ?? '' }}</td>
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

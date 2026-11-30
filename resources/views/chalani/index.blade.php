@extends('layouts.app')

@section('title', 'चलानी किताब — SEBON')

@section('content')
<link href="{{ asset('vendor/bootstrap/5.3.0/bootstrap.min.css') }}" rel="stylesheet">
<link href="{{ asset('vendor/bootstrap-icons/1.10.5/bootstrap-icons.css') }}" rel="stylesheet">
<link href="{{ asset('vendor/nepali-datepicker/5.0.6/nepali.datepicker.v5.0.6.min.css') }}" rel="stylesheet">
<script src="{{ asset('vendor/nepali-datepicker/5.0.6/nepali.datepicker.v5.0.6.min.js') }}"></script>
<style>
/* Page-local aliases mapped onto the centralised theme tokens
   (public/css/theme.css) so this page's existing var(--x) usages stay
   valid while inheriting the app-wide palette/fonts. */
:root {
    --navy:       #0f2744;
    --navy-mid:   #17325c;
    --navy-light: #2358a0;
    --gold:       #c8922a;
    --gold-lt:    #f0c060;
    --cream:      var(--ground);
    --cream-dk:   var(--line-soft);
    --green:      var(--success);
    --green-bg:   var(--success-bg);
    --green-bd:   var(--success-bd);
    --amber:      var(--warning);
    --amber-bg:   var(--warning-bg);
    --amber-bd:   var(--warning-bd);
    --text:       var(--ink);
    --muted:      var(--ink-muted);
    --border:     var(--line);
    --white:      var(--surface);
    --shadow-sm:  0 1px 4px rgba(15,32,68,.08);
    --shadow:     0 4px 24px rgba(15,32,68,.10);
    --shadow-lg:  0 8px 40px rgba(15,32,68,.14);
    --radius:     var(--r);
    --radius-lg:  var(--r-lg);
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

body {
    font-family: var(--ff-body);
    background: var(--cream);
    color: var(--text);
    min-height: 100vh;
}

.nep { font-family: var(--ff-nep); }
.mono { font-family: var(--ff-mono); }

.page-wrap { max-width: 1600px; margin: 0 auto; padding: 2rem 1.5rem 3rem; }

.hero {
    background: linear-gradient(135deg, var(--navy) 0%, var(--navy-mid) 60%, var(--navy-light) 100%);
    border-radius: var(--radius-lg);
    padding: 1.75rem 2rem;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1.5rem;
    flex-wrap: wrap;
    box-shadow: var(--shadow-lg);
    position: relative;
    overflow: hidden;
}

.hero::before {
    content: '';
    position: absolute;
    inset: 0;
    background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    pointer-events: none;
}

.hero-left { display: flex; align-items: center; gap: 1rem; position: relative; }

.hero-icon {
    width: 52px; height: 52px;
    background: rgba(255,255,255,.12);
    border: 1px solid rgba(255,255,255,.2);
    border-radius: var(--radius);
    display: flex; align-items: center; justify-content: center;
    font-size: 22px; color: var(--gold-lt); flex-shrink: 0;
}

.hero-title {
    font-size: 1.35rem; font-weight: 700; color: #fff;
    letter-spacing: .3px; margin-bottom: 2px;
    font-family: var(--ff-nep);
}

.hero-sub { font-size: .8rem; color: rgba(255,255,255,.6); }

.hero-right { display: flex; gap: .75rem; align-items: center; flex-wrap: wrap; position: relative; }

.stat-pill {
    display: flex; align-items: center; gap: .5rem;
    background: rgba(255,255,255,.10);
    border: 1px solid rgba(255,255,255,.15);
    border-radius: 8px;
    padding: .45rem .9rem;
    font-size: .78rem; font-weight: 600; color: #fff;
}

.stat-pill .dot {
    width: 7px; height: 7px; border-radius: 50%; flex-shrink: 0;
}

.stat-pill .dot.amber { background: var(--gold-lt); }
.stat-pill .dot.green { background: #86efac; }
.stat-pill .dot.total { background: rgba(255,255,255,.6); }

.table-card {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow);
    overflow: hidden;
}

.toolbar {
    padding: 1rem 1.25rem;
    border-bottom: 1px solid var(--border);
    display: flex; align-items: center; gap: .75rem; flex-wrap: wrap;
    background: #fdfdfd;
}

.search-wrap {
    position: relative; flex: 1; min-width: 220px; max-width: 420px;
}

.search-wrap i {
    position: absolute; left: .75rem; top: 50%; transform: translateY(-50%);
    color: var(--muted); font-size: .95rem; pointer-events: none;
}

.search-wrap input {
    width: 100%; border: 1px solid var(--border);
    border-radius: var(--radius); padding: .5rem .75rem .5rem 2.2rem;
    font-size: .875rem; font-family: var(--ff-body);
    background: var(--cream); color: var(--text); outline: none;
    transition: border .2s, box-shadow .2s;
}

.search-wrap input:focus {
    border-color: var(--navy); background: #fff;
    box-shadow: 0 0 0 3px rgba(15,32,68,.08);
}

.search-wrap input::placeholder { color: #b0bec5; }

.match-count { font-size: .78rem; color: var(--muted); white-space: nowrap; }

.table-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; }

table {
    width: 100%;
    border-collapse: collapse;
    font-size: .845rem;
    table-layout: fixed;
    min-width: 1100px;
}

thead th {
    background: var(--navy);
    color: rgba(255,255,255,.9);
    padding: .7rem .6rem;
    font-weight: 600; font-size: .7rem;
    text-transform: uppercase; letter-spacing: .05em;
    text-align: left; white-space: nowrap;
    position: sticky; top: 0; z-index: 2;
    border-right: 1px solid rgba(255,255,255,.07);
    overflow: hidden;
    text-overflow: ellipsis;
}

thead th:last-child { border-right: none; }

tbody tr {
    border-bottom: 1px solid var(--cream-dk);
    transition: background .12s;
}

tbody tr:last-child { border-bottom: none; }
tbody tr:hover { background: #f5f8ff; }
tbody tr.row-pending { background: #fffdf7; }
tbody tr.row-pending:hover { background: #fff8e8; }

td {
    padding: .65rem .6rem;
    vertical-align: middle;
    color: var(--text);
    white-space: normal;
    word-break: break-word;
    line-height: 1.5;
}

.date-bs,
.td-sn {
    white-space: nowrap;
}

.td-sn {
    font-size: .78rem; font-weight: 500;
    color: var(--muted); text-align: center;
}

.fy-badge {
    font-size: .82rem;
    font-weight: 500;
    color: var(--text);
}

.cn-badge {
    display: inline-block;
    background: var(--navy);
    color: #fff;
    font-family: var(--ff-mono);
    font-size: .76rem; font-weight: 500;
    padding: .22rem .55rem; border-radius: 5px;
    white-space: nowrap; letter-spacing: .02em;
}

.cn-empty {
    font-size: .82rem;
    font-style: italic;
    color: #b0bec5;
}

.emp-name {
    font-size: .82rem;
    font-weight: 500;
    color: var(--text);
}

.date-bs {
    font-family: var(--ff-nep);
    font-size: .8rem;
    color: var(--text);
    white-space: nowrap;
}

.patra-num {
    font-size: .82rem;
    font-weight: 400;
    color: var(--text);
}

.subject-cell {
    font-size: .82rem;
    font-weight: 400;
    color: var(--text);
    font-family: var(--ff-nep);
}

.receiver-cell {
    font-size: .82rem;
    font-weight: 400;
    color: var(--text);
    font-family: var(--ff-nep);
}

.cc-cell {
    font-size: .8rem;
    font-weight: 400;
    color: var(--text);
    font-family: var(--ff-nep);
}

.badge-pending {
    display: inline-flex; align-items: center; gap: 4px;
    background: var(--amber-bg); color: var(--amber);
    border: 1px solid var(--amber-bd);
    padding: .25rem .55rem; border-radius: 6px;
    font-size: .72rem; font-weight: 700;
    white-space: nowrap;
}

.badge-assigned {
    display: inline-flex; align-items: center; gap: 4px;
    background: var(--green-bg); color: var(--green);
    border: 1px solid var(--green-bd);
    padding: .25rem .55rem; border-radius: 6px;
    font-size: .72rem; font-weight: 700;
    white-space: nowrap;
}

.badge-pending i, .badge-assigned i { font-size: .75rem; flex-shrink: 0; }

.btn-assign {
    display: inline-flex; align-items: center; gap: .35rem;
    background: var(--navy); color: #fff;
    border: none; border-radius: 6px;
    padding: .32rem .7rem;
    font-size: .75rem; font-weight: 700;
    font-family: var(--ff-body);
    cursor: pointer; white-space: nowrap;
    transition: background .2s, transform .1s, box-shadow .2s;
    box-shadow: 0 2px 8px rgba(15,32,68,.2);
}

.btn-assign:hover {
    background: var(--navy-light); transform: translateY(-1px);
    box-shadow: 0 4px 14px rgba(15,32,68,.25);
}

.btn-assign:disabled {
    background: #93c5fd; cursor: not-allowed;
    transform: none; box-shadow: none;
}

.td-dash { color: #d1d5db; font-size: 1rem; text-align: center; }

.empty-state { text-align: center; padding: 4rem 2rem; color: var(--muted); }
.empty-state .empty-icon { font-size: 2.5rem; margin-bottom: .75rem; opacity: .35; }
.empty-state p { font-size: .9rem; }

.footer-bar {
    padding: .85rem 1.25rem;
    border-top: 1px solid var(--border);
    background: #f8f9fb;
    display: flex; align-items: center;
    justify-content: space-between;
    flex-wrap: wrap; gap: .75rem;
}

.record-info { font-size: .8rem; color: var(--muted); }
.record-info strong { color: var(--text); }

.pagination { margin: 0; }

.pagination .page-link {
    color: var(--navy-mid); font-size: .8rem;
    padding: .35rem .65rem; border-color: var(--border);
    font-family: var(--ff-body);
    transition: all .15s;
}

.pagination .page-link:hover { background: var(--cream-dk); color: var(--navy); }

.pagination .page-item.active .page-link {
    background: var(--navy); border-color: var(--navy); color: #fff;
}

.pagination .page-item.disabled .page-link { color: #cbd5e1; }

@media (max-width: 768px) {
    .page-wrap { padding: 1rem; }
    .hero { padding: 1.25rem; }
    .hero-title { font-size: 1.1rem; }
}
</style>

<div class="page-wrap">

    <div class="hero">
        <div class="hero-left">
            <div class="hero-icon">
                <i class="bi bi-journal-arrow-up"></i>
            </div>
            <div>
                <div class="hero-title nep">चलानी किताब</div>
            </div>
        </div>

        <div class="hero-right">
            <div class="stat-pill">
                <span class="dot total"></span>
                {{ number_format($totalRows) }} Total
            </div>
            <div class="stat-pill">
                <span class="dot amber"></span>
                {{ $pendingCount }} Pending
            </div>
            <div class="stat-pill">
                <span class="dot green"></span>
                {{ $assignedCount }} Assigned
            </div>
        </div>
    </div>

    <div class="table-card">

        <div class="toolbar">
            <div class="search-wrap">
                <i class="bi bi-search"></i>
                <input
                    type="text"
                    id="searchInput"
                    placeholder="Search subject, receiver, chalani no, FY…"
                    oninput="filterTable()"
                    autocomplete="off"
                >
            </div>
            <span class="match-count" id="matchCount"></span>
        </div>

        <div class="table-scroll">
            <table id="chalaniTable">

                <colgroup>
                    <col style="width: 44px;">
                    <col style="width: 68px;">
                    <col style="width: 78px;">
                    <col style="width: 120px;">
                    <col style="width: 88px;">
                    <col style="width: 72px;">
                    <col style="width: 88px;">
                    <col style="width: 220px;">
                    <col style="width: 190px;">
                    <col style="width: 130px;">
                    <col style="width: 90px;">
                    <col style="width: 82px;">
                </colgroup>

                <thead>
                    <tr>
                        <th style="text-align:center;">क्र.स.</th>
                        <th>आ.व.</th>
                        <th>चलानी न.</th>
                        <th>माग गर्ने कर्मचारी</th>
                        <th>चलानी मिति</th>
                        <th>पत्र संख्या</th>
                        <th>पत्र मिति</th>
                        <th>विषय</th>
                        <th>पत्र चलान गर्ने कार्यालय</th>
                        <th>बोधार्थ</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($rows as $row)
                    @php
                        $chalaniId = (int) (
                            $row->Chalani_SEBON_id ??
                            $row->chalani_sebon_id ??
                            $row->chalani_id ??
                            $row->id ?? 0
                        );
                        $isPending = is_null($row->chalani_approved_datetime);

                        $chalaniDateAD = '';
                        $d = $row->chalani_date ?? null;
                        if ($d) $chalaniDateAD = $d instanceof \DateTimeInterface ? $d->format('Y-m-d') : trim($d);

                        $patraDateAD = '';
                        $d = $row->chalani_patra_date ?? null;
                        if ($d) $patraDateAD = $d instanceof \DateTimeInterface ? $d->format('Y-m-d') : trim($d);
                    @endphp
                    <tr class="{{ $isPending ? 'row-pending' : '' }}">

                        <td class="td-sn">{{ $loop->iteration + $offset }}</td>

                        <td><span class="fy-badge">{{ $row->fy ?? '' }}</span></td>

                        <td>
                            @if(!empty($row->chalani_number))
                                <span class="cn-badge">{{ $row->chalani_number }}</span>
                            @else
                                <span class="cn-empty">—</span>
                            @endif
                        </td>

                        <td>
                            <span class="emp-name">{{ $row->EmpName ?? '—' }}</span>
                        </td>

                        <td class="date-bs" data-ad="{{ $chalaniDateAD }}">{{ \App\Support\NepaliDate::adToBs($chalaniDateAD) }}</td>

                        <td>
                            <span class="patra-num">{{ $row->chalani_patra_sankhya ?? '—' }}</span>
                        </td>

                        <td class="date-bs" data-ad="{{ $patraDateAD }}">{{ \App\Support\NepaliDate::adToBs($patraDateAD) }}</td>

                        <td class="subject-cell">{{ $row->chalani_subject ?? '—' }}</td>

                        <td class="receiver-cell">{{ $row->patra_receiver_for_chalani ?? '—' }}</td>

                        <td class="cc-cell">{{ $row->patra_receiver_for_chalani_AS_CC ?? '—' }}</td>

                        <td>
                            @if($isPending)
                                <span class="badge-pending">
                                    <i class="bi bi-hourglass-split"></i> Pending
                                </span>
                            @else
                                <span class="badge-assigned">
                                    <i class="bi bi-check-circle-fill"></i> Assigned
                                </span>
                            @endif
                        </td>

                        <td>
                            @if($isPending)
                                <button
                                    type="button"
                                    class="btn-assign approve-btn"
                                    data-id="{{ $chalaniId }}"
                                >
                                    Assign
                                </button>
                            @else
                                <span class="td-dash">—</span>
                            @endif
                        </td>

                    </tr>
                @empty
                    <tr>
                        <td colspan="12">
                            <div class="empty-state">
                                <div class="empty-icon"><i class="bi bi-inbox"></i></div>
                                <p>No Chalani records found.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="footer-bar">
            <div class="record-info" id="recordInfo">
                Showing
                <strong>{{ number_format($offset + 1) }}–{{ number_format(min($offset + $limit, $totalRows)) }}</strong>
                of <strong>{{ number_format($totalRows) }}</strong> records
            </div>

            @if($totalPages > 1)
            <nav>
                <ul class="pagination pagination-sm">
                    <li class="page-item {{ $page <= 1 ? 'disabled' : '' }}">
                        <a class="page-link" href="?page={{ $page - 1 }}">
                            <i class="bi bi-chevron-left"></i>
                        </a>
                    </li>

                    @php
                        $start = max(1, $page - 2);
                        $end   = min($totalPages, $page + 2);
                    @endphp

                    @if($start > 1)
                        <li class="page-item"><a class="page-link" href="?page=1">1</a></li>
                        @if($start > 2)
                            <li class="page-item disabled"><span class="page-link">…</span></li>
                        @endif
                    @endif

                    @for($p = $start; $p <= $end; $p++)
                        <li class="page-item {{ $p === $page ? 'active' : '' }}">
                            <a class="page-link" href="?page={{ $p }}">{{ $p }}</a>
                        </li>
                    @endfor

                    @if($end < $totalPages)
                        @if($end < $totalPages - 1)
                            <li class="page-item disabled"><span class="page-link">…</span></li>
                        @endif
                        <li class="page-item">
                            <a class="page-link" href="?page={{ $totalPages }}">{{ $totalPages }}</a>
                        </li>
                    @endif

                    <li class="page-item {{ $page >= $totalPages ? 'disabled' : '' }}">
                        <a class="page-link" href="?page={{ $page + 1 }}">
                            <i class="bi bi-chevron-right"></i>
                        </a>
                    </li>
                </ul>
            </nav>
            @endif
        </div>

    </div>
</div>


<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.ad-to-bs').forEach(function (cell) {
        var ad = (cell.getAttribute('data-ad') || '').trim();
        if (!ad) { cell.textContent = '—'; return; }
        try {
            cell.textContent = NepaliFunctions.AD2BS(ad, 'YYYY-MM-DD');
        } catch (e) {
            cell.textContent = '—';
        }
    });
});

function filterTable() {
    var term  = document.getElementById('searchInput').value.toLowerCase();
    var tbody = document.querySelector('#chalaniTable tbody');
    var rows  = tbody.querySelectorAll('tr');
    var vis   = 0;
    var sn    = {{ $offset + 1 }};

    rows.forEach(function (tr) {
        var text = tr.innerText.toLowerCase();
        var show = text.includes(term);
        tr.style.display = show ? '' : 'none';
        if (show) {
            var snCell = tr.querySelector('.td-sn');
            if (snCell) snCell.textContent = sn++;
            vis++;
        }
    });

    var mc = document.getElementById('matchCount');
    mc.textContent = term
        ? vis + ' result' + (vis !== 1 ? 's' : '') + ' found'
        : '';

    document.getElementById('recordInfo').innerHTML = term
        ? 'Showing <strong>' + vis + '</strong> filtered result' + (vis !== 1 ? 's' : '')
        : 'Showing <strong>{{ number_format($offset + 1) }}–{{ number_format(min($offset + $limit, $totalRows)) }}</strong> of <strong>{{ number_format($totalRows) }}</strong> records';
}

document.addEventListener('click', function (e) {
    var btn = e.target.closest('.approve-btn');
    if (!btn) return;

    e.preventDefault();
    var chalaniId = btn.getAttribute('data-id');

    if (!chalaniId || chalaniId === '0') {
        alert('Invalid Chalani ID.');
        return;
    }

    if (!confirm('Assign a Chalani Number to ID: ' + chalaniId + '?')) return;

    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Processing…';

    fetch('{{ url('/chalani') }}/' + chalaniId + '/approve', {
        method:  'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    })
    .then(function (r) { return r.json(); })
    .then(function (data) {
        if (data.success) {
            location.reload();
        } else {
            alert('Error: ' + (data.message || 'Unknown error'));
            btn.disabled = false;
            btn.innerHTML = 'Assign';
        }
    })
    .catch(function (err) {
        alert('Network error. Please try again.');
        btn.disabled = false;
        btn.innerHTML = 'Assign';
    });
});
</script>

<script src="{{ asset('vendor/bootstrap/5.3.0/bootstrap.bundle.min.js') }}"></script>
@endsection

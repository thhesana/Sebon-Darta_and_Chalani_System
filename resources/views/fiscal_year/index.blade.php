@extends('layouts.app')

@section('title', 'Fiscal Year Master')

@section('content')
<link href="{{ asset('vendor/bootstrap/5.3.0/bootstrap.min.css') }}" rel="stylesheet">
<link href="{{ asset('vendor/bootstrap-icons/1.10.5/bootstrap-icons.css') }}" rel="stylesheet">
<link href="{{ asset('vendor/nepali-datepicker/5.0.6/nepali.datepicker.v5.0.6.min.css') }}" rel="stylesheet" type="text/css"/>

<style>
    body {
        background-color: var(--ground);
        font-family: var(--ff-body);
    }

    .page-header {
        background: linear-gradient(135deg, var(--navy) 0%, var(--navy-mid) 100%);
        color: white;
        padding: 20px 30px;
        border-radius: 12px;
        margin-bottom: 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .page-header h4 { margin: 0; font-weight: 700; letter-spacing: 0.5px; }
    .page-header small { opacity: 0.75; font-size: 13px; }

    .btn-add {
        background-color: var(--gold);
        color: var(--navy);
        border: none;
        padding: 8px 18px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: background .2s, transform .15s;
        box-shadow: 0 2px 8px rgba(200,146,42,.35);
        white-space: nowrap;
    }
    .btn-add:hover { background-color: var(--gold-lt); transform: translateY(-1px); color: var(--navy); }

    .card-table {
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        background: white;
    }

    .search-bar {
        padding: 16px 20px;
        border-bottom: 1px solid #e9ecef;
        background: #fff;
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }
    .search-bar input {
        border-radius: 8px;
        border: 1px solid #ced4da;
        padding: 8px 16px;
        font-size: 14px;
        width: 100%;
        max-width: 340px;
        transition: box-shadow 0.2s;
        font-family: inherit;
        outline: none;
    }
    .search-bar input:focus {
        box-shadow: 0 0 0 3px rgba(15,39,68,0.15);
        border-color: var(--navy-light);
    }
    .btn-search {
        background: var(--navy-light); color: white; border: none;
        padding: 8px 18px; border-radius: 8px; font-size: 13px;
        font-weight: 600; cursor: pointer; transition: background .2s;
        display: inline-flex; align-items: center; gap: 6px;
    }
    .btn-search:hover { background: var(--navy); }
    .btn-reset {
        background: transparent; color: #6c757d;
        border: 1px solid #ced4da; padding: 8px 14px;
        border-radius: 8px; font-size: 13px; cursor: pointer;
        text-decoration: none; transition: all .2s;
    }
    .btn-reset:hover { border-color: var(--navy); color: var(--navy); }

    .table-wrapper {
        overflow-x: auto;
        max-height: 600px;
        overflow-y: auto;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13.5px;
    }

    thead th {
        background-color: var(--navy);
        color: white;
        padding: 12px 14px;
        font-weight: 600;
        text-align: left;
        white-space: nowrap;
        position: sticky;
        top: 0;
        z-index: 1;
    }

    tbody tr { border-bottom: 1px solid var(--line-soft); transition: background 0.15s; }
    tbody tr:hover { background-color: #eef4fb; }
    tbody td { padding: 11px 14px; vertical-align: middle; color: var(--ink); text-align: left; }

    .sn-cell { font-weight: 700; color: var(--navy-light); width: 50px; text-align: center; }

    .bs-date {
        font-family: var(--ff-nep);
        color: #5a3e0a;
        white-space: nowrap;
    }

    .fy-badge {
        background: #e0f0ff;
        color: var(--navy);
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    .status-active {
        background-color: #d1e7dd;
        color: #0f5132;
        border: 1px solid #a3cfbb;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }
    .status-inactive {
        background-color: #f8d7da;
        color: #842029;
        border: 1px solid #f5c2c7;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }
    .status-other {
        background-color: #fff3cd;
        color: #856404;
        border: 1px solid #ffc107;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }

    .btn-edit {
        background: var(--navy-light);
        color: white;
        border: none;
        padding: 5px 14px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: background .2s, transform .1s;
    }
    .btn-edit:hover { background: var(--navy); transform: translateY(-1px); color: white; }

    .result-count {
        font-size: 13px;
        color: #6c757d;
        padding: 8px 20px;
        border-top: 1px solid #e9ecef;
        background: #f8f9fa;
    }

    .no-data { text-align: center; padding: 40px; color: #6c757d; }

    .error-box {
        background: #fff0f0; border: 1px solid #f5c6cb;
        color: #721c24; padding: 12px 16px; border-radius: 10px; margin-bottom: 14px;
        font-size: 13px;
    }
</style>

<script src="{{ asset('vendor/nepali-datepicker/5.0.6/nepali.datepicker.v5.0.6.min.js') }}" type="text/javascript"></script>

<div class="container-fluid mt-4 mb-5 px-4">

    <div class="page-header">
        <div>
            <h4><i class="bi bi-calendar3 me-2"></i>Fiscal Year Master</h4>
            <small>{{ count($rows) }} record(s) found</small>
        </div>
        <a href="{{ route('fiscal-years.create') }}" class="btn-add">
            <i class="bi bi-plus-circle-fill"></i> Add Fiscal Year
        </a>
    </div>

    @if($successMsg)
        <div class="alert alert-success d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-check-circle-fill"></i>{{ $successMsg }}
        </div>
    @endif
    @if($errorMsg)
        <div class="alert alert-danger d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-exclamation-triangle-fill"></i>{{ $errorMsg }}
        </div>
    @endif

    <div class="card-table">

        <form method="GET" action="{{ route('fiscal-years.index') }}">
            <div class="search-bar">
                <i class="bi bi-search text-muted"></i>
                <input
                    type="text"
                    name="search"
                    placeholder="Search fiscal year (e.g. 2081/82)…"
                    value="{{ $search }}"
                >
                <button type="submit" class="btn-search">
                    <i class="bi bi-search"></i> Search
                </button>
                @if($search)
                    <a href="{{ route('fiscal-years.index') }}" class="btn-reset">✕ Reset</a>
                @endif
                <span class="text-muted" style="font-size:13px; white-space:nowrap; margin-left:auto;">
                    {{ count($rows) }} record(s)
                </span>
            </div>
        </form>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th style="text-align:center; width:50px;">SN</th>
                        <th>Fiscal Year</th>
                        <th>Start Date (BS)</th>
                        <th>End Date (BS)</th>
                        <th>Status</th>
                        <th>Created Date</th>
                        <th style="width:100px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($rows as $r)
                    @php
                        $startAD = $toADStr($r->fy_startdate);
                        $endAD   = $toADStr($r->fy_enddate);

                        $status = strtolower(trim($r->fy_status ?? ''));
                        $statusClass = match(true) {
                            str_contains($status, 'active') && !str_contains($status, 'in') => 'status-active',
                            str_contains($status, 'inactive') || str_contains($status, 'closed') => 'status-inactive',
                            default => 'status-other'
                        };
                    @endphp
                    <tr>
                        <td class="sn-cell">{{ $loop->iteration }}</td>

                        <td><span class="fy-badge">{{ $r->fy }}</span></td>

                        <td class="bs-date" data-ad="{{ $startAD }}">{{ \App\Support\NepaliDate::adToBs($startAD) }}</td>

                        <td class="bs-date" data-ad="{{ $endAD }}">{{ \App\Support\NepaliDate::adToBs($endAD) }}</td>

                        <td>
                            <span class="{{ $statusClass }}">
                                {{ $r->fy_status ?? '' }}
                            </span>
                        </td>

                        <td style="color:#6c757d; font-size:12.5px;">
                            @php $cd = $r->created_date; @endphp
                            @if($cd instanceof \DateTimeInterface)
                                {{ $cd->format('Y-m-d H:i') }}
                            @elseif($cd)
                                {{ substr(trim($cd), 0, 16) }}
                            @endif
                        </td>

                        <td>
                            <a href="{{ route('fiscal-years.edit', $r->fiscal_year_master_id) }}"
                               class="btn-edit">
                                <i class="bi bi-pencil-fill"></i> Edit
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="no-data">
                            <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                            No fiscal year records found.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="result-count">
            Showing <strong>{{ count($rows) }}</strong> record(s)
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        document.querySelectorAll(".ad-to-bs").forEach(function (cell) {
            var adStr = (cell.getAttribute("data-ad") || "").trim();
            if (!adStr) {
                cell.textContent = "—";
                return;
            }
            try {
                cell.textContent = NepaliFunctions.AD2BS(adStr, "YYYY-MM-DD");
            } catch (e) {
                cell.textContent = "—";
                console.warn("BS conversion failed for:", adStr, e);
            }
        });
    });
</script>

<script src="{{ asset('vendor/bootstrap/5.3.0/bootstrap.bundle.min.js') }}"></script>
@endsection

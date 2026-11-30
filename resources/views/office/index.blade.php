@extends('layouts.app')

@section('title', 'Office List')

@section('content')
<link href="{{ asset('vendor/bootstrap/5.3.0/bootstrap.min.css') }}" rel="stylesheet">
<style>
body { font-family: var(--ff-body); background: var(--ground); color: var(--ink); }
.page-header {
    background: var(--navy); color: #fff;
    padding: 18px 24px; border-radius: 10px;
    margin-bottom: 18px;
    display: flex; justify-content: space-between; align-items: center;
}
.page-header h4  { margin: 0; font-size: 20px; }
.page-header small { opacity: .75; font-size: 13px; }
.toolbar {
    background: #fff; border-radius: 10px;
    padding: 14px 16px; margin-bottom: 14px;
    border: 1px solid #e2e8f0;
    display: flex; gap: 10px; align-items: center; flex-wrap: wrap;
}
.toolbar input[type=text] {
    flex: 1; min-width: 200px; padding: 7px 12px;
    border: 1px solid #d1d9e6; border-radius: 6px; font-size: 13px;
}
.toolbar input:focus { outline: none; border-color: #1b5faa; box-shadow: 0 0 0 2px #dbeafe; }
.table-card    { background: #fff; border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 2px 8px rgba(0,0,0,.05); }
.table-wrapper { overflow-x: auto; max-height: 68vh; overflow-y: auto; }
.record-count  { font-size: 13px; color: #64748b; padding: 10px 14px; border-bottom: 1px solid #f0f4f8; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; }
table    { width: 100%; border-collapse: collapse; font-size: 13px; }
thead th {
    background: #0f2744; color: #fff; padding: 10px 12px;
    font-weight: 700; position: sticky; top: 0; z-index: 2; white-space: nowrap;
}
tbody td      { padding: 8px 12px; vertical-align: middle; border-bottom: 1px solid #f0f4f8; }
tbody tr:hover { background: #f0f7ff; }
.sn-cell { text-align: center; font-weight: 700; color: #94a3b8; width: 50px; }
.id-cell { text-align: center; width: 60px; font-weight: 600; color: #1b5faa; }
.nepali  { font-family: var(--ff-nep); }
.action-btns { display: flex; gap: 6px; }
.btn-edit   { background: #1b5faa; color: #fff; border: none; padding: 4px 12px; border-radius: 6px; font-size: 12px; cursor: pointer; text-decoration: none; }
.btn-edit:hover { background: #154d8e; color: #fff; }
.btn-del    { background: #dc3545; color: #fff; border: none; padding: 4px 12px; border-radius: 6px; font-size: 12px; cursor: pointer; }
.btn-del:hover  { background: #b02a37; }
.error-box  { background:#fff0f0; border:1px solid #f5c6cb; color:#721c24; padding:12px 16px; border-radius:8px; margin-bottom:14px; font-size:13px; }

.pagination-wrap { display:flex; justify-content:center; align-items:center; gap:4px; padding:14px; flex-wrap:wrap; }
.pagination-wrap a, .pagination-wrap span {
    display:inline-flex; align-items:center; justify-content:center;
    min-width:32px; height:32px; padding:0 8px;
    border-radius:6px; font-size:13px; text-decoration:none;
    border:1px solid #d1d9e6; color:#1b5faa; background:#fff;
}
.pagination-wrap a:hover { background:#eaf2fc; }
.pagination-wrap span.current { background:#1b5faa; color:#fff; border-color:#1b5faa; font-weight:700; }
.pagination-wrap span.disabled { color:#c3cbd6; border-color:#e5e9f0; }
.pagination-wrap span.ellipsis { border:none; background:none; color:#94a3b8; min-width:20px; }
</style>
<div class="container-fluid mt-4 mb-5 px-4">

    <div class="page-header">
        <div>
            <h4>Office List Management</h4>
        </div>
        <a href="{{ route('offices.create') }}" class="btn btn-light btn-sm px-3">+ Add New Office</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="toolbar">
        <form method="GET" action="{{ route('offices.index') }}" style="display:flex;gap:10px;flex:1;flex-wrap:wrap;">
            <input type="text" name="search" placeholder="Search by English or Nepali name..."
                   value="{{ $search }}">
            <button type="submit" class="btn btn-primary btn-sm px-3">Search</button>
            @if($search !== '')
                <a href="{{ route('offices.index') }}" class="btn btn-secondary btn-sm">Reset</a>
            @endif
        </form>
    </div>

    <div class="table-card">
        <div class="record-count">
            <div>
                Showing <strong>{{ count($rows) }}</strong> of <strong>{{ $totalRows }}</strong> record(s)
                @if($search !== '') for <em>{{ $search }}</em> @endif
            </div>
            <div>Page {{ $page }} of {{ $totalPages }}</div>
        </div>
        <div class="table-wrapper">
        <table>
        <thead>
            <tr>
                <th class="sn-cell">SN</th>
                <th>English Name</th>
                <th>Nepali Name</th>
                <th style="width:120px;text-align:center;">Actions</th>
            </tr>
        </thead>
        <tbody>
        @forelse($rows as $r)
            <tr>
                <td class="sn-cell">{{ $offset + $loop->iteration }}</td>
                <td>{{ $r->officeList_engName }}</td>
                <td class="nepali">{{ $r->officeList_NepaliName }}</td>
                <td>
                    <div class="action-btns" style="justify-content:center;">
                        <a href="{{ route('offices.edit', $r->OfficeList_id) }}"
                           class="btn-edit">Edit</a>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="text-center py-4" style="color:#94a3b8;">
                    No records found.
                </td>
            </tr>
        @endforelse
        </tbody>
        </table>
        </div>

        @if($totalPages > 1)
        <div class="pagination-wrap">
            @if($page > 1)
                <a href="{{ route('offices.index', array_filter(['page' => 1, 'search' => $search])) }}">&laquo;&laquo;</a>
                <a href="{{ route('offices.index', array_filter(['page' => $page - 1, 'search' => $search])) }}">&laquo;</a>
            @else
                <span class="disabled">&laquo;&laquo;</span>
                <span class="disabled">&laquo;</span>
            @endif

            @php
                $window = 2;
                $start = max(1, $page - $window);
                $end   = min($totalPages, $page + $window);
            @endphp

            @if($start > 1)
                <span class="ellipsis">…</span>
            @endif

            @for($i = $start; $i <= $end; $i++)
                @if($i == $page)
                    <span class="current">{{ $i }}</span>
                @else
                    <a href="{{ route('offices.index', array_filter(['page' => $i, 'search' => $search])) }}">{{ $i }}</a>
                @endif
            @endfor

            @if($end < $totalPages)
                <span class="ellipsis">…</span>
            @endif

            @if($page < $totalPages)
                <a href="{{ route('offices.index', array_filter(['page' => $page + 1, 'search' => $search])) }}">&raquo;</a>
                <a href="{{ route('offices.index', array_filter(['page' => $totalPages, 'search' => $search])) }}">&raquo;&raquo;</a>
            @else
                <span class="disabled">&raquo;</span>
                <span class="disabled">&raquo;&raquo;</span>
            @endif
        </div>
        @endif
    </div>

</div>
<script src="{{ asset('vendor/bootstrap/5.3.0/bootstrap.bundle.min.js') }}"></script>
@endsection

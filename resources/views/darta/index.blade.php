@extends('layouts.app')

@section('title', 'Darta Register — SEBON')

@section('content')
<link href="{{ asset('vendor/select2/4.0.13/select2.min.css') }}" rel="stylesheet">
<style>
  /* Page-local aliases mapped onto the centralised theme tokens
     (public/css/theme.css) so this page's existing var(--x) usages stay
     valid while inheriting the app-wide palette/fonts. */
  :root {
    --navy:     #0f2744;
    --navy-mid: #17325c;
    --gold:     #c8922a;
    --gold-lt:  #f0c060;
    --cream:    var(--ground);
    --cream-dk: var(--line-soft);
    --red:      var(--danger);
    --green:    var(--success);
    --text:     var(--ink);
    --muted:    var(--ink-muted);
    --border:   var(--line);
    --white:    var(--surface);
    --shadow:   0 4px 24px rgba(15,32,68,.10);
    --radius:   var(--r);
  }

  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  body {
    font-family: var(--ff-body);
    background: var(--cream);
    color: var(--text);
    min-height: 100vh;
  }

  .container { max-width: 1400px; margin: 0 auto; padding: 2rem 1.5rem; }

  .page-bar {
    display: flex; align-items: center; justify-content: space-between;
    margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;
  }
  .page-title {
    font-size: 1.5rem; font-weight: 600; color: var(--navy);
    display: flex; align-items: center; gap: .5rem;
  }
  .page-title::before {
    content: ''; display: inline-block; width: 4px; height: 1.4em;
    background: var(--gold); border-radius: 2px;
  }
  .btn-primary {
    background: var(--navy); color: var(--white);
    padding: .6rem 1.25rem; border-radius: var(--radius);
    font-size: .9rem; font-weight: 500; text-decoration: none; border: none; cursor: pointer;
    display: inline-flex; align-items: center; gap: .4rem;
    transition: all .2s; box-shadow: 0 2px 8px rgba(15,32,68,.2);
  }
  .btn-primary:hover { background: var(--navy-mid); transform: translateY(-1px); }

  .alert {
    padding: .8rem 1.2rem; border-radius: var(--radius);
    margin-bottom: 1rem; font-size: .9rem; font-weight: 500;
    display: flex; align-items: center; gap: .5rem;
  }
  .alert-success { background: #d1fae5; color: #065f46; border-left: 4px solid var(--green); }
  .alert-error   { background: #fee2e2; color: #7f1d1d; border-left: 4px solid var(--red); }

  .filter-bar {
    background: var(--white); border: 1px solid var(--border); border-radius: var(--radius);
    padding: 1rem 1.25rem; display: flex; gap: 1rem; align-items: flex-end;
    margin-bottom: 1.5rem; flex-wrap: wrap; box-shadow: var(--shadow);
  }
  .filter-group { display: flex; flex-direction: column; gap: .35rem; flex: 1; min-width: 180px; }
  .filter-group.wide { min-width: 300px; flex: 2; }
  .filter-group label { font-size: .75rem; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: .05em; }
  .filter-group input,
  .filter-group select {
    border: 1px solid var(--border); border-radius: 7px;
    padding: .5rem .75rem; font-size: .9rem; font-family: inherit;
    background: var(--cream); color: var(--text); outline: none; transition: border .2s;
  }
  .filter-group input:focus,
  .filter-group select:focus { border-color: var(--navy); background: #fff; }
  .btn-filter {
    background: var(--gold); color: var(--navy); border: none;
    padding: .55rem 1.2rem; border-radius: 7px;
    font-weight: 600; font-size: .9rem; cursor: pointer; transition: all .2s; white-space: nowrap;
  }
  .btn-filter:hover { background: var(--gold-lt); }
  .btn-reset {
    background: transparent; color: var(--muted); border: 1px solid var(--border);
    padding: .55rem 1rem; border-radius: 7px; font-size: .9rem; cursor: pointer;
    text-decoration: none; transition: all .2s; white-space: nowrap;
  }
  .btn-reset:hover { border-color: var(--navy); color: var(--navy); }

  .table-wrap {
    background: var(--white); border: 1px solid var(--border);
    border-radius: var(--radius); box-shadow: var(--shadow); overflow: hidden;
  }

  table { width: 100%; border-collapse: collapse; }
  thead th {
    background: var(--cream-dk); padding: .75rem 1rem; text-align: left;
    font-size: .75rem; font-weight: 600; text-transform: uppercase; letter-spacing: .06em;
    color: var(--navy-mid); border-bottom: 1px solid var(--border); white-space: nowrap;
  }
  tbody tr { border-bottom: 1px solid var(--cream-dk); transition: background .15s; }
  tbody tr:last-child { border-bottom: none; }
  tbody tr:hover { background: #f9f7f4; }
  td { padding: .8rem 1rem; font-size: .85rem; vertical-align: middle; color: var(--text); }

  .sn-cell   { color: var(--text); font-size: .85rem; text-align: center; width: 46px; }

  .darta-num {
    font-family: var(--ff-mono); font-weight: 500;
    background: var(--navy); color: var(--white);
    padding: .2rem .6rem; border-radius: 5px; font-size: .82rem; white-space: nowrap;
  }

  .fy-badge {
    font-size: .85rem;
    color: var(--text);
  }

  .subject-cell { max-width: 240px; }
  .subject-text {
    display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;
    overflow: hidden; line-height: 1.4;
  }

  .date-cell {
    font-size: .84rem;
    color: var(--text);
    white-space: nowrap;
  }

  .office-cell { font-size: .84rem; max-width: 200px; }
  .office-nepali { font-size: .78rem; color: var(--muted); margin-top: 2px; font-family: var(--ff-nep); }

  .actions { display: flex; gap: .4rem; align-items: center; }
  .btn-edit {
    background: #dbeafe; color: #1e40af; border: none;
    padding: .35rem .7rem; border-radius: 6px;
    font-size: .78rem; font-weight: 600; cursor: pointer; text-decoration: none; transition: all .2s;
  }
  .btn-edit:hover { background: #bfdbfe; }
  .btn-print-row {
    background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0;
    padding: .35rem .7rem; border-radius: 6px;
    font-size: .78rem; font-weight: 600; cursor: pointer; transition: all .2s;
    display: inline-flex; align-items: center; gap: .25rem; white-space: nowrap;
    text-decoration: none;
  }
  .btn-print-row:hover { background: #dcfce7; border-color: #86efac; }

  .empty-state { text-align: center; padding: 4rem 2rem; color: var(--muted); }
  .empty-state .empty-icon { font-size: 3rem; margin-bottom: 1rem; opacity: .4; }
  .empty-state p { font-size: .95rem; }

  .pagination-bar {
    display: flex; align-items: center; justify-content: space-between;
    padding: .85rem 1.25rem; border-top: 1px solid var(--border);
    flex-wrap: wrap; gap: .75rem;
  }
  .pagination-info { font-size: .82rem; color: var(--muted); }
  .pagination-controls { display: flex; gap: .3rem; align-items: center; }
  .page-btn {
    min-width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;
    border: 1px solid var(--border); border-radius: 6px; background: var(--white); color: var(--text);
    font-size: .82rem; font-weight: 500; cursor: pointer; transition: all .15s; padding: 0 .4rem;
  }
  a.page-btn { text-decoration: none; }
  .page-btn:hover { border-color: var(--navy); color: var(--navy); }
  .page-btn.active { background: var(--navy); color: #fff; border-color: var(--navy); }
  .page-btn:disabled, .page-btn.disabled { opacity: .4; cursor: not-allowed; pointer-events: none; }
  .page-ellipsis { padding: 0 .3rem; color: var(--muted); font-size: .82rem; }

  .footer {
    text-align: center; padding: 2rem; font-size: .78rem; color: var(--muted);
    border-top: 1px solid var(--border); margin-top: 2rem;
  }

  @media (max-width: 768px) {
    .container { padding: 1rem; }
    table { font-size: .8rem; }
    td, th { padding: .6rem .75rem; }
    .page-bar { flex-direction: column; align-items: flex-start; }
  }
</style>


<main class="container">

  @if(request()->has('deleted'))
    <div class="alert {{ request('deleted') === 'success' ? 'alert-success' : 'alert-error' }}">
      {{ request('deleted') === 'success'
        ? '✅ Darta record deleted successfully.'
        : '❌ Failed to delete. Record not found or unauthorized.' }}
    </div>
  @endif
  @if(request()->has('saved'))
    <div class="alert alert-success">
      ✅ Darta record saved successfully. Darta No: <strong>{{ request('no') }}</strong>
    </div>
  @endif
  @if(request()->has('updated'))
    <div class="alert alert-success">✅ Darta record updated successfully.</div>
  @endif

  <div class="page-bar">
    <div class="page-title">चिठी पुर्जी दर्ता किताब
      @if($currentFy && $fyFilter === (string) $currentFy->fiscal_year_master_id)
        <span class="fy-badge" style="font-size:.8rem;vertical-align:middle;margin-left:.5rem;">आ.व {{ $currentFy->fy }}</span>
      @endif
    </div>
    <a href="{{ route('darta.create') }}" class="btn-primary">＋ New Darta Entry</a>
  </div>

  <form method="GET" action="{{ route('darta.index') }}" id="filterForm">
    <div class="filter-bar">
      <div class="filter-group">
        <label>Search</label>
        <input type="text" name="search"
               placeholder="Darta Number or Subject or Patra Sankhya…"
               value="{{ $search }}">
      </div>
      <button type="submit" class="btn-filter">🔍 Search</button>
      <a href="{{ route('darta.index') }}" class="btn-reset">✕ Reset</a>
    </div>
  </form>

  @if(empty($records))
    <div class="empty-state">
      <div class="empty-icon">📭</div>
      <p>No Darta records found.<br>
        @if($search)
          Try clearing your filters.
        @else
          <a href="{{ route('darta.create') }}">Add your first entry →</a>
        @endif
      </p>
    </div>
  @else
    <div class="table-wrap">
      <div style="overflow-x:auto;">
        <table id="dartaTable">
          <thead>
            <tr>
              <th style="text-align:center;">क्र. स.</th>
              <th>आ.व</th>
              <th>दर्ता न.</th>
              <th>दर्ता मिति (BS)</th>
              <th>पत्र संख्या</th>
              <th>पत्र मिति (BS)</th>
              <th>कार्यालयको नाम</th>
              <th class="subject-cell">विषय</th>
              <th>Entered Date</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody id="tableBody">
            @php $todayAD = now()->format('Y-m-d'); @endphp
            @foreach($records as $i => $row)
            <tr data-index="{{ $i }}">
              <td class="sn-cell">{{ $offset + $i + 1 }}</td>
              <td><span class="fy-badge">{{ $row->fy }}</span></td>
              <td><span class="darta-num">{{ $row->DARTA_NUMBER }}</span></td>
              <td class="date-cell" data-ad="{{ $row->DARTA_MITI }}">{{ \App\Support\NepaliDate::adToBs($row->DARTA_MITI) }}</td>
              <td><strong>{{ $row->DARTA_PATRA_SANKHYA }}</strong></td>
              <td class="date-cell" data-ad="{{ $row->DARTA_PATRA_MITI }}">{{ \App\Support\NepaliDate::adToBs($row->DARTA_PATRA_MITI) }}</td>
              <td class="office-cell">
                {{ $row->OfficeName }}
                @if(!empty($row->OfficeNepali))
                  <div class="office-nepali">{{ $row->OfficeNepali }}</div>
                @endif
              </td>
              <td class="subject-cell">
                <div class="subject-text" title="{{ $row->darta_subject }}">
                  {{ $row->darta_subject }}
                </div>
              </td>
              <td class="date-cell">
                @php
                  $createon = $row->createon instanceof \DateTimeInterface ? $row->createon : new \DateTime((string) $row->createon);
                @endphp
                <span data-ad="{{ $createon->format('Y-m-d') }}">{{ \App\Support\NepaliDate::adToBs($createon->format('Y-m-d')) }}</span>
                <br>
                <small style="color:var(--muted);font-size:.75rem;">{{ $createon->format('H:i') }}</small>
              </td>
              <td>
                <div class="actions">
                  @if($row->DARTA_MITI === $todayAD)
                    <a href="{{ route('darta.edit', $row->Darta_SEBON_ID) }}" class="btn-edit">✏ Edit</a>
                  @endif
                  <a href="{{ route('darta.print', $row->Darta_SEBON_ID) }}" target="_blank" class="btn-print-row">🖨️ Print</a>
                </div>
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      @php
        $pageUrl = fn ($p) => request()->fullUrlWithQuery(['page' => $p]);
        if ($totalPages <= 7) {
            $pages = range(1, $totalPages);
        } elseif ($page <= 4) {
            $pages = [1, 2, 3, 4, 5, '…', $totalPages];
        } elseif ($page >= $totalPages - 3) {
            $pages = [1, '…', $totalPages - 4, $totalPages - 3, $totalPages - 2, $totalPages - 1, $totalPages];
        } else {
            $pages = [1, '…', $page - 1, $page, $page + 1, '…', $totalPages];
        }
      @endphp
      <div class="pagination-bar">
        <div class="pagination-info">
          Showing {{ $offset + 1 }}–{{ $offset + count($records) }} of {{ $total }} records
        </div>
        <div class="pagination-controls">
          <a href="{{ $pageUrl($page - 1) }}" class="page-btn {{ $page <= 1 ? 'disabled' : '' }}">‹ Prev</a>
          @foreach($pages as $p)
            @if($p === '…')
              <span class="page-ellipsis">…</span>
            @else
              <a href="{{ $pageUrl($p) }}" class="page-btn {{ $p === $page ? 'active' : '' }}">{{ $p }}</a>
            @endif
          @endforeach
          <a href="{{ $pageUrl($page + 1) }}" class="page-btn {{ $page >= $totalPages ? 'disabled' : '' }}">Next ›</a>
        </div>
      </div>
    </div>
  @endif

</main>

<div class="footer">
  SEBON Darta Register &copy; {{ now()->format('Y') }} — Securities Board of Nepal
</div>

<script src="{{ asset('vendor/jquery/3.7.1/jquery.min.js') }}"></script>
<script src="{{ asset('vendor/select2/4.0.13/select2.min.js') }}"></script>
<script>
// BS dates and pagination are rendered on the server (fast). Only alert auto-hide here.
setTimeout(() => {
  document.querySelectorAll('.alert').forEach(el => {
    el.style.transition = 'opacity .5s';
    el.style.opacity = '0';
    setTimeout(() => el.remove(), 500);
  });
}, 5000);
</script>
@endsection

{{-- Shared look & feel for Darta / Chalani reports --}}
<link href="{{ asset('vendor/select2/4.1.0-rc.0/select2.min.css') }}" rel="stylesheet">
<link href="{{ asset('vendor/nepali-datepicker/5.0.6/nepali.datepicker.v5.0.6.min.css') }}" rel="stylesheet">
<style>
body { background: var(--ground); }
.rpt { max-width: 1560px; margin: 0 auto; padding: 22px 24px 48px; font-family: var(--ff-body); color: var(--ink); }
.rpt *, .rpt *::before, .rpt *::after { box-sizing: border-box; }
.nep { font-family: var(--ff-nep); }

/* ── Header ─────────────────────────────────────────── */
.rpt-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 16px; }
.rpt-title { font-family: var(--ff-nep); font-size: 1.55rem; font-weight: 700; color: var(--navy); line-height: 1.25;
    border-left: 4px solid var(--gold); padding-left: 12px; }
.rpt-sub { font-size: var(--fs-sm); color: var(--ink-muted); margin-top: 3px; padding-left: 16px; }
.rpt-switch { display: inline-flex; background: var(--surface); border: 1px solid var(--line); border-radius: 999px; padding: 3px; box-shadow: var(--shadow-sm); }
.rpt-switch a { padding: 7px 16px; border-radius: 999px; font-size: var(--fs-sm); font-weight: 600; color: var(--ink-muted); text-decoration: none; transition: background .15s, color .15s; }
.rpt-switch a:hover { color: var(--navy); }
.rpt-switch a.active { background: var(--navy); color: #fff; }

/* ── Cards ──────────────────────────────────────────── */
.rpt-card { background: var(--surface); border: 1px solid var(--line); border-radius: var(--r); box-shadow: var(--shadow-sm); }
.rpt-filters { padding: 16px 18px 14px; margin-bottom: 16px; }

/* ── Quick date presets ─────────────────────────────── */
.rpt-presets { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin-bottom: 14px; }
.rpt-presets .lbl { font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: var(--ink-muted); margin-right: 4px; }
.rpt-chip { padding: 5px 13px; border: 1px solid var(--line); border-radius: 999px; background: var(--surface); color: var(--ink-soft);
    font-family: var(--ff-nep); font-size: var(--fs-sm); text-decoration: none; transition: all .15s; }
.rpt-chip:hover { border-color: var(--navy-light); color: var(--navy-light); }
.rpt-chip.active { background: var(--accent-lt); border-color: var(--accent); color: var(--accent-dk); font-weight: 600; }

/* ── Filter grid ────────────────────────────────────── */
.rpt-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px 14px; }
.rpt-grid .span-2 { grid-column: span 2; }
@media (max-width: 960px) { .rpt-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 560px) { .rpt-grid { grid-template-columns: 1fr; } .rpt-grid .span-2 { grid-column: auto; } .rpt { padding: 16px; } }
.rpt-field label { display: block; font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: var(--ink-muted); margin-bottom: 5px; }
.rpt-field label .nep { text-transform: none; letter-spacing: 0; font-weight: 600; }
.rpt-input { width: 100%; height: 38px; padding: 0 11px; border: 1px solid #d1d9e6; border-radius: var(--r-sm); background: #fff;
    font-family: inherit; font-size: var(--fs-base); color: var(--ink); transition: border-color .15s, box-shadow .15s; }
.rpt-input:focus { outline: none; border-color: var(--accent); box-shadow: 0 0 0 3px rgba(37, 99, 235, .15); }
.rpt-input.bs-date-input { font-family: var(--ff-nep); }
.rpt-input::placeholder { color: var(--ink-faint); }

.rpt-more { margin-top: 12px; }
.rpt-more summary { display: inline-block; cursor: pointer; list-style: none; font-size: var(--fs-sm); font-weight: 600; color: var(--navy-light); user-select: none; }
.rpt-more summary::-webkit-details-marker { display: none; }
.rpt-more summary::before { content: '▸'; display: inline-block; width: 14px; transition: transform .15s; }
.rpt-more[open] summary::before { transform: rotate(90deg); }
.rpt-more summary .count { background: var(--accent); color: #fff; border-radius: 999px; font-size: 11px; padding: 0 7px; margin-left: 4px; }
.rpt-more .rpt-grid { margin-top: 10px; }

.rpt-actions { display: flex; justify-content: flex-end; align-items: center; gap: 8px; margin-top: 14px; padding-top: 14px; border-top: 1px solid var(--line-soft); }
.rpt-actions .hint { margin-right: auto; font-size: 12px; color: var(--ink-faint); }

/* ── Buttons ────────────────────────────────────────── */
.rpt-btn { display: inline-flex; align-items: center; gap: 6px; height: 38px; padding: 0 18px; border: 1px solid transparent; border-radius: var(--r-sm);
    font-family: inherit; font-size: var(--fs-base); font-weight: 600; text-decoration: none; cursor: pointer; transition: background .15s, border-color .15s; white-space: nowrap; }
.rpt-btn-primary { background: var(--navy); color: #fff; }
.rpt-btn-primary:hover { background: var(--navy-mid); color: #fff; }
.rpt-btn-primary[disabled] { opacity: .7; cursor: wait; }
.rpt-btn-ghost { background: #fff; border-color: var(--line); color: var(--ink-soft); }
.rpt-btn-ghost:hover { border-color: var(--ink-faint); color: var(--ink); }
.rpt-btn-sm { height: 32px; padding: 0 12px; font-size: var(--fs-sm); }

/* ── Results ────────────────────────────────────────── */
.rpt-bar { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; padding: 12px 16px; border-bottom: 1px solid var(--line); }
.rpt-stats { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; font-size: var(--fs-sm); color: var(--ink-muted); }
.rpt-stat strong { font-size: 1.1rem; color: var(--ink); margin-right: 3px; }
.rpt-stat.ok strong { color: var(--success); }
.rpt-stat.warn strong { color: #b45309; }
.rpt-range { font-family: var(--ff-nep); background: var(--ground); border: 1px solid var(--line); padding: 3px 11px; border-radius: 999px; color: var(--ink-soft); }
.rpt-tools { display: flex; gap: 6px; }

.rpt-table-wrap { overflow: auto; max-height: calc(100vh - 250px); min-height: 160px; }
table.rpt-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: var(--fs-sm); }
.rpt-table thead th { position: sticky; top: 0; z-index: 1; background: var(--navy); color: #fff; text-align: left; font-family: var(--ff-nep);
    font-weight: 600; padding: 10px 12px; white-space: nowrap; }
.rpt-table tbody td { padding: 9px 12px; border-bottom: 1px solid var(--line-soft); vertical-align: top; }
.rpt-table tbody tr:nth-child(even) td { background: #fafbfd; }
.rpt-table tbody tr:hover td { background: #eef4ff; }
.rpt-table .c-sn { width: 48px; text-align: center; color: var(--ink-faint); font-weight: 600; }
.rpt-table .c-num { font-weight: 700; color: var(--navy-light); white-space: nowrap; }
.rpt-table .c-date { white-space: nowrap; font-family: var(--ff-nep); }
.rpt-table .c-date small { display: block; font-family: var(--ff-mono); font-size: 11px; color: var(--ink-faint); }
.rpt-table .c-subject { min-width: 260px; max-width: 460px; line-height: 1.45; }
.rpt-table .c-office { min-width: 220px; max-width: 380px; line-height: 1.45; }
.rpt-table td.col-screen { min-width: 180px; }
.rpt-table .muted { display: block; color: var(--ink-muted); font-size: 12px; margin-top: 2px; }
.rpt-fy { display: inline-block; padding: 1px 8px; border-radius: 4px; background: var(--accent-lt); color: var(--accent-dk); font-size: 12px; font-weight: 600; white-space: nowrap; }
.rpt-badge { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 11.5px; font-weight: 600; white-space: nowrap; }
.rpt-badge.ok { background: var(--success-bg); color: var(--success); border: 1px solid var(--success-bd); }
.rpt-badge.warn { background: var(--warning-bg); color: var(--warning); border: 1px solid var(--warning-bd); }

.rpt-empty { text-align: center; padding: 56px 20px; color: var(--ink-muted); }
.rpt-empty .ico { font-size: 40px; margin-bottom: 8px; }
.rpt-empty h3 { font-size: 1rem; color: var(--ink-soft); margin: 0 0 4px; }
.rpt-error { background: var(--danger-bg); border: 1px solid var(--danger-bd); color: var(--danger-dk); padding: 12px 16px; border-radius: var(--r-sm); margin-bottom: 16px; font-size: var(--fs-sm); }

/* ── Select2 to match inputs ───────────────────────── */
.rpt .select2-container .select2-selection--single { height: 38px; border: 1px solid #d1d9e6; border-radius: var(--r-sm); }
.rpt .select2-container .select2-selection--single .select2-selection__rendered { line-height: 36px; padding-left: 11px; color: var(--ink); font-size: var(--fs-base); }
.rpt .select2-container .select2-selection--single .select2-selection__arrow { height: 36px; }
.rpt .select2-container--focus .select2-selection--single,
.rpt .select2-container--open .select2-selection--single { border-color: var(--accent); }
.select2-dropdown { border-color: #d1d9e6; font-size: var(--fs-sm); }

/* ── Print ──────────────────────────────────────────── */
.print-only { display: none; }
.print-head { text-align: center; margin-bottom: 8px; padding-bottom: 6px; border-bottom: 1px solid #000; font-family: var(--ff-nep); color: #000; }
.print-head .org { font-size: 15pt; font-weight: 700; }
.print-head .name { font-size: 12pt; font-weight: 600; }
.print-head .meta { font-size: 10pt; display: flex; justify-content: center; gap: 18px; margin-top: 2px; }
.print-foot { margin-top: 10px; padding-top: 4px; border-top: 1px solid #000; font-size: 9pt; text-align: right; font-family: var(--ff-nep); }

@media print {
    @page { size: A4 landscape; margin: 10mm; }
    body { padding-top: 0 !important; background: #fff !important; }
    body > *:not(.rpt) { display: none !important; }
    .rpt { padding: 0; max-width: none; }
    .no-print, .col-screen { display: none !important; }
    .print-only { display: block !important; }
    .rpt-card { border: none; box-shadow: none; }
    .rpt-table-wrap { max-height: none; overflow: visible; }
    table.rpt-table { font-size: 9.5pt; }
    .rpt-table thead { display: table-header-group; }
    .rpt-table thead th { position: static; background: none !important; color: #000; border: 1px solid #000; text-align: center; white-space: normal; padding: 5px 6px; }
    .rpt-table tbody td { background: none !important; color: #000; border: 1px solid #000; padding: 4px 6px; }
    .rpt-table tr { page-break-inside: avoid; }
    .rpt-table .c-date small, .rpt-table .muted { display: none !important; }
    .rpt-table .c-num, .rpt-table .c-sn { color: #000; font-weight: normal; }
    .rpt-fy, .rpt-badge { background: none; border: none; color: #000; padding: 0; }
}
</style>

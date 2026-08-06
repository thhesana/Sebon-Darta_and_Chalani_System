<?php
session_start();
include "header.php";

// ── Auth guard ────────────────────────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'User';

// ── DB Connection via db.php ──────────────────────────────────────────────────
include 'db.php';

// ── Filters ───────────────────────────────────────────────────────────────────
$search        = trim($_GET['search'] ?? '');
$fy_filter     = trim($_GET['fy'] ?? '');
$office_filter = trim($_GET['office'] ?? '');

// ── Fetch ALL Darta records ───────────────────────────────────────────────────
$sql = "
    SELECT
        d.Darta_SEBON_ID,
        d.DARTA_NUMBER,
        CONVERT(varchar, d.DARTA_MITI, 23)       AS DARTA_MITI,
        d.DARTA_PATRA_SANKHYA,
        CONVERT(varchar, d.DARTA_PATRA_MITI, 23) AS DARTA_PATRA_MITI,
        d.darta_subject,
        d.createon,
        ISNULL(f.fy, 'N/A')                       AS fy,
        d.fiscal_year_master_id,
        ISNULL(o.officeList_engName, 'N/A')        AS OfficeName,
        ISNULL(o.officeList_NepaliName, '')         AS OfficeNepali,
        d.OfficeList_id
    FROM dbo.Darta_SEBON d
    LEFT JOIN dbo.fiscal_year_master f ON d.fiscal_year_master_id = f.fiscal_year_master_id
    LEFT JOIN dbo.OfficeList         o ON d.OfficeList_id         = o.OfficeList_id
    WHERE 1=1
";

$params = [];

if ($search !== '') {
    $sql .= " AND (
                d.darta_subject LIKE ?
                OR d.DARTA_PATRA_SANKHYA LIKE ?
                OR d.DARTA_NUMBER LIKE ?
             )";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($fy_filter !== '') {
    $sql .= " AND d.fiscal_year_master_id = ?";
    $params[] = $fy_filter;
}
if ($office_filter !== '') {
    $sql .= " AND d.OfficeList_id = ?";
    $params[] = $office_filter;
}

$sql .= " ORDER BY d.fiscal_year_master_id DESC, d.DARTA_NUMBER DESC";

$stmt = sqlsrv_query($conn, $sql, $params);
if ($stmt === false) {
    die('<div class="db-error">Query failed: ' . print_r(sqlsrv_errors(), true) . '</div>');
}
$records = [];
while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $records[] = $row;
}

// ── FY dropdown ───────────────────────────────────────────────────────────────
$fyStmt = sqlsrv_query($conn, "SELECT fiscal_year_master_id, fy FROM dbo.fiscal_year_master ORDER BY fy_startdate DESC");
$fyList = [];
while ($r = sqlsrv_fetch_array($fyStmt, SQLSRV_FETCH_ASSOC)) { $fyList[] = $r; }

// ── Office dropdown (active only, bilingual) ──────────────────────────────────
$officeStmt = sqlsrv_query($conn, "
    SELECT OfficeList_id,
           officeList_engName,
           officeList_NepaliName,
           CONCAT(officeList_engName, ' — ', officeList_NepaliName) AS officeDisplayName
    FROM dbo.OfficeList
    WHERE active = 1
    ORDER BY officeList_engName
");
$officeList = [];
while ($r = sqlsrv_fetch_array($officeStmt, SQLSRV_FETCH_ASSOC)) { $officeList[] = $r; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Darta Register — SEBON</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Tiro+Devanagari+Nepali&family=DM+Sans:wght@300;400;500;600&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet">
<!-- Nepali Date Picker -->
<link href="https://nepalidatepicker.sajanmaharjan.com.np/v5/nepali.datepicker/css/nepali.datepicker.v5.0.6.min.css" rel="stylesheet" type="text/css"/>
<style>
  :root {
    --navy:     #0f2044;
    --navy-mid: #1a3460;
    --gold:     #c8922a;
    --gold-lt:  #f0c060;
    --cream:    #f7f4ef;
    --cream-dk: #ede8e0;
    --red:      #c0392b;
    --green:    #1a7a4a;
    --text:     #1c1c2e;
    --muted:    #6b7280;
    --border:   #d6cfc4;
    --white:    #ffffff;
    --shadow:   0 4px 24px rgba(15,32,68,.10);
    --radius:   10px;
  }

  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  body {
    font-family: 'DM Sans', sans-serif;
    background: var(--cream);
    color: var(--text);
    min-height: 100vh;
  }

  .container { max-width: 1400px; margin: 0 auto; padding: 2rem 1.5rem; }

  /* ── Page bar ── */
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

  /* ── Alerts ── */
  .alert {
    padding: .8rem 1.2rem; border-radius: var(--radius);
    margin-bottom: 1rem; font-size: .9rem; font-weight: 500;
    display: flex; align-items: center; gap: .5rem;
  }
  .alert-success { background: #d1fae5; color: #065f46; border-left: 4px solid var(--green); }
  .alert-error   { background: #fee2e2; color: #7f1d1d; border-left: 4px solid var(--red); }

  /* ── Filter bar ── */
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

  /* ── Table ── */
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

  /* dark box badge — restored */
  .darta-num {
    font-family: 'DM Mono', monospace; font-weight: 500;
    background: var(--navy); color: var(--white);
    padding: .2rem .6rem; border-radius: 5px; font-size: .82rem; white-space: nowrap;
  }

  /* plain text — normal color */
  .fy-badge {
    font-size: .85rem;
    color: var(--text);
  }

  .subject-cell { max-width: 240px; }
  .subject-text {
    display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;
    overflow: hidden; line-height: 1.4;
  }

  /* plain, uniform date cells */
  .date-cell {
    font-size: .84rem;
    color: var(--text);
    white-space: nowrap;
  }

  .office-cell { font-size: .84rem; max-width: 200px; }
  .office-nepali { font-size: .78rem; color: var(--muted); margin-top: 2px; font-family: 'Tiro Devanagari Nepali', serif; }

  /* ── Actions ── */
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

  /* ── Empty ── */
  .empty-state { text-align: center; padding: 4rem 2rem; color: var(--muted); }
  .empty-state .empty-icon { font-size: 3rem; margin-bottom: 1rem; opacity: .4; }
  .empty-state p { font-size: .95rem; }

  /* ── Pagination ── */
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
  .page-btn:hover { border-color: var(--navy); color: var(--navy); }
  .page-btn.active { background: var(--navy); color: #fff; border-color: var(--navy); }
  .page-btn:disabled, .page-btn.disabled { opacity: .4; cursor: not-allowed; pointer-events: none; }
  .page-ellipsis { padding: 0 .3rem; color: var(--muted); font-size: .82rem; }

  /* ── Footer ── */
  .footer {
    text-align: center; padding: 2rem; font-size: .78rem; color: var(--muted);
    border-top: 1px solid var(--border); margin-top: 2rem;
  }

  /* ── Select2 overrides ── */
  .select2-container .select2-selection--single {
    height: 38px !important; border: 1px solid var(--border) !important;
    border-radius: 7px !important; background: var(--cream) !important;
    display: flex; align-items: center;
  }
  .select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 36px !important; color: var(--text) !important;
    padding-left: .75rem !important; font-size: .9rem; font-family: 'DM Sans', sans-serif;
  }
  .select2-container--default .select2-selection--single .select2-selection__arrow { height: 36px !important; }
  .select2-dropdown {
    border: 1px solid var(--border) !important; border-radius: 7px !important;
    font-family: 'DM Sans', sans-serif; font-size: .88rem;
  }
  .select2-container--default .select2-results__option--highlighted[aria-selected] {
    background-color: var(--navy) !important;
  }
  .select2-search--dropdown .select2-search__field {
    border: 1px solid var(--border) !important; border-radius: 5px !important;
    font-family: 'DM Sans', sans-serif;
  }
  .office-opt-eng    { font-weight: 500; color: #1c1c2e; font-size: .88rem; }
  .office-opt-nepali { font-size: .8rem; color: #6b7280; margin-top: 1px; font-family: 'Tiro Devanagari Nepali', serif; }

  @media (max-width: 768px) {
    .container { padding: 1rem; }
    table { font-size: .8rem; }
    td, th { padding: .6rem .75rem; }
    .page-bar { flex-direction: column; align-items: flex-start; }
  }
</style>
</head>
<body>

<!-- Nepali Date Picker JS -->
<script src="https://nepalidatepicker.sajanmaharjan.com.np/v5/nepali.datepicker/js/nepali.datepicker.v5.0.6.min.js" type="text/javascript"></script>

<main class="container">

  <?php if (isset($_GET['deleted'])): ?>
    <div class="alert <?= $_GET['deleted'] === 'success' ? 'alert-success' : 'alert-error' ?>">
      <?= $_GET['deleted'] === 'success'
        ? '✅ Darta record deleted successfully.'
        : '❌ Failed to delete. Record not found or unauthorized.' ?>
    </div>
  <?php endif; ?>
  <?php if (isset($_GET['saved'])): ?>
    <div class="alert alert-success">
      ✅ Darta record saved successfully. Darta No: <strong><?= htmlspecialchars($_GET['no'] ?? '') ?></strong>
    </div>
  <?php endif; ?>
  <?php if (isset($_GET['updated'])): ?>
    <div class="alert alert-success">✅ Darta record updated successfully.</div>
  <?php endif; ?>

  <!-- Page bar -->
  <div class="page-bar">
    <div class="page-title">चिठी पुर्जी दर्ता किताब</div>
    <a href="add_darta.php" class="btn-primary">＋ New Darta Entry</a>
  </div>

  <!-- Filter bar -->
  <form method="GET" action="" id="filterForm">
    <div class="filter-bar">
      <div class="filter-group">
        <label>Search</label>
        <input type="text" name="search"
               placeholder="Darta Number or Subject or Patra Sankhya…"
               value="<?= htmlspecialchars($search) ?>">
      </div>
      <button type="submit" class="btn-filter">🔍 Search</button>
      <a href="darta_view.php" class="btn-reset">✕ Reset</a>
    </div>
  </form>

  <?php if (empty($records)): ?>
    <div class="empty-state">
      <div class="empty-icon">📭</div>
      <p>No Darta records found.<br>
        <?= ($search || $fy_filter || $office_filter)
          ? 'Try clearing your filters.'
          : '<a href="add_darta.php">Add your first entry →</a>' ?>
      </p>
    </div>
  <?php else: ?>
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
            <?php foreach ($records as $i => $row): ?>
            <tr data-index="<?= $i ?>">
              <td class="sn-cell"><?= $i + 1 ?></td>
              <td><span class="fy-badge"><?= htmlspecialchars($row['fy']) ?></span></td>
              <td><span class="darta-num"><?= htmlspecialchars($row['DARTA_NUMBER']) ?></span></td>
              <td class="date-cell ad-to-bs" data-ad="<?= htmlspecialchars($row['DARTA_MITI']) ?>">…</td>
              <td><strong><?= htmlspecialchars($row['DARTA_PATRA_SANKHYA']) ?></strong></td>
              <td class="date-cell ad-to-bs" data-ad="<?= htmlspecialchars($row['DARTA_PATRA_MITI']) ?>">…</td>
              <td class="office-cell">
                <?= htmlspecialchars($row['OfficeName']) ?>
                <?php if (!empty($row['OfficeNepali'])): ?>
                  <div class="office-nepali"><?= htmlspecialchars($row['OfficeNepali']) ?></div>
                <?php endif; ?>
              </td>
              <td class="subject-cell">
                <div class="subject-text" title="<?= htmlspecialchars($row['darta_subject']) ?>">
                  <?= htmlspecialchars($row['darta_subject']) ?>
                </div>
              </td>
              <td class="date-cell">
                <span class="ad-to-bs" data-ad="<?= htmlspecialchars(is_object($row['createon']) ? $row['createon']->format('Y-m-d') : date('Y-m-d', strtotime($row['createon']))) ?>">…</span>
                <br>
                <small style="color:var(--muted);font-size:.75rem;">
                  <?= htmlspecialchars(is_object($row['createon']) ? $row['createon']->format('H:i') : date('H:i', strtotime($row['createon']))) ?>
                </small>
              </td>
              <td>
                <div class="actions">
                  <?php if ($row['DARTA_MITI'] === date('Y-m-d')): ?>
                    <a href="edit_darta.php?id=<?= $row['Darta_SEBON_ID'] ?>" class="btn-edit">✏ Edit</a>
                  <?php endif; ?>
                  <a href="print.php?id=<?= $row['Darta_SEBON_ID'] ?>" target="_blank" class="btn-print-row">🖨️ Print</a>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="pagination-bar">
        <div class="pagination-info" id="paginationInfo"></div>
        <div class="pagination-controls" id="paginationControls"></div>
      </div>
    </div>
  <?php endif; ?>

</main>

<div class="footer">
  SEBON Darta Register &copy; <?= date('Y') ?> — Securities Board of Nepal
</div>

<!-- jQuery + Select2 -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<script>
// ── AD → BS conversion ────────────────────────────────────────────────────────
document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll(".ad-to-bs").forEach(function (cell) {
        var adStr = (cell.getAttribute("data-ad") || "").trim();
        if (!adStr || adStr === '' || adStr === 'N/A') {
            cell.textContent = "—";
            return;
        }
        try {
            cell.textContent = NepaliFunctions.AD2BS(adStr, "YYYY-MM-DD");
        } catch (e) {
            cell.textContent = "—";
        }
    });
});

// ── Select2 ───────────────────────────────────────────────────────────────────
$(document).ready(function () {
  $('#officeSelect').select2({
    placeholder: '— All Offices / सबै कार्यालय —',
    allowClear: true,
    width: '100%',
    templateResult: function (data) {
      if (!data.id) return data.text;
      const eng = $(data.element).data('eng') || data.text;
      const nep = $(data.element).data('nep') || '';
      const $wrap = $('<div></div>');
      $('<div class="office-opt-eng"></div>').text(eng).appendTo($wrap);
      if (nep) $('<div class="office-opt-nepali"></div>').text(nep).appendTo($wrap);
      return $wrap;
    },
    matcher: function (params, data) {
      if (!params.term || params.term.trim() === '') return data;
      const term = params.term.toLowerCase();
      const eng  = ($(data.element).data('eng') || '').toLowerCase();
      const nep  = ($(data.element).data('nep') || '').toLowerCase();
      const full = (data.text || '').toLowerCase();
      return (eng.includes(term) || nep.includes(term) || full.includes(term)) ? data : null;
    }
  });
});

// ── Pagination ────────────────────────────────────────────────────────────────
const PAGE_SIZE = 25;
let currentPage = 1;
const allRows   = Array.from(document.querySelectorAll('#tableBody tr'));
const totalRows = allRows.length;

function totalPages() { return Math.ceil(totalRows / PAGE_SIZE); }

function renderPage(page) {
  currentPage = page;
  const start = (page - 1) * PAGE_SIZE;
  const end   = start + PAGE_SIZE;
  allRows.forEach((row, idx) => {
    row.style.display = (idx >= start && idx < end) ? '' : 'none';
  });
  let sn = start + 1;
  allRows.slice(start, end).forEach(row => {
    row.querySelector('.sn-cell').textContent = sn++;
  });
  renderPaginationControls();
  updateInfo(start, Math.min(end, totalRows));
}

function updateInfo(start, end) {
  const txt = `Showing ${start + 1}–${end} of ${totalRows} records`;
  document.getElementById('paginationInfo').textContent = txt;
}

function renderPaginationControls() {
  const tp = totalPages();
  const container = document.getElementById('paginationControls');
  container.innerHTML = '';

  const makeBtn = (label, page, disabled, active) => {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'page-btn' + (active ? ' active' : '') + (disabled ? ' disabled' : '');
    btn.textContent = label;
    btn.disabled = disabled;
    if (!disabled && !active) btn.addEventListener('click', () => renderPage(page));
    return btn;
  };

  container.appendChild(makeBtn('‹ Prev', currentPage - 1, currentPage === 1, false));

  const pages = [];
  if (tp <= 7) {
    for (let i = 1; i <= tp; i++) pages.push(i);
  } else if (currentPage <= 4) {
    pages.push(1, 2, 3, 4, 5, '…', tp);
  } else if (currentPage >= tp - 3) {
    pages.push(1, '…', tp - 4, tp - 3, tp - 2, tp - 1, tp);
  } else {
    pages.push(1, '…', currentPage - 1, currentPage, currentPage + 1, '…', tp);
  }

  pages.forEach(p => {
    if (p === '…') {
      const el = document.createElement('span');
      el.className = 'page-ellipsis'; el.textContent = '…';
      container.appendChild(el);
    } else {
      container.appendChild(makeBtn(p, p, false, p === currentPage));
    }
  });

  container.appendChild(makeBtn('Next ›', currentPage + 1, currentPage === tp, false));
}

if (totalRows > 0) renderPage(1);

// ── Auto-dismiss alerts ───────────────────────────────────────────────────────
setTimeout(() => {
  document.querySelectorAll('.alert').forEach(el => {
    el.style.transition = 'opacity .5s';
    el.style.opacity = '0';
    setTimeout(() => el.remove(), 500);
  });
}, 5000);
</script>
</body>
</html>
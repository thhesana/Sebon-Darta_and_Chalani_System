<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (
    !isset($_SESSION['DC_SYSTEM']['loggedin']) ||
    $_SESSION['DC_SYSTEM']['loggedin'] !== true
) {
    header('Location: index.php');
    exit();
}

$username = $_SESSION['DC_SYSTEM']['username'];

include 'header.php';
include 'db.php';

function fixEncoding($val) {
    if (!is_string($val)) return $val;
    if (mb_check_encoding($val, 'UTF-8')) return $val;
    $converted = mb_convert_encoding($val, 'UTF-8', 'UTF-16LE');
    if ($converted !== false && mb_check_encoding($converted, 'UTF-8')) return $converted;
    return mb_convert_encoding($val, 'UTF-8', 'Windows-1252');
}

$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 25;
$offset = ($page - 1) * $limit;

$countStmt = sqlsrv_query($conn, "SELECT COUNT(*) AS total FROM vw_Chalani_Report");
$totalRows = 0;
if ($countStmt && $r = sqlsrv_fetch_array($countStmt, SQLSRV_FETCH_ASSOC)) {
    $totalRows = $r['total'];
}
$totalPages = max(1, (int)ceil($totalRows / $limit));

$sql = "
    SELECT *
    FROM vw_Chalani_Report
    ORDER BY
        CASE WHEN chalani_approved_datetime IS NULL THEN 0 ELSE 1 END,
        fy,
        chalani_number DESC
    OFFSET ? ROWS FETCH NEXT ? ROWS ONLY
";
$stmt = sqlsrv_query($conn, $sql, [$offset, $limit]);
$rows = [];
if ($stmt) {
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        foreach ($row as $k => $v) {
            if (is_string($v)) $row[$k] = fixEncoding($v);
        }
        $rows[] = $row;
    }
}

$pendingCount  = 0;
$assignedCount = 0;
foreach ($rows as $r) {
    if (is_null($r['chalani_approved_datetime'])) $pendingCount++;
    else $assignedCount++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>चलानी किताब — SEBON</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=DM+Mono:wght@400;500&family=Noto+Sans+Devanagari:wght@400;500;600&display=swap" rel="stylesheet">
<link href="https://nepalidatepicker.sajanmaharjan.com.np/v5/nepali.datepicker/css/nepali.datepicker.v5.0.6.min.css" rel="stylesheet">
<script src="https://nepalidatepicker.sajanmaharjan.com.np/v5/nepali.datepicker/js/nepali.datepicker.v5.0.6.min.js"></script>
<style>
/* ══════════════════════════════════════════════════════════
   VARIABLES
══════════════════════════════════════════════════════════ */
:root {
    --navy:       #0f2044;
    --navy-mid:   #1a3460;
    --navy-light: #2355a0;
    --gold:       #c8922a;
    --gold-lt:    #f0c060;
    --cream:      #f7f4ef;
    --cream-dk:   #ede8e0;
    --green:      #166534;
    --green-bg:   #f0fdf4;
    --green-bd:   #86efac;
    --amber:      #92400e;
    --amber-bg:   #fffbeb;
    --amber-bd:   #fcd34d;
    --text:       #1c1c2e;
    --muted:      #64748b;
    --border:     #e2e8f0;
    --white:      #ffffff;
    --shadow-sm:  0 1px 4px rgba(15,32,68,.08);
    --shadow:     0 4px 24px rgba(15,32,68,.10);
    --shadow-lg:  0 8px 40px rgba(15,32,68,.14);
    --radius:     10px;
    --radius-lg:  14px;
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

body {
    font-family: 'DM Sans', 'Segoe UI', sans-serif;
    background: var(--cream);
    color: var(--text);
    min-height: 100vh;
}

.nep { font-family: 'Noto Sans Devanagari', 'DM Sans', sans-serif; }
.mono { font-family: 'DM Mono', monospace; }

/* ══ LAYOUT ══ */
.page-wrap { max-width: 1600px; margin: 0 auto; padding: 2rem 1.5rem 3rem; }

/* ══ HERO HEADER ══ */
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
    font-family: 'Noto Sans Devanagari', 'DM Sans', sans-serif;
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

.btn-new {
    display: inline-flex; align-items: center; gap: .45rem;
    background: var(--gold); color: var(--navy);
    border: none; border-radius: var(--radius);
    padding: .55rem 1.2rem;
    font-size: .85rem; font-weight: 700;
    cursor: pointer; text-decoration: none;
    transition: all .2s; white-space: nowrap;
    box-shadow: 0 2px 12px rgba(200,146,42,.35);
}

.btn-new:hover { background: var(--gold-lt); transform: translateY(-1px); color: var(--navy); }

/* ══ TABLE CARD ══ */
.table-card {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow);
    overflow: hidden;
}

/* ══ TOOLBAR ══ */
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
    font-size: .875rem; font-family: 'DM Sans', sans-serif;
    background: var(--cream); color: var(--text); outline: none;
    transition: border .2s, box-shadow .2s;
}

.search-wrap input:focus {
    border-color: var(--navy); background: #fff;
    box-shadow: 0 0 0 3px rgba(15,32,68,.08);
}

.search-wrap input::placeholder { color: #b0bec5; }

.match-count { font-size: .78rem; color: var(--muted); white-space: nowrap; }

/* ══ TABLE ══ */
.table-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; }

table {
    width: 100%;
    border-collapse: collapse;
    font-size: .845rem;
    table-layout: fixed;   /* KEY: respects colgroup widths */
    min-width: 1100px;     /* ensures scroll kicks in before squishing */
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

/* ── Columns that must stay on one line ── */
.date-bs,
.td-sn {
    white-space: nowrap;
}

/* ── SN ── */
.td-sn {
    font-size: .78rem; font-weight: 500;
    color: var(--muted); text-align: center;
}

/* ── FY ── */
.fy-badge {
    font-size: .82rem;
    font-weight: 500;
    color: var(--text);
}

/* ── Chalani Number ── */
.cn-badge {
    display: inline-block;
    background: var(--navy);
    color: #fff;
    font-family: 'DM Mono', monospace;
    font-size: .76rem; font-weight: 500;
    padding: .22rem .55rem; border-radius: 5px;
    white-space: nowrap; letter-spacing: .02em;
}

.cn-empty {
    font-size: .82rem;
    font-style: italic;
    color: #b0bec5;
}

/* ── Employee name ── */
.emp-name {
    font-size: .82rem;
    font-weight: 500;
    color: var(--text);
}

/* ── Dates ── */
.date-bs {
    font-family: 'Noto Sans Devanagari', 'DM Sans', sans-serif;
    font-size: .8rem;
    color: var(--text);
    white-space: nowrap;
}

/* ── Patra Sankhya ── */
.patra-num {
    font-size: .82rem;
    font-weight: 400;
    color: var(--text);
}

/* ── Subject ── */
.subject-cell {
    font-size: .82rem;
    font-weight: 400;
    color: var(--text);
    font-family: 'Noto Sans Devanagari', 'DM Sans', sans-serif;
}

/* ── Receiver ── */
.receiver-cell {
    font-size: .82rem;
    font-weight: 400;
    color: var(--text);
    font-family: 'Noto Sans Devanagari', 'DM Sans', sans-serif;
}

/* ── CC ── */
.cc-cell {
    font-size: .8rem;
    font-weight: 400;
    color: var(--text);
    font-family: 'Noto Sans Devanagari', 'DM Sans', sans-serif;
}

/* ══ STATUS BADGES ══ */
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

/* ══ ACTION BUTTON ══ */
.btn-assign {
    display: inline-flex; align-items: center; gap: .35rem;
    background: var(--navy); color: #fff;
    border: none; border-radius: 6px;
    padding: .32rem .7rem;
    font-size: .75rem; font-weight: 700;
    font-family: 'DM Sans', sans-serif;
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

/* ══ EMPTY STATE ══ */
.empty-state { text-align: center; padding: 4rem 2rem; color: var(--muted); }
.empty-state .empty-icon { font-size: 2.5rem; margin-bottom: .75rem; opacity: .35; }
.empty-state p { font-size: .9rem; }

/* ══ FOOTER BAR ══ */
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

/* ══ PAGINATION ══ */
.pagination { margin: 0; }

.pagination .page-link {
    color: var(--navy-mid); font-size: .8rem;
    padding: .35rem .65rem; border-color: var(--border);
    font-family: 'DM Sans', sans-serif;
    transition: all .15s;
}

.pagination .page-link:hover { background: var(--cream-dk); color: var(--navy); }

.pagination .page-item.active .page-link {
    background: var(--navy); border-color: var(--navy); color: #fff;
}

.pagination .page-item.disabled .page-link { color: #cbd5e1; }

/* ══ RESPONSIVE ══ */
@media (max-width: 768px) {
    .page-wrap { padding: 1rem; }
    .hero { padding: 1.25rem; }
    .hero-title { font-size: 1.1rem; }
}
</style>
</head>
<body>

<div class="page-wrap">

    <!-- ══ HERO ══ -->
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
                <?php echo number_format($totalRows); ?> Total
            </div>
            <div class="stat-pill">
                <span class="dot amber"></span>
                <?php echo $pendingCount; ?> Pending
            </div>
            <div class="stat-pill">
                <span class="dot green"></span>
                <?php echo $assignedCount; ?> Assigned
            </div>
        </div>
    </div>

    <!-- ══ TABLE CARD ══ -->
    <div class="table-card">

        <!-- Toolbar -->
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

        <!-- Table -->
        <div class="table-scroll">
            <table id="chalaniTable">

                <!-- ══ COLGROUP: controls each column width ══ -->
                <colgroup>
                    <col style="width: 44px;">      <!-- क्र.स. — tight -->
                    <col style="width: 68px;">      <!-- आ.व. — tight -->
                    <col style="width: 78px;">      <!-- चलानी न. -->
                    <col style="width: 120px;">     <!-- माग गर्ने कर्मचारी -->
                    <col style="width: 88px;">      <!-- चलानी मिति -->
                    <col style="width: 72px;">      <!-- पत्र संख्या — tight -->
                    <col style="width: 88px;">      <!-- पत्र मिति -->
                    <col style="width: 220px;">     <!-- विषय — wide -->
                    <col style="width: 190px;">     <!-- पत्र चलान गर्ने कार्यालय — wide -->
                    <col style="width: 130px;">     <!-- बोधार्थ -->
                    <col style="width: 90px;">      <!-- Status -->
                    <col style="width: 82px;">      <!-- Action -->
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
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="12">
                            <div class="empty-state">
                                <div class="empty-icon"><i class="bi bi-inbox"></i></div>
                                <p>No Chalani records found.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php $sn = $offset + 1; foreach ($rows as $row):

                        $chalaniId = (int)(
                            $row['Chalani_SEBON_id']  ??
                            $row['chalani_sebon_id']  ??
                            $row['chalani_id']        ??
                            $row['id']                ?? 0
                        );

                        $isPending = is_null($row['chalani_approved_datetime']);

                        $chalaniDateAD = '';
                        $d = $row['chalani_date'] ?? null;
                        if ($d) $chalaniDateAD = is_object($d) ? $d->format('Y-m-d') : trim($d);

                        $patraDateAD = '';
                        $d = $row['chalani_patra_date'] ?? null;
                        if ($d) $patraDateAD = is_object($d) ? $d->format('Y-m-d') : trim($d);
                    ?>
                    <tr class="<?php echo $isPending ? 'row-pending' : ''; ?>">

                        <!-- SN -->
                        <td class="td-sn"><?php echo $sn++; ?></td>

                        <!-- FY -->
                        <td><span class="fy-badge"><?php echo htmlspecialchars($row['fy'] ?? ''); ?></span></td>

                        <!-- Chalani Number -->
                        <td>
                            <?php if (!empty($row['chalani_number'])): ?>
                                <span class="cn-badge"><?php echo htmlspecialchars($row['chalani_number']); ?></span>
                            <?php else: ?>
                                <span class="cn-empty">—</span>
                            <?php endif; ?>
                        </td>

                        <!-- Employee -->
                        <td>
                            <span class="emp-name">
                                <?php echo htmlspecialchars($row['EmpName'] ?? '—'); ?>
                            </span>
                        </td>

                        <!-- Chalani Date BS -->
                        <td class="date-bs ad-to-bs" data-ad="<?php echo htmlspecialchars($chalaniDateAD); ?>">…</td>

                        <!-- Patra Sankhya -->
                        <td>
                            <span class="patra-num">
                                <?php echo htmlspecialchars($row['chalani_patra_sankhya'] ?? '—'); ?>
                            </span>
                        </td>

                        <!-- Patra Date BS -->
                        <td class="date-bs ad-to-bs" data-ad="<?php echo htmlspecialchars($patraDateAD); ?>">…</td>

                        <!-- Subject -->
                        <td class="subject-cell">
                            <?php echo htmlspecialchars($row['chalani_subject'] ?? '—'); ?>
                        </td>

                        <!-- Receiver -->
                        <td class="receiver-cell">
                            <?php echo htmlspecialchars($row['patra_receiver_for_chalani'] ?? '—'); ?>
                        </td>

                        <!-- CC -->
                        <td class="cc-cell">
                            <?php echo htmlspecialchars($row['patra_receiver_for_chalani_AS_CC'] ?? '—'); ?>
                        </td>

                        <!-- Status -->
                        <td>
                            <?php if ($isPending): ?>
                                <span class="badge-pending">
                                    <i class="bi bi-hourglass-split"></i> Pending
                                </span>
                            <?php else: ?>
                                <span class="badge-assigned">
                                    <i class="bi bi-check-circle-fill"></i> Assigned
                                </span>
                            <?php endif; ?>
                        </td>

                        <!-- Action -->
                        <td>
                            <?php if ($isPending): ?>
                                <button
                                    type="button"
                                    class="btn-assign approve-btn"
                                    data-id="<?php echo $chalaniId; ?>"
                                >
                                    Assign
                                </button>
                            <?php else: ?>
                                <span class="td-dash">—</span>
                            <?php endif; ?>
                        </td>

                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Footer bar -->
        <div class="footer-bar">
            <div class="record-info" id="recordInfo">
                Showing
                <strong><?php echo number_format($offset + 1); ?>–<?php echo number_format(min($offset + $limit, $totalRows)); ?></strong>
                of <strong><?php echo number_format($totalRows); ?></strong> records
            </div>

            <?php if ($totalPages > 1): ?>
            <nav>
                <ul class="pagination pagination-sm">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page - 1; ?>">
                            <i class="bi bi-chevron-left"></i>
                        </a>
                    </li>

                    <?php
                    $start = max(1, $page - 2);
                    $end   = min($totalPages, $page + 2);
                    if ($start > 1): ?>
                        <li class="page-item"><a class="page-link" href="?page=1">1</a></li>
                        <?php if ($start > 2): ?>
                            <li class="page-item disabled"><span class="page-link">…</span></li>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php for ($p = $start; $p <= $end; $p++): ?>
                        <li class="page-item <?php echo $p === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $p; ?>"><?php echo $p; ?></a>
                        </li>
                    <?php endfor; ?>

                    <?php if ($end < $totalPages): ?>
                        <?php if ($end < $totalPages - 1): ?>
                            <li class="page-item disabled"><span class="page-link">…</span></li>
                        <?php endif; ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo $totalPages; ?>"><?php echo $totalPages; ?></a>
                        </li>
                    <?php endif; ?>

                    <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page + 1; ?>">
                            <i class="bi bi-chevron-right"></i>
                        </a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
        </div>

    </div><!-- end .table-card -->
</div><!-- end .page-wrap -->


<script>
/* ── AD → BS ──────────────────────────────────────────────── */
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

/* ── Search ───────────────────────────────────────────────── */
function filterTable() {
    var term  = document.getElementById('searchInput').value.toLowerCase();
    var tbody = document.querySelector('#chalaniTable tbody');
    var rows  = tbody.querySelectorAll('tr');
    var vis   = 0;
    var sn    = <?php echo $offset + 1; ?>;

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
        : 'Showing <strong><?php echo number_format($offset + 1); ?>–<?php echo number_format(min($offset + $limit, $totalRows)); ?></strong> of <strong><?php echo number_format($totalRows); ?></strong> records';
}

/* ── Assign action ────────────────────────────────────────── */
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

    fetch('approve_chalani.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body:    'chalani_id=' + encodeURIComponent(chalaniId)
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
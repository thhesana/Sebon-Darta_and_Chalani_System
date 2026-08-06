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

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'User';

$search          = trim($_GET['search']          ?? '');
$fy_filter       = trim($_GET['fy']              ?? '');
$office_filter   = trim($_GET['office']          ?? '');
$darta_miti_from = trim($_GET['darta_miti_from'] ?? '');
$darta_miti_to   = trim($_GET['darta_miti_to']   ?? '');
$user_filter     = trim($_GET['darta_user']      ?? '');

$has_filter = ($search !== '' || $fy_filter !== '' || $office_filter !== ''
    || $darta_miti_from !== '' || $darta_miti_to !== '' || $user_filter !== '');

$records   = [];
$sqlErrors = [];

if ($darta_miti_from === '' && $darta_miti_to === '') {
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $darta_miti_from = $yesterday;
    $darta_miti_to   = $yesterday;
}

if($has_filter){
    $sql = "
        SELECT
            d.Darta_SEBON_ID,
            d.DARTA_NUMBER,
            CONVERT(varchar, d.DARTA_MITI, 23)       AS DARTA_MITI,
            d.DARTA_PATRA_SANKHYA,
            CONVERT(varchar, d.DARTA_PATRA_MITI, 23) AS DARTA_PATRA_MITI,
            d.darta_subject,
            d.createon,
            d.darta_user_id,
            ISNULL(f.fy, 'N/A')                       AS fy,
            d.fiscal_year_master_id,
            ISNULL(o.officeList_engName,    'N/A')    AS OfficeName,
            ISNULL(o.officeList_NepaliName, '')        AS OfficeNepali,
            d.OfficeList_id,
            ISNULL(u.username, 'N/A')                  AS EnteredBy
        FROM dbo.Darta_SEBON d
        LEFT JOIN dbo.fiscal_year_master  f ON d.fiscal_year_master_id = f.fiscal_year_master_id
        LEFT JOIN dbo.OfficeList          o ON d.OfficeList_id         = o.OfficeList_id
        LEFT JOIN dbo.DartaChalaniUsers   u ON d.darta_user_id         = u.user_id
        WHERE 1=1";

    $params = [];

    if($search !== ''){
        $sql .= " AND (d.darta_subject LIKE ? OR d.DARTA_PATRA_SANKHYA LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    if($fy_filter !== ''){
        $sql .= " AND d.fiscal_year_master_id = ?";
        $params[] = $fy_filter;
    }
    if($office_filter !== ''){
        $sql .= " AND d.OfficeList_id = ?";
        $params[] = $office_filter;
    }
    if($darta_miti_from !== ''){
        $sql .= " AND d.DARTA_MITI >= ?";
        $params[] = $darta_miti_from;
    }
    if($darta_miti_to !== ''){
        $sql .= " AND d.DARTA_MITI <= ?";
        $params[] = $darta_miti_to;
    }
    if($user_filter !== ''){
        $sql .= " AND d.darta_user_id = ?";
        $params[] = $user_filter;
    }

    $sql .= " ORDER BY d.fiscal_year_master_id DESC, d.DARTA_NUMBER asc";

    $stmt = empty($params)
        ? sqlsrv_query($conn, $sql)
        : sqlsrv_query($conn, $sql, $params);

    if($stmt){
        while($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)){
            if(isset($row['createon']) && $row['createon'] instanceof DateTime)
                $row['createon'] = $row['createon']->format('Y-m-d H:i');
            $records[] = $row;
        }
        sqlsrv_free_stmt($stmt);
    } else {
        $sqlErrors = sqlsrv_errors() ?? [];
    }
}

$fyStmt = sqlsrv_query($conn, "SELECT fiscal_year_master_id, fy FROM dbo.fiscal_year_master ORDER BY fy_startdate DESC");
$fyList = [];
$fyErrors = [];
if($fyStmt){
    while($r = sqlsrv_fetch_array($fyStmt, SQLSRV_FETCH_ASSOC)) $fyList[] = $r;
} else {
    $fyErrors = sqlsrv_errors() ?? [];
}

$officeList   = [];
$officeErrors = [];
$officeRaw    = "SELECT OfficeList_id,
       ISNULL(CAST(officeList_engName    AS NVARCHAR(500)),'') AS officeList_engName,
       ISNULL(CAST(officeList_NepaliName AS NVARCHAR(500)),'') AS officeList_NepaliName
FROM dbo.OfficeList
ORDER BY officeList_engName";
$officeStmt = sqlsrv_query($conn, $officeRaw);
if($officeStmt){
    while($r = sqlsrv_fetch_array($officeStmt, SQLSRV_FETCH_ASSOC)){
        $r['officeDisplayName'] = trim($r['officeList_engName'])
            . ' — '
            . trim($r['officeList_NepaliName']);
        $officeList[] = $r;
    }
} else {
    $officeErrors = sqlsrv_errors() ?? [];
}

$userList   = [];
$userErrors = [];
$userStmt = sqlsrv_query($conn,
    "SELECT CAST(user_id AS VARCHAR(50)) AS darta_user_id,
            ISNULL(CAST(username AS NVARCHAR(200)),'') AS username
     FROM dbo.DartaChalaniUsers
     ORDER BY username");
if($userStmt){
    while($r = sqlsrv_fetch_array($userStmt, SQLSRV_FETCH_ASSOC)) $userList[] = $r;
} else {
    $userErrors = sqlsrv_errors() ?? [];
}
?>
<!DOCTYPE html>
<html lang="ne">
<head>
<meta charset="UTF-8">
<title>Darta Report</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Kalimati&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">

<style>

.kalimati {
    font-family: 'Kalimati', 'Noto Serif Devanagari', 'Arial Unicode MS', sans-serif !important;
}

/* ── SCREEN ── */
body { font-family: sans-serif; background: #f5f7fa; color: #1a2332; }

.page-header {
    background: #0f2744; color: #fff;
    padding: 18px 24px; border-radius: 10px;
    margin-bottom: 18px;
    display: flex; justify-content: space-between; align-items: center;
}
.page-header h4 { margin: 0; font-size: 20px; }

.filter-panel {
    background: #fff; border-radius: 10px;
    padding: 20px; margin-bottom: 16px; border: 1px solid #e2e8f0;
}
.filter-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 14px;
    margin-bottom: 14px;
    align-items: start;
}
.filter-grid .span2 { grid-column: span 2; }
.filter-grid .span3 { grid-column: span 3; }

.filter-label {
    display: block; font-size: 11px; font-weight: 700;
    color: #64748b; margin-bottom: 5px;
    text-transform: uppercase; letter-spacing: .4px;
}
.filter-control {
    width: 100%; padding: 7px 10px;
    border: 1px solid #d1d9e6; border-radius: 6px; font-size: 13px;
    height: 36px; box-sizing: border-box;
}
.filter-control:focus {
    outline: none; border-color: #1b5faa;
    box-shadow: 0 0 0 3px rgba(27,95,170,.12);
}
.date-row { display: flex; gap: 8px; align-items: center; }
.date-row input { flex: 1; }
.date-sep { font-size: 12px; color: #94a3b8; white-space: nowrap; }

.select2-container { width: 100% !important; }
.select2-container .select2-selection--single {
    height: 36px !important; border: 1px solid #d1d9e6 !important;
    border-radius: 6px !important; display: flex !important;
    align-items: center !important; font-size: 13px !important;
    background: #fff !important; box-shadow: none !important;
}
.select2-container--default.select2-container--focus .select2-selection--single,
.select2-container--default.select2-container--open .select2-selection--single {
    border-color: #1b5faa !important;
    box-shadow: 0 0 0 3px rgba(27,95,170,.12) !important;
    outline: none !important;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 34px !important; padding-left: 10px !important;
    padding-right: 28px !important; color: #1a2332 !important;
    font-size: 13px !important; white-space: nowrap;
    overflow: hidden; text-overflow: ellipsis;
}
.select2-container--default .select2-selection--single .select2-selection__placeholder { color: #94a3b8 !important; }
.select2-container--default .select2-selection--single .select2-selection__arrow { height: 34px !important; right: 6px !important; }
.select2-container--default .select2-selection--single .select2-selection__clear { margin-top: 2px; color: #94a3b8; font-size: 16px; font-weight: 400; margin-right: 4px; }
.select2-container--default .select2-selection--single .select2-selection__clear:hover { color: #e53e3e; }
.select2-dropdown { border: 1px solid #d1d9e6 !important; border-radius: 6px !important; box-shadow: 0 4px 16px rgba(0,0,0,.10) !important; overflow: hidden; }
.select2-container--default .select2-search--dropdown .select2-search__field { border: 1px solid #d1d9e6 !important; border-radius: 5px !important; padding: 6px 8px !important; font-size: 13px !important; outline: none !important; }
.select2-container--default .select2-search--dropdown .select2-search__field:focus { border-color: #1b5faa !important; }
.select2-results__option { font-size: 13px !important; padding: 7px 10px !important; }
.select2-results__option--highlighted[aria-selected] { background-color: #1b5faa !important; }
.select2-results__option[aria-selected=true] { background-color: #e8f0fb !important; color: #1b5faa !important; }

.table-card    { background: #fff; border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 2px 8px rgba(0,0,0,.05); }
.record-count  { font-size: 13px; color: #64748b; padding: 10px 14px; border-bottom: 1px solid #f0f4f8; }
.table-wrapper { overflow-x: auto; max-height: 65vh; overflow-y: auto; }

table    { width: 100%; border-collapse: collapse; font-size: 13px; }
thead th {
    background: #0f2744; color: #fff; padding: 10px 12px;
    font-weight: 700; position: sticky; top: 0; z-index: 2; white-space: nowrap;
}
tbody td       { padding: 8px 12px; vertical-align: middle; border-bottom: 1px solid #f0f4f8; }
tbody tr:hover { background: #f0f7ff; }

.sn-cell     { text-align: center; font-weight: 700; color: #94a3b8; width: 40px; }
.darta-num   { font-weight: 700; color: #1b5faa; }

.table-footer {
    padding: 12px 16px; border-top: 1px solid #e2e8f0;
    display: flex; justify-content: space-between; align-items: center;
    background: #f8fafc; border-radius: 0 0 10px 10px;
}

.prompt-state { text-align: center; padding: 60px 20px; color: #94a3b8; }
.prompt-state .prompt-icon { font-size: 48px; margin-bottom: 12px; }
.prompt-state h3 { font-size: 18px; color: #64748b; margin-bottom: 8px; }
.prompt-state p { font-size: 14px; }

.screen-table-wrap { display: block; }
.print-only-wrap   { display: none; }
.print-header      { display: none; }
.print-footer-note { display: none; }

/* ── PRINT ── */
@media print {

    body > *                { display: none !important; }
    body > .container-fluid { display: block !important; }

    .page-header,
    .filter-panel,
    .table-footer,
    .record-count,
    .screen-table-wrap,
    .no-print { display: none !important; }

    .print-header      { display: block !important; }
    .print-only-wrap   { display: block !important; }
    .print-footer-note { display: flex !important; }

    body {
        background: #fff !important;
        margin: 0; padding: 0;
        color: #000;
        font-family: 'Kalimati', 'Noto Serif Devanagari', 'Arial Unicode MS', sans-serif;
    }

    .container-fluid { padding: 6mm 8mm !important; }

    .table-card { border: none !important; box-shadow: none !important; }

    .print-only-wrap table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
        font-size: 10pt;
    }

    .print-only-wrap thead th,
    .print-only-wrap tbody td {
        border: 1px solid #000;
        padding: 5px 7px;
        font-size: 10pt;
        color: #000;
    }

    .print-only-wrap thead th {
        background: none !important;
        font-weight: 700;
        text-align: center;
        white-space: normal;
        word-break: break-word;
    }

    /* ── DEFAULT: no wrap (keeps darta number, miti, etc. on one line) ── */
    .print-only-wrap tbody td {
        white-space: nowrap;
        vertical-align: top;
    }

    /* ── WRAP ALLOWED: col 5 (पत्र संख्या), col 7 (कार्यालय), col 8 (विषय), col 9 (User) ── */
    .print-only-wrap tbody td:nth-child(5),
    .print-only-wrap tbody td:nth-child(7),
    .print-only-wrap tbody td:nth-child(8),
    .print-only-wrap tbody td:nth-child(9) {
        white-space: normal;
        word-break: break-word;
        overflow-wrap: anywhere;
    }

    .print-only-wrap tbody tr:nth-child(even) td { background: none !important; }

    .sn-cell, .darta-num {
        font-weight: normal;
        text-align: center;
        color: #000;
    }
}

/* ── PRINT HEADER ── */
.print-header {
    text-align: center; margin-bottom: 10px; padding-bottom: 6px;
    border-bottom: 1px solid #000;
    font-family: 'Kalimati', 'Noto Serif Devanagari', sans-serif; color: #000;
}
.print-header .org-name  { font-size: 16pt; font-weight: 700; }
.print-header .report-name { font-size: 12pt; font-weight: 600; }
.print-header .report-meta {
    font-size: 10pt; display: flex;
    justify-content: center; gap: 20px;
}

/* ── PRINT FOOTER ── */
.print-footer-note {
    margin-top: 12px; font-size: 9pt; color: #000;
    display: flex; justify-content: flex-end;
    border-top: 1px solid #000; padding-top: 5px;
    font-family: 'Kalimati', sans-serif;
}

</style>
</head>
<body>

<div class="container-fluid mt-4 mb-5 px-4">

    <div class="page-header no-print">
        <div><h4>चिठी पुर्जी दर्ता किताब</h4></div>
    </div>

    <?php if(!empty($sqlErrors)): ?>
    <div class="alert alert-danger no-print">
        <strong>Main SQL Error:</strong><br>
        <?php foreach($sqlErrors as $e) echo htmlspecialchars($e['message']).'<br>'; ?>
    </div>
    <?php endif; ?>

    <?php if(isset($_GET['debug'])): ?>
    <div class="alert alert-warning no-print" style="font-size:12px; font-family:monospace; line-height:1.8;">
        <strong>🔍 DROPDOWN DEBUG</strong><br>
        <strong>FY:</strong> <?php echo count($fyList); ?> rows
        <?php if(!empty($fyErrors)): ?>
            &nbsp;<span style="color:red;">ERROR: <?php foreach($fyErrors as $e) echo htmlspecialchars($e['message']); ?></span>
        <?php elseif(!empty($fyList)): ?>
            &nbsp;✅ First: <?php echo htmlspecialchars(json_encode($fyList[0])); ?>
        <?php else: ?>
            &nbsp;<span style="color:orange;">⚠ 0 rows</span>
        <?php endif; ?><br>
        <strong>Office:</strong> <?php echo count($officeList); ?> rows
        <?php if(!empty($officeErrors)): ?>
            &nbsp;<span style="color:red;">ERROR: <?php foreach($officeErrors as $e) echo htmlspecialchars($e['message']); ?></span>
        <?php elseif(!empty($officeList)): ?>
            &nbsp;✅ First: <?php echo htmlspecialchars(json_encode($officeList[0])); ?>
        <?php else: ?>
            &nbsp;<span style="color:orange;">⚠ 0 rows</span>
        <?php endif; ?><br>
        <strong>Users:</strong> <?php echo count($userList); ?> rows
        <?php if(!empty($userErrors)): ?>
            &nbsp;<span style="color:red;">ERROR: <?php foreach($userErrors as $e) echo htmlspecialchars($e['message']); ?></span>
        <?php elseif(!empty($userList)): ?>
            &nbsp;✅ First: <?php echo htmlspecialchars(json_encode($userList[0])); ?>
        <?php else: ?>
            &nbsp;<span style="color:orange;">⚠ 0 rows</span>
        <?php endif; ?><br>
        <strong>DB connection:</strong>
        <?php echo $conn ? '✅ Connected' : '<span style="color:red;">❌ No connection</span>'; ?>
    </div>
    <?php endif; ?>

    <!-- Filter Panel -->
    <div class="filter-panel no-print">
    <form method="GET">
        <div class="filter-grid">
            <div class="span3">
                <label class="filter-label">Search Subject / Patra Sankhya</label>
                <input type="text" name="search" class="filter-control"
                       placeholder="Type subject or patra sankhya…"
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div>
                <label class="filter-label">Fiscal Year (आ.व.)</label>
                <select name="fy" id="fySelect">
                    <option value="">— All —</option>
                    <?php foreach($fyList as $f): ?>
                    <option value="<?php echo htmlspecialchars($f['fiscal_year_master_id']); ?>"
                        <?php echo $fy_filter == $f['fiscal_year_master_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($f['fy']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="filter-label">Entered By (User)</label>
                <select name="darta_user" id="userSelect">
                    <option value="">— All —</option>
                    <?php foreach($userList as $u): ?>
                    <option value="<?php echo htmlspecialchars($u['darta_user_id']); ?>"
                        <?php echo $user_filter == $u['darta_user_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($u['username']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="filter-label">Darta Miti — Date Range (AD)</label>
                <div class="date-row">
                    <input type="date" name="darta_miti_from" class="filter-control"
                           value="<?php echo htmlspecialchars($darta_miti_from); ?>">
                    <span class="date-sep">→</span>
                    <input type="date" name="darta_miti_to" class="filter-control"
                           value="<?php echo htmlspecialchars($darta_miti_to); ?>">
                </div>
            </div>
            <div class="span3">
                <label class="filter-label">Office / कार्यालय</label>
                <select name="office" id="officeSelect">
                    <option value="">— All —</option>
                    <?php foreach($officeList as $o): ?>
                    <option value="<?php echo htmlspecialchars($o['OfficeList_id']); ?>"
                        data-eng="<?php echo htmlspecialchars($o['officeList_engName']); ?>"
                        data-nep="<?php echo htmlspecialchars($o['officeList_NepaliName']); ?>"
                        <?php echo $office_filter == $o['OfficeList_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($o['officeDisplayName']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <button type="submit" class="btn btn-primary px-4">🔍 Search</button>
        <a href="darta_report.php" class="btn btn-secondary">Reset</a>
    </form>
    </div>

    <?php if(!$has_filter): ?>
    <div class="prompt-state">
        <div class="prompt-icon">📂</div>
        <h3>No Report Generated Yet</h3>
        <p>Select one or more filters above and click <strong>Search</strong> to view Darta records.</p>
    </div>

    <?php else: ?>

    <div class="table-card">

        <!-- Print header -->
        <div class="print-header">
            <div class="org-name">नेपाल धितोपत्र बोर्ड</div>
            <div class="report-name">चिठी पुर्जी दर्ता किताब</div>
            <div class="report-meta kalimati">
                <?php
                if($fy_filter !== '') {
                    foreach($fyList as $f) {
                        if($f['fiscal_year_master_id'] == $fy_filter) {
                            echo '<span>आ.व.: <strong>'.htmlspecialchars($f['fy']).'</strong></span>';
                            break;
                        }
                    }
                }
                if($darta_miti_from !== '')
                    echo '<span>दर्ता मिति : <strong class="ad-to-bs kalimati" data-ad="'.htmlspecialchars($darta_miti_from).'">…</strong></span>';
                if($darta_miti_to !== '')
                    echo '<span>देखि: <strong class="ad-to-bs kalimati" data-ad="'.htmlspecialchars($darta_miti_to).'">…</strong></span>';
                echo '<span>जम्मा रेकर्ड: <strong>'.count($records).'</strong></span>';
                ?>
            </div>
        </div>

        <!-- Record count (screen only) -->
        <div class="record-count no-print">
            Showing <strong class="kalimati"><?php echo count($records); ?></strong> record(s)
            <?php if($darta_miti_from !== ''): ?>
              &nbsp;|&nbsp; Date:
              <strong class="kalimati"><?php echo htmlspecialchars($darta_miti_from); ?></strong>
              <?php if($darta_miti_to !== '' && $darta_miti_to !== $darta_miti_from): ?>
                &nbsp;to&nbsp; <strong class="kalimati"><?php echo htmlspecialchars($darta_miti_to); ?></strong>
              <?php endif; ?>
            <?php endif; ?>
        </div>

        <!-- SCREEN TABLE -->
        <div class="screen-table-wrap">
            <div class="table-wrapper">
            <table>
            <thead>
                <tr>
                    <th class="sn-cell">क्र. स</th>
                    <th>आ.व.</th>
                    <th>दर्ता न.</th>
                    <th>दर्ता मिति</th>
                    <th>पत्र संख्या</th>
                    <th>पत्र मिति (AD)</th>
                    <th>पत्र मिति (BS)</th>
                    <th>पठाउने अफिसको नाम</th>
                    <th>विषय</th>
                    <th>User</th>
                </tr>
            </thead>
            <tbody>
            <?php if(empty($records)): ?>
                <tr>
                    <td colspan="10" class="text-center py-5" style="color:#94a3b8;">
                        <div style="font-size:36px; margin-bottom:10px;">📭</div>
                        No records found for the selected filters.<br>
                        <small>Try adjusting your filters above.</small>
                    </td>
                </tr>
            <?php else: $sn = 1; foreach($records as $r): ?>
                <tr>
                    <td class="sn-cell kalimati"><?php echo $sn++; ?></td>
                    <td><span class="fy-badge kalimati"><?php echo htmlspecialchars($r['fy'] ?? ''); ?></span></td>
                    <td class="darta-num kalimati"><?php echo htmlspecialchars($r['DARTA_NUMBER'] ?? ''); ?></td>
                    <td class="ad-to-bs kalimati" data-ad="<?php echo htmlspecialchars($r['DARTA_MITI'] ?? ''); ?>">…</td>
                    <td class="kalimati"><strong><?php echo htmlspecialchars($r['DARTA_PATRA_SANKHYA'] ?? ''); ?></strong></td>
                    <td class="kalimati"><?php echo htmlspecialchars($r['DARTA_PATRA_MITI'] ?? ''); ?></td>
                    <td class="ad-to-bs kalimati" data-ad="<?php echo htmlspecialchars($r['DARTA_PATRA_MITI'] ?? ''); ?>">…</td>
                    <td class="office-nep"><?php echo htmlspecialchars($r['OfficeNepali'] ?? ''); ?></td>
                    <td>
                        <div class="subject-text" title="<?php echo htmlspecialchars($r['darta_subject'] ?? ''); ?>">
                            <?php echo htmlspecialchars($r['darta_subject'] ?? ''); ?>
                        </div>
                    </td>
                    <td style="font-size:12px; color:#64748b;"><?php echo htmlspecialchars($r['EnteredBy'] ?? ''); ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
            </table>
            </div>
        </div>

        <!-- PRINT TABLE -->
        <div class="print-only-wrap">
        <table>
        <colgroup>
            <col style="width:4%">   <!-- क्र.सं. -->
            <col style="width:7%">   <!-- आ.व. -->
            <col style="width:6%">   <!-- दर्ता न. -->
            <col style="width:10%">  <!-- दर्ता मिति -->
            <col style="width:10%">  <!-- पत्र संख्या -->
            <col style="width:10%">  <!-- पत्र मिति -->
            <col style="width:21%">  <!-- कार्यालय -->
            <col style="width:27%">  <!-- विषय -->
            <col style="width:5%">   <!-- User -->
        </colgroup>
        <thead>
            <tr>
                <th class="sn-cell">क्र.सं.</th>
                <th>आ.व.</th>
                <th>दर्ता न.</th>
                <th>दर्ता मिति</th>
                <th>पत्र संख्या</th>
                <th>पत्र मिति</th>
                <th>पठाउने अफिसको कार्यालय</th>
                <th>विषय</th>
                <th>User</th>
            </tr>
        </thead>
        <tbody>
        <?php if(empty($records)): ?>
            <tr>
                <td colspan="9" style="text-align:center; padding:16px; color:#999;">
                    No records found.
                </td>
            </tr>
        <?php else: $psn = 1; foreach($records as $r): ?>
            <tr>
                <td class="sn-cell kalimati"><?php echo $psn++; ?></td>
                <td class="kalimati"><?php echo htmlspecialchars($r['fy'] ?? ''); ?></td>
                <td class="kalimati"><?php echo htmlspecialchars($r['DARTA_NUMBER'] ?? ''); ?></td>
                <td class="ad-to-bs kalimati" data-ad="<?php echo htmlspecialchars($r['DARTA_MITI'] ?? ''); ?>">
                    <?php echo htmlspecialchars($r['DARTA_MITI'] ?? ''); ?>
                </td>
                <td class="kalimati"><?php echo htmlspecialchars($r['DARTA_PATRA_SANKHYA'] ?? ''); ?></td>
                <td class="ad-to-bs kalimati" data-ad="<?php echo htmlspecialchars($r['DARTA_PATRA_MITI'] ?? ''); ?>">
                    <?php echo htmlspecialchars($r['DARTA_PATRA_MITI'] ?? ''); ?>
                </td>
                <td class="kalimati"><?php echo htmlspecialchars($r['OfficeNepali'] !== '' ? $r['OfficeNepali'] : ($r['OfficeName'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars($r['darta_subject'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($r['EnteredBy'] ?? ''); ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
        </table>
        </div>

        <!-- Print footer -->
        <div class="print-footer-note">
            <span>नेपाल धितोपत्र बोर्ड (SEBON) &nbsp;|&nbsp; Darta & Chalani System</span>
        </div>

        <!-- Screen footer -->
        <?php if(!empty($records)): ?>
        <div class="table-footer no-print">
            <span style="font-size:13px; color:#64748b;">
                Total: <strong class="kalimati"><?php echo count($records); ?></strong> record(s)
            </span>
            <button onclick="window.print()" class="btn btn-outline-primary btn-sm px-4">
                🖨️ Print
            </button>
        </div>
        <?php endif; ?>

    </div><!-- /.table-card -->

    <?php endif; ?>

</div><!-- /.container-fluid -->

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>var dartaJQ = jQuery.noConflict(true);</script>
<script src="https://nepalidatepicker.sajanmaharjan.com.np/v5/nepali.datepicker/js/nepali.datepicker.v5.0.6.min.js"></script>

<script>
dartaJQ(document).ready(function(){

    document.querySelectorAll(".ad-to-bs").forEach(function(cell){
        var adStr = (cell.getAttribute("data-ad") || "").trim();
        if(!adStr || adStr === 'N/A' || adStr === '0000-00-00'){
            cell.textContent = "—";
            return;
        }
        try {
            var bsDate = NepaliFunctions.AD2BS(adStr, "YYYY-MM-DD");
            cell.textContent = bsDate || "—";
        } catch(e){
            cell.textContent = "—";
        }
    });

    dartaJQ('#officeSelect').select2({
        placeholder: '— All Offices / सबै कार्यालय —',
        allowClear: true,
        width: '100%',
        dropdownAutoWidth: false,
        templateResult: function(data){
            if(!data.id) return data.text;
            var eng = dartaJQ(data.element).data('eng') || '';
            var nep = dartaJQ(data.element).data('nep') || '';
            var w   = dartaJQ('<div style="line-height:1.4; padding:2px 0;"></div>');
            if(eng) dartaJQ('<div style="font-weight:500; font-size:13px; color:#1a2332;"></div>').text(eng).appendTo(w);
            if(nep) dartaJQ('<div style="font-size:11px; color:#6b7280; font-family:Kalimati,sans-serif;"></div>').text(nep).appendTo(w);
            return w;
        },
        templateSelection: function(data){
            if(!data.id) return data.text;
            var eng = dartaJQ(data.element).data('eng') || data.text;
            var nep = dartaJQ(data.element).data('nep') || '';
            return nep ? eng + ' — ' + nep : eng;
        },
        matcher: function(params, data){
            if(!params.term || params.term.trim() === '') return data;
            var t   = params.term.toLowerCase();
            var eng = (dartaJQ(data.element).data('eng') || '').toLowerCase();
            var nep = (dartaJQ(data.element).data('nep') || '').toLowerCase();
            var all = (data.text || '').toLowerCase();
            return (eng.indexOf(t) > -1 || nep.indexOf(t) > -1 || all.indexOf(t) > -1) ? data : null;
        }
    });

    dartaJQ('#userSelect').select2({ placeholder: '— All Users —', allowClear: true, width: '100%' });
    dartaJQ('#fySelect').select2({ placeholder: '— All —', allowClear: true, width: '100%' });

});
</script>

</body>
</html>
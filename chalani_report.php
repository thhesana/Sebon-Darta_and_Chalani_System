<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Proper session check (IMPORTANT)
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

function fixEncoding($val){
    if(!is_string($val)) return $val;
    if(mb_check_encoding($val,'UTF-8')) return $val;
    $c = mb_convert_encoding($val,'UTF-8','UTF-16LE');
    if($c!==false && mb_check_encoding($c,'UTF-8')) return $c;
    return mb_convert_encoding($val,'UTF-8','Windows-1252');
}

// ── Default dates to yesterday ──
$yesterday = date('Y-m-d', strtotime('-1 day'));

// ── Filters ──
$filterFY        = trim($_GET['fy']         ?? '');
$filterEmpCode   = trim($_GET['empCode']    ?? '');
$filterDateFrom  = trim($_GET['date_from']  ?? $yesterday);
$filterDateTo    = trim($_GET['date_to']    ?? $yesterday);
$filterDept      = trim($_GET['department'] ?? '');
$filterDivision  = trim($_GET['division']   ?? '');
$filterSection   = trim($_GET['section']    ?? '');
$filterSebonUser = trim($_GET['sebon_user'] ?? '');

// ── Always run query (dates default to yesterday) ──
$hasFilter = true;

// ── DB constants ──
define('DB_MAIN', '[Darta_Chalani_Centralise_System]');
define('DB_EMP',  '[Employee Insurance Detail ]');

// ── Helper ──
function runQuery($conn, $sql, $params=[]){
    $stmt = empty($params)
        ? sqlsrv_query($conn, $sql)
        : sqlsrv_query($conn, $sql, $params);
    $rows = [];
    if($stmt){
        while($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC))
            $rows[] = $r;
        sqlsrv_free_stmt($stmt);
    }
    return $rows;
}

// ── Dropdowns ──
$fyOptions = runQuery($conn,
    "SELECT fiscal_year_master_id, fy
     FROM ".DB_MAIN.".[dbo].[fiscal_year_master]
     WHERE LTRIM(RTRIM(fy))<>'' ORDER BY fy");

$empOptions = runQuery($conn,
    "SELECT [EmpPersonalCode],[EmpName]
     FROM ".DB_EMP.".[dbo].[Employee_Information]
     WHERE LTRIM(RTRIM(EmpName))<>'' ORDER BY EmpName");

$deptOptions = runQuery($conn,
    "SELECT [department_id],[department_name]
     FROM ".DB_EMP.".[dbo].[inv_department]
     WHERE LTRIM(RTRIM(department_name))<>'' ORDER BY department_name");

$divOptions = runQuery($conn,
    "SELECT [division_id],[name]
     FROM ".DB_EMP.".[dbo].[inv_division]
     WHERE LTRIM(RTRIM(name))<>'' ORDER BY name");

$secOptions = runQuery($conn,
    "SELECT [Section_id],[SectionName]
     FROM ".DB_EMP.".[dbo].[inv_Section]
     WHERE LTRIM(RTRIM(SectionName))<>'' ORDER BY SectionName");

$sebonOptions = runQuery($conn,
    "SELECT [user_id],[username]
     FROM ".DB_MAIN.".[dbo].[DartaChalaniUsers]
     WHERE LTRIM(RTRIM(username))<>'' ORDER BY username");

// ── Main Query ──
$rows      = [];
$sqlErrors = [];

$sql = "
SELECT
    cs.Chalani_SEBON_id,
    cs.chalani_number,
    cs.chalani_date,
    CAST(cs.chalani_patra_sankhya AS NVARCHAR(100)) AS chalani_patra_sankhya,
    cs.chalani_patra_date,
    cs.chalani_subject,
    cs.patra_receiver_for_chalani,
    cs.patra_receiver_for_chalani_AS_CC,
    cs.chalani_approved_datetime,
    u.username          AS sebon_user,
    fym.fy,
    csr.chalani_requester_empCode,
    ei.EmpName,
    d.department_name,
    div.name            AS division_name,
    sec.SectionName
FROM ".DB_MAIN.".[dbo].[Chalani_SEBON] cs
LEFT JOIN ".DB_MAIN.".[dbo].[fiscal_year_master] fym
    ON cs.fiscal_year_master_id = fym.fiscal_year_master_id
LEFT JOIN ".DB_MAIN.".[dbo].[Chalani_SEBON_Requester] csr
    ON cs.Chalani_SEBON_id = csr.Chalani_SEBON_id
LEFT JOIN ".DB_MAIN.".[dbo].[DartaChalaniUsers] u
    ON cs.sebon_user = u.user_id
LEFT JOIN ".DB_EMP.".[dbo].[Employee_Information] ei
    ON csr.chalani_requester_empCode = ei.EmpPersonalCode
LEFT JOIN ".DB_EMP.".[dbo].[inv_department] d
    ON csr.emp_department_id = d.department_id
LEFT JOIN ".DB_EMP.".[dbo].[inv_division] div
    ON csr.emp_division_id = div.division_id
LEFT JOIN ".DB_EMP.".[dbo].[inv_Section] sec
    ON csr.emp_section_id = sec.Section_id
WHERE 1=1";

$params = [];

if($filterFY !== ''){
    $sql .= " AND cs.fiscal_year_master_id = ?";
    $params[] = (int)$filterFY;
}
if($filterEmpCode !== ''){
    $sql .= " AND csr.chalani_requester_empCode = ?";
    $params[] = $filterEmpCode;
}
if($filterDateFrom !== ''){
    $sql .= " AND CAST(cs.chalani_date AS DATE) >= ?";
    $params[] = $filterDateFrom;
}
if($filterDateTo !== ''){
    $sql .= " AND CAST(cs.chalani_date AS DATE) <= ?";
    $params[] = $filterDateTo;
}
if($filterDept !== ''){
    $sql .= " AND csr.emp_department_id = ?";
    $params[] = (int)$filterDept;
}
if($filterDivision !== ''){
    $sql .= " AND csr.emp_division_id = ?";
    $params[] = (int)$filterDivision;
}
if($filterSection !== ''){
    $sql .= " AND csr.emp_section_id = ?";
    $params[] = (int)$filterSection;
}
if($filterSebonUser !== ''){
    $sql .= " AND cs.sebon_user = ?";
    $params[] = (int)$filterSebonUser;
}

$sql .= "
ORDER BY
    CASE WHEN cs.chalani_approved_datetime IS NULL THEN 0 ELSE 1 END,
    fym.fy,
    cs.chalani_number asc";

$stmt = empty($params)
    ? sqlsrv_query($conn, $sql)
    : sqlsrv_query($conn, $sql, $params);

if($stmt){
    while($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)){
        foreach(['chalani_date','chalani_patra_date','chalani_approved_datetime'] as $d){
            if(isset($r[$d]) && $r[$d] instanceof DateTime)
                $r[$d] = $r[$d]->format('Y-m-d');
        }
        foreach($r as $k => $v)
            if(is_string($v)) $r[$k] = fixEncoding($v);
        $rows[] = $r;
    }
    sqlsrv_free_stmt($stmt);
} else {
    $sqlErrors = sqlsrv_errors() ?? [];
}
?>
<!DOCTYPE html>
<html lang="ne">
<head>
<meta charset="UTF-8">
<title>Chalani Report</title>

<!-- ── Kalimati font (Devanagari numerals & dates) ── -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Kalimati&display=swap" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">




<style>

/* ════════════════════════════════════════════
   KALIMATI
════════════════════════════════════════════ */
.kalimati {
    font-family: 'Kalimati', 'Noto Serif Devanagari', 'Arial Unicode MS', sans-serif !important;
}

/* ════════════════════════════════════════════
   SCREEN STYLES (UNCHANGED)
════════════════════════════════════════════ */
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
    padding: 16px; margin-bottom: 16px; border: 1px solid #e2e8f0;
}
.filter-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 12px; margin-bottom: 14px;
}
.filter-label {
    display: block; font-size: 11px; font-weight: 700;
    color: #64748b; margin-bottom: 4px;
    text-transform: uppercase; letter-spacing: .4px;
}
.filter-control {
    width: 100%; padding: 7px 9px;
    border: 1px solid #d1d9e6; border-radius: 6px; font-size: 13px;
}

.table-card    { background: #fff; border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 2px 8px rgba(0,0,0,.05); }
.record-count  { font-size: 13px; color: #64748b; padding: 10px 14px; border-bottom: 1px solid #f0f4f8; }
.table-wrapper { overflow-x: auto; max-height: 65vh; overflow-y: auto; }

table    { width: 100%; border-collapse: collapse; font-size: 13px; }
thead th {
    background: #0f2744; color: #fff; padding: 10px 12px;
    font-weight: 700; position: sticky; top: 0; z-index: 2;
}
tbody td       { padding: 8px 12px; border-bottom: 1px solid #f0f4f8; }

.sn-cell     { text-align: center; font-weight: 700; color: #94a3b8; width: 40px; }
.chalani-num { font-weight: 700; color: #1b5faa; }

.table-footer {
    padding: 12px 16px;
    border-top: 1px solid #e2e8f0;
    display: flex; justify-content: space-between; align-items: center;
    background: #f8fafc;
}

/* Screen visibility */
.screen-table-wrap { display: block; }
.print-only-wrap   { display: none; }
.print-header      { display: none; }
.print-footer-note { display: none; }

/* ════════════════════════════════════════════
   PRINT STYLES (PLAIN UNIFORM)
════════════════════════════════════════════ */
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
        margin: 0;
        padding: 0;
        color: #000;
        font-family: 'Kalimati', 'Noto Serif Devanagari', 'Arial Unicode MS', sans-serif;
    }

    .container-fluid {
        padding: 6mm 8mm !important;
    }

    .table-card {
        border: none !important;
        box-shadow: none !important;
    }

    /* TABLE */
    .print-only-wrap table {
        width: 100%;
        border-collapse: collapse;
        font-size: 10pt;
        font-family: 'Kalimati', 'Noto Serif Devanagari', 'Arial Unicode MS', sans-serif;
    }

    .print-only-wrap thead th,
    .print-only-wrap tbody td {
        border: 1px solid #000;
        padding: 6px 8px;
        font-size: 10pt;
        color: #000;
    }

    .print-only-wrap thead th {
        background: none !important;
        font-weight: 700;
        text-align: center;
    }

    .print-only-wrap tbody td {
        vertical-align: top;
    }

    /* remove all effects */
    .print-only-wrap tbody tr:nth-child(even) td {
        background: none !important;
    }

    .sn-cell,
    .chalani-num {
        font-weight: normal;
        text-align: center;
        color: #000;
    }
}

/* ════════════════════════════════════════════
   PRINT HEADER (PLAIN)
════════════════════════════════════════════ */
.print-header {
    text-align: center;
    margin-bottom: 10px;
    padding-bottom: 6px;
    border-bottom: 1px solid #000;
    font-family: 'Kalimati', sans-serif;
    color: #000;
}
.print-header .org-name {
    font-size: 16pt;
    font-weight: 700;
}
.print-header .report-name {
    font-size: 12pt;
    font-weight: 600;
}
.print-header .report-meta {
    font-size: 10pt;
    display: flex;
    justify-content: center;
    gap: 20px;
}

/* ════════════════════════════════════════════
   PRINT FOOTER (RIGHT ALIGNED)
════════════════════════════════════════════ */
.print-footer-note {
    margin-top: 12px;
    font-size: 9pt;
    color: #000;
    display: flex;
    justify-content: flex-end;
    border-top: 1px solid #000;
    padding-top: 5px;
    font-family: 'Kalimati', sans-serif;
}

</style>



</head>
<body>

<!-- ── Nepali Date Picker (AD→BS conversion) ── -->
<script src="https://nepalidatepicker.sajanmaharjan.com.np/v5/nepali.datepicker/js/nepali.datepicker.v5.0.6.min.js" type="text/javascript"></script>

<!-- jQuery + Select2 -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>

<script>
// ── AD → BS conversion ────────────────────────────────────────────────────────
// Runs after the page loads, converts every .ad-to-bs cell using data-ad attribute
document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll(".ad-to-bs").forEach(function (cell) {
        var adStr = (cell.getAttribute("data-ad") || "").trim();
        if (!adStr || adStr === '' || adStr === 'N/A' || adStr === '0000-00-00') {
            cell.textContent = "—";
            return;
        }
        try {
            // NepaliFunctions.AD2BS returns BS date string (e.g. "2081-09-15")
            var bsDate = NepaliFunctions.AD2BS(adStr, "YYYY-MM-DD");
            cell.textContent = bsDate || "—";
        } catch (e) {
            cell.textContent = "—";
        }
    });
});
// ─────────────────────────────────────────────────────────────────────────────
</script>


<div class="container-fluid mt-4 mb-5 px-4">

    <!-- ── Page Header (screen only) ── -->
    <div class="page-header no-print">
        <div><h4>चलानी किताब</h4></div>
    </div>

    <?php if(!empty($sqlErrors)): ?>
    <div class="error-box no-print">
        <strong>SQL Error:</strong><br>
        <?php foreach($sqlErrors as $e) echo htmlspecialchars($e['message']).'<br>'; ?>
    </div>
    <?php endif; ?>

    <!-- ── Filter Panel (screen only) ── -->
    <div class="filter-panel no-print">
    <form method="GET">
        <div class="filter-grid">

            <div>
                <label class="filter-label">Fiscal Year (आ.व.)</label>
                <select name="fy" class="select2">
                    <option value="">— All —</option>
                    <?php foreach($fyOptions as $f): ?>
                    <option value="<?php echo htmlspecialchars($f['fiscal_year_master_id']); ?>"
                        <?php echo $filterFY == $f['fiscal_year_master_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars(fixEncoding($f['fy'])); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="filter-label">Requester Employee</label>
                <select name="empCode" class="select2">
                    <option value="">— All —</option>
                    <?php foreach($empOptions as $e): ?>
                    <option value="<?php echo htmlspecialchars($e['EmpPersonalCode']); ?>"
                        <?php echo $filterEmpCode === $e['EmpPersonalCode'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars(fixEncoding($e['EmpName'])).' ('.$e['EmpPersonalCode'].')'; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="filter-label">Date From</label>
                <input type="date" name="date_from" class="filter-control"
                       value="<?php echo htmlspecialchars($filterDateFrom); ?>">
            </div>

            <div>
                <label class="filter-label">Date To</label>
                <input type="date" name="date_to" class="filter-control"
                       value="<?php echo htmlspecialchars($filterDateTo); ?>">
            </div>

            <div>
                <label class="filter-label">Department</label>
                <select name="department" class="select2">
                    <option value="">— All —</option>
                    <?php foreach($deptOptions as $d): ?>
                    <option value="<?php echo htmlspecialchars($d['department_id']); ?>"
                        <?php echo $filterDept == $d['department_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars(fixEncoding($d['department_name'])); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="filter-label">Division</label>
                <select name="division" class="select2">
                    <option value="">— All —</option>
                    <?php foreach($divOptions as $d): ?>
                    <option value="<?php echo htmlspecialchars($d['division_id']); ?>"
                        <?php echo $filterDivision == $d['division_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars(fixEncoding($d['name'])); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="filter-label">Section</label>
                <select name="section" class="select2">
                    <option value="">— All —</option>
                    <?php foreach($secOptions as $s): ?>
                    <option value="<?php echo htmlspecialchars($s['Section_id']); ?>"
                        <?php echo $filterSection == $s['Section_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars(fixEncoding($s['SectionName'])); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="filter-label">SEBON User</label>
                <select name="sebon_user" class="select2">
                    <option value="">— All —</option>
                    <?php foreach($sebonOptions as $u): ?>
                    <option value="<?php echo htmlspecialchars($u['user_id']); ?>"
                        <?php echo $filterSebonUser == $u['user_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars(fixEncoding($u['username'])); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

        </div>
        <button type="submit" class="btn btn-primary px-4">🔍 Search</button>
        <a href="?" class="btn btn-secondary">Reset</a>
    </form>
    </div>

    <!-- ══════════════════════════════════════
         RESULTS CARD
    ══════════════════════════════════════ -->
    <div class="table-card">

        <!-- ── PRINT-ONLY HEADER ── -->
        <div class="print-header">
            <div class="org-name">नेपाल धितोपत्र बोर्ड</div>
            <div class="report-name">चलानी किताब</div>
            <div class="report-meta kalimati">
    <?php
    if($filterFY !== '') {
        foreach($fyOptions as $f) {
            if($f['fiscal_year_master_id'] == $filterFY) {
                echo '<span>आ.व.: <strong>'.htmlspecialchars(fixEncoding($f['fy'])).'</strong></span>';
                break;
            }
        }
    }
    if($filterDateFrom !== '')
        echo '<span>चलानी मिति : <strong class="ad-to-bs kalimati" data-ad="'.htmlspecialchars($filterDateFrom).'">…</strong></span>';
    if($filterDateTo !== '')
        echo '<span>देखि: <strong class="ad-to-bs kalimati" data-ad="'.htmlspecialchars($filterDateTo).'">…</strong></span>';
    echo '<span>जम्मा रेकर्ड: <strong>'.count($rows).'</strong></span>';
    ?>
</div>
        </div>

        <!-- Record count bar (screen only) -->
        <div class="record-count no-print">
            Showing <strong class="kalimati"><?php echo count($rows); ?></strong> record(s)
            &nbsp;</strong>
            <?php if($filterDateTo !== $filterDateFrom): ?>
              &nbsp;to&nbsp; <strong class="kalimati"><?php echo htmlspecialchars($filterDateTo); ?></strong>
            <?php endif; ?>
        </div>

        <!-- ══════════════════════════════════════════
             SCREEN TABLE — Full 14 columns
             Visible on screen, hidden on print
        ══════════════════════════════════════════ -->
        <div class="screen-table-wrap">
            <div class="table-wrapper">
            <table>
            <thead>
                <tr>
                    <th class="sn-cell">क्र. स</th>
                    <th>आ.व</th>
                    <th>चलानी न.</th>
                    <th>चलानी माग गर्ने</th>
                    <th>चलानी मिति</th>
                    <th>पत्र संख्या</th>
                    <th>पत्र मिति</th>
                    <th>विषय</th>
                    <th>पत्र चलन गर्ने अफिसको नाम</th>
                    <th>विभाग</th>
                    <th>महाशाखा</th>
                    <th>शाखा</th>
                    <th>Status</th>
                    <th>User</th>
                </tr>
            </thead>
            <tbody>
            <?php if(empty($rows)): ?>
                <tr>
                    <td colspan="14" class="text-center py-5" style="color:#94a3b8;">
                        <div style="font-size:36px; margin-bottom:10px;">📭</div>
                        No records found for the selected date range.<br>
                        <small>Try adjusting your filters above.</small>
                    </td>
                </tr>
            <?php else: $sn = 1; foreach($rows as $r): ?>
                <tr>
                    <!-- क्र.सं. — Kalimati for serial number -->
                    <td class="sn-cell kalimati"><?php echo $sn++; ?></td>

                    <!-- आ.व. — fiscal year (Kalimati) -->
                    <td class="kalimati"><?php echo htmlspecialchars($r['fy'] ?? ''); ?></td>

                    <!-- चलानी नं. — Kalimati for number -->
                    <td class="chalani-num kalimati"><?php echo htmlspecialchars($r['chalani_number'] ?? ''); ?></td>

                    <!-- Employee -->
                    <td>
                        <?php
                        $empName = htmlspecialchars(fixEncoding($r['EmpName'] ?? ''));
                        $empCode = htmlspecialchars($r['chalani_requester_empCode'] ?? '');
                        echo $empName
                            ? $empName.'<br><span class="emp-code kalimati">'.$empCode.'</span>'
                            : '<span class="kalimati">'.$empCode.'</span>';
                        ?>
                    </td>

                    <!-- चलानी मिति — AD→BS, Kalimati font -->
                    <td class="ad-to-bs kalimati"
                        data-ad="<?php echo htmlspecialchars($r['chalani_date'] ?? ''); ?>">…</td>

                    <!-- पत्र संख्या — Kalimati -->
                    <td class="kalimati"><?php echo htmlspecialchars($r['chalani_patra_sankhya'] ?? ''); ?></td>

                    <!-- पत्र मिति — AD→BS, Kalimati font -->
                    <td class="ad-to-bs kalimati"
                        data-ad="<?php echo htmlspecialchars($r['chalani_patra_date'] ?? ''); ?>">…</td>

                    <!-- विषय -->
                    <td><?php echo htmlspecialchars($r['chalani_subject'] ?? ''); ?></td>

                    <!-- पत्र चलन गर्ने अफिसको नाम -->
                    <td>
                        <?php
                        $to = htmlspecialchars($r['patra_receiver_for_chalani'] ?? '');
                        $cc = htmlspecialchars($r['patra_receiver_for_chalani_AS_CC'] ?? '');
                        echo $to;
                        if($cc) echo '<br><span style="color:#000; font-size:10pt;">बोधार्थ: '.$cc.'</span>';
                        ?>
                    </td>

                    <td><?php echo htmlspecialchars(fixEncoding($r['department_name'] ?? '')); ?></td>
                    <td><?php echo htmlspecialchars(fixEncoding($r['division_name'] ?? '')); ?></td>
                    <td><?php echo htmlspecialchars(fixEncoding($r['SectionName'] ?? '')); ?></td>

                    <td>
                        <?php if(empty($r['chalani_approved_datetime'])): ?>
                            <span class="badge-pending">Pending</span>
                        <?php else: ?>
                            <span class="badge-approved">Approved</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($r['sebon_user'] ?? ''); ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
            </table>
            </div>
        </div>
        <!-- END SCREEN TABLE -->

        <!-- ══════════════════════════════════════════
             PRINT TABLE — Clean 9 columns
             Hidden on screen, shown on print
        ══════════════════════════════════════════ -->
        <div class="print-only-wrap">
        <table>
        <colgroup>
            <col style="width:4%">   <!-- क्र.सं. -->
            <col style="width:7%">   <!-- आ.व. -->
            <col style="width:7%">   <!-- चलानी नं. -->
            <col style="width:9%">   <!-- चलानी मिति -->
            <col style="width:11%">  <!-- पत्र संख्या -->
            <col style="width:9%">   <!-- पत्रको मिति -->
            <col style="width:20%">  <!-- विषय -->
            <col style="width:25%">  <!-- पत्र चलन गर्ने अफिसको नाम -->
            <col style="width:8%">   <!-- SEBON User -->
        </colgroup>
        <thead>
            <tr>
                <th class="sn-cell">क्र.सं.</th>
                <th>आ.व.</th>
                <th>चलानी नं.</th>
                <th>चलानी मिति</th>
                <th>पत्र संख्या</th>
                <th>पत्रको मिति</th>
                <th>विषय</th>
                <th>पत्र चलान गर्ने अफिसको नाम</th>
                <th>User</th>
            </tr>
        </thead>
        <tbody>
        <?php if(empty($rows)): ?>
            <tr>
                <td colspan="9" style="text-align:center; padding:16px; color:#999;">
                    No records found.
                </td>
            </tr>
        <?php else: $psn = 1; foreach($rows as $r): ?>
            <tr>
                <!-- क्र.सं. -->
                <td class="sn-cell kalimati"><?php echo $psn++; ?></td>

                <!-- आ.व. -->
                <td class="kalimati"><?php echo htmlspecialchars($r['fy'] ?? ''); ?></td>

                <!-- चलानी नं. -->
                <td class="chalani-num kalimati"><?php echo htmlspecialchars($r['chalani_number'] ?? ''); ?></td>

                <!--
                    Print table: dates are output as AD strings from PHP.
                    The ad-to-bs JS also targets these cells and converts them on print preview.
                -->
                <td class="ad-to-bs kalimati"
                    data-ad="<?php echo htmlspecialchars($r['chalani_date'] ?? ''); ?>">
                    <?php echo htmlspecialchars($r['chalani_date'] ?? ''); ?>
                </td>

                <!-- पत्र संख्या -->
                <td class="kalimati"><?php echo htmlspecialchars($r['chalani_patra_sankhya'] ?? ''); ?></td>

                <!-- पत्रको मिति -->
                <td class="ad-to-bs kalimati"
                    data-ad="<?php echo htmlspecialchars($r['chalani_patra_date'] ?? ''); ?>">
                    <?php echo htmlspecialchars($r['chalani_patra_date'] ?? ''); ?>
                </td>

                <td><?php echo htmlspecialchars($r['chalani_subject'] ?? ''); ?></td>
                <td>
                    <?php
                    $to = htmlspecialchars($r['patra_receiver_for_chalani'] ?? '');
                    $cc = htmlspecialchars($r['patra_receiver_for_chalani_AS_CC'] ?? '');
                    echo $to;
                    if($cc) echo '<br><span style="color:#000; font-size:10pt;">बोधार्थ: '.$cc.'</span>';
                    ?>
                </td>
                <td><?php echo htmlspecialchars($r['sebon_user'] ?? ''); ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
        </table>
        </div>
        <!-- END PRINT TABLE -->

        <!-- Print footer (hidden on screen) -->
        <div class="print-footer-note">
            <span>नेपाल धितोपत्र बोर्ड (SEBON) &nbsp;|&nbsp; Darta & Chalani System</span>
            
        </div>
		
		

        <!-- Screen footer with Print button -->
        <?php if(!empty($rows)): ?>
        <div class="table-footer no-print">
            <span style="font-size:13px; color:#64748b;">
                Total: <strong class="kalimati"><?php echo count($rows); ?></strong> record(s)
            </span>
            <button onclick="window.print()" class="btn btn-outline-primary btn-sm px-4">
                🖨️ Print
            </button>
        </div>
        <?php endif; ?>

    </div><!-- /.table-card -->

</div><!-- /.container-fluid -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function(){
    $('.select2').select2({
        placeholder: '— All —',
        allowClear: true,
        width: '100%'
    });
});
</script>
</body>
</html>
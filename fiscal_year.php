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

$search = trim($_GET['search'] ?? '');

$sql = "SELECT fiscal_year_master_id, fy, fy_startdate, fy_enddate, fy_status, created_date
        FROM [Darta_Chalani_Centralise_System].[dbo].[fiscal_year_master]
        WHERE 1=1";

$params = [];
if($search !== ''){
    $sql .= " AND fy LIKE ?";
    $params[] = '%'.$search.'%';
}
$sql .= " ORDER BY fiscal_year_master_id DESC";

$stmt = empty($params)
    ? sqlsrv_query($conn, $sql)
    : sqlsrv_query($conn, $sql, $params);

$rows = [];
$sqlErrors = [];
if($stmt){
    while($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)){
        $rows[] = $r;
    }
    sqlsrv_free_stmt($stmt);
} else {
    $sqlErrors = sqlsrv_errors() ?? [];
}

$successMsg = $_SESSION['success'] ?? '';
$errorMsg   = $_SESSION['error']   ?? '';
unset($_SESSION['success'], $_SESSION['error']);

// Helper: convert any date value to YYYY-MM-DD string for JS
function toADStr($val) {
    if (is_null($val) || $val === '') return '';
    if ($val instanceof DateTime) return $val->format('Y-m-d');
    if (is_string($val)) {
        $t = trim($val);
        if ($t === '') return '';
        // strip time part if present e.g. "2024-01-15 00:00:00"
        return substr($t, 0, 10);
    }
    return '';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Fiscal Year Master</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<!-- Nepali Date Picker — same as chalani_report.php -->
<link href="https://nepalidatepicker.sajanmaharjan.com.np/v5/nepali.datepicker/css/nepali.datepicker.v5.0.6.min.css" rel="stylesheet" type="text/css"/>

<style>
    body {
        background-color: #f0f4f8;
        font-family: 'Segoe UI', sans-serif;
    }

    .page-header {
        background: linear-gradient(135deg, #1a3c5e, #2e6da4);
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
        background-color: #f59e0b;
        color: #1a1a1a;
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
        box-shadow: 0 2px 8px rgba(245,158,11,.3);
        white-space: nowrap;
    }
    .btn-add:hover { background-color: #d97706; transform: translateY(-1px); color: #1a1a1a; }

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
        box-shadow: 0 0 0 3px rgba(46,109,164,0.2);
        border-color: #2e6da4;
    }
    .btn-search {
        background: #2e6da4; color: white; border: none;
        padding: 8px 18px; border-radius: 8px; font-size: 13px;
        font-weight: 600; cursor: pointer; transition: background .2s;
        display: inline-flex; align-items: center; gap: 6px;
    }
    .btn-search:hover { background: #1a3c5e; }
    .btn-reset {
        background: transparent; color: #6c757d;
        border: 1px solid #ced4da; padding: 8px 14px;
        border-radius: 8px; font-size: 13px; cursor: pointer;
        text-decoration: none; transition: all .2s;
    }
    .btn-reset:hover { border-color: #1a3c5e; color: #1a3c5e; }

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
        background-color: #1a3c5e;
        color: white;
        padding: 12px 14px;
        font-weight: 600;
        text-align: left;
        white-space: nowrap;
        position: sticky;
        top: 0;
        z-index: 1;
    }

    tbody tr { border-bottom: 1px solid #f0f4f8; transition: background 0.15s; }
    tbody tr:hover { background-color: #eef4fb; }
    tbody td { padding: 11px 14px; vertical-align: middle; color: #2d3748; text-align: left; }

    .sn-cell { font-weight: 700; color: #2e6da4; width: 50px; text-align: center; }

    /* BS date — same style as chalani_report.php */
    .bs-date {
        font-family: 'Noto Sans Devanagari', 'Segoe UI', sans-serif;
        color: #5a3e0a;
        white-space: nowrap;
    }

    .fy-badge {
        background: #e0f0ff;
        color: #1a3c5e;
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
        background: #2e6da4;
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
    .btn-edit:hover { background: #1a3c5e; transform: translateY(-1px); color: white; }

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
</head>
<body>

<!-- Nepali Date Picker JS — must load before DOMContentLoaded -->
<script src="https://nepalidatepicker.sajanmaharjan.com.np/v5/nepali.datepicker/js/nepali.datepicker.v5.0.6.min.js" type="text/javascript"></script>

<div class="container-fluid mt-4 mb-5 px-4">

    <!-- Page Header -->
    <div class="page-header">
        <div>
            <h4><i class="bi bi-calendar3 me-2"></i>Fiscal Year Master</h4>
            <small><?php echo count($rows); ?> record(s) found</small>
        </div>
        <a href="add_fiscal_year.php" class="btn-add">
            <i class="bi bi-plus-circle-fill"></i> Add Fiscal Year
        </a>
    </div>

    <!-- Alerts -->
    <?php if($successMsg): ?>
        <div class="alert alert-success d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-check-circle-fill"></i><?php echo htmlspecialchars($successMsg); ?>
        </div>
    <?php endif; ?>
    <?php if($errorMsg): ?>
        <div class="alert alert-danger d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-exclamation-triangle-fill"></i><?php echo htmlspecialchars($errorMsg); ?>
        </div>
    <?php endif; ?>
    <?php if(!empty($sqlErrors)): ?>
        <div class="error-box">
            <i class="bi bi-database-exclamation me-2"></i>
            <?php foreach($sqlErrors as $e) echo htmlspecialchars($e['message']).'<br>'; ?>
        </div>
    <?php endif; ?>

    <!-- Table Card -->
    <div class="card-table">

        <!-- Search Bar -->
        <form method="GET" action="">
            <div class="search-bar">
                <i class="bi bi-search text-muted"></i>
                <input
                    type="text"
                    name="search"
                    placeholder="Search fiscal year (e.g. 2081/82)…"
                    value="<?php echo htmlspecialchars($search); ?>"
                >
                <button type="submit" class="btn-search">
                    <i class="bi bi-search"></i> Search
                </button>
                <?php if($search): ?>
                    <a href="fiscal_year_master.php" class="btn-reset">✕ Reset</a>
                <?php endif; ?>
                <span class="text-muted" style="font-size:13px; white-space:nowrap; margin-left:auto;">
                    <?php echo count($rows); ?> record(s)
                </span>
            </div>
        </form>

        <!-- Table -->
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
                <?php if(empty($rows)): ?>
                    <tr>
                        <td colspan="7" class="no-data">
                            <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                            No fiscal year records found.
                        </td>
                    </tr>
                <?php else: $sn = 1; foreach($rows as $r):

                    // Same pattern as chalani_report.php
                    $startAD = toADStr($r['fy_startdate']);
                    $endAD   = toADStr($r['fy_enddate']);

                    $status = strtolower(trim($r['fy_status'] ?? ''));
                    $statusClass = match(true) {
                        str_contains($status, 'active') && !str_contains($status, 'in') => 'status-active',
                        str_contains($status, 'inactive') || str_contains($status, 'closed') => 'status-inactive',
                        default => 'status-other'
                    };
                ?>
                    <tr>
                        <td class="sn-cell"><?php echo $sn++; ?></td>

                        <td><span class="fy-badge"><?php echo htmlspecialchars($r['fy']); ?></span></td>

                        <!-- Start Date BS — converted client-side, same as chalani_report.php -->
                        <td class="bs-date ad-to-bs" data-ad="<?php echo htmlspecialchars($startAD); ?>">
                            <?php echo $startAD ? '…' : '—'; ?>
                        </td>

                        <!-- End Date BS — converted client-side, same as chalani_report.php -->
                        <td class="bs-date ad-to-bs" data-ad="<?php echo htmlspecialchars($endAD); ?>">
                            <?php echo $endAD ? '…' : '—'; ?>
                        </td>

                        <td>
                            <span class="<?php echo $statusClass; ?>">
                                <?php echo htmlspecialchars($r['fy_status'] ?? ''); ?>
                            </span>
                        </td>

                        <td style="color:#6c757d; font-size:12.5px;">
                            <?php
                                $cd = $r['created_date'];
                                if ($cd instanceof DateTime) echo $cd->format('Y-m-d H:i');
                                elseif ($cd) echo htmlspecialchars(substr(trim($cd), 0, 16));
                            ?>
                        </td>

                        <td>
                            <a href="edit_fiscal_year.php?id=<?php echo $r['fiscal_year_master_id']; ?>"
                               class="btn-edit">
                                <i class="bi bi-pencil-fill"></i> Edit
                            </a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Result Count -->
        <div class="result-count">
            Showing <strong><?php echo count($rows); ?></strong> record(s)
        </div>
    </div>
</div>

<script>
    // ── AD → BS conversion — identical pattern to chalani_report.php ─────────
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
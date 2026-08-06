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

$search = trim($_GET['search'] ?? '');

// ---- Pagination setup ----
$perPage = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $perPage;

$whereSql = " WHERE 1=1";
$params = [];

if($search !== ''){
    $whereSql .= " AND ([officeList_engName] LIKE ? OR [officeList_NepaliName] LIKE ?)";
    $params[] = '%'.$search.'%';
    $params[] = '%'.$search.'%';
}

// ---- Total record count (for pagination controls) ----
$countSql = "SELECT COUNT(*) AS total
             FROM [Darta_Chalani_Centralise_System].[dbo].[OfficeList]" . $whereSql;

$totalRows = 0;
$countStmt = empty($params)
    ? sqlsrv_query($conn, $countSql)
    : sqlsrv_query($conn, $countSql, $params);

if ($countStmt) {
    $countRow = sqlsrv_fetch_array($countStmt, SQLSRV_FETCH_ASSOC);
    $totalRows = (int)($countRow['total'] ?? 0);
    sqlsrv_free_stmt($countStmt);
}

$totalPages = max(1, (int)ceil($totalRows / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

// ---- Main paginated query ----
$sql = "SELECT [OfficeList_id],[officeList_engName],[officeList_NepaliName]
        FROM [Darta_Chalani_Centralise_System].[dbo].[OfficeList]"
        . $whereSql .
        " ORDER BY [OfficeList_id] DESC
          OFFSET ? ROWS FETCH NEXT ? ROWS ONLY";

$queryParams = array_merge($params, [$offset, $perPage]);

$stmt = sqlsrv_query($conn, $sql, $queryParams);

$rows = [];
$sqlErrors = [];
if($stmt){
    while($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)){
        foreach($r as $k=>$v) if(is_string($v)) $r[$k]=fixEncoding($v);
        $rows[] = $r;
    }
    sqlsrv_free_stmt($stmt);
} else {
    $sqlErrors = sqlsrv_errors() ?? [];
}

// Success/error messages
$successMsg = $_SESSION['success'] ?? '';
$errorMsg   = $_SESSION['error']   ?? '';
unset($_SESSION['success'], $_SESSION['error']);

// Helper to build a pagination link preserving the search query
function pageUrl($p, $search) {
    $qs = ['page' => $p];
    if ($search !== '') $qs['search'] = $search;
    return 'OfficeList.php?' . http_build_query($qs);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Office List</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { font-family: sans-serif; background: #f5f7fa; color: #1a2332; }
.page-header {
    background: #0f2744; color: #fff;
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
.nepali  { font-family: 'Noto Sans Devanagari', sans-serif; }
.action-btns { display: flex; gap: 6px; }
.btn-edit   { background: #1b5faa; color: #fff; border: none; padding: 4px 12px; border-radius: 6px; font-size: 12px; cursor: pointer; text-decoration: none; }
.btn-edit:hover { background: #154d8e; color: #fff; }
.btn-del    { background: #dc3545; color: #fff; border: none; padding: 4px 12px; border-radius: 6px; font-size: 12px; cursor: pointer; }
.btn-del:hover  { background: #b02a37; }
.error-box  { background:#fff0f0; border:1px solid #f5c6cb; color:#721c24; padding:12px 16px; border-radius:8px; margin-bottom:14px; font-size:13px; }

/* Pagination */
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
</head>
<body>
<div class="container-fluid mt-4 mb-5 px-4">

    <div class="page-header">
        <div>
            <h4>Office List Management</h4>
           
        </div>
        <a href="office_add.php" class="btn btn-light btn-sm px-3">+ Add New Office</a>
    </div>

    <?php if($successMsg): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($successMsg); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if($errorMsg): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($errorMsg); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if(!empty($sqlErrors)): ?>
        <div class="error-box"><strong>SQL Error:</strong><br>
            <?php foreach($sqlErrors as $e) echo htmlspecialchars($e['message']).'<br>'; ?>
        </div>
    <?php endif; ?>

    <!-- Toolbar -->
    <div class="toolbar">
        <form method="GET" style="display:flex;gap:10px;flex:1;flex-wrap:wrap;">
            <input type="text" name="search" placeholder="Search by English or Nepali name..."
                   value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-primary btn-sm px-3">Search</button>
            <?php if($search !== ''): ?>
                <a href="OfficeList.php" class="btn btn-secondary btn-sm">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Table -->
    <div class="table-card">
        <div class="record-count">
            <div>
                Showing <strong><?php echo count($rows); ?></strong> of <strong><?php echo $totalRows; ?></strong> record(s)
                <?php if($search!=='') echo ' for <em>'.htmlspecialchars($search).'</em>'; ?>
            </div>
            <div>Page <?php echo $page; ?> of <?php echo $totalPages; ?></div>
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
        <?php if(empty($rows)): ?>
            <tr>
                <td colspan="5" class="text-center py-4" style="color:#94a3b8;">
                    No records found.
                </td>
            </tr>
        <?php else: $sn = $offset + 1; foreach($rows as $r): ?>
            <tr>
                <td class="sn-cell"><?php echo $sn++; ?></td>
                
                <td><?php echo htmlspecialchars($r['officeList_engName']); ?></td>
                <td class="nepali"><?php echo htmlspecialchars($r['officeList_NepaliName']); ?></td>
                <td>
                    <div class="action-btns" style="justify-content:center;">
                        <a href="office_edit.php?id=<?php echo $r['OfficeList_id']; ?>"
                           class="btn-edit">Edit</a>
                        <form method="POST" action="office_delete.php"
                              onsubmit="return confirm('Delete this office?');" style="margin:0;">
                            <input type="hidden" name="id" value="<?php echo $r['OfficeList_id']; ?>">
                            
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
        </table>
        </div>

        <?php if ($totalPages > 1): ?>
        <div class="pagination-wrap">
            <?php if ($page > 1): ?>
                <a href="<?php echo pageUrl(1, $search); ?>">&laquo;&laquo;</a>
                <a href="<?php echo pageUrl($page - 1, $search); ?>">&laquo;</a>
            <?php else: ?>
                <span class="disabled">&laquo;&laquo;</span>
                <span class="disabled">&laquo;</span>
            <?php endif; ?>

            <?php
                // Show a window of page numbers around the current page
                $window = 2;
                $start = max(1, $page - $window);
                $end   = min($totalPages, $page + $window);

                if ($start > 1) echo '<span class="ellipsis">…</span>';

                for ($i = $start; $i <= $end; $i++):
                    if ($i == $page): ?>
                        <span class="current"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="<?php echo pageUrl($i, $search); ?>"><?php echo $i; ?></a>
                    <?php endif;
                endfor;

                if ($end < $totalPages) echo '<span class="ellipsis">…</span>';
            ?>

            <?php if ($page < $totalPages): ?>
                <a href="<?php echo pageUrl($page + 1, $search); ?>">&raquo;</a>
                <a href="<?php echo pageUrl($totalPages, $search); ?>">&raquo;&raquo;</a>
            <?php else: ?>
                <span class="disabled">&raquo;</span>
                <span class="disabled">&raquo;&raquo;</span>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
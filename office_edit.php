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

$id     = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$errors = [];

if($id <= 0){
    $_SESSION['error'] = 'Invalid office ID.';
    header('Location:officeList.php');
    exit();
}

// ── Handle POST (save edit) ──
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $engName    = trim($_POST['engName']    ?? '');
    $nepaliName = trim($_POST['nepaliName'] ?? '');

    if($engName === '')    $errors[] = 'English name is required.';
    if($nepaliName === '') $errors[] = 'Nepali name is required.';

    if(empty($errors)){
        $sql = "UPDATE [Darta_Chalani_Centralise_System].[dbo].[OfficeList]
                SET [officeList_engName]=?, [officeList_NepaliName]=?
                WHERE [OfficeList_id]=?";
        $stmt = sqlsrv_query($conn, $sql, [$engName, $nepaliName, $id]);
        if($stmt){
            $_SESSION['success'] = 'Office updated successfully.';
            header('Location:officelist.php');
            exit();
        } else {
            $e = sqlsrv_errors();
            $errors[] = 'DB Error: '.($e[0]['message'] ?? 'Unknown error');
        }
    }
} else {
    // ── Handle GET (load record) ──
    $stmt = sqlsrv_query($conn,
        "SELECT [OfficeList_id],[officeList_engName],[officeList_NepaliName]
         FROM [Darta_Chalani_Centralise_System].[dbo].[OfficeList]
         WHERE [OfficeList_id]=?", [$id]);

    if(!$stmt || !($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC))){
        $_SESSION['error'] = 'Office record not found.';
        header('Location:officeList.php');
        exit();
    }

    $engName    = $row['officeList_engName'];
    $nepaliName = $row['officeList_NepaliName'];

    // Fix encoding
    if(!mb_check_encoding($engName,'UTF-8'))
        $engName = mb_convert_encoding($engName,'UTF-8','Windows-1252');
    if(!mb_check_encoding($nepaliName,'UTF-8'))
        $nepaliName = mb_convert_encoding($nepaliName,'UTF-8','UTF-16LE');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Office</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { font-family: sans-serif; background: #f5f7fa; color: #1a2332; }
.page-header {
    background: #0f2744; color: #fff;
    padding: 18px 24px; border-radius: 10px; margin-bottom: 18px;
    display: flex; justify-content: space-between; align-items: center;
}
.page-header h4 { margin: 0; font-size: 20px; }
.form-card {
    background: #fff; border-radius: 10px;
    border: 1px solid #e2e8f0; box-shadow: 0 2px 8px rgba(0,0,0,.05);
    padding: 28px; max-width: 640px;
}
.form-label { font-size: 12px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: .4px; }
.form-control { font-size: 14px; border: 1px solid #d1d9e6; border-radius: 6px; padding: 9px 12px; }
.form-control:focus { border-color: #1b5faa; box-shadow: 0 0 0 2px #dbeafe; }
.form-control:disabled { background: #f8fafc; color: #94a3b8; }
.nepali-input { font-family: 'Noto Sans Devanagari', sans-serif; font-size: 15px; }
.btn-save { background: #0f2744; color: #fff; border: none; padding: 9px 28px; border-radius: 6px; font-size: 14px; font-weight: 600; }
.btn-save:hover { background: #1b5faa; }
.id-badge { background: #e8f0fe; color: #1b5faa; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; }
</style>
</head>
<body>
<div class="container-fluid mt-4 mb-5 px-4">

    <div class="page-header">
        <div>
            <h4>Edit Office &nbsp;<span class="id-badge">ID: <?php echo $id; ?></span></h4>
        </div>
        <a href="officeList.php" class="btn btn-light btn-sm">← Back to List</a>
    </div>

    <?php if(!empty($errors)): ?>
        <div class="alert alert-danger" style="max-width:640px;">
            <?php foreach($errors as $err) echo htmlspecialchars($err).'<br>'; ?>
        </div>
    <?php endif; ?>

    <div class="form-card">
        <form method="POST">
            <input type="hidden" name="id" value="<?php echo $id; ?>">

            <div class="mb-3">
                <label class="form-label">Office ID</label>
                <input type="text" class="form-control" value="<?php echo $id; ?>" disabled>
            </div>
            <div class="mb-4">
                <label class="form-label">English Name <span class="text-danger">*</span></label>
                <input type="text" name="engName" class="form-control"
                       placeholder="e.g. Ministry of Finance"
                       value="<?php echo htmlspecialchars($engName); ?>">
            </div>
            <div class="mb-4">
                <label class="form-label">Nepali Name <span class="text-danger">*</span></label>
                <input type="text" name="nepaliName" class="form-control nepali-input"
                       placeholder="e.g. अर्थ मन्त्रालय"
                       value="<?php echo htmlspecialchars($nepaliName); ?>">
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn-save">Update Office</button>
                <a href="officeList.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
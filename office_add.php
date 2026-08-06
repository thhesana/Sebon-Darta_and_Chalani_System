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

$errors = [];
$engName    = '';
$nepaliName = '';

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $engName    = trim($_POST['engName']    ?? '');
    $nepaliName = trim($_POST['nepaliName'] ?? '');

    if($engName === '')    $errors[] = 'English name is required.';
    if($nepaliName === '') $errors[] = 'Nepali name is required.';

    if(empty($errors)){
        $sql = "INSERT INTO [Darta_Chalani_Centralise_System].[dbo].[OfficeList]
                    ([officeList_engName],[officeList_NepaliName])
                VALUES (?,?)";
        $stmt = sqlsrv_query($conn, $sql, [$engName, $nepaliName]);
        if($stmt){
            $_SESSION['success'] = 'Office added successfully.';
            header('Location:office_view.php');
            exit();
        } else {
            $e = sqlsrv_errors();
            $errors[] = 'DB Error: '.($e[0]['message'] ?? 'Unknown error');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Office</title>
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
.nepali-input { font-family: 'Noto Sans Devanagari', sans-serif; font-size: 15px; }
.btn-save { background: #0f2744; color: #fff; border: none; padding: 9px 28px; border-radius: 6px; font-size: 14px; font-weight: 600; }
.btn-save:hover { background: #1b5faa; }
</style>
</head>
<body>
<div class="container-fluid mt-4 mb-5 px-4">

    <div class="page-header">
        <div><h4>Add New Office</h4></div>
        <a href="office_view.php" class="btn btn-light btn-sm">← Back to List</a>
    </div>

    <?php if(!empty($errors)): ?>
        <div class="alert alert-danger" style="max-width:640px;">
            <?php foreach($errors as $err) echo htmlspecialchars($err).'<br>'; ?>
        </div>
    <?php endif; ?>

    <div class="form-card">
        <form method="POST">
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
                <button type="submit" class="btn-save">Save Office</button>
                <a href="officeList.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
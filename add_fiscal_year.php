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
$form = [
    'fy' => '',
    'fy_startdate' => '',
    'fy_enddate' => '',
    'fy_status' => 'Active'
];

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $form['fy'] = trim($_POST['fy']);
    $form['fy_startdate'] = $_POST['fy_startdate'];
    $form['fy_enddate'] = $_POST['fy_enddate'];
    $form['fy_status'] = $_POST['fy_status'];

    if($form['fy'] === '') $errors['fy'] = "Fiscal Year is required";
    if($form['fy_startdate'] === '') $errors['fy_startdate'] = "Start Date required";
    if($form['fy_enddate'] === '') $errors['fy_enddate'] = "End Date required";

    if(empty($errors)){
        $sql = "INSERT INTO fiscal_year_master (fy, fy_startdate, fy_enddate, fy_status, created_date)
                VALUES (?, ?, ?, ?, GETDATE())";

        $params = [
            $form['fy'],
            $form['fy_startdate'],
            $form['fy_enddate'],
            $form['fy_status']
        ];

        $stmt = sqlsrv_query($conn, $sql, $params);

        if($stmt){
            $_SESSION['success'] = "Fiscal Year added successfully";
            header("Location: fiscal_year.php");
            exit();
        } else {
            $errors['db'] = "Insert failed";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Add Fiscal Year</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body { background:#f5f7fa; font-family:sans-serif; }
.card-box {
    max-width:600px; margin:40px auto;
    background:#fff; padding:25px;
    border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,.05);
}
.form-label { font-weight:600; }
.btn-save { background:#1b5faa; color:#fff; }
.btn-save:hover { background:#154d8e; }
</style>
</head>

<body>

<div class="card-box">
    <h4 class="mb-3">Add Fiscal Year</h4>

    <?php if(isset($errors['db'])): ?>
        <div class="alert alert-danger"><?php echo $errors['db']; ?></div>
    <?php endif; ?>

    <form method="POST">

        <div class="mb-3">
            <label class="form-label">Fiscal Year</label>
            <input type="text" name="fy" class="form-control"
                   value="<?php echo htmlspecialchars($form['fy']); ?>">
            <small class="text-danger"><?php echo $errors['fy'] ?? ''; ?></small>
        </div>

        <div class="mb-3">
            <label class="form-label">Start Date</label>
            <input type="date" name="fy_startdate" class="form-control"
                   value="<?php echo $form['fy_startdate']; ?>">
            <small class="text-danger"><?php echo $errors['fy_startdate'] ?? ''; ?></small>
        </div>

        <div class="mb-3">
            <label class="form-label">End Date</label>
            <input type="date" name="fy_enddate" class="form-control"
                   value="<?php echo $form['fy_enddate']; ?>">
            <small class="text-danger"><?php echo $errors['fy_enddate'] ?? ''; ?></small>
        </div>

        <div class="mb-3">
            <label class="form-label">Status</label>
            <select name="fy_status" class="form-control">
                <option value="Active">Active</option>
                <option value="Inactive">Inactive</option>
            </select>
        </div>

        <div class="d-flex justify-content-between">
            <a href="fiscal_year.php" class="btn btn-secondary">Back</a>
            <button type="submit" class="btn btn-save">Save</button>
        </div>

    </form>
</div>

</body>
</html>
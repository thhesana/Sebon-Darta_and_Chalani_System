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

$id = $_GET['id'] ?? '';

if(!$id){
    die("Invalid ID");
}

// Fetch existing data
$sql = "SELECT * FROM fiscal_year_master WHERE fiscal_year_master_id = ?";
$stmt = sqlsrv_query($conn, $sql, [$id]);

if(!$stmt || !sqlsrv_has_rows($stmt)){
    die("Record not found");
}

$data = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

$form = [
    'fy' => $data['fy'],
    'fy_startdate' => $data['fy_startdate']->format('Y-m-d'),
    'fy_enddate' => $data['fy_enddate']->format('Y-m-d'),
    'fy_status' => $data['fy_status']
];

$errors = [];

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $form['fy'] = trim($_POST['fy']);
    $form['fy_startdate'] = $_POST['fy_startdate'];
    $form['fy_enddate'] = $_POST['fy_enddate'];
    $form['fy_status'] = $_POST['fy_status'];

    if($form['fy'] === '') $errors['fy'] = "Required";

    if(empty($errors)){
        $update = "UPDATE fiscal_year_master
                   SET fy=?, fy_startdate=?, fy_enddate=?, fy_status=?
                   WHERE fiscal_year_master_id=?";

        $params = [
            $form['fy'],
            $form['fy_startdate'],
            $form['fy_enddate'],
            $form['fy_status'],
            $id
        ];

        $stmt = sqlsrv_query($conn, $update, $params);

        if($stmt){
            $_SESSION['success'] = "Fiscal Year updated successfully";
            header("Location: fiscal_year.php");
            exit();
        } else {
            $errors['db'] = "Update failed";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Edit Fiscal Year</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body { background:#f5f7fa; font-family:sans-serif; }
.card-box {
    max-width:600px; margin:40px auto;
    background:#fff; padding:25px;
    border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,.05);
}
.btn-save { background:#1b5faa; color:#fff; }
.btn-save:hover { background:#154d8e; }
</style>
</head>

<body>

<div class="card-box">
    <h4 class="mb-3">Edit Fiscal Year</h4>

    <?php if(isset($errors['db'])): ?>
        <div class="alert alert-danger"><?php echo $errors['db']; ?></div>
    <?php endif; ?>

    <form method="POST">

        <div class="mb-3">
            <label>Fiscal Year</label>
            <input type="text" name="fy" class="form-control"
                   value="<?php echo htmlspecialchars($form['fy']); ?>">
            <small class="text-danger"><?php echo $errors['fy'] ?? ''; ?></small>
        </div>

        <div class="mb-3">
            <label>Start Date</label>
            <input type="date" name="fy_startdate" class="form-control"
                   value="<?php echo $form['fy_startdate']; ?>">
        </div>

        <div class="mb-3">
            <label>End Date</label>
            <input type="date" name="fy_enddate" class="form-control"
                   value="<?php echo $form['fy_enddate']; ?>">
        </div>

        <div class="mb-3">
            <label>Status</label>
            <select name="fy_status" class="form-control">
                <option value="Active" <?php if($form['fy_status']=='Active') echo 'selected'; ?>>Active</option>
                <option value="Inactive" <?php if($form['fy_status']=='Inactive') echo 'selected'; ?>>Inactive</option>
            </select>
        </div>

        <div class="d-flex justify-content-between">
            <a href="fiscal_year.php" class="btn btn-secondary">Back</a>
            <button type="submit" class="btn btn-save">Update</button>
        </div>

    </form>
</div>

</body>
</html>
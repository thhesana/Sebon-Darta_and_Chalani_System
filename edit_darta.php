<?php
ob_start();
session_start();
include "header.php";

function safe_redirect(string $url): void
{
    $url = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
    if (!headers_sent()) {
        ob_end_clean();
        header('Location: ' . $url);
        exit;
    }
    ob_end_flush();
    echo '<meta http-equiv="refresh" content="0;url=' . $url . '">';
    echo '<script>window.location.replace("' . $url . '");</script>';
    echo '<p>Redirecting… <a href="' . $url . '">click here if not redirected</a></p>';
    exit;
}

if (!isset($_SESSION['user_id'])) {
    safe_redirect('index.php');
}

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'User';

// ── ID resolution: GET → store in session & redirect to clean URL ────────────
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $_SESSION['edit_darta_id'] = (int)$_GET['id'];
    safe_redirect('edit_darta.php');
}

// After redirect: id from session (page load) or hidden POST field (form submit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['record_id']) && is_numeric($_POST['record_id'])) {
    $record_id = (int)$_POST['record_id'];
} elseif (isset($_SESSION['edit_darta_id'])) {
    $record_id = (int)$_SESSION['edit_darta_id'];
} else {
    $record_id = 0;
}

if ($record_id <= 0) {
    safe_redirect('darta_view.php');
}

// ── DB connection ─────────────────────────────────────────────────────────────
$server   = 'YOUR_SQL_SERVER';
$database = 'Darta_Chalani_Centralise_System';
$db_user  = 'sa';
$db_pass  = 'REDACTED_DB_PASSWORD';

try {
    $pdo = new PDO(
        "sqlsrv:server=$server;Database=$database;TrustServerCertificate=1",
        $db_user,
        $db_pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed. Please contact your system administrator.');
}

// ── Fetch record ──────────────────────────────────────────────────────────────
$fetchStmt = $pdo->prepare("
    SELECT
        d.Darta_SEBON_ID,
        d.DARTA_NUMBER,
        d.DARTA_MITI,
        d.DARTA_PATRA_SANKHYA,
        d.DARTA_PATRA_MITI,
        d.OfficeList_id,
        d.darta_subject,
        d.fiscal_year_master_id,
        d.createon,
        f.fy
    FROM dbo.Darta_SEBON d
    LEFT JOIN dbo.fiscal_year_master f
           ON d.fiscal_year_master_id = f.fiscal_year_master_id
    WHERE d.Darta_SEBON_ID = :id
");
$fetchStmt->execute([':id' => $record_id]);
$record = $fetchStmt->fetch();

if (!$record) {
    safe_redirect('darta_view.php?error=notfound');
}

// ── Office list ───────────────────────────────────────────────────────────────
$officeStmt = $pdo->query("
    SELECT OfficeList_id, officeList_engName, officeList_NepaliName
    FROM dbo.OfficeList
    WHERE active = 1
    ORDER BY officeList_engName
");
$officeList = $officeStmt->fetchAll();

// ── Form state ────────────────────────────────────────────────────────────────
$errors = [];

$form = [
    'DARTA_MITI'          => date('Y-m-d', strtotime($record['DARTA_MITI'])),
    'DARTA_PATRA_SANKHYA' => $record['DARTA_PATRA_SANKHYA'],
    'DARTA_PATRA_MITI'    => date('Y-m-d', strtotime($record['DARTA_PATRA_MITI'])),
    'OfficeList_id'       => $record['OfficeList_id'],
    'darta_subject'       => $record['darta_subject'],
];

// ── Handle POST ───────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $form['DARTA_MITI']          = trim($_POST['DARTA_MITI']          ?? '');
    $form['DARTA_PATRA_SANKHYA'] = trim($_POST['DARTA_PATRA_SANKHYA'] ?? '');
    $form['DARTA_PATRA_MITI']    = trim($_POST['DARTA_PATRA_MITI']    ?? '');
    $form['OfficeList_id']       = trim($_POST['OfficeList_id']        ?? '');
    $form['darta_subject']       = trim($_POST['darta_subject']        ?? '');

    if ($form['DARTA_MITI'] === '')
        $errors['DARTA_MITI'] = 'Darta Miti is required.';
    elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $form['DARTA_MITI']))
        $errors['DARTA_MITI'] = 'Darta Miti must be a valid date (YYYY-MM-DD).';

    if ($form['DARTA_PATRA_SANKHYA'] === '')
        $errors['DARTA_PATRA_SANKHYA'] = 'Patra Sankhya is required.';
    elseif (mb_strlen($form['DARTA_PATRA_SANKHYA']) > 255)
        $errors['DARTA_PATRA_SANKHYA'] = 'Patra Sankhya must be under 255 characters.';

    if ($form['DARTA_PATRA_MITI'] === '')
        $errors['DARTA_PATRA_MITI'] = 'Patra Miti is required.';
    elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $form['DARTA_PATRA_MITI']))
        $errors['DARTA_PATRA_MITI'] = 'Patra Miti must be a valid date (YYYY-MM-DD).';

    if ($form['OfficeList_id'] === '' || !ctype_digit($form['OfficeList_id']))
        $errors['OfficeList_id'] = 'Please select an office.';

    if ($form['darta_subject'] === '')
        $errors['darta_subject'] = 'Subject is required.';
    elseif (mb_strlen($form['darta_subject']) > 500)
        $errors['darta_subject'] = 'Subject must be under 500 characters.';

    $newFiscalYearId = $record['fiscal_year_master_id'];

    if (empty($errors) &&
        $form['DARTA_MITI'] !== date('Y-m-d', strtotime($record['DARTA_MITI']))) {

        $fyCheck = $pdo->prepare("
            SELECT fiscal_year_master_id, fy
            FROM dbo.fiscal_year_master
            WHERE :miti BETWEEN fy_startdate AND fy_enddate
        ");
        $fyCheck->execute([':miti' => $form['DARTA_MITI']]);
        $newFY = $fyCheck->fetch();

        if (!$newFY) {
            $errors['DARTA_MITI'] = 'No fiscal year found for this Darta Miti date.';
        } else {
            $newFiscalYearId = $newFY['fiscal_year_master_id'];
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $recheck = $pdo->prepare("
                SELECT COUNT(*) AS cnt
                FROM dbo.Darta_SEBON
                WHERE Darta_SEBON_ID = :id
            ");
            $recheck->execute([':id' => $record_id]);
            $cnt = (int)$recheck->fetchColumn();

            if ($cnt !== 1) {
                $pdo->rollBack();
                $errors['db'] = 'Record not found. It may have been removed. No changes were made.';
            } else {
                $updateStmt = $pdo->prepare("
                    UPDATE dbo.Darta_SEBON
                    SET
                        DARTA_MITI            = :miti,
                        DARTA_PATRA_SANKHYA   = :sankhya,
                        DARTA_PATRA_MITI      = :pmiti,
                        OfficeList_id         = :office,
                        darta_subject         = :subject,
                        fiscal_year_master_id = :fyid
                    WHERE Darta_SEBON_ID = :id
                ");
                $updateStmt->execute([
                    ':miti'    => $form['DARTA_MITI'],
                    ':sankhya' => $form['DARTA_PATRA_SANKHYA'],
                    ':pmiti'   => $form['DARTA_PATRA_MITI'],
                    ':office'  => (int)$form['OfficeList_id'],
                    ':subject' => $form['darta_subject'],
                    ':fyid'    => $newFiscalYearId,
                    ':id'      => $record_id,
                ]);

                $affected = $updateStmt->rowCount();

                if ($affected === 0 || $affected === 1) {
                    $pdo->commit();
                    unset($_SESSION['edit_darta_id']); // clear session on success
                    safe_redirect('darta_view.php?updated=1');
                } else {
                    $pdo->rollBack();
                    $errors['db'] = 'Unexpected error: more than one row would have been affected. '
                                  . 'Transaction rolled back. No data was changed.';
                }
            }

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('edit_darta PDOException: ' . $e->getMessage());
            $errors['db'] = 'Update failed due to a database error. Transaction rolled back. No data was changed.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Darta #<?= htmlspecialchars($record['DARTA_NUMBER']) ?> — SEBON</title>

<!-- Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=DM+Mono:wght@400;500&family=Noto+Sans+Devanagari:wght@400;500&display=swap" rel="stylesheet">

<!-- jQuery FIRST -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>

<!-- Select2 -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>

<!-- Nepali Date Picker -->
<link href="https://nepalidatepicker.sajanmaharjan.com.np/v5/nepali.datepicker/css/nepali.datepicker.v5.0.6.min.css" rel="stylesheet" type="text/css">
<script src="https://nepalidatepicker.sajanmaharjan.com.np/v5/nepali.datepicker/js/nepali.datepicker.v5.0.6.min.js" type="text/javascript"></script>

<style>
/* ── Design tokens ─────────────────────────────────────────────────────────── */
:root {
  --navy:      #0f2044;
  --navy-mid:  #1a3460;
  --gold:      #c8922a;
  --amber:     #d97706;
  --amber-dk:  #b45309;
  --cream:     #f7f4ef;
  --cream-dk:  #ede8e0;
  --red:       #c0392b;
  --red-lt:    #fef2f2;
  --text:      #1c1c2e;
  --muted:     #6b7280;
  --border:    #d6cfc4;
  --white:     #ffffff;
  --shadow:    0 4px 24px rgba(15,32,68,.10);
  --radius:    10px;
  --radius-sm: 6px;
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

body {
  font-family: 'DM Sans', sans-serif;
  background: var(--cream);
  color: var(--text);
  min-height: 100vh;
}

.page-wrapper {
  max-width: 800px;
  margin: 0 auto;
  padding: 2rem 1.5rem 4rem;
}

/* ── Breadcrumb ───────────────────────────────────────────────────────────── */
.breadcrumb {
  display: flex; align-items: center; gap: .4rem;
  font-size: .8rem; color: var(--muted); margin-bottom: 1.75rem;
}
.breadcrumb a { color: var(--navy); text-decoration: none; font-weight: 500; }
.breadcrumb a:hover { text-decoration: underline; }
.breadcrumb-sep { color: var(--border); }

/* ── Page heading ─────────────────────────────────────────────────────────── */
.page-heading { margin-bottom: 1.5rem; }
.page-title {
  font-size: 1.55rem; font-weight: 700; color: var(--navy);
  display: flex; align-items: center; gap: .6rem;
}
.page-title-accent {
  display: inline-block; width: 4px; height: 1.3em;
  background: var(--amber); border-radius: 3px; flex-shrink: 0;
}
.page-subtitle { font-size: .875rem; color: var(--muted); margin-top: .35rem; }

/* ── Info banner ──────────────────────────────────────────────────────────── */
.info-banner {
  background: linear-gradient(100deg, var(--navy) 0%, var(--navy-mid) 100%);
  border-radius: var(--radius); padding: 1.1rem 1.4rem; margin-bottom: 1.75rem;
  display: flex; align-items: center; flex-wrap: wrap; gap: .75rem;
  box-shadow: var(--shadow); position: relative; overflow: hidden;
}
.info-banner::before {
  content: ''; position: absolute; left: 0; top: 0; bottom: 0;
  width: 4px; background: var(--gold);
}
.ib-divider {
  width: 1px; height: 36px; background: rgba(255,255,255,.15);
  margin: 0 1.25rem; flex-shrink: 0;
}
.ib-item { display: flex; flex-direction: column; gap: .2rem; }
.ib-label {
  font-size: .65rem; text-transform: uppercase; letter-spacing: .1em;
  color: rgba(255,255,255,.45); font-weight: 600;
}
.ib-value {
  font-family: 'DM Mono', monospace; font-size: .88rem;
  font-weight: 600; color: #fff;
}

/* ── Alert ────────────────────────────────────────────────────────────────── */
.alert-db {
  background: #fee2e2; color: #7f1d1d; border: 1px solid #fca5a5;
  border-left: 4px solid var(--red); border-radius: var(--radius);
  padding: .9rem 1.1rem; font-size: .875rem; font-weight: 500;
  margin-bottom: 1.5rem; display: flex; align-items: flex-start;
  gap: .5rem; line-height: 1.55;
}

/* ── Card ─────────────────────────────────────────────────────────────────── */
.card {
  background: var(--white); border: 1px solid var(--border);
  border-radius: var(--radius); box-shadow: var(--shadow); overflow: hidden;
}
.card-body { padding: 1.75rem 2rem; }

/* ── Section label ────────────────────────────────────────────────────────── */
.section-label {
  display: flex; align-items: center; gap: .6rem;
  font-size: .7rem; font-weight: 700; letter-spacing: .1em;
  text-transform: uppercase; color: var(--gold);
  margin-bottom: 1.1rem; margin-top: 1.75rem;
}
.section-label:first-child { margin-top: 0; }
.section-label::after {
  content: ''; flex: 1; height: 1px; background: var(--cream-dk);
}

/* ── Form grid ────────────────────────────────────────────────────────────── */
.form-grid { display: grid; gap: 1.1rem; }
.grid-2    { grid-template-columns: 1fr 1fr; }
.grid-1    { grid-template-columns: 1fr; }

/* ── Fields ───────────────────────────────────────────────────────────────── */
.field { display: flex; flex-direction: column; gap: .35rem; }
.field-label {
  font-size: .78rem; font-weight: 600; color: var(--navy);
  display: flex; align-items: center; gap: .25rem;
}
.req { color: var(--red); font-size: .8rem; }

.field-input,
.field-select,
.field-textarea {
  width: 100%; border: 1.5px solid var(--border); border-radius: 8px;
  padding: .6rem .85rem; font-size: .9rem; font-family: inherit;
  background: var(--cream); color: var(--text); outline: none;
  transition: border-color .18s, box-shadow .18s, background .18s;
  -webkit-appearance: none;
}
.field-input:hover,
.field-select:hover,
.field-textarea:hover  { border-color: #b8b0a5; }

.field-input:focus,
.field-select:focus,
.field-textarea:focus  {
  border-color: var(--amber);
  box-shadow: 0 0 0 3px rgba(217,119,6,.12);
  background: var(--white);
}
.field-textarea { resize: vertical; min-height: 96px; line-height: 1.55; }

.field.is-error .field-input,
.field.is-error .field-select,
.field.is-error .field-textarea { border-color: var(--red); background: var(--red-lt); }

.field-error-msg {
  font-size: .76rem; color: var(--red);
  display: flex; align-items: center; gap: .3rem; font-weight: 500;
}
.field-hint  { font-size: .74rem; color: var(--muted); line-height: 1.4; }
.field-msg   { font-size: .74rem; color: var(--muted); line-height: 1.4; }

.field-readonly {
  background: var(--cream-dk); border: 1.5px solid var(--border);
  border-radius: 8px; padding: .6rem .85rem; font-size: .9rem;
  color: var(--muted); font-family: 'DM Mono', monospace;
}

/* ── BS date pill ─────────────────────────────────────────────────────────── */
.bs-display {
  display: inline-flex; align-items: center; gap: .4rem;
  background: var(--navy); color: #fff;
  border-radius: 999px; padding: .28rem .85rem .28rem .55rem;
  font-size: .78rem; font-family: 'DM Mono', monospace;
  font-weight: 500; width: fit-content;
  transition: background .2s; margin-top: .1rem;
}
.bs-display.empty { background: var(--cream-dk); color: var(--muted); }
.bs-icon  { font-size: .82rem; line-height: 1; }
.bs-label {
  font-size: .62rem; letter-spacing: .08em;
  text-transform: uppercase; opacity: .6; font-weight: 700;
}

/* ── Subject autocomplete ─────────────────────────────────────────────────── */
.autocomplete-wrap { position: relative; }
.suggest-list {
  position: absolute; top: 100%; left: 0; right: 0;
  background: var(--white); border: 1.5px solid var(--amber);
  border-top: none; border-radius: 0 0 8px 8px;
  box-shadow: var(--shadow); z-index: 999;
  max-height: 220px; overflow-y: auto;
  list-style: none; padding: .25rem 0; margin: 0;
}
.suggest-list li {
  padding: .55rem 1rem; font-size: .875rem; color: var(--text);
  cursor: pointer; line-height: 1.45;
  font-family: 'Noto Sans Devanagari', 'DM Sans', sans-serif;
  transition: background .1s;
}
.suggest-list li:hover,
.suggest-list li.active { background: #fffbeb; color: var(--amber-dk); }
.suggest-list li mark { background: none; color: var(--amber); font-weight: 700; }

/* ── Card footer ──────────────────────────────────────────────────────────── */
.card-footer {
  background: var(--cream); border-top: 1px solid var(--border);
  padding: 1.1rem 2rem; display: flex; align-items: center;
  justify-content: flex-end; gap: .75rem; flex-wrap: wrap;
}

.btn {
  display: inline-flex; align-items: center; justify-content: center; gap: .4rem;
  border-radius: 8px; font-size: .9rem; font-weight: 600; font-family: inherit;
  cursor: pointer; white-space: nowrap; padding: .6rem 1.4rem;
  border: 1.5px solid transparent; text-decoration: none;
  transition: background .18s, border-color .18s, transform .15s, box-shadow .18s;
}
.btn:active { transform: translateY(1px); }

.btn-ghost { background: transparent; color: var(--muted); border-color: var(--border); }
.btn-ghost:hover { border-color: var(--navy); color: var(--navy); background: var(--cream-dk); }

.btn-primary {
  background: var(--amber); color: var(--white); border-color: var(--amber);
  box-shadow: 0 2px 10px rgba(217,119,6,.22); padding: .6rem 1.75rem;
}
.btn-primary:hover {
  background: var(--amber-dk); border-color: var(--amber-dk);
  box-shadow: 0 4px 16px rgba(217,119,6,.3); transform: translateY(-1px);
}
.btn-primary:disabled { opacity: .6; cursor: not-allowed; transform: none; box-shadow: none; }

@media (max-width: 620px) {
  .page-wrapper { padding: 1.25rem 1rem 3rem; }
  .grid-2       { grid-template-columns: 1fr; }
  .card-body    { padding: 1.25rem 1.1rem; }
  .card-footer  { padding: 1rem 1.1rem; justify-content: stretch; }
  .btn          { width: 100%; justify-content: center; }
  .ib-divider   { display: none; }
}
</style>
</head>
<body>

<div class="page-wrapper">

  <!-- Breadcrumb -->
  <nav class="breadcrumb">
    <a href="darta_view.php">Darta Register</a>
    <span class="breadcrumb-sep">›</span>
    <span>Edit #<?= htmlspecialchars($record['DARTA_NUMBER']) ?></span>
  </nav>

  <!-- Page heading -->
  <div class="page-heading">
    <h1 class="page-title">
      <span class="page-title-accent"></span>
      Edit Darta Entry
    </h1>
    <p class="page-subtitle">Darta Number is fixed and cannot be changed.</p>
  </div>

  <!-- Info banner -->
  <div class="info-banner">
    <div class="ib-item">
      <span class="ib-label">Fiscal Year</span>
      <span class="ib-value"><?= htmlspecialchars($record['fy'] ?? '—') ?></span>
    </div>
    <div class="ib-divider"></div>
    <div class="ib-item">
      <span class="ib-label">Darta Number</span>
      <span class="ib-value"><?= htmlspecialchars($record['DARTA_NUMBER']) ?></span>
    </div>
    <div class="ib-divider"></div>
    <div class="ib-item">
      <span class="ib-label">Created On</span>
      <span class="ib-value"><?= date('Y-m-d', strtotime($record['createon'])) ?></span>
    </div>
  </div>

  <!-- DB error -->
  <?php if (!empty($errors['db'])): ?>
    <div class="alert-db">
      ❌&nbsp;<strong>Error — no data was changed:</strong>&nbsp;
      <?= htmlspecialchars($errors['db']) ?>
    </div>
  <?php endif; ?>

  <!-- Form card -->
  <div class="card">
    <form method="POST" action="edit_darta.php" id="editForm" novalidate>

      <!-- Hidden record ID — keeps id out of the URL -->
      <input type="hidden" name="record_id" value="<?= $record_id ?>">

      <div class="card-body">

        <!-- ── Date Information ───────────────────────────────────────── -->
        <div class="section-label">📅 Date Information</div>
        <div class="form-grid grid-2">

          <!-- Darta Miti (readonly) -->
          <div class="field <?= isset($errors['DARTA_MITI']) ? 'is-error' : '' ?>">
            <label class="field-label" for="DARTA_MITI">
              दर्ता मिति <span class="req">*</span>
            </label>
            <input class="field-input" type="date" id="DARTA_MITI" name="DARTA_MITI"
                   value="<?= htmlspecialchars($form['DARTA_MITI']) ?>"
                   data-original="<?= htmlspecialchars($form['DARTA_MITI']) ?>"
                   readonly>
            <div class="bs-display empty" id="dartaMitiBS">
              <span class="bs-icon">🗓</span>
              <span class="bs-label">BS</span>
              <span id="dartaMitiBSVal">—</span>
            </div>
            <span class="field-msg">⚠ Darta Miti cannot be modified.</span>
            <?php if (isset($errors['DARTA_MITI'])): ?>
              <span class="field-error-msg">⚠ <?= htmlspecialchars($errors['DARTA_MITI']) ?></span>
            <?php endif; ?>
          </div>

          <!-- Patra Miti (editable) -->
          <div class="field <?= isset($errors['DARTA_PATRA_MITI']) ? 'is-error' : '' ?>">
            <label class="field-label" for="DARTA_PATRA_MITI">
              पत्र मिति (AD) <span class="req">*</span>
            </label>
            <input class="field-input" type="date" id="DARTA_PATRA_MITI" name="DARTA_PATRA_MITI"
                   value="<?= htmlspecialchars($form['DARTA_PATRA_MITI']) ?>">
            <div class="bs-display empty" id="patraMitiBS">
              <span class="bs-icon">🗓</span>
              <span class="bs-label">BS</span>
              <span id="patraMitiBSVal">—</span>
            </div>
            <?php if (isset($errors['DARTA_PATRA_MITI'])): ?>
              <span class="field-error-msg">⚠ <?= htmlspecialchars($errors['DARTA_PATRA_MITI']) ?></span>
            <?php else: ?>
              <span class="field-hint">Date on the received letter</span>
            <?php endif; ?>
          </div>

        </div>

        <!-- ── Letter Information ─────────────────────────────────────── -->
        <div class="section-label">📄 Letter Information</div>
        <div class="form-grid grid-2">

          <div class="field <?= isset($errors['DARTA_PATRA_SANKHYA']) ? 'is-error' : '' ?>">
            <label class="field-label" for="DARTA_PATRA_SANKHYA">
              पत्र संख्या <span class="req">*</span>
            </label>
            <input class="field-input" type="text" id="DARTA_PATRA_SANKHYA"
                   name="DARTA_PATRA_SANKHYA"
                   placeholder="e.g. SEBON/2081/001"
                   value="<?= htmlspecialchars($form['DARTA_PATRA_SANKHYA']) ?>"
                   maxlength="255">
            <?php if (isset($errors['DARTA_PATRA_SANKHYA'])): ?>
              <span class="field-error-msg">⚠ <?= htmlspecialchars($errors['DARTA_PATRA_SANKHYA']) ?></span>
            <?php endif; ?>
          </div>

          <div class="field">
            <label class="field-label">दर्ता नम्बर</label>
            <div class="field-readonly"><?= htmlspecialchars($record['DARTA_NUMBER']) ?></div>
            <span class="field-hint">Auto-assigned — cannot be changed</span>
          </div>

        </div>

        <!-- ── Sending Office ─────────────────────────────────────────── -->
        <div class="form-grid grid-1" style="margin-top:1.1rem;">
          <div class="field <?= isset($errors['OfficeList_id']) ? 'is-error' : '' ?>">
            <label class="field-label" for="OfficeList_id">
              पठाउने अफिसको नाम <span class="req">*</span>
            </label>
            <select class="field-select" id="OfficeList_id" name="OfficeList_id">
              <option value="">— Select Office —</option>
              <?php foreach ($officeList as $office): ?>
                <option value="<?= (int)$office['OfficeList_id'] ?>"
                        data-eng="<?= htmlspecialchars($office['officeList_engName']) ?>"
                        data-nep="<?= htmlspecialchars($office['officeList_NepaliName'] ?? '') ?>"
                  <?= $form['OfficeList_id'] == $office['OfficeList_id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($office['officeList_engName']) ?>
                  <?= !empty($office['officeList_NepaliName'])
                      ? ' — ' . htmlspecialchars($office['officeList_NepaliName']) : '' ?>
                </option>
              <?php endforeach; ?>
            </select>
            <?php if (isset($errors['OfficeList_id'])): ?>
              <span class="field-error-msg">⚠ <?= htmlspecialchars($errors['OfficeList_id']) ?></span>
            <?php endif; ?>
          </div>
        </div>

        <!-- ── Subject ────────────────────────────────────────────────── -->
        <div class="section-label" style="margin-top:1.75rem;">📝 विषय</div>
        <div class="form-grid grid-1">
          <div class="field <?= isset($errors['darta_subject']) ? 'is-error' : '' ?>">
            <label class="field-label" for="darta_subject">
              विषय <span class="req">*</span>
            </label>
            <div class="autocomplete-wrap">
              <textarea class="field-textarea" id="darta_subject"
                        name="darta_subject" maxlength="500"
                        autocomplete="off"
              ><?= htmlspecialchars($form['darta_subject']) ?></textarea>
              <ul id="subjectSuggestions" class="suggest-list" style="display:none;"></ul>
            </div>
            <?php if (isset($errors['darta_subject'])): ?>
              <span class="field-error-msg">⚠ <?= htmlspecialchars($errors['darta_subject']) ?></span>
            <?php else: ?>
              <span class="field-hint">Maximum 500 characters</span>
            <?php endif; ?>
          </div>
        </div>

      </div><!-- /.card-body -->

      <!-- Actions -->
      <div class="card-footer">
        <a href="darta_view.php" class="btn btn-ghost">Cancel</a>
        <button type="submit" class="btn btn-primary" id="submitBtn">
          💾&nbsp;Update Darta
        </button>
      </div>

    </form>
  </div><!-- /.card -->

</div><!-- /.page-wrapper -->

<script>
// ── AD → BS conversion helper ─────────────────────────────────────────────────
function adToBSDisplay(adValue, valEl, wrapEl) {
  if (!adValue) {
    wrapEl.classList.add('empty');
    valEl.textContent = '—';
    return;
  }
  try {
    var bs = NepaliFunctions.AD2BS(adValue, 'YYYY-MM-DD');
    valEl.textContent = bs;
    wrapEl.classList.remove('empty');
  } catch (e) {
    wrapEl.classList.add('empty');
    valEl.textContent = '—';
  }
}

document.addEventListener('DOMContentLoaded', function () {

  // ── 1. Darta Miti (readonly — convert on load only) ───────────────────────
  var dartaMitiInput  = document.getElementById('DARTA_MITI');
  var dartaMitiBSWrap = document.getElementById('dartaMitiBS');
  var dartaMitiBSVal  = document.getElementById('dartaMitiBSVal');
  adToBSDisplay(dartaMitiInput.value, dartaMitiBSVal, dartaMitiBSWrap);

  // ── 2. Patra Miti (editable — convert on load + on change) ───────────────
  var patraMitiInput  = document.getElementById('DARTA_PATRA_MITI');
  var patraMitiBSWrap = document.getElementById('patraMitiBS');
  var patraMitiBSVal  = document.getElementById('patraMitiBSVal');
  adToBSDisplay(patraMitiInput.value, patraMitiBSVal, patraMitiBSWrap);
  patraMitiInput.addEventListener('change', function () {
    adToBSDisplay(this.value, patraMitiBSVal, patraMitiBSWrap);
  });
  patraMitiInput.addEventListener('input', function () {
    adToBSDisplay(this.value, patraMitiBSVal, patraMitiBSWrap);
  });

  // ── 3. Prevent double-submit ──────────────────────────────────────────────
  document.getElementById('editForm').addEventListener('submit', function () {
    document.getElementById('subjectSuggestions').style.display = 'none';
    var btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.innerHTML = '⏳&nbsp;Updating…';
  });

  // ── 4. Subject autocomplete ───────────────────────────────────────────────
  var $ta        = $('#darta_subject');
  var $list      = $('#subjectSuggestions');
  var activeIdx  = -1;
  var debounce;

  function highlight(text, term) {
    if (!term) return $('<span>').text(text).html();
    var re = new RegExp('(' + term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi');
    return $('<span>').text(text).html().replace(re, '<mark>$1</mark>');
  }

  function showSuggestions(items, term) {
    $list.empty();
    if (!items.length) { $list.hide(); return; }
    $.each(items, function (i, subject) {
      $('<li>').html(highlight(subject, term))
        .on('mousedown', function (e) {
          e.preventDefault();
          $ta.val(subject);
          $list.hide();
          activeIdx = -1;
        })
        .appendTo($list);
    });
    $list.show();
    activeIdx = -1;
  }

  $ta.on('input', function () {
    clearTimeout(debounce);
    var term = $(this).val().trim();
    if (term.length < 1) { $list.hide(); return; }
    debounce = setTimeout(function () {
      $.getJSON('subject_suggest.php', { q: term }, function (data) {
        showSuggestions(data, term);
      });
    }, 220);
  });

  $ta.on('keydown', function (e) {
    var $items = $list.find('li');
    if (!$list.is(':visible') || !$items.length) return;
    if (e.key === 'ArrowDown') {
      e.preventDefault();
      activeIdx = Math.min(activeIdx + 1, $items.length - 1);
      $items.removeClass('active').eq(activeIdx).addClass('active');
    } else if (e.key === 'ArrowUp') {
      e.preventDefault();
      activeIdx = Math.max(activeIdx - 1, -1);
      $items.removeClass('active');
      if (activeIdx >= 0) $items.eq(activeIdx).addClass('active');
    } else if (e.key === 'Enter' || e.key === 'Tab') {
      if (activeIdx >= 0) {
        e.preventDefault();
        $ta.val($items.eq(activeIdx).text());
        $list.hide();
        activeIdx = -1;
      }
    } else if (e.key === 'Escape') {
      $list.hide();
      activeIdx = -1;
    }
  });

  $(document).on('mousedown', function (e) {
    if (!$(e.target).closest('.autocomplete-wrap').length) {
      $list.hide();
      activeIdx = -1;
    }
  });

  // ── 5. Select2 ────────────────────────────────────────────────────────────
  $('#OfficeList_id').select2({
    placeholder: '— Search by English or Nepali name —',
    allowClear: true,
    width: '100%',
    templateResult: function (opt) {
      if (!opt.id) return opt.text;
      var eng = $(opt.element).data('eng') || opt.text;
      var nep = $(opt.element).data('nep') || '';
      return $(
        '<div>' +
          '<div style="font-weight:500">' + $('<span>').text(eng).html() + '</div>' +
          (nep ? '<div style="font-size:.8rem;color:#6b7280">' + $('<span>').text(nep).html() + '</div>' : '') +
        '</div>'
      );
    },
    templateSelection: function (opt) {
      if (!opt.id) return opt.text;
      return $(opt.element).data('eng') || opt.text;
    },
    matcher: function (params, data) {
      if (!params.term || !params.term.trim()) return data;
      var t   = params.term.toLowerCase();
      var eng = ($(data.element).data('eng') || '').toLowerCase();
      var nep = ($(data.element).data('nep') || '').toLowerCase();
      return (eng.indexOf(t) > -1 || nep.indexOf(t) > -1) ? data : null;
    }
  });

}); // end DOMContentLoaded
</script>

<?php ob_end_flush(); ?>
</body>
</html>
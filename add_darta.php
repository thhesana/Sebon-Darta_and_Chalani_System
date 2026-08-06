<?php
session_start();

// ── Auth guard ────────────────────────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'User';

// ── DB Connection via db.php ──────────────────────────────────────────────────
require_once 'db.php';

// ── Load office list ──────────────────────────────────────────────────────────
$officeResult = sqlsrv_query($conn,
    "SELECT OfficeList_id,
            officeList_engName,
            officeList_NepaliName,
            CONCAT(officeList_engName, ' — ', officeList_NepaliName) AS officeDisplayName
     FROM dbo.OfficeList
     WHERE active = 1
     ORDER BY officeList_engName"
);
if ($officeResult === false) {
    die('Office query failed: ' . print_r(sqlsrv_errors(), true));
}
$officeList = [];
while ($row = sqlsrv_fetch_array($officeResult, SQLSRV_FETCH_ASSOC)) {
    $officeList[] = $row;
}

$today  = date('Y-m-d');
$errors = [];

$form = [
    'DARTA_MITI'          => $today,
    'DARTA_PATRA_SANKHYA' => '',
    'DARTA_PATRA_MITI'    => $today,
    'OfficeList_id'       => '',
    'darta_subject'       => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['DARTA_MITI']          = $today;
    $form['DARTA_PATRA_SANKHYA'] = trim($_POST['DARTA_PATRA_SANKHYA'] ?? '');
    $form['DARTA_PATRA_MITI']    = trim($_POST['DARTA_PATRA_MITI'] ?? '');
    $form['OfficeList_id']       = trim($_POST['OfficeList_id'] ?? '');
    $form['darta_subject']       = trim($_POST['darta_subject'] ?? '');

    if ($form['DARTA_PATRA_SANKHYA'] === '')
        $errors['DARTA_PATRA_SANKHYA'] = 'Patra Sankhya is required.';
    if ($form['DARTA_PATRA_MITI'] === '')
        $errors['DARTA_PATRA_MITI'] = 'Patra Miti is required.';
    if ($form['OfficeList_id'] === '' || !is_numeric($form['OfficeList_id']))
        $errors['OfficeList_id'] = 'Please select an office.';
    if ($form['darta_subject'] === '')
        $errors['darta_subject'] = 'Subject is required.';
    elseif (mb_strlen($form['darta_subject']) > 500)
        $errors['darta_subject'] = 'Subject must be under 500 characters.';

    if (empty($errors)) {
        $spSql = "
            DECLARE @NewID BIGINT, @NewNum INT;
            EXEC dbo.usp_Insert_Darta_SEBON
                @DARTA_MITI          = ?,
                @DARTA_PATRA_SANKHYA = ?,
                @DARTA_PATRA_MITI    = ?,
                @OfficeList_id       = ?,
                @darta_subject       = ?,
                @darta_user_id       = ?,
                @New_Darta_SEBON_ID  = @NewID  OUTPUT,
                @New_DARTA_NUMBER    = @NewNum OUTPUT;
            SELECT @NewID AS New_Darta_SEBON_ID, @NewNum AS New_DARTA_NUMBER;
        ";
        $params   = [
            $form['DARTA_MITI'], $form['DARTA_PATRA_SANKHYA'],
            $form['DARTA_PATRA_MITI'], (int)$form['OfficeList_id'],
            $form['darta_subject'], $user_id,
        ];
        $spResult = sqlsrv_query($conn, $spSql, $params);
        if ($spResult === false) {
            $errors['db'] = 'Failed to save: ' . print_r(sqlsrv_errors(), true);
        } else {
            sqlsrv_next_result($spResult);
            $result     = sqlsrv_fetch_array($spResult, SQLSRV_FETCH_ASSOC);
            $newDartaNo = $result['New_DARTA_NUMBER'] ?? null;
            header("Location: darta_view.php?saved=1&no=" . urlencode($newDartaNo));
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Darta — SEBON</title>

<!-- Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&family=Noto+Sans+Devanagari:wght@400;500&display=swap" rel="stylesheet">

<!-- Select2 -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet">

<!-- Nepali Date Picker -->
<link href="https://nepalidatepicker.sajanmaharjan.com.np/v5/nepali.datepicker/css/nepali.datepicker.v5.0.6.min.css" rel="stylesheet" type="text/css"/>

<style>
/* ═══════════════════════════════════════════════
   TOKENS
═══════════════════════════════════════════════ */
:root {
  --ink:        #0d1117;
  --ink-soft:   #3d4451;
  --ink-muted:  #7c8594;
  --line:       #e4e7ed;
  --line-soft:  #f0f2f5;
  --surface:    #ffffff;
  --ground:     #f5f6f8;
  --accent:     #1c4ed8;
  --accent-lt:  #dbeafe;
  --accent-dk:  #1e40af;
  --danger:     #dc2626;
  --danger-lt:  #fef2f2;
  --lock-bg:    #f1f5f9;
  --lock-text:  #64748b;
  --lock-bdr:   #cbd5e1;
  --bs-bg:      #fdf6e8;
  --bs-border:  #e8d59a;
  --bs-text:    #7c5c0a;
  --bs-icon:    #c8922a;

  --ff-display: 'Instrument Serif', Georgia, serif;
  --ff-body:    'Plus Jakarta Sans', sans-serif;
  --ff-mono:    'JetBrains Mono', monospace;
  --ff-nep:     'Noto Sans Devanagari', var(--ff-body);

  --shadow-md:  0 4px 20px rgba(0,0,0,.09);
  --shadow-lg:  0 8px 40px rgba(0,0,0,.12);

  --r-sm: 6px;
  --r-md: 10px;
  --r-lg: 16px;
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

body {
  font-family: var(--ff-body);
  font-size: 15px;
  background: var(--ground);
  color: var(--ink);
  min-height: 100vh;
  -webkit-font-smoothing: antialiased;
}

.page-wrapper { min-height: 100vh; display: grid; grid-template-rows: auto 1fr; }
.main { padding: 2.5rem 1.5rem 4rem; }

.form-shell {
  max-width: 780px;
  margin: 0 auto;
  animation: fadeUp .35s ease both;
}

/* Page header */
.page-header { margin-bottom: 2rem; }
.breadcrumb { display: flex; align-items: center; gap: .4rem; font-size: .8rem; color: var(--ink-muted); margin-bottom: 1rem; }
.breadcrumb a { color: var(--accent); text-decoration: none; font-weight: 500; }
.breadcrumb a:hover { text-decoration: underline; }
.breadcrumb-sep { color: var(--line); font-size: 1rem; }
.page-title-row { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; flex-wrap: wrap; }
.page-title { font-family: var(--ff-display); font-size: 2rem; font-weight: 400; color: var(--ink); line-height: 1.15; letter-spacing: -.01em; }
.page-title em { font-style: italic; color: var(--accent); }
.page-meta { display: flex; align-items: center; gap: .5rem; background: var(--accent-lt); border: 1px solid #bfdbfe; border-radius: 20px; padding: .35rem .85rem; font-size: .78rem; font-weight: 600; color: var(--accent-dk); white-space: nowrap; align-self: flex-start; margin-top: .35rem; }

/* DB error */
.alert-db { display: flex; align-items: flex-start; gap: .75rem; background: var(--danger-lt); border: 1px solid #fca5a5; border-radius: var(--r-md); padding: 1rem 1.25rem; font-size: .875rem; color: #991b1b; margin-bottom: 1.5rem; }
.alert-db-icon { font-size: 1.1rem; flex-shrink: 0; margin-top: .05rem; }

/* Card */
.form-card { background: var(--surface); border: 1px solid var(--line); border-radius: var(--r-lg); box-shadow: var(--shadow-md); overflow: hidden; }

/* Section */
.form-section { padding: 1.75rem 2rem; border-bottom: 1px solid var(--line-soft); }
.form-section:last-child { border-bottom: none; }
.section-label { display: flex; align-items: center; gap: .6rem; font-size: .7rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: var(--ink-muted); margin-bottom: 1.4rem; }
.section-label::after { content: ''; flex: 1; height: 1px; background: var(--line); }
.section-label-dot { width: 6px; height: 6px; border-radius: 50%; background: var(--accent); flex-shrink: 0; }

/* Grid */
.grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; }
.grid-1 { display: grid; gap: 1.25rem; }

/* Field */
.field { display: flex; flex-direction: column; gap: .5rem; }
.field-label { display: flex; align-items: center; gap: .4rem; font-size: .8rem; font-weight: 600; color: var(--ink-soft); letter-spacing: .01em; }
.req { color: var(--danger); font-size: .85em; }

.field-input,
.field-textarea {
  width: 100%;
  border: 1.5px solid var(--line);
  border-radius: var(--r-sm);
  padding: .65rem .9rem;
  font-size: .9rem;
  font-family: var(--ff-body);
  color: var(--ink);
  background: var(--surface);
  outline: none;
  transition: border-color .18s, box-shadow .18s, background .18s;
  line-height: 1.5;
}
.field-input:focus, .field-textarea:focus {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px rgba(28,78,216,.1);
}
.field-input:hover:not(:focus):not([readonly]),
.field-textarea:hover:not(:focus) { border-color: #94a3b8; }

.field-textarea { resize: vertical; min-height: 100px; }

.field-input[readonly] {
  background: var(--lock-bg);
  color: var(--lock-text);
  border-color: var(--lock-bdr);
  border-style: dashed;
  cursor: not-allowed;
  font-family: var(--ff-mono);
  font-size: .85rem;
  letter-spacing: .02em;
}

.field.has-error .field-input,
.field.has-error .field-textarea { border-color: var(--danger); background: var(--danger-lt); }
.field.has-error .select2-container--default .select2-selection--single {
  border-color: var(--danger) !important;
  background: var(--danger-lt) !important;
}

.field-msg { font-size: .775rem; display: flex; align-items: center; gap: .3rem; }
.field-msg.error { color: var(--danger); }
.field-msg.hint  { color: var(--ink-muted); }

.lock-tag { display: inline-flex; align-items: center; gap: .25rem; font-size: .68rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--lock-text); background: var(--lock-bg); border: 1px solid var(--lock-bdr); border-radius: 4px; padding: .1rem .4rem; }

/* ── BS Date Display Badge ── */
.bs-display {
  display: flex;
  align-items: center;
  gap: .5rem;
  background: var(--bs-bg);
  border: 1px solid var(--bs-border);
  border-radius: var(--r-sm);
  padding: .5rem .85rem;
  font-family: var(--ff-nep);
  font-size: .88rem;
  font-weight: 500;
  color: var(--bs-text);
  min-height: 38px;
  transition: opacity .2s;
}
.bs-display .bs-icon {
  font-size: .9rem;
  flex-shrink: 0;
  color: var(--bs-icon);
}
.bs-display.empty {
  color: var(--ink-muted);
  font-family: var(--ff-body);
  font-size: .8rem;
  font-style: italic;
  font-weight: 400;
  opacity: .7;
}
.bs-label {
  font-size: .68rem;
  font-weight: 700;
  letter-spacing: .06em;
  text-transform: uppercase;
  color: var(--bs-icon);
  opacity: .8;
  flex-shrink: 0;
}

/* char counter */
.char-row { display: flex; justify-content: space-between; align-items: center; }
.char-count { font-family: var(--ff-mono); font-size: .72rem; color: var(--ink-muted); transition: color .2s; }
.char-count.warn { color: #d97706; }
.char-count.over { color: var(--danger); font-weight: 700; }

/* ── Select2 custom theme ─────────────────────────────────────────────────── */
.select2-container { width: 100% !important; }

.select2-container--default .select2-selection--single {
  height: auto !important;
  border: 1.5px solid var(--line) !important;
  border-radius: var(--r-sm) !important;
  padding: .65rem .9rem !important;
  background: var(--surface) !important;
  font-family: var(--ff-body) !important;
  font-size: .9rem !important;
  color: var(--ink) !important;
  transition: border-color .18s, box-shadow .18s !important;
  display: flex !important;
  align-items: center !important;
}
.select2-container--default.select2-container--open .select2-selection--single,
.select2-container--default.select2-container--focus .select2-selection--single {
  border-color: var(--accent) !important;
  box-shadow: 0 0 0 3px rgba(28,78,216,.1) !important;
  outline: none !important;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
  padding: 0 !important; line-height: 1.5 !important; color: var(--ink) !important; font-size: .9rem !important;
}
.select2-container--default .select2-selection--single .select2-selection__placeholder { color: var(--ink-muted) !important; }
.select2-container--default .select2-selection--single .select2-selection__arrow { height: 100% !important; top: 0 !important; right: .75rem !important; }
.select2-container--default .select2-selection--single .select2-selection__arrow b { border-color: var(--ink-muted) transparent transparent transparent !important; }

.select2-dropdown {
  border: 1.5px solid var(--accent) !important;
  border-radius: var(--r-sm) !important;
  box-shadow: var(--shadow-lg) !important;
  font-family: var(--ff-body) !important;
  overflow: hidden;
}
.select2-container--default .select2-search--dropdown .select2-search__field {
  border: 1.5px solid var(--line) !important;
  border-radius: var(--r-sm) !important;
  padding: .5rem .75rem !important;
  font-family: var(--ff-body) !important;
  font-size: .875rem !important;
  outline: none !important;
  margin: .5rem !important;
  width: calc(100% - 1rem) !important;
}
.select2-container--default .select2-search--dropdown .select2-search__field:focus {
  border-color: var(--accent) !important;
  box-shadow: 0 0 0 3px rgba(28,78,216,.1) !important;
}
.select2-results__option { padding: .55rem 1rem !important; transition: background .12s !important; }
.office-option-eng { font-size: .875rem; font-weight: 500; color: var(--ink-soft); line-height: 1.3; }
.office-option-nep { font-size: .78rem; color: var(--ink-muted); margin-top: .1rem; font-family: var(--ff-nep); }
.select2-container--default .select2-results__option--highlighted[aria-selected] { background: var(--accent-lt) !important; }
.select2-container--default .select2-results__option--highlighted[aria-selected] .office-option-eng { color: var(--accent-dk) !important; }
.select2-container--default .select2-results__option--highlighted[aria-selected] .office-option-nep { color: var(--accent) !important; }
.select2-container--default .select2-results__option[aria-selected=true] { background: #eff6ff !important; }
.select2-container--default .select2-results__option[aria-selected=true] .office-option-eng { color: var(--accent) !important; font-weight: 600 !important; }
.select2-search--dropdown { padding: 0 !important; }

/* Actions */
.form-actions { padding: 1.25rem 2rem; background: var(--line-soft); border-top: 1px solid var(--line); display: flex; align-items: center; justify-content: flex-end; gap: .75rem; }
.btn { display: inline-flex; align-items: center; gap: .45rem; border: none; border-radius: var(--r-sm); font-family: var(--ff-body); font-size: .875rem; font-weight: 600; cursor: pointer; text-decoration: none; padding: .65rem 1.4rem; transition: all .18s; white-space: nowrap; }
.btn-ghost { background: transparent; color: var(--ink-muted); border: 1.5px solid var(--line); }
.btn-ghost:hover { border-color: var(--ink-soft); color: var(--ink); background: var(--surface); }
.btn-primary { background: var(--accent); color: #fff; box-shadow: 0 1px 3px rgba(28,78,216,.35), 0 4px 12px rgba(28,78,216,.2); }
.btn-primary:hover { background: var(--accent-dk); box-shadow: 0 2px 6px rgba(28,78,216,.4), 0 6px 20px rgba(28,78,216,.25); transform: translateY(-1px); }
.btn-primary:active { transform: translateY(0); }
.btn-primary:disabled { opacity: .55; cursor: not-allowed; transform: none; box-shadow: none; }

@keyframes fadeUp { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }

@media (max-width: 620px) {
  .main { padding: 1.5rem 1rem 3rem; }
  .grid-2 { grid-template-columns: 1fr; }
  .form-section { padding: 1.25rem; }
  .form-actions { padding: 1rem 1.25rem; flex-direction: column-reverse; }
  .btn { width: 100%; justify-content: center; }
  .page-title { font-size: 1.6rem; }
  .page-title-row { flex-direction: column; }
}

/* ── Subject Autocomplete ── */
.suggest-list {
  position: absolute;
  top: 100%;
  left: 0; right: 0;
  background: var(--surface);
  border: 1.5px solid var(--accent);
  border-top: none;
  border-radius: 0 0 var(--r-sm) var(--r-sm);
  box-shadow: var(--shadow-lg);
  z-index: 999;
  max-height: 220px;
  overflow-y: auto;
  list-style: none;
  padding: .25rem 0;
  margin: 0;
}
.suggest-list li {
  padding: .55rem 1rem;
  font-size: .875rem;
  color: var(--ink-soft);
  cursor: pointer;
  line-height: 1.45;
  font-family: var(--ff-nep);
  transition: background .1s;
}
.suggest-list li:hover,
.suggest-list li.active {
  background: var(--accent-lt);
  color: var(--accent-dk);
}
.suggest-list li mark {
  background: none;
  color: var(--accent);
  font-weight: 700;
}


</style>
</head>
<body>

<!-- Nepali Date Picker JS -->
<script src="https://nepalidatepicker.sajanmaharjan.com.np/v5/nepali.datepicker/js/nepali.datepicker.v5.0.6.min.js" type="text/javascript"></script>

<?php require_once 'header.php'; ?>

<div class="page-wrapper">
<main class="main">
<div class="form-shell">

  <!-- Page header -->
  <div class="page-header">
    <nav class="breadcrumb">
      <a href="darta_view.php">Darta Register</a>
      <span class="breadcrumb-sep">›</span>
      <span>New Entry</span>
    </nav>
    <div class="page-title-row">
      <h1 class="page-title">New <em>Darta</em> Entry</h1>
      <div class="page-meta">📋 Darta No. auto-assigned</div>
    </div>
  </div>

  <?php if (!empty($errors['db'])): ?>
    <div class="alert-db">
      <span class="alert-db-icon">⚠️</span>
      <div><?= $errors['db'] ?></div>
    </div>
  <?php endif; ?>

  <div class="form-card">
    <form method="POST" action="" id="dartaForm" novalidate>

      <!-- SECTION: Dates -->
      <div class="form-section">
        <div class="section-label"><span class="section-label-dot"></span>Date Information</div>
        <div class="grid-2">

          <!-- Darta Miti (auto = today) -->
          <div class="field">
            <label class="field-label">दर्ता मिति  <span class="lock-tag">🔒 Auto Generate</span></label>
            <input class="field-input" type="date" name="DARTA_MITI" id="DARTA_MITI"
                   value="<?= $today ?>" readonly>
            <!-- BS equivalent shown below -->
            <div class="bs-display" id="dartaMitiBS">
              <span class="bs-icon">🗓</span>
              <span class="bs-label">BS</span>
              <span id="dartaMitiBSVal">—</span>
            </div>
            <span class="field-msg hint">Automatically set to today</span>
          </div>

          <!-- Patra Miti -->
          <div class="field <?= isset($errors['DARTA_PATRA_MITI']) ? 'has-error' : '' ?>">
            <label class="field-label" for="DARTA_PATRA_MITI">
              पत्र मिति  (AD) <span class="req">*</span>
            </label>
            <input class="field-input" type="date" id="DARTA_PATRA_MITI" name="DARTA_PATRA_MITI"
                   value="<?= htmlspecialchars($form['DARTA_PATRA_MITI']) ?>">
            <!-- BS equivalent shown below -->
            <div class="bs-display empty" id="patraMitiBS">
              <span class="bs-icon">🗓</span>
              <span class="bs-label">BS</span>
              <span id="patraMitiBSVal">Select a date</span>
            </div>
            <?php if (isset($errors['DARTA_PATRA_MITI'])): ?>
              <span class="field-msg error">⚠ <?= $errors['DARTA_PATRA_MITI'] ?></span>
            <?php else: ?>
              <span class="field-msg hint">Date on the received letter</span>
            <?php endif; ?>
          </div>

        </div>
      </div>

      <!-- SECTION: Letter Details -->
      <div class="form-section">
        <div class="section-label"><span class="section-label-dot"></span>Letter Details</div>

        <div class="grid-2" style="margin-bottom:1.25rem;">
		
		<!-- Sending Office -->
          <div class="field <?= isset($errors['OfficeList_id']) ? 'has-error' : '' ?>">
            <label class="field-label" for="OfficeList_id"> पठाउने अफिसको नाम <span class="req">*</span></label>
            <select id="OfficeList_id" name="OfficeList_id">
              <option value=""></option>
              <?php foreach ($officeList as $office): ?>
                <option value="<?= $office['OfficeList_id'] ?>"
                        data-eng="<?= htmlspecialchars($office['officeList_engName']) ?>"
                        data-nep="<?= htmlspecialchars($office['officeList_NepaliName']) ?>"
                  <?= $form['OfficeList_id'] == $office['OfficeList_id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($office['officeDisplayName']) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <?php if (isset($errors['OfficeList_id'])): ?>
              <span class="field-msg error">⚠ <?= $errors['OfficeList_id'] ?></span>
            <?php endif; ?>
          </div>
		  
		  

          <div class="field <?= isset($errors['DARTA_PATRA_SANKHYA']) ? 'has-error' : '' ?>">
            <label class="field-label" for="DARTA_PATRA_SANKHYA">पत्र संख्या <span class="req">*</span></label>
            <input class="field-input" type="text" id="DARTA_PATRA_SANKHYA" name="DARTA_PATRA_SANKHYA"
                   placeholder="e.g. SEBON/2081/001"
                   value="<?= htmlspecialchars($form['DARTA_PATRA_SANKHYA']) ?>"
                   maxlength="255" autocomplete="off">
            <?php if (isset($errors['DARTA_PATRA_SANKHYA'])): ?>
              <span class="field-msg error">⚠ <?= $errors['DARTA_PATRA_SANKHYA'] ?></span>
            <?php endif; ?>
          </div>

          

        </div>

       <!-- Subject -->
<div class="grid-1">
  <div class="field <?= isset($errors['darta_subject']) ? 'has-error' : '' ?>">
    <label class="field-label" for="darta_subject">विषय <span class="req">*</span></label>
    <div class="autocomplete-wrap" style="position:relative;">
      <textarea class="field-textarea" id="darta_subject" name="darta_subject"
                placeholder="Enter the subject of the received letter…"
                maxlength="500"
                autocomplete="off"><?= htmlspecialchars($form['darta_subject']) ?></textarea>
      <ul id="subjectSuggestions" class="suggest-list" style="display:none;"></ul>
    </div>
    <?php if (isset($errors['darta_subject'])): ?>
      <span class="field-msg error">⚠ <?= $errors['darta_subject'] ?></span>
    <?php endif; ?>
  </div>
</div>

      <!-- Actions -->
      <div class="form-actions">
        <a href="darta_view.php" class="btn btn-ghost">Cancel</a>
        <button type="submit" class="btn btn-primary" id="submitBtn">
          <span>💾</span> Save Darta Entry
        </button>
      </div>

    </form>
  </div>

</div>
</main>
</div>

<!-- jQuery + Select2 -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>

<script>
// ── AD → BS live conversion ───────────────────────────────────────────────────
function adToBSDisplay(adValue, valEl, wrapEl) {
  if (!adValue) {
    wrapEl.classList.add('empty');
    valEl.textContent = 'Select a date';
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

  // ── Darta Miti (readonly = today, convert once on load) ───────────────────
  var dartaMitiInput  = document.getElementById('DARTA_MITI');
  var dartaMitiBSWrap = document.getElementById('dartaMitiBS');
  var dartaMitiBSVal  = document.getElementById('dartaMitiBSVal');
  adToBSDisplay(dartaMitiInput.value, dartaMitiBSVal, dartaMitiBSWrap);

  // ── Patra Miti (user picks, update live) ──────────────────────────────────
  var patraMitiInput  = document.getElementById('DARTA_PATRA_MITI');
  var patraMitiBSWrap = document.getElementById('patraMitiBS');
  var patraMitiBSVal  = document.getElementById('patraMitiBSVal');

  // Convert pre-filled value on load (e.g. after POST validation fail)
  adToBSDisplay(patraMitiInput.value, patraMitiBSVal, patraMitiBSWrap);

  patraMitiInput.addEventListener('change', function () {
    adToBSDisplay(this.value, patraMitiBSVal, patraMitiBSWrap);
  });
  // Also handle input event for browsers that fire it before change
  patraMitiInput.addEventListener('input', function () {
    adToBSDisplay(this.value, patraMitiBSVal, patraMitiBSWrap);
  });

});

$(function () {

  // ── Custom office option renderer ────────────────────────────────────────
  function formatOffice(option) {
    if (!option.id) {
      return $('<span style="color:var(--ink-muted)">— Search by English or Nepali name —</span>');
    }
    var eng = $(option.element).data('eng') || option.text;
    var nep = $(option.element).data('nep') || '';
    var $el = $(
      '<div>' +
        '<div class="office-option-eng">' + $('<span>').text(eng).html() + '</div>' +
        (nep ? '<div class="office-option-nep">' + $('<span>').text(nep).html() + '</div>' : '') +
      '</div>'
    );
    return $el;
  }
  function formatOfficeSelected(option) {
    if (!option.id) return option.text;
    return $(option.element).data('eng') || option.text;
  }

  // ── Select2 init ─────────────────────────────────────────────────────────
  $('#OfficeList_id').select2({
    placeholder: '— Search by English or Nepali name —',
    allowClear: true,
    width: '100%',
    dropdownAutoWidth: false,
    templateResult:    formatOffice,
    templateSelection: formatOfficeSelected,
    matcher: function(params, data) {
      if (!params.term || params.term.trim() === '') return data;
      var term = params.term.trim().toLowerCase();
      var eng  = ($(data.element).data('eng') || '').toLowerCase();
      var nep  = ($(data.element).data('nep') || '').toLowerCase();
      return (eng.indexOf(term) > -1 || nep.indexOf(term) > -1) ? data : null;
    }
  });

  // ── Char counter ─────────────────────────────────────────────────────────
  const $ta      = $('#darta_subject');
  const $counter = $('#charCount');
  function updateCount() {
    var len = $ta.val().length;
    $counter.text(len + ' / 500').removeClass('warn over');
    if (len >= 500)      $counter.addClass('over');
    else if (len > 450)  $counter.addClass('warn');
  }
  $ta.on('input', updateCount);
  updateCount();

  // ── Prevent double submit ────────────────────────────────────────────────
  $('#dartaForm').on('submit', function () {
    $('#submitBtn').prop('disabled', true).html('<span>⏳</span> Saving…');
  });

});
</script>

<!-- jQuery + Select2 -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>

<script>
// ── AD → BS live conversion ───────────────────────────────────────────────────
function adToBSDisplay(adValue, valEl, wrapEl) {
  if (!adValue) {
    wrapEl.classList.add('empty');
    valEl.textContent = 'Select a date';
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
  var dartaMitiInput  = document.getElementById('DARTA_MITI');
  var dartaMitiBSWrap = document.getElementById('dartaMitiBS');
  var dartaMitiBSVal  = document.getElementById('dartaMitiBSVal');
  adToBSDisplay(dartaMitiInput.value, dartaMitiBSVal, dartaMitiBSWrap);

  var patraMitiInput  = document.getElementById('DARTA_PATRA_MITI');
  var patraMitiBSWrap = document.getElementById('patraMitiBS');
  var patraMitiBSVal  = document.getElementById('patraMitiBSVal');
  adToBSDisplay(patraMitiInput.value, patraMitiBSVal, patraMitiBSWrap);

  patraMitiInput.addEventListener('change', function () { adToBSDisplay(this.value, patraMitiBSVal, patraMitiBSWrap); });
  patraMitiInput.addEventListener('input',  function () { adToBSDisplay(this.value, patraMitiBSVal, patraMitiBSWrap); });
});

$(function () {

  // ── Custom office option renderer ────────────────────────────────────────
  function formatOffice(option) {
    if (!option.id) return $('<span style="color:var(--ink-muted)">— Search by English or Nepali name —</span>');
    var eng = $(option.element).data('eng') || option.text;
    var nep = $(option.element).data('nep') || '';
    return $(
      '<div>' +
        '<div class="office-option-eng">' + $('<span>').text(eng).html() + '</div>' +
        (nep ? '<div class="office-option-nep">' + $('<span>').text(nep).html() + '</div>' : '') +
      '</div>'
    );
  }
  function formatOfficeSelected(option) {
    if (!option.id) return option.text;
    return $(option.element).data('eng') || option.text;
  }

  $('#OfficeList_id').select2({
    placeholder: '— Search by English or Nepali name —',
    allowClear: true,
    width: '100%',
    dropdownAutoWidth: false,
    templateResult:    formatOffice,
    templateSelection: formatOfficeSelected,
    matcher: function(params, data) {
      if (!params.term || params.term.trim() === '') return data;
      var term = params.term.trim().toLowerCase();
      var eng  = ($(data.element).data('eng') || '').toLowerCase();
      var nep  = ($(data.element).data('nep') || '').toLowerCase();
      return (eng.indexOf(term) > -1 || nep.indexOf(term) > -1) ? data : null;
    }
  });

  // ── Subject autocomplete ─────────────────────────────────────────────────
  var $ta   = $('#darta_subject');
  var $list = $('#subjectSuggestions');
  var activeIdx = -1;
  var debounceTimer;

  function highlight(text, term) {
    if (!term) return $('<span>').text(text).html();
    var re  = new RegExp('(' + term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi');
    return $('<span>').text(text).html().replace(re, '<mark>$1</mark>');
  }

  function showSuggestions(items, term) {
    $list.empty();
    if (!items.length) { $list.hide(); return; }
    $.each(items, function(i, subject) {
      $('<li>').html(highlight(subject, term)).on('mousedown', function(e) {
        e.preventDefault(); // keep textarea focus
        $ta.val(subject);
        $list.hide();
        activeIdx = -1;
      }).appendTo($list);
    });
    $list.show();
    activeIdx = -1;
  }

  $ta.on('input', function () {
    clearTimeout(debounceTimer);
    var q = $(this).val();
    // Get text from current cursor line or last line for context
    var term = q.trim();
    if (term.length < 1) { $list.hide(); return; }
    debounceTimer = setTimeout(function () {
      $.getJSON('subject_suggest.php', { q: term }, function(data) {
        showSuggestions(data, term);
      });
    }, 220);
  });

  // Keyboard navigation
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

  // Close on outside click
  $(document).on('mousedown', function (e) {
    if (!$(e.target).closest('.autocomplete-wrap').length) {
      $list.hide();
      activeIdx = -1;
    }
  });

  // ── Prevent double submit ────────────────────────────────────────────────
  $('#dartaForm').on('submit', function () {
    $list.hide();
    $('#submitBtn').prop('disabled', true).html('<span>⏳</span> Saving…');
  });

});
</script>


</body>
</html>
<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

include 'db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$query = "SELECT DARTA_NUMBER, CONVERT(varchar, DARTA_MITI, 23) AS DARTA_MITI_STR 
          FROM dbo.Darta_SEBON WHERE Darta_SEBON_ID = ?";
$params = [$id];
$result = sqlsrv_query($conn, $query, $params);
if ($result === false) {
    die("Query failed: " . print_r(sqlsrv_errors(), true));
}
$row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);
if (!$row) {
    die('Record not found.');
}
$formatted_date = !empty($row['DARTA_MITI_STR']) ? trim($row['DARTA_MITI_STR']) : '';
?>
<!DOCTYPE html>
<html lang="ne">
<head>
<meta charset="UTF-8">
<title>Print — Darta Label</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;700&display=swap" rel="stylesheet">
<link href="https://nepalidatepicker.sajanmaharjan.com.np/v5/nepali.datepicker/css/nepali.datepicker.v5.0.6.min.css"
      rel="stylesheet" type="text/css"/>

<style>
* {
    font-family: 'Kalimati', 'Noto Sans Devanagari', sans-serif !important;
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

/* ══════════════════════════════════════
   SCREEN — preview both labels stacked
══════════════════════════════════════ */
body {
    background: #d1d5db;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 100vh;
    padding: 2rem 1rem;
    gap: 0;
}

.screen-wrap {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 20px;
}

.copy-tag {
    font-size: 11px;
    color: #6b7280;
    margin-bottom: 5px;
    text-align: center;
    font-family: sans-serif !important;
    letter-spacing: .4px;
}

/* Screen label preview — proportional to 2.5in × 1.5in */
.label-box {
    width: 380px;
    height: 228px;
    border: 2px solid #374151;
    background: #fff;
    border-radius: 5px;
    box-shadow: 0 4px 20px rgba(0,0,0,.2);
    position: relative;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
}

.label-box::before {
    content: "";
    position: absolute;
    inset: 0;
    background-image: url('sebon_logo.png');
    background-repeat: no-repeat;
    background-position: center;
    background-size: 66%;
    opacity: 0.50;
    pointer-events: none;
    z-index: 0;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

.content {
    position: relative;
    z-index: 1;
    width: 100%;
    padding: 16px 24px;
    text-align: center;
}

.title {
    font-size: 30px;
    font-weight: 700;
    color: #0f2044;
    margin-top: 10px;
    margin-bottom: 8px;
    line-height: 1.4;
    white-space: nowrap;
}

.divider {
    border: none;
    border-top: 1.5px solid #c8922a;
    margin: 0 auto 10px;
    width: 50%;
}

.row {
    text-align: left;
    font-size: 24px;
    margin: 6px 0;
    color: #1c1c2e;
    white-space: nowrap;
}

.dotted {
    border-bottom: 1.5px dotted #374151;
    display: inline-block;
    min-width: 110px;
    margin-left: 6px;
    vertical-align: bottom;
    padding-bottom: 1px;
    font-weight: 700;
    color: #0f2044;
}

/* screen preview for the blank फाइल नं. fill-in line */
.file-no-dotted {
    border-bottom: 1.5px dotted #374151;
    display: inline-block;
    width: 140px;
    margin-left: 6px;
    vertical-align: bottom;
}

/* Print button */
.print-btn-wrap {
    margin-top: 24px;
    display: flex;
    gap: 12px;
    align-items: center;
}

.btn-print {
    background: #0f2044;
    color: #fff;
    border: none;
    padding: .65rem 2.2rem;
    border-radius: 8px;
    font-size: 1rem;
    font-weight: 700;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: .5rem;
    transition: background .2s, transform .15s;
    box-shadow: 0 3px 12px rgba(15,32,68,.3);
}
.btn-print:hover {
    background: #1a3460;
    transform: translateY(-1px);
}

/* ══════════════════════════════════════
   PRINT — thermal label printer
   • @page size = exact label size (2.5in × 1.5in)
   • margin: 0 — matches driver's Die-Cut Labels stock size
   • watermark removed for print
   • font sizes are dynamically fit by JS (fitLabelText) —
     the values below are just the STARTING/MAX sizes
══════════════════════════════════════ */
@media print {
    @page {
        size: 2.5in 1.5in;
        margin: 0;
    }
    * {
        box-sizing: border-box !important;
    }
    html, body {
        width: 2.5in;
        height: 1.5in;
        background: none !important;
        display: block !important;
        padding: 0 !important;
        margin: 0 !important;
        min-height: unset !important;
    }
    .copy-tag,
    .print-btn-wrap {
        display: none !important;
    }

    /* outer wrapper: full page, used to CENTER the box */
    .label-outer {
        width: 2.5in;
        height: 1.5in;
        overflow: hidden;
        margin: 0 !important;
        padding: 0 !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
    }

    /* page break logic: label 1 → new page → label 2 */
    .screen-wrap > div:first-child .label-outer {
        page-break-after: always;
    }
    .screen-wrap > div:last-child .label-outer {
        page-break-after: avoid;
    }

    /* visible box: reduced ~5% from previous size, thicker border for
       visibility on 203dpi thermal print (thin lines drop out).
       margin-top nudges the box slightly down within the label area. */
    .label-box {
        width: 2.28in !important;
        height: 1.46in !important;
        border: 0.6mm solid #000 !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        margin: 1.5mm auto 0 auto !important;
        padding: 0 !important;
        overflow: hidden !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
    }

    /* watermark removed in print */
    .label-box::before {
        display: none !important;
    }

    .content {
        padding: 1mm 1.5mm !important;
        width: 100% !important;
        text-align: center !important;
    }

    /* starting/max sizes — JS shrinks these only if text would wrap.
       Colors forced to pure black + bolder weight: navy/charcoal tones
       dither to light gray on 203dpi thermal print and look blurry. */
    .title {
        font-size: 15pt !important;
        font-weight: 800 !important;
        color: #000 !important;
        margin-top: 4mm !important;
        margin-bottom: 1mm !important;
        line-height: 1.3 !important;
        white-space: nowrap !important;
        letter-spacing: -0.2pt !important;
    }
    .divider {
        margin-bottom: 1mm !important;
        border-top-width: 0.4mm !important;
        border-top-color: #000 !important;
    }
    .row {
        font-size: 11pt !important;
        font-weight: 600 !important;
        color: #000 !important;
        margin: 1.8mm 0 !important;
        line-height: 1.4 !important;
        white-space: nowrap !important;
    }
    .dotted {
        min-width: 0 !important;
        width: auto !important;
        font-size: 11pt !important;
        font-weight: 800 !important;
        color: #000 !important;
        border-bottom-width: 0.4mm !important;
        border-bottom-color: #000 !important;
        margin-left: 0.8mm !important;
        padding-bottom: 0.2mm !important;
        white-space: nowrap !important;
    }
    .file-no-dotted {
        display: inline-block !important;
        width: 0.9in !important;
        border-bottom: 0.4mm dotted #000 !important;
        margin-left: 0.8mm !important;
        vertical-align: bottom !important;
    }
}
</style>
</head>
<body>

<div class="screen-wrap">

    <!-- Label 1 -->
    <div>
        <div class="copy-tag">📋 प्रति १ — Copy 1</div>
        <div class="label-outer">
            <div class="label-box">
                <div class="content">
                    <div class="title">नेपाल धितोपत्र बोर्ड</div>

                    <div class="row">
                        दर्ता नं. :
                        <span class="dotted"><?= htmlspecialchars($row['DARTA_NUMBER']) ?></span>
                    </div>
                    <div class="row">
                        मिति &nbsp;&nbsp;:
                        <span class="dotted ad-date"
                              data-ad-date="<?= htmlspecialchars($formatted_date) ?>">
                            &nbsp;
                        </span>
                    </div>
                    <div class="row">
                        फाइल नं. :
                        <span class="file-no-dotted">&nbsp;</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Label 2 -->
    <div>
        <div class="copy-tag">📋 प्रति २ — Copy 2</div>
        <div class="label-outer">
            <div class="label-box">
                <div class="content">
                    <div class="title">नेपाल धितोपत्र बोर्ड</div>

                    <div class="row">
                        दर्ता नं. :
                        <span class="dotted"><?= htmlspecialchars($row['DARTA_NUMBER']) ?></span>
                    </div>
                    <div class="row">
                        मिति &nbsp;&nbsp;:
                        <span class="dotted ad-date"
                              data-ad-date="<?= htmlspecialchars($formatted_date) ?>">
                            &nbsp;
                        </span>
                    </div>
                    <div class="row">
                        फाइल नं. :
                        <span class="file-no-dotted">&nbsp;</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Print Button -->
<div class="print-btn-wrap">
    <button class="btn-print" onclick="window.print()">
        🖨️ &nbsp;Print &nbsp;(२ प्रति)
    </button>
</div>

<script src="https://nepalidatepicker.sajanmaharjan.com.np/v5/nepali.datepicker/js/nepali.datepicker.v5.0.6.min.js"
        type="text/javascript"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll(".ad-date").forEach(function (cell) {
        var adDateStr = (cell.getAttribute("data-ad-date") || "").trim();
        if (!adDateStr) { cell.textContent = "मिति छैन"; return; }
        try {
            cell.textContent = NepaliFunctions.AD2BS(adDateStr, "YYYY-MM-DD");
        } catch (e) {
            console.error("AD2BS failed:", adDateStr, e);
            cell.textContent = "मिति अमान्य";
        }
        // re-fit fonts now that the date text has been filled in
        fitLabelText();
    });
});

/* Dynamic font-fit: shrinks .title / .row text only as much as needed
   to keep each line from wrapping or overflowing the label box. */
function fitLabelText() {
    document.querySelectorAll('.label-box').forEach(function (box) {
        box.querySelectorAll('.title, .row').forEach(function (el) {
            var isTitle = el.classList.contains('title');
            var maxSize = isTitle ? 15 : 11;   // pt — matches CSS starting size
            var minSize = isTitle ? 8 : 6;      // pt — floor, won't shrink past this
            var size = maxSize;
            var dotted = el.querySelector('.dotted');

            el.style.setProperty('white-space', 'nowrap', 'important');
            el.style.setProperty('font-size', size + 'pt', 'important');
            if (dotted) dotted.style.setProperty('font-size', size + 'pt', 'important');

            while (el.scrollWidth > el.clientWidth && size > minSize) {
                size -= 0.5;
                el.style.setProperty('font-size', size + 'pt', 'important');
                if (dotted) dotted.style.setProperty('font-size', size + 'pt', 'important');
            }
        });
    });
}

window.addEventListener('load', fitLabelText);
window.addEventListener('beforeprint', fitLabelText);
</script>
</body>
</html>
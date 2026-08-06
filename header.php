<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['DC_SYSTEM']['loggedin']) || $_SESSION['DC_SYSTEM']['loggedin'] !== true) {
    header("Location: index.php");
    exit();
}
$username = htmlspecialchars($_SESSION['DC_SYSTEM']['username'] ?? 'User');
$_SESSION['user_id']   = $_SESSION['DC_SYSTEM']['user_id']  ?? '';
$_SESSION['user_name'] = $_SESSION['DC_SYSTEM']['username'] ?? '';

// Auto-highlight active nav link
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Darta &amp; Chalani System</title>
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }

body {
    font-family: Arial, sans-serif;
    background: #f4f4f4;
    padding-top: 105px;
}

/* ════════════════════════════
   TOP HEADER
════════════════════════════ */
.dc-header {
    position: fixed;
    top: 0; left: 0; right: 0;
    z-index: 1000;
    background: #ffffff;
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 28px;
    border-bottom: 3px solid #0f2744;
    box-shadow: 0 2px 8px rgba(0,0,0,0.10);
}

.dc-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
}
.dc-brand img {
    height: 40px;
    width: auto;
}
.dc-brand-text {
    display: flex;
    flex-direction: column;
    line-height: 1.2;
}
.dc-brand-text .main-title {
    font-size: 15px;
    font-weight: 700;
    color: #0f2744;
    letter-spacing: 0.3px;
}
.dc-brand-text .sub-title {
    font-size: 11px;
    color: #64748b;
    font-weight: 400;
}

.dc-header-right {
    display: flex;
    align-items: center;
    gap: 20px;
    flex-shrink: 0;
}

.dc-welcome {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    color: #475569;
    white-space: nowrap;
}
.dc-welcome .avatar {
    width: 32px; height: 32px;
    border-radius: 50%;
    background: #0f2744;
    color: #fff;
    display: flex; align-items: center; justify-content: center;
    font-size: 13px; font-weight: 700;
    flex-shrink: 0;
}
.dc-welcome .uname {
    font-weight: 700;
    color: #0f2744;
}

.dc-logout-btn {
    display: flex;
    align-items: center;
    gap: 6px;
    background: #dc2626;
    color: #fff;
    padding: 7px 16px;
    border: none;
    cursor: pointer;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    transition: background 0.2s, transform 0.1s;
    white-space: nowrap;
}
.dc-logout-btn:hover { background: #b91c1c; transform: translateY(-1px); }
.dc-logout-btn:active { transform: translateY(0); }

/* ════════════════════════════
   NAVBAR
════════════════════════════ */
.dc-navbar {
    position: fixed;
    top: 60px; left: 0; right: 0;
    z-index: 999;
    background: #0f2744;
    height: 45px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0;
    box-shadow: 0 3px 6px rgba(0,0,0,0.20);
}

/* Regular nav links */
.dc-navbar > a {
    color: #94a3b8;
    padding: 0 18px;
    text-decoration: none;
    font-size: 12.5px;
    font-weight: 600;
    letter-spacing: 0.5px;
    height: 45px;
    display: flex;
    align-items: center;
    white-space: nowrap;
    border-bottom: 3px solid transparent;
    transition: color 0.2s, background 0.2s, border-color 0.2s;
}
.dc-navbar > a:hover,
.dc-navbar > a.active {
    color: #ffffff;
    background: rgba(255,255,255,0.07);
    border-bottom-color: #3b82f6;
}

/* ════════════════════════════
   DROPDOWN (REPORT)
════════════════════════════ */
.dc-dropdown {
    position: relative;
    height: 45px;
    display: flex;
    align-items: center;
}

/* The trigger button — styled exactly like nav links */
.dc-dropdown-trigger {
    color: #94a3b8;
    padding: 0 18px;
    font-size: 12.5px;
    font-weight: 600;
    letter-spacing: 0.5px;
    height: 45px;
    display: flex;
    align-items: center;
    gap: 5px;
    white-space: nowrap;
    border-bottom: 3px solid transparent;
    cursor: pointer;
    user-select: none;
    transition: color 0.2s, background 0.2s, border-color 0.2s;
    /* NO background, NO black override */
    background: transparent;
    border-top: none;
    border-left: none;
    border-right: none;
    outline: none;
    text-decoration: none;
}
.dc-dropdown-trigger:hover,
.dc-dropdown:hover .dc-dropdown-trigger {
    color: #ffffff;
    background: rgba(255,255,255,0.07);
    border-bottom-color: #3b82f6;
}

/* Arrow icon */
.dc-dropdown-trigger .arrow {
    font-size: 9px;
    transition: transform 0.2s;
    display: inline-block;
}
.dc-dropdown:hover .dc-dropdown-trigger .arrow {
    transform: rotate(180deg);
}

/* Dropdown panel */
.dc-dropdown-menu {
    display: none;
    position: absolute;
    top: 45px;
    left: 0;
    min-width: 180px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-top: 3px solid #3b82f6;
    border-radius: 0 0 8px 8px;
    box-shadow: 0 8px 24px rgba(0,0,0,0.15);
    z-index: 2000;
    overflow: hidden;
}
.dc-dropdown:hover .dc-dropdown-menu {
    display: block;
}

/* Dropdown items */
.dc-dropdown-menu a {
    display: block;
    padding: 10px 16px;
    font-size: 13px;
    font-weight: 500;
    color: #1e293b !important;          /* force visible text */
    background: #ffffff !important;     /* force white bg */
    text-decoration: none;
    border-bottom: 1px solid #f1f5f9;
    transition: background 0.15s, color 0.15s;
    white-space: nowrap;
}
.dc-dropdown-menu a:last-child { border-bottom: none; }
.dc-dropdown-menu a:hover {
    background: #f0f7ff !important;
    color: #2563eb !important;
    padding-left: 20px;
}
</style>
</head>
<body>

<!-- ════════════════════════════
     FIXED TOP HEADER
════════════════════════════ -->
<div class="dc-header">

    <a href="dashboard.php" class="dc-brand">
        <img src="sebon_logo.png" alt="SEBON Logo">
        <div class="dc-brand-text">
            <span class="main-title">DARTA &amp; CHALANI SYSTEM</span>
            <span class="sub-title">Securities Board of Nepal (SEBON)</span>
        </div>
    </a>

    <div class="dc-header-right">
        <div class="dc-welcome">
            <div class="avatar"><?php echo strtoupper(substr($username, 0, 1)); ?></div>
            <span>Welcome :<span class="uname"><?php echo $username; ?></span></span>
        </div>
        <form method="POST" action="logout.php" style="margin:0;">
            <button class="dc-logout-btn" type="submit">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                    <polyline points="16 17 21 12 16 7"/>
                    <line x1="21" y1="12" x2="9" y2="12"/>
                </svg>
                Logout
            </button>
        </form>
    </div>

</div>

<!-- ════════════════════════════
     FIXED NAVBAR
════════════════════════════ -->
<div class="dc-navbar">

    <a href="dashboard.php"   class="<?php echo $currentPage==='dashboard.php'   ? 'active':''; ?>">DASHBOARD</a>
    <a href="darta_view.php"  class="<?php echo $currentPage==='darta_view.php'  ? 'active':''; ?>">दर्ता MODULE</a>
	<a href="officeLIst.php"  class="<?php echo $currentPage==='officeLIst.php'  ? 'active':''; ?>">OFFICE LIST</a>
    <a href="CHALANI_MAIN.php"class="<?php echo $currentPage==='CHALANI_MAIN.php'? 'active':''; ?>">चलानी MODULE</a>
    
    <a href="fiscal_year.php" class="<?php echo $currentPage==='fiscal_year.php' ? 'active':''; ?>">FY MASTER</a>

    <!-- REPORT dropdown -->
    <div class="dc-dropdown">
        <span class="dc-dropdown-trigger">
            REPORT <span class="arrow">▼</span>
        </span>
        <div class="dc-dropdown-menu">
            <a href="darta_report.php">📋 Darta Report</a>
            <a href="chalani_report.php">📋 Chalani Report</a>
        </div>
    </div>

</div>

</body>
</html>
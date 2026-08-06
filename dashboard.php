<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (
    !isset($_SESSION['DC_SYSTEM']['loggedin']) ||
    $_SESSION['DC_SYSTEM']['loggedin'] !== true
) {
    header('Location: index.php');
    exit();
}

$username = $_SESSION['DC_SYSTEM']['username'];
include 'db.php';
include 'header.php';

// Generate last 7 days date range (using Nepali-friendly SQL Server format)
$labels = [];
$dartaCounts = [];
$chalaniCounts = [];

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $labels[] = date('D, d M', strtotime("-$i days")); // e.g. Mon, 28 Apr

    // Count Darta for this date
    $dartaQuery = "SELECT COUNT(*) AS cnt 
                   FROM [Darta_Chalani_Centralise_System].[dbo].[Darta_SEBON] 
                   WHERE CAST(createon AS DATE) = '$date'";
    $dartaResult = sqlsrv_query($conn, $dartaQuery);
    $dartaRow = sqlsrv_fetch_array($dartaResult, SQLSRV_FETCH_ASSOC);
    $dartaCounts[] = $dartaRow ? (int)$dartaRow['cnt'] : 0;

    // Count Chalani for this date
    $chalaniQuery = "SELECT COUNT(*) AS cnt 
                     FROM [Darta_Chalani_Centralise_System].[dbo].[Chalani_SEBON] 
                     WHERE CAST(chalani_requested_datetime AS DATE) = '$date'";
    $chalaniResult = sqlsrv_query($conn, $chalaniQuery);
    $chalaniRow = sqlsrv_fetch_array($chalaniResult, SQLSRV_FETCH_ASSOC);
    $chalaniCounts[] = $chalaniRow ? (int)$chalaniRow['cnt'] : 0;
}

$labelsJson    = json_encode($labels);
$dartaJson     = json_encode($dartaCounts);
$chalaniJson   = json_encode($chalaniCounts);

$totalDarta    = array_sum($dartaCounts);
$totalChalani  = array_sum($chalaniCounts);
?>

<style>
  .dashboard-wrapper {
    padding: 30px 20px;
  }
  .welcome-card {
    border-radius: 12px;
    background: linear-gradient(135deg, #1a73e8 0%, #0d47a1 100%);
    color: white;
    padding: 24px 32px;
    margin-bottom: 28px;
    box-shadow: 0 4px 18px rgba(26,115,232,0.18);
    display: flex;
    align-items: center;
    justify-content: space-between;
  }
  .welcome-card h4 {
    margin: 0;
    font-size: 1.35rem;
    font-weight: 600;
  }
  .welcome-card span {
    font-size: 0.92rem;
    opacity: 0.85;
  }
  .stat-card {
    border-radius: 12px;
    padding: 22px 26px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.08);
    display: flex;
    align-items: center;
    gap: 18px;
    background: #fff;
    margin-bottom: 24px;
  }
  .stat-icon {
    width: 52px;
    height: 52px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    flex-shrink: 0;
  }
  .stat-icon.darta  { background: #e3f0ff; color: #1a73e8; }
  .stat-icon.chalani{ background: #e6f9f0; color: #1db954; }
  .stat-info h2  { margin: 0; font-size: 2rem; font-weight: 700; }
  .stat-info p   { margin: 0; font-size: 0.88rem; color: #666; }
  .stat-info.darta  h2 { color: #1a73e8; }
  .stat-info.chalani h2 { color: #1db954; }

  .chart-card {
    background: #fff;
    border-radius: 12px;
    padding: 28px 28px 20px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.08);
  }
  .chart-card .chart-title {
    font-size: 1.05rem;
    font-weight: 600;
    color: #333;
    margin-bottom: 4px;
  }
  .chart-card .chart-subtitle {
    font-size: 0.83rem;
    color: #999;
    margin-bottom: 20px;
  }
  .legend-dot {
    display: inline-block;
    width: 11px; height: 11px;
    border-radius: 50%;
    margin-right: 5px;
    vertical-align: middle;
  }
  .legend-item {
    font-size: 0.85rem;
    color: #555;
    margin-right: 18px;
  }
</style>

<div class="dashboard-wrapper">

  <!-- Welcome Banner -->
  <div class="welcome-card">
    <div>
      <h4>👋 Welcome : <?php echo htmlspecialchars($username); ?>!</h4>
      
    </div>
    <div style="text-align:right;">
      <span style="font-size:0.85rem; opacity:0.8;">
        <?php echo date('l, d F Y'); ?>
      </span>
    </div>
  </div>

  

  <!-- Line Chart -->
  <div class="chart-card">
    <div class="d-flex justify-content-between align-items-start flex-wrap">
      <div>
        <div class="chart-title">Line Chart of Darta Vs Chalani of last 7 days</div>
        
      </div>
      <div style="padding-top:4px;">
        <span class="legend-item">
          <span class="legend-dot" style="background:#1a73e8;"></span>Darta
        </span>
        <span class="legend-item">
          <span class="legend-dot" style="background:#1db954;"></span>Chalani
        </span>
      </div>
    </div>
    <canvas id="dartaChalaniChart" style="max-height:340px;"></canvas>
  </div>

</div>


<!-- Stat Cards -->
<div class="d-flex gap-3 mb-2">

  <div class="stat-card flex-fill">
    <div class="stat-icon darta">📥</div>
    <div class="stat-info darta">
      <h2><?php echo $totalDarta; ?></h2>
      <p>Total Darta &mdash; Last 7 Days</p>
    </div>
  </div>

  <div class="stat-card flex-fill">
    <div class="stat-icon chalani">📤</div>
    <div class="stat-info chalani">
      <h2><?php echo $totalChalani; ?></h2>
      <p>Total Chalani &mdash; Last 7 Days</p>
    </div>
  </div>

</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
<script>
  const labels   = <?php echo $labelsJson; ?>;
  const darta    = <?php echo $dartaJson; ?>;
  const chalani  = <?php echo $chalaniJson; ?>;

  const ctx = document.getElementById('dartaChalaniChart').getContext('2d');

  new Chart(ctx, {
    type: 'line',
    data: {
      labels: labels,
      datasets: [
        {
          label: 'Darta',
          data: darta,
          borderColor: '#1a73e8',
          backgroundColor: 'rgba(26,115,232,0.08)',
          borderWidth: 2.5,
          pointBackgroundColor: '#1a73e8',
          pointRadius: 5,
          pointHoverRadius: 7,
          tension: 0.4,
          fill: true,
        },
        {
          label: 'Chalani',
          data: chalani,
          borderColor: '#1db954',
          backgroundColor: 'rgba(29,185,84,0.08)',
          borderWidth: 2.5,
          pointBackgroundColor: '#1db954',
          pointRadius: 5,
          pointHoverRadius: 7,
          tension: 0.4,
          fill: true,
        }
      ]
    },
    options: {
      responsive: true,
      interaction: {
        mode: 'index',
        intersect: false,
      },
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#fff',
          borderColor: '#e0e0e0',
          borderWidth: 1,
          titleColor: '#333',
          bodyColor: '#555',
          padding: 12,
          callbacks: {
            label: ctx => ` ${ctx.dataset.label}: ${ctx.parsed.y} records`
          }
        }
      },
      scales: {
        x: {
          grid: { color: 'rgba(0,0,0,0.04)' },
          ticks: { color: '#777', font: { size: 12 } }
        },
        y: {
          beginAtZero: true,
          grid: { color: 'rgba(0,0,0,0.06)' },
          ticks: {
            color: '#777',
            font: { size: 12 },
            stepSize: 1,
            precision: 0
          }
        }
      }
    }
  });
</script>
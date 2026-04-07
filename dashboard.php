<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: public-dashboard.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "smart_ala");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$valid_filters = ['1', '3', '6', '12'];
$filter = isset($_GET['filter']) && in_array($_GET['filter'], $valid_filters) ? $_GET['filter'] : '6';

$sql = "SELECT DATE_FORMAT(meter_reading_date, '%Y-%m') AS month, 
               SUM(usage_kwh) AS total_usage, 
               SUM(total_bill) AS total_bill
        FROM energy_usage 
        GROUP BY month 
        ORDER BY month DESC 
        LIMIT ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $filter);
$stmt->execute();
$result = $stmt->get_result();

$months = [];
$usages = [];
$bills = [];

while ($row = $result->fetch_assoc()) {
    array_unshift($months, strtoupper(date('M-y', strtotime($row['month']))));
    array_unshift($usages, (float)$row['total_usage']);
    array_unshift($bills, (float)$row['total_bill']);
}
$stmt->close();

$total_usage = array_sum($usages);
$total_bill = array_sum($bills);
$avg_cost_per_kwh = $total_usage > 0 ? $total_bill / $total_usage : 0;
$peak_usage = max($usages);
$peak_usage_month = $months[array_search($peak_usage, $usages)] ?? '-';
$low_usage = min($usages);
$low_usage_month = $months[array_search($low_usage, $usages)] ?? '-';
$avg_usage = count($usages) > 0 ? $total_usage / count($usages) : 0;
$avg_bill = count($bills) > 0 ? $total_bill / count($bills) : 0;

// Year-over-year comparison
$prevYearUsage = 0;
$prevYearBill = 0;
$yearAgo = date('Y-m', strtotime('-1 year'));
$stmt = $conn->prepare("SELECT SUM(usage_kwh), SUM(total_bill) FROM energy_usage WHERE DATE_FORMAT(meter_reading_date, '%Y-%m') = ?");
$stmt->bind_param("s", $yearAgo);
$stmt->execute();
$stmt->bind_result($prevYearUsage, $prevYearBill);
$stmt->fetch();
$stmt->close();
$usage_diff = $prevYearUsage > 0 ? (($total_usage - $prevYearUsage) / $prevYearUsage) * 100 : 0;
$bill_diff = $prevYearBill > 0 ? (($total_bill - $prevYearBill) / $prevYearBill) * 100 : 0;

// Ramadan highlight
$ramadan_months = ['2024-03', '2024-04', '2025-03', '2025-04'];
$ramadan_highlight = [];
foreach ($months as $i => $month) {
    if (in_array(date('Y-m', strtotime($month)), $ramadan_months)) {
        $ramadan_highlight[] = [
            'month' => $month,
            'usage' => $usages[$i],
            'bill' => $bills[$i]
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
<div class="flex min-h-screen">
  <!-- Sidebar -->
  <aside class="w-60 bg-[#0097b2] text-white flex flex-col items-center py-6 space-y-6 fixed h-full shadow-lg">
    <img src="LogoTrans.png" alt="Logo" class="w-24 h-24 object-contain rounded-full shadow-md">
    <h1 class="text-xl font-bold -mt-2 tracking-wide">Masjid Al-A'la</h1>
    <nav class="flex flex-col w-full space-y-2 px-4">
      <a href="dashboard.php" class="py-2 px-4 rounded bg-white text-[#0097b2] font-semibold">Dashboard</a>
      <a href="data-management.php" class="py-2 px-4 rounded hover:bg-white hover:text-[#0097b2] transition">Data Management</a>
      <a href="user-management.php" class="py-2 px-4 rounded hover:bg-white hover:text-[#0097b2] transition">User Management</a>
      <a href="monthly-report.php" class="py-2 px-4 rounded hover:bg-white hover:text-[#0097b2] transition">Monthly Report</a>
      <a href="settings.php" class="py-2 px-4 rounded hover:bg-white hover:text-[#0097b2] transition">Settings</a>
      <a href="public-dashboard.php" class="py-2 px-4 rounded hover:bg-white hover:text-[#0097b2] transition">Log Out</a>
    </nav>
  </aside>

  <!-- Main Content -->
  <main class="flex-1 ml-60 p-6">
    <header class="bg-[#0097b2] text-white shadow flex items-center justify-between px-6 py-4 rounded mb-6">
      <h2 class="text-xl font-bold tracking-wide">Masjid Al-A'la Dashboard System</h2>
      <div class="text-sm font-medium flex items-center gap-4">
        <span>Welcome, <?= $_SESSION['username'] ?></span>
        <span id="liveDateTime" class="font-mono text-xs"></span>
      </div>
    </header>

    <h1 class="text-3xl font-bold mb-6 text-[#0097b2]">Energy Usage Dashboard</h1>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
      <div class="bg-white p-4 rounded-xl shadow">
        <p class="text-gray-500">Total Usage (kWh)</p>
        <p class="text-2xl font-bold text-blue-600"><?= number_format($total_usage, 2) ?></p>
      </div>
      <div class="bg-white p-4 rounded-xl shadow">
        <p class="text-gray-500">Average Usage (kWh)</p>
        <p class="text-2xl font-bold text-indigo-600"><?= number_format($avg_usage, 2) ?></p>
      </div>
      <div class="bg-white p-4 rounded-xl shadow">
        <p class="text-gray-500">Peak Usage</p>
        <p class="text-2xl font-bold text-red-500"><?= $peak_usage_month ?>: <?= number_format($peak_usage, 2) ?> kWh</p>
      </div>
      <div class="bg-white p-4 rounded-xl shadow">
        <p class="text-gray-500">Lowest Usage</p>
        <p class="text-2xl font-bold text-green-600"><?= $low_usage_month ?>: <?= number_format($low_usage, 2) ?> kWh</p>
      </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <div class="bg-white p-4 rounded-xl shadow">
        <h2 class="text-lg font-semibold mb-2">Monthly Usage & Total Bill</h2>
        <canvas id="combinedChart"></canvas>
      </div>
      <div class="bg-white p-4 rounded-xl shadow">
        <h2 class="text-lg font-semibold mb-2">Stats Summary</h2>
        <ul class="text-sm space-y-1">
          <li>Total Bill: <strong>RM <?= number_format($total_bill, 2) ?></strong></li>
          <li>Average Bill: <strong>RM <?= number_format($avg_bill, 2) ?></strong></li>
          <li>Avg Cost/kWh: <strong>RM <?= number_format($avg_cost_per_kwh, 4) ?></strong></li>
          <li>Year-over-Year Usage: <strong><?= number_format($usage_diff, 2) ?>%</strong></li>
          <li>Year-over-Year Bill: <strong><?= number_format($bill_diff, 2) ?>%</strong></li>
          <?php foreach ($ramadan_highlight as $r): ?>
            <li>Ramadan <?= $r['month'] ?>: <strong><?= number_format($r['usage']) ?> kWh, RM <?= number_format($r['bill'], 2) ?></strong></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  </main>
</div>

<script>
const labels = <?= json_encode($months) ?>;
const usageData = <?= json_encode($usages) ?>;
const billData = <?= json_encode($bills) ?>;

new Chart(document.getElementById('combinedChart').getContext('2d'), {
  type: 'bar',
  data: {
    labels: labels,
    datasets: [
      {
        label: 'Usage (kWh)',
        data: usageData,
        backgroundColor: 'rgba(59, 130, 246, 0.7)',
        yAxisID: 'y1'
      },
      {
        label: 'Total Bill (RM)',
        data: billData,
        backgroundColor: 'rgba(16, 185, 129, 0.7)',
        yAxisID: 'y2'
      }
    ]
  },
  options: {
    responsive: true,
    interaction: {
      mode: 'index',
      intersect: false
    },
    plugins: {
      tooltip: {
        callbacks: {
          label: function(context) {
            const label = context.dataset.label || '';
            return `${label}: ${label.includes('RM') ? 'RM ' : ''}${context.formattedValue}`;
          }
        }
      }
    },
    scales: {
      y1: {
        type: 'linear',
        position: 'left',
        beginAtZero: true,
        title: { display: true, text: 'kWh' }
      },
      y2: {
        type: 'linear',
        position: 'right',
        beginAtZero: true,
        grid: { drawOnChartArea: false },
        title: { display: true, text: 'RM' }
      }
    }
  }
});

function updateDateTime() {
  const now = new Date();
  const options = {
    weekday: 'short', year: 'numeric', month: 'short', day: 'numeric',
    hour: '2-digit', minute: '2-digit', second: '2-digit'
  };
  document.getElementById('liveDateTime').textContent = now.toLocaleString('en-MY', options);
}
setInterval(updateDateTime, 1000);
updateDateTime();
</script>
</body>
</html>

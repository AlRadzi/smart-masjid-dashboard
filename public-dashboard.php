<?php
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Public Energy Dashboard - Masjid Al-A'la</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 text-gray-800">

  <!-- Header -->
  <header class="bg-[#0097b2] text-white shadow px-6 py-4 flex flex-col md:flex-row justify-between items-center sticky top-0 z-50">
    <h1 class="text-xl font-bold tracking-wide">Masjid Al-A'la - Public Energy Dashboard</h1>
    <div class="flex items-center gap-4 mt-2 md:mt-0">
      <span id="liveDateTime" class="font-mono text-sm"></span>
      <a href="index.php" class="bg-white text-[#0097b2] px-4 py-1 rounded text-sm hover:bg-gray-100">Log In Admin</a>
    </div>
  </header>

  <main class="max-w-7xl mx-auto px-6 py-8">
    <h2 class="text-2xl font-bold text-[#0097b2] mb-6">Energy Summary (Last <?= $filter ?> Months)</h2>

    <!-- Chart + Stats Cards -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <!-- Chart -->
      <div class="bg-white p-4 rounded-xl shadow">
        <h3 class="text-lg font-semibold mb-4">Monthly Usage & Total Bill</h3>
        <canvas id="combinedChart"></canvas>
      </div>

      <!-- Stats Cards -->
      <div class="grid grid-cols-2 gap-4">
        <div class="bg-blue-50 p-4 rounded-lg shadow">
          <p class="text-gray-600">Total Usage</p>
          <p class="text-xl font-bold text-blue-800"><?= number_format($total_usage, 2) ?> kWh</p>
        </div>
        <div class="bg-green-50 p-4 rounded-lg shadow">
          <p class="text-gray-600">Total Bill</p>
          <p class="text-xl font-bold text-green-800">RM <?= number_format($total_bill, 2) ?></p>
        </div>
        <div class="bg-indigo-50 p-4 rounded-lg shadow">
          <p class="text-gray-600">Average Bill</p>
          <p class="text-xl font-bold text-indigo-800">RM <?= number_format($avg_bill, 2) ?></p>
        </div>
        <div class="bg-yellow-50 p-4 rounded-lg shadow">
          <p class="text-gray-600">Avg Cost / kWh</p>
          <p class="text-xl font-bold text-yellow-800">RM <?= number_format($avg_cost_per_kwh, 4) ?></p>
        </div>
        <div class="bg-red-50 p-4 rounded-lg shadow col-span-2">
          <p class="text-gray-600">Peak Usage</p>
          <p class="text-lg font-bold text-red-600"><?= $peak_usage_month ?>: <?= number_format($peak_usage, 2) ?> kWh</p>
        </div>
        <div class="bg-emerald-50 p-4 rounded-lg shadow col-span-2">
          <p class="text-gray-600">Lowest Usage</p>
          <p class="text-lg font-bold text-emerald-600"><?= $low_usage_month ?>: <?= number_format($low_usage, 2) ?> kWh</p>
        </div>
      </div>
    </div>
  </main>

  <!-- Footer -->
  <footer class="bg-[#0097b2] text-white text-sm text-center py-6 mt-12">
    <div>Masjid Al-A'la, Jalan Kodiang, Kedah, Pekan Jitra, 06000 Jitra, Kedah</div>
    <div>Phone: 017-508 3527</div>
    <div>
      Facebook: <a href="http://076115masjid.blogspot.com/2009/04/maklumat-ringkas-mengenai-masjid-kariah.html" target="_blank" class="underline">Masjid Al 'Ala</a>
    </div>
  </footer>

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

<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "smart_ala");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment;filename=monthly_energy_report.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Month', 'Total Usage (kWh)', 'Total Bill (RM)']);

    $csv_query = "SELECT DATE_FORMAT(DATE_SUB(meter_reading_date, INTERVAL 1 MONTH), '%Y-%m') AS month, SUM(usage_kwh) AS total_usage, SUM(total_bill) AS total_bill FROM energy_usage GROUP BY month ORDER BY month DESC";
    $csv_result = $conn->query($csv_query);
    while ($row = $csv_result->fetch_assoc()) {
        fputcsv($output, [$row['month'], number_format($row['total_usage'], 2), number_format($row['total_bill'], 2)]);
    }
    fclose($output);
    exit();
}

$limit = 10;
$page = max((int)($_GET['page'] ?? 1), 1);
$offset = ($page - 1) * $limit;

$total_rows_result = $conn->query("SELECT COUNT(DISTINCT DATE_FORMAT(meter_reading_date, '%Y-%m')) AS total FROM energy_usage");
$total_rows = $total_rows_result->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);

$sql = "SELECT DATE_FORMAT(DATE_SUB(meter_reading_date, INTERVAL 1 MONTH), '%Y-%m') AS month, SUM(usage_kwh) AS total_usage, SUM(total_bill) AS total_bill FROM energy_usage GROUP BY month ORDER BY month DESC LIMIT $limit OFFSET $offset";
$result = $conn->query($sql);
if ($result->num_rows == 0) {
    echo "No data available for this page.";
    exit();
}

$report_data = [];
while ($row = $result->fetch_assoc()) {
    $report_data[] = [
        'month' => $row['month'],
        'total_usage' => $row['total_usage'],
        'total_bill' => $row['total_bill']
    ];
}

$prev_page = $page > 1 ? $page - 1 : 1;
$next_page = $page < $total_pages ? $page + 1 : $total_pages;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monthly Report - Masjid Al-A'la</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 text-gray-800">
    <div class="flex min-h-screen overflow-hidden">
        <aside class="w-60 bg-[#0097b2] text-white flex flex-col items-center py-8 space-y-6 fixed h-full shadow-lg">
            <img src="LogoTrans.png" alt="Logo" class="w-24 h-24 object-contain rounded-full shadow-md">
            <h1 class="text-xl font-bold -mt-2 tracking-wide">Masjid Al-A'la</h1>
            <nav class="flex flex-col w-full space-y-2 px-4">
                <a href="dashboard.php" class="py-2 px-4 rounded hover:bg-white hover:text-[#0097b2] transition">Dashboard</a>
                <a href="data-management.php" class="py-2 px-4 rounded hover:bg-white hover:text-[#0097b2] transition">Data Management</a>
                <a href="user-management.php" class="py-2 px-4 rounded hover:bg-white hover:text-[#0097b2] transition">User Management</a>
                <a href="monthly-report.php" class="py-2 px-4 rounded bg-white text-[#0097b2] font-semibold">Monthly Report</a>
                <a href="settings.php" class="py-2 px-4 rounded hover:bg-white hover:text-[#0097b2] transition">Settings</a>
                <a href="logout.php" class="py-2 px-4 rounded hover:bg-white hover:text-[#0097b2] transition">Logout</a>
            </nav>
        </aside>

        <header class="ml-60 bg-[#0097b2] text-white shadow flex items-center justify-between px-6 py-4 fixed w-[calc(100%-15rem)] z-10">
            <h2 class="text-xl font-bold tracking-wide">Masjid Al-A'la Dashboard System</h2>
            <div class="flex items-center gap-6 text-sm text-white">
                <div><span class="font-semibold">Username:</span> admin</div>
                <div id="liveDateTime" class="font-mono text-xs"></div>
            </div>
        </header>

        <main class="flex-1 ml-60 p-8 pt-28 min-w-0">
            <h1 class="text-2xl font-bold text-[#0097b2] mb-6">Monthly Energy Report</h1>

            <div class="bg-white p-6 rounded-xl shadow">
                <div class="mb-4 text-right">
                    <a href="?export=csv" class="bg-green-600 text-white px-4 py-2 text-sm rounded hover:bg-green-700">Export CSV</a>
                </div>
                <table class="min-w-full table-auto text-sm">
                    <thead class="bg-[#007a8a] text-white">
                        <tr>
                            <th class="px-4 py-2">Billing Month</th>
                            <th class="px-4 py-2">Total Usage (kWh)</th>
                            <th class="px-4 py-2">Total Bill (RM)</th>
                            <th class="px-4 py-2">Print Bill</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($report_data as $data): ?>
                            <tr class="text-center">
                                <td class="px-4 py-2"><?= date('F Y', strtotime($data['month'] . '-01')) ?></td>
                                <td class="px-4 py-2"><?= number_format($data['total_usage'], 2) ?></td>
                                <td class="px-4 py-2">RM <?= number_format($data['total_bill'], 2) ?></td>
                                <td class="px-4 py-2">
                                    <a href="generate-bill.php?month=<?= $data['month'] ?>" target="_blank" class="bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700 text-xs">Print PDF</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="mt-4">
                    <ul class="flex justify-center space-x-1 text-sm">
                        <li class="<?= $page == 1 ? 'opacity-50' : '' ?>">
                            <a class="px-3 py-1 bg-white border rounded" href="?page=<?= $prev_page ?>">&laquo;</a>
                        </li>
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li>
                                <a class="px-3 py-1 border rounded <?= $i == $page ? 'bg-[#0097b2] text-white' : 'bg-white' ?>" href="?page=<?= $i ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="<?= $page == $total_pages ? 'opacity-50' : '' ?>">
                            <a class="px-3 py-1 bg-white border rounded" href="?page=<?= $next_page ?>">&raquo;</a>
                        </li>
                    </ul>
                </div>
            </div>
        </main>
    </div>

    <script>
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

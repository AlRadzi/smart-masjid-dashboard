<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require 'vendor/autoload.php';
use Smalot\PdfParser\Parser;

if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "smart_ala");
$rows = [];
$result = $conn->query("SELECT * FROM energy_usage ORDER BY meter_reading_date DESC");
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
}

if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

function extractField($patterns, $text, $fieldName = 'unknown') {
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $text, $match)) {
            error_log("✅ $fieldName: " . $match[1]);
            return $match[1];
        }
    }
    error_log("❌ Not found: $fieldName");
    return null;
}
$rows = [];
$result = $conn->query("SELECT * FROM energy_usage ORDER BY meter_reading_date DESC");
while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
}

// ✅ Handle data deletion
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete'])) {
    $id = (int)$_POST['id'];
    $delete = $conn->prepare("DELETE FROM energy_usage WHERE id = ?");
    $delete->bind_param("i", $id);
    if ($delete->execute()) {
        echo "<script>alert('✅ Data deleted successfully.'); window.location.href='data-management.php';</script>";
        exit;
    } else {
        echo "<script>alert('❌ Failed to delete.');</script>";
    }
    $delete->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_pdf'])) {
    if (isset($_FILES['bill_pdf']) && $_FILES['bill_pdf']['type'] === 'application/pdf') {
        $uploadDir = 'uploads/';
        if (!file_exists($uploadDir)) mkdir($uploadDir, 0755, true);
        $filename = time() . '_' . basename($_FILES["bill_pdf"]["name"]);
        $targetFile = $uploadDir . $filename;

        if (move_uploaded_file($_FILES["bill_pdf"]["tmp_name"], $targetFile)) {
            $parser = new Parser();
            $pdf = $parser->parseFile($targetFile);
            $text = $pdf->getText();

            file_put_contents("parsed_text.txt", $text);

            $tarikh_bil_raw = extractField(['/TARIKH BIL\s*[:\-]?\s*([\d\.\/\-\d{4}]+)/'], $text, 'tarikh_bil');
            $meter_reading_date = $tarikh_bil_raw ? date('Y-m-d', strtotime(str_replace(['.', '/'], '-', $tarikh_bil_raw))) : null;
            $created_at = date('Y-m-d H:i:s');

            $usage_kwh_raw = extractField(['/Jumlah Penggunaan Anda\s*\([\d,\.]+\s*kWh\)\s*RM\s*([\d,\.]+)/'], $text, 'usage_kwh');
            $total_cost_raw = extractField(['/Caj Semasa\s*\(RM\)\s*([\d,\.]+)/', '/Caj Semasa\s*RM\s*([\d,\.]+)/'], $text, 'total_cost');
            $total_bill_raw = extractField(['/Jumlah Bil Anda\s*\(RM\)\s*([\d,\.]+)/'], $text, 'total_bill');

            $lampu_jalan = extractField(['/Lampu Jalan Individu\s*\([\d]+kWh\)\s*RM\s*([\d,\.]+)/'], $text, 'lampu_jalan');
            $icpt_value = extractField(['/ICPT\s*\(RM0\.027\/kWh\)\s*RM\s*([\d,\.]+)/'], $text, 'icpt_value');
            $kwtbb_value = extractField(['/Kumpulan Wang Tenaga Boleh Baharu\s*\(1\.6%\)\s*RM\s*([\d,\.]+)/'], $text, 'kwtbb_value');
            $gov_subsidy_value = extractField(['/Subsidi.*?RM\s*([\d,\.]+)/'], $text, 'gov_subsidy_value');
            $rounded = extractField(['/Pelarasan\s*Penggenapan\s*\(RM\)\s*([-\d,\.]+)/', '/Pelarasan Penggenapan\s*RM\s*([-\d,\.]+)/'], $text, 'rounded');
            $base_charge = extractField(['/Caj Penggunaan Bulan Semasa\s*RM\s*([\d,\.]+)/'], $text, 'base_charge');

            $usage_kwh = $usage_kwh_raw ? floatval(str_replace(',', '', $usage_kwh_raw)) : 0;
            $total_cost = $total_cost_raw ? floatval(str_replace(',', '', $total_cost_raw)) : 0;
            $total_bill = $total_bill_raw ? floatval(str_replace(',', '', $total_bill_raw)) : 0;

            $lampu_jalan_value = $lampu_jalan ? floatval(str_replace(',', '', $lampu_jalan)) : 0;
            $icpt_value = $icpt_value ? floatval(str_replace(',', '', $icpt_value)) : 0;
            $kwtbb_value = $kwtbb_value ? floatval(str_replace(',', '', $kwtbb_value)) : 0;
            $gov_subsidy_value = $gov_subsidy_value ? floatval(str_replace(',', '', $gov_subsidy_value)) : 0;
            $rounded_adjustment_value = $rounded ? floatval(str_replace(',', '', $rounded)) : 0;
            $base_charge_value = $base_charge ? floatval(str_replace(',', '', $base_charge)) : 0;

            $net_payable_value = $base_charge_value + $lampu_jalan_value + $icpt_value + $kwtbb_value - $gov_subsidy_value + $rounded_adjustment_value;

            $check = $conn->prepare("SELECT COUNT(*) FROM energy_usage WHERE meter_reading_date = ?");
            $check->bind_param("s", $meter_reading_date);
            $check->execute();
            $check->bind_result($exists);
            $check->fetch();
            $check->close();

            if ($exists == 0) {
                $stmt = $conn->prepare("INSERT INTO energy_usage 
                    (meter_reading_date, usage_kwh, total_cost, total_bill, lampu_jalan_value, icpt_value, kwtbb_value, gov_subsidy_value, rounded_adjustment_value, net_payable_value, created_at, base_charge) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param(
                    "sdddddddddds",
                    $meter_reading_date,
                    $usage_kwh,
                    $total_cost,
                    $total_bill,
                    $lampu_jalan_value,
                    $icpt_value,
                    $kwtbb_value,
                    $gov_subsidy_value,
                    $rounded_adjustment_value,
                    $net_payable_value,
                    $created_at,
                    $base_charge_value
                );
                $stmt->execute();
                echo "<script>alert('✅ PDF parsed and data inserted.'); window.location.href='data-management.php';</script>";
            } else {
                echo "<script>alert('⚠️ Duplicate entry for $meter_reading_date.'); window.location.href='data-management.php';</script>";
            }
        }
    } else {
        echo "<script>alert('❌ Invalid PDF file.');</script>";
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Data Management - Masjid Al-A'la</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 text-gray-800">
  <div class="flex min-h-screen overflow-hidden">
    <!-- Sidebar -->
    <aside class="w-60 bg-[#0097b2] text-white flex flex-col items-center py-8 space-y-6 fixed h-full shadow-lg">
      <img src="LogoTrans.png" alt="Logo" class="w-24 h-24 object-contain rounded-full shadow-md">
      <h1 class="text-xl font-bold -mt-2 tracking-wide">Masjid Al-A'la</h1>
      <nav class="flex flex-col w-full space-y-2 px-4">
        <a href="dashboard.php" class="py-2 px-4 rounded hover:bg-white hover:text-[#0097b2] transition">Dashboard</a>
        <a href="data-management.php" class="py-2 px-4 rounded bg-white text-[#0097b2] font-semibold">Data Management</a>
        <a href="user-management.php" class="py-2 px-4 rounded hover:bg-white hover:text-[#0097b2] transition">User Management</a>
        <a href="monthly-report.php" class="py-2 px-4 rounded hover:bg-white hover:text-[#0097b2] transition">Monthly Report</a>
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

    <div class="flex-1 ml-60 p-8 pt-28 min-w-0">
      <h1 class="text-2xl font-bold text-[#0097b2] mb-6">Data Management</h1>

      <!-- Upload Form -->
      <div class="bg-white p-6 rounded-xl shadow mb-6">
        <form method="POST" enctype="multipart/form-data" class="flex flex-col lg:flex-row gap-4">
          <input type="file" name="bill_pdf" class="border border-gray-300 p-2 rounded w-full lg:w-2/3" accept=".pdf" required>
          <button type="submit" name="upload_pdf" class="bg-[#0097b2] text-white px-6 py-2 rounded hover:bg-[#007a8a]">Upload & Extract</button>
        </form>
      </div>

      <!-- Table -->
      <div class="overflow-x-auto bg-white rounded-xl shadow">
        <table class="min-w-full table-auto text-sm">
          <thead class="bg-[#007a8a] text-white">
            <tr>
              <th class="px-4 py-2">ID</th>
              <th class="px-4 py-2">Billing Month</th>
              <th class="px-4 py-2">Usage (kWh)</th>
              <th class="px-4 py-2">Cost (RM)</th>
              <th class="px-4 py-2">Total Bill (RM)</th>
              <th class="px-4 py-2">Lampu Jalan</th>
              <th class="px-4 py-2">ICPT</th>
              <th class="px-4 py-2">KWTBB</th>
              <th class="px-4 py-2">Base Charge</th>
              <th class="px-4 py-2">Gov Subsidy</th>
              <th class="px-4 py-2">Net Payable</th>
              <th class="px-4 py-2">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-200">
            <?php if (count($rows) > 0): foreach ($rows as $row): ?>
            <tr class="text-center">
              <td class="px-4 py-2"><?= $row['id']; ?></td>
              <td class="px-4 py-2">
                <?= date('F Y', strtotime('-1 month', strtotime($row['meter_reading_date']))); ?>
              </td>
              <td class="px-4 py-2"><?= number_format($row['usage_kwh'], 2); ?></td>
              <td class="px-4 py-2"><?= number_format($row['total_cost'], 2); ?></td>
              <td class="px-4 py-2"><?= number_format($row['total_bill'], 2); ?></td>
              <td class="px-4 py-2"><?= number_format($row['lampu_jalan_value'], 2); ?></td>
              <td class="px-4 py-2"><?= number_format($row['icpt_value'], 2); ?></td>
              <td class="px-4 py-2"><?= number_format($row['kwtbb_value'], 2); ?></td>
              <td class="px-4 py-2"><?= number_format($row['base_charge'], 2); ?></td>
              <td class="px-4 py-2"><?= number_format($row['gov_subsidy_value'], 2); ?></td>
              <td class="px-4 py-2"><?= number_format($row['net_payable_value'], 2); ?></td>
              <td class="px-4 py-2">
                <form method="POST" onsubmit="return confirm('⚠️ Confirm delete?');">
                  <input type="hidden" name="id" value="<?= $row['id']; ?>">
                  <button type="submit" name="delete" class="bg-red-600 text-white text-xs px-3 py-1 rounded hover:bg-red-700">Delete</button>
                </form>
              </td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="12" class="text-center py-4">No data available</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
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

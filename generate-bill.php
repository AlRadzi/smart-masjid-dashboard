<?php
require 'vendor/autoload.php';
use Dompdf\Dompdf;
use Dompdf\Options;

$conn = new mysqli("localhost", "root", "", "smart_ala");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Get bill month
$month = $_GET['month'] ?? null;
if (!$month) die("No billing month selected.");

// Fetch bill data
$stmt = $conn->prepare("SELECT * FROM energy_usage WHERE DATE_FORMAT(DATE_SUB(meter_reading_date, INTERVAL 1 MONTH), '%Y-%m') = ? ORDER BY meter_reading_date DESC LIMIT 1");
$stmt->bind_param("s", $month);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();
$stmt->close();

if (!$data) die("No bill found for this month.");

// Format billing details
$billing_month = date('F Y', strtotime('-1 month', strtotime($data['meter_reading_date'])));
$bill_start = date('01/m/Y', strtotime('-1 month', strtotime($data['meter_reading_date'])));
$bill_end = date('t/m/Y', strtotime('-1 month', strtotime($data['meter_reading_date'])));
$due_date = date('d/m/Y', strtotime('+1 month', strtotime($data['meter_reading_date'])));

// HTML content for PDF
$html = '
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: sans-serif; padding: 40px; }
        h1 { color: #007a8a; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        td, th { border: 1px solid #ccc; padding: 10px; text-align: left; }
        .total { background-color: #f2f2f2; font-weight: bold; }
        .logo { width: 120px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <img src="LogoLama.jpeg" class="logo" alt="Masjid Logo">
    <h1>Bil Elektrik - Masjid Al-A\'la</h1>
    <p><strong>Bulan Bil:</strong> ' . htmlspecialchars($billing_month) . '</p>
    <p><strong>Tarikh Bacaan:</strong> ' . htmlspecialchars($bill_start) . ' - ' . htmlspecialchars($bill_end) . '</p>
    <p><strong>Tarikh Akhir Bayar:</strong> ' . htmlspecialchars($due_date) . '</p>

    <table>
        <tr><th>Butiran</th><th>Nilai</th></tr>
        <tr><td>Penggunaan (kWh)</td><td>' . number_format($data['usage_kwh'], 2) . ' kWh</td></tr>
        <tr><td>Caj Asas</td><td>RM ' . number_format($data['base_charge'], 2) . '</td></tr>
        <tr><td>Lampu Jalan</td><td>RM ' . number_format($data['lampu_jalan_value'], 2) . '</td></tr>
        <tr><td>ICPT</td><td>RM ' . number_format($data['icpt_value'], 2) . '</td></tr>
        <tr><td>KWTBB</td><td>RM ' . number_format($data['kwtbb_value'], 2) . '</td></tr>
        <tr><td>Subsidi Kerajaan</td><td>- RM ' . number_format($data['gov_subsidy_value'], 2) . '</td></tr>
        <tr><td>Pelarasan Pembulatan</td><td>RM ' . number_format($data['rounded_adjustment_value'], 2) . '</td></tr>
        <tr class="total"><td>Jumlah Bil</td><td>RM ' . number_format($data['total_bill'], 2) . '</td></tr>
        <tr class="total"><td>Perlu Dibayar</td><td>RM ' . number_format($data['net_payable_value'], 2) . '</td></tr>
    </table>
</body>
</html>';

// Dompdf config
$options = new Options();
$options->set('isRemoteEnabled', true);
$options->setChroot(__DIR__); // Allow access to local files

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// Stream PDF
$filename = 'Bil_Elektrik_' . $month . '.pdf';
$dompdf->stream($filename, ["Attachment" => false]);
exit;

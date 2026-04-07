<?php
header('Content-Type: application/json');

// Hosting DB credentials
$servername = "sql211.infinityfree.com";
$username   = "if0_39150941";
$password   = "c5SHMaHJYDXOwrR";
$dbname     = "if0_39150941_masjidalala";

// Connect to database
$conn = new mysqli("localhost", "root", "", "smart_ala");
if ($conn->connect_error) {
    die(json_encode(["error" => "Connection failed: " . $conn->connect_error]));
}

// Process POST request with 'month' parameter
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['month'])) {
    $month = $_POST['month'];

    $query = "SELECT DATE(meter_reading_date) AS date, SUM(usage_kwh) AS total_usage 
              FROM energy_usage 
              WHERE DATE_FORMAT(meter_reading_date, '%Y-%m') = ? 
              GROUP BY DATE(meter_reading_date) 
              ORDER BY date ASC";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $month);
    $stmt->execute();
    $result = $stmt->get_result();

    $dates = [];
    $usages = [];
    $total_cost = 0;
    $rate_per_kwh = 0.218;

    while ($row = $result->fetch_assoc()) {
        $dates[] = $row['date'];
        $usages[] = floatval($row['total_usage']);
        $total_cost += $row['total_usage'] * $rate_per_kwh;
    }

    echo json_encode([
        "dates" => $dates,
        "usages" => $usages,
        "total_cost" => $total_cost
    ]);
}
?>

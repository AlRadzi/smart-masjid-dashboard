<?php
// Read the parsed text from the file
$text = file_get_contents("parsed_text.txt");

// Debug: Print out the text content
echo nl2br($text);  // To print out the content of parsed_text.txt

// Test regex for each field

// Start Date (TARIKH BIL)
preg_match('/TARIKH BIL\s*[:\-]?\s*([\d\.\/\-\d{4}]+)/', $text, $startDateMatch);
echo "Start Date: " . (isset($startDateMatch[1]) ? $startDateMatch[1] : "Not Found") . "<br>";

// Usage kWh (Jumlah Penggunaan Anda (kWh))
// Updated Regex for Usage kWh
preg_match('/\d+\s+(\d{1,3}(?:,\d{3})*)\s+kWh/', $text, $usageKwhMatch);
echo "Usage kWh: " . (isset($usageKwhMatch[1]) ? $usageKwhMatch[1] : "Not Found") . "<br>";

// Cost (Caj Semasa (RM))
preg_match('/Caj Semasa \(RM\)\s*([\d,\.]+)/', $text, $costMatch);
echo "Cost: " . (isset($costMatch[1]) ? $costMatch[1] : "Not Found") . "<br>";

// Total Bill (Jumlah Bil Anda (RM))
preg_match('/Jumlah Bil Anda \(RM\)\s*([\d,\.]+)/', $text, $totalBillMatch);
echo "Total Bill: " . (isset($totalBillMatch[1]) ? $totalBillMatch[1] : "Not Found") . "<br>";

// Due Date (Sila bayar sebelum)
preg_match('/Sila bayar sebelum\s*([\d\s\w]+ \d{4})/', $text, $dueDateMatch);
echo "Due Date: " . (isset($dueDateMatch[1]) ? $dueDateMatch[1] : "Not Found") . "<br>";
?>

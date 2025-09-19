<?php
// Test script to verify source_type in purchase_logs in mcgkxyz_timer_app DB
date_default_timezone_set("Africa/Cairo");

// Timer App DB credentials (replace with actual if different for CLI)
$timer_app_host = 'localhost';
$timer_app_user = 'root'; // Assuming local Laragon setup
$timer_app_password = '';   // Assuming local Laragon setup
$timer_app_dbname = 'mcgkxyz_timer_app';

// Production credentials (fallback or for specific checks if needed)
// $prod_user = 'mcgkxyz_masterpop';
// $prod_password = 'aA0109587045';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>Test Purchase Log Source Type in Timer App DB ({$timer_app_dbname})</h1>";

try {
    // Connect to timer_app database
    $timer_db = new PDO(
        "mysql:host={$timer_app_host};dbname={$timer_app_dbname};charset=utf8mb4",
        $timer_app_user,
        $timer_app_password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
    echo "<p>✅ Connected to {$timer_app_dbname} database.</p>";

    echo "<h2>Purchase Logs Table Structure</h2>";
    
    $columns = $timer_db->query("DESCRIBE purchase_logs");
    echo "<table border='1'>
            <tr>
                <th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th>
            </tr>";
    while ($column = $columns->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>";
        foreach ($column as $key => $value) {
            echo "<td>" . htmlspecialchars($value ?? 'NULL') . "</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h2>Sample Purchase Log Records (Last 10)</h2>";
    $records = $timer_db->query("SELECT * FROM purchase_logs ORDER BY purchase_time DESC LIMIT 10");
    
    if ($records->rowCount() > 0) {
        echo "<table border='1'>
                <tr>
                    <th>ID</th><th>Item ID</th><th>Item Name</th><th>Price</th><th>Source Type</th><th>Purchase Time</th><th>Created At</th>
                </tr>";
        while ($row = $records->fetch(PDO::FETCH_ASSOC)) {
            echo "<tr>
                    <td>" . htmlspecialchars($row['id']) . "</td>
                    <td>" . htmlspecialchars($row['item_id']) . "</td>
                    <td>" . htmlspecialchars($row['item_name_snapshot']) . "</td>
                    <td>" . htmlspecialchars($row['price_paid']) . "</td>
                    <td>" . htmlspecialchars($row['source_type'] ?? 'NULL') . "</td>
                    <td>" . htmlspecialchars($row['purchase_time']) . "</td>
                    <td>" . htmlspecialchars($row['created_at'] ?? 'NULL') . "</td>
                </tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No records found in purchase_logs table in {$timer_app_dbname}.</p>";
    }

} catch (PDOException $e) {
    echo "<p>❌ Database Error: " . $e->getMessage() . "</p>";
}
?>
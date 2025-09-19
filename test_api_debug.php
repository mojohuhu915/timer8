<?php
/**
 * Debug script to test the medtracker API
 */

echo "<h1>MedTracker API Debug Test</h1>";

// Test 1: Check if API responds to basic request
echo "<h2>Test 1: Basic API Response</h2>";
$url = 'api/medtracker_api.php?action=get_medications';
$context = stream_context_create([
    'http' => [
        'method' => 'GET',
        'header' => 'Content-Type: application/json'
    ]
]);

$response = file_get_contents($url, false, $context);
echo "<strong>URL:</strong> $url<br>";
echo "<strong>Response:</strong> <pre>" . htmlspecialchars($response) . "</pre>";

// Test 2: Check POST request
echo "<h2>Test 2: POST Request Test</h2>";
$postData = http_build_query([
    'action' => 'get_exchange_rate'
]);

$context = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => 'Content-Type: application/x-www-form-urlencoded',
        'content' => $postData
    ]
]);

$response = file_get_contents('api/medtracker_api.php', false, $context);
echo "<strong>POST Data:</strong> " . htmlspecialchars($postData) . "<br>";
echo "<strong>Response:</strong> <pre>" . htmlspecialchars($response) . "</pre>";

// Test 3: Check database connection
echo "<h2>Test 3: Database Connection</h2>";
try {
    require_once 'api/db.php';
    echo "<strong>Database connection:</strong> ✅ Success<br>";
    
    // Check if tables exist
    $tables = ['medtracker_medications', 'medtracker_taken_logs', 'purchase_logs'];
    foreach ($tables as $table) {
        try {
            $stmt = $pdo->query("SELECT COUNT(*) FROM $table");
            $count = $stmt->fetchColumn();
            echo "<strong>Table $table:</strong> ✅ Exists ($count rows)<br>";
        } catch (Exception $e) {
            echo "<strong>Table $table:</strong> ❌ Error: " . $e->getMessage() . "<br>";
        }
    }
} catch (Exception $e) {
    echo "<strong>Database connection:</strong> ❌ Error: " . $e->getMessage() . "<br>";
}

// Test 4: Check error logs
echo "<h2>Test 4: Recent Error Logs</h2>";
$errorLog = ini_get('error_log');
if ($errorLog && file_exists($errorLog)) {
    $logs = file($errorLog);
    $recentLogs = array_slice($logs, -10); // Last 10 lines
    echo "<strong>Recent error log entries:</strong><br>";
    echo "<pre>" . htmlspecialchars(implode('', $recentLogs)) . "</pre>";
} else {
    echo "Error log not found or not accessible.<br>";
}

echo "<h2>Test 5: PHP Configuration</h2>";
echo "<strong>PHP Version:</strong> " . PHP_VERSION . "<br>";
echo "<strong>Error Reporting:</strong> " . error_reporting() . "<br>";
echo "<strong>Display Errors:</strong> " . ini_get('display_errors') . "<br>";
echo "<strong>Log Errors:</strong> " . ini_get('log_errors') . "<br>";
echo "<strong>Error Log:</strong> " . ini_get('error_log') . "<br>";
?>

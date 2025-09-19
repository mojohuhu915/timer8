<?php
/**
 * Simple test to check basic functionality
 */

echo "<h2>Simple Timer8 Test</h2>\n";

try {
    // Test 1: Check if files exist
    echo "<h3>File Existence Check</h3>\n";
    
    $files = [
        'includes/db_connect.php',
        '../hub/client.php',
        'api/timer_action.php'
    ];
    
    foreach ($files as $file) {
        if (file_exists($file)) {
            echo "✅ {$file} exists<br>\n";
        } else {
            echo "❌ {$file} missing<br>\n";
        }
    }
    
    // Test 2: Include database connection
    echo "<h3>Database Connection Test</h3>\n";
    require_once 'includes/db_connect.php';
    
    if (isset($pdo)) {
        echo "✅ PDO connection available<br>\n";
        
        // Test database query
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM timers");
        $count = $stmt->fetchColumn();
        echo "✅ Timer count: {$count}<br>\n";
    } else {
        echo "❌ PDO connection not available<br>\n";
    }
    
    // Test 3: Include Hub client
    echo "<h3>Hub Client Test</h3>\n";
    require_once '../hub/client.php';
    
    $hub = new HubClient('timer8');
    echo "✅ Hub client created<br>\n";
    
    $balance = $hub->getBalance();
    if ($balance !== false) {
        echo "✅ Hub balance retrieved: $" . number_format($balance, 2) . "<br>\n";
    } else {
        echo "❌ Hub balance retrieval failed<br>\n";
    }
    
    echo "<h3>✅ Simple Test Complete</h3>\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>\n";
    echo "Stack trace:<br><pre>" . $e->getTraceAsString() . "</pre>\n";
}
?>

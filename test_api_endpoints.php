<?php
// Test API endpoints that are failing
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>API Endpoints Test</h2>";

// Test the main API endpoints that are failing
$endpoints = [
    'api/get_data.php' => 'Main timer data',
    'api/get_balance.php' => 'Bank balance',
    'api/get_session_info.php' => 'Session info'
];

foreach ($endpoints as $endpoint => $description) {
    echo "<h3>Testing: $description ($endpoint)</h3>";
    
    // Check if file exists
    if (!file_exists($endpoint)) {
        echo "<p style='color: red;'>✗ File does not exist: $endpoint</p>";
        continue;
    }
    
    echo "<p style='color: green;'>✓ File exists</p>";
    
    // Try to include and execute the endpoint
    ob_start();
    $error_occurred = false;
    
    try {
        // Capture any output
        include $endpoint;
    } catch (Exception $e) {
        $error_occurred = true;
        echo "<p style='color: red;'>✗ Exception: " . $e->getMessage() . "</p>";
    } catch (Error $e) {
        $error_occurred = true;
        echo "<p style='color: red;'>✗ Fatal Error: " . $e->getMessage() . "</p>";
    }
    
    $output = ob_get_clean();
    
    if (!$error_occurred) {
        echo "<p style='color: green;'>✓ Endpoint executed without fatal errors</p>";
        
        // Try to decode JSON output
        $json_data = json_decode($output, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            echo "<p style='color: green;'>✓ Valid JSON output</p>";
            echo "<p><strong>Response status:</strong> " . ($json_data['status'] ?? 'unknown') . "</p>";
            
            if (isset($json_data['status']) && $json_data['status'] === 'error') {
                echo "<p style='color: orange;'>⚠ API returned error status</p>";
                if (isset($json_data['message'])) {
                    echo "<p><strong>Error message:</strong> " . htmlspecialchars($json_data['message']) . "</p>";
                }
            }
        } else {
            echo "<p style='color: red;'>✗ Invalid JSON output</p>";
            echo "<p><strong>JSON Error:</strong> " . json_last_error_msg() . "</p>";
        }
        
        // Show first 500 characters of output
        echo "<p><strong>Output preview:</strong></p>";
        echo "<pre style='background: #f5f5f5; padding: 10px; max-height: 200px; overflow: auto;'>";
        echo htmlspecialchars(substr($output, 0, 500));
        if (strlen($output) > 500) {
            echo "\n... (truncated)";
        }
        echo "</pre>";
    }
    
    echo "<hr>";
}

// Test database connection directly
echo "<h3>Direct Database Connection Test</h3>";
try {
    include_once 'includes/db_connect.php';
    echo "<p style='color: green;'>✓ Database connection file included successfully</p>";
    
    if (isset($conn) && $conn instanceof mysqli) {
        echo "<p style='color: green;'>✓ MySQLi connection object exists</p>";
        
        // Test a simple query
        $result = $conn->query("SELECT 1 as test");
        if ($result) {
            echo "<p style='color: green;'>✓ Database query successful</p>";
        } else {
            echo "<p style='color: red;'>✗ Database query failed: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color: red;'>✗ MySQLi connection object not found</p>";
    }
    
    if (isset($pdo) && $pdo instanceof PDO) {
        echo "<p style='color: green;'>✓ PDO connection object exists</p>";
        
        // Test a simple query
        $stmt = $pdo->query("SELECT 1 as test");
        if ($stmt) {
            echo "<p style='color: green;'>✓ PDO query successful</p>";
        } else {
            echo "<p style='color: red;'>✗ PDO query failed</p>";
        }
    } else {
        echo "<p style='color: red;'>✗ PDO connection object not found</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Database connection failed: " . $e->getMessage() . "</p>";
}

echo "<h3>File Permissions Check</h3>";
$important_files = [
    'api/get_data.php',
    'api/db.php', 
    'includes/db_connect.php',
    'js/timer_page.js',
    'js/common.js'
];

foreach ($important_files as $file) {
    if (file_exists($file)) {
        $perms = fileperms($file);
        $perms_str = substr(sprintf('%o', $perms), -4);
        echo "<p>$file: $perms_str " . (is_readable($file) ? '(readable)' : '(not readable)') . "</p>";
    } else {
        echo "<p style='color: red;'>$file: File not found</p>";
    }
}
?>

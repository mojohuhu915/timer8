<?php
// Database connection fix and diagnostic script
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Database Connection Fix & Diagnostic</h2>";

// Test different credential combinations
$test_configs = [
    [
        'host' => 'localhost',
        'username' => 'mcgkxyz_masterpop',
        'password' => 'aA0109587045',
        'database' => 'mcgkxyz_timer_app',
        'description' => 'Production credentials (original)'
    ],
    [
        'host' => 'localhost',
        'username' => 'mcgkxyz_masterpop',
        'password' => 'aA0109587045',
        'database' => '',
        'description' => 'Production credentials (no database)'
    ]
];

$working_config = null;

foreach ($test_configs as $config) {
    echo "<h3>Testing: {$config['description']}</h3>";
    echo "<p>Host: {$config['host']}, User: {$config['username']}, Database: " . ($config['database'] ?: 'none') . "</p>";
    
    try {
        if ($config['database']) {
            $conn = new mysqli($config['host'], $config['username'], $config['password'], $config['database']);
        } else {
            $conn = new mysqli($config['host'], $config['username'], $config['password']);
        }
        
        if ($conn->connect_error) {
            echo "<p style='color: red;'>✗ Connection failed: " . $conn->connect_error . "</p>";
            continue;
        }
        
        echo "<p style='color: green;'>✓ Connection successful!</p>";
        $working_config = $config;
        
        // List databases
        $result = $conn->query("SHOW DATABASES");
        if ($result) {
            echo "<p><strong>Available databases:</strong></p>";
            echo "<ul>";
            $databases = [];
            while ($row = $result->fetch_assoc()) {
                $db_name = $row['Database'];
                $databases[] = $db_name;
                echo "<li>$db_name";
                
                // Check if this is our target database
                if (strpos($db_name, 'timer') !== false || strpos($db_name, 'mcgkxyz') !== false) {
                    echo " <strong>(Potential match!)</strong>";
                }
                echo "</li>";
            }
            echo "</ul>";
            
            // Check if our target database exists
            if (in_array('mcgkxyz_timer_app', $databases)) {
                echo "<p style='color: green;'>✓ Target database 'mcgkxyz_timer_app' exists!</p>";
                
                // Test connection to the specific database
                $conn->select_db('mcgkxyz_timer_app');
                
                // Check if timers table exists
                $result = $conn->query("SHOW TABLES LIKE 'timers'");
                if ($result && $result->num_rows > 0) {
                    echo "<p style='color: green;'>✓ Timers table exists</p>";
                    
                    // Check table structure
                    $result = $conn->query("DESCRIBE timers");
                    if ($result) {
                        echo "<p><strong>Timers table structure:</strong></p>";
                        echo "<table border='1' style='border-collapse: collapse;'>";
                        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
                        while ($row = $result->fetch_assoc()) {
                            echo "<tr>";
                            echo "<td>{$row['Field']}</td>";
                            echo "<td>{$row['Type']}</td>";
                            echo "<td>{$row['Null']}</td>";
                            echo "<td>{$row['Key']}</td>";
                            echo "<td>{$row['Default']}</td>";
                            echo "</tr>";
                        }
                        echo "</table>";
                        
                        // Check if timer_type and multiplier columns exist
                        $result = $conn->query("SHOW COLUMNS FROM timers WHERE Field IN ('timer_type', 'multiplier')");
                        $timer_type_columns = [];
                        while ($row = $result->fetch_assoc()) {
                            $timer_type_columns[] = $row['Field'];
                        }
                        
                        if (in_array('timer_type', $timer_type_columns) && in_array('multiplier', $timer_type_columns)) {
                            echo "<p style='color: green;'>✓ Timer type columns (timer_type, multiplier) exist!</p>";
                        } else {
                            echo "<p style='color: orange;'>⚠ Timer type columns missing. Need to run migration.</p>";
                        }
                    }
                    
                    // Count timers
                    $result = $conn->query("SELECT COUNT(*) as count FROM timers");
                    if ($result) {
                        $row = $result->fetch_assoc();
                        echo "<p>Total timers: " . $row['count'] . "</p>";
                    }
                } else {
                    echo "<p style='color: red;'>✗ Timers table does not exist - need to import database structure</p>";
                }
            } else {
                echo "<p style='color: red;'>✗ Target database 'mcgkxyz_timer_app' does not exist</p>";
                echo "<p>Available databases that might be relevant:</p>";
                echo "<ul>";
                foreach ($databases as $db) {
                    if (strpos($db, 'timer') !== false || strpos($db, 'mcgkxyz') !== false) {
                        echo "<li><strong>$db</strong></li>";
                    }
                }
                echo "</ul>";
            }
        }
        
        $conn->close();
        break; // Stop testing once we find a working connection
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Exception: " . $e->getMessage() . "</p>";
    }
}

if ($working_config) {
    echo "<h3>Recommended Action:</h3>";
    echo "<p>Use the working configuration found above to update your database connection files.</p>";
} else {
    echo "<h3>No Working Connection Found</h3>";
    echo "<p>Please check:</p>";
    echo "<ul>";
    echo "<li>MySQL server is running</li>";
    echo "<li>Credentials are correct</li>";
    echo "<li>User has proper permissions</li>";
    echo "</ul>";
}

echo "<h3>Server Information:</h3>";
echo "<p>PHP Version: " . phpversion() . "</p>";
echo "<p>MySQL Extension: " . (extension_loaded('mysqli') ? 'Available' : 'Not Available') . "</p>";
echo "<p>PDO Extension: " . (extension_loaded('pdo') ? 'Available' : 'Not Available') . "</p>";
echo "<p>PDO MySQL: " . (extension_loaded('pdo_mysql') ? 'Available' : 'Not Available') . "</p>";
echo "<p>Server Software: " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') . "</p>";
?>

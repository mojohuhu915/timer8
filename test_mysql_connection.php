<?php
// Test MySQL connection with different credentials
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>MySQL Connection Test</h2>";

// Test different credential combinations
$test_configs = [
    [
        'host' => 'localhost',
        'username' => 'mcgkxyz_masterpop',
        'password' => 'aA0109587045',
        'description' => 'Production credentials'
    ],
    [
        'host' => 'localhost', 
        'username' => 'root',
        'password' => '',
        'description' => 'Local root (no password)'
    ],
    [
        'host' => 'localhost',
        'username' => 'root', 
        'password' => 'root',
        'description' => 'Local root (password: root)'
    ]
];

foreach ($test_configs as $config) {
    echo "<h3>Testing: {$config['description']}</h3>";
    echo "<p>Host: {$config['host']}, User: {$config['username']}</p>";
    
    try {
        $conn = new mysqli($config['host'], $config['username'], $config['password']);
        
        if ($conn->connect_error) {
            echo "<p style='color: red;'>✗ Connection failed: " . $conn->connect_error . "</p>";
            continue;
        }
        
        echo "<p style='color: green;'>✓ Connection successful!</p>";
        
        // List databases
        $result = $conn->query("SHOW DATABASES");
        if ($result) {
            echo "<p><strong>Available databases:</strong></p>";
            echo "<ul>";
            while ($row = $result->fetch_assoc()) {
                $db_name = $row['Database'];
                echo "<li>$db_name";
                
                // Check if this is our target database
                if (strpos($db_name, 'timer') !== false || strpos($db_name, 'mcgkxyz') !== false) {
                    echo " <strong>(Potential match!)</strong>";
                }
                echo "</li>";
            }
            echo "</ul>";
        }
        
        $conn->close();
        break; // Stop testing once we find a working connection
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Exception: " . $e->getMessage() . "</p>";
    }
}

echo "<h3>Server Information:</h3>";
echo "<p>PHP Version: " . phpversion() . "</p>";
echo "<p>MySQL Extension: " . (extension_loaded('mysqli') ? 'Available' : 'Not Available') . "</p>";
echo "<p>Server Software: " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') . "</p>";
?>

<?php
// Quick database connection test with common hosting scenarios
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Quick DB Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .warning { color: orange; font-weight: bold; }
        .info { color: blue; }
        pre { background: #f5f5f5; padding: 10px; border-radius: 5px; }
    </style>
</head>
<body>
    <h1>Quick Database Connection Test</h1>
    
    <?php
    // Common hosting database configurations
    $configs = [
        [
            'name' => 'Current Production Config',
            'host' => 'localhost',
            'user' => 'mcgkxyz_masterpop',
            'pass' => 'aA0109587045',
            'db' => 'mcgkxyz_timer_app'
        ],
        [
            'name' => 'Alternative cPanel Style',
            'host' => 'localhost',
            'user' => 'mcgkxyz_timer',
            'pass' => 'aA0109587045',
            'db' => 'mcgkxyz_timer_app'
        ],
        [
            'name' => 'Root Access (if available)',
            'host' => 'localhost',
            'user' => 'root',
            'pass' => '',
            'db' => 'mcgkxyz_timer_app'
        ]
    ];
    
    $working_config = null;
    
    foreach ($configs as $config) {
        echo "<h2>Testing: {$config['name']}</h2>";
        echo "<div class='info'>Host: {$config['host']}, User: {$config['user']}, DB: {$config['db']}</div>";
        
        try {
            $mysqli = new mysqli($config['host'], $config['user'], $config['pass'], $config['db']);
            
            if ($mysqli->connect_error) {
                echo "<div class='error'>❌ Connection failed: " . $mysqli->connect_error . "</div>";
                
                // Try without specifying database
                $mysqli2 = new mysqli($config['host'], $config['user'], $config['pass']);
                if (!$mysqli2->connect_error) {
                    echo "<div class='warning'>⚠️ Can connect without database. Checking available databases...</div>";
                    
                    $result = $mysqli2->query("SHOW DATABASES");
                    if ($result) {
                        echo "<div class='info'>Available databases:</div>";
                        echo "<ul>";
                        while ($row = $result->fetch_assoc()) {
                            $db_name = $row['Database'];
                            echo "<li>$db_name";
                            if (strpos($db_name, 'timer') !== false || strpos($db_name, 'mcgkxyz') !== false) {
                                echo " <strong>(Potential match!)</strong>";
                            }
                            echo "</li>";
                        }
                        echo "</ul>";
                    }
                    $mysqli2->close();
                }
                continue;
            }
            
            echo "<div class='success'>✅ Connection successful!</div>";
            $working_config = $config;
            
            // Test basic functionality
            $result = $mysqli->query("SELECT COUNT(*) as table_count FROM information_schema.tables WHERE table_schema = '{$config['db']}'");
            if ($result) {
                $row = $result->fetch_assoc();
                echo "<div class='info'>Database has {$row['table_count']} tables</div>";
            }
            
            // Check for timers table
            $result = $mysqli->query("SHOW TABLES LIKE 'timers'");
            if ($result && $result->num_rows > 0) {
                echo "<div class='success'>✅ Timers table exists</div>";
                
                // Check timer_type column
                $result = $mysqli->query("SHOW COLUMNS FROM timers LIKE 'timer_type'");
                if ($result && $result->num_rows > 0) {
                    echo "<div class='success'>✅ timer_type column exists</div>";
                } else {
                    echo "<div class='warning'>⚠️ timer_type column missing</div>";
                }
                
                // Count timers
                $result = $mysqli->query("SELECT COUNT(*) as count FROM timers");
                if ($result) {
                    $row = $result->fetch_assoc();
                    echo "<div class='info'>Timer count: {$row['count']}</div>";
                }
            } else {
                echo "<div class='error'>❌ Timers table not found</div>";
            }
            
            $mysqli->close();
            break; // Stop testing once we find a working config
            
        } catch (Exception $e) {
            echo "<div class='error'>❌ Exception: " . $e->getMessage() . "</div>";
        }
        
        echo "<hr>";
    }
    
    if ($working_config) {
        echo "<h2>✅ Working Configuration Found!</h2>";
        echo "<div class='success'>Use this configuration in your database files:</div>";
        echo "<pre>";
        echo "Host: {$working_config['host']}\n";
        echo "Username: {$working_config['user']}\n";
        echo "Password: {$working_config['pass']}\n";
        echo "Database: {$working_config['db']}\n";
        echo "</pre>";
        
        echo "<h3>Files to Update:</h3>";
        echo "<ul>";
        echo "<li><code>includes/db_connect.php</code></li>";
        echo "<li><code>api/db.php</code></li>";
        echo "</ul>";
        
        echo "<h3>Next Steps:</h3>";
        echo "<ol>";
        echo "<li>Update the database configuration files with the working credentials</li>";
        echo "<li>Test the main page: <a href='index.php'>index.php</a></li>";
        echo "<li>Test API endpoint: <a href='api/get_data.php'>api/get_data.php</a></li>";
        echo "</ol>";
        
    } else {
        echo "<h2>❌ No Working Configuration Found</h2>";
        echo "<div class='error'>Please check with your hosting provider for the correct database credentials.</div>";
        
        echo "<h3>Common Issues:</h3>";
        echo "<ul>";
        echo "<li>Database user doesn't exist</li>";
        echo "<li>Password is incorrect</li>";
        echo "<li>Database doesn't exist</li>";
        echo "<li>User doesn't have permissions</li>";
        echo "</ul>";
        
        echo "<h3>What to ask your hosting provider:</h3>";
        echo "<ul>";
        echo "<li>What are the correct MySQL database credentials?</li>";
        echo "<li>Does the database 'mcgkxyz_timer_app' exist?</li>";
        echo "<li>Does the user 'mcgkxyz_masterpop' have access to it?</li>";
        echo "</ul>";
    }
    ?>
    
    <h2>Server Information</h2>
    <div class="info">
        <strong>PHP Version:</strong> <?php echo phpversion(); ?><br>
        <strong>MySQL Extension:</strong> <?php echo extension_loaded('mysqli') ? 'Available' : 'Not Available'; ?><br>
        <strong>Server Software:</strong> <?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?>
    </div>
    
</body>
</html>

<?php
/**
 * Check available databases and find the correct meds2 database
 */

echo "<h2>Database Investigation</h2>\n";

try {
    // Connect to MySQL server without specifying database
    $host = 'localhost';
    $username = 'mcgkxyz_masterpop';
    $password = 'aA0109587045';

    echo "<p>Connecting to MySQL server...</p>\n";

    $pdo = new PDO(
        "mysql:host=$host;charset=utf8mb4",
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    echo "<p style='color: green;'>✅ Successfully connected to MySQL server!</p>\n";

    // List all databases
    $stmt = $pdo->query("SHOW DATABASES");
    $databases = $stmt->fetchAll(PDO::FETCH_COLUMN);

    echo "<h3>📊 Available Databases:</h3>\n";
    echo "<ul>\n";
    foreach ($databases as $db) {
        echo "<li><strong>$db</strong>";
        
        // Check if this looks like a meds database
        if (stripos($db, 'meds') !== false) {
            echo " <span style='color: green;'>← Potential meds database!</span>";
        }
        echo "</li>\n";
    }
    echo "</ul>\n";

    // Try to find meds-related databases
    $medsDbCandidates = array_filter($databases, function($db) {
        return stripos($db, 'meds') !== false;
    });

    if (!empty($medsDbCandidates)) {
        echo "<h3>🔍 Investigating Meds Databases:</h3>\n";
        
        foreach ($medsDbCandidates as $dbName) {
            echo "<h4>Database: $dbName</h4>\n";
            
            try {
                // Connect to this specific database
                $testPdo = new PDO(
                    "mysql:host=$host;dbname=$dbName;charset=utf8mb4",
                    $username,
                    $password,
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                );

                // Check for medlist table
                $stmt = $testPdo->query("SHOW TABLES LIKE 'medlist'");
                if ($stmt->rowCount() > 0) {
                    echo "<p style='color: green;'>✅ Has medlist table</p>\n";
                    
                    // Count medications
                    $stmt = $testPdo->query("SELECT COUNT(*) as total FROM medlist");
                    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                    echo "<p>📊 Total medications: <strong>$total</strong></p>\n";
                    
                    // Count open medications
                    $stmt = $testPdo->query("SELECT COUNT(*) as open_count FROM medlist WHERE status = 'open'");
                    $openCount = $stmt->fetch(PDO::FETCH_ASSOC)['open_count'];
                    echo "<p>📊 Open medications: <strong>$openCount</strong></p>\n";
                    
                    // Show sample medications
                    $stmt = $testPdo->query("SELECT name, status FROM medlist ORDER BY name LIMIT 5");
                    $samples = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    echo "<p><strong>Sample medications:</strong></p>\n";
                    echo "<ul>\n";
                    foreach ($samples as $med) {
                        echo "<li>{$med['name']} ({$med['status']})</li>\n";
                    }
                    echo "</ul>\n";
                    
                } else {
                    echo "<p style='color: red;'>❌ No medlist table found</p>\n";
                }

                // Check for med_prices table
                $stmt = $testPdo->query("SHOW TABLES LIKE 'med_prices'");
                if ($stmt->rowCount() > 0) {
                    echo "<p style='color: green;'>✅ Has med_prices table</p>\n";
                } else {
                    echo "<p style='color: orange;'>⚠️ No med_prices table</p>\n";
                }

            } catch (Exception $e) {
                echo "<p style='color: red;'>❌ Error accessing $dbName: " . $e->getMessage() . "</p>\n";
            }
            
            echo "<hr>\n";
        }
    }

    // Check the specific database we're trying to use
    echo "<h3>🎯 Checking Target Database: mcgkxyz_meds2</h3>\n";
    if (in_array('mcgkxyz_meds2', $databases)) {
        echo "<p style='color: green;'>✅ Database 'mcgkxyz_meds2' exists!</p>\n";
    } else {
        echo "<p style='color: red;'>❌ Database 'mcgkxyz_meds2' not found!</p>\n";
        echo "<p><strong>Available alternatives:</strong></p>\n";
        foreach ($medsDbCandidates as $candidate) {
            echo "<p>- $candidate</p>\n";
        }
    }

} catch (Exception $e) {
    echo "<p style='color: red;'>❌ <strong>Connection Error:</strong> " . $e->getMessage() . "</p>\n";
    echo "<p>This might indicate:</p>\n";
    echo "<ul>\n";
    echo "<li>MySQL server is not running</li>\n";
    echo "<li>Credentials are incorrect</li>\n";
    echo "<li>Server is not accessible</li>\n";
    echo "</ul>\n";
}
?>

<?php
// debug_meds2_connection.php - Diagnostic tool for mcgkxyz_meds2 database connection issues

// Display errors for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Pretty HTML output formatting
echo "<pre style='font-family: monospace; background-color: #f0f0f0; padding: 15px; border: 1px solid #ccc;'>";
echo "==================================\n";
echo "MEDS2 DATABASE CONNECTION TEST\n";
echo "==================================\n\n";

// Database connection parameters
$host = 'localhost';
$timer_db = 'mcgkxyz_timer_app';
$meds2_db = 'mcgkxyz_meds2';
$username = 'mcgkxyz_masterpop';
$password = 'aA0109587045';
$charset = 'utf8mb4';

// PDO options
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

// Test timer_app database connection
echo "TESTING CONNECTION TO TIMER APP DATABASE\n";
echo "---------------------------------------\n";
try {
    echo "Connecting to $timer_db... ";
    $pdo_timer = new PDO("mysql:host=$host;dbname=$timer_db;charset=$charset", $username, $password, $options);
    echo "SUCCESS!\n";
    
    // Test basic query
    echo "Running test query on purchase_logs table... ";
    $stmt = $pdo_timer->query("SELECT COUNT(*) as count FROM purchase_logs");
    $result = $stmt->fetch();
    echo "SUCCESS! Found {$result['count']} records.\n";
    
    // Check latest purchase
    echo "Getting latest purchase from $timer_db... ";
    $stmt = $pdo_timer->query("SELECT * FROM purchase_logs ORDER BY purchase_time DESC LIMIT 1");
    $latest = $stmt->fetch();
    if ($latest) {
        echo "SUCCESS!\n";
        echo "Latest purchase: {$latest['item_name_snapshot']} for \${$latest['price_paid']} on {$latest['purchase_time']}\n";
    } else {
        echo "No purchases found in timer_app database.\n";
    }
} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

echo "\n";

// Test meds2 database connection
echo "TESTING CONNECTION TO MEDS2 DATABASE\n";
echo "-----------------------------------\n";
try {
    echo "Connecting to $meds2_db... ";
    $pdo_meds2 = new PDO("mysql:host=$host;dbname=$meds2_db;charset=$charset", $username, $password, $options);
    echo "SUCCESS!\n";
    
    // Test if purchase_logs table exists
    echo "Checking if purchase_logs table exists... ";
    $stmt = $pdo_meds2->query("SHOW TABLES LIKE 'purchase_logs'");
    if ($stmt->rowCount() > 0) {
        echo "SUCCESS! Table exists.\n";
        
        // Get table structure
        echo "Getting table structure:\n";
        $stmt = $pdo_meds2->query("DESCRIBE purchase_logs");
        $columns = $stmt->fetchAll();
        foreach ($columns as $column) {
            echo "  - {$column['Field']} ({$column['Type']})\n";
        }
        
        // Check record count
        echo "Checking record count... ";
        $stmt = $pdo_meds2->query("SELECT COUNT(*) as count FROM purchase_logs");
        $result = $stmt->fetch();
        echo "Found {$result['count']} records.\n";
        
        // Check latest purchase
        echo "Getting latest purchase from $meds2_db... ";
        $stmt = $pdo_meds2->query("SELECT * FROM purchase_logs ORDER BY purchase_time DESC LIMIT 1");
        $latest = $stmt->fetch();
        if ($latest) {
            echo "SUCCESS!\n";
            echo "Latest purchase: {$latest['item_name_snapshot']} for \${$latest['price_paid']} on {$latest['purchase_time']}\n";
        } else {
            echo "No purchases found in meds2 database.\n";
        }
        
        // Get sample records
        echo "\nSample purchases from $meds2_db (most recent 5):\n";
        echo "------------------------------------------------\n";
        $stmt = $pdo_meds2->query("SELECT * FROM purchase_logs ORDER BY purchase_time DESC LIMIT 5");
        $samples = $stmt->fetchAll();
        if (count($samples) > 0) {
            echo sprintf("%-5s %-30s %-10s %-20s\n", "ID", "Item", "Price", "Purchase Time");
            echo str_repeat("-", 70) . "\n";
            foreach ($samples as $sample) {
                echo sprintf("%-5s %-30s %-10s %-20s\n", 
                    $sample['id'],
                    substr($sample['item_name_snapshot'], 0, 28),
                    '$' . number_format($sample['price_paid'], 2),
                    $sample['purchase_time']
                );
            }
        } else {
            echo "No sample records found.\n";
        }
    } else {
        echo "ERROR: purchase_logs table does not exist in $meds2_db database!\n";
    }
} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

echo "\n";

// Test cross-database query
echo "TESTING CROSS-DATABASE QUERY\n";
echo "---------------------------\n";
try {
    echo "Connecting to $timer_db as base database... ";
    $pdo = new PDO("mysql:host=$host;dbname=$timer_db;charset=$charset", $username, $password, $options);
    echo "SUCCESS!\n";
    
    echo "Running cross-database query... ";
    $stmt = $pdo->query("
        SELECT 
            pl.id, 
            pl.item_name_snapshot, 
            pl.price_paid, 
            pl.purchase_time
        FROM $meds2_db.purchase_logs pl
        ORDER BY pl.purchase_time DESC
        LIMIT 5
    ");
    
    $results = $stmt->fetchAll();
    if (count($results) > 0) {
        echo "SUCCESS! Found " . count($results) . " records.\n";
        echo "\nCross-database query results:\n";
        echo "-----------------------------\n";
        echo sprintf("%-5s %-30s %-10s %-20s\n", "ID", "Item", "Price", "Purchase Time");
        echo str_repeat("-", 70) . "\n";
        foreach ($results as $result) {
            echo sprintf("%-5s %-30s %-10s %-20s\n", 
                $result['id'],
                substr($result['item_name_snapshot'], 0, 28),
                '$' . number_format($result['price_paid'], 2),
                $result['purchase_time']
            );
        }
    } else {
        echo "No results found in cross-database query.\n";
    }
} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

echo "\n==================================\n";
echo "TEST COMPLETE\n";
echo "==================================\n";
echo "</pre>";

echo "<div style='margin: 20px;'>";
echo "<a href='bank.php' style='padding: 10px 15px; background-color: #4CAF50; color: white; text-decoration: none; border-radius: 4px;'>Go to Bank Page</a>";
echo "</div>";
?> 
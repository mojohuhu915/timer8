<?php
// Test database connection for production server
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h2>Timer8 Production Database Connection Test</h2>";
echo "<pre>";

// Database credentials from your config
$host = 'localhost';
$dbname = 'mcgkxyz_timer_app';
$username = 'mcgkxyz_masterpop';
$password = 'aA0109587045';

echo "Testing connection to database: $dbname\n";
echo "Host: $host\n";
echo "Username: $username\n";
echo "----------------------------------------\n";

try {
    // Test basic connection
    echo "1. Testing basic PDO connection...\n";
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    echo "✓ PDO connection successful!\n\n";

    // Test if key tables exist
    echo "2. Checking if required tables exist...\n";
    $required_tables = ['timers', 'levels', 'timer_logs', 'timer_sessions', 'settings'];
    
    foreach ($required_tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "✓ Table '$table' exists\n";
        } else {
            echo "✗ Table '$table' MISSING\n";
        }
    }
    
    echo "\n3. Testing basic data queries...\n";
    
    // Test levels table
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM levels");
        $result = $stmt->fetch();
        echo "✓ Levels table has {$result['count']} records\n";
    } catch (Exception $e) {
        echo "✗ Error querying levels table: " . $e->getMessage() . "\n";
    }
    
    // Test timers table
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM timers");
        $result = $stmt->fetch();
        echo "✓ Timers table has {$result['count']} records\n";
    } catch (Exception $e) {
        echo "✗ Error querying timers table: " . $e->getMessage() . "\n";
    }
    
    echo "\n4. Testing API database include...\n";
    try {
        include_once 'api/db.php';
        echo "✓ API db.php included successfully\n";
    } catch (Exception $e) {
        echo "✗ Error including api/db.php: " . $e->getMessage() . "\n";
    }
    
    echo "\n----------------------------------------\n";
    echo "Database connection test completed!\n";
    
} catch (PDOException $e) {
    echo "✗ Database connection FAILED!\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo "Error Code: " . $e->getCode() . "\n";
    
    // Check if it's a database not found error
    if (strpos($e->getMessage(), 'Unknown database') !== false) {
        echo "\n🔧 SOLUTION: Database '$dbname' does not exist.\n";
        echo "You need to create the database or run the setup script.\n";
    } elseif (strpos($e->getMessage(), 'Access denied') !== false) {
        echo "\n🔧 SOLUTION: Database credentials are incorrect.\n";
        echo "Check username/password in the database configuration.\n";
    }
}

echo "</pre>";
?>

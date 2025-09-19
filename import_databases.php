<?php
// Import database SQL files for timer8 and hub systems
ini_set('display_errors', 1);
error_reporting(E_ALL);
set_time_limit(300); // 5 minutes timeout for large imports

echo "<h2>Database Import Script</h2>";
echo "<pre>";

// Database credentials
$host = 'localhost';
$username = 'mcgkxyz_masterpop';
$password = 'aA0109587045';

echo "Starting database import process...\n";
echo "Host: $host\n";
echo "Username: $username\n";
echo "----------------------------------------\n";

try {
    // Connect to MySQL server (without specifying database)
    echo "1. Connecting to MySQL server...\n";
    $pdo = new PDO(
        "mysql:host=$host;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    echo "✓ Connected to MySQL server\n\n";

    // Function to import SQL file
    function importSQLFile($pdo, $database_name, $sql_file_path) {
        echo "Importing $sql_file_path into database '$database_name'...\n";
        
        // Check if SQL file exists
        if (!file_exists($sql_file_path)) {
            throw new Exception("SQL file not found: $sql_file_path");
        }
        
        // Read SQL file
        $sql_content = file_get_contents($sql_file_path);
        if ($sql_content === false) {
            throw new Exception("Failed to read SQL file: $sql_file_path");
        }
        
        echo "✓ SQL file read successfully (" . number_format(strlen($sql_content)) . " bytes)\n";
        
        // Create database if it doesn't exist
        echo "Creating database '$database_name' if it doesn't exist...\n";
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$database_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        echo "✓ Database '$database_name' ready\n";
        
        // Use the database
        $pdo->exec("USE `$database_name`");
        echo "✓ Using database '$database_name'\n";
        
        // Split SQL into individual statements
        $statements = array_filter(
            array_map('trim', explode(';', $sql_content)),
            function($stmt) {
                return !empty($stmt) && !preg_match('/^(--|\/\*|\s*$)/', $stmt);
            }
        );
        
        echo "Executing " . count($statements) . " SQL statements...\n";
        
        $executed = 0;
        $errors = 0;
        
        foreach ($statements as $statement) {
            try {
                if (trim($statement)) {
                    $pdo->exec($statement);
                    $executed++;
                }
            } catch (PDOException $e) {
                $errors++;
                // Log error but continue with other statements
                echo "⚠ Warning: " . substr($e->getMessage(), 0, 100) . "...\n";
            }
        }
        
        echo "✓ Import completed: $executed statements executed, $errors errors\n";
        return ['executed' => $executed, 'errors' => $errors];
    }

    // Import timer app database
    echo "2. Importing Timer App Database...\n";
    $timer_result = importSQLFile($pdo, 'mcgkxyz_timer_app', '../mcgkxyz_timer_app.sql');
    echo "\n";

    // Import hub database
    echo "3. Importing Hub Database...\n";
    $hub_result = importSQLFile($pdo, 'mcgkxyz_hub', '../mcgkxyz_hub.sql');
    echo "\n";

    // Test connections to both databases
    echo "4. Testing database connections...\n";
    
    // Test timer app database
    try {
        $pdo->exec("USE mcgkxyz_timer_app");
        $stmt = $pdo->query("SHOW TABLES");
        $timer_tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        echo "✓ Timer app database: " . count($timer_tables) . " tables found\n";
        echo "  Tables: " . implode(', ', array_slice($timer_tables, 0, 5)) . 
             (count($timer_tables) > 5 ? '...' : '') . "\n";
    } catch (Exception $e) {
        echo "✗ Timer app database test failed: " . $e->getMessage() . "\n";
    }
    
    // Test hub database
    try {
        $pdo->exec("USE mcgkxyz_hub");
        $stmt = $pdo->query("SHOW TABLES");
        $hub_tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        echo "✓ Hub database: " . count($hub_tables) . " tables found\n";
        echo "  Tables: " . implode(', ', array_slice($hub_tables, 0, 5)) . 
             (count($hub_tables) > 5 ? '...' : '') . "\n";
    } catch (Exception $e) {
        echo "✗ Hub database test failed: " . $e->getMessage() . "\n";
    }

    echo "\n----------------------------------------\n";
    echo "✅ Database import process completed!\n";
    echo "Timer App: {$timer_result['executed']} statements, {$timer_result['errors']} errors\n";
    echo "Hub: {$hub_result['executed']} statements, {$hub_result['errors']} errors\n";
    echo "\nNext steps:\n";
    echo "1. Test timer8 system: https://jackpplmon.store/timer8/\n";
    echo "2. Test API endpoints: https://jackpplmon.store/timer8/test_api_endpoints.php\n";
    echo "3. Test hub system: https://jackpplmon.store/hub/\n";

} catch (Exception $e) {
    echo "❌ Database import FAILED!\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
}

echo "</pre>";
?>

<?php
// Debug version of manage_timers.php to identify issues
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h2>Debug Manage Timers</h2>";
echo "<pre>";

echo "1. Testing session check...\n";
try {
    if (file_exists('includes/session_check.php')) {
        require_once 'includes/session_check.php';
        echo "✓ Session check included successfully\n";
    } else {
        echo "⚠ Session check file not found, skipping...\n";
    }
} catch (Exception $e) {
    echo "✗ Session check error: " . $e->getMessage() . "\n";
}

echo "\n2. Testing database connection...\n";
try {
    require_once 'api/db.php';
    echo "✓ Database connection successful\n";
    
    if (isset($pdo) && $pdo instanceof PDO) {
        echo "✓ PDO object exists\n";
    } else {
        echo "✗ PDO object not found\n";
    }
} catch (Exception $e) {
    echo "✗ Database connection error: " . $e->getMessage() . "\n";
}

echo "\n3. Testing timezone config...\n";
try {
    include_once 'timezone_config.php';
    echo "✓ Timezone config included successfully\n";
    echo "Current timezone: " . date_default_timezone_get() . "\n";
} catch (Exception $e) {
    echo "✗ Timezone config error: " . $e->getMessage() . "\n";
}

echo "\n4. Testing timers query...\n";
try {
    $stmt = $pdo->query("
        SELECT 
            t.id, t.name, t.timer_type, t.multiplier, t.is_running,
            t.accumulated_seconds, t.current_level,
            l.rank_name, l.reward_rate_per_hour
        FROM timers t
        LEFT JOIN levels l ON t.current_level = l.level
        ORDER BY t.name ASC
        LIMIT 5
    ");
    
    if ($stmt === false) {
        $errorInfo = $pdo->errorInfo();
        echo "✗ Query failed: " . print_r($errorInfo, true) . "\n";
    } else {
        $timers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "✓ Query successful\n";
        echo "Found " . count($timers) . " timers:\n";
        foreach ($timers as $timer) {
            echo "  - Timer {$timer['id']}: {$timer['name']} (Type: {$timer['timer_type']}, Multiplier: {$timer['multiplier']})\n";
        }
    }
} catch (Exception $e) {
    echo "✗ Query error: " . $e->getMessage() . "\n";
}

echo "\n5. Testing settings query...\n";
try {
    $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'difficulty_multiplier'");
    $stmt->execute();
    $difficulty_multiplier = (float)($stmt->fetchColumn() ?: 1.0);
    echo "✓ Settings query successful\n";
    echo "Difficulty multiplier: $difficulty_multiplier\n";
} catch (Exception $e) {
    echo "✗ Settings query error: " . $e->getMessage() . "\n";
}

echo "\n6. Testing file permissions...\n";
$files_to_check = [
    'manage_timers.php',
    'api/db.php',
    'timezone_config.php',
    'includes/session_check.php'
];

foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        $perms = substr(sprintf('%o', fileperms($file)), -4);
        echo "✓ $file: $perms (exists)\n";
    } else {
        echo "✗ $file: not found\n";
    }
}

echo "\n----------------------------------------\n";
echo "Debug completed!\n";
echo "If all tests pass, the issue might be with the HTML output or session handling.\n";

echo "</pre>";
?>

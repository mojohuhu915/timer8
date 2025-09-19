<?php
// Fix timers table structure - add missing columns
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h2>Fix Timers Table Structure</h2>";
echo "<pre>";

try {
    require_once 'api/db.php';
    echo "✓ Database connection successful\n";
    
    echo "\n1. Checking current timers table structure...\n";
    $stmt = $pdo->query("DESCRIBE timers");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $existing_columns = [];
    foreach ($columns as $column) {
        $existing_columns[] = $column['Field'];
        echo "  - {$column['Field']} ({$column['Type']})\n";
    }
    
    echo "\n2. Adding missing columns...\n";
    
    // Check and add timer_type column
    if (!in_array('timer_type', $existing_columns)) {
        echo "Adding timer_type column...\n";
        $pdo->exec("ALTER TABLE timers ADD COLUMN timer_type ENUM('earning', 'consuming') DEFAULT 'earning' AFTER is_pinned");
        echo "✓ timer_type column added\n";
    } else {
        echo "✓ timer_type column already exists\n";
    }
    
    // Check and add multiplier column
    if (!in_array('multiplier', $existing_columns)) {
        echo "Adding multiplier column...\n";
        $pdo->exec("ALTER TABLE timers ADD COLUMN multiplier DECIMAL(3,2) DEFAULT 1.00 AFTER timer_type");
        echo "✓ multiplier column added\n";
    } else {
        echo "✓ multiplier column already exists\n";
    }
    
    echo "\n3. Updating existing timers with default values...\n";
    
    // Set default timer_type for existing timers
    $stmt = $pdo->prepare("UPDATE timers SET timer_type = 'earning' WHERE timer_type IS NULL OR timer_type = ''");
    $stmt->execute();
    $updated_type = $stmt->rowCount();
    echo "✓ Updated timer_type for $updated_type timers\n";
    
    // Set default multiplier for existing timers
    $stmt = $pdo->prepare("UPDATE timers SET multiplier = 1.00 WHERE multiplier IS NULL OR multiplier = 0");
    $stmt->execute();
    $updated_multiplier = $stmt->rowCount();
    echo "✓ Updated multiplier for $updated_multiplier timers\n";
    
    echo "\n4. Verifying updated table structure...\n";
    $stmt = $pdo->query("DESCRIBE timers");
    $updated_columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($updated_columns as $column) {
        if (in_array($column['Field'], ['timer_type', 'multiplier'])) {
            echo "✓ {$column['Field']}: {$column['Type']} (Default: {$column['Default']})\n";
        }
    }
    
    echo "\n5. Testing the fixed query...\n";
    $sql = "
        SELECT
            t.id, t.name, t.accumulated_seconds, t.start_time, t.is_running,
            t.current_level, t.notified_level, t.is_pinned, t.timer_type, t.multiplier,
            l_curr.rank_name, l_curr.reward_rate_per_hour,
            COALESCE(tl.total_earned, 0.000000) AS total_earned
        FROM timers t
        LEFT JOIN levels l_curr ON t.current_level = l_curr.level
        LEFT JOIN (
            SELECT timer_id, SUM(earned_amount) as total_earned
            FROM timer_logs
            GROUP BY timer_id
        ) tl ON t.id = tl.timer_id
        ORDER BY
            t.is_pinned DESC,
            t.is_running DESC,
            t.accumulated_seconds DESC
        LIMIT 3
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $timers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "✓ Query executed successfully\n";
    echo "Found " . count($timers) . " timers:\n";
    foreach ($timers as $timer) {
        echo "  - Timer {$timer['id']}: {$timer['name']} (Type: {$timer['timer_type']}, Multiplier: {$timer['multiplier']})\n";
    }
    
    echo "\n----------------------------------------\n";
    echo "✅ Timers table structure fixed successfully!\n";
    echo "\nNext steps:\n";
    echo "1. Test the API: https://jackpplmon.store/timer8/api/get_data.php\n";
    echo "2. Test the main page: https://jackpplmon.store/timer8/\n";

} catch (Exception $e) {
    echo "❌ Error fixing timers table!\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
}

echo "</pre>";
?>

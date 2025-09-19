<?php
// Debug script to diagnose get_data.php issues
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h2>Debug get_data.php API</h2>";
echo "<pre>";

echo "1. Testing timezone_config.php include...\n";
try {
    include_once 'timezone_config.php';
    echo "✓ timezone_config.php included successfully\n";
    echo "Current timezone: " . date_default_timezone_get() . "\n";
    echo "Current time: " . date('Y-m-d H:i:s') . "\n";
} catch (Exception $e) {
    echo "✗ Error including timezone_config.php: " . $e->getMessage() . "\n";
}

echo "\n2. Testing database connection...\n";
try {
    require_once 'api/db.php';
    echo "✓ Database connection successful\n";
    
    // Test if PDO object exists
    if (isset($pdo) && $pdo instanceof PDO) {
        echo "✓ PDO object exists\n";
        
        // Test basic query
        $stmt = $pdo->query("SELECT 1 as test");
        if ($stmt) {
            echo "✓ Basic query successful\n";
        } else {
            echo "✗ Basic query failed\n";
        }
    } else {
        echo "✗ PDO object not found\n";
    }
} catch (Exception $e) {
    echo "✗ Database connection error: " . $e->getMessage() . "\n";
}

echo "\n3. Testing levels table query...\n";
try {
    $stmt_all_levels = $pdo->query("SELECT level, hours_required, rank_name, reward_rate_per_hour FROM levels ORDER BY level ASC LIMIT 5");
    
    if ($stmt_all_levels === false) {
        $errorInfo = $pdo->errorInfo();
        echo "✗ Levels query failed: " . print_r($errorInfo, true) . "\n";
    } else {
        $levels = $stmt_all_levels->fetchAll(PDO::FETCH_ASSOC);
        echo "✓ Levels query successful\n";
        echo "Found " . count($levels) . " levels (showing first 5)\n";
        foreach ($levels as $level) {
            echo "  Level {$level['level']}: {$level['rank_name']}, {$level['hours_required']}h, {$level['reward_rate_per_hour']}/hr\n";
        }
    }
} catch (Exception $e) {
    echo "✗ Levels query error: " . $e->getMessage() . "\n";
}

echo "\n4. Testing timers table query...\n";
try {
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
        LIMIT 5
    ";
    
    $stmt_timers = $pdo->prepare($sql);
    $stmt_timers->execute();
    
    if ($stmt_timers === false) {
        $errorInfo = $pdo->errorInfo();
        echo "✗ Timers query failed: " . print_r($errorInfo, true) . "\n";
    } else {
        $timers = $stmt_timers->fetchAll(PDO::FETCH_ASSOC);
        echo "✓ Timers query successful\n";
        echo "Found " . count($timers) . " timers\n";
        foreach ($timers as $timer) {
            echo "  Timer {$timer['id']}: {$timer['name']}, Level {$timer['current_level']}, Running: " . ($timer['is_running'] ? 'Yes' : 'No') . "\n";
        }
    }
} catch (Exception $e) {
    echo "✗ Timers query error: " . $e->getMessage() . "\n";
}

echo "\n5. Testing settings table query...\n";
try {
    $stmt_difficulty = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'difficulty_multiplier'");
    $stmt_difficulty->execute();
    $difficulty_value = $stmt_difficulty->fetchColumn();
    
    echo "✓ Settings query successful\n";
    echo "Difficulty multiplier: " . ($difficulty_value ?: 'not set (will default to 1.0)') . "\n";
} catch (Exception $e) {
    echo "✗ Settings query error: " . $e->getMessage() . "\n";
}

echo "\n6. Testing balance calculation...\n";
try {
    if (function_exists('calculateDynamicBalance')) {
        $balance = calculateDynamicBalance($pdo);
        echo "✓ Balance calculation successful: $balance\n";
    } else {
        echo "✗ calculateDynamicBalance function not found\n";
    }
} catch (Exception $e) {
    echo "✗ Balance calculation error: " . $e->getMessage() . "\n";
}

echo "\n7. Simulating full get_data.php response...\n";
try {
    // Simulate the main logic from get_data.php
    $response = ['status' => 'error'];
    
    // Settings
    $stmt_difficulty = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'difficulty_multiplier'");
    $stmt_difficulty->execute();
    $difficulty_value = $stmt_difficulty->fetchColumn();
    $difficulty_multiplier = (is_numeric($difficulty_value) && $difficulty_value > 0) ? (float)$difficulty_value : 1.0;
    
    // Levels
    $stmt_all_levels = $pdo->query("SELECT level, hours_required, rank_name, reward_rate_per_hour FROM levels ORDER BY level ASC");
    $levels_config_map = $stmt_all_levels->fetchAll(PDO::FETCH_ASSOC | PDO::FETCH_UNIQUE);
    
    if (empty($levels_config_map)) {
        throw new Exception("Levels table is empty");
    }
    
    // Timers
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
    ";
    
    $stmt_timers = $pdo->prepare($sql);
    $stmt_timers->execute();
    $timers_raw = $stmt_timers->fetchAll(PDO::FETCH_ASSOC);
    
    // Transform timers
    $timers_keyed = [];
    foreach ($timers_raw as $timer) {
        $timer_id = (string)$timer['id'];
        $timer['is_running'] = (int)$timer['is_running'];
        $timer['is_pinned'] = (int)$timer['is_pinned'];
        $timer['accumulated_seconds'] = (float)$timer['accumulated_seconds'];
        $timer['current_level'] = (int)$timer['current_level'];
        $timer['total_earned'] = (float)$timer['total_earned'];
        $timers_keyed[$timer_id] = $timer;
    }
    
    // Balance
    $bank_balance = calculateDynamicBalance($pdo);
    
    // Running count
    $running_count = 0;
    foreach ($timers_keyed as $timer) {
        if ($timer['is_running']) {
            $running_count++;
        }
    }
    
    $response = [
        'status' => 'success',
        'timers' => $timers_keyed,
        'bank_balance' => $bank_balance,
        'difficulty_multiplier' => $difficulty_multiplier,
        'levels' => $levels_config_map,
        'running_count' => $running_count
    ];
    
    echo "✓ Full simulation successful\n";
    echo "Response status: " . $response['status'] . "\n";
    echo "Timers count: " . count($response['timers']) . "\n";
    echo "Bank balance: " . $response['bank_balance'] . "\n";
    echo "Levels count: " . count($response['levels']) . "\n";
    echo "Running timers: " . $response['running_count'] . "\n";
    
} catch (Exception $e) {
    echo "✗ Full simulation failed: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
}

echo "\n----------------------------------------\n";
echo "Debug completed!\n";

echo "</pre>";
?>

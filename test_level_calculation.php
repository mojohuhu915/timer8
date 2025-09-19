<?php
// Test script to verify level calculation logic
require_once 'api/db.php';
require_once 'includes/level_functions.php';

echo "<h2>Timer Level Calculation Test</h2>\n";

try {
    // Get current difficulty
    $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'difficulty_multiplier'");
    $stmt->execute();
    $difficulty_multiplier = (float)$stmt->fetchColumn();
    echo "<p><strong>Current Difficulty Multiplier:</strong> $difficulty_multiplier</p>\n";
    
    // Load levels configuration
    $levels_config_map = [];
    $stmt = $pdo->query("SELECT level, hours_required, rank_name, reward_rate_per_hour FROM levels ORDER BY level ASC");
    $levels_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($levels_data as $level_data) {
        $levels_config_map[(int)$level_data['level']] = $level_data;
    }
    echo "<p><strong>Loaded Levels:</strong> " . count($levels_config_map) . "</p>\n";
    
    // Get the AI Learning timer specifically
    $stmt = $pdo->prepare("SELECT id, name, accumulated_seconds, current_level FROM timers WHERE name LIKE '%AI Learning%' OR name LIKE '%AI%' LIMIT 1");
    $stmt->execute();
    $timer = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($timer) {
        $timer_id = $timer['id'];
        $timer_name = $timer['name'];
        $accumulated_seconds = (float)$timer['accumulated_seconds'];
        $current_level = (int)$timer['current_level'];
        $total_hours = $accumulated_seconds / 3600.0;
        
        echo "<h3>Timer: {$timer_name} (ID: {$timer_id})</h3>\n";
        echo "<p><strong>Accumulated Seconds:</strong> $accumulated_seconds</p>\n";
        echo "<p><strong>Total Hours:</strong> " . round($total_hours, 4) . "</p>\n";
        echo "<p><strong>Current Level in DB:</strong> $current_level</p>\n";
        
        // Calculate what level it should be
        $calculated_level = getLevelForHours($total_hours, $levels_config_map, $difficulty_multiplier);
        echo "<p><strong>Calculated Level:</strong> $calculated_level</p>\n";
        
        if ($calculated_level != $current_level) {
            echo "<p style='color: red;'><strong>MISMATCH!</strong> Timer should be level $calculated_level but is currently level $current_level</p>\n";
            
            // Show level requirements around the current level
            echo "<h4>Level Requirements (with current difficulty):</h4>\n";
            echo "<table border='1' style='border-collapse: collapse;'>\n";
            echo "<tr><th>Level</th><th>Base Hours</th><th>Effective Hours (with difficulty)</th><th>Timer Qualifies?</th></tr>\n";
            
            for ($level = max(1, $current_level - 3); $level <= min(100, $current_level + 3); $level++) {
                if (isset($levels_config_map[$level])) {
                    $base_hours = (float)$levels_config_map[$level]['hours_required'];
                    $effective_hours = ($level == 1) ? 0.0 : round($base_hours * $difficulty_multiplier, 6);
                    $qualifies = ($total_hours >= $effective_hours) ? "YES" : "NO";
                    $style = ($level == $current_level) ? "background-color: yellow;" : "";
                    $style .= ($level == $calculated_level) ? "background-color: lightgreen;" : "";
                    
                    echo "<tr style='$style'><td>$level</td><td>$base_hours</td><td>$effective_hours</td><td>$qualifies</td></tr>\n";
                }
            }
            echo "</table>\n";
            echo "<p><em>Yellow = Current level in DB, Green = Calculated correct level</em></p>\n";
            
        } else {
            echo "<p style='color: green;'><strong>CORRECT!</strong> Timer level matches calculation</p>\n";
        }
        
    } else {
        echo "<p>No AI Learning timer found. Showing all timers:</p>\n";
        
        // Show all timers
        $stmt = $pdo->query("SELECT id, name, accumulated_seconds, current_level FROM timers ORDER BY id");
        $timers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table border='1' style='border-collapse: collapse;'>\n";
        echo "<tr><th>ID</th><th>Name</th><th>Hours</th><th>Current Level</th><th>Calculated Level</th><th>Status</th></tr>\n";
        
        foreach ($timers as $timer) {
            $total_hours = $timer['accumulated_seconds'] / 3600.0;
            $calculated_level = getLevelForHours($total_hours, $levels_config_map, $difficulty_multiplier);
            $status = ($calculated_level == $timer['current_level']) ? "OK" : "MISMATCH";
            $style = ($status == "MISMATCH") ? "background-color: #ffcccc;" : "";
            
            echo "<tr style='$style'>";
            echo "<td>{$timer['id']}</td>";
            echo "<td>{$timer['name']}</td>";
            echo "<td>" . round($total_hours, 2) . "</td>";
            echo "<td>{$timer['current_level']}</td>";
            echo "<td>$calculated_level</td>";
            echo "<td>$status</td>";
            echo "</tr>\n";
        }
        echo "</table>\n";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>\n";
}
?>

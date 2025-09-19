<?php
// Utility script to manually fix all timer levels based on current difficulty
require_once 'api/db.php';
require_once 'includes/level_functions.php';

echo "<h2>Fix Timer Levels Utility</h2>\n";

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

    // Get all timers
    $stmt = $pdo->query("SELECT id, name, accumulated_seconds, current_level FROM timers");
    $timers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<p><strong>Found Timers:</strong> " . count($timers) . "</p>\n";

    if (isset($_POST['fix_levels'])) {
        echo "<h3>Fixing Timer Levels...</h3>\n";

        $pdo->beginTransaction();
        $updated_count = 0;
        $changes = [];

        // Prepare the update statement once outside the loop using positional parameters
        $update_stmt = $pdo->prepare("UPDATE timers SET current_level = ?, notified_level = ? WHERE id = ?");

        foreach ($timers as $timer) {
            $timer_id = $timer['id'];
            $timer_name = $timer['name'];
            $accumulated_seconds = (float)$timer['accumulated_seconds'];
            $current_level = (int)$timer['current_level'];

            $total_hours = $accumulated_seconds / 3600.0;
            $calculated_level = getLevelForHours($total_hours, $levels_config_map, $difficulty_multiplier);

            if ($calculated_level != $current_level) {
                // Update the timer level using positional parameters
                $update_stmt->execute([$calculated_level, $calculated_level, $timer_id]);

                $updated_count++;
                $changes[] = [
                    'id' => $timer_id,
                    'name' => $timer_name,
                    'hours' => round($total_hours, 4),
                    'old_level' => $current_level,
                    'new_level' => $calculated_level
                ];

                echo "<p>Updated Timer '$timer_name' (ID: $timer_id): Level $current_level → $calculated_level (Hours: " . round($total_hours, 4) . ")</p>\n";
            }
        }

        $pdo->commit();

        echo "<h3>Summary</h3>\n";
        echo "<p><strong>Total timers updated:</strong> $updated_count</p>\n";

        if ($updated_count > 0) {
            echo "<p style='color: green;'>All timer levels have been corrected!</p>\n";
        } else {
            echo "<p style='color: blue;'>All timer levels were already correct.</p>\n";
        }

    } else {
        // Show preview of what would be changed
        echo "<h3>Preview of Changes</h3>\n";
        echo "<table border='1' style='border-collapse: collapse;'>\n";
        echo "<tr><th>ID</th><th>Name</th><th>Hours</th><th>Current Level</th><th>Should Be Level</th><th>Action Needed</th></tr>\n";

        $needs_fixing = 0;

        foreach ($timers as $timer) {
            $total_hours = $timer['accumulated_seconds'] / 3600.0;
            $calculated_level = getLevelForHours($total_hours, $levels_config_map, $difficulty_multiplier);
            $needs_change = ($calculated_level != $timer['current_level']);

            if ($needs_change) $needs_fixing++;

            $style = $needs_change ? "background-color: #ffcccc;" : "";
            $action = $needs_change ? "UPDATE" : "OK";

            echo "<tr style='$style'>";
            echo "<td>{$timer['id']}</td>";
            echo "<td>{$timer['name']}</td>";
            echo "<td>" . round($total_hours, 2) . "</td>";
            echo "<td>{$timer['current_level']}</td>";
            echo "<td>$calculated_level</td>";
            echo "<td>$action</td>";
            echo "</tr>\n";
        }
        echo "</table>\n";

        echo "<p><strong>Timers needing level correction:</strong> $needs_fixing</p>\n";

        if ($needs_fixing > 0) {
            echo "<form method='post'>\n";
            echo "<button type='submit' name='fix_levels' value='1' style='background-color: #ff6b6b; color: white; padding: 10px 20px; border: none; border-radius: 5px; font-size: 16px;'>Fix All Timer Levels</button>\n";
            echo "</form>\n";
            echo "<p><em>This will update the database to correct all timer levels based on their accumulated hours and current difficulty.</em></p>\n";
        }
    }

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>\n";
}
?>

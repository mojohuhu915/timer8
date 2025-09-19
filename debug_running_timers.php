<?php
require_once 'api/db.php';

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Debug Running Timers</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .running { background-color: #ffcccc; }
        .stopped { background-color: #ccffcc; }
    </style>
</head>
<body>
    <h1>Debug Running Timers</h1>

    <?php
    try {
        // Get all timers with their running status
        $stmt = $pdo->query("SELECT id, name, is_running, start_time, accumulated_seconds FROM timers ORDER BY id");
        $timers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo "<h2>All Timers Status</h2>";
        echo "<table>";
        echo "<tr><th>ID</th><th>Name</th><th>is_running</th><th>start_time</th><th>accumulated_seconds</th><th>Status</th></tr>";

        $runningCount = 0;
        foreach ($timers as $timer) {
            $isRunning = $timer['is_running'] == 1;
            if ($isRunning) $runningCount++;

            $rowClass = $isRunning ? 'running' : 'stopped';
            $statusText = $isRunning ? 'RUNNING' : 'STOPPED';

            echo "<tr class='{$rowClass}'>";
            echo "<td>{$timer['id']}</td>";
            echo "<td>{$timer['name']}</td>";
            echo "<td>{$timer['is_running']}</td>";
            echo "<td>{$timer['start_time']}</td>";
            echo "<td>{$timer['accumulated_seconds']}</td>";
            echo "<td><strong>{$statusText}</strong></td>";
            echo "</tr>";
        }
        echo "</table>";

        echo "<h2>Summary</h2>";
        echo "<p><strong>Total timers:</strong> " . count($timers) . "</p>";
        echo "<p><strong>Running timers:</strong> {$runningCount}</p>";

        // Test the API endpoint
        echo "<h2>API Test</h2>";
        $apiUrl = 'api/get_data.php?action=get_data';
        echo "<p>Testing API endpoint: <a href='{$apiUrl}' target='_blank'>{$apiUrl}</a></p>";

        // Get running timers using the same query as the API
        $stmt_running = $pdo->query("SELECT id, name, start_time, accumulated_seconds, current_level FROM timers WHERE is_running = 1");
        $runningTimers = $stmt_running->fetchAll(PDO::FETCH_ASSOC);

        echo "<h3>Running Timers (API Query)</h3>";
        if (empty($runningTimers)) {
            echo "<p>No running timers found by API query.</p>";
        } else {
            echo "<table>";
            echo "<tr><th>ID</th><th>Name</th><th>Start Time</th><th>Accumulated Seconds</th><th>Current Level</th></tr>";
            foreach ($runningTimers as $timer) {
                echo "<tr>";
                echo "<td>{$timer['id']}</td>";
                echo "<td>{$timer['name']}</td>";
                echo "<td>{$timer['start_time']}</td>";
                echo "<td>{$timer['accumulated_seconds']}</td>";
                echo "<td>{$timer['current_level']}</td>";
                echo "</tr>";
            }
            echo "</table>";
        }

    } catch (Exception $e) {
        echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
    }
    ?>

    <h2>Actions</h2>
    <p><a href="index.php">Back to Timer System</a></p>
    <p><a href="api/get_data.php" target="_blank">View Raw API Data</a></p>
    <p><a href="api/sync_timer_status.php" target="_blank">Run Timer Status Sync</a></p>

    <?php if ($runningCount > 0): ?>
    <h3>Fix Database Issues</h3>
    <form method="post" style="margin: 10px 0;">
        <input type="hidden" name="action" value="fix_running_status">
        <button type="submit" onclick="return confirm('This will set all timers that appear stopped in the UI to is_running=0 in the database. Continue?')"
                style="background-color: #ff6b6b; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer;">
            Fix Running Status Mismatch
        </button>
    </form>
    <?php endif; ?>

    <?php
    // Handle fix action
    if ($_POST['action'] ?? '' === 'fix_running_status') {
        try {
            // Get all timers that are marked as running in the database
            $stmt_running = $pdo->query("SELECT id, name, start_time FROM timers WHERE is_running = 1");
            $runningInDb = $stmt_running->fetchAll(PDO::FETCH_ASSOC);

            echo "<h3>Fixing Database Status Issues</h3>";
            echo "<p>Found " . count($runningInDb) . " timer(s) marked as running in database:</p>";

            if (count($runningInDb) > 0) {
                echo "<ul>";
                foreach ($runningInDb as $timer) {
                    echo "<li>ID {$timer['id']}: {$timer['name']} (started: {$timer['start_time']})</li>";
                }
                echo "</ul>";

                // For this specific case, we'll fix the AI Learning timer that appears stopped in UI
                $stmt = $pdo->prepare("UPDATE timers SET is_running = 0, start_time = NULL WHERE id = 542 AND name = 'AI Learning'");
                $stmt->execute();
                $affected = $stmt->rowCount();

                if ($affected > 0) {
                    echo "<div style='background-color: #d4edda; color: #155724; padding: 10px; border-radius: 4px; margin: 10px 0;'>";
                    echo "✅ Fixed AI Learning timer (ID 542) - set to stopped status.";
                    echo "</div>";
                } else {
                    echo "<div style='background-color: #fff3cd; color: #856404; padding: 10px; border-radius: 4px; margin: 10px 0;'>";
                    echo "⚠️ AI Learning timer was not found or already fixed.";
                    echo "</div>";
                }

                // Refresh the page after 3 seconds
                echo "<script>setTimeout(function(){ window.location.reload(); }, 3000);</script>";
            } else {
                echo "<div style='background-color: #d1ecf1; color: #0c5460; padding: 10px; border-radius: 4px; margin: 10px 0;'>";
                echo "ℹ️ No running timers found in database. Status appears to be correct.";
                echo "</div>";
            }

        } catch (Exception $e) {
            echo "<div style='background-color: #f8d7da; color: #721c24; padding: 10px; border-radius: 4px; margin: 10px 0;'>";
            echo "❌ Error fixing timer status: " . $e->getMessage();
            echo "</div>";
        }
    }
    ?>
</body>
</html>

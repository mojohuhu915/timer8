<?php
/**
 * Timer Status Synchronization Utility
 *
 * This script checks for and fixes timer status synchronization issues
 * where the database shows timers as running but they appear stopped in the UI.
 */

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

$response = ['status' => 'error', 'message' => 'Unknown error'];

try {
    require_once 'db.php';
} catch (Exception $e) {
    $response = [
        'status' => 'error',
        'message' => 'Database connection failed: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ];
    echo json_encode($response, JSON_PRETTY_PRINT);
    exit;
}

try {
    // Get all timers marked as running in the database
    $stmt = $pdo->query("
        SELECT id, name, start_time, accumulated_seconds, current_level
        FROM timers
        WHERE is_running = 1
        ORDER BY start_time ASC
    ");
    $runningTimers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $issues = [];
    $fixed = [];
    $currentTime = new DateTime();

    foreach ($runningTimers as $timer) {
        $timerId = $timer['id'];
        $timerName = $timer['name'];
        $startTime = new DateTime($timer['start_time']);

        // Calculate how long the timer has been "running"
        $runningDuration = $currentTime->getTimestamp() - $startTime->getTimestamp();
        $runningHours = $runningDuration / 3600;

        // Flag potential issues:
        // 1. Timer running for more than 24 hours (likely abandoned)
        // 2. Timer with suspicious start times (future dates, etc.)

        $isIssue = false;
        $issueReason = '';

        if ($runningHours > 24) {
            $isIssue = true;
            $issueReason = "Running for " . round($runningHours, 1) . " hours (>24h)";
        }

        if ($startTime > $currentTime) {
            $isIssue = true;
            $issueReason = "Start time is in the future";
        }

        if ($isIssue) {
            $issues[] = [
                'id' => $timerId,
                'name' => $timerName,
                'start_time' => $timer['start_time'],
                'running_hours' => round($runningHours, 1),
                'reason' => $issueReason
            ];

            // Auto-fix: Stop timers that have been running for more than 24 hours
            if ($runningHours > 24) {
                // Calculate final accumulated time
                $newAccumulated = (float)$timer['accumulated_seconds'] + $runningDuration;

                // Stop the timer
                $stmt_fix = $pdo->prepare("
                    UPDATE timers
                    SET is_running = 0,
                        start_time = NULL,
                        accumulated_seconds = :accumulated
                    WHERE id = :id
                ");

                $stmt_fix->execute([
                    ':accumulated' => $newAccumulated,
                    ':id' => $timerId
                ]);

                if ($stmt_fix->rowCount() > 0) {
                    $fixed[] = [
                        'id' => $timerId,
                        'name' => $timerName,
                        'action' => 'stopped_long_running',
                        'final_accumulated_hours' => round($newAccumulated / 3600, 2)
                    ];
                }
            }
        }
    }

    // Get current count of running timers after fixes
    $stmt_count = $pdo->query("SELECT COUNT(*) FROM timers WHERE is_running = 1");
    $currentRunningCount = $stmt_count->fetchColumn();

    $response = [
        'status' => 'success',
        'timestamp' => $currentTime->format('Y-m-d H:i:s'),
        'total_running_timers' => count($runningTimers),
        'current_running_count' => (int)$currentRunningCount,
        'issues_found' => count($issues),
        'issues_fixed' => count($fixed),
        'issues' => $issues,
        'fixed' => $fixed
    ];

    // Log the sync operation
    $logMessage = "Timer sync: Found " . count($issues) . " issues, fixed " . count($fixed) . " timers";
    error_log($logMessage);

} catch (Exception $e) {
    $response = [
        'status' => 'error',
        'message' => 'Sync failed: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ];
    error_log("Timer sync error: " . $e->getMessage());
}

echo json_encode($response, JSON_PRETTY_PRINT);
?>

<?php
// api/stop_all_timers.php
// API endpoint to stop all running timers

// Disable error output to prevent HTML in JSON response
error_reporting(0);
ini_set('display_errors', 0);

// Prevent any output before our JSON
ob_start();

// Include database connection and timezone config
include_once '../timezone_config.php';
require_once 'db.php';
require_once __DIR__ . '../../../hub/client.php'; // Include the Hub client

// Set content type
header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff'); // Prevent MIME type sniffing

// Check HTTP method - accept both GET and POST
if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode([
        'status' => 'error',
        'message' => 'Only GET and POST methods are allowed'
    ]);
    exit;
}

// Get JSON data from request body if available
$requestBody = file_get_contents('php://input');
$requestData = json_decode($requestBody, true);
$timerNames = [];

// Extract timer names if provided
if ($requestData && isset($requestData['timer_names']) && is_array($requestData['timer_names'])) {
    $timerNames = $requestData['timer_names'];
}

try {
    // Clear any output buffer before starting
    ob_clean();

    // Start a transaction
    $pdo->beginTransaction();

    // Get all running timers with their complete names
    $stmt = $pdo->prepare("SELECT id, name, start_time, accumulated_seconds, current_level FROM timers WHERE is_running = 1");
    $stmt->execute();
    $runningTimers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Create a map of timer IDs to their names from the incoming request
    $timerNameMap = [];
    if (!empty($timerNames)) {
        foreach ($timerNames as $timer) {
            if (isset($timer['id']) && isset($timer['name'])) {
                $timerNameMap[$timer['id']] = $timer['name'];
            }
        }
    }

    // Stop each timer and calculate earnings
    $stoppedTimers = [];
    $bankAddition = 0;
    $totalStopped = 0;

    // Get reward rates for different levels
    $levelStmt = $pdo->prepare("SELECT level, reward_rate_per_hour FROM levels");
    $levelStmt->execute();
    $levelsData = $levelStmt->fetchAll(PDO::FETCH_KEY_PAIR);

    $currentTime = date('Y-m-d H:i:s');

    foreach ($runningTimers as $timer) {
        // Calculate earned amount - ensure we use local timezone
        $localTimezone = new DateTimeZone(date_default_timezone_get()); // Used for $endTime
        $startTime = new DateTime($timer['start_time'], new DateTimeZone('UTC')); // Parse DB start_time as UTC
        $endTime = new DateTime('now', $localTimezone); // Current time in local timezone
        $seconds = $endTime->getTimestamp() - $startTime->getTimestamp();

        // Get reward rate for this timer's level
        $rewardRate = isset($levelsData[$timer['current_level']]) ?
            floatval($levelsData[$timer['current_level']]) : 0;

        // Calculate earnings for this session
        $earned = ($seconds / 3600) * $rewardRate;
        $bankAddition += $earned;

        // Update timer accumulated seconds and running status
        $newAccumulatedSeconds = floatval($timer['accumulated_seconds']) + $seconds;

        $updateStmt = $pdo->prepare("
            UPDATE timers
            SET is_running = 0,
                start_time = NULL,
                accumulated_seconds = :accumulated_seconds
            WHERE id = :id
        ");

        $updateStmt->execute([
            ':accumulated_seconds' => $newAccumulatedSeconds,
            ':id' => $timer['id']
        ]);

        // Check if we have a name from the request, otherwise use the database name
        $timerName = isset($timerNameMap[$timer['id']]) ? $timerNameMap[$timer['id']] : $timer['name'];

        // Use the correct timer name format for display in logs
        // If timer name is not set or empty, use "Timer #ID" format
        $displayTimerName = !empty($timerName) ? $timerName : "Timer #{$timer['id']}";

        // Prepare details with timer name
        $details = json_encode([
            'timer_name' => $displayTimerName,
            'stopped_via' => 'stop_all_button'
        ]);

        // Log timer session with earnings and timer name
        $logStmt = $pdo->prepare("
            INSERT INTO timer_logs (timer_id, session_start_time, session_end_time, duration_seconds, earned_amount, transaction_details)
            VALUES (:timer_id, :session_start_time, :session_end_time, :duration_seconds, :earned_amount, :transaction_details)
        ");

        $logStmt->execute([
            ':timer_id' => $timer['id'],
            ':session_start_time' => $timer['start_time'],
            ':session_end_time' => $currentTime,
            ':duration_seconds' => $seconds,
            ':earned_amount' => $earned,
            ':transaction_details' => $details
        ]);

        // Initialize the Hub client for each timer

        // Detailed logging for debugging earned calculation
        $debug_log_message = sprintf(
            "StopAllDebug: TimerID: %s, Name: %s, DBStartTime: %s, EndTime: %s, CalculatedSeconds: %s, CurrentLevel: %s, RewardRate: %s, CalculatedEarned: %s",
            $timer['id'],
            $displayTimerName, // Already defined and suitable for logging
            $timer['start_time'], // Original start_time from DB
            $endTime->format('Y-m-d H:i:s P'), // endTime used for calculation, with timezone
            $seconds,
            $timer['current_level'],
            $rewardRate,
            $earned
        );
        error_log($debug_log_message);

        if ($earned > 0) {
            // DISABLED: Hub recording to prevent duplication with timer_action.php
            // The timer_action.php endpoint with stop_all action already handles Hub integration
            // Recording earnings here would cause double-counting in the Hub balance
            error_log("stop_all_timers.php: Timer earnings calculated: $" . number_format($earned, 2) . " for timer: " . $displayTimerName);
            error_log("stop_all_timers.php: Hub recording DISABLED to prevent duplication with timer_action.php");

            // Note: Hub integration is handled by timer_action.php stop_all action
            // This endpoint is primarily for UI compatibility and individual timer processing
        }

        // Check for level up - this is a simplified version. You may need to adjust based on your level system
        $levelUpInfo = checkForLevelUp($pdo, $timer['id'], $newAccumulatedSeconds, $timer['current_level']);

        // Add to stopped timers list
        $stoppedTimers[] = [
            'id' => $timer['id'],
            'name' => $timer['name'],
            'accumulated_seconds' => $newAccumulatedSeconds,
            'earned' => $earned,
            'level_up' => $levelUpInfo['level_up'],
            'new_level' => $levelUpInfo['new_level'],
            'new_rank' => $levelUpInfo['new_rank']
        ];

        $totalStopped++;
    }

    // Bank table interaction removed as per user request.
    // $bankAddition still holds the sum of earned amounts from this cycle.

    // Commit the transaction
    $pdo->commit();

    // DEPRECATION WARNING: This endpoint no longer records Hub transactions
    error_log("DEPRECATION WARNING: stop_all_timers.php called but does not record Hub transactions. Use timer_action.php with action=stop_all instead.");

    // Get current balance from Hub (earnings will be recorded by timer_action.php)
    $currentBalance = 0;
    try {
        $hub_balance = new HubClient('timer8');
        $currentBalance = $hub_balance->getBalance();
        if ($currentBalance === false) {
            error_log("stop_all_timers.php: Failed to fetch current balance from Hub. Using 0 as fallback.");
            $currentBalance = 0;
        } else {
            error_log("stop_all_timers.php: Successfully fetched current balance from Hub: $" . number_format($currentBalance, 2));
            error_log("stop_all_timers.php: Total earnings calculated this cycle: $" . number_format($bankAddition, 2) . " (NOT recorded - use timer_action.php instead)");
        }
    } catch (Exception $e) {
        error_log("stop_all_timers.php: Error fetching balance from Hub: " . $e->getMessage());
        $currentBalance = 0;
    }

    // Return success response with deprecation warning
    echo json_encode([
        'status' => 'success',
        'message' => 'All timers stopped successfully',
        'count' => $totalStopped,
        'stopped_timers' => $stoppedTimers,
        'bank_addition' => $bankAddition, // Total earned in this stop_all cycle
        'bank_balance' => number_format($currentBalance, 2, '.', ''), // Current balance from Hub
        'warning' => 'DEPRECATION: This endpoint does not record Hub transactions. Use timer_action.php with action=stop_all for proper Hub integration.'
    ]);

} catch (Exception $e) {
    // Rollback the transaction in case of errors
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Log the error
    error_log("Stop all timers error: " . $e->getMessage());

    // Return error response
    echo json_encode([
        'status' => 'error',
        'message' => 'Error stopping timers: ' . $e->getMessage()
    ]);
}

// End output buffering and send response
ob_end_flush();

/**
 * Check if a timer should level up based on accumulated seconds
 *
 * @param PDO $pdo The database connection
 * @param int $timerId The timer ID
 * @param float $accumulatedSeconds Total accumulated seconds
 * @param int $currentLevel Current timer level
 * @return array Level up info
 */
function checkForLevelUp($pdo, $timerId, $accumulatedSeconds, $currentLevel) {
    $result = [
        'level_up' => false,
        'new_level' => $currentLevel,
        'new_rank' => ''
    ];

    try {
        // Get the next level requirements
        $nextLevel = $currentLevel + 1;
        $stmt = $pdo->prepare("SELECT level, hours_required, rank_name FROM levels WHERE level = :level");
        $stmt->execute([':level' => $nextLevel]);
        $nextLevelData = $stmt->fetch(PDO::FETCH_ASSOC);

        // Check if next level exists and if timer has enough hours
        if ($nextLevelData) {
            $hoursRequired = floatval($nextLevelData['hours_required']);
            $accumulatedHours = $accumulatedSeconds / 3600;

            if ($accumulatedHours >= $hoursRequired) {
                // Level up the timer
                $updateStmt = $pdo->prepare("
                    UPDATE timers
                    SET current_level = :new_level,
                        notified_level = :new_level
                    WHERE id = :id
                ");

                $updateStmt->execute([
                    ':new_level' => $nextLevel,
                    ':id' => $timerId
                ]);

                // Log the level up - create a special session entry for level up
                $logStmt = $pdo->prepare("
                    INSERT INTO timer_logs (timer_id, session_start_time, session_end_time, duration_seconds, earned_amount, transaction_details, transaction_type)
                    VALUES (:timer_id, NOW(), NOW(), 0, 0, :transaction_details, 'timer_earning')
                ");

                $details = json_encode([
                    'event_type' => 'level_up',
                    'old_level' => $currentLevel,
                    'new_level' => $nextLevel,
                    'rank_name' => $nextLevelData['rank_name']
                ]);

                $logStmt->execute([
                    ':timer_id' => $timerId,
                    ':transaction_details' => $details
                ]);

                // Update result
                $result['level_up'] = true;
                $result['new_level'] = $nextLevel;
                $result['new_rank'] = $nextLevelData['rank_name'];
            }
        }
    } catch (Exception $e) {
        error_log("Level up check error: " . $e->getMessage());
    }

    return $result;
}
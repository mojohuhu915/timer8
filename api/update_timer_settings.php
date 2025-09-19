<?php
/**
 * API endpoint for updating timer settings including timer type and multiplier
 */

include_once '../timezone_config.php';
ini_set('display_errors', 1); 
error_reporting(E_ALL);

require_once 'db.php';

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$timer_id = isset($input['timer_id']) ? (int)$input['timer_id'] : 0;
$timer_type = isset($input['timer_type']) ? trim($input['timer_type']) : '';
$response = ['status' => 'error'];

// Validate input
if (empty($timer_id)) {
    $response['message'] = 'Timer ID is required.';
    http_response_code(400);
    echo json_encode($response);
    exit;
}

if (empty($timer_type) || !in_array($timer_type, ['earning', 'consuming'])) {
    $response['message'] = 'Valid timer type (earning or consuming) is required.';
    http_response_code(400);
    echo json_encode($response);
    exit;
}

try {
    // Set multiplier based on timer type
    $multiplier = ($timer_type === 'consuming') ? 2.00 : 1.00;
    
    // Check if timer exists
    $stmt_check = $pdo->prepare("SELECT id, name, timer_type, multiplier FROM timers WHERE id = :id");
    $stmt_check->execute([':id' => $timer_id]);
    $timer = $stmt_check->fetch(PDO::FETCH_ASSOC);
    
    if (!$timer) {
        $response['message'] = 'Timer not found.';
        http_response_code(404);
        echo json_encode($response);
        exit;
    }
    
    // Update timer type and multiplier
    $stmt_update = $pdo->prepare("UPDATE timers SET timer_type = :timer_type, multiplier = :multiplier WHERE id = :id");
    $result = $stmt_update->execute([
        ':timer_type' => $timer_type,
        ':multiplier' => $multiplier,
        ':id' => $timer_id
    ]);
    
    if ($result) {
        // Get updated timer data
        $stmt_fetch = $pdo->prepare("
            SELECT 
                t.id, t.name, t.accumulated_seconds, t.start_time, t.is_running,
                t.current_level, t.is_pinned, t.timer_type, t.multiplier,
                l_curr.rank_name,
                l_curr.reward_rate_per_hour
            FROM timers t
            LEFT JOIN levels l_curr ON t.current_level = l_curr.level
            WHERE t.id = :id
        ");
        $stmt_fetch->execute([':id' => $timer_id]);
        $updated_timer = $stmt_fetch->fetch(PDO::FETCH_ASSOC);
        
        $response = [
            'status' => 'success',
            'message' => "Timer type changed to {$timer_type} with {$multiplier}x multiplier",
            'timer' => $updated_timer,
            'old_type' => $timer['timer_type'],
            'new_type' => $timer_type,
            'old_multiplier' => $timer['multiplier'],
            'new_multiplier' => $multiplier
        ];
    } else {
        $response['message'] = 'Failed to update timer settings.';
        http_response_code(500);
    }
    
} catch (Exception $e) {
    $response['message'] = 'Error updating timer settings: ' . $e->getMessage();
    http_response_code(500);
    error_log("update_timer_settings.php Error: " . $e->getMessage());
}

echo json_encode($response);
?>

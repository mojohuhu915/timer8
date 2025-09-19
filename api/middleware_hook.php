<?php
/**
 * Timer8 Middleware Hook
 * 
 * This script is called from timer_action.php to notify the middleware
 * about timer start/stop events.
 */

// Function to notify the middleware
function notify_middleware($action, $timer_id, $timer_name) {
    $middleware_url = "http://localhost/timer_sync_middleware.php";
    
    // Prepare the POST data
    $data = [
        'action' => $action,
        'platform' => 'timer8',
        'timer_id' => $timer_id,
        'timer_name' => $timer_name
    ];
    
    // Use cURL to send the POST request
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $middleware_url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5); // 5 seconds timeout
    
    // Execute the request asynchronously (non-blocking)
    curl_setopt($ch, CURLOPT_NOSIGNAL, 1);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT_MS, 1000); // 1 second connection timeout
    
    // Execute cURL session
    $response = curl_exec($ch);
    
    // Check for errors (but don't block if the middleware is down)
    $error = curl_error($ch);
    if ($error) {
        error_log("Timer8 middleware notification error: " . $error);
    }
    
    curl_close($ch);
    
    return $response;
}

// This function can be called from timer_action.php
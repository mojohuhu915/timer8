<?php

include_once '../timezone_config.php';
header('Content-Type: application/json');

$response = ['status' => 'error', 'message' => 'Failed to retrieve balance data.'];
$log_file = __DIR__ . '/../logs/bank_api.log';

function log_balance_action($message, $log_file) {
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[$timestamp] $message\n";
    @file_put_contents($log_file, $log_entry, FILE_APPEND);
}

try {
    log_balance_action('Fetching balance...', $log_file);

    // 1) Try Hub API first WITHOUT requiring DB
    $hub_balance = null;
    try {
        $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https://' : 'http://';
        $hub_api_url = $protocol . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/hub/api/get_balance.php';

        $context = stream_context_create([
            'http' => [
                'timeout' => 3,
                'ignore_errors' => true
            ]
        ]);

        $hub_response = @file_get_contents($hub_api_url, false, $context);
        if ($hub_response !== false) {
            $hub_data = json_decode($hub_response, true);
            if (isset($hub_data['status']) && $hub_data['status'] === 'success' && isset($hub_data['balance'])) {
                $hub_balance = (float)$hub_data['balance'];
                log_balance_action('Successfully fetched balance from hub: ' . $hub_balance, $log_file);
            } else {
                log_balance_action('Hub response not usable. Raw: ' . substr($hub_response, 0, 200), $log_file);
            }
        } else {
            log_balance_action('Failed to connect to Hub API at ' . $hub_api_url, $log_file);
        }
    } catch (Throwable $e) {
        log_balance_action('Exception contacting Hub API: ' . $e->getMessage(), $log_file);
    }

    if ($hub_balance !== null) {
        $response = [
            'status' => 'success',
            'current_balance' => $hub_balance,
            'balance_source' => 'hub'
        ];
    } else {
        // 2) Fallback to Local DB calculation (guard against DB failures)
        try {
            require_once 'db.php';

            $sql_balance = "
                SELECT 
                    (SELECT COALESCE(SUM(earned_amount), 0) FROM timer_logs) - 
                    (SELECT COALESCE(SUM(price_paid), 0) FROM purchase_logs) - 
                    (SELECT COALESCE(SUM(total_amount), 0) FROM on_the_note WHERE is_paid = 1) 
                AS balance
            ";

            $stmt_balance = $pdo->query($sql_balance);
            $balance_row = $stmt_balance ? $stmt_balance->fetch(PDO::FETCH_ASSOC) : null;
            $current_balance = isset($balance_row['balance']) ? (float)$balance_row['balance'] : 0.0;

            log_balance_action('Calculated balance locally: ' . $current_balance, $log_file);

            $response = [
                'status' => 'success',
                'current_balance' => $current_balance,
                'balance_source' => 'local'
            ];
        } catch (Throwable $e) {
            // If DB is unavailable, still return valid JSON with a safe default
            log_balance_action('Local DB unavailable for balance calc: ' . $e->getMessage(), $log_file);
            $response = [
                'status' => 'success',
                'current_balance' => 0.0,
                'balance_source' => 'unavailable'
            ];
        }
    }
} catch (Throwable $e) {
    log_balance_action('Unhandled exception in get_balance.php: ' . $e->getMessage(), $log_file);
    $response = [
        'status' => 'error',
        'message' => 'Failed to retrieve balance data: ' . $e->getMessage()
    ];
}

echo json_encode($response);
?>

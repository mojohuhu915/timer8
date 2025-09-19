<?php

include_once '../timezone_config.php';
// Debug API to check marketplace ordering

ini_set('display_errors', 1);
ini_set('log_errors', 1);
error_reporting(E_ALL);

require_once 'db.php';
header('Content-Type: application/json');

try {
    // Check if purchase_logs table exists
    $table_check = $pdo->query("SHOW TABLES LIKE 'purchase_logs'");
    $purchase_logs_exists = $table_check->rowCount() > 0;

    if ($purchase_logs_exists) {
        // Get marketplace items with their latest purchase time (with debug info)
        $stmt = $pdo->prepare("
            SELECT
                mi.id,
                mi.name,
                mi.price,
                MAX(pl.purchase_time) as latest_purchase_time,
                COUNT(pl.id) as total_purchases
            FROM
                marketplace_items mi
            LEFT JOIN
                purchase_logs pl ON mi.id = pl.item_id
            WHERE
                mi.is_active = 1
            GROUP BY
                mi.id, mi.name, mi.price
            ORDER BY
                CASE WHEN MAX(pl.purchase_time) IS NULL THEN 1 ELSE 0 END,
                MAX(pl.purchase_time) DESC,
                mi.id DESC
            LIMIT 10
        ");
        
        $stmt->execute();
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Also get the most recent purchases from purchase_logs
        $recent_stmt = $pdo->prepare("
            SELECT 
                pl.item_id,
                pl.item_name_snapshot,
                pl.purchase_time
            FROM purchase_logs pl
            ORDER BY pl.purchase_time DESC
            LIMIT 10
        ");
        $recent_stmt->execute();
        $recent_purchases = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);

        $response = [
            'status' => 'success',
            'marketplace_order' => $items,
            'recent_purchases' => $recent_purchases,
            'debug_info' => [
                'purchase_logs_exists' => true,
                'total_items' => count($items),
                'query_time' => date('Y-m-d H:i:s')
            ]
        ];
    } else {
        $response = [
            'status' => 'error',
            'message' => 'Purchase logs table does not exist',
            'debug_info' => [
                'purchase_logs_exists' => false
            ]
        ];
    }

} catch (Exception $e) {
    http_response_code(500);
    $response = [
        'status' => 'error',
        'message' => 'Error: ' . $e->getMessage()
    ];
}

echo json_encode($response, JSON_PRETTY_PRINT);
?>

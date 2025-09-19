<?php

include_once '../timezone_config.php';
// api/get_marketplace_data_ordered.php - Get marketplace items ordered by latest bought

ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

require_once 'db.php';
header('Content-Type: application/json');

$response = ['status' => 'error', 'message' => 'Failed to load marketplace data.'];

try {
    // First check if purchase_logs table exists
    $table_check = $pdo->query("SHOW TABLES LIKE 'purchase_logs'");
    $purchase_logs_exists = $table_check->rowCount() > 0;

    if ($purchase_logs_exists) {
        // Get marketplace items with their latest purchase time
        $stmt = $pdo->prepare("
            SELECT
                mi.id,
                mi.name,
                mi.description,
                mi.price,
                mi.image_url,
                mi.stock,
                MAX(pl.purchase_time) as latest_purchase_time
            FROM
                marketplace_items mi
            LEFT JOIN
                purchase_logs pl ON mi.id = pl.item_id
            WHERE
                mi.is_active = 1
            GROUP BY
                mi.id, mi.name, mi.description, mi.price, mi.image_url, mi.stock
            ORDER BY
                CASE WHEN MAX(pl.purchase_time) IS NULL THEN 1 ELSE 0 END,
                MAX(pl.purchase_time) DESC,
                mi.id DESC
        ");
    } else {
        // Fallback to simple query without purchase logs
        $stmt = $pdo->prepare("
            SELECT
                id,
                name,
                description,
                price,
                image_url,
                stock,
                NULL as latest_purchase_time
            FROM
                marketplace_items
            WHERE
                is_active = 1
            ORDER BY
                id DESC
        ");
    }

    $stmt->execute();
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format the items
    foreach ($items as &$item) {
        $item['price'] = floatval($item['price']);
        $item['id'] = intval($item['id']);
        $item['stock'] = $item['stock'] ? intval($item['stock']) : null;

        // Remove the latest_purchase_time from the response as it's only used for ordering
        unset($item['latest_purchase_time']);
    }

    // Fetch current balance using the shared dynamic balance function from db.php
    $current_balance = calculateDynamicBalance($pdo);

    $response = [
        'status' => 'success',
        'items' => $items,
        'current_balance' => number_format($current_balance, 2, '.', '')
    ];

} catch (Exception $e) {
    http_response_code(500);
    $response['message'] = 'Error retrieving marketplace items: ' . $e->getMessage();
}

echo json_encode($response);
?>

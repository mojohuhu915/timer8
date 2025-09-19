<?php
require_once 'includes/db_connect.php';
require_once 'timezone_config.php';

try {
    // Get all unique dates from medtracker_taken_logs that don't have daily summaries yet
    $stmt = $pdo->prepare("
        SELECT DISTINCT DATE(taken_at) as log_date
        FROM medtracker_taken_logs tl
        WHERE NOT EXISTS (
            SELECT 1 FROM medtracker_daily_summary ds
            WHERE ds.summary_date = DATE(tl.taken_at)
        )
        ORDER BY log_date DESC
    ");
    $stmt->execute();
    $dates_to_update = $stmt->fetchAll(PDO::FETCH_COLUMN);

    echo "Found " . count($dates_to_update) . " dates that need daily summary updates:\n";

    foreach ($dates_to_update as $date) {
        echo "Processing date: $date\n";
        updateDailySummary($date);
    }

    echo "\nDaily summaries updated successfully!\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

function updateDailySummary($date) {
    global $pdo;

    // Calculate daily totals
    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) as total_medications_taken,
            COALESCE(SUM(price_paid), 0) as total_cost,
            JSON_ARRAYAGG(
                JSON_OBJECT(
                    'medication_id', tl.medication_id,
                    'name', m.name,
                    'taken_at', tl.taken_at,
                    'dosage_amount', tl.dosage_amount,
                    'dosage_unit', tl.dosage_unit,
                    'price_paid', tl.price_paid
                )
            ) as medications_list
        FROM medtracker_taken_logs tl
        JOIN medtracker_medications m ON tl.medication_id = m.id
        WHERE DATE(tl.taken_at) = ?
        ORDER BY tl.taken_at DESC
    ");
    $stmt->execute([$date]);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);

    // Insert or update daily summary
    $stmt = $pdo->prepare("
        INSERT INTO medtracker_daily_summary
        (summary_date, total_medications_taken, total_cost, medications_list)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
        total_medications_taken = VALUES(total_medications_taken),
        total_cost = VALUES(total_cost),
        medications_list = VALUES(medications_list),
        updated_at = CURRENT_TIMESTAMP
    ");

    $stmt->execute([
        $date,
        $summary['total_medications_taken'],
        $summary['total_cost'],
        $summary['medications_list']
    ]);

    echo "  - Updated summary for $date: {$summary['total_medications_taken']} medications, $" . number_format($summary['total_cost'], 2) . " total cost\n";

    // For historical data, also ensure purchase_logs entries exist and sync with hub
    if ($summary['total_cost'] > 0) {
        syncHistoricalDataWithHub($date, $pdo);
    }
}

function syncHistoricalDataWithHub($date, $pdo) {
    try {
        // Get all medication logs for this date that have costs
        $stmt = $pdo->prepare("
            SELECT tl.*, m.name as medication_name
            FROM medtracker_taken_logs tl
            JOIN medtracker_medications m ON tl.medication_id = m.id
            WHERE DATE(tl.taken_at) = ? AND tl.price_paid > 0
        ");
        $stmt->execute([$date]);
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $synced_count = 0;
        foreach ($logs as $log) {
            // Check if this log already has a purchase_logs entry
            $stmt = $pdo->prepare("
                SELECT id FROM purchase_logs
                WHERE item_id = ? AND item_name_snapshot = ? AND price_paid = ?
                AND DATE(purchase_time) = ?
            ");
            $stmt->execute([
                $log['medication_id'],
                $log['medication_name'],
                $log['price_paid'],
                $date
            ]);

            if ($stmt->rowCount() == 0) {
                // Create purchase_logs entry
                $columns_check = $pdo->query("SHOW COLUMNS FROM purchase_logs LIKE 'source_type'");
                $has_source_type = $columns_check->rowCount() > 0;

                if ($has_source_type) {
                    $stmt = $pdo->prepare("
                        INSERT INTO purchase_logs
                        (item_id, item_name_snapshot, price_paid, purchase_time, source_type)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $log['medication_id'],
                        $log['medication_name'],
                        $log['price_paid'],
                        $log['taken_at'],
                        'medtracker'
                    ]);
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO purchase_logs
                        (item_id, item_name_snapshot, price_paid, purchase_time)
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $log['medication_id'],
                        $log['medication_name'],
                        $log['price_paid'],
                        $log['taken_at']
                    ]);
                }
                $synced_count++;
            }
        }

        if ($synced_count > 0) {
            echo "    - Synced $synced_count historical purchase logs for $date\n";
        }

    } catch (Exception $e) {
        echo "    - Warning: Failed to sync historical data for $date: " . $e->getMessage() . "\n";
    }
}
?>

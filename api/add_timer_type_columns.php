<?php
/**
 * Migration script to add timer_type and multiplier columns to timers table
 * This script adds support for earning vs consuming timer types
 */

// Include database connection
try {
    include_once __DIR__ . '/../includes/db_connect.php';
} catch (Exception $e) {
    echo "Database connection failed: " . $e->getMessage() . "\n";
    echo "This is expected if the database doesn't exist yet.\n";
    echo "Please ensure the database is set up first.\n";
    exit(1);
}

try {
    // Check if columns already exist
    $stmt = $pdo->query("SHOW COLUMNS FROM timers LIKE 'timer_type'");
    $timer_type_exists = $stmt->rowCount() > 0;

    $stmt = $pdo->query("SHOW COLUMNS FROM timers LIKE 'multiplier'");
    $multiplier_exists = $stmt->rowCount() > 0;

    if ($timer_type_exists && $multiplier_exists) {
        echo "Timer type columns already exist. No migration needed.\n";
        exit(0);
    }

    echo "Adding timer type support to timers table...\n";

    // Start transaction
    $pdo->beginTransaction();

    // Add timer_type column if it doesn't exist
    if (!$timer_type_exists) {
        $sql = "ALTER TABLE timers ADD COLUMN timer_type ENUM('earning','consuming') NOT NULL DEFAULT 'earning' AFTER categories";
        $pdo->exec($sql);
        echo "Added timer_type column.\n";
    }

    // Add multiplier column if it doesn't exist
    if (!$multiplier_exists) {
        $sql = "ALTER TABLE timers ADD COLUMN multiplier DECIMAL(4,2) NOT NULL DEFAULT '1.00' AFTER timer_type";
        $pdo->exec($sql);
        echo "Added multiplier column.\n";
    }

    // Set default multipliers based on timer type
    // For now, all existing timers will be 'earning' type with 1.00 multiplier (already set by DEFAULT)

    // Commit transaction
    $pdo->commit();

    echo "Timer type migration completed successfully!\n";
    echo "All existing timers are now set as 'earning' type with 1.00 multiplier.\n";
    echo "You can now create consuming timers with 2.00 multiplier.\n";

} catch (Exception $e) {
    // Rollback on error
    if ($pdo->inTransaction()) {
        $pdo->rollback();
    }

    echo "Error during migration: " . $e->getMessage() . "\n";
    exit(1);
}
?>

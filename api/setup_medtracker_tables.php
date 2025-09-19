<?php
/**
 * Setup script for MedTracker database tables
 * Creates the necessary tables for medication tracking functionality
 */

// Include database connection
require_once 'db.php';

try {
    echo "<h2>Setting up MedTracker Database Tables</h2>\n";
    
    // Create medtracker_medications table
    $sql_medications = "
    CREATE TABLE IF NOT EXISTS medtracker_medications (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        dosage_amount DECIMAL(10,2) NOT NULL,
        dosage_unit VARCHAR(20) DEFAULT 'mg',
        price_per_dose DECIMAL(10,2) DEFAULT NULL,
        half_life_hours DECIMAL(8,2) DEFAULT NULL,
        description TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_name (name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($sql_medications);
    echo "✓ Created medtracker_medications table\n";
    
    // Create medtracker_taken_logs table
    $sql_taken_logs = "
    CREATE TABLE IF NOT EXISTS medtracker_taken_logs (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        medication_id INT UNSIGNED NOT NULL,
        taken_at TIMESTAMP NOT NULL,
        dosage_amount DECIMAL(10,2) NOT NULL,
        dosage_unit VARCHAR(20) DEFAULT 'mg',
        price_paid DECIMAL(10,2) DEFAULT NULL,
        notes TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (medication_id) REFERENCES medtracker_medications(id) ON DELETE CASCADE,
        INDEX idx_taken_at (taken_at),
        INDEX idx_medication_id (medication_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($sql_taken_logs);
    echo "✓ Created medtracker_taken_logs table\n";
    
    // Create medtracker_daily_summary table for efficient daily queries
    $sql_daily_summary = "
    CREATE TABLE IF NOT EXISTS medtracker_daily_summary (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        summary_date DATE NOT NULL,
        total_medications_taken INT DEFAULT 0,
        total_cost DECIMAL(10,2) DEFAULT 0.00,
        medications_list JSON DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_date (summary_date),
        INDEX idx_summary_date (summary_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($sql_daily_summary);
    echo "✓ Created medtracker_daily_summary table\n";
    
    // Create medtracker_price_history table for tracking price changes
    $sql_price_history = "
    CREATE TABLE IF NOT EXISTS medtracker_price_history (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        medication_id INT UNSIGNED NOT NULL,
        price_per_dose DECIMAL(10,2) NOT NULL,
        effective_date TIMESTAMP NOT NULL,
        notes TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (medication_id) REFERENCES medtracker_medications(id) ON DELETE CASCADE,
        INDEX idx_medication_date (medication_id, effective_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($sql_price_history);
    echo "✓ Created medtracker_price_history table\n";
    
    echo "\n<h3>Database Setup Complete!</h3>\n";
    echo "All MedTracker tables have been created successfully.\n";
    
} catch (PDOException $e) {
    echo "Error creating tables: " . $e->getMessage() . "\n";
    exit(1);
}
?>

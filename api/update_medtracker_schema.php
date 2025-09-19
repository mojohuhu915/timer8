<?php
/**
 * Update MedTracker database schema to add new fields
 */

require_once 'db.php';

try {
    echo "<h2>Updating MedTracker Database Schema</h2>\n";
    
    // Add ingredient field to medtracker_medications table
    $sql_add_ingredient = "
    ALTER TABLE medtracker_medications 
    ADD COLUMN IF NOT EXISTS ingredient VARCHAR(255) DEFAULT NULL AFTER name,
    ADD COLUMN IF NOT EXISTS is_visible TINYINT(1) DEFAULT 1 AFTER description,
    ADD COLUMN IF NOT EXISTS total_price_egp DECIMAL(10,2) DEFAULT NULL AFTER price_per_dose,
    ADD COLUMN IF NOT EXISTS total_units_in_package INT DEFAULT NULL AFTER total_price_egp,
    ADD COLUMN IF NOT EXISTS exchange_rate_used DECIMAL(10,4) DEFAULT NULL AFTER total_units_in_package
    ";
    
    try {
        $pdo->exec($sql_add_ingredient);
        echo "✓ Added ingredient, visibility, and pricing fields to medtracker_medications table\n";
    } catch (PDOException $e) {
        // Check if columns already exist
        if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
            echo "• Columns already exist in medtracker_medications table\n";
        } else {
            throw $e;
        }
    }
    
    // Create index for visibility filtering
    try {
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_visibility ON medtracker_medications(is_visible)");
        echo "✓ Created visibility index\n";
    } catch (PDOException $e) {
        echo "• Visibility index already exists\n";
    }
    
    // Create index for ingredient searches
    try {
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_ingredient ON medtracker_medications(ingredient)");
        echo "✓ Created ingredient index\n";
    } catch (PDOException $e) {
        echo "• Ingredient index already exists\n";
    }
    
    // Update existing medications to be visible by default
    $stmt = $pdo->prepare("UPDATE medtracker_medications SET is_visible = 1 WHERE is_visible IS NULL");
    $stmt->execute();
    $updated_count = $stmt->rowCount();
    echo "✓ Updated $updated_count existing medications to be visible\n";
    
    echo "\n<h3>✅ Schema Update Complete!</h3>\n";
    echo "New fields added:\n";
    echo "• ingredient - stores the active ingredient name\n";
    echo "• is_visible - controls medication visibility (1=visible, 0=hidden)\n";
    echo "• total_price_egp - stores total package price in Egyptian Pounds\n";
    echo "• total_units_in_package - stores total number of units in package\n";
    echo "• exchange_rate_used - stores the EGP to USD exchange rate used for calculation\n";
    
} catch (PDOException $e) {
    echo "❌ Error updating schema: " . $e->getMessage() . "\n";
    exit(1);
}
?>

<?php
/**
 * Check current medication pricing data
 */

require_once 'api/db.php';

echo "<h2>Current MedTracker Medication Pricing Analysis</h2>\n";

try {
    // Get all medications with their pricing data
    $stmt = $pdo->query("
        SELECT
            id, name, dosage_amount, dosage_unit,
            price_per_dose, total_price_egp, total_units_in_package,
            exchange_rate_used, created_at, updated_at
        FROM medtracker_medications
        ORDER BY name
    ");
    $medications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<p>📊 Total medications: <strong>" . count($medications) . "</strong></p>\n";

    // Count medications by pricing status
    $with_egp_data = 0;
    $with_usd_only = 0;
    $no_pricing = 0;

    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
    echo "<tr style='background-color: #f0f0f0;'>\n";
    echo "<th>Name</th><th>Dosage</th><th>Price/Dose</th><th>EGP Total</th><th>Units</th><th>Exchange Rate</th><th>Status</th>\n";
    echo "</tr>\n";

    foreach ($medications as $med) {
        $has_egp_data = !empty($med['total_price_egp']) && !empty($med['total_units_in_package']);
        $has_price = !empty($med['price_per_dose']);

        if ($has_egp_data) {
            $with_egp_data++;
            $status = "✅ Has EGP data";
        } elseif ($has_price) {
            $with_usd_only++;
            $status = "⚠️ USD only";
        } else {
            $no_pricing++;
            $status = "❌ No pricing";
        }

        echo "<tr>\n";
        echo "<td>{$med['name']}</td>\n";
        echo "<td>{$med['dosage_amount']}{$med['dosage_unit']}</td>\n";
        echo "<td>\${$med['price_per_dose']}</td>\n";
        echo "<td>{$med['total_price_egp']} EGP</td>\n";
        echo "<td>{$med['total_units_in_package']}</td>\n";
        echo "<td>{$med['exchange_rate_used']}</td>\n";
        echo "<td>{$status}</td>\n";
        echo "</tr>\n";
    }

    echo "</table>\n";

    echo "<h3>Summary:</h3>\n";
    echo "<p>✅ Medications with EGP data (can be updated): <strong>$with_egp_data</strong></p>\n";
    echo "<p>⚠️ Medications with USD only (imported/legacy): <strong>$with_usd_only</strong></p>\n";
    echo "<p>❌ Medications without pricing: <strong>$no_pricing</strong></p>\n";

    // Check current difficulty and exchange rate
    echo "<h3>Current Settings:</h3>\n";

    // Get exchange rate from user_progress table
    $exchange_stmt = $pdo->query("SELECT USDEGP FROM user_progress WHERE id = 1");
    $exchange_rate = $exchange_stmt->fetch(PDO::FETCH_ASSOC)['USDEGP'] ?? 'Not set';
    echo "<p>💱 Current Exchange Rate: <strong>$exchange_rate</strong></p>\n";

    // Get difficulty from settings table
    $difficulty_stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'difficulty_multiplier'");
    $difficulty = $difficulty_stmt->fetch(PDO::FETCH_ASSOC)['setting_value'] ?? 'Not set';
    echo "<p>🎯 Current Difficulty: <strong>$difficulty</strong></p>\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>

<?php
/**
 * Check current medications in medtracker system
 */

require_once 'api/db.php';

echo "<h2>Current MedTracker Medications</h2>\n";

try {
    // Count total medications in medtracker
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM medtracker_medications");
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "<p>📊 Total medications in medtracker: <strong>$total</strong></p>\n";

    // Count medications with prices
    $stmt = $pdo->query("SELECT COUNT(*) as with_prices FROM medtracker_medications WHERE price_per_dose IS NOT NULL AND price_per_dose > 0");
    $withPrices = $stmt->fetch(PDO::FETCH_ASSOC)['with_prices'];
    echo "<p>💰 Medications with prices: <strong>$withPrices</strong></p>\n";

    // Count medications without prices
    $stmt = $pdo->query("SELECT COUNT(*) as without_prices FROM medtracker_medications WHERE price_per_dose IS NULL OR price_per_dose = 0");
    $withoutPrices = $stmt->fetch(PDO::FETCH_ASSOC)['without_prices'];
    echo "<p>🆓 Medications without prices: <strong>$withoutPrices</strong></p>\n";

    // Show all medications
    $stmt = $pdo->query("SELECT name, dosage_amount, dosage_unit, price_per_dose, half_life_hours, created_at FROM medtracker_medications ORDER BY name");
    $medications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<h3>📋 All MedTracker Medications:</h3>\n";
    echo "<table border='1' style='border-collapse: collapse; width: 100%; font-size: 12px;'>\n";
    echo "<tr><th>Name</th><th>Dosage</th><th>Price/Dose</th><th>Half-life</th><th>Created</th></tr>\n";
    foreach ($medications as $med) {
        $dosage = $med['dosage_amount'] . ($med['dosage_unit'] ?: 'mg');
        $price = $med['price_per_dose'] ? '$' . number_format($med['price_per_dose'], 4) : 'No price';
        $halfLife = $med['half_life_hours'] ? $med['half_life_hours'] . 'h' : 'N/A';
        $created = date('Y-m-d', strtotime($med['created_at']));
        echo "<tr><td>{$med['name']}</td><td>$dosage</td><td>$price</td><td>$halfLife</td><td>$created</td></tr>\n";
    }
    echo "</table>\n";

    echo "<h3>📈 Summary:</h3>\n";
    echo "<p>The import result '37 updated, 0 new' suggests that:</p>\n";
    echo "<ul>\n";
    echo "<li>All 37 medications from meds2 already exist in medtracker</li>\n";
    echo "<li>The import successfully updated their information</li>\n";
    echo "<li>No new medications were found in meds2 that weren't already in medtracker</li>\n";
    echo "</ul>\n";

    if ($total == 37) {
        echo "<p style='color: green;'>✅ <strong>Perfect match!</strong> MedTracker has exactly 37 medications, matching the update count.</p>\n";
    } else {
        echo "<p style='color: orange;'>⚠️ MedTracker has $total medications, but only 37 were updated. This might indicate:</p>\n";
        echo "<ul>\n";
        echo "<li>Some medications in medtracker don't exist in meds2</li>\n";
        echo "<li>Some medications in meds2 have different names</li>\n";
        echo "<li>Some medications in meds2 have status other than 'open'</li>\n";
        echo "</ul>\n";
    }

} catch (Exception $e) {
    echo "<p style='color: red;'>❌ <strong>Error:</strong> " . $e->getMessage() . "</p>\n";
}
?>

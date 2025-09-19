<?php
/**
 * Fix medication prices - convert from incorrectly calculated prices back to proper USD
 */

require_once 'api/db.php';

echo "<h2>Fixing Medication Prices</h2>\n";

try {
    // Get current exchange rate
    $exchange_stmt = $pdo->query("SELECT USDEGP FROM user_progress WHERE id = 1");
    $exchange_rate = $exchange_stmt->fetch(PDO::FETCH_ASSOC)['USDEGP'] ?? 50.58;
    
    // Get difficulty (but we won't use it for medication pricing)
    $difficulty_stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'difficulty_multiplier'");
    $difficulty = $difficulty_stmt->fetch(PDO::FETCH_ASSOC)['setting_value'] ?? 1.0;
    
    echo "<p>💱 Exchange Rate: <strong>$exchange_rate</strong></p>\n";
    echo "<p>🎯 Current Difficulty: <strong>$difficulty</strong> (not used for medication pricing)</p>\n";
    echo "<p>🔧 Correct Formula: EGP ÷ Exchange Rate = USD</p>\n";

    // Get all medications with prices
    $stmt = $pdo->query("
        SELECT id, name, price_per_dose, total_price_egp, total_units_in_package, dosage_amount
        FROM medtracker_medications 
        WHERE price_per_dose IS NOT NULL 
        AND price_per_dose > 0
        ORDER BY name
    ");
    $medications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<p>📊 Found <strong>" . count($medications) . "</strong> medications to fix</p>\n";

    if (count($medications) > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
        echo "<tr style='background-color: #f0f0f0;'>\n";
        echo "<th>Name</th><th>Current Price</th><th>Estimated EGP</th><th>Correct USD</th><th>Method</th>\n";
        echo "</tr>\n";

        $pdo->beginTransaction();
        $updated_count = 0;

        foreach ($medications as $med) {
            $current_price = floatval($med['price_per_dose']);
            $correct_usd_price = 0;
            $method = '';
            $estimated_egp = 0;

            // Method 1: If we have total_price_egp data, use it
            if (!empty($med['total_price_egp']) && !empty($med['total_units_in_package']) && $med['total_units_in_package'] > 0) {
                $total_egp = floatval($med['total_price_egp']);
                $units = intval($med['total_units_in_package']);
                $dosage = floatval($med['dosage_amount']);
                
                $price_per_unit_egp = $total_egp / $units;
                $price_per_dose_egp = $price_per_unit_egp * $dosage;
                $correct_usd_price = $price_per_dose_egp / $exchange_rate;
                $estimated_egp = $price_per_dose_egp;
                $method = 'From EGP data';
            } 
            // Method 2: Reverse the wrong calculation to estimate original EGP
            else {
                // The current price was calculated as: EGP / (exchange_rate * difficulty)
                // So: EGP = current_price * exchange_rate * difficulty
                $estimated_egp = $current_price * $exchange_rate * $difficulty;
                $correct_usd_price = $estimated_egp / $exchange_rate;
                $method = 'Reverse calculation';
            }

            // Update the medication price
            $update_stmt = $pdo->prepare("
                UPDATE medtracker_medications 
                SET price_per_dose = ?, exchange_rate_used = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $update_stmt->execute([$correct_usd_price, $exchange_rate, $med['id']]);

            // Add to price history
            $history_stmt = $pdo->prepare("
                INSERT INTO medtracker_price_history 
                (medication_id, price_per_dose, effective_date, notes)
                VALUES (?, ?, NOW(), ?)
            ");
            $notes = "Price fix: $method, EstimatedEGP={$estimated_egp}, ExchangeRate={$exchange_rate}";
            $history_stmt->execute([$med['id'], $correct_usd_price, $notes]);

            echo "<tr>\n";
            echo "<td>{$med['name']}</td>\n";
            echo "<td>\${$current_price}</td>\n";
            echo "<td>{$estimated_egp} EGP</td>\n";
            echo "<td>\${$correct_usd_price}</td>\n";
            echo "<td>{$method}</td>\n";
            echo "</tr>\n";

            $updated_count++;
        }

        $pdo->commit();

        echo "</table>\n";
        echo "<h3>✅ Price Fix Complete!</h3>\n";
        echo "<p>Updated <strong>$updated_count</strong> medications with correct USD pricing.</p>\n";
        echo "<p><a href='medtracker.php'>← Back to MedTracker</a></p>\n";
    } else {
        echo "<p>✅ No medications found that need price fixing.</p>\n";
        echo "<p><a href='medtracker.php'>← Back to MedTracker</a></p>\n";
    }

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>\n";
}
?>

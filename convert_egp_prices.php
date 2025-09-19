<?php
/**
 * Convert existing EGP prices to USD with difficulty adjustment
 */

require_once 'api/db.php';

echo "<h2>Converting EGP Prices to USD</h2>\n";

try {
    // Get current exchange rate from user_progress table
    $exchange_stmt = $pdo->query("SELECT USDEGP FROM user_progress WHERE id = 1");
    $exchange_rate = $exchange_stmt->fetch(PDO::FETCH_ASSOC)['USDEGP'] ?? 50.0;

    // Get difficulty from settings table
    $difficulty_stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'difficulty_multiplier'");
    $difficulty = $difficulty_stmt->fetch(PDO::FETCH_ASSOC)['setting_value'] ?? 1.0;

    echo "<p>💱 Exchange Rate: <strong>$exchange_rate</strong></p>\n";
    echo "<p>🎯 Difficulty Multiplier: <strong>$difficulty</strong></p>\n";
    echo "<p>🔧 Formula: (EGP ÷ Exchange Rate) × Difficulty = USD</p>\n";

    // Get medications that have price_per_dose but no total_price_egp (likely EGP prices)
    $stmt = $pdo->query("
        SELECT id, name, price_per_dose, dosage_amount, dosage_unit
        FROM medtracker_medications
        WHERE price_per_dose IS NOT NULL
        AND price_per_dose > 0
        AND (total_price_egp IS NULL OR total_price_egp = 0)
        ORDER BY name
    ");
    $medications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<p>📊 Found <strong>" . count($medications) . "</strong> medications with EGP prices to convert</p>\n";

    if (count($medications) > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
        echo "<tr style='background-color: #f0f0f0;'>\n";
        echo "<th>Name</th><th>Old Price (EGP)</th><th>New Price (USD)</th><th>Conversion</th>\n";
        echo "</tr>\n";

        $pdo->beginTransaction();
        $updated_count = 0;

        foreach ($medications as $med) {
            $old_egp_price = floatval($med['price_per_dose']);
            $usd_base_price = $old_egp_price / $exchange_rate;
            $new_usd_price = $usd_base_price * $difficulty;

            // Update the medication price
            $update_stmt = $pdo->prepare("
                UPDATE medtracker_medications
                SET price_per_dose = ?, exchange_rate_used = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $update_stmt->execute([$new_usd_price, $exchange_rate, $med['id']]);

            // Add to price history
            $history_stmt = $pdo->prepare("
                INSERT INTO medtracker_price_history
                (medication_id, price_per_dose, effective_date, notes)
                VALUES (?, ?, NOW(), ?)
            ");
            $notes = "EGP to USD conversion: Difficulty={$difficulty}, ExchangeRate={$exchange_rate}";
            $history_stmt->execute([$med['id'], $new_usd_price, $notes]);

            echo "<tr>\n";
            echo "<td>{$med['name']}</td>\n";
            echo "<td>\${$old_egp_price}</td>\n";
            echo "<td>\${$new_usd_price}</td>\n";
            echo "<td>(÷{$exchange_rate}) × {$difficulty}</td>\n";
            echo "</tr>\n";

            $updated_count++;
        }

        $pdo->commit();

        echo "</table>\n";
        echo "<h3>✅ Conversion Complete!</h3>\n";
        echo "<p>Updated <strong>$updated_count</strong> medications from EGP to USD pricing.</p>\n";
        echo "<p><a href='medtracker.php'>← Back to MedTracker</a></p>\n";
    } else {
        echo "<p>✅ No medications found that need EGP to USD conversion.</p>\n";
        echo "<p><a href='medtracker.php'>← Back to MedTracker</a></p>\n";
    }

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>\n";
}
?>

<?php
/**
 * Complete Migration Script: meds2 to MedTracker with Prices
 *
 * This script migrates medications from meds2 and imports price data
 * from the med_prices table, including price history tracking.
 */

// Set execution time and memory limits
set_time_limit(600);
ini_set('memory_limit', '512M');

// Enable error reporting
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Include database connection
require_once 'db.php';

// HTML output with styling
echo "<!DOCTYPE html>
<html>
<head>
    <title>MedTracker Migration with Prices</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .warning { color: #ffc107; }
        .info { color: #007bff; }
        .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin: 20px 0; }
        .stat-box { padding: 15px; background: #e9ecef; border-radius: 5px; text-align: center; }
        .section { margin: 20px 0; padding: 15px; border-left: 4px solid #007bff; background: #f8f9fa; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 5px; overflow-x: auto; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { padding: 8px; text-align: left; border-bottom: 1px solid #ddd; font-size: 12px; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
<div class='container'>
<h1>🔄 Complete MedTracker Migration with Prices</h1>";

// Migration statistics
$stats = [
    'medications' => ['found' => 0, 'imported' => 0, 'skipped' => 0, 'errors' => 0],
    'prices' => ['found' => 0, 'imported' => 0, 'skipped' => 0, 'errors' => 0]
];

try {
    // Connect to meds2 database
    echo "<div class='section'>";
    echo "<h2 class='info'>📡 Connecting to meds2 database...</h2>";

    $meds2_pdo = new PDO(
        "mysql:host=localhost;dbname=mcgkxyz_meds2;charset=utf8mb4",
        "mcgkxyz_masterpop",
        "aA0109587045",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    echo "<p class='success'>✅ Connected to meds2 database successfully</p>";
    echo "</div>";

    // Check current MedTracker database
    echo "<div class='section'>";
    echo "<h2 class='info'>📊 Current MedTracker Status</h2>";
    $current_med_count = $pdo->query("SELECT COUNT(*) FROM medtracker_medications")->fetchColumn();
    $current_price_count = $pdo->query("SELECT COUNT(*) FROM medtracker_price_history")->fetchColumn();
    echo "<p class='info'>Current medications: {$current_med_count}</p>";
    echo "<p class='info'>Current price records: {$current_price_count}</p>";
    echo "</div>";

    // Create backups
    echo "<div class='section'>";
    echo "<h2 class='info'>💾 Creating backups...</h2>";
    $backup_timestamp = date('Y_m_d_H_i_s');

    $pdo->exec("CREATE TABLE medtracker_medications_backup_{$backup_timestamp} AS SELECT * FROM medtracker_medications");
    $pdo->exec("CREATE TABLE medtracker_price_history_backup_{$backup_timestamp} AS SELECT * FROM medtracker_price_history");

    echo "<p class='success'>✅ Backups created with timestamp: {$backup_timestamp}</p>";
    echo "</div>";

    // STEP 1: Migrate Medications
    echo "<div class='section'>";
    echo "<h2 class='info'>💊 Step 1: Migrating Medications</h2>";

    // Check medlist table
    $medlist_exists = $meds2_pdo->query("SHOW TABLES LIKE 'medlist'")->rowCount() > 0;
    if (!$medlist_exists) {
        throw new Exception("medlist table not found in meds2 database");
    }

    // Get medications
    $medications = $meds2_pdo->query("SELECT * FROM medlist ORDER BY name")->fetchAll();
    $stats['medications']['found'] = count($medications);

    echo "<p class='info'>Found {$stats['medications']['found']} medications in medlist</p>";

    // Show sample medication data
    if (!empty($medications)) {
        echo "<h3>Sample medication data:</h3>";
        echo "<table><tr>";
        foreach (array_keys($medications[0]) as $key) {
            if (!is_numeric($key)) echo "<th>{$key}</th>";
        }
        echo "</tr><tr>";
        foreach ($medications[0] as $key => $value) {
            if (!is_numeric($key)) echo "<td>" . htmlspecialchars($value ?? 'NULL') . "</td>";
        }
        echo "</tr></table>";
    }

    // Process each medication
    foreach ($medications as $index => $med) {
        $progress = $index + 1;
        echo "<p>Processing medication [{$progress}/{$stats['medications']['found']}]: " . htmlspecialchars($med['name']) . "</p>";

        try {
            // Check if medication already exists
            $existing = $pdo->prepare("SELECT id FROM medtracker_medications WHERE name = ?");
            $existing->execute([trim($med['name'])]);
            $existing_med = $existing->fetch();

            if ($existing_med) {
                echo "<span class='warning'>⚠️ SKIPPED: Already exists (ID: {$existing_med['id']})</span><br>";
                $stats['medications']['skipped']++;
                continue;
            }

            // Extract dosage from name
            $dosage_amount = 1.0;
            $dosage_unit = 'mg';

            if (preg_match('/(\d+(?:\.\d+)?)\s*(mg|g|mcg|ml|iu|units?)\b/i', $med['name'], $matches)) {
                $dosage_amount = floatval($matches[1]);
                $dosage_unit = strtolower($matches[2]);
            }

            // Convert status to visibility
            $is_visible = 1; // Default visible
            if (isset($med['status'])) {
                $is_visible = ($med['status'] === 'lock' || $med['status'] === 'locked') ? 0 : 1;
            }

            // Map fields from medlist
            $ingredient = isset($med['ingredient']) ? trim($med['ingredient']) : null;
            $half_life = isset($med['half_life_hours']) && is_numeric($med['half_life_hours']) ? floatval($med['half_life_hours']) : null;
            $description = isset($med['description']) ? trim($med['description']) : null;

            // Insert medication
            $insert_sql = "
                INSERT INTO medtracker_medications (
                    name, ingredient, dosage_amount, dosage_unit,
                    half_life_hours, is_visible, description
                ) VALUES (?, ?, ?, ?, ?, ?, ?)
            ";

            $insert_stmt = $pdo->prepare($insert_sql);
            $result = $insert_stmt->execute([
                trim($med['name']),
                $ingredient,
                $dosage_amount,
                $dosage_unit,
                $half_life,
                $is_visible,
                $description
            ]);

            if ($result) {
                echo "<span class='success'>✅ SUCCESS: Imported medication</span><br>";
                $stats['medications']['imported']++;
            } else {
                echo "<span class='error'>❌ ERROR: Failed to insert medication</span><br>";
                $stats['medications']['errors']++;
            }

        } catch (Exception $e) {
            echo "<span class='error'>❌ ERROR: " . htmlspecialchars($e->getMessage()) . "</span><br>";
            $stats['medications']['errors']++;
        }
    }
    echo "</div>";

    // STEP 2: Migrate Prices
    echo "<div class='section'>";
    echo "<h2 class='info'>💰 Step 2: Migrating Price Data</h2>";

    // Check med_prices table
    $prices_exists = $meds2_pdo->query("SHOW TABLES LIKE 'med_prices'")->rowCount() > 0;
    if (!$prices_exists) {
        echo "<p class='warning'>⚠️ med_prices table not found - skipping price migration</p>";
    } else {
        // Get price structure
        $price_columns = $meds2_pdo->query("DESCRIBE med_prices")->fetchAll();
        echo "<h3>med_prices table structure:</h3>";
        echo "<table><tr><th>Field</th><th>Type</th><th>Description</th></tr>";
        foreach ($price_columns as $col) {
            echo "<tr><td><strong>{$col['Field']}</strong></td><td>{$col['Type']}</td><td>";
            switch($col['Field']) {
                case 'med_id': echo 'Links to medlist.id'; break;
                case 'price_egp': echo 'Price in Egyptian Pounds'; break;
                case 'dose_amount': echo 'Number of doses in package'; break;
                case 'price_per_dose': echo 'Price per dose (fallback)'; break;
                case 'dollar_dose_price': echo 'Price per dose in USD (PRIORITY)'; break;
                case 'custom_price': echo 'Custom price field'; break;
                case 'update_date': echo 'Last update timestamp'; break;
                default: echo 'Price-related field'; break;
            }
            echo "</td></tr>";
        }
        echo "</table>";

        // Get all price records
        $prices = $meds2_pdo->query("
            SELECT p.*, m.name as medication_name
            FROM med_prices p
            LEFT JOIN medlist m ON p.med_id = m.id
            ORDER BY p.med_id, p.update_date
        ")->fetchAll();

        $stats['prices']['found'] = count($prices);
        echo "<p class='info'>Found {$stats['prices']['found']} price records</p>";

        // Show sample price data
        if (!empty($prices)) {
            echo "<h3>Sample price data:</h3>";
            echo "<table><tr>";
            foreach (array_keys($prices[0]) as $key) {
                if (!is_numeric($key)) echo "<th>{$key}</th>";
            }
            echo "</tr>";
            for ($i = 0; $i < min(3, count($prices)); $i++) {
                echo "<tr>";
                foreach ($prices[$i] as $key => $value) {
                    if (!is_numeric($key)) echo "<td>" . htmlspecialchars($value ?? 'NULL') . "</td>";
                }
                echo "</tr>";
            }
            echo "</table>";
        }

        // Process each price record
        foreach ($prices as $index => $price) {
            $progress = $index + 1;
            $price_source = '';
            if (isset($price['dollar_dose_price']) && is_numeric($price['dollar_dose_price'])) {
                $price_source = " (using dollar_dose_price: $" . $price['dollar_dose_price'] . ")";
            } elseif (isset($price['price_per_dose']) && is_numeric($price['price_per_dose'])) {
                $price_source = " (using price_per_dose: " . $price['price_per_dose'] . ")";
            }
            echo "<p>Processing price [{$progress}/{$stats['prices']['found']}]: " . htmlspecialchars($price['medication_name'] ?? 'Unknown') . $price_source . "</p>";

            try {
                // Find corresponding medication in MedTracker
                $med_stmt = $pdo->prepare("SELECT id FROM medtracker_medications WHERE name = ?");
                $med_stmt->execute([trim($price['medication_name'])]);
                $medication = $med_stmt->fetch();

                if (!$medication) {
                    echo "<span class='warning'>⚠️ SKIPPED: Medication not found in MedTracker</span><br>";
                    $stats['prices']['skipped']++;
                    continue;
                }

                $medication_id = $medication['id'];

                // Extract price information
                $price_egp = isset($price['price_egp']) && is_numeric($price['price_egp']) ? floatval($price['price_egp']) : null;
                $dose_amount = isset($price['dose_amount']) && is_numeric($price['dose_amount']) ? intval($price['dose_amount']) : null;
                $price_per_dose = isset($price['price_per_dose']) && is_numeric($price['price_per_dose']) ? floatval($price['price_per_dose']) : null;
                $dollar_dose_price = isset($price['dollar_dose_price']) && is_numeric($price['dollar_dose_price']) ? floatval($price['dollar_dose_price']) : null;
                $custom_price = isset($price['custom_price']) && is_numeric($price['custom_price']) ? floatval($price['custom_price']) : null;
                $update_date = isset($price['update_date']) ? $price['update_date'] : date('Y-m-d H:i:s');

                // Prioritize dollar_dose_price over price_per_dose for USD pricing
                $final_price_per_dose = $dollar_dose_price ?: $price_per_dose;

                // Update medication with price information
                $update_med_sql = "
                    UPDATE medtracker_medications
                    SET price_per_dose = ?, total_price_egp = ?, total_units_in_package = ?
                    WHERE id = ?
                ";

                $update_med_stmt = $pdo->prepare($update_med_sql);
                $update_med_stmt->execute([
                    $final_price_per_dose,
                    $price_egp,
                    $dose_amount,
                    $medication_id
                ]);

                // Insert into price history
                $price_history_sql = "
                    INSERT INTO medtracker_price_history (
                        medication_id, price_egp, price_usd, units_in_package,
                        price_per_dose, recorded_at, notes
                    ) VALUES (?, ?, ?, ?, ?, ?, ?)
                ";

                $notes = "Imported from meds2 med_prices table";
                if ($price_per_dose && $dollar_dose_price) {
                    $notes .= " (original price_per_dose: {$price_per_dose}, using dollar_dose_price: {$dollar_dose_price})";
                } elseif ($custom_price) {
                    $notes .= " (custom_price: {$custom_price})";
                }

                $price_history_stmt = $pdo->prepare($price_history_sql);
                $price_history_result = $price_history_stmt->execute([
                    $medication_id,
                    $price_egp,
                    $dollar_dose_price,
                    $dose_amount,
                    $final_price_per_dose, // Use the prioritized dollar price
                    $update_date,
                    $notes
                ]);

                if ($price_history_result) {
                    echo "<span class='success'>✅ SUCCESS: Imported price data</span><br>";
                    $stats['prices']['imported']++;
                } else {
                    echo "<span class='error'>❌ ERROR: Failed to insert price history</span><br>";
                    $stats['prices']['errors']++;
                }

            } catch (Exception $e) {
                echo "<span class='error'>❌ ERROR: " . htmlspecialchars($e->getMessage()) . "</span><br>";
                $stats['prices']['errors']++;
            }
        }
    }
    echo "</div>";

    // Final Results
    echo "<div class='section'>";
    echo "<h2 class='success'>🎉 Migration Complete!</h2>";

    echo "<div class='stats'>
        <div class='stat-box'>
            <h3>{$stats['medications']['imported']}</h3>
            <p>Medications Imported</p>
        </div>
        <div class='stat-box'>
            <h3>{$stats['prices']['imported']}</h3>
            <p>Price Records Imported</p>
        </div>
        <div class='stat-box'>
            <h3>" . ($stats['medications']['skipped'] + $stats['prices']['skipped']) . "</h3>
            <p>Total Skipped</p>
        </div>
        <div class='stat-box'>
            <h3>" . ($stats['medications']['errors'] + $stats['prices']['errors']) . "</h3>
            <p>Total Errors</p>
        </div>
    </div>";

    // Final counts
    $final_med_count = $pdo->query("SELECT COUNT(*) FROM medtracker_medications")->fetchColumn();
    $final_price_count = $pdo->query("SELECT COUNT(*) FROM medtracker_price_history")->fetchColumn();

    echo "<p class='info'><strong>Final counts:</strong></p>";
    echo "<ul>";
    echo "<li>Medications: {$current_med_count} → {$final_med_count} (+" . ($final_med_count - $current_med_count) . ")</li>";
    echo "<li>Price records: {$current_price_count} → {$final_price_count} (+" . ($final_price_count - $current_price_count) . ")</li>";
    echo "</ul>";

    echo "<h3>Next Steps:</h3>
    <ul>
        <li>🔍 <a href='../medtracker.php'>Visit MedTracker</a> to verify imported data</li>
        <li>👁️ Test visibility toggle functionality</li>
        <li>💰 Verify price calculations and currency conversion</li>
        <li>📊 Check price history in the interface</li>
        <li>🧪 Test adding new medications and recording intake</li>
    </ul>";

    echo "</div>";

} catch (Exception $e) {
    echo "<div class='section'>";
    echo "<h2 class='error'>💥 Migration Error</h2>";
    echo "<p class='error'><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Migration has been aborted. Check your database configuration and try again.</p>";
    echo "</div>";
}

echo "</div></body></html>";
?>

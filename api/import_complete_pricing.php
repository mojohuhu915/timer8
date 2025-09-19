<?php
/**
 * Complete Pricing Data Import from meds2 Database
 * 
 * This script imports all pricing-related fields from mcgkxyz_meds2.med_prices table:
 * - mg_amount -> total_units_in_package (total mg in package)
 * - dose_amount -> dosage_amount (mg per dose)
 * - price_egp -> total_price_egp (package price in EGP)
 * - dollar_dose_price -> price_per_dose (USD price per dose)
 */

// Set execution time and memory limits
set_time_limit(300);
ini_set('memory_limit', '256M');

// Enable error reporting
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Include database connection
require_once 'db.php';

// HTML output with styling
echo "<!DOCTYPE html>
<html>
<head>
    <title>Complete Pricing Import from meds2</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .warning { color: #ffc107; }
        .info { color: #007bff; }
        .section { margin: 20px 0; padding: 15px; border-left: 4px solid #007bff; background: #f8f9fa; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; font-size: 11px; }
        th, td { padding: 6px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #f2f2f2; font-weight: bold; }
        .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin: 20px 0; }
        .stat-box { padding: 15px; background: #e9ecef; border-radius: 5px; text-align: center; }
        .field-mapping { background: #e3f2fd; padding: 10px; border-radius: 5px; margin: 10px 0; }
    </style>
</head>
<body>
<div class='container'>
<h1>💰 Complete Pricing Data Import from meds2</h1>";

// Import statistics
$stats = [
    'found' => 0,
    'updated' => 0,
    'skipped' => 0,
    'errors' => 0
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

    // Show field mapping
    echo "<div class='section'>";
    echo "<h2 class='info'>🗺️ Field Mapping</h2>";
    echo "<div class='field-mapping'>";
    echo "<h3>meds2.med_prices → timer8.medtracker_medications</h3>";
    echo "<ul>";
    echo "<li><strong>mg_amount</strong> → <strong>total_units_in_package</strong> (Total mg in package/bottle)</li>";
    echo "<li><strong>dose_amount</strong> → <strong>dosage_amount</strong> (Mg per single dose)</li>";
    echo "<li><strong>price_egp</strong> → <strong>total_price_egp</strong> (Package price in Egyptian Pounds)</li>";
    echo "<li><strong>dollar_dose_price</strong> → <strong>price_per_dose</strong> (USD price per dose - PRIORITY)</li>";
    echo "<li><strong>price_per_dose</strong> → <strong>price_per_dose</strong> (Fallback if dollar_dose_price not available)</li>";
    echo "</ul>";
    echo "</div>";
    echo "</div>";

    // Check current MedTracker database
    echo "<div class='section'>";
    echo "<h2 class='info'>📊 Current MedTracker Status</h2>";
    $current_med_count = $pdo->query("SELECT COUNT(*) FROM medtracker_medications")->fetchColumn();
    $meds_with_pricing = $pdo->query("SELECT COUNT(*) FROM medtracker_medications WHERE price_per_dose IS NOT NULL AND price_per_dose > 0")->fetchColumn();
    $meds_with_total_mg = $pdo->query("SELECT COUNT(*) FROM medtracker_medications WHERE total_units_in_package IS NOT NULL AND total_units_in_package > 0")->fetchColumn();
    echo "<p class='info'>Total medications: {$current_med_count}</p>";
    echo "<p class='info'>Medications with pricing: {$meds_with_pricing}</p>";
    echo "<p class='info'>Medications with total mg data: {$meds_with_total_mg}</p>";
    echo "</div>";

    // Get pricing data from meds2
    echo "<div class='section'>";
    echo "<h2 class='info'>📋 Retrieving pricing data from meds2</h2>";

    $pricing_query = "
        SELECT 
            ml.id as med_id,
            ml.name as medication_name,
            mp.mg_amount,
            mp.dose_amount,
            mp.price_egp,
            mp.price_per_dose,
            mp.dollar_dose_price,
            mp.custom_price,
            mp.update_date
        FROM medlist ml
        INNER JOIN med_prices mp ON ml.id = mp.med_id
        WHERE (mp.mg_amount IS NOT NULL AND mp.mg_amount > 0)
           OR (mp.dose_amount IS NOT NULL AND mp.dose_amount > 0)
           OR (mp.price_egp IS NOT NULL AND mp.price_egp > 0)
           OR (mp.dollar_dose_price IS NOT NULL AND mp.dollar_dose_price > 0)
           OR (mp.price_per_dose IS NOT NULL AND mp.price_per_dose > 0)
        ORDER BY ml.name, mp.update_date DESC
    ";

    $pricing_data = $meds2_pdo->query($pricing_query)->fetchAll(PDO::FETCH_ASSOC);
    $stats['found'] = count($pricing_data);

    echo "<p class='info'>Found {$stats['found']} pricing records in meds2</p>";

    // Show sample data
    if (!empty($pricing_data)) {
        echo "<h3>Sample pricing data:</h3>";
        echo "<table>";
        echo "<tr><th>Medication</th><th>mg_amount</th><th>dose_amount</th><th>price_egp</th><th>dollar_dose_price</th><th>price_per_dose</th><th>Update Date</th></tr>";
        for ($i = 0; $i < min(5, count($pricing_data)); $i++) {
            $row = $pricing_data[$i];
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['medication_name']) . "</td>";
            echo "<td>" . ($row['mg_amount'] ?: 'NULL') . "</td>";
            echo "<td>" . ($row['dose_amount'] ?: 'NULL') . "</td>";
            echo "<td>" . ($row['price_egp'] ?: 'NULL') . "</td>";
            echo "<td>" . ($row['dollar_dose_price'] ?: 'NULL') . "</td>";
            echo "<td>" . ($row['price_per_dose'] ?: 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($row['update_date']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    echo "</div>";

    // Process pricing imports
    echo "<div class='section'>";
    echo "<h2 class='info'>🔄 Importing pricing data</h2>";

    // Group by medication name to get the latest pricing for each
    $grouped_pricing = [];
    foreach ($pricing_data as $row) {
        $med_name = trim($row['medication_name']);
        if (!isset($grouped_pricing[$med_name]) || 
            strtotime($row['update_date']) > strtotime($grouped_pricing[$med_name]['update_date'])) {
            $grouped_pricing[$med_name] = $row;
        }
    }

    echo "<p class='info'>Processing " . count($grouped_pricing) . " unique medications</p>";

    foreach ($grouped_pricing as $med_name => $pricing_info) {
        echo "<p><strong>Processing:</strong> " . htmlspecialchars($med_name) . "</p>";

        try {
            // Find corresponding medication in MedTracker
            $med_stmt = $pdo->prepare("
                SELECT id, total_units_in_package, dosage_amount, total_price_egp, price_per_dose 
                FROM medtracker_medications 
                WHERE name = ?
            ");
            $med_stmt->execute([$med_name]);
            $medication = $med_stmt->fetch(PDO::FETCH_ASSOC);

            if (!$medication) {
                echo "<span class='warning'>⚠️ SKIPPED: Medication not found in MedTracker</span><br>";
                $stats['skipped']++;
                continue;
            }

            $medication_id = $medication['id'];
            
            // Prepare update data
            $updates = [];
            $params = [];
            $changes = [];

            // Map mg_amount to total_units_in_package
            if ($pricing_info['mg_amount'] && $pricing_info['mg_amount'] > 0) {
                $new_total_mg = floatval($pricing_info['mg_amount']);
                if (!$medication['total_units_in_package'] || abs($medication['total_units_in_package'] - $new_total_mg) > 0.01) {
                    $updates[] = "total_units_in_package = ?";
                    $params[] = $new_total_mg;
                    $old_val = $medication['total_units_in_package'] ?: 'NULL';
                    $changes[] = "total_mg: {$old_val} → {$new_total_mg}";
                }
            }

            // Map dose_amount to dosage_amount
            if ($pricing_info['dose_amount'] && $pricing_info['dose_amount'] > 0) {
                $new_dose_amount = floatval($pricing_info['dose_amount']);
                if (!$medication['dosage_amount'] || abs($medication['dosage_amount'] - $new_dose_amount) > 0.01) {
                    $updates[] = "dosage_amount = ?";
                    $params[] = $new_dose_amount;
                    $old_val = $medication['dosage_amount'] ?: 'NULL';
                    $changes[] = "dose_mg: {$old_val} → {$new_dose_amount}";
                }
            }

            // Map price_egp to total_price_egp
            if ($pricing_info['price_egp'] && $pricing_info['price_egp'] > 0) {
                $new_price_egp = floatval($pricing_info['price_egp']);
                if (!$medication['total_price_egp'] || abs($medication['total_price_egp'] - $new_price_egp) > 0.01) {
                    $updates[] = "total_price_egp = ?";
                    $params[] = $new_price_egp;
                    $old_val = $medication['total_price_egp'] ?: 'NULL';
                    $changes[] = "price_egp: {$old_val} → {$new_price_egp}";
                }
            }

            // Map dollar_dose_price (priority) or price_per_dose to price_per_dose
            $new_price_per_dose = null;
            if ($pricing_info['dollar_dose_price'] && $pricing_info['dollar_dose_price'] > 0) {
                $new_price_per_dose = floatval($pricing_info['dollar_dose_price']);
                $source = "dollar_dose_price";
            } elseif ($pricing_info['price_per_dose'] && $pricing_info['price_per_dose'] > 0) {
                $new_price_per_dose = floatval($pricing_info['price_per_dose']);
                $source = "price_per_dose";
            }

            if ($new_price_per_dose) {
                if (!$medication['price_per_dose'] || abs($medication['price_per_dose'] - $new_price_per_dose) > 0.01) {
                    $updates[] = "price_per_dose = ?";
                    $params[] = $new_price_per_dose;
                    $old_val = $medication['price_per_dose'] ?: 'NULL';
                    $changes[] = "price_per_dose: {$old_val} → {$new_price_per_dose} (from {$source})";
                }
            }

            // If no updates needed, skip
            if (empty($updates)) {
                echo "<span class='info'>ℹ️ SKIPPED: All pricing data already up to date</span><br>";
                $stats['skipped']++;
                continue;
            }

            // Add updated_at timestamp
            $updates[] = "updated_at = CURRENT_TIMESTAMP";
            $params[] = $medication_id;

            // Execute update
            $update_sql = "UPDATE medtracker_medications SET " . implode(", ", $updates) . " WHERE id = ?";
            $update_stmt = $pdo->prepare($update_sql);
            $result = $update_stmt->execute($params);

            if ($result) {
                echo "<span class='success'>✅ SUCCESS: Updated " . implode(", ", $changes) . "</span><br>";
                $stats['updated']++;
            } else {
                echo "<span class='error'>❌ ERROR: Failed to update pricing data</span><br>";
                $stats['errors']++;
            }

        } catch (Exception $e) {
            echo "<span class='error'>❌ ERROR: " . htmlspecialchars($e->getMessage()) . "</span><br>";
            $stats['errors']++;
        }
    }
    echo "</div>";

    // Final Results
    echo "<div class='section'>";
    echo "<h2 class='success'>🎉 Import Complete!</h2>";

    echo "<div class='stats'>
        <div class='stat-box'>
            <h3>{$stats['found']}</h3>
            <p>Records Found</p>
        </div>
        <div class='stat-box'>
            <h3>{$stats['updated']}</h3>
            <p>Medications Updated</p>
        </div>
        <div class='stat-box'>
            <h3>{$stats['skipped']}</h3>
            <p>Records Skipped</p>
        </div>
        <div class='stat-box'>
            <h3>{$stats['errors']}</h3>
            <p>Errors</p>
        </div>
    </div>";

    // Final verification
    $final_meds_with_pricing = $pdo->query("SELECT COUNT(*) FROM medtracker_medications WHERE price_per_dose IS NOT NULL AND price_per_dose > 0")->fetchColumn();
    $final_meds_with_total_mg = $pdo->query("SELECT COUNT(*) FROM medtracker_medications WHERE total_units_in_package IS NOT NULL AND total_units_in_package > 0")->fetchColumn();
    
    echo "<p class='info'><strong>Final verification:</strong></p>";
    echo "<ul>";
    echo "<li>Medications with pricing: {$meds_with_pricing} → {$final_meds_with_pricing} (+" . ($final_meds_with_pricing - $meds_with_pricing) . ")</li>";
    echo "<li>Medications with total mg: {$meds_with_total_mg} → {$final_meds_with_total_mg} (+" . ($final_meds_with_total_mg - $meds_with_total_mg) . ")</li>";
    echo "</ul>";

    echo "<h3>Next Steps:</h3>
    <ul>
        <li>🔍 <a href='../meds3_prices.php'>Visit Price Editor</a> to verify imported data</li>
        <li>💰 Test price calculations with the imported data</li>
        <li>📊 Verify that all fields display correctly in the interface</li>
        <li>🧪 Test the price per dose calculations</li>
    </ul>";

    echo "</div>";

} catch (Exception $e) {
    echo "<div class='section'>";
    echo "<h2 class='error'>💥 Import Error</h2>";
    echo "<p class='error'><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Import has been aborted. Check your database configuration and try again.</p>";
    echo "</div>";
}

echo "</div></body></html>";
?>

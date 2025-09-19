<?php
/**
 * Import Dosage Amounts from meds2 Database
 * 
 * This script imports mg_amount values from mcgkxyz_meds2.med_prices table
 * and updates the dosage_amount field in medtracker_medications table.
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
    <title>Import Dosage Amounts from meds2</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .warning { color: #ffc107; }
        .info { color: #007bff; }
        .section { margin: 20px 0; padding: 15px; border-left: 4px solid #007bff; background: #f8f9fa; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { padding: 8px; text-align: left; border-bottom: 1px solid #ddd; font-size: 12px; }
        th { background-color: #f2f2f2; }
        .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin: 20px 0; }
        .stat-box { padding: 15px; background: #e9ecef; border-radius: 5px; text-align: center; }
    </style>
</head>
<body>
<div class='container'>
<h1>💊 Import Dosage Amounts from meds2</h1>";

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

    // Check current MedTracker database
    echo "<div class='section'>";
    echo "<h2 class='info'>📊 Current MedTracker Status</h2>";
    $current_med_count = $pdo->query("SELECT COUNT(*) FROM medtracker_medications")->fetchColumn();
    $meds_with_dosage = $pdo->query("SELECT COUNT(*) FROM medtracker_medications WHERE dosage_amount IS NOT NULL AND dosage_amount > 0")->fetchColumn();
    echo "<p class='info'>Total medications: {$current_med_count}</p>";
    echo "<p class='info'>Medications with dosage amounts: {$meds_with_dosage}</p>";
    echo "</div>";

    // Check med_prices table structure
    echo "<div class='section'>";
    echo "<h2 class='info'>🔍 Checking med_prices table structure</h2>";
    
    $prices_exists = $meds2_pdo->query("SHOW TABLES LIKE 'med_prices'")->rowCount() > 0;
    if (!$prices_exists) {
        throw new Exception("med_prices table not found in meds2 database");
    }

    // Check if mg_amount column exists
    $mg_amount_exists = $meds2_pdo->query("SHOW COLUMNS FROM med_prices LIKE 'mg_amount'")->rowCount() > 0;
    if (!$mg_amount_exists) {
        throw new Exception("mg_amount column not found in med_prices table");
    }

    echo "<p class='success'>✅ med_prices table and mg_amount column found</p>";
    echo "</div>";

    // Get dosage data from meds2
    echo "<div class='section'>";
    echo "<h2 class='info'>📋 Retrieving dosage data from meds2</h2>";

    $dosage_query = "
        SELECT 
            ml.id as med_id,
            ml.name as medication_name,
            mp.mg_amount,
            mp.update_date
        FROM medlist ml
        INNER JOIN med_prices mp ON ml.id = mp.med_id
        WHERE mp.mg_amount IS NOT NULL 
        AND mp.mg_amount > 0
        ORDER BY ml.name, mp.update_date DESC
    ";

    $dosage_data = $meds2_pdo->query($dosage_query)->fetchAll(PDO::FETCH_ASSOC);
    $stats['found'] = count($dosage_data);

    echo "<p class='info'>Found {$stats['found']} dosage records in meds2</p>";

    // Show sample data
    if (!empty($dosage_data)) {
        echo "<h3>Sample dosage data:</h3>";
        echo "<table>";
        echo "<tr><th>Medication Name</th><th>mg_amount</th><th>Update Date</th></tr>";
        for ($i = 0; $i < min(5, count($dosage_data)); $i++) {
            $row = $dosage_data[$i];
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['medication_name']) . "</td>";
            echo "<td>" . htmlspecialchars($row['mg_amount']) . "</td>";
            echo "<td>" . htmlspecialchars($row['update_date']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    echo "</div>";

    // Process dosage imports
    echo "<div class='section'>";
    echo "<h2 class='info'>🔄 Importing dosage amounts</h2>";

    // Group by medication name to get the latest dosage for each
    $grouped_dosages = [];
    foreach ($dosage_data as $row) {
        $med_name = trim($row['medication_name']);
        if (!isset($grouped_dosages[$med_name]) || 
            strtotime($row['update_date']) > strtotime($grouped_dosages[$med_name]['update_date'])) {
            $grouped_dosages[$med_name] = $row;
        }
    }

    echo "<p class='info'>Processing " . count($grouped_dosages) . " unique medications</p>";

    foreach ($grouped_dosages as $med_name => $dosage_info) {
        echo "<p>Processing: " . htmlspecialchars($med_name) . " (mg_amount: {$dosage_info['mg_amount']})</p>";

        try {
            // Find corresponding medication in MedTracker
            $med_stmt = $pdo->prepare("SELECT id, dosage_amount FROM medtracker_medications WHERE name = ?");
            $med_stmt->execute([$med_name]);
            $medication = $med_stmt->fetch(PDO::FETCH_ASSOC);

            if (!$medication) {
                echo "<span class='warning'>⚠️ SKIPPED: Medication not found in MedTracker</span><br>";
                $stats['skipped']++;
                continue;
            }

            $medication_id = $medication['id'];
            $current_dosage = $medication['dosage_amount'];
            $new_dosage = floatval($dosage_info['mg_amount']);

            // Check if update is needed
            if ($current_dosage && abs($current_dosage - $new_dosage) < 0.01) {
                echo "<span class='info'>ℹ️ SKIPPED: Dosage already up to date ({$current_dosage} mg)</span><br>";
                $stats['skipped']++;
                continue;
            }

            // Update dosage amount
            $update_stmt = $pdo->prepare("
                UPDATE medtracker_medications 
                SET dosage_amount = ?, updated_at = CURRENT_TIMESTAMP 
                WHERE id = ?
            ");
            
            $result = $update_stmt->execute([$new_dosage, $medication_id]);

            if ($result) {
                $old_text = $current_dosage ? "{$current_dosage} mg" : "NULL";
                echo "<span class='success'>✅ SUCCESS: Updated dosage from {$old_text} to {$new_dosage} mg</span><br>";
                $stats['updated']++;
            } else {
                echo "<span class='error'>❌ ERROR: Failed to update dosage</span><br>";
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
            <p>Dosages Updated</p>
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
    $final_meds_with_dosage = $pdo->query("SELECT COUNT(*) FROM medtracker_medications WHERE dosage_amount IS NOT NULL AND dosage_amount > 0")->fetchColumn();
    
    echo "<p class='info'><strong>Final verification:</strong></p>";
    echo "<ul>";
    echo "<li>Medications with dosage amounts: {$meds_with_dosage} → {$final_meds_with_dosage} (+" . ($final_meds_with_dosage - $meds_with_dosage) . ")</li>";
    echo "</ul>";

    echo "<h3>Next Steps:</h3>
    <ul>
        <li>🔍 <a href='../meds3_prices.php'>Visit Price Editor</a> to verify dosage amounts</li>
        <li>💰 Check that price calculations use the updated dosage amounts</li>
        <li>📊 Verify that the dosage amounts display correctly in the interface</li>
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

<?php
/**
 * Simple Working Migration Script: meds2 to MedTracker
 *
 * This script actually migrates data from meds2 to the current system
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
    <title>MedTracker Migration</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .warning { color: #ffc107; }
        .info { color: #007bff; }
        .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin: 20px 0; }
        .stat-box { padding: 15px; background: #e9ecef; border-radius: 5px; text-align: center; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 5px; overflow-x: auto; }
    </style>
</head>
<body>
<div class='container'>
<h1>🔄 MedTracker Migration Tool</h1>";

// Migration statistics
$stats = [
    'found' => 0,
    'imported' => 0,
    'skipped' => 0,
    'errors' => 0
];

try {
    // Connect to meds2 database
    echo "<h2 class='info'>📡 Connecting to meds2 database...</h2>";

    $meds2_pdo = new PDO(
        "mysql:host=localhost;dbname=mcgkxyz_meds2;charset=utf8mb4",
        "mcgkxyz_masterpop",
        "aA0109587045",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    echo "<p class='success'>✅ Connected to meds2 database successfully</p>";

    // Check current MedTracker database
    echo "<h2 class='info'>📊 Checking current MedTracker database...</h2>";
    $current_count = $pdo->query("SELECT COUNT(*) FROM medtracker_medications")->fetchColumn();
    echo "<p class='info'>Current medications in MedTracker: {$current_count}</p>";

    // Get meds2 table structure
    echo "<h2 class='info'>🔍 Analyzing meds2 database structure...</h2>";

    // Check what tables exist
    $tables = $meds2_pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "<p>Available tables: " . implode(', ', $tables) . "</p>";

    if (!in_array('medlist', $tables)) {
        throw new Exception("medlist table not found in meds2 database");
    }

    // Get medlist structure
    $columns = $meds2_pdo->query("DESCRIBE medlist")->fetchAll();
    echo "<p>Medlist columns:</p><pre>";
    foreach ($columns as $col) {
        echo $col['Field'] . " (" . $col['Type'] . ")\n";
    }
    echo "</pre>";

    // Fetch all medications from meds2
    echo "<h2 class='info'>📋 Fetching medications from meds2...</h2>";

    $meds2_medications = $meds2_pdo->query("SELECT * FROM medlist ORDER BY name")->fetchAll();
    $stats['found'] = count($meds2_medications);

    echo "<p class='info'>Found {$stats['found']} medications in meds2 database</p>";

    if ($stats['found'] == 0) {
        echo "<p class='warning'>⚠️ No medications found to migrate</p>";
    } else {
        // Show sample data
        echo "<h3>Sample medication data:</h3><pre>";
        if (isset($meds2_medications[0])) {
            print_r($meds2_medications[0]);
        }
        echo "</pre>";

        // Create backup
        echo "<h2 class='info'>💾 Creating backup...</h2>";
        $backup_table = 'medtracker_medications_backup_' . date('Y_m_d_H_i_s');
        $pdo->exec("CREATE TABLE {$backup_table} AS SELECT * FROM medtracker_medications");
        echo "<p class='success'>✅ Backup created: {$backup_table}</p>";

        // Process each medication
        echo "<h2 class='info'>🔄 Processing medications...</h2>";

        foreach ($meds2_medications as $index => $med) {
            $progress = $index + 1;
            echo "<p>Processing [{$progress}/{$stats['found']}]: " . htmlspecialchars($med['name']) . "</p>";

            try {
                // Check if medication already exists
                $existing = $pdo->prepare("SELECT COUNT(*) FROM medtracker_medications WHERE name = ?");
                $existing->execute([trim($med['name'])]);

                if ($existing->fetchColumn() > 0) {
                    echo "<span class='warning'>⚠️ SKIPPED: Already exists</span><br>";
                    $stats['skipped']++;
                    continue;
                }

                // Extract dosage from name
                $dosage_amount = 1.0;
                $dosage_unit = 'mg';

                if (preg_match('/(\d+(?:\.\d+)?)\s*(mg|g|mcg|ml|iu)\b/i', $med['name'], $matches)) {
                    $dosage_amount = floatval($matches[1]);
                    $dosage_unit = strtolower($matches[2]);
                }

                // Convert status to visibility
                $is_visible = 1; // Default visible
                if (isset($med['status'])) {
                    $is_visible = ($med['status'] === 'lock' || $med['status'] === 'locked') ? 0 : 1;
                }

                // Map other fields
                $ingredient = isset($med['ingredient']) ? trim($med['ingredient']) : null;
                $half_life = isset($med['half_life_hours']) && is_numeric($med['half_life_hours']) ? floatval($med['half_life_hours']) : null;
                $price_per_dose = isset($med['price_per_dose']) && is_numeric($med['price_per_dose']) ? floatval($med['price_per_dose']) : null;
                $total_price_egp = isset($med['total_price_egp']) && is_numeric($med['total_price_egp']) ? floatval($med['total_price_egp']) : null;
                $total_units = isset($med['total_units_in_package']) && is_numeric($med['total_units_in_package']) ? intval($med['total_units_in_package']) : null;
                $description = isset($med['description']) ? trim($med['description']) : null;

                // Insert into MedTracker
                $insert_sql = "
                    INSERT INTO medtracker_medications (
                        name, ingredient, dosage_amount, dosage_unit,
                        half_life_hours, price_per_dose, total_price_egp,
                        total_units_in_package, is_visible, description
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ";

                $insert_stmt = $pdo->prepare($insert_sql);
                $result = $insert_stmt->execute([
                    trim($med['name']),
                    $ingredient,
                    $dosage_amount,
                    $dosage_unit,
                    $half_life,
                    $price_per_dose,
                    $total_price_egp,
                    $total_units,
                    $is_visible,
                    $description
                ]);

                if ($result) {
                    echo "<span class='success'>✅ SUCCESS: Imported</span><br>";
                    $stats['imported']++;
                } else {
                    echo "<span class='error'>❌ ERROR: Failed to insert</span><br>";
                    $stats['errors']++;
                }

            } catch (Exception $e) {
                echo "<span class='error'>❌ ERROR: " . htmlspecialchars($e->getMessage()) . "</span><br>";
                $stats['errors']++;
            }
        }
    }

    // Display final results
    echo "<h2 class='success'>🎉 Migration Complete!</h2>";

    echo "<div class='stats'>
        <div class='stat-box'>
            <h3>{$stats['found']}</h3>
            <p>Found</p>
        </div>
        <div class='stat-box'>
            <h3>{$stats['imported']}</h3>
            <p>Imported</p>
        </div>
        <div class='stat-box'>
            <h3>{$stats['skipped']}</h3>
            <p>Skipped</p>
        </div>
        <div class='stat-box'>
            <h3>{$stats['errors']}</h3>
            <p>Errors</p>
        </div>
    </div>";

    $success_rate = $stats['found'] > 0 ? round(($stats['imported'] / $stats['found']) * 100, 1) : 0;
    echo "<p class='info'><strong>Success Rate: {$success_rate}%</strong></p>";

    // Check final count
    $final_count = $pdo->query("SELECT COUNT(*) FROM medtracker_medications")->fetchColumn();
    echo "<p class='info'>Total medications in MedTracker now: {$final_count}</p>";

    echo "<h3>Next Steps:</h3>
    <ul>
        <li>🔍 Visit <a href='../medtracker.php'>MedTracker</a> to verify the imported medications</li>
        <li>👁️ Test the visibility toggle functionality</li>
        <li>💰 Verify price calculations are working</li>
        <li>🧪 Test adding new medications and recording intake</li>
    </ul>";

} catch (Exception $e) {
    echo "<h2 class='error'>💥 Migration Error</h2>";
    echo "<p class='error'><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Please check your database configuration and try again.</p>";
}

echo "</div></body></html>";
?>

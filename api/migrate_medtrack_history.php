<?php
/**
 * MedTrack History Migration Script
 *
 * This script imports medication intake history from the meds2 'medtrack' table
 * into the MedTracker 'medtracker_taken_logs' table for daily medication records.
 */

// Set execution time and memory limits
set_time_limit(900); // 15 minutes for large datasets
ini_set('memory_limit', '1G');

// Enable error reporting
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Include database connection
require_once 'db.php';

// HTML output with styling
echo "<!DOCTYPE html>
<html>
<head>
    <title>MedTracker History Migration</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .warning { color: #ffc107; }
        .info { color: #007bff; }
        .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin: 20px 0; }
        .stat-box { padding: 15px; background: #e9ecef; border-radius: 5px; text-align: center; }
        .section { margin: 20px 0; padding: 15px; border-left: 4px solid #007bff; background: #f8f9fa; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 5px; overflow-x: auto; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { padding: 6px; text-align: left; border-bottom: 1px solid #ddd; font-size: 11px; }
        th { background-color: #f2f2f2; }
        .progress { background: #e9ecef; border-radius: 10px; height: 20px; margin: 10px 0; }
        .progress-bar { background: #007bff; height: 100%; border-radius: 10px; transition: width 0.3s; }
    </style>
</head>
<body>
<div class='container'>
<h1>📊 MedTracker History Migration</h1>
<p class='info'>Importing medication intake records from meds2 medtrack table...</p>";

// Migration statistics
$stats = [
    'found' => 0,
    'imported' => 0,
    'skipped' => 0,
    'errors' => 0,
    'medication_matches' => 0,
    'medication_misses' => 0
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

    // Check current MedTracker status
    echo "<div class='section'>";
    echo "<h2 class='info'>📊 Current MedTracker Status</h2>";
    $current_medications = $pdo->query("SELECT COUNT(*) FROM medtracker_medications")->fetchColumn();
    $current_logs = $pdo->query("SELECT COUNT(*) FROM medtracker_taken_logs")->fetchColumn();
    $current_summaries = $pdo->query("SELECT COUNT(*) FROM medtracker_daily_summary")->fetchColumn();

    echo "<p class='info'>Current medications: {$current_medications}</p>";
    echo "<p class='info'>Current intake logs: {$current_logs}</p>";
    echo "<p class='info'>Current daily summaries: {$current_summaries}</p>";
    echo "</div>";

    // Check medtrack table structure
    echo "<div class='section'>";
    echo "<h2 class='info'>🔍 Analyzing medtrack table...</h2>";

    // Verify medtrack table exists
    $medtrack_exists = $meds2_pdo->query("SHOW TABLES LIKE 'medtrack'")->rowCount() > 0;
    if (!$medtrack_exists) {
        throw new Exception("medtrack table not found in meds2 database");
    }

    // Get table structure
    $columns = $meds2_pdo->query("DESCRIBE medtrack")->fetchAll();
    echo "<h3>medtrack table structure:</h3>";
    echo "<table><tr><th>Field</th><th>Type</th><th>Description</th></tr>";
    foreach ($columns as $col) {
        echo "<tr><td><strong>{$col['Field']}</strong></td><td>{$col['Type']}</td><td>";
        switch($col['Field']) {
            case 'id': echo 'Record ID'; break;
            case 'medname': echo 'Medication name'; break;
            case 'active_date': echo 'Date/time medication was taken'; break;
            case 'dosage': echo 'Dosage information'; break;
            case 'default_half_life': echo 'Half-life in hours'; break;
            case 'med_ingredient': echo 'Active ingredient'; break;
            default: echo 'Medication tracking field'; break;
        }
        echo "</td></tr>";
    }
    echo "</table>";

    // Get total records count
    $total_records = $meds2_pdo->query("SELECT COUNT(*) FROM medtrack")->fetchColumn();
    $stats['found'] = $total_records;
    echo "<p class='info'>Found {$total_records} intake records in medtrack table</p>";

    if ($total_records == 0) {
        echo "<p class='warning'>⚠️ No intake records found to migrate</p>";
        echo "</div></div></body></html>";
        exit;
    }

    // Show date range - first check what date column exists
    $column_names = array_column($columns, 'Field');
    echo "<p class='info'>Available columns: " . implode(', ', $column_names) . "</p>";

    // Find the correct date column
    $date_column = null;
    $possible_date_columns = ['dose_date', 'active_date', 'date', 'created_at', 'timestamp', 'time_date', 'datetime'];

    foreach ($possible_date_columns as $col) {
        if (in_array($col, $column_names)) {
            $date_column = $col;
            break;
        }
    }

    if (!$date_column) {
        echo "<p class='error'>❌ No date column found! Available columns: " . implode(', ', $column_names) . "</p>";
        echo "</div></div></body></html>";
        exit;
    }

    echo "<p class='info'>Using date column: <strong>{$date_column}</strong></p>";

    try {
        $date_range = $meds2_pdo->query("
            SELECT
                MIN(`{$date_column}`) as earliest,
                MAX(`{$date_column}`) as latest,
                COUNT(DISTINCT DATE(`{$date_column}`)) as unique_days
            FROM medtrack
        ")->fetch();
    } catch (Exception $e) {
        echo "<p class='error'>❌ Error querying date range: " . $e->getMessage() . "</p>";
        echo "<p class='info'>Trying alternative approach...</p>";

        // Try without date functions
        $date_range = $meds2_pdo->query("
            SELECT
                MIN(`{$date_column}`) as earliest,
                MAX(`{$date_column}`) as latest,
                COUNT(*) as total_records
            FROM medtrack
        ")->fetch();
        $date_range['unique_days'] = 'Unknown';
    }

    echo "<p class='info'>Date range: {$date_range['earliest']} to {$date_range['latest']}</p>";
    echo "<p class='info'>Unique days with records: {$date_range['unique_days']}</p>";

    // Show sample data
    echo "<h3>Sample medtrack records:</h3>";
    try {
        $sample_records = $meds2_pdo->query("SELECT * FROM medtrack ORDER BY `{$date_column}` DESC LIMIT 5")->fetchAll();
    } catch (Exception $e) {
        echo "<p class='error'>❌ Error getting sample data: " . $e->getMessage() . "</p>";
        $sample_records = $meds2_pdo->query("SELECT * FROM medtrack LIMIT 5")->fetchAll();
    }
    echo "<table><tr>";
    foreach (array_keys($sample_records[0]) as $key) {
        if (!is_numeric($key)) echo "<th>{$key}</th>";
    }
    echo "</tr>";
    foreach ($sample_records as $record) {
        echo "<tr>";
        foreach ($record as $key => $value) {
            if (!is_numeric($key)) echo "<td>" . htmlspecialchars($value ?? 'NULL') . "</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
    echo "</div>";

    // Create backup
    echo "<div class='section'>";
    echo "<h2 class='info'>💾 Creating backup...</h2>";
    $backup_timestamp = date('Y_m_d_H_i_s');

    $pdo->exec("CREATE TABLE medtracker_taken_logs_backup_{$backup_timestamp} AS SELECT * FROM medtracker_taken_logs");
    $pdo->exec("CREATE TABLE medtracker_daily_summary_backup_{$backup_timestamp} AS SELECT * FROM medtracker_daily_summary");

    echo "<p class='success'>✅ Backups created with timestamp: {$backup_timestamp}</p>";
    echo "</div>";

    // Get current medications for matching
    echo "<div class='section'>";
    echo "<h2 class='info'>🔗 Preparing medication matching...</h2>";

    $current_meds = $pdo->query("SELECT id, name FROM medtracker_medications")->fetchAll(PDO::FETCH_KEY_PAIR);
    echo "<p class='info'>Available medications in MedTracker: " . count($current_meds) . "</p>";

    // Create medication name mapping (case-insensitive)
    $med_name_map = [];
    foreach ($current_meds as $id => $name) {
        $med_name_map[strtolower(trim($name))] = $id;
    }
    echo "</div>";

    // Process medtrack records
    echo "<div class='section'>";
    echo "<h2 class='info'>🔄 Processing intake records...</h2>";

    // Get all medtrack records
    try {
        $medtrack_records = $meds2_pdo->query("
            SELECT * FROM medtrack
            ORDER BY `{$date_column}` ASC
        ")->fetchAll();
    } catch (Exception $e) {
        echo "<p class='error'>❌ Error getting medtrack records: " . $e->getMessage() . "</p>";
        echo "<p class='info'>Trying without ORDER BY...</p>";
        $medtrack_records = $meds2_pdo->query("SELECT * FROM medtrack")->fetchAll();
    }

    $batch_size = 100;
    $total_batches = ceil(count($medtrack_records) / $batch_size);

    echo "<p class='info'>Processing {$total_records} records in {$total_batches} batches of {$batch_size}...</p>";

    foreach (array_chunk($medtrack_records, $batch_size) as $batch_index => $batch) {
        $current_batch = $batch_index + 1;
        echo "<h3>Batch {$current_batch}/{$total_batches}</h3>";
        echo "<div class='progress'><div class='progress-bar' style='width: " . (($current_batch / $total_batches) * 100) . "%'></div></div>";

        foreach ($batch as $record) {
            $med_name = trim($record['medname']);
            $med_name_lower = strtolower($med_name);

            // Properly format the date for MySQL TIMESTAMP
            $raw_date = $record[$date_column];
            $record_date = null;

            if (!empty($raw_date)) {
                try {
                    // Handle different date formats from meds2 database
                    $date_obj = null;

                    // Try the specific format we see: "01 Apr, 2023 04:43 am"
                    $date_obj = DateTime::createFromFormat('d M, Y h:i a', $raw_date);

                    if (!$date_obj) {
                        // Try standard formats as fallback
                        $date_obj = new DateTime($raw_date);
                    }

                    if ($date_obj) {
                        $record_date = $date_obj->format('Y-m-d H:i:s');
                    } else {
                        throw new Exception("Could not parse date");
                    }
                } catch (Exception $e) {
                    echo "<span class='error'>❌ SKIPPED: Invalid date format '{$raw_date}' for {$med_name} - " . $e->getMessage() . "</span><br>";
                    $stats['errors']++;
                    continue;
                }
            } else {
                echo "<span class='error'>❌ SKIPPED: Empty date for {$med_name}</span><br>";
                $stats['errors']++;
                continue;
            }

            echo "<p>Processing: " . htmlspecialchars($med_name) . " on " . $record_date . " (raw: " . htmlspecialchars($raw_date) . ")</p>";

            try {
                // Find matching medication
                $medication_id = null;
                if (isset($med_name_map[$med_name_lower])) {
                    $medication_id = $med_name_map[$med_name_lower];
                    $stats['medication_matches']++;
                } else {
                    // Try partial matching
                    foreach ($med_name_map as $stored_name => $stored_id) {
                        if (strpos($stored_name, $med_name_lower) !== false || strpos($med_name_lower, $stored_name) !== false) {
                            $medication_id = $stored_id;
                            $stats['medication_matches']++;
                            echo "<span class='warning'>⚠️ PARTIAL MATCH: '{$med_name}' → '{$stored_name}'</span><br>";
                            break;
                        }
                    }
                }

                if (!$medication_id) {
                    echo "<span class='error'>❌ SKIPPED: Medication '{$med_name}' not found in MedTracker</span><br>";
                    $stats['medication_misses']++;
                    $stats['skipped']++;
                    continue;
                }

                // Check if record already exists
                $existing_check = $pdo->prepare("
                    SELECT COUNT(*) FROM medtracker_taken_logs
                    WHERE medication_id = ? AND taken_at = ?
                ");
                $existing_check->execute([$medication_id, $record_date]);

                if ($existing_check->fetchColumn() > 0) {
                    echo "<span class='warning'>⚠️ SKIPPED: Record already exists</span><br>";
                    $stats['skipped']++;
                    continue;
                }

                // Extract dosage information from details field
                $dosage_amount = 1.0;
                $dosage_unit = 'mg';

                if (isset($record['details']) && !empty($record['details'])) {
                    if (preg_match('/(\d+(?:\.\d+)?)\s*(mg|g|mcg|ml|iu|units?)\b/i', $record['details'], $matches)) {
                        $dosage_amount = floatval($matches[1]);
                        $dosage_unit = strtolower($matches[2]);
                    } elseif (preg_match('/(\d+(?:\.\d+)?)/', $record['details'], $matches)) {
                        $dosage_amount = floatval($matches[1]);
                    }
                }

                // Insert into medtracker_taken_logs
                $insert_sql = "
                    INSERT INTO medtracker_taken_logs (
                        medication_id, taken_at, dosage_amount, dosage_unit, notes
                    ) VALUES (?, ?, ?, ?, ?)
                ";

                $notes = "Imported from meds2 medtrack";
                if (isset($record['med_ingredient']) && !empty($record['med_ingredient'])) {
                    $notes .= " | Ingredient: " . $record['med_ingredient'];
                }
                if (isset($record['details']) && !empty($record['details'])) {
                    $notes .= " | Details: " . $record['details'];
                }
                if (isset($record['default_half_life']) && is_numeric($record['default_half_life'])) {
                    $notes .= " | Half-life: " . $record['default_half_life'] . "h";
                }

                $insert_stmt = $pdo->prepare($insert_sql);

                // Debug: Show what we're trying to insert
                echo "<span class='info'>🔍 DEBUG: Inserting - Med ID: {$medication_id}, Date: '{$record_date}', Dosage: {$dosage_amount} {$dosage_unit}</span><br>";

                $result = $insert_stmt->execute([
                    $medication_id,
                    $record_date,
                    $dosage_amount,
                    $dosage_unit,
                    $notes
                ]);

                if ($result) {
                    // Verify the insert worked by checking the inserted record
                    $verify_stmt = $pdo->prepare("SELECT taken_at FROM medtracker_taken_logs WHERE id = LAST_INSERT_ID()");
                    $verify_stmt->execute();
                    $inserted_record = $verify_stmt->fetch();

                    if ($inserted_record && !empty($inserted_record['taken_at'])) {
                        echo "<span class='success'>✅ SUCCESS: Imported intake record with taken_at: {$inserted_record['taken_at']}</span><br>";
                        $stats['imported']++;
                    } else {
                        echo "<span class='warning'>⚠️ WARNING: Record inserted but taken_at is empty!</span><br>";
                        $stats['errors']++;
                    }
                } else {
                    $error_info = $insert_stmt->errorInfo();
                    echo "<span class='error'>❌ ERROR: Failed to insert record - " . $error_info[2] . "</span><br>";
                    $stats['errors']++;
                }

            } catch (Exception $e) {
                echo "<span class='error'>❌ ERROR: " . htmlspecialchars($e->getMessage()) . "</span><br>";
                $stats['errors']++;
            }
        }
    }
    echo "</div>";

    // Final Results
    echo "<div class='section'>";
    echo "<h2 class='success'>🎉 History Migration Complete!</h2>";

    echo "<div class='stats'>
        <div class='stat-box'>
            <h3>{$stats['imported']}</h3>
            <p>Records Imported</p>
        </div>
        <div class='stat-box'>
            <h3>{$stats['medication_matches']}</h3>
            <p>Medication Matches</p>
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

    // Final counts
    $final_logs = $pdo->query("SELECT COUNT(*) FROM medtracker_taken_logs")->fetchColumn();
    $final_summaries = $pdo->query("SELECT COUNT(*) FROM medtracker_daily_summary")->fetchColumn();

    echo "<p class='info'><strong>Final counts:</strong></p>";
    echo "<ul>";
    echo "<li>Intake logs: {$current_logs} → {$final_logs} (+" . ($final_logs - $current_logs) . ")</li>";
    echo "<li>Daily summaries: {$current_summaries} → {$final_summaries}</li>";
    echo "</ul>";

    $success_rate = $stats['found'] > 0 ? round(($stats['imported'] / $stats['found']) * 100, 1) : 0;
    echo "<p class='info'><strong>Success Rate: {$success_rate}%</strong></p>";

    if ($stats['medication_misses'] > 0) {
        echo "<h3 class='warning'>⚠️ Unmatched Medications</h3>";
        echo "<p>Some medications from medtrack couldn't be matched. Consider:</p>";
        echo "<ul>";
        echo "<li>Running the medication migration first</li>";
        echo "<li>Manually adding missing medications</li>";
        echo "<li>Checking for name variations</li>";
        echo "</ul>";
    }

    echo "<h3>Next Steps:</h3>
    <ul>
        <li>🔍 <a href='../medtracker.php'>Visit MedTracker</a> to verify imported history</li>
        <li>📊 Check daily summaries and intake patterns</li>
        <li>📈 Verify medication effectiveness tracking</li>
        <li>🔄 Test the complete medication tracking workflow</li>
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

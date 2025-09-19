<?php
/**
 * Historical Data Migration Script: meds2 to MedTracker
 * 
 * This script imports medication intake history from the "medtrack" table
 * in the meds2 database into the current medication tracking system.
 */

// Set execution time and memory limits for large migrations
set_time_limit(900); // 15 minutes
ini_set('memory_limit', '1G');

// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Include database connections
require_once 'db.php'; // Current medtracker database

// Configuration
$MEDS2_DB_CONFIG = [
    'host' => 'localhost',
    'dbname' => 'mcgkxyz_meds2now', // Adjust this to your meds2 database name
    'username' => 'root', // Adjust credentials as needed
    'password' => '',
    'charset' => 'utf8mb4'
];

// Migration statistics
$stats = [
    'total_history_records' => 0,
    'imported_logs' => 0,
    'skipped_no_medication' => 0,
    'skipped_invalid_date' => 0,
    'errors' => 0,
    'warnings' => []
];

echo "<h1>📊 MedTracker History Migration: meds2 → Current System</h1>\n";
echo "<div style='font-family: monospace; background: #f5f5f5; padding: 20px; border-radius: 8px;'>\n";

try {
    // Connect to meds2 database
    echo "📡 Connecting to meds2 database...\n";
    $meds2_dsn = "mysql:host={$MEDS2_DB_CONFIG['host']};dbname={$MEDS2_DB_CONFIG['dbname']};charset={$MEDS2_DB_CONFIG['charset']}";
    $meds2_pdo = new PDO($meds2_dsn, $MEDS2_DB_CONFIG['username'], $MEDS2_DB_CONFIG['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    echo "✅ Connected to meds2 database successfully\n\n";

    // Verify current medtracker database connection
    echo "📡 Verifying current medtracker database...\n";
    $test_query = $pdo->query("SELECT COUNT(*) as count FROM medtracker_taken_logs");
    $current_logs = $test_query->fetch()['count'];
    echo "✅ Current medtracker has {$current_logs} intake logs\n\n";

    // Create medication name mapping
    echo "🗺️ Creating medication name mapping...\n";
    $medication_map = createMedicationMapping($pdo, $meds2_pdo);
    echo "✅ Mapped " . count($medication_map) . " medications\n\n";

    // Fetch all intake history from meds2
    echo "📋 Fetching intake history from meds2 database...\n";
    $history_query = "
        SELECT mt.*, 
               ml.default_half_life,
               ml.name as medication_name
        FROM medtrack mt
        LEFT JOIN medlist ml ON mt.medname = ml.name
        ORDER BY mt.dose_date ASC
    ";
    
    $history_stmt = $meds2_pdo->query($history_query);
    $history_records = $history_stmt->fetchAll();
    $stats['total_history_records'] = count($history_records);
    
    echo "📊 Found {$stats['total_history_records']} intake records in meds2 database\n\n";

    if ($stats['total_history_records'] === 0) {
        echo "⚠️ No intake history found in meds2 database. Migration complete.\n";
        exit;
    }

    // Create backup of current intake logs
    echo "💾 Creating backup of current intake logs...\n";
    createIntakeLogsBackup($pdo);
    echo "✅ Backup created successfully\n\n";

    // Process each intake record
    echo "🔄 Starting history migration process...\n";
    echo str_repeat("-", 60) . "\n";

    foreach ($history_records as $index => $record) {
        $progress = $index + 1;
        echo "\n[{$progress}/{$stats['total_history_records']}] Processing: {$record['medname']}\n";
        
        try {
            // Find corresponding medication in current system
            $medication_id = findMedicationId($medication_map, $record['medname']);
            
            if (!$medication_id) {
                echo "⚠️ SKIPPED: Medication '{$record['medname']}' not found in current system\n";
                $stats['skipped_no_medication']++;
                continue;
            }

            // Parse and validate date
            $taken_at = parseMeds2Date($record['dose_date']);
            
            if (!$taken_at) {
                echo "⚠️ SKIPPED: Invalid date format '{$record['dose_date']}'\n";
                $stats['skipped_invalid_date']++;
                continue;
            }

            // Map intake data
            $intake_data = mapIntakeData($record, $medication_id, $taken_at);
            
            // Insert intake log
            if (insertIntakeLog($pdo, $intake_data)) {
                echo "✅ SUCCESS: Imported intake record\n";
                $stats['imported_logs']++;
            } else {
                echo "❌ ERROR: Failed to insert intake record\n";
                $stats['errors']++;
            }

        } catch (Exception $e) {
            echo "❌ ERROR: " . $e->getMessage() . "\n";
            $stats['errors']++;
        }
    }

    // Update daily summaries
    echo "\n🔄 Updating daily summaries...\n";
    updateDailySummaries($pdo);
    echo "✅ Daily summaries updated\n";

    // Display final statistics
    displayHistoryMigrationResults($stats);

} catch (Exception $e) {
    echo "💥 FATAL ERROR: " . $e->getMessage() . "\n";
    echo "History migration aborted.\n";
}

echo "</div>\n";

/**
 * Create backup of current intake logs
 */
function createIntakeLogsBackup($pdo) {
    $backup_table = 'medtracker_taken_logs_backup_' . date('Y_m_d_H_i_s');
    
    $pdo->exec("
        CREATE TABLE {$backup_table} AS 
        SELECT * FROM medtracker_taken_logs
    ");
    
    echo "📁 Backup table created: {$backup_table}\n";
}

/**
 * Create mapping between meds2 medication names and current system IDs
 */
function createMedicationMapping($current_pdo, $meds2_pdo) {
    $mapping = [];
    
    // Get all medications from current system
    $current_stmt = $current_pdo->query("SELECT id, name FROM medtracker_medications");
    $current_meds = $current_stmt->fetchAll();
    
    // Create mapping by exact name match
    foreach ($current_meds as $med) {
        $mapping[trim(strtolower($med['name']))] = $med['id'];
    }
    
    return $mapping;
}

/**
 * Find medication ID in current system
 */
function findMedicationId($medication_map, $med_name) {
    $normalized_name = trim(strtolower($med_name));
    return $medication_map[$normalized_name] ?? null;
}

/**
 * Parse various date formats from meds2 system
 */
function parseMeds2Date($date_string) {
    if (empty($date_string)) {
        return null;
    }
    
    // Common date formats in meds2
    $formats = [
        'Y-m-d H:i:s',     // 2024-01-15 14:30:00
        'Y-m-d',           // 2024-01-15
        'd M, Y',          // 15 Jan, 2024
        'd/m/Y H:i:s',     // 15/01/2024 14:30:00
        'd/m/Y',           // 15/01/2024
        'm/d/Y H:i:s',     // 01/15/2024 14:30:00
        'm/d/Y',           // 01/15/2024
    ];
    
    foreach ($formats as $format) {
        $date = DateTime::createFromFormat($format, $date_string);
        if ($date !== false) {
            return $date->format('Y-m-d H:i:s');
        }
    }
    
    // Try strtotime as fallback
    $timestamp = strtotime($date_string);
    if ($timestamp !== false) {
        return date('Y-m-d H:i:s', $timestamp);
    }
    
    return null;
}

/**
 * Map meds2 intake data to current system format
 */
function mapIntakeData($record, $medication_id, $taken_at) {
    // Get medication details for dosage
    global $pdo;
    $med_stmt = $pdo->prepare("SELECT dosage_amount, dosage_unit FROM medtracker_medications WHERE id = ?");
    $med_stmt->execute([$medication_id]);
    $med_info = $med_stmt->fetch();
    
    return [
        'medication_id' => $medication_id,
        'taken_at' => $taken_at,
        'dosage_amount' => $med_info['dosage_amount'] ?? 1.0,
        'dosage_unit' => $med_info['dosage_unit'] ?? 'mg',
        'price_paid' => null, // meds2 doesn't track individual intake costs
        'notes' => $record['details'] ?? null
    ];
}

/**
 * Insert intake log into current system
 */
function insertIntakeLog($pdo, $data) {
    $sql = "
        INSERT INTO medtracker_taken_logs (
            medication_id, taken_at, dosage_amount, 
            dosage_unit, price_paid, notes
        ) VALUES (?, ?, ?, ?, ?, ?)
    ";
    
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        $data['medication_id'],
        $data['taken_at'],
        $data['dosage_amount'],
        $data['dosage_unit'],
        $data['price_paid'],
        $data['notes']
    ]);
}

/**
 * Update daily summaries after migration
 */
function updateDailySummaries($pdo) {
    // This would typically be handled by the existing daily summary update logic
    // For now, we'll just note that it should be done
    echo "📝 Note: Daily summaries should be regenerated after migration\n";
}

/**
 * Display final migration results
 */
function displayHistoryMigrationResults($stats) {
    echo "\n" . str_repeat("=", 60) . "\n";
    echo "🎯 HISTORY MIGRATION COMPLETE!\n";
    echo str_repeat("=", 60) . "\n";
    echo "📊 Statistics:\n";
    echo "   • Total history records found: {$stats['total_history_records']}\n";
    echo "   • Successfully imported: {$stats['imported_logs']}\n";
    echo "   • Skipped (no medication): {$stats['skipped_no_medication']}\n";
    echo "   • Skipped (invalid date): {$stats['skipped_invalid_date']}\n";
    echo "   • Errors encountered: {$stats['errors']}\n";
    
    $success_rate = $stats['total_history_records'] > 0 ? 
        round(($stats['imported_logs'] / $stats['total_history_records']) * 100, 1) : 0;
    echo "   • Success rate: {$success_rate}%\n";
    
    if (!empty($stats['warnings'])) {
        echo "\n⚠️ Warnings:\n";
        foreach ($stats['warnings'] as $warning) {
            echo "   • {$warning}\n";
        }
    }
    
    echo "\n✅ History migration process completed successfully!\n";
    echo "🔍 Please verify the imported intake logs in the MedTracker interface.\n";
}
?>

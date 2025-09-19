<?php
/**
 * Data Migration Script: meds2 to MedTracker
 *
 * This script imports all medications from the "meds2" database table
 * into the current medication tracking system with proper field mapping
 * and visibility conversion.
 */

// Set execution time and memory limits for large migrations
set_time_limit(600); // 10 minutes
ini_set('memory_limit', '512M');

// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Include database connections
require_once 'db.php'; // Current medtracker database

// Configuration - Using the same credentials as the main database
$MEDS2_DB_CONFIG = [
    'host' => 'localhost',
    'dbname' => 'mcgkxyz_meds2', // meds2 database name
    'username' => 'mcgkxyz_masterpop', // Same as main database
    'password' => 'aA0109587045', // Same as main database
    'charset' => 'utf8mb4'
];

// Migration statistics
$stats = [
    'total_found' => 0,
    'imported' => 0,
    'skipped_duplicates' => 0,
    'errors' => 0,
    'warnings' => []
];

echo "<h1>🔄 MedTracker Migration: meds2 → Current System</h1>\n";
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
    $test_query = $pdo->query("SELECT COUNT(*) as count FROM medtracker_medications");
    $current_count = $test_query->fetch()['count'];
    echo "✅ Current medtracker has {$current_count} medications\n\n";

    // Create backup of current data
    echo "💾 Creating backup of current medications...\n";
    createBackup($pdo);
    echo "✅ Backup created successfully\n\n";

    // First, let's check what tables exist in meds2 database
    echo "🔍 Checking meds2 database structure...\n";
    $tables_stmt = $meds2_pdo->query("SHOW TABLES");
    $tables = $tables_stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "📋 Available tables: " . implode(', ', $tables) . "\n\n";

    // Check if medlist table exists and get its structure
    if (in_array('medlist', $tables)) {
        echo "📋 Fetching medications from medlist table...\n";
        $columns_stmt = $meds2_pdo->query("DESCRIBE medlist");
        $columns = $columns_stmt->fetchAll();
        echo "📊 Medlist columns: ";
        foreach ($columns as $col) {
            echo $col['Field'] . " ";
        }
        echo "\n\n";

        // Fetch all medications from meds2
        $meds2_query = "SELECT * FROM medlist ORDER BY name ASC";
        $meds2_stmt = $meds2_pdo->query($meds2_query);
        $meds2_medications = $meds2_stmt->fetchAll();
        $stats['total_found'] = count($meds2_medications);

        echo "📊 Found {$stats['total_found']} medications in meds2 database\n\n";

        if ($stats['total_found'] === 0) {
            echo "⚠️ No medications found in meds2 database. Migration complete.\n";
            exit;
        }
    } else {
        echo "❌ ERROR: medlist table not found in meds2 database\n";
        echo "Available tables: " . implode(', ', $tables) . "\n";
        exit;
    }

    // Process each medication
    echo "🔄 Starting migration process...\n";
    echo str_repeat("-", 60) . "\n";

    foreach ($meds2_medications as $index => $med) {
        $progress = $index + 1;
        echo "\n[{$progress}/{$stats['total_found']}] Processing: {$med['name']}\n";

        try {
            // Check for duplicates in current system
            if (medicationExists($pdo, $med['name'])) {
                echo "⚠️ SKIPPED: Medication already exists in current system\n";
                $stats['skipped_duplicates']++;
                continue;
            }

            // Map and validate data
            $mapped_data = mapMedicationData($med);

            // Validate required fields
            if (!validateMedicationData($mapped_data)) {
                echo "❌ ERROR: Invalid data for {$med['name']}\n";
                $stats['errors']++;
                continue;
            }

            // Insert into current system
            if (insertMedication($pdo, $mapped_data)) {
                echo "✅ SUCCESS: Imported successfully\n";
                $stats['imported']++;
            } else {
                echo "❌ ERROR: Failed to insert medication\n";
                $stats['errors']++;
            }

        } catch (Exception $e) {
            echo "❌ ERROR: " . $e->getMessage() . "\n";
            $stats['errors']++;
        }
    }

    // Display final statistics
    displayMigrationResults($stats);

} catch (Exception $e) {
    echo "💥 FATAL ERROR: " . $e->getMessage() . "\n";
    echo "Migration aborted.\n";
}

echo "</div>\n";

/**
 * Create backup of current medications
 */
function createBackup($pdo) {
    $backup_table = 'medtracker_medications_backup_' . date('Y_m_d_H_i_s');

    $pdo->exec("
        CREATE TABLE {$backup_table} AS
        SELECT * FROM medtracker_medications
    ");

    echo "📁 Backup table created: {$backup_table}\n";
}

/**
 * Check if medication already exists
 */
function medicationExists($pdo, $name) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM medtracker_medications WHERE name = ?");
    $stmt->execute([trim($name)]);
    return $stmt->fetch()['count'] > 0;
}

/**
 * Map meds2 data to current system format
 */
function mapMedicationData($med) {
    // Convert status to visibility (meds2 uses 'open'/'lock', current uses 1/0)
    $is_visible = 1; // Default to visible
    if (isset($med['status'])) {
        $is_visible = ($med['status'] === 'lock' || $med['status'] === 'locked') ? 0 : 1;
    }

    // Extract dosage information from name if not available separately
    $dosage_info = extractDosageFromName($med['name']);

    // Map ingredient field if it exists
    $ingredient = null;
    if (isset($med['ingredient']) && !empty($med['ingredient'])) {
        $ingredient = trim($med['ingredient']);
    }

    // Map price information
    $price_per_dose = null;
    $total_price_egp = null;
    $total_units = null;

    // Check for price fields from the meds2 structure
    if (isset($med['price_per_dose']) && is_numeric($med['price_per_dose'])) {
        $price_per_dose = floatval($med['price_per_dose']);
    }
    if (isset($med['total_price_egp']) && is_numeric($med['total_price_egp'])) {
        $total_price_egp = floatval($med['total_price_egp']);
    }
    if (isset($med['total_units_in_package']) && is_numeric($med['total_units_in_package'])) {
        $total_units = intval($med['total_units_in_package']);
    }

    return [
        'name' => trim($med['name']),
        'ingredient' => $ingredient,
        'dosage_amount' => $dosage_info['amount'],
        'dosage_unit' => $dosage_info['unit'],
        'half_life_hours' => isset($med['half_life_hours']) && is_numeric($med['half_life_hours']) ? floatval($med['half_life_hours']) : null,
        'price_per_dose' => $price_per_dose,
        'total_price_egp' => $total_price_egp,
        'total_units_in_package' => $total_units,
        'is_visible' => $is_visible,
        'description' => isset($med['description']) ? trim($med['description']) : null
    ];
}

/**
 * Extract dosage amount and unit from medication name
 */
function extractDosageFromName($name) {
    // Common patterns: "Medication 500mg", "Drug 25 mg", "Medicine 1g"
    $patterns = [
        '/(\d+(?:\.\d+)?)\s*(mg|g|mcg|ml|iu)\b/i',
        '/(\d+(?:\.\d+)?)\s*(milligram|gram|microgram|milliliter)\b/i'
    ];

    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $name, $matches)) {
            return [
                'amount' => floatval($matches[1]),
                'unit' => strtolower($matches[2])
            ];
        }
    }

    return ['amount' => 1.0, 'unit' => 'mg'];
}

/**
 * Validate medication data before insertion
 */
function validateMedicationData($data) {
    return !empty($data['name']) &&
           is_numeric($data['dosage_amount']) &&
           $data['dosage_amount'] > 0;
}

/**
 * Insert medication into current system
 */
function insertMedication($pdo, $data) {
    $sql = "
        INSERT INTO medtracker_medications (
            name, ingredient, dosage_amount, dosage_unit,
            half_life_hours, price_per_dose, total_price_egp,
            total_units_in_package, is_visible, description
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ";

    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        $data['name'],
        $data['ingredient'],
        $data['dosage_amount'],
        $data['dosage_unit'],
        $data['half_life_hours'],
        $data['price_per_dose'],
        $data['total_price_egp'],
        $data['total_units_in_package'],
        $data['is_visible'],
        $data['description']
    ]);
}

/**
 * Display final migration results
 */
function displayMigrationResults($stats) {
    echo "\n" . str_repeat("=", 60) . "\n";
    echo "🎯 MIGRATION COMPLETE!\n";
    echo str_repeat("=", 60) . "\n";
    echo "📊 Statistics:\n";
    echo "   • Total found in meds2: {$stats['total_found']}\n";
    echo "   • Successfully imported: {$stats['imported']}\n";
    echo "   • Skipped (duplicates): {$stats['skipped_duplicates']}\n";
    echo "   • Errors encountered: {$stats['errors']}\n";

    $success_rate = $stats['total_found'] > 0 ?
        round(($stats['imported'] / $stats['total_found']) * 100, 1) : 0;
    echo "   • Success rate: {$success_rate}%\n";

    if (!empty($stats['warnings'])) {
        echo "\n⚠️ Warnings:\n";
        foreach ($stats['warnings'] as $warning) {
            echo "   • {$warning}\n";
        }
    }

    echo "\n✅ Migration process completed successfully!\n";
    echo "🔍 Please verify the imported data in the MedTracker interface.\n";
}
?>

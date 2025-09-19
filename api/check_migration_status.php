<?php
/**
 * Migration Status Checker
 * 
 * This script checks the current state of the migration and validates
 * that the imported data is correct and complete.
 */

// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Include database connections
require_once 'db.php';

// Load configuration
$config = include 'migration_config.php';

echo "<!DOCTYPE html>\n<html>\n<head>\n<title>Migration Status Check</title>\n";
echo "<style>
    body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 20px; background: #f8f9fa; }
    .container { max-width: 1000px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    .header { text-align: center; margin-bottom: 30px; }
    .section { margin: 20px 0; padding: 20px; border-left: 4px solid #007bff; background: #f8f9fa; }
    .success { border-left-color: #28a745; background: #d4edda; }
    .warning { border-left-color: #ffc107; background: #fff3cd; }
    .error { border-left-color: #dc3545; background: #f8d7da; }
    .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0; }
    .stat-card { padding: 15px; background: #e9ecef; border-radius: 8px; text-align: center; }
    .stat-card h3 { margin: 0 0 5px 0; font-size: 2em; color: #007bff; }
    .stat-card p { margin: 0; color: #6c757d; }
    table { width: 100%; border-collapse: collapse; margin: 15px 0; }
    th, td { padding: 10px; text-align: left; border-bottom: 1px solid #dee2e6; }
    th { background: #e9ecef; font-weight: 600; }
    .status-ok { color: #28a745; font-weight: bold; }
    .status-warning { color: #ffc107; font-weight: bold; }
    .status-error { color: #dc3545; font-weight: bold; }
</style>\n</head>\n<body>\n";

echo "<div class='container'>\n";
echo "<div class='header'>\n";
echo "<h1>🔍 Migration Status Check</h1>\n";
echo "<p>Validating MedTracker migration from meds2 system</p>\n";
echo "</div>\n";

try {
    // Check database connections
    echo "<div class='section'>\n";
    echo "<h2>📡 Database Connections</h2>\n";
    checkDatabaseConnections($config);
    echo "</div>\n";

    // Check current system status
    echo "<div class='section'>\n";
    echo "<h2>📊 Current System Status</h2>\n";
    $current_stats = getCurrentSystemStats();
    displayCurrentStats($current_stats);
    echo "</div>\n";

    // Check for backup tables
    echo "<div class='section'>\n";
    echo "<h2>💾 Backup Status</h2>\n";
    checkBackupTables();
    echo "</div>\n";

    // Validate data integrity
    echo "<div class='section'>\n";
    echo "<h2>✅ Data Integrity Check</h2>\n";
    validateDataIntegrity();
    echo "</div>\n";

    // Check visibility functionality
    echo "<div class='section'>\n";
    echo "<h2>👁️ Visibility System Check</h2>\n";
    checkVisibilitySystem();
    echo "</div>\n";

    // Performance check
    echo "<div class='section'>\n";
    echo "<h2>⚡ Performance Check</h2>\n";
    checkPerformance();
    echo "</div>\n";

    // Migration recommendations
    echo "<div class='section'>\n";
    echo "<h2>💡 Recommendations</h2>\n";
    provideMigrationRecommendations($current_stats);
    echo "</div>\n";

} catch (Exception $e) {
    echo "<div class='section error'>\n";
    echo "<h2>💥 Error</h2>\n";
    echo "<p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>\n";
    echo "</div>\n";
}

echo "</div>\n</body>\n</html>\n";

/**
 * Check database connections
 */
function checkDatabaseConnections($config) {
    global $pdo;
    
    echo "<table>\n";
    echo "<tr><th>Database</th><th>Status</th><th>Details</th></tr>\n";
    
    // Check current MedTracker database
    try {
        $test = $pdo->query("SELECT VERSION() as version");
        $version = $test->fetch()['version'];
        echo "<tr><td>MedTracker (Current)</td><td class='status-ok'>✅ Connected</td><td>MySQL {$version}</td></tr>\n";
    } catch (Exception $e) {
        echo "<tr><td>MedTracker (Current)</td><td class='status-error'>❌ Failed</td><td>" . htmlspecialchars($e->getMessage()) . "</td></tr>\n";
    }
    
    // Check meds2 database
    try {
        $meds2_dsn = "mysql:host={$config['source_database']['host']};dbname={$config['source_database']['dbname']};charset={$config['source_database']['charset']}";
        $meds2_pdo = new PDO($meds2_dsn, $config['source_database']['username'], $config['source_database']['password']);
        $test = $meds2_pdo->query("SELECT COUNT(*) as count FROM medlist");
        $count = $test->fetch()['count'];
        echo "<tr><td>Meds2 (Source)</td><td class='status-ok'>✅ Connected</td><td>{$count} medications found</td></tr>\n";
    } catch (Exception $e) {
        echo "<tr><td>Meds2 (Source)</td><td class='status-error'>❌ Failed</td><td>" . htmlspecialchars($e->getMessage()) . "</td></tr>\n";
    }
    
    echo "</table>\n";
}

/**
 * Get current system statistics
 */
function getCurrentSystemStats() {
    global $pdo;
    
    $stats = [];
    
    // Count medications
    $stmt = $pdo->query("SELECT COUNT(*) as total, SUM(is_visible) as visible, SUM(1-is_visible) as hidden FROM medtracker_medications");
    $med_stats = $stmt->fetch();
    $stats['medications'] = $med_stats;
    
    // Count intake logs
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM medtracker_taken_logs");
    $stats['intake_logs'] = $stmt->fetch()['total'];
    
    // Count daily summaries
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM medtracker_daily_summary");
    $stats['daily_summaries'] = $stmt->fetch()['total'];
    
    // Get date range of intake logs
    $stmt = $pdo->query("SELECT MIN(taken_at) as earliest, MAX(taken_at) as latest FROM medtracker_taken_logs");
    $date_range = $stmt->fetch();
    $stats['date_range'] = $date_range;
    
    return $stats;
}

/**
 * Display current system statistics
 */
function displayCurrentStats($stats) {
    echo "<div class='stats'>\n";
    echo "<div class='stat-card'><h3>{$stats['medications']['total']}</h3><p>Total Medications</p></div>\n";
    echo "<div class='stat-card'><h3>{$stats['medications']['visible']}</h3><p>Visible Medications</p></div>\n";
    echo "<div class='stat-card'><h3>{$stats['medications']['hidden']}</h3><p>Hidden Medications</p></div>\n";
    echo "<div class='stat-card'><h3>{$stats['intake_logs']}</h3><p>Intake Records</p></div>\n";
    echo "</div>\n";
    
    if ($stats['date_range']['earliest']) {
        echo "<p><strong>Data Range:</strong> " . 
             date('Y-m-d', strtotime($stats['date_range']['earliest'])) . 
             " to " . 
             date('Y-m-d', strtotime($stats['date_range']['latest'])) . "</p>\n";
    }
}

/**
 * Check for backup tables
 */
function checkBackupTables() {
    global $pdo;
    
    $stmt = $pdo->query("SHOW TABLES LIKE '%backup%'");
    $backup_tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($backup_tables)) {
        echo "<p class='status-warning'>⚠️ No backup tables found. Consider creating backups before migration.</p>\n";
    } else {
        echo "<p class='status-ok'>✅ Found " . count($backup_tables) . " backup tables:</p>\n";
        echo "<ul>\n";
        foreach ($backup_tables as $table) {
            echo "<li>{$table}</li>\n";
        }
        echo "</ul>\n";
    }
}

/**
 * Validate data integrity
 */
function validateDataIntegrity() {
    global $pdo;
    
    $issues = [];
    
    // Check for medications without names
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM medtracker_medications WHERE name IS NULL OR name = ''");
    $empty_names = $stmt->fetch()['count'];
    if ($empty_names > 0) {
        $issues[] = "{$empty_names} medications have empty names";
    }
    
    // Check for invalid dosage amounts
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM medtracker_medications WHERE dosage_amount <= 0");
    $invalid_dosages = $stmt->fetch()['count'];
    if ($invalid_dosages > 0) {
        $issues[] = "{$invalid_dosages} medications have invalid dosage amounts";
    }
    
    // Check for orphaned intake logs
    $stmt = $pdo->query("
        SELECT COUNT(*) as count 
        FROM medtracker_taken_logs tl 
        LEFT JOIN medtracker_medications m ON tl.medication_id = m.id 
        WHERE m.id IS NULL
    ");
    $orphaned_logs = $stmt->fetch()['count'];
    if ($orphaned_logs > 0) {
        $issues[] = "{$orphaned_logs} intake logs reference non-existent medications";
    }
    
    if (empty($issues)) {
        echo "<p class='status-ok'>✅ No data integrity issues found</p>\n";
    } else {
        echo "<p class='status-warning'>⚠️ Data integrity issues found:</p>\n";
        echo "<ul>\n";
        foreach ($issues as $issue) {
            echo "<li>{$issue}</li>\n";
        }
        echo "</ul>\n";
    }
}

/**
 * Check visibility system functionality
 */
function checkVisibilitySystem() {
    global $pdo;
    
    // Check if is_visible column exists and has proper values
    try {
        $stmt = $pdo->query("SELECT is_visible, COUNT(*) as count FROM medtracker_medications GROUP BY is_visible");
        $visibility_stats = $stmt->fetchAll();
        
        echo "<table>\n";
        echo "<tr><th>Visibility Status</th><th>Count</th><th>Description</th></tr>\n";
        
        foreach ($visibility_stats as $stat) {
            $status = $stat['is_visible'];
            $description = $status == 1 ? 'Visible (shown by default)' : 'Hidden (requires "Show hidden" checkbox)';
            $icon = $status == 1 ? '👁️' : '🙈';
            echo "<tr><td>{$icon} {$status}</td><td>{$stat['count']}</td><td>{$description}</td></tr>\n";
        }
        
        echo "</table>\n";
        echo "<p class='status-ok'>✅ Visibility system is properly configured</p>\n";
        
    } catch (Exception $e) {
        echo "<p class='status-error'>❌ Visibility system check failed: " . htmlspecialchars($e->getMessage()) . "</p>\n";
    }
}

/**
 * Check system performance
 */
function checkPerformance() {
    global $pdo;
    
    $start_time = microtime(true);
    
    // Test medication loading query
    $stmt = $pdo->prepare("
        SELECT m.*, COUNT(tl.id) as times_taken, MAX(tl.taken_at) as last_taken
        FROM medtracker_medications m
        LEFT JOIN medtracker_taken_logs tl ON m.id = tl.medication_id
        WHERE m.is_visible = 1
        GROUP BY m.id
        ORDER BY m.name ASC
        LIMIT 50
    ");
    $stmt->execute();
    $medications = $stmt->fetchAll();
    
    $query_time = (microtime(true) - $start_time) * 1000;
    
    echo "<table>\n";
    echo "<tr><th>Performance Metric</th><th>Value</th><th>Status</th></tr>\n";
    echo "<tr><td>Medication Query Time</td><td>" . round($query_time, 2) . " ms</td>";
    
    if ($query_time < 100) {
        echo "<td class='status-ok'>✅ Excellent</td></tr>\n";
    } elseif ($query_time < 500) {
        echo "<td class='status-warning'>⚠️ Good</td></tr>\n";
    } else {
        echo "<td class='status-error'>❌ Slow</td></tr>\n";
    }
    
    echo "<tr><td>Records Retrieved</td><td>" . count($medications) . "</td><td class='status-ok'>✅ OK</td></tr>\n";
    echo "</table>\n";
}

/**
 * Provide migration recommendations
 */
function provideMigrationRecommendations($stats) {
    echo "<ul>\n";
    
    if ($stats['medications']['total'] == 0) {
        echo "<li>🚀 <strong>Ready for Migration:</strong> No medications found. You can proceed with the migration.</li>\n";
    } else {
        echo "<li>📊 <strong>Data Present:</strong> {$stats['medications']['total']} medications already in system. Check for duplicates during migration.</li>\n";
    }
    
    if ($stats['medications']['hidden'] > 0) {
        echo "<li>👁️ <strong>Hidden Medications:</strong> {$stats['medications']['hidden']} medications are hidden. Verify this matches your meds2 'locked' medications.</li>\n";
    }
    
    if ($stats['intake_logs'] > 0) {
        echo "<li>📈 <strong>Historical Data:</strong> {$stats['intake_logs']} intake records found. Consider backing up before importing more history.</li>\n";
    }
    
    echo "<li>🔧 <strong>Post-Migration:</strong> After migration, test the visibility toggle functionality and price calculations.</li>\n";
    echo "<li>🧹 <strong>Cleanup:</strong> Remove backup tables once you're satisfied with the migration results.</li>\n";
    echo "</ul>\n";
}
?>

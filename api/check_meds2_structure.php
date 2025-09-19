<?php
/**
 * Check meds2 Database Structure
 *
 * This script examines the meds2 database to understand its structure
 * before running the migration.
 */

// Enable error reporting
ini_set('display_errors', 1);
error_reporting(E_ALL);

// HTML output with styling
echo "<!DOCTYPE html>
<html>
<head>
    <title>Meds2 Database Structure Check</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .warning { color: #ffc107; }
        .info { color: #007bff; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { padding: 8px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #f2f2f2; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 5px; overflow-x: auto; }
        .section { margin: 20px 0; padding: 15px; border-left: 4px solid #007bff; background: #f8f9fa; }
    </style>
</head>
<body>
<div class='container'>
<h1>🔍 Meds2 Database Structure Analysis</h1>";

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

    // Show all tables
    echo "<div class='section'>";
    echo "<h2 class='info'>📋 Available Tables</h2>";
    $tables = $meds2_pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "<p>Found " . count($tables) . " tables:</p>";
    echo "<ul>";
    foreach ($tables as $table) {
        echo "<li><strong>{$table}</strong></li>";
    }
    echo "</ul>";
    echo "</div>";

    // Analyze each table
    foreach ($tables as $table) {
        echo "<div class='section'>";
        echo "<h2 class='info'>📊 Table: {$table}</h2>";

        // Get table structure
        $columns = $meds2_pdo->query("DESCRIBE {$table}")->fetchAll();
        echo "<h3>Structure:</h3>";
        echo "<table>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        foreach ($columns as $col) {
            echo "<tr>";
            echo "<td><strong>{$col['Field']}</strong></td>";
            echo "<td>{$col['Type']}</td>";
            echo "<td>{$col['Null']}</td>";
            echo "<td>{$col['Key']}</td>";
            echo "<td>{$col['Default']}</td>";
            echo "<td>{$col['Extra']}</td>";
            echo "</tr>";
        }
        echo "</table>";

        // Get row count
        $count = $meds2_pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
        echo "<p><strong>Row count:</strong> {$count}</p>";

        // Show sample data if table has data
        if ($count > 0) {
            echo "<h3>Sample Data (first 3 rows):</h3>";
            $sample = $meds2_pdo->query("SELECT * FROM {$table} LIMIT 3")->fetchAll();
            echo "<pre>";
            foreach ($sample as $index => $row) {
                echo "Row " . ($index + 1) . ":\n";
                foreach ($row as $key => $value) {
                    if (!is_numeric($key)) { // Skip numeric indices
                        echo "  {$key}: " . (is_null($value) ? 'NULL' : $value) . "\n";
                    }
                }
                echo "\n";
            }
            echo "</pre>";
        }

        echo "</div>";
    }

    // Migration readiness check
    echo "<div class='section'>";
    echo "<h2 class='success'>🎯 Migration Readiness Check</h2>";

    $ready = true;
    $issues = [];

    // Check if medlist table exists
    if (!in_array('medlist', $tables)) {
        $ready = false;
        $issues[] = "❌ medlist table not found";
    } else {
        echo "<p class='success'>✅ medlist table found</p>";

        // Check medlist has data
        $medlist_count = $meds2_pdo->query("SELECT COUNT(*) FROM medlist")->fetchColumn();
        if ($medlist_count == 0) {
            $issues[] = "⚠️ medlist table is empty";
        } else {
            echo "<p class='success'>✅ medlist has {$medlist_count} medications</p>";
        }

        // Check for required fields
        $medlist_columns = $meds2_pdo->query("DESCRIBE medlist")->fetchAll(PDO::FETCH_COLUMN);
        $required_fields = ['name'];
        foreach ($required_fields as $field) {
            if (!in_array($field, $medlist_columns)) {
                $issues[] = "❌ Required field '{$field}' not found in medlist";
            } else {
                echo "<p class='success'>✅ Required field '{$field}' found</p>";
            }
        }
    }

    // Check if medtrack table exists (for history migration)
    if (in_array('medtrack', $tables)) {
        echo "<p class='success'>✅ medtrack table found (for history migration)</p>";
        $medtrack_count = $meds2_pdo->query("SELECT COUNT(*) FROM medtrack")->fetchColumn();
        echo "<p class='info'>📊 medtrack has {$medtrack_count} intake records</p>";
    } else {
        $issues[] = "⚠️ medtrack table not found (history migration not possible)";
    }

    if ($ready && empty($issues)) {
        echo "<h3 class='success'>🚀 Ready for Migration!</h3>";
        echo "<p>You can proceed with the migration using:</p>";
        echo "<ul>";
        echo "<li><a href='simple_migration.php'>🔄 Run Simple Migration</a></li>";
        echo "<li><a href='run_complete_migration.php'>🔄 Run Complete Migration</a></li>";
        echo "</ul>";
    } else {
        echo "<h3 class='warning'>⚠️ Issues Found</h3>";
        echo "<ul>";
        foreach ($issues as $issue) {
            echo "<li>{$issue}</li>";
        }
        echo "</ul>";
    }

    echo "</div>";

} catch (Exception $e) {
    echo "<div class='section'>";
    echo "<h2 class='error'>💥 Connection Error</h2>";
    echo "<p class='error'><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Please check:</p>";
    echo "<ul>";
    echo "<li>Database name: mcgkxyz_meds2</li>";
    echo "<li>Database credentials</li>";
    echo "<li>Database server is running</li>";
    echo "</ul>";
    echo "</div>";
}

echo "</div></body></html>";
?>

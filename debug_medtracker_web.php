<?php
require_once 'api/db.php';

header('Content-Type: text/plain');

echo "=== MedTracker Debug Information ===\n\n";

try {
    // Check medications count
    $stmt = $pdo->query('SELECT COUNT(*) as count FROM medtracker_medications');
    $med_count = $stmt->fetch()['count'];
    echo "Total medications: $med_count\n";
    
    // Check taken logs count
    $stmt = $pdo->query('SELECT COUNT(*) as count FROM medtracker_taken_logs');
    $log_count = $stmt->fetch()['count'];
    echo "Total taken logs: $log_count\n";
    
    // Check daily summary count
    $stmt = $pdo->query('SELECT COUNT(*) as count FROM medtracker_daily_summary');
    $summary_count = $stmt->fetch()['count'];
    echo "Total daily summaries: $summary_count\n\n";
    
    // Show recent taken logs
    if ($log_count > 0) {
        echo "=== Recent Taken Logs ===\n";
        $stmt = $pdo->query('
            SELECT tl.*, m.name 
            FROM medtracker_taken_logs tl 
            JOIN medtracker_medications m ON tl.medication_id = m.id 
            ORDER BY tl.taken_at DESC 
            LIMIT 10
        ');
        while ($row = $stmt->fetch()) {
            echo "- {$row['name']} taken at {$row['taken_at']} (ID: {$row['id']})\n";
        }
        echo "\n";
    }
    
    // Show daily summaries
    if ($summary_count > 0) {
        echo "=== Daily Summaries ===\n";
        $stmt = $pdo->query('
            SELECT * 
            FROM medtracker_daily_summary 
            ORDER BY summary_date DESC 
            LIMIT 10
        ');
        while ($row = $stmt->fetch()) {
            echo "- {$row['summary_date']}: {$row['total_medications_taken']} medications, \${$row['total_cost']}\n";
        }
        echo "\n";
    }
    
    // Check today's date and logs
    $today = date('Y-m-d');
    echo "=== Today's Information ===\n";
    echo "Today's date: $today\n";
    
    $stmt = $pdo->prepare('
        SELECT COUNT(*) as count 
        FROM medtracker_taken_logs 
        WHERE DATE(taken_at) = ?
    ');
    $stmt->execute([$today]);
    $today_logs = $stmt->fetch()['count'];
    echo "Today's taken logs: $today_logs\n";
    
    $stmt = $pdo->prepare('
        SELECT * 
        FROM medtracker_daily_summary 
        WHERE summary_date = ?
    ');
    $stmt->execute([$today]);
    $today_summary = $stmt->fetch();
    if ($today_summary) {
        echo "Today's summary exists: {$today_summary['total_medications_taken']} medications\n";
    } else {
        echo "Today's summary: NOT FOUND\n";
    }
    
    // Check if there are logs without summaries
    echo "\n=== Missing Summaries Check ===\n";
    $stmt = $pdo->query('
        SELECT DISTINCT DATE(taken_at) as log_date
        FROM medtracker_taken_logs
        WHERE DATE(taken_at) NOT IN (
            SELECT summary_date 
            FROM medtracker_daily_summary
        )
        ORDER BY log_date DESC
        LIMIT 10
    ');
    $missing_dates = $stmt->fetchAll();
    if ($missing_dates) {
        echo "Dates with logs but no summaries:\n";
        foreach ($missing_dates as $date) {
            echo "- {$date['log_date']}\n";
        }
    } else {
        echo "All dates with logs have summaries.\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>

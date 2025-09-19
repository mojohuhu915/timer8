<?php
/**
 * Test script for MedTracker functionality
 */

require_once 'api/db.php';

echo "<h2>Testing MedTracker Functionality</h2>\n";

try {
    // Test 1: Add a sample medication
    echo "<h3>Test 1: Adding Sample Medications</h3>\n";
    
    $sample_medications = [
        [
            'name' => 'Aspirin',
            'dosage_amount' => 500,
            'dosage_unit' => 'mg',
            'price_per_dose' => 0.15,
            'half_life_hours' => 0.5,
            'description' => 'Pain reliever and anti-inflammatory'
        ],
        [
            'name' => 'Vitamin D3',
            'dosage_amount' => 1000,
            'dosage_unit' => 'IU',
            'price_per_dose' => 0.08,
            'half_life_hours' => 720,
            'description' => 'Vitamin D supplement'
        ],
        [
            'name' => 'Omega-3',
            'dosage_amount' => 1000,
            'dosage_unit' => 'mg',
            'price_per_dose' => 0.25,
            'half_life_hours' => 48,
            'description' => 'Fish oil supplement'
        ]
    ];
    
    foreach ($sample_medications as $med) {
        // Check if medication already exists
        $stmt = $pdo->prepare("SELECT id FROM medtracker_medications WHERE name = ?");
        $stmt->execute([$med['name']]);
        
        if (!$stmt->fetch()) {
            $stmt = $pdo->prepare("
                INSERT INTO medtracker_medications 
                (name, dosage_amount, dosage_unit, price_per_dose, half_life_hours, description)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $med['name'],
                $med['dosage_amount'],
                $med['dosage_unit'],
                $med['price_per_dose'],
                $med['half_life_hours'],
                $med['description']
            ]);
            
            echo "✓ Added medication: {$med['name']}\n";
        } else {
            echo "• Medication already exists: {$med['name']}\n";
        }
    }
    
    // Test 2: Verify medications were added
    echo "\n<h3>Test 2: Verifying Medications</h3>\n";
    $stmt = $pdo->prepare("SELECT * FROM medtracker_medications ORDER BY name");
    $stmt->execute();
    $medications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Found " . count($medications) . " medications:\n";
    foreach ($medications as $med) {
        echo "• {$med['name']} - {$med['dosage_amount']}{$med['dosage_unit']} - \${$med['price_per_dose']}\n";
    }
    
    // Test 3: Test taking a medication
    echo "\n<h3>Test 3: Recording Medication Taken</h3>\n";
    if (!empty($medications)) {
        $test_med = $medications[0];
        
        $stmt = $pdo->prepare("
            INSERT INTO medtracker_taken_logs 
            (medication_id, taken_at, dosage_amount, dosage_unit, price_paid)
            VALUES (?, NOW(), ?, ?, ?)
        ");
        
        $stmt->execute([
            $test_med['id'],
            $test_med['dosage_amount'],
            $test_med['dosage_unit'],
            $test_med['price_per_dose']
        ]);
        
        echo "✓ Recorded taking: {$test_med['name']}\n";
        
        // Update daily summary
        $today = date('Y-m-d');
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total_medications_taken,
                COALESCE(SUM(price_paid), 0) as total_cost,
                JSON_ARRAYAGG(
                    JSON_OBJECT(
                        'medication_id', tl.medication_id,
                        'name', m.name,
                        'taken_at', tl.taken_at,
                        'dosage_amount', tl.dosage_amount,
                        'dosage_unit', tl.dosage_unit,
                        'price_paid', tl.price_paid
                    )
                ) as medications_list
            FROM medtracker_taken_logs tl
            JOIN medtracker_medications m ON tl.medication_id = m.id
            WHERE DATE(tl.taken_at) = ?
        ");
        $stmt->execute([$today]);
        $summary = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Insert or update daily summary
        $stmt = $pdo->prepare("
            INSERT INTO medtracker_daily_summary 
            (summary_date, total_medications_taken, total_cost, medications_list)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
            total_medications_taken = VALUES(total_medications_taken),
            total_cost = VALUES(total_cost),
            medications_list = VALUES(medications_list),
            updated_at = CURRENT_TIMESTAMP
        ");
        
        $stmt->execute([
            $today,
            $summary['total_medications_taken'],
            $summary['total_cost'],
            $summary['medications_list']
        ]);
        
        echo "✓ Updated daily summary for today\n";
    }
    
    // Test 4: Verify daily summary
    echo "\n<h3>Test 4: Checking Daily Summary</h3>\n";
    $stmt = $pdo->prepare("SELECT * FROM medtracker_daily_summary ORDER BY summary_date DESC LIMIT 5");
    $stmt->execute();
    $summaries = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Found " . count($summaries) . " daily summaries:\n";
    foreach ($summaries as $summary) {
        echo "• {$summary['summary_date']}: {$summary['total_medications_taken']} medications, \${$summary['total_cost']}\n";
    }
    
    echo "\n<h3>✅ All Tests Completed Successfully!</h3>\n";
    echo "<p><a href='medtracker.php'>Go to MedTracker Page</a></p>\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
?>

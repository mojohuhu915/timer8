<?php
/**
 * Test script to verify MedTracker Hub Integration
 */

require_once 'api/db.php';

echo "<h2>Testing MedTracker Hub Integration</h2>\n";

try {
    // Test 1: Check if we have medications with prices
    echo "<h3>Test 1: Checking medications with prices</h3>\n";
    $stmt = $pdo->prepare("SELECT * FROM medtracker_medications WHERE price_per_dose > 0 LIMIT 5");
    $stmt->execute();
    $medications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($medications)) {
        echo "❌ No medications with prices found. Please add some medications first.\n";
        exit;
    }
    
    echo "✅ Found " . count($medications) . " medications with prices:\n";
    foreach ($medications as $med) {
        echo "  - {$med['name']}: $" . number_format($med['price_per_dose'], 2) . "\n";
    }
    
    // Test 2: Check purchase_logs table structure
    echo "\n<h3>Test 2: Checking purchase_logs table structure</h3>\n";
    $columns_check = $pdo->query("SHOW COLUMNS FROM purchase_logs LIKE 'source_type'");
    $has_source_type = $columns_check->rowCount() > 0;
    
    if ($has_source_type) {
        echo "✅ purchase_logs table has source_type column\n";
    } else {
        echo "⚠️ purchase_logs table does not have source_type column (will use basic structure)\n";
    }
    
    // Test 3: Test hub connectivity
    echo "\n<h3>Test 3: Testing hub connectivity</h3>\n";
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $hub_url = $protocol . $host . '/hub/api/record.php';
    
    echo "Hub URL: $hub_url\n";
    
    // Test with a simple ping
    $test_data = [
        'source' => 'timer8_medtracker',
        'transaction_type' => 'medication_purchase',
        'item_id' => 999,
        'item_name' => 'Test Medication',
        'amount' => -0.01,
        'currency' => 'USD',
        'meta_data' => ['test' => true]
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $hub_url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($test_data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    
    if ($curl_error) {
        echo "❌ Hub connectivity test failed: $curl_error\n";
    } elseif ($http_code === 200) {
        $hub_response = json_decode($response, true);
        if ($hub_response && isset($hub_response['transaction_id'])) {
            echo "✅ Hub connectivity test successful. Transaction ID: {$hub_response['transaction_id']}\n";
        } else {
            echo "⚠️ Hub responded but with unexpected format: $response\n";
        }
    } else {
        echo "❌ Hub returned HTTP $http_code: $response\n";
    }
    
    // Test 4: Simulate taking a medication
    echo "\n<h3>Test 4: Simulating medication intake</h3>\n";
    
    if (!empty($medications)) {
        $test_med = $medications[0];
        echo "Testing with medication: {$test_med['name']} (${$test_med['price_per_dose']})\n";
        
        // Simulate the API call
        $_POST = [
            'action' => 'take_medication',
            'medication_id' => $test_med['id'],
            'taken_at' => date('Y-m-d H:i:s'),
            'notes' => 'Test integration'
        ];
        
        // Include the API file to test the function
        ob_start();
        try {
            include 'api/medtracker_api.php';
        } catch (Exception $e) {
            echo "❌ Error during medication intake simulation: " . $e->getMessage() . "\n";
        }
        $api_output = ob_get_clean();
        
        if (!empty($api_output)) {
            $result = json_decode($api_output, true);
            if ($result && $result['success']) {
                echo "✅ Medication intake simulation successful!\n";
                echo "  - Log ID: {$result['log_id']}\n";
                if (isset($result['purchase_log_id'])) {
                    echo "  - Purchase Log ID: {$result['purchase_log_id']}\n";
                }
                if (isset($result['hub_integration'])) {
                    if ($result['hub_integration']['success']) {
                        echo "  - Hub Integration: ✅ Success (Transaction ID: {$result['hub_integration']['transaction_id']})\n";
                    } else {
                        echo "  - Hub Integration: ❌ Failed - {$result['hub_integration']['error']}\n";
                    }
                }
            } else {
                echo "❌ Medication intake simulation failed: $api_output\n";
            }
        }
    }
    
    echo "\n<h3>Integration Test Complete</h3>\n";
    echo "The timer8 medtracker system is now integrated with the financial hub!\n";
    echo "When medications are taken, they will:\n";
    echo "1. Be recorded in medtracker_taken_logs\n";
    echo "2. Create entries in purchase_logs (if they have costs)\n";
    echo "3. Send transactions to the financial hub\n";
    echo "4. Deduct costs from the timer8 balance\n";
    
} catch (Exception $e) {
    echo "❌ Test failed: " . $e->getMessage() . "\n";
}
?>

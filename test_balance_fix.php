<?php
/**
 * Test script to verify the balance fix
 */

echo "<h2>Balance Fix Test</h2>\n";

try {
    // Include necessary files
    require_once 'includes/db_connect.php';
    require_once '../hub/client.php';
    
    echo "<h3>1. Current Hub Balance</h3>\n";
    $hub = new HubClient('timer8');
    $currentBalance = $hub->getBalance();
    
    if ($currentBalance !== false) {
        echo "Current Hub Balance: $" . number_format($currentBalance, 2) . "<br>\n";
        echo "Balance type: " . gettype($currentBalance) . "<br>\n";
    } else {
        echo "❌ Failed to get Hub balance<br>\n";
    }
    
    echo "<h3>2. Test Timer Action Response Format</h3>\n";
    
    // Simulate the timer_action.php response structure
    $mockResponse = [
        'status' => 'success',
        'bank_balance' => $currentBalance, // This should now be a float, not a string
        'reward_earned' => '1.25',
        'timer_name' => 'Test Timer',
        'balance_source' => 'hub'
    ];
    
    echo "Mock response:<br>\n";
    echo "<pre>" . json_encode($mockResponse, JSON_PRETTY_PRINT) . "</pre>\n";
    
    echo "bank_balance type: " . gettype($mockResponse['bank_balance']) . "<br>\n";
    echo "bank_balance value: " . $mockResponse['bank_balance'] . "<br>\n";
    
    echo "<h3>3. Test JavaScript Parsing</h3>\n";
    echo "<script>\n";
    echo "console.log('Testing balance parsing:');\n";
    echo "const mockResponse = " . json_encode($mockResponse) . ";\n";
    echo "console.log('Response:', mockResponse);\n";
    echo "console.log('bank_balance type:', typeof mockResponse.bank_balance);\n";
    echo "console.log('bank_balance value:', mockResponse.bank_balance);\n";
    echo "const parsedBalance = typeof mockResponse.bank_balance === 'number' ? mockResponse.bank_balance : parseFloat(mockResponse.bank_balance);\n";
    echo "console.log('Parsed balance:', parsedBalance);\n";
    echo "console.log('Parsed balance type:', typeof parsedBalance);\n";
    echo "</script>\n";
    
    echo "<h3>4. Test Small Income Recording</h3>\n";
    $testAmount = 0.01;
    $beforeBalance = $hub->getBalance();
    
    echo "Balance before test: $" . number_format($beforeBalance, 2) . "<br>\n";
    
    $hubResult = $hub->recordIncome(
        "Balance Fix Test",
        $testAmount,
        999997,
        'timer_income',
        ['test' => 'balance_fix', 'timestamp' => date('Y-m-d H:i:s')]
    );
    
    if ($hubResult && isset($hubResult['current_balance'])) {
        echo "✅ Test income recorded<br>\n";
        echo "Returned balance: $" . number_format($hubResult['current_balance'], 2) . "<br>\n";
        echo "Returned balance type: " . gettype($hubResult['current_balance']) . "<br>\n";
        echo "Expected balance: $" . number_format($beforeBalance + $testAmount, 2) . "<br>\n";
        
        $difference = $hubResult['current_balance'] - ($beforeBalance + $testAmount);
        if (abs($difference) < 0.01) {
            echo "✅ Balance calculation is correct<br>\n";
        } else {
            echo "❌ Balance calculation error. Difference: $" . number_format($difference, 2) . "<br>\n";
        }
        
        // Test the response format that would be sent to frontend
        $apiResponse = [
            'status' => 'success',
            'bank_balance' => (float)$hubResult['current_balance'], // Ensure it's a float
            'reward_earned' => number_format($testAmount, 2, '.', ''),
            'timer_name' => 'Balance Fix Test',
            'balance_source' => 'hub'
        ];
        
        echo "<h4>API Response Format:</h4>\n";
        echo "<pre>" . json_encode($apiResponse, JSON_PRETTY_PRINT) . "</pre>\n";
        echo "bank_balance is numeric: " . (is_numeric($apiResponse['bank_balance']) ? 'YES' : 'NO') . "<br>\n";
        echo "bank_balance type: " . gettype($apiResponse['bank_balance']) . "<br>\n";
        
    } else {
        echo "❌ Test income recording failed<br>\n";
    }
    
    echo "<h3>✅ Balance Fix Test Complete</h3>\n";
    echo "<p><strong>Key Changes Made:</strong></p>\n";
    echo "<ul>\n";
    echo "<li>Changed timer_action.php to return bank_balance as float instead of formatted string</li>\n";
    echo "<li>Updated JavaScript to handle both numeric and string balance values</li>\n";
    echo "<li>Ensured consistent numeric handling across all timer operations</li>\n";
    echo "</ul>\n";
    
    echo "<p><strong>Next Steps:</strong></p>\n";
    echo "<ul>\n";
    echo "<li>Test timer stop functionality in the browser</li>\n";
    echo "<li>Verify balance updates correctly in real-time</li>\n";
    echo "<li>Check that balance increases properly with each timer stop</li>\n";
    echo "</ul>\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>\n";
    echo "Stack trace:<br><pre>" . $e->getTraceAsString() . "</pre>\n";
}
?>

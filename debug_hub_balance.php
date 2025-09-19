<?php
/**
 * Debug script to investigate Hub balance calculation issues
 */

echo "<h2>Hub Balance Debug</h2>\n";

try {
    // Include Hub files
    require_once '../hub/includes/db.php';
    require_once '../hub/includes/functions.php';
    require_once '../hub/client.php';
    
    echo "<h3>1. Hub Database Connection</h3>\n";
    if (isset($hub_db)) {
        echo "✅ Hub database connected<br>\n";
    } else {
        echo "❌ Hub database not connected<br>\n";
        throw new Exception("Hub database not available");
    }
    
    echo "<h3>2. Transaction Types Check</h3>\n";
    $stmt = $hub_db->query("SELECT * FROM transaction_types WHERE type_name = 'timer_income'");
    $timerIncomeType = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($timerIncomeType) {
        echo "✅ timer_income type found:<br>\n";
        echo "- affects_balance: " . ($timerIncomeType['affects_balance'] ? 'YES' : 'NO') . "<br>\n";
        echo "- income: " . ($timerIncomeType['income'] ? 'YES' : 'NO') . "<br>\n";
    } else {
        echo "❌ timer_income type not found<br>\n";
    }
    
    echo "<h3>3. Recent Timer Income Transactions</h3>\n";
    $stmt = $hub_db->query("
        SELECT t.*, tt.affects_balance, tt.income 
        FROM transactions t 
        LEFT JOIN transaction_types tt ON t.transaction_type = tt.type_name 
        WHERE t.transaction_type = 'timer_income' 
        ORDER BY t.id DESC 
        LIMIT 5
    ");
    $recentTransactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($recentTransactions) {
        echo "Recent timer_income transactions:<br>\n";
        foreach ($recentTransactions as $tx) {
            echo "- ID: {$tx['id']}, Amount: {$tx['amount']}, Time: {$tx['transaction_time']}, Affects Balance: " . 
                 ($tx['affects_balance'] ? 'YES' : 'NO') . "<br>\n";
        }
    } else {
        echo "❌ No timer_income transactions found<br>\n";
    }
    
    echo "<h3>4. Balance Calculation Test</h3>\n";
    
    // Get cached balance
    $stmt = $hub_db->query("SELECT cache_value FROM hub_cache WHERE cache_key = 'current_balance'");
    $cachedBalance = $stmt->fetchColumn();
    echo "Cached balance: $" . number_format($cachedBalance ?: 0, 2) . "<br>\n";
    
    // Calculate balance manually
    $stmt = $hub_db->query("
        SELECT SUM(t.amount) as balance
        FROM transactions t
        JOIN transaction_types tt ON t.transaction_type = tt.type_name
        WHERE tt.affects_balance = 1
    ");
    $calculatedBalance = $stmt->fetchColumn();
    echo "Calculated balance: $" . number_format($calculatedBalance ?: 0, 2) . "<br>\n";
    
    // Get balance via function
    $functionBalance = get_current_balance('USD', true);
    echo "Function balance (force recalc): $" . number_format($functionBalance, 2) . "<br>\n";
    
    echo "<h3>5. Hub Client Test</h3>\n";
    $hub = new HubClient('timer8');
    $clientBalance = $hub->getBalance();
    
    if ($clientBalance !== false) {
        echo "Hub Client balance: $" . number_format($clientBalance, 2) . "<br>\n";
    } else {
        echo "❌ Hub Client balance retrieval failed<br>\n";
    }
    
    echo "<h3>6. Test Income Recording</h3>\n";
    $testAmount = 0.01;
    $beforeBalance = get_current_balance('USD', true);
    echo "Balance before test: $" . number_format($beforeBalance, 2) . "<br>\n";
    
    $hubResult = $hub->recordIncome(
        "Debug Test Timer",
        $testAmount,
        999998,
        'timer_income',
        ['debug' => true, 'timestamp' => date('Y-m-d H:i:s')]
    );
    
    if ($hubResult && isset($hubResult['current_balance'])) {
        echo "✅ Test income recorded successfully<br>\n";
        echo "Returned balance: $" . number_format($hubResult['current_balance'], 2) . "<br>\n";
        echo "Expected balance: $" . number_format($beforeBalance + $testAmount, 2) . "<br>\n";
        
        $difference = $hubResult['current_balance'] - ($beforeBalance + $testAmount);
        if (abs($difference) < 0.01) {
            echo "✅ Balance calculation is correct<br>\n";
        } else {
            echo "❌ Balance calculation error. Difference: $" . number_format($difference, 2) . "<br>\n";
        }
    } else {
        echo "❌ Test income recording failed<br>\n";
        echo "Hub result: " . json_encode($hubResult) . "<br>\n";
    }
    
    echo "<h3>7. Balance Breakdown</h3>\n";
    $stmt = $hub_db->query("
        SELECT 
            t.transaction_type,
            tt.affects_balance,
            tt.income,
            COUNT(*) as count,
            SUM(t.amount) as total
        FROM transactions t
        LEFT JOIN transaction_types tt ON t.transaction_type = tt.type_name
        GROUP BY t.transaction_type, tt.affects_balance, tt.income
        ORDER BY total DESC
    ");
    $breakdown = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>\n";
    echo "<tr><th>Type</th><th>Affects Balance</th><th>Income</th><th>Count</th><th>Total</th></tr>\n";
    foreach ($breakdown as $row) {
        echo "<tr>";
        echo "<td>{$row['transaction_type']}</td>";
        echo "<td>" . ($row['affects_balance'] ? 'YES' : 'NO') . "</td>";
        echo "<td>" . ($row['income'] ? 'YES' : 'NO') . "</td>";
        echo "<td>{$row['count']}</td>";
        echo "<td>$" . number_format($row['total'], 2) . "</td>";
        echo "</tr>\n";
    }
    echo "</table>\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>\n";
    echo "Stack trace:<br><pre>" . $e->getTraceAsString() . "</pre>\n";
}
?>

<?php
/**
 * Script to fix Hub balance calculation issues
 */

echo "<h2>Hub Balance Fix</h2>\n";

try {
    // Include Hub files
    require_once '../hub/includes/db.php';
    require_once '../hub/includes/functions.php';
    
    echo "<h3>1. Current State</h3>\n";
    
    // Get cached balance
    $stmt = $hub_db->query("SELECT cache_value, last_updated FROM hub_cache WHERE cache_key = 'current_balance'");
    $cacheResult = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($cacheResult) {
        echo "Cached balance: $" . number_format($cacheResult['cache_value'], 2) . "<br>\n";
        echo "Last updated: " . $cacheResult['last_updated'] . "<br>\n";
    } else {
        echo "❌ No cached balance found<br>\n";
    }
    
    echo "<h3>2. Manual Balance Calculation</h3>\n";
    
    // Calculate balance manually with detailed breakdown
    $stmt = $hub_db->query("
        SELECT 
            t.transaction_type,
            tt.affects_balance,
            tt.income,
            SUM(t.amount) as total,
            COUNT(*) as count
        FROM transactions t
        LEFT JOIN transaction_types tt ON t.transaction_type = tt.type_name
        WHERE tt.affects_balance = 1
        GROUP BY t.transaction_type, tt.affects_balance, tt.income
        ORDER BY total DESC
    ");
    $breakdown = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $totalBalance = 0;
    echo "<table border='1' style='border-collapse: collapse;'>\n";
    echo "<tr><th>Transaction Type</th><th>Count</th><th>Total Amount</th><th>Type</th></tr>\n";
    
    foreach ($breakdown as $row) {
        $totalBalance += $row['total'];
        $typeLabel = $row['income'] ? 'Income' : 'Expense';
        echo "<tr>";
        echo "<td>{$row['transaction_type']}</td>";
        echo "<td>{$row['count']}</td>";
        echo "<td>$" . number_format($row['total'], 2) . "</td>";
        echo "<td>{$typeLabel}</td>";
        echo "</tr>\n";
    }
    echo "<tr style='font-weight: bold; background-color: #f0f0f0;'>";
    echo "<td>TOTAL</td><td>-</td><td>$" . number_format($totalBalance, 2) . "</td><td>-</td>";
    echo "</tr>\n";
    echo "</table>\n";
    
    echo "<h3>3. Force Balance Recalculation</h3>\n";
    
    // Force recalculate balance
    $newBalance = get_current_balance('USD', true);
    echo "Recalculated balance: $" . number_format($newBalance, 2) . "<br>\n";
    
    // Check if it matches our manual calculation
    $difference = abs($newBalance - $totalBalance);
    if ($difference < 0.01) {
        echo "✅ Balance calculation is consistent<br>\n";
    } else {
        echo "❌ Balance calculation mismatch. Difference: $" . number_format($difference, 2) . "<br>\n";
    }
    
    echo "<h3>4. Clear and Rebuild Cache</h3>\n";
    
    // Clear cache
    $stmt = $hub_db->prepare("DELETE FROM hub_cache WHERE cache_key = 'current_balance'");
    $stmt->execute();
    echo "✅ Cache cleared<br>\n";
    
    // Rebuild cache
    $freshBalance = get_current_balance('USD', true);
    echo "Fresh balance after cache rebuild: $" . number_format($freshBalance, 2) . "<br>\n";
    
    echo "<h3>5. Recent Transactions</h3>\n";
    
    // Show recent transactions
    $stmt = $hub_db->query("
        SELECT 
            t.id,
            t.source,
            t.transaction_type,
            t.item_name,
            t.amount,
            t.transaction_time,
            tt.affects_balance,
            tt.income
        FROM transactions t
        LEFT JOIN transaction_types tt ON t.transaction_type = tt.type_name
        ORDER BY t.id DESC
        LIMIT 10
    ");
    $recentTx = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>\n";
    echo "<tr><th>ID</th><th>Source</th><th>Type</th><th>Item</th><th>Amount</th><th>Time</th><th>Affects Balance</th></tr>\n";
    
    foreach ($recentTx as $tx) {
        $affectsBalance = $tx['affects_balance'] ? 'YES' : 'NO';
        $amountColor = $tx['amount'] > 0 ? 'green' : 'red';
        echo "<tr>";
        echo "<td>{$tx['id']}</td>";
        echo "<td>{$tx['source']}</td>";
        echo "<td>{$tx['transaction_type']}</td>";
        echo "<td>" . htmlspecialchars($tx['item_name']) . "</td>";
        echo "<td style='color: {$amountColor};'>$" . number_format($tx['amount'], 2) . "</td>";
        echo "<td>{$tx['transaction_time']}</td>";
        echo "<td>{$affectsBalance}</td>";
        echo "</tr>\n";
    }
    echo "</table>\n";
    
    echo "<h3>✅ Hub Balance Fix Complete</h3>\n";
    echo "<p><strong>Final Balance: $" . number_format($freshBalance, 2) . "</strong></p>\n";
    
    // Test Hub Client after fix
    require_once '../hub/client.php';
    $hub = new HubClient('timer8');
    $clientBalance = $hub->getBalance();
    
    if ($clientBalance !== false) {
        echo "<p>Hub Client balance: $" . number_format($clientBalance, 2) . "</p>\n";
        
        if (abs($clientBalance - $freshBalance) < 0.01) {
            echo "<p>✅ Hub Client and calculated balance match</p>\n";
        } else {
            echo "<p>❌ Hub Client and calculated balance mismatch</p>\n";
        }
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>\n";
    echo "Stack trace:<br><pre>" . $e->getTraceAsString() . "</pre>\n";
}
?>

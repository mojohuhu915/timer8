<?php
// Test script to verify stop all timer Hub integration
require_once 'includes/db_connect.php';
require_once '../hub/client.php';

echo "<h1>Stop All Timer Hub Integration Test</h1>\n";

try {
    // Test 1: Check Hub Client connectivity
    echo "<h3>Test 1: Hub Client Connectivity</h3>\n";
    $hub = new HubClient('timer8');
    $currentBalance = $hub->getBalance();

    if ($currentBalance !== false) {
        echo "✅ Hub Client connected successfully<br>\n";
        echo "Current Hub Balance: $" . number_format($currentBalance, 2) . "<br>\n";
    } else {
        echo "❌ Hub Client connection failed<br>\n";
        throw new Exception("Cannot connect to Hub");
    }

    // Test 2: Check if there are running timers
    echo "<h3>Test 2: Check Running Timers</h3>\n";
    $stmt = $pdo->query("SELECT id, name, start_time, accumulated_seconds, current_level FROM timers WHERE is_running = 1");
    $runningTimers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "Running timers found: " . count($runningTimers) . "<br>\n";

    if (count($runningTimers) > 0) {
        echo "<ul>\n";
        foreach ($runningTimers as $timer) {
            echo "<li>Timer #{$timer['id']}: {$timer['name']} (Level {$timer['current_level']})</li>\n";
        }
        echo "</ul>\n";
    } else {
        echo "No running timers found. Starting multiple test timers...<br>\n";

        // Start multiple test timers to test individual transactions
        $testTimerIds = [1, 2, 3];
        $startedCount = 0;

        foreach ($testTimerIds as $timerId) {
            $stmt = $pdo->prepare("UPDATE timers SET is_running = 1, start_time = NOW() WHERE id = ?");
            $stmt->execute([$timerId]);

            if ($stmt->rowCount() > 0) {
                $startedCount++;
                echo "✅ Test timer started (Timer #{$timerId})<br>\n";
            }
        }

        if ($startedCount > 0) {
            echo "✅ Started {$startedCount} test timers for individual transaction testing<br>\n";
        } else {
            echo "❌ Failed to start any test timers<br>\n";
        }
    }

    // Test 3: Test timer_action.php stop_all endpoint
    echo "<h3>Test 3: Test timer_action.php stop_all Endpoint</h3>\n";

    $beforeBalance = $hub->getBalance();
    echo "Balance before stop_all: $" . number_format($beforeBalance, 2) . "<br>\n";

    // Simulate the stop_all request
    $postData = json_encode([
        'action' => 'stop_all',
        'timer_names' => [
            ['id' => 1, 'name' => 'Test Timer']
        ]
    ]);

    $ch = curl_init('http://localhost/timer8/api/timer_action.php');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'X-Requested-By: TestScript'
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200) {
        echo "✅ API call successful (HTTP 200)<br>\n";

        $result = json_decode($response, true);
        if ($result && $result['status'] === 'success') {
            echo "✅ Stop all operation successful<br>\n";
            echo "Stopped timers: " . (isset($result['stopped_timers']) ? count($result['stopped_timers']) : 0) . "<br>\n";
            echo "Total reward earned: $" . ($result['total_reward_earned_cycle'] ?? '0.00') . "<br>\n";
            echo "Bank balance: $" . ($result['bank_balance'] ?? '0.00') . "<br>\n";
        } else {
            echo "❌ Stop all operation failed: " . ($result['message'] ?? 'Unknown error') . "<br>\n";
        }
    } else {
        echo "❌ API call failed (HTTP $httpCode)<br>\n";
        echo "Response: " . htmlspecialchars($response) . "<br>\n";
    }

    // Test 4: Check Hub balance after stop_all
    echo "<h3>Test 4: Check Hub Balance After Stop All</h3>\n";

    $afterBalance = $hub->getBalance(true); // Force recalculate
    echo "Balance after stop_all: $" . number_format($afterBalance, 2) . "<br>\n";

    $balanceDifference = $afterBalance - $beforeBalance;
    echo "Balance difference: $" . number_format($balanceDifference, 2) . "<br>\n";

    if ($balanceDifference > 0) {
        echo "✅ Hub balance increased - transactions recorded successfully<br>\n";
    } else {
        echo "❌ Hub balance did not increase - transactions may not be recorded<br>\n";
    }

    // Test 5: Check recent Hub transactions
    echo "<h3>Test 5: Check Recent Hub Transactions</h3>\n";

    require_once '../hub/includes/db.php';

    $stmt = $hub_db->query("
        SELECT id, source, transaction_type, item_name, amount, transaction_time, meta_data
        FROM transactions
        WHERE source = 'timer8'
        ORDER BY id DESC
        LIMIT 10
    ");
    $recentTransactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "Recent timer8 transactions:<br>\n";
    if (count($recentTransactions) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>\n";
        echo "<tr><th>ID</th><th>Type</th><th>Item</th><th>Amount</th><th>Time</th><th>Event Type</th></tr>\n";
        foreach ($recentTransactions as $tx) {
            $metaData = json_decode($tx['meta_data'], true);
            $eventType = isset($metaData['event_type']) ? $metaData['event_type'] : 'N/A';

            echo "<tr>";
            echo "<td>{$tx['id']}</td>";
            echo "<td>{$tx['transaction_type']}</td>";
            echo "<td>{$tx['item_name']}</td>";
            echo "<td>$" . number_format($tx['amount'], 2) . "</td>";
            echo "<td>{$tx['transaction_time']}</td>";
            echo "<td>{$eventType}</td>";
            echo "</tr>\n";
        }
        echo "</table>\n";

        // Check for individual transactions
        $individualCount = 0;
        $consolidatedCount = 0;
        foreach ($recentTransactions as $tx) {
            $metaData = json_decode($tx['meta_data'], true);
            $eventType = isset($metaData['event_type']) ? $metaData['event_type'] : '';

            if ($eventType === 'stop_all_individual') {
                $individualCount++;
            } elseif ($eventType === 'stop_all') {
                $consolidatedCount++;
            }
        }

        echo "<br><strong>Transaction Analysis:</strong><br>\n";
        echo "Individual timer transactions: {$individualCount}<br>\n";
        echo "Consolidated transactions: {$consolidatedCount}<br>\n";

        if ($individualCount > 0 && $consolidatedCount === 0) {
            echo "✅ Individual transactions are being recorded correctly!<br>\n";
        } elseif ($consolidatedCount > 0) {
            echo "⚠️ Still finding consolidated transactions - may need to clear cache<br>\n";
        }
    } else {
        echo "No recent timer8 transactions found<br>\n";
    }

    echo "<h3>✅ Integration Test Complete</h3>\n";
    echo "<p>If all tests passed, the stop all button should now properly record Hub transactions and update the balance.</p>\n";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>\n";
    echo "Stack trace:<br><pre>" . $e->getTraceAsString() . "</pre>\n";
}
?>

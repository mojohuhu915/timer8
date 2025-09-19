<?php
// fix_bank_issues.php - Diagnostic and repair tool for bank functionality

// Display errors for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include database connection
require_once 'api/db.php';

// CSS for better formatting
echo '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bank System Repair Tool</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; margin: 20px; max-width: 1200px; margin: 0 auto; padding: 20px; }
        h1, h2, h3 { color: #333; }
        pre { background: #f4f4f4; padding: 15px; border-radius: 5px; overflow-x: auto; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .warning { color: orange; font-weight: bold; }
        .section { margin-bottom: 30px; padding: 20px; border: 1px solid #ddd; border-radius: 5px; background: #f9f9f9; }
        .fix-button { display: inline-block; padding: 10px 15px; background: #4CAF50; color: white; text-decoration: none; border-radius: 4px; margin-top: 10px; }
        .test-button { background: #2196F3; }
        table { border-collapse: collapse; width: 100%; margin-top: 15px; }
        table, th, td { border: 1px solid #ddd; }
        th, td { padding: 10px; text-align: left; }
        th { background-color: #f2f2f2; }
        tr:nth-child(even) { background-color: #f9f9f9; }
        .button-row { margin-top: 20px; }
        .button-row a { margin-right: 10px; }
    </style>
</head>
<body>
    <h1>Bank System Diagnostic and Repair Tool</h1>';

// Function to show success/error messages
function showResult($message, $status = 'success') {
    $class = $status === 'success' ? 'success' : ($status === 'warning' ? 'warning' : 'error');
    echo "<p class='$class'>$message</p>";
}

// Function to test database connection
function testDatabaseConnection($host, $dbname, $username, $password) {
    echo "<div class='section'>";
    echo "<h3>Testing Connection to $dbname Database</h3>";
    
    try {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 5,
        ];
        
        $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";
        echo "Connecting to database $dbname... ";
        $pdo = new PDO($dsn, $username, $password, $options);
        showResult("SUCCESS! Connected to $dbname database.");
        
        return $pdo;
    } catch (PDOException $e) {
        showResult("FAILED to connect to $dbname database: " . $e->getMessage(), 'error');
        return null;
    } finally {
        echo "</div>";
    }
}

// Function to check necessary tables
function checkTables($pdo, $dbname) {
    echo "<div class='section'>";
    echo "<h3>Checking Required Tables in $dbname</h3>";
    
    // Tables we expect to find
    $requiredTables = [];
    
    if ($dbname === 'mcgkxyz_timer_app') {
        $requiredTables = ['timers', 'timer_logs', 'purchase_logs', 'user_progress', 'on_the_note'];
    } elseif ($dbname === 'mcgkxyz_meds2') {
        $requiredTables = ['purchase_logs'];
    }
    
    echo "<table>";
    echo "<tr><th>Table Name</th><th>Status</th><th>Row Count</th></tr>";
    
    foreach ($requiredTables as $table) {
        echo "<tr>";
        echo "<td>$table</td>";
        
        try {
            // Check if table exists
            $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
            $tableExists = $stmt->rowCount() > 0;
            
            if ($tableExists) {
                echo "<td class='success'>EXISTS</td>";
                
                // Count rows
                $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
                $count = $stmt->fetch()['count'];
                echo "<td>$count records</td>";
            } else {
                echo "<td class='error'>MISSING</td>";
                echo "<td>N/A</td>";
            }
        } catch (PDOException $e) {
            echo "<td class='error'>ERROR: " . $e->getMessage() . "</td>";
            echo "<td>N/A</td>";
        }
        
        echo "</tr>";
    }
    
    echo "</table>";
    echo "</div>";
}

// Function to test the bank calculation
function testBankCalculation($pdo_timer, $pdo_meds2 = null) {
    echo "<div class='section'>";
    echo "<h3>Testing Bank Balance Calculation</h3>";
    
    try {
        // Calculate timer income
        $stmt = $pdo_timer->query("SELECT SUM(earned_amount) as total_income FROM timer_logs");
        $income_row = $stmt->fetch();
        $total_income = $income_row ? (float)$income_row['total_income'] : 0.0;
        echo "Total income from timers: $" . number_format($total_income, 2) . "<br>";
        
        // Calculate purchases from timer_app
        $stmt = $pdo_timer->query("SELECT SUM(price_paid) as total_purchases FROM purchase_logs");
        $purchases_row = $stmt->fetch();
        $total_purchases = $purchases_row ? (float)$purchases_row['total_purchases'] : 0.0;
        echo "Total purchases from timer_app: $" . number_format($total_purchases, 2) . "<br>";
        
        // Calculate paid notes
        $stmt = $pdo_timer->query("SELECT SUM(total_amount) as total_notes FROM on_the_note WHERE is_paid = 1");
        $notes_row = $stmt->fetch();
        $total_paid_notes = $notes_row ? (float)$notes_row['total_notes'] : 0.0;
        echo "Total paid notes: $" . number_format($total_paid_notes, 2) . "<br>";
        
        // Calculate meds2 purchases
        $total_meds2_purchases = 0.0;
        if ($pdo_meds2) {
            try {
                $stmt = $pdo_meds2->query("SELECT SUM(price_paid) as total_purchases FROM purchase_logs");
                $meds2_row = $stmt->fetch();
                $total_meds2_purchases = $meds2_row ? (float)$meds2_row['total_purchases'] : 0.0;
                echo "Total purchases from meds2: $" . number_format($total_meds2_purchases, 2) . "<br>";
            } catch (PDOException $e) {
                echo "<span class='error'>Error calculating meds2 purchases: " . $e->getMessage() . "</span><br>";
            }
        } else {
            echo "<span class='warning'>Skipping meds2 purchases (no connection)</span><br>";
        }
        
        // Calculate balance
        $balance = $total_income - $total_purchases - $total_paid_notes - $total_meds2_purchases;
        echo "<br><strong>Calculated balance: $" . number_format($balance, 2) . "</strong><br>";
        
        // Get current stored balance
        $stmt = $pdo_timer->query("SELECT bank_balance FROM user_progress WHERE id = 1");
        $row = $stmt->fetch();
        $stored_balance = $row ? (float)$row['bank_balance'] : 0.0;
        echo "Current stored balance in database: $" . number_format($stored_balance, 2) . "<br>";
        
        // Compare
        if (abs($balance - $stored_balance) > 0.01) {
            echo "<span class='warning'>WARNING: Calculated balance differs from stored balance!</span><br>";
            echo "<a href='?fix_balance=1' class='fix-button'>Update Stored Balance</a>";
        } else {
            showResult("Stored balance matches calculated balance.");
        }
    } catch (PDOException $e) {
        showResult("Error testing bank calculation: " . $e->getMessage(), 'error');
    }
    
    echo "</div>";
}

// Function to show sample transactions
function showSampleTransactions($pdo_timer, $pdo_meds2 = null) {
    echo "<div class='section'>";
    echo "<h3>Recent Transactions</h3>";
    
    // From timer_app
    echo "<h4>From Timer App Database:</h4>";
    try {
        $sql = "
            (SELECT 'Timer Earnings' as source, tl.id, t.name as details, tl.session_end_time as timestamp, tl.earned_amount as amount 
             FROM timer_logs tl 
             JOIN timers t ON tl.timer_id = t.id)
            UNION ALL
            (SELECT 'Purchase' as source, pl.id, pl.item_name_snapshot as details, pl.purchase_time as timestamp, -pl.price_paid as amount 
             FROM purchase_logs pl)
            UNION ALL
            (SELECT 'Note Payment' as source, otn.id, CONCAT('Note (', JSON_LENGTH(otn.items_list), ' items)') as details, otn.paid_at as timestamp, -otn.total_amount as amount 
             FROM on_the_note otn
             WHERE otn.is_paid = 1)
            ORDER BY timestamp DESC
            LIMIT 10
        ";
        
        $stmt = $pdo_timer->query($sql);
        $transactions = $stmt->fetchAll();
        
        if (count($transactions) > 0) {
            echo "<table>";
            echo "<tr><th>Source</th><th>ID</th><th>Details</th><th>Timestamp</th><th>Amount</th></tr>";
            
            foreach ($transactions as $tx) {
                $amount = (float)$tx['amount'];
                $amountClass = $amount >= 0 ? 'success' : 'error';
                
                echo "<tr>";
                echo "<td>{$tx['source']}</td>";
                echo "<td>{$tx['id']}</td>";
                echo "<td>{$tx['details']}</td>";
                echo "<td>{$tx['timestamp']}</td>";
                echo "<td class='$amountClass'>$" . number_format($amount, 2) . "</td>";
                echo "</tr>";
            }
            
            echo "</table>";
        } else {
            echo "<p>No transactions found in timer_app database.</p>";
        }
    } catch (PDOException $e) {
        showResult("Error fetching timer_app transactions: " . $e->getMessage(), 'error');
    }
    
    // From meds2
    if ($pdo_meds2) {
        echo "<h4>From Meds2 Database:</h4>";
        try {
            $sql = "
                SELECT 'Meds2 Purchase' as source, id, item_name_snapshot as details, purchase_time as timestamp, -price_paid as amount
                FROM purchase_logs
                ORDER BY purchase_time DESC
                LIMIT 10
            ";
            
            $stmt = $pdo_meds2->query($sql);
            $transactions = $stmt->fetchAll();
            
            if (count($transactions) > 0) {
                echo "<table>";
                echo "<tr><th>Source</th><th>ID</th><th>Details</th><th>Timestamp</th><th>Amount</th></tr>";
                
                foreach ($transactions as $tx) {
                    echo "<tr>";
                    echo "<td>{$tx['source']}</td>";
                    echo "<td>{$tx['id']}</td>";
                    echo "<td>{$tx['details']}</td>";
                    echo "<td>{$tx['timestamp']}</td>";
                    echo "<td class='error'>$" . number_format($tx['amount'], 2) . "</td>";
                    echo "</tr>";
                }
                
                echo "</table>";
            } else {
                echo "<p>No transactions found in meds2 database.</p>";
            }
        } catch (PDOException $e) {
            showResult("Error fetching meds2 transactions: " . $e->getMessage(), 'error');
        }
    } else {
        echo "<p class='warning'>Could not connect to meds2 database to show transactions.</p>";
    }
    
    echo "</div>";
}

// Function to check and fix the on_the_note table
function checkAndFixNoteTable($pdo) {
    echo "<div class='section'>";
    echo "<h3>Checking on_the_note Table Structure</h3>";
    
    try {
        // Check if table exists
        $stmt = $pdo->query("SHOW TABLES LIKE 'on_the_note'");
        if ($stmt->rowCount() === 0) {
            showResult("on_the_note table is missing!", 'error');
            echo "<a href='?create_note_table=1' class='fix-button'>Create on_the_note Table</a>";
            echo "</div>";
            return;
        }
        
        // Check table structure
        $stmt = $pdo->query("DESCRIBE on_the_note");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
        
        $requiredColumns = ['id', 'items_list', 'total_amount', 'is_paid', 'created_at', 'paid_at'];
        $missingColumns = array_diff($requiredColumns, $columns);
        
        if (count($missingColumns) > 0) {
            showResult("on_the_note table is missing columns: " . implode(", ", $missingColumns), 'error');
            echo "<a href='?fix_note_table=1' class='fix-button'>Fix on_the_note Table Structure</a>";
        } else {
            showResult("on_the_note table structure is correct.");
        }
        
        // Check triggers
        $stmt = $pdo->query("SHOW TRIGGERS LIKE 'on_the_note'");
        $triggers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h4>on_the_note Triggers:</h4>";
        
        if (count($triggers) === 0) {
            showResult("No triggers found for on_the_note table.", 'warning');
            echo "<a href='?create_triggers=1' class='fix-button'>Create Missing Triggers</a>";
        } else {
            echo "<table>";
            echo "<tr><th>Trigger Name</th><th>Event</th><th>Timing</th></tr>";
            
            foreach ($triggers as $trigger) {
                echo "<tr>";
                echo "<td>{$trigger['Trigger']}</td>";
                echo "<td>{$trigger['Event']}</td>";
                echo "<td>{$trigger['Timing']}</td>";
                echo "</tr>";
            }
            
            echo "</table>";
        }
    } catch (PDOException $e) {
        showResult("Error checking on_the_note table: " . $e->getMessage(), 'error');
    }
    
    echo "</div>";
}

// ------ MAIN EXECUTION ------

// Connect to main database
$host = 'localhost';
$timer_db = 'mcgkxyz_timer_app';
$meds2_db = 'mcgkxyz_meds2';
$username = 'mcgkxyz_masterpop';
$password = 'aA0109587045';

$pdo_timer = testDatabaseConnection($host, $timer_db, $username, $password);
$pdo_meds2 = testDatabaseConnection($host, $meds2_db, $username, $password);

if ($pdo_timer) {
    checkTables($pdo_timer, $timer_db);
    checkAndFixNoteTable($pdo_timer);
}

if ($pdo_meds2) {
    checkTables($pdo_meds2, $meds2_db);
}

if ($pdo_timer) {
    testBankCalculation($pdo_timer, $pdo_meds2);
    showSampleTransactions($pdo_timer, $pdo_meds2);
}

// Fix operations if requested
if (isset($_GET['fix_balance']) && $_GET['fix_balance'] == 1) {
    echo "<div class='section'>";
    echo "<h3>Fixing Bank Balance...</h3>";
    
    try {
        if ($pdo_timer) {
            // Calculate the correct balance
            $stmt = $pdo_timer->query("SELECT SUM(earned_amount) as income FROM timer_logs");
            $income = $stmt->fetch()['income'] ?? 0;
            
            $stmt = $pdo_timer->query("SELECT SUM(price_paid) as purchases FROM purchase_logs");
            $purchases = $stmt->fetch()['purchases'] ?? 0;
            
            $stmt = $pdo_timer->query("SELECT SUM(total_amount) as notes FROM on_the_note WHERE is_paid = 1");
            $notes = $stmt->fetch()['notes'] ?? 0;
            
            $meds2_purchases = 0;
            if ($pdo_meds2) {
                try {
                    $stmt = $pdo_meds2->query("SELECT SUM(price_paid) as meds2 FROM purchase_logs");
                    $meds2_purchases = $stmt->fetch()['meds2'] ?? 0;
                } catch (PDOException $e) {
                    echo "<p class='warning'>Warning: Could not fetch meds2 purchases: " . $e->getMessage() . "</p>";
                }
            }
            
            $correct_balance = (float)$income - (float)$purchases - (float)$notes - (float)$meds2_purchases;
            
            // Update the stored balance
            $stmt = $pdo_timer->prepare("UPDATE user_progress SET bank_balance = :balance WHERE id = 1");
            $stmt->execute(['balance' => $correct_balance]);
            
            showResult("Bank balance updated to $" . number_format($correct_balance, 2));
        } else {
            showResult("Cannot fix balance: No connection to timer database.", 'error');
        }
    } catch (PDOException $e) {
        showResult("Error fixing balance: " . $e->getMessage(), 'error');
    }
    
    echo "</div>";
}

if (isset($_GET['create_note_table']) && $_GET['create_note_table'] == 1) {
    echo "<div class='section'>";
    echo "<h3>Creating on_the_note Table...</h3>";
    
    try {
        if ($pdo_timer) {
            $sql = "
                CREATE TABLE IF NOT EXISTS on_the_note (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    items_list JSON NOT NULL,
                    total_amount DECIMAL(15,4) NOT NULL DEFAULT 0.0000,
                    is_paid TINYINT(1) NOT NULL DEFAULT 0,
                    created_at TIMESTAMP DEFAULT current_timestamp(),
                    paid_at TIMESTAMP NULL DEFAULT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ";
            
            $pdo_timer->exec($sql);
            
            // Create indexes
            $pdo_timer->exec("CREATE INDEX idx_note_status ON on_the_note(is_paid);");
            $pdo_timer->exec("CREATE INDEX idx_note_created ON on_the_note(created_at);");
            $pdo_timer->exec("CREATE INDEX idx_note_paid ON on_the_note(paid_at);");
            
            showResult("Successfully created on_the_note table with indexes.");
        } else {
            showResult("Cannot create table: No connection to timer database.", 'error');
        }
    } catch (PDOException $e) {
        showResult("Error creating table: " . $e->getMessage(), 'error');
    }
    
    echo "</div>";
}

if (isset($_GET['create_triggers']) && $_GET['create_triggers'] == 1) {
    echo "<div class='section'>";
    echo "<h3>Creating on_the_note Triggers...</h3>";
    
    try {
        if ($pdo_timer) {
            // Drop existing triggers
            $pdo_timer->exec("DROP TRIGGER IF EXISTS before_note_payment");
            
            // Create the BEFORE UPDATE trigger
            $sql = "
                CREATE TRIGGER before_note_payment 
                BEFORE UPDATE ON on_the_note
                FOR EACH ROW
                BEGIN
                    IF NEW.is_paid = 1 AND OLD.is_paid = 0 THEN
                        SET NEW.paid_at = NOW();
                    END IF;
                END
            ";
            
            $pdo_timer->exec($sql);
            
            showResult("Successfully created on_the_note triggers.");
        } else {
            showResult("Cannot create triggers: No connection to timer database.", 'error');
        }
    } catch (PDOException $e) {
        showResult("Error creating triggers: " . $e->getMessage(), 'error');
    }
    
    echo "</div>";
}

// Footer with links
echo '<div class="button-row">
    <a href="bank.php" class="fix-button">Go to Bank Page</a>
    <a href="debug_meds2_connection.php" class="fix-button test-button">Test Meds2 Connection</a>
    <a href="?" class="fix-button">Refresh Diagnostics</a>
</div>';

echo '</body></html>';
?> 
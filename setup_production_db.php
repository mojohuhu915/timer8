<?php
// Setup database for production server
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h2>Timer8 Production Database Setup</h2>";
echo "<pre>";

// Database credentials
$host = 'localhost';
$dbname = 'mcgkxyz_timer_app';
$username = 'mcgkxyz_masterpop';
$password = 'aA0109587045';

echo "Setting up database: $dbname\n";
echo "Host: $host\n";
echo "Username: $username\n";
echo "----------------------------------------\n";

try {
    // First, try to connect without specifying database to create it if needed
    echo "1. Connecting to MySQL server...\n";
    $pdo_root = new PDO(
        "mysql:host=$host;charset=utf8mb4",
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "✓ Connected to MySQL server\n";

    // Create database if it doesn't exist
    echo "2. Creating database if it doesn't exist...\n";
    $pdo_root->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✓ Database '$dbname' created or already exists\n";

    // Now connect to the specific database
    echo "3. Connecting to database '$dbname'...\n";
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    echo "✓ Connected to database '$dbname'\n";

    // Create tables
    echo "4. Creating tables...\n";

    // Levels table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS levels (
            level INT(10) UNSIGNED PRIMARY KEY,
            hours_required DECIMAL(10,4) NOT NULL DEFAULT 0.0000,
            rank_name VARCHAR(50) NOT NULL,
            reward_rate_per_hour DECIMAL(10,4) NOT NULL DEFAULT 0.0000
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✓ Levels table created\n";

    // Timers table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS timers (
            id INT(10) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            accumulated_seconds BIGINT(20) UNSIGNED DEFAULT 0,
            start_time DATETIME DEFAULT NULL,
            is_running TINYINT(1) NOT NULL DEFAULT 0,
            current_level INT(10) UNSIGNED NOT NULL DEFAULT 1,
            notified_level INT(10) UNSIGNED NOT NULL DEFAULT 1,
            is_pinned TINYINT(1) NOT NULL DEFAULT 0,
            timer_type ENUM('earning','consuming') NOT NULL DEFAULT 'earning',
            multiplier DECIMAL(4,2) NOT NULL DEFAULT '1.00',
            last_updated TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            categories VARCHAR(225) NOT NULL DEFAULT '',
            KEY is_running (is_running),
            KEY fk_timers_level (current_level),
            CONSTRAINT fk_timers_level FOREIGN KEY (current_level) REFERENCES levels(level) ON DELETE NO ACTION ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✓ Timers table created\n";

    // Timer logs table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS timer_logs (
            id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            timer_id INT(10) UNSIGNED NOT NULL,
            session_start_time DATETIME NOT NULL,
            session_end_time DATETIME NOT NULL,
            duration_seconds INT(10) UNSIGNED NOT NULL DEFAULT 0,
            earned_amount DECIMAL(15,6) NOT NULL DEFAULT 0.000000,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            transaction_type ENUM('timer_earning','note_payment','refund') DEFAULT 'timer_earning',
            transaction_details TEXT DEFAULT NULL,
            start_time DATETIME NOT NULL,
            end_time DATETIME NOT NULL,
            seconds_elapsed FLOAT NOT NULL,
            level_at_start INT(11) DEFAULT 1,
            level_at_end INT(11) DEFAULT 1,
            reward_earned DECIMAL(10,2) DEFAULT 0.00,
            log_date DATE GENERATED ALWAYS AS (CAST(start_time AS DATE)) STORED,
            KEY timer_id (timer_id),
            KEY idx_timer_logs_timer_id (timer_id),
            CONSTRAINT timer_logs_ibfk_1 FOREIGN KEY (timer_id) REFERENCES timers(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✓ Timer logs table created\n";

    // Timer sessions table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS timer_sessions (
            id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            timer_id INT(10) UNSIGNED NOT NULL,
            start_time DATETIME NOT NULL,
            end_time DATETIME NOT NULL,
            duration_seconds INT(10) UNSIGNED NOT NULL DEFAULT 0,
            amount_earned DECIMAL(15,6) NOT NULL DEFAULT 0.000000,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            KEY timer_id (timer_id),
            CONSTRAINT fk_timer_sessions_timer_id FOREIGN KEY (timer_id) REFERENCES timers(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✓ Timer sessions table created\n";

    // Settings table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS settings (
            setting_key VARCHAR(50) PRIMARY KEY,
            setting_value VARCHAR(255) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✓ Settings table created\n";

    // Additional tables from the SQL schema

    // Marketplace items table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS marketplace_items (
            id INT(10) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            description TEXT DEFAULT NULL,
            price DECIMAL(15,4) NOT NULL DEFAULT 0.0000,
            image_url VARCHAR(512) DEFAULT NULL,
            stock INT(11) DEFAULT -1,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY name (name),
            KEY is_active (is_active,price)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✓ Marketplace items table created\n";

    // Purchase logs table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS purchase_logs (
            id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            item_id INT(10) UNSIGNED NOT NULL,
            item_name_snapshot VARCHAR(100) NOT NULL,
            price_paid DECIMAL(15,4) NOT NULL,
            source_type VARCHAR(50) DEFAULT NULL,
            purchase_time DATETIME NOT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            KEY item_id (item_id),
            CONSTRAINT purchase_logs_ibfk_1 FOREIGN KEY (item_id) REFERENCES marketplace_items(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✓ Purchase logs table created\n";

    // On the note table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS on_the_note (
            id INT(11) AUTO_INCREMENT PRIMARY KEY,
            items_list LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (JSON_VALID(items_list)),
            total_amount DECIMAL(15,4) NOT NULL DEFAULT 0.0000,
            is_paid TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            paid_at TIMESTAMP NULL DEFAULT NULL,
            KEY idx_note_status (is_paid),
            KEY idx_note_created (created_at),
            KEY idx_note_paid (paid_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✓ On the note table created\n";

    // User basket table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user_basket (
            id INT(11) AUTO_INCREMENT PRIMARY KEY,
            session_id VARCHAR(128) NOT NULL,
            item_id INT(11) NOT NULL,
            item_name VARCHAR(255) NOT NULL,
            item_price DECIMAL(10,2) NOT NULL,
            image_url VARCHAR(255) DEFAULT NULL,
            added_time DATETIME NOT NULL,
            KEY session_id (session_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");
    echo "✓ User basket table created\n";

    // User progress table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user_progress (
            id INT(10) UNSIGNED PRIMARY KEY DEFAULT 1,
            bank_balance DECIMAL(15,4) NOT NULL DEFAULT 0.0000,
            USDEGP DECIMAL(10,2) NOT NULL DEFAULT 50.70
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✓ User progress table created\n";

    echo "\n5. Populating initial data...\n";

    // Check if levels exist, if not populate them
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM levels");
    $result = $stmt->fetch();

    if ($result['count'] == 0) {
        echo "Populating levels table...\n";
        for ($level = 1; $level <= 100; $level++) {
            $hours_required = $level * 0.0167; // About 1 minute per level in hours
            $reward_rate = 0.1 + ($level - 1) * 0.001; // Increasing reward rate
            $rank_name = "Level $level";

            $pdo->prepare("INSERT INTO levels (level, hours_required, rank_name, reward_rate_per_hour) VALUES (?, ?, ?, ?)")
                ->execute([$level, $hours_required, $rank_name, $reward_rate]);
        }
        echo "✓ Populated 100 levels\n";
    } else {
        echo "✓ Levels already populated ({$result['count']} levels)\n";
    }

    // Initialize user progress if it doesn't exist
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM user_progress");
    $result = $stmt->fetch();

    if ($result['count'] == 0) {
        echo "Initializing user progress...\n";
        $pdo->exec("INSERT INTO user_progress (id, bank_balance, USDEGP) VALUES (1, 0.0000, 50.70)");
        echo "✓ User progress initialized\n";
    } else {
        echo "✓ User progress already exists\n";
    }

    echo "\n----------------------------------------\n";
    echo "✅ Database setup completed successfully!\n";
    echo "You can now test the timer8 system.\n";

} catch (PDOException $e) {
    echo "❌ Database setup FAILED!\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo "Error Code: " . $e->getCode() . "\n";
}

echo "</pre>";
?>

<?php
// Database connection settings
$host = '66.23.203.210';
$db_name = 'mcgkxyz_timer_app';
$username = 'mcgkxyz_masterpop';
$password = 'aA0109587045';
$charset = 'utf8mb4';

// Create database connection and ensure required tables exist
try {
    // Create MySQLi connection
    $conn = new mysqli($host, $username, $password, $db_name);

    // Check connection
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // Set character set
    $conn->set_charset($charset);

    // Check if timer_sessions table exists
    $result = $conn->query("SHOW TABLES LIKE 'timer_sessions'");
    if ($result && $result->num_rows == 0) {
        // Create timer_sessions table if it doesn't exist
        $sql = "
        CREATE TABLE IF NOT EXISTS timer_sessions (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            timer_id INT UNSIGNED NOT NULL,
            start_time DATETIME NOT NULL,
            end_time DATETIME NOT NULL,
            duration_seconds INT UNSIGNED NOT NULL DEFAULT 0,
            amount_earned DECIMAL(15, 6) DEFAULT 0.000000 NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (timer_id),
            CONSTRAINT fk_timer_sessions_timer_id
                FOREIGN KEY (timer_id) REFERENCES timers(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=$charset COLLATE={$charset}_unicode_ci;
        ";

        if (!$conn->query($sql)) {
            error_log("Timer sessions table creation failed: " . $conn->error);
        }
    }

    // Create PDO connection as fallback or for additional functionality
    $dsn = "mysql:host=$host;dbname=$db_name;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, $username, $password, $options);

} catch (Exception $e) {
    // Log the error
    error_log("Database connection error: " . $e->getMessage());

    // Check if the error might be due to the database not existing
    if (strpos($e->getMessage(), "Unknown database") !== false) {
        // Try to create the database
        try {
            $rootDsn = "mysql:host=$host;charset=$charset";
            $rootPdo = new PDO($rootDsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            ]);
            $rootPdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET $charset COLLATE {$charset}_unicode_ci");

            // Retry connection after creating database
            $conn = new mysqli($host, $username, $password, $db_name);
            if ($conn->connect_error) {
                throw new Exception("Failed to connect after creating database: " . $conn->connect_error);
            }
            $conn->set_charset($charset);

            // Also create PDO connection
            $dsn = "mysql:host=$host;dbname=$db_name;charset=$charset";
            $pdo = new PDO($dsn, $username, $password, $options);

            // Run the setup script
            include_once __DIR__ . '/../setup_db.php';

        } catch (Exception $e2) {
            error_log("Database creation failed: " . $e2->getMessage());
            die("Could not create or connect to the database. Please contact support.");
        }
    } else {
        // For other errors, return a generic message
        die("Could not connect to the database. Please try again later or contact support.");
    }
}
?>
<?php
// Create the timer_sessions table

// Include database connection
include_once __DIR__ . '/../includes/db_connect.php';

// SQL to create the table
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
    FOREIGN KEY (timer_id) REFERENCES timers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

// Execute query
if ($conn->query($sql) === TRUE) {
    echo "Table 'timer_sessions' created successfully or already exists";
} else {
    echo "Error creating table: " . $conn->error;
}

$conn->close();
?>
<?php

// Include timezone config if it exists
if (file_exists('../timezone_config.php')) {
    include_once '../timezone_config.php';
} elseif (file_exists('timezone_config.php')) {
    include_once 'timezone_config.php';
}
// --- Database Configuration ---
$host = '66.23.203.210';      // Online server host
$dbname = 'mcgkxyz_timer_app';    // Your database name
$username = 'mcgkxyz_masterpop';       // Your DB username
$password = 'aA0109587045';           // Your DB password
$db_charset = 'utf8mb4';
// ----------------------------

try {
    // Establish PDO connection
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=$db_charset",
        $username,
        $password,
        [ // PDO options
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Throw exceptions on error
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Fetch associative arrays
            PDO::ATTR_EMULATE_PREPARES   => false,                  // Use native prepared statements
        ]
    );
    // --- NO ECHO OR PRINT STATEMENTS HERE ---

} catch (PDOException $e) {
    // Log the error server-side (important for security)

    // Option 1: Re-throw the exception to be caught by the calling script
    // This is generally preferred if this file is only included.
    throw new PDOException('Database connection failed. Check server logs.', (int)$e->getCode(), $e);

    // Option 2: Output a JSON error and exit (Use if this script might be called directly, less ideal)
    /*
    http_response_code(500); // Internal Server Error
    // Ensure header is set *before* output
    if (!headers_sent()) {
        header('Content-Type: application/json');
    }
    echo json_encode([
        'status' => 'error',
        'message' => 'Database connection failed. Please check server configuration.'
    ]);
    exit; // Stop script execution
    */
}

/**
 * Calculates the dynamic bank balance based on timer earnings, purchases, and paid notes.
 * Prioritizes fetching from the Financial Hub API, falling back to local calculation.
 *
 * @param PDO $pdo The database connection object.
 * @param string $log_file Path to the log file for balance actions.
 * @return float The calculated bank balance.
 */
function calculateDynamicBalance(PDO $pdo, string $log_file = '../logs/balance_calculation.log'): float {
    // Attempt to create log directory if it doesn't exist
    $log_dir = dirname($log_file);
    if (!is_dir($log_dir)) {
        // Attempt to create directory recursively
        if (!mkdir($log_dir, 0777, true) && !is_dir($log_dir)) {
            // Silently fail if directory creation fails
        }
    }

    // Helper function for logging within this function
    $balance_logger = function($message) use ($log_file) {
        $timestamp = date('[Y-m-d H:i:s] ');
        if (is_writable(dirname($log_file))) {
            file_put_contents($log_file, $timestamp . $message . "\n", FILE_APPEND);
        }
    };

    $balance_logger("calculateDynamicBalance: Attempting to fetch balance from Hub API...");

    // 1. Try to get balance from Hub API
    $hub_balance = null;
    $hub_api_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . '/hub/api/get_balance.php';

    try {
        $context_options = [
            'http' => [
                'method' => 'GET',
                'timeout' => 5, // 5 second timeout for the request
                'ignore_errors' => true // Allows reading response body on 4xx/5xx errors
            ]
        ];
        $context = stream_context_create($context_options);
        $hub_response = @file_get_contents($hub_api_url, false, $context);

        if ($hub_response !== false) {
            $hub_data = json_decode($hub_response, true);
            if (json_last_error() === JSON_ERROR_NONE && isset($hub_data['status']) && $hub_data['status'] === 'success' && isset($hub_data['balance'])) {
                $hub_balance = (float)$hub_data['balance'];
                $balance_logger("calculateDynamicBalance: Successfully fetched balance from Hub: " . $hub_balance);
                return $hub_balance; // Return Hub balance if successful
            } else {
                $json_error = json_last_error_msg();
                $balance_logger("calculateDynamicBalance: Hub API response not successful or malformed. Status: " . ($hub_data['status'] ?? 'N/A') . ", JSON Error: $json_error. Response: " . substr($hub_response, 0, 200));
            }
        } else {
            $balance_logger("calculateDynamicBalance: Failed to connect to Hub API at $hub_api_url.");
        }
    } catch (Exception $e) {
        $balance_logger("calculateDynamicBalance: Exception while fetching from Hub API: " . $e->getMessage());
    }

    $balance_logger("calculateDynamicBalance: Falling back to local calculation.");

    // 2. Fallback to Local Calculation if Hub fetch failed
    try {
        // 2a. Calculate Total Income from Timers
        $stmt_income = $pdo->query("SELECT SUM(earned_amount) as total_income FROM timer_logs");
        $income_row = $stmt_income->fetch();
        $total_income = $income_row ? (float)$income_row['total_income'] : 0.0;
        $balance_logger("calculateDynamicBalance (Local): Total income from timers: $total_income");

        // 2b. Calculate Total Purchases
        $stmt_purchases = $pdo->query("SELECT SUM(price_paid) as total_purchases FROM purchase_logs");
        $purchases_row = $stmt_purchases->fetch();
        $total_purchases = $purchases_row ? (float)$purchases_row['total_purchases'] : 0.0;
        $balance_logger("calculateDynamicBalance (Local): Total purchases: $total_purchases");

        // 2c. Calculate Total Paid Notes
        $stmt_notes = $pdo->query("SELECT SUM(total_amount) as total_notes FROM on_the_note WHERE is_paid = 1");
        $notes_row = $stmt_notes->fetch();
        $total_paid_notes = $notes_row ? (float)$notes_row['total_notes'] : 0.0;
        $balance_logger("calculateDynamicBalance (Local): Total paid notes: $total_paid_notes");

        // 2d. Calculate Current Balance
        $current_balance = $total_income - $total_purchases - $total_paid_notes;
        $balance_logger("calculateDynamicBalance (Local): Final local balance: $current_balance");

        return $current_balance;

    } catch (PDOException $e) {
        $balance_logger("calculateDynamicBalance (Local): PDOException during local calculation: " . $e->getMessage());
        return 0.0; // Fallback value in case of local calculation error
    }
}

// --- NO WHITESPACE OR ANYTHING AFTER THIS CLOSING TAG ---
?>
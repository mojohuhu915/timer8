<?php
/**
 * Simple script to check meds2 database connection and medications
 */

echo "<h2>Checking Meds2 Database Connection</h2>\n";

try {
    // Connect directly to meds2 database
    $meds2_host = 'localhost';
    $meds2_dbname = 'mcgkxyz_meds2';
    $meds2_username = 'mcgkxyz_masterpop';
    $meds2_password = 'aA0109587045';

    echo "<p>Attempting to connect to database: <strong>$meds2_dbname</strong></p>\n";

    $meds2_pdo = new PDO(
        "mysql:host=$meds2_host;dbname=$meds2_dbname;charset=utf8mb4",
        $meds2_username,
        $meds2_password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    echo "<p style='color: green;'>✅ Successfully connected to meds2 database!</p>\n";

    // Check if medlist table exists
    $stmt = $meds2_pdo->query("SHOW TABLES LIKE 'medlist'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✅ medlist table exists</p>\n";
    } else {
        echo "<p style='color: red;'>❌ medlist table not found</p>\n";
        exit;
    }

    // Count total medications
    $stmt = $meds2_pdo->query("SELECT COUNT(*) as total FROM medlist");
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "<p>📊 Total medications in medlist: <strong>$total</strong></p>\n";

    // Count open medications
    $stmt = $meds2_pdo->query("SELECT COUNT(*) as open_total FROM medlist WHERE status = 'open'");
    $openTotal = $stmt->fetch(PDO::FETCH_ASSOC)['open_total'];
    echo "<p>📊 Open medications: <strong>$openTotal</strong></p>\n";

    // Show first 10 medications
    $stmt = $meds2_pdo->query("SELECT name, status, default_half_life FROM medlist ORDER BY name LIMIT 10");
    $medications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<h3>📋 Sample Medications:</h3>\n";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
    echo "<tr><th>Name</th><th>Status</th><th>Half-life</th></tr>\n";
    foreach ($medications as $med) {
        $halfLife = $med['default_half_life'] ?: 'N/A';
        echo "<tr><td>{$med['name']}</td><td>{$med['status']}</td><td>$halfLife</td></tr>\n";
    }
    echo "</table>\n";

    // Check med_prices table
    $stmt = $meds2_pdo->query("SHOW TABLES LIKE 'med_prices'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✅ med_prices table exists</p>\n";
        
        $stmt = $meds2_pdo->query("SELECT COUNT(*) as price_count FROM med_prices");
        $priceCount = $stmt->fetch(PDO::FETCH_ASSOC)['price_count'];
        echo "<p>💰 Total price records: <strong>$priceCount</strong></p>\n";
    } else {
        echo "<p style='color: orange;'>⚠️ med_prices table not found</p>\n";
    }

    // Test the exact query used in the import
    echo "<h3>🔍 Testing Import Query:</h3>\n";
    $stmt = $meds2_pdo->prepare("
        SELECT
            ml.name,
            ml.default_half_life,
            mp.dose_amount,
            mp.price_per_dose,
            mp.custom_price,
            mp.dollar_dose_price
        FROM medlist ml
        LEFT JOIN med_prices mp ON ml.id = mp.med_id
        WHERE ml.status = 'open'
        ORDER BY ml.name
        LIMIT 5
    ");
    $stmt->execute();
    $importSample = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
    echo "<tr><th>Name</th><th>Half-life</th><th>Dose Amount</th><th>Price per Dose</th><th>Custom Price</th></tr>\n";
    foreach ($importSample as $med) {
        $halfLife = $med['default_half_life'] ?: 'N/A';
        $doseAmount = $med['dose_amount'] ?: 'N/A';
        $pricePerDose = $med['price_per_dose'] ?: 'N/A';
        $customPrice = $med['custom_price'] ?: 'N/A';
        echo "<tr><td>{$med['name']}</td><td>$halfLife</td><td>$doseAmount</td><td>$pricePerDose</td><td>$customPrice</td></tr>\n";
    }
    echo "</table>\n";

} catch (Exception $e) {
    echo "<p style='color: red;'>❌ <strong>Database Error:</strong> " . $e->getMessage() . "</p>\n";
    
    // Try to provide helpful debugging info
    echo "<h3>🔧 Debugging Information:</h3>\n";
    echo "<ul>\n";
    echo "<li>Host: $meds2_host</li>\n";
    echo "<li>Database: $meds2_dbname</li>\n";
    echo "<li>Username: $meds2_username</li>\n";
    echo "</ul>\n";
    
    echo "<p><strong>Possible issues:</strong></p>\n";
    echo "<ul>\n";
    echo "<li>Database server is not running</li>\n";
    echo "<li>Database name 'mcgkxyz_meds2' doesn't exist</li>\n";
    echo "<li>Credentials are incorrect</li>\n";
    echo "<li>Database server is not accessible</li>\n";
    echo "</ul>\n";
}
?>

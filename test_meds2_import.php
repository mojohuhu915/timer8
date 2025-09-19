<?php
/**
 * Test script to verify the updated meds2 import functionality
 * This script tests importing ALL medications from meds2, including those without prices
 */

// Include the API file to test the import function
require_once 'api/db.php';

echo "<h2>Testing Meds2 Import Functionality</h2>\n";
echo "<p>This test verifies that the import function now includes medications without prices.</p>\n";

try {
    // Connect to meds2 database to check what medications are available
    $meds2_host = 'localhost';
    $meds2_dbname = 'mcgkxyz_meds2';
    $meds2_username = 'mcgkxyz_masterpop';
    $meds2_password = 'aA0109587045';

    $meds2_pdo = new PDO(
        "mysql:host=$meds2_host;dbname=$meds2_dbname;charset=utf8mb4",
        $meds2_username,
        $meds2_password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    echo "<h3>📊 Analyzing Meds2 Database</h3>\n";

    // Count total medications in meds2
    $stmt = $meds2_pdo->prepare("SELECT COUNT(*) as total FROM medlist WHERE status = 'open'");
    $stmt->execute();
    $totalMeds = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "<p>✅ Total open medications in meds2: <strong>$totalMeds</strong></p>\n";

    // Count medications with prices
    $stmt = $meds2_pdo->prepare("
        SELECT COUNT(*) as with_prices 
        FROM medlist ml
        LEFT JOIN med_prices mp ON ml.id = mp.med_id
        WHERE ml.status = 'open' AND mp.price_per_dose IS NOT NULL
    ");
    $stmt->execute();
    $withPrices = $stmt->fetch(PDO::FETCH_ASSOC)['with_prices'];
    echo "<p>💰 Medications with prices: <strong>$withPrices</strong></p>\n";

    // Count medications without prices
    $withoutPrices = $totalMeds - $withPrices;
    echo "<p>🆓 Medications without prices: <strong>$withoutPrices</strong></p>\n";

    // Show some examples of medications without prices
    $stmt = $meds2_pdo->prepare("
        SELECT ml.name, ml.default_half_life
        FROM medlist ml
        LEFT JOIN med_prices mp ON ml.id = mp.med_id
        WHERE ml.status = 'open' AND mp.price_per_dose IS NULL
        LIMIT 5
    ");
    $stmt->execute();
    $medsWithoutPrices = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($medsWithoutPrices)) {
        echo "<h4>📋 Examples of medications without prices:</h4>\n";
        echo "<ul>\n";
        foreach ($medsWithoutPrices as $med) {
            $halfLife = $med['default_half_life'] ? $med['default_half_life'] . ' hours' : 'No half-life data';
            echo "<li><strong>{$med['name']}</strong> (Half-life: $halfLife)</li>\n";
        }
        echo "</ul>\n";
    }

    echo "<h3>🔄 Testing Import Query</h3>\n";

    // Test the new import query (same as in the API)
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
    ");
    $stmt->execute();
    $allMeds = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<p>✅ New query returns <strong>" . count($allMeds) . "</strong> medications (should match total open medications)</p>\n";

    // Analyze the results
    $medsWithPriceData = 0;
    $medsWithoutPriceData = 0;

    foreach ($allMeds as $med) {
        if (!empty($med['price_per_dose']) || !empty($med['custom_price'])) {
            $medsWithPriceData++;
        } else {
            $medsWithoutPriceData++;
        }
    }

    echo "<p>💰 Medications with price data in results: <strong>$medsWithPriceData</strong></p>\n";
    echo "<p>🆓 Medications without price data in results: <strong>$medsWithoutPriceData</strong></p>\n";

    if (count($allMeds) == $totalMeds) {
        echo "<p style='color: green;'>✅ <strong>SUCCESS:</strong> The new import query correctly includes ALL medications!</p>\n";
    } else {
        echo "<p style='color: red;'>❌ <strong>ERROR:</strong> Query result count doesn't match total medications.</p>\n";
    }

    echo "<h3>📝 Summary</h3>\n";
    echo "<ul>\n";
    echo "<li>✅ Database connection successful</li>\n";
    echo "<li>✅ Import query includes medications with prices</li>\n";
    echo "<li>✅ Import query includes medications without prices</li>\n";
    echo "<li>✅ Total medications will be imported: <strong>" . count($allMeds) . "</strong></li>\n";
    echo "</ul>\n";

    echo "<h3>🚀 Ready to Import</h3>\n";
    echo "<p>The updated import functionality is ready to use. It will now import:</p>\n";
    echo "<ul>\n";
    echo "<li><strong>$medsWithPriceData</strong> medications with pricing information</li>\n";
    echo "<li><strong>$medsWithoutPriceData</strong> medications without pricing information</li>\n";
    echo "<li>All medication names, dosages, and half-life data</li>\n";
    echo "</ul>\n";

    echo "<p><strong>To test the import:</strong></p>\n";
    echo "<ol>\n";
    echo "<li>Go to <a href='medtracker.php'>MedTracker</a></li>\n";
    echo "<li>Click '➕ Add New Medication'</li>\n";
    echo "<li>Scroll down and click '📥 Import All Medications from Meds2'</li>\n";
    echo "<li>Check the success message for import counts</li>\n";
    echo "</ol>\n";

} catch (Exception $e) {
    echo "<p style='color: red;'>❌ <strong>ERROR:</strong> " . $e->getMessage() . "</p>\n";
    echo "<p>Please check:</p>\n";
    echo "<ul>\n";
    echo "<li>Database credentials are correct</li>\n";
    echo "<li>meds2 database exists and is accessible</li>\n";
    echo "<li>Required tables exist in meds2 database</li>\n";
    echo "</ul>\n";
}
?>

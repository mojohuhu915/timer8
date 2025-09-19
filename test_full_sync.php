<?php
/**
 * Test the updated sync process to include all medications
 */

echo "<h2>Testing Full Sync Process (Open + Lock Status)</h2>\n";

// Connect to meds2 database
try {
    $meds2_pdo = new PDO(
        "mysql:host=localhost;dbname=mcgkxyz_meds2;charset=utf8mb4",
        "mcgkxyz_masterpop",
        "aA0109587045",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "<p>✅ Connected to meds2 database</p>\n";
} catch (Exception $e) {
    echo "<p>❌ Failed to connect to meds2: " . $e->getMessage() . "</p>\n";
    exit;
}

echo "<h3>🔍 Testing the updated query</h3>\n";

// Test the new query that includes both 'open' and 'lock' status
$stmt = $meds2_pdo->prepare("
    SELECT
        ml.name,
        ml.status,
        ml.default_half_life,
        mp.dose_amount,
        mp.price_per_dose,
        mp.custom_price,
        mp.dollar_dose_price
    FROM medlist ml
    LEFT JOIN med_prices mp ON ml.id = mp.med_id
    WHERE ml.status IN ('open', 'lock')
    ORDER BY ml.name
");
$stmt->execute();
$all_meds = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<p>✅ Found " . count($all_meds) . " medications (open + lock status)</p>\n";

// Count medications by status
$open_count = 0;
$lock_count = 0;
$with_prices = 0;
$with_dollar_prices = 0;

foreach ($all_meds as $med) {
    if ($med['status'] === 'open') $open_count++;
    if ($med['status'] === 'lock') $lock_count++;
    if (!empty($med['price_per_dose'])) $with_prices++;
    if (!empty($med['dollar_dose_price'])) $with_dollar_prices++;
}

echo "<p>📊 Statistics:</p>\n";
echo "<ul>\n";
echo "<li>Open status: {$open_count}</li>\n";
echo "<li>Lock status: {$lock_count}</li>\n";
echo "<li>With EGP prices: {$with_prices}</li>\n";
echo "<li>With USD prices (dollar_dose_price): {$with_dollar_prices}</li>\n";
echo "</ul>\n";

echo "<h3>🔍 Sample medications that will be synced</h3>\n";

// Show first 10 medications with their price info
echo "<table border='1' style='border-collapse: collapse; margin: 10px 0; width: 100%;'>\n";
echo "<tr><th>Name</th><th>Status</th><th>EGP Price</th><th>USD Price</th><th>Will Use</th></tr>\n";

$count = 0;
foreach ($all_meds as $med) {
    if ($count >= 10) break;
    
    $selected_price = null;
    $price_source = '';
    
    // Apply the same logic as the API
    if (!empty($med['dollar_dose_price'])) {
        $selected_price = $med['dollar_dose_price'];
        $price_source = 'dollar_dose_price';
    } elseif (!empty($med['custom_price'])) {
        $selected_price = $med['custom_price'];
        $price_source = 'custom_price';
    } elseif (!empty($med['price_per_dose'])) {
        $selected_price = $med['price_per_dose'];
        $price_source = 'price_per_dose';
    } else {
        $selected_price = 'No price';
        $price_source = 'none';
    }
    
    echo "<tr>\n";
    echo "<td>{$med['name']}</td>\n";
    echo "<td>{$med['status']}</td>\n";
    echo "<td>{$med['price_per_dose']}</td>\n";
    echo "<td>{$med['dollar_dose_price']}</td>\n";
    echo "<td><strong>\${$selected_price}</strong> ({$price_source})</td>\n";
    echo "</tr>\n";
    
    $count++;
}

echo "</table>\n";

echo "<h3>🎯 Key Improvements</h3>\n";
echo "<ul>\n";
echo "<li>✅ Now includes medications with 'lock' status (like Wellinta SR 150mg)</li>\n";
echo "<li>✅ Prioritizes dollar_dose_price (USD) over EGP prices</li>\n";
echo "<li>✅ Will sync {$with_dollar_prices} medications with proper USD pricing</li>\n";
echo "<li>✅ Total medications to sync: " . count($all_meds) . " (was only {$open_count} before)</li>\n";
echo "</ul>\n";

echo "<h3>🚀 Next Steps</h3>\n";
echo "<p>1. Go to MedTracker and click the '🔄 Sync Prices from Meds2' button</p>\n";
echo "<p>2. This will now sync ALL medications with their correct USD prices from meds2</p>\n";
echo "<p>3. All prices will match the dollar_dose_price field from meds2</p>\n";

?>

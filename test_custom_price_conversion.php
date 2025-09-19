<?php
/**
 * Test custom price conversion from EGP to USD
 */

echo "<h2>Testing Custom Price Conversion (EGP → USD)</h2>\n";

// Connect to databases
try {
    $meds2_pdo = new PDO(
        "mysql:host=localhost;dbname=mcgkxyz_meds2;charset=utf8mb4",
        "mcgkxyz_masterpop",
        "aA0109587045",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    $timer8_pdo = new PDO(
        "mysql:host=localhost;dbname=mcgkxyz_timer_app;charset=utf8mb4",
        "mcgkxyz_masterpop",
        "aA0109587045",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    echo "<p>✅ Connected to both databases</p>\n";
} catch (Exception $e) {
    echo "<p>❌ Database connection failed: " . $e->getMessage() . "</p>\n";
    exit;
}

// Get current exchange rate
$stmt = $timer8_pdo->query("SELECT USDEGP FROM user_progress WHERE id = 1");
$result = $stmt->fetch(PDO::FETCH_ASSOC);
$exchange_rate = $result ? $result['USDEGP'] : 50.59;

echo "<h3>📊 Current Exchange Rate</h3>\n";
echo "<p>USD/EGP Rate: <strong>{$exchange_rate}</strong></p>\n";

echo "<h3>🔍 Testing Price Conversion Logic</h3>\n";

// Find medications with different price types
$stmt = $meds2_pdo->prepare("
    SELECT
        ml.name,
        ml.status,
        mp.price_per_dose,
        mp.custom_price,
        mp.dollar_dose_price
    FROM medlist ml
    LEFT JOIN med_prices mp ON ml.id = mp.med_id
    WHERE ml.status IN ('open', 'lock')
    AND (mp.price_per_dose IS NOT NULL OR mp.custom_price IS NOT NULL OR mp.dollar_dose_price IS NOT NULL)
    ORDER BY 
        CASE 
            WHEN mp.dollar_dose_price IS NOT NULL THEN 1
            WHEN mp.custom_price IS NOT NULL THEN 2
            WHEN mp.price_per_dose IS NOT NULL THEN 3
            ELSE 4
        END,
        ml.name
    LIMIT 15
");
$stmt->execute();
$medications = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<table border='1' style='border-collapse: collapse; margin: 10px 0; width: 100%;'>\n";
echo "<tr><th>Medication</th><th>EGP Price</th><th>Custom Price (EGP)</th><th>USD Price</th><th>Final USD Price</th><th>Source</th></tr>\n";

foreach ($medications as $med) {
    $final_price = null;
    $source = '';
    
    // Apply the same logic as the updated API
    if (!empty($med['dollar_dose_price'])) {
        // Use dollar_dose_price directly (already in USD)
        $final_price = $med['dollar_dose_price'];
        $source = 'dollar_dose_price (direct)';
    } elseif (!empty($med['custom_price'])) {
        // Convert custom_price from EGP to USD
        $final_price = $med['custom_price'] / $exchange_rate;
        $source = 'custom_price (converted)';
    } elseif (!empty($med['price_per_dose'])) {
        // Convert price_per_dose from EGP to USD
        $final_price = $med['price_per_dose'] / $exchange_rate;
        $source = 'price_per_dose (converted)';
    }
    
    echo "<tr>\n";
    echo "<td>{$med['name']}</td>\n";
    echo "<td>" . ($med['price_per_dose'] ?: '-') . "</td>\n";
    echo "<td>" . ($med['custom_price'] ?: '-') . "</td>\n";
    echo "<td>" . ($med['dollar_dose_price'] ?: '-') . "</td>\n";
    echo "<td><strong>\$" . ($final_price ? number_format($final_price, 4) : 'No price') . "</strong></td>\n";
    echo "<td>{$source}</td>\n";
    echo "</tr>\n";
}

echo "</table>\n";

echo "<h3>🧮 Example Calculations</h3>\n";

// Show some example calculations
$examples = [
    ['name' => 'Example with custom_price', 'custom_price' => 10.50, 'dollar_dose_price' => null],
    ['name' => 'Example with price_per_dose', 'price_per_dose' => 5.25, 'custom_price' => null, 'dollar_dose_price' => null],
    ['name' => 'Example with dollar_dose_price', 'price_per_dose' => 15.75, 'custom_price' => 12.30, 'dollar_dose_price' => 0.25]
];

echo "<table border='1' style='border-collapse: collapse; margin: 10px 0; width: 100%;'>\n";
echo "<tr><th>Example</th><th>Calculation</th><th>Result</th></tr>\n";

foreach ($examples as $ex) {
    if (!empty($ex['dollar_dose_price'])) {
        $calc = "Use dollar_dose_price directly";
        $result = "\$" . number_format($ex['dollar_dose_price'], 4);
    } elseif (!empty($ex['custom_price'])) {
        $calc = "{$ex['custom_price']} EGP ÷ {$exchange_rate} = ";
        $result = "\$" . number_format($ex['custom_price'] / $exchange_rate, 4);
    } elseif (!empty($ex['price_per_dose'])) {
        $calc = "{$ex['price_per_dose']} EGP ÷ {$exchange_rate} = ";
        $result = "\$" . number_format($ex['price_per_dose'] / $exchange_rate, 4);
    }
    
    echo "<tr>\n";
    echo "<td>{$ex['name']}</td>\n";
    echo "<td>{$calc}</td>\n";
    echo "<td><strong>{$result}</strong></td>\n";
    echo "</tr>\n";
}

echo "</table>\n";

echo "<h3>✅ Updated Sync Logic</h3>\n";
echo "<ol>\n";
echo "<li><strong>Priority 1:</strong> dollar_dose_price (already in USD) - use directly</li>\n";
echo "<li><strong>Priority 2:</strong> custom_price (in EGP) - convert to USD by dividing by exchange rate</li>\n";
echo "<li><strong>Priority 3:</strong> price_per_dose (in EGP) - convert to USD by dividing by exchange rate</li>\n";
echo "</ol>\n";

echo "<h3>🚀 Ready to Sync!</h3>\n";
echo "<p>Now when you click '🔄 Sync Prices from Meds2', all prices will be properly converted to USD:</p>\n";
echo "<ul>\n";
echo "<li>✅ dollar_dose_price values used directly (already USD)</li>\n";
echo "<li>✅ custom_price values converted from EGP to USD</li>\n";
echo "<li>✅ price_per_dose values converted from EGP to USD</li>\n";
echo "<li>✅ All medications (open + lock status) included</li>\n";
echo "</ul>\n";

?>

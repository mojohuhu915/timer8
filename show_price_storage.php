<?php
/**
 * Show where prices are stored in both systems
 */

echo "<h2>💰 Price Storage in Both Systems</h2>\n";

// Connect to both databases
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

echo "<h3>🗄️ Meds2 System (Source)</h3>\n";
echo "<p><strong>Database:</strong> mcgkxyz_meds2</p>\n";
echo "<p><strong>Table:</strong> med_prices</p>\n";
echo "<p><strong>Price Fields:</strong></p>\n";
echo "<ul>\n";
echo "<li><code>price_per_dose</code> - EGP price per dose</li>\n";
echo "<li><code>custom_price</code> - Custom EGP price (if set)</li>\n";
echo "<li><code>dollar_dose_price</code> - USD price per dose (calculated)</li>\n";
echo "</ul>\n";

echo "<h3>🎯 MedTracker System (Destination)</h3>\n";
echo "<p><strong>Database:</strong> mcgkxyz_timer_app</p>\n";
echo "<p><strong>Table:</strong> medtracker_medications</p>\n";
echo "<p><strong>Price Field:</strong></p>\n";
echo "<ul>\n";
echo "<li><code>price_per_dose</code> - USD price per dose (final)</li>\n";
echo "</ul>\n";

echo "<h3>📋 Example: Adding New Medication in MedTracker</h3>\n";

echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 10px 0;'>\n";
echo "<h4>Step 1: User Input</h4>\n";
echo "<ul>\n";
echo "<li>Medication Name: <strong>Example Med 100mg</strong></li>\n";
echo "<li>Total Price (EGP): <strong>250.00</strong></li>\n";
echo "<li>Total Units: <strong>30</strong></li>\n";
echo "<li>Dosage Amount: <strong>100</strong></li>\n";
echo "</ul>\n";

echo "<h4>Step 2: MedTracker Calculation</h4>\n";
$example_price_egp = 250.00;
$example_units = 30;
$example_dosage = 100;
$exchange_rate = 50.59;

$total_price_usd = $example_price_egp / $exchange_rate;
$price_per_unit = $total_price_usd / $example_units;
$price_per_dose = $price_per_unit * $example_dosage;

echo "<p><code>Total Price USD = {$example_price_egp} ÷ {$exchange_rate} = \${$total_price_usd}</code></p>\n";
echo "<p><code>Price Per Unit = \${$total_price_usd} ÷ {$example_units} = \${$price_per_unit}</code></p>\n";
echo "<p><code>Price Per Dose = \${$price_per_unit} × {$example_dosage} = \${$price_per_dose}</code></p>\n";

echo "<h4>Step 3: Database Storage</h4>\n";
echo "<p>The calculated price <strong>\${$price_per_dose}</strong> is stored in:</p>\n";
echo "<p><code>medtracker_medications.price_per_dose = {$price_per_dose}</code></p>\n";
echo "</div>\n";

echo "<h3>🔄 Sync Process Flow</h3>\n";
echo "<ol>\n";
echo "<li><strong>Meds2 → MedTracker Sync:</strong>\n";
echo "   <ul>\n";
echo "   <li>Reads from <code>meds2.med_prices</code></li>\n";
echo "   <li>Prioritizes <code>dollar_dose_price</code> (USD)</li>\n";
echo "   <li>Converts <code>custom_price</code> or <code>price_per_dose</code> from EGP to USD if needed</li>\n";
echo "   <li>Updates <code>medtracker_medications.price_per_dose</code> with USD value</li>\n";
echo "   </ul>\n";
echo "</li>\n";
echo "<li><strong>New Medication in MedTracker:</strong>\n";
echo "   <ul>\n";
echo "   <li>User enters EGP pricing info</li>\n";
echo "   <li>MedTracker calculates USD price</li>\n";
echo "   <li>Stores USD price in <code>medtracker_medications.price_per_dose</code></li>\n";
echo "   </ul>\n";
echo "</li>\n";
echo "</ol>\n";

echo "<h3>📊 Current Price Storage Summary</h3>\n";

// Get count of medications with prices in both systems
$meds2_count = $meds2_pdo->query("SELECT COUNT(*) FROM med_prices WHERE dollar_dose_price IS NOT NULL AND dollar_dose_price > 0")->fetchColumn();
$medtracker_count = $timer8_pdo->query("SELECT COUNT(*) FROM medtracker_medications WHERE price_per_dose IS NOT NULL AND price_per_dose > 0")->fetchColumn();

echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>\n";
echo "<tr><th>System</th><th>Medications with Prices</th><th>Currency</th><th>Storage Location</th></tr>\n";
echo "<tr><td>Meds2</td><td>{$meds2_count}</td><td>USD</td><td>med_prices.dollar_dose_price</td></tr>\n";
echo "<tr><td>MedTracker</td><td>{$medtracker_count}</td><td>USD</td><td>medtracker_medications.price_per_dose</td></tr>\n";
echo "</table>\n";

echo "<h3>✅ Key Points</h3>\n";
echo "<ul>\n";
echo "<li>✅ <strong>All prices in MedTracker are stored in USD</strong></li>\n";
echo "<li>✅ <strong>New medications added in MedTracker</strong> → stored in <code>medtracker_medications.price_per_dose</code></li>\n";
echo "<li>✅ <strong>Synced medications from meds2</strong> → also stored in <code>medtracker_medications.price_per_dose</code></li>\n";
echo "<li>✅ <strong>Single source of truth</strong> → <code>medtracker_medications.price_per_dose</code> for all MedTracker operations</li>\n";
echo "</ul>\n";

?>

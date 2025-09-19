<?php
/**
 * Fix Wellinta price manually
 */

echo "<h2>Fixing Wellinta SR 150mg Price</h2>\n";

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

echo "<h3>🔍 Step 1: Get correct price from meds2</h3>\n";

// Get the correct price from meds2 (even though it's locked)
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
    WHERE ml.name = 'Wellinta SR 150mg'
");
$stmt->execute();
$med_data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$med_data) {
    echo "<p>❌ Wellinta SR 150mg not found in meds2</p>\n";
    exit;
}

echo "<p>✅ Found Wellinta data in meds2:</p>\n";
echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>\n";
foreach ($med_data as $key => $value) {
    echo "<tr><td>{$key}</td><td>{$value}</td></tr>\n";
}
echo "</table>\n";

// Get the correct USD price
$correct_usd_price = null;
if (!empty($med_data['dollar_dose_price'])) {
    $correct_usd_price = $med_data['dollar_dose_price'];
    echo "<p>✅ Correct USD price from dollar_dose_price: <strong>\${$correct_usd_price}</strong></p>\n";
} else {
    echo "<p>❌ No dollar_dose_price available</p>\n";
    exit;
}

echo "<h3>🔍 Step 2: Check current price in timer8</h3>\n";

$stmt = $timer8_pdo->prepare("SELECT id, price_per_dose FROM medtracker_medications WHERE name = ?");
$stmt->execute([$med_data['name']]);
$existing = $stmt->fetch();

if (!$existing) {
    echo "<p>❌ Wellinta SR 150mg not found in timer8</p>\n";
    exit;
}

echo "<p>✅ Found in timer8:</p>\n";
echo "<p>ID: {$existing['id']}</p>\n";
echo "<p>Current price: <strong>\${$existing['price_per_dose']}</strong></p>\n";

echo "<h3>🔧 Step 3: Fix the price</h3>\n";

if ($existing['price_per_dose'] == $correct_usd_price) {
    echo "<p>✅ Price is already correct!</p>\n";
} else {
    echo "<p>⚠️ Price needs to be updated from \${$existing['price_per_dose']} to \${$correct_usd_price}</p>\n";
    
    // Update the price
    $update_stmt = $timer8_pdo->prepare("
        UPDATE medtracker_medications
        SET price_per_dose = ?, updated_at = NOW()
        WHERE id = ?
    ");
    
    $result = $update_stmt->execute([$correct_usd_price, $existing['id']]);
    
    if ($result) {
        echo "<p>✅ Successfully updated price!</p>\n";
        
        // Verify the update
        $verify_stmt = $timer8_pdo->prepare("SELECT price_per_dose FROM medtracker_medications WHERE id = ?");
        $verify_stmt->execute([$existing['id']]);
        $updated_data = $verify_stmt->fetch();
        
        echo "<p>New price in timer8: <strong>\${$updated_data['price_per_dose']}</strong></p>\n";
        
        if ($updated_data['price_per_dose'] == $correct_usd_price) {
            echo "<p>🎉 <strong>SUCCESS!</strong> Wellinta SR 150mg price has been corrected!</p>\n";
        } else {
            echo "<p>❌ Update verification failed</p>\n";
        }
    } else {
        echo "<p>❌ Failed to update price</p>\n";
    }
}

echo "<h3>💡 Explanation</h3>\n";
echo "<p>The issue was that Wellinta SR 150mg has a status of 'lock' in meds2, so it wasn't being included in the automatic sync process.</p>\n";
echo "<p>The correct price is <strong>\${$correct_usd_price}</strong> which comes from the dollar_dose_price field in meds2.</p>\n";
echo "<p>This price represents: 9.70 EGP ÷ 50.59 (exchange rate) = 0.192 USD per dose.</p>\n";

echo "<h3>🔧 To prevent this in the future:</h3>\n";
echo "<p>1. Either change the status of Wellinta SR 150mg from 'lock' to 'open' in meds2</p>\n";
echo "<p>2. Or modify the sync process to include 'lock' status medications</p>\n";

?>

<?php
/**
 * Test sync for Wellinta specifically
 */

echo "<h2>Testing Wellinta Sync Process</h2>\n";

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

echo "<h3>🔍 Step 1: Find Wellinta in meds2</h3>\n";

// First, let's find all Wellinta medications
$stmt = $meds2_pdo->prepare("
    SELECT ml.name, ml.id, ml.status
    FROM medlist ml
    WHERE ml.name LIKE '%wellinta%' OR ml.name LIKE '%Wellinta%'
    ORDER BY ml.name
");
$stmt->execute();
$all_wellinta = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<p>All Wellinta medications found:</p>\n";
foreach ($all_wellinta as $med) {
    echo "<p>- {$med['name']} (ID: {$med['id']}, Status: {$med['status']})</p>\n";
}

// Get Wellinta data using the exact same query as the API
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
    WHERE ml.status = 'open' AND (ml.name LIKE '%wellinta%' OR ml.name LIKE '%Wellinta%') AND ml.name LIKE '%150mg%'
    ORDER BY ml.name
");
$stmt->execute();
$med_data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$med_data) {
    echo "<p>❌ Wellinta 150mg not found in meds2 with open status</p>\n";
    exit;
}

echo "<p>✅ Found Wellinta data:</p>\n";
echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>\n";
foreach ($med_data as $key => $value) {
    echo "<tr><td>{$key}</td><td>{$value}</td></tr>\n";
}
echo "</table>\n";

echo "<h3>🔍 Step 2: Process the data (same logic as API)</h3>\n";

// Handle medications with or without price data
$dosage_amount = $med_data['dose_amount'] ?: 1;
$price_per_dose = null;

// Prioritize dollar_dose_price (USD) over other price fields
if (!empty($med_data['dollar_dose_price'])) {
    $price_per_dose = $med_data['dollar_dose_price'];
    echo "<p>✅ Using <strong>dollar_dose_price</strong>: {$price_per_dose}</p>\n";
} elseif (!empty($med_data['custom_price'])) {
    $price_per_dose = $med_data['custom_price'];
    echo "<p>⚠️ Using <strong>custom_price</strong>: {$price_per_dose}</p>\n";
} elseif (!empty($med_data['price_per_dose'])) {
    $price_per_dose = $med_data['price_per_dose'];
    echo "<p>⚠️ Using <strong>price_per_dose</strong>: {$price_per_dose}</p>\n";
} else {
    echo "<p>❌ No price available</p>\n";
}

$half_life_hours = $med_data['default_half_life'];

echo "<p>Processed values:</p>\n";
echo "<ul>\n";
echo "<li>Dosage amount: {$dosage_amount}</li>\n";
echo "<li>Price per dose: {$price_per_dose}</li>\n";
echo "<li>Half life: {$half_life_hours}</li>\n";
echo "</ul>\n";

echo "<h3>🔍 Step 3: Check if medication exists in timer8</h3>\n";

$stmt = $timer8_pdo->prepare("SELECT id, price_per_dose FROM medtracker_medications WHERE name = ?");
$stmt->execute([$med_data['name']]);
$existing = $stmt->fetch();

if ($existing) {
    echo "<p>✅ Medication exists in timer8 (ID: {$existing['id']})</p>\n";
    echo "<p>Current price in timer8: {$existing['price_per_dose']}</p>\n";

    echo "<h3>🔍 Step 4: Update the medication</h3>\n";

    $update_stmt = $timer8_pdo->prepare("
        UPDATE medtracker_medications
        SET dosage_amount = ?, price_per_dose = ?, half_life_hours = ?, updated_at = NOW()
        WHERE id = ?
    ");

    $result = $update_stmt->execute([$dosage_amount, $price_per_dose, $half_life_hours, $existing['id']]);

    if ($result) {
        echo "<p>✅ Successfully updated medication</p>\n";

        // Verify the update
        $verify_stmt = $timer8_pdo->prepare("SELECT price_per_dose FROM medtracker_medications WHERE id = ?");
        $verify_stmt->execute([$existing['id']]);
        $updated_data = $verify_stmt->fetch();

        echo "<p>New price in timer8: {$updated_data['price_per_dose']}</p>\n";

        if ($updated_data['price_per_dose'] == $price_per_dose) {
            echo "<p>✅ Price correctly updated to match meds2 dollar_dose_price!</p>\n";
        } else {
            echo "<p>❌ Price update failed - values don't match</p>\n";
        }
    } else {
        echo "<p>❌ Failed to update medication</p>\n";
    }
} else {
    echo "<p>❌ Medication not found in timer8</p>\n";
}

echo "<h3>🎯 Summary</h3>\n";
echo "<p>The correct price for Wellinta SR 150mg should be: <strong>\${$price_per_dose}</strong></p>\n";
echo "<p>This comes from the <strong>dollar_dose_price</strong> field in meds2, which is already calculated in USD.</p>\n";

?>

<?php
/**
 * Debug script to check Wellinta price in both databases
 */

echo "<h2>Debugging Wellinta Price Issue</h2>\n";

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

// Connect to timer8 database
try {
    $timer8_pdo = new PDO(
        "mysql:host=localhost;dbname=mcgkxyz_timer_app;charset=utf8mb4",
        "mcgkxyz_masterpop",
        "aA0109587045",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "<p>✅ Connected to timer8 database</p>\n";
} catch (Exception $e) {
    echo "<p>❌ Failed to connect to timer8: " . $e->getMessage() . "</p>\n";
    exit;
}

echo "<h3>🔍 Checking Wellinta in meds2 database</h3>\n";

// Find Wellinta in meds2
$stmt = $meds2_pdo->prepare("SELECT * FROM medlist WHERE name LIKE '%wellinta%' OR name LIKE '%Wellinta%'");
$stmt->execute();
$wellinta_meds = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($wellinta_meds)) {
    echo "<p>❌ No Wellinta medications found in meds2</p>\n";
} else {
    foreach ($wellinta_meds as $med) {
        echo "<h4>Medication: {$med['name']} (ID: {$med['id']})</h4>\n";
        
        // Get price data
        $price_stmt = $meds2_pdo->prepare("SELECT * FROM med_prices WHERE med_id = ? ORDER BY update_date DESC LIMIT 1");
        $price_stmt->execute([$med['id']]);
        $price_data = $price_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($price_data) {
            echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>\n";
            echo "<tr><th>Field</th><th>Value</th></tr>\n";
            foreach ($price_data as $key => $value) {
                echo "<tr><td>{$key}</td><td>{$value}</td></tr>\n";
            }
            echo "</table>\n";
        } else {
            echo "<p>❌ No price data found for this medication</p>\n";
        }
    }
}

echo "<h3>🔍 Checking Wellinta in timer8 database</h3>\n";

// Find Wellinta in timer8
$stmt = $timer8_pdo->prepare("SELECT * FROM medtracker_medications WHERE name LIKE '%wellinta%' OR name LIKE '%Wellinta%'");
$stmt->execute();
$timer8_wellinta = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($timer8_wellinta)) {
    echo "<p>❌ No Wellinta medications found in timer8</p>\n";
} else {
    foreach ($timer8_wellinta as $med) {
        echo "<h4>Medication: {$med['name']} (ID: {$med['id']})</h4>\n";
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>\n";
        echo "<tr><th>Field</th><th>Value</th></tr>\n";
        foreach ($med as $key => $value) {
            echo "<tr><td>{$key}</td><td>{$value}</td></tr>\n";
        }
        echo "</table>\n";
    }
}

echo "<h3>🔍 Testing the import query</h3>\n";

// Test the exact query used in the import function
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
    WHERE ml.status = 'open' AND (ml.name LIKE '%wellinta%' OR ml.name LIKE '%Wellinta%')
    ORDER BY ml.name
");
$stmt->execute();
$import_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($import_data)) {
    echo "<p>❌ No Wellinta found in import query</p>\n";
} else {
    foreach ($import_data as $data) {
        echo "<h4>Import Data for: {$data['name']}</h4>\n";
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>\n";
        echo "<tr><th>Field</th><th>Value</th></tr>\n";
        foreach ($data as $key => $value) {
            echo "<tr><td>{$key}</td><td>{$value}</td></tr>\n";
        }
        echo "</table>\n";
        
        // Show what price would be selected
        $selected_price = null;
        if (!empty($data['dollar_dose_price'])) {
            $selected_price = $data['dollar_dose_price'];
            echo "<p>✅ Would use <strong>dollar_dose_price</strong>: {$selected_price}</p>\n";
        } elseif (!empty($data['custom_price'])) {
            $selected_price = $data['custom_price'];
            echo "<p>⚠️ Would use <strong>custom_price</strong>: {$selected_price}</p>\n";
        } elseif (!empty($data['price_per_dose'])) {
            $selected_price = $data['price_per_dose'];
            echo "<p>⚠️ Would use <strong>price_per_dose</strong>: {$selected_price}</p>\n";
        } else {
            echo "<p>❌ No price available</p>\n";
        }
    }
}

echo "<h3>🔍 Checking exchange rate</h3>\n";

// Check current exchange rate
$stmt = $timer8_pdo->query("SELECT USDEGP FROM user_progress WHERE id = 1");
$result = $stmt->fetch(PDO::FETCH_ASSOC);
if ($result) {
    echo "<p>Current USD/EGP rate: {$result['USDEGP']}</p>\n";
    
    // Calculate what the USD price should be
    if (!empty($import_data)) {
        foreach ($import_data as $data) {
            if (!empty($data['price_per_dose'])) {
                $egp_price = $data['price_per_dose'];
                $calculated_usd = $egp_price / $result['USDEGP'];
                echo "<p>EGP price {$egp_price} ÷ {$result['USDEGP']} = <strong>${calculated_usd}</strong></p>\n";
            }
        }
    }
} else {
    echo "<p>❌ No exchange rate found</p>\n";
}

?>

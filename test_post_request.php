<?php
/**
 * Test POST request to medtracker API
 */

echo "<h1>Test POST Request to MedTracker API</h1>";

// Simulate the exact POST request that JavaScript is making
$postData = [
    'action' => 'take_multiple_medications',
    'medication_ids' => json_encode([1]), // Assuming medication ID 1 exists
    'taken_at' => date('Y-m-d H:i:s')
];

echo "<h2>Simulating POST Request</h2>";
echo "<strong>POST Data:</strong><br>";
echo "<pre>" . print_r($postData, true) . "</pre>";

// Make the request using cURL
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'api/medtracker_api.php');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/x-www-form-urlencoded'
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo "<h2>Response</h2>";
echo "<strong>HTTP Code:</strong> $httpCode<br>";
if ($error) {
    echo "<strong>cURL Error:</strong> $error<br>";
}
echo "<strong>Response Body:</strong><br>";
echo "<pre>" . htmlspecialchars($response) . "</pre>";

// Test with FormData simulation
echo "<h2>Testing with FormData Simulation</h2>";

// Create a temporary file to simulate FormData
$boundary = '----WebKitFormBoundary' . uniqid();
$formData = '';

foreach ($postData as $key => $value) {
    $formData .= "--$boundary\r\n";
    $formData .= "Content-Disposition: form-data; name=\"$key\"\r\n\r\n";
    $formData .= "$value\r\n";
}
$formData .= "--$boundary--\r\n";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'api/medtracker_api.php');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $formData);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: multipart/form-data; boundary=$boundary"
]);

$response2 = curl_exec($ch);
$httpCode2 = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error2 = curl_error($ch);
curl_close($ch);

echo "<strong>HTTP Code (FormData):</strong> $httpCode2<br>";
if ($error2) {
    echo "<strong>cURL Error (FormData):</strong> $error2<br>";
}
echo "<strong>Response Body (FormData):</strong><br>";
echo "<pre>" . htmlspecialchars($response2) . "</pre>";

// Check if medications exist
echo "<h2>Available Medications</h2>";
try {
    require_once 'api/db.php';
    $stmt = $pdo->query("SELECT id, name FROM medtracker_medications LIMIT 5");
    $medications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($medications)) {
        echo "No medications found in database.<br>";
    } else {
        echo "<strong>Available medications:</strong><br>";
        foreach ($medications as $med) {
            echo "ID: {$med['id']}, Name: {$med['name']}<br>";
        }
    }
} catch (Exception $e) {
    echo "Error checking medications: " . $e->getMessage() . "<br>";
}
?>

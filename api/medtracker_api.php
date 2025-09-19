<?php
/**
 * MedTracker API - Handles all medication tracking operations
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once 'db.php';
require_once '../timezone_config.php';

try {
    $action = $_GET['action'] ?? $_POST['action'] ?? '';

    switch ($action) {
        case 'get_medications':
            getMedications();
            break;

        case 'add_medication':
            addMedication();
            break;

        case 'take_medication':
            takeMedication();
            break;

        case 'take_multiple_medications':
            takeMultipleMedications();
            break;

        case 'get_daily_records':
            getDailyRecords();
            break;

        case 'get_medication_history':
            getMedicationHistory();
            break;

        case 'import_meds2_prices':
            importMeds2Prices();
            break;

        case 'toggle_medication_visibility':
            toggleMedicationVisibility();
            break;

        case 'fetch_ingredient':
            fetchIngredient();
            break;

        case 'fetch_half_life':
            fetchHalfLife();
            break;

        case 'get_exchange_rate':
            getExchangeRate();
            break;

        case 'update_all_prices':
            updateAllMedicationPrices();
            break;

        case 'update_medication_prices':
            updateMedicationPrices();
            break;

        case 'update_individual_medication_price':
            updateIndividualMedicationPrice();
            break;

        case 'update_medication_price':
            updateMedicationPrice();
            break;

        default:
            throw new Exception('Invalid action specified');
    }

} catch (Exception $e) {
    error_log("MedTracker API Error: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
    error_log("Request data: " . print_r($_REQUEST, true));
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'debug_info' => [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'action' => $_GET['action'] ?? $_POST['action'] ?? 'unknown'
        ]
    ]);
}

function getMedications() {
    global $pdo;

    $include_hidden = $_GET['include_hidden'] ?? false;
    $visibility_filter = $include_hidden ? '' : 'WHERE m.is_visible = 1';

    $stmt = $pdo->prepare("
        SELECT m.*,
               COUNT(tl.id) as times_taken,
               MAX(tl.taken_at) as last_taken
        FROM medtracker_medications m
        LEFT JOIN medtracker_taken_logs tl ON m.id = tl.medication_id
        $visibility_filter
        GROUP BY m.id
        ORDER BY m.is_visible DESC, m.name ASC
    ");
    $stmt->execute();
    $medications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'medications' => $medications
    ]);
}

function addMedication() {
    global $pdo;

    $name = trim($_POST['name'] ?? '');
    $ingredient = trim($_POST['ingredient'] ?? '');
    $dosage_amount = floatval($_POST['dosage_amount'] ?? 0);
    $dosage_unit = trim($_POST['dosage_unit'] ?? 'mg');
    $total_price_egp = !empty($_POST['total_price_egp']) ? floatval($_POST['total_price_egp']) : null;
    $total_units_in_package = !empty($_POST['total_units_in_package']) ? intval($_POST['total_units_in_package']) : null;
    $half_life_hours = !empty($_POST['half_life_hours']) ? floatval($_POST['half_life_hours']) : null;

    if (empty($name) || $dosage_amount <= 0) {
        throw new Exception('Medication name and dosage amount are required');
    }

    // Check if medication already exists
    $stmt = $pdo->prepare("SELECT id FROM medtracker_medications WHERE name = ?");
    $stmt->execute([$name]);
    if ($stmt->fetch()) {
        throw new Exception('Medication with this name already exists');
    }

    // Calculate price per dose if total price is provided
    $price_per_dose = null;
    $exchange_rate_used = null;

    if ($total_price_egp !== null && $total_units_in_package !== null && $total_units_in_package > 0 && $dosage_amount > 0) {
        // Get current exchange rate
        $exchange_rate = getCurrentExchangeRate();
        $exchange_rate_used = $exchange_rate;

        // Convert EGP to USD (no difficulty adjustment for medication prices)
        $total_price_usd = $total_price_egp / $exchange_rate;

        // Calculate price per actual dosage amount, not per unit
        $price_per_unit = $total_price_usd / $total_units_in_package;
        $price_per_dose = $price_per_unit * $dosage_amount;
    }

    $stmt = $pdo->prepare("
        INSERT INTO medtracker_medications
        (name, ingredient, dosage_amount, dosage_unit, price_per_dose, half_life_hours,
         total_price_egp, total_units_in_package, exchange_rate_used, is_visible)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
    ");

    $stmt->execute([
        $name, $ingredient, $dosage_amount, $dosage_unit,
        $price_per_dose, $half_life_hours, $total_price_egp,
        $total_units_in_package, $exchange_rate_used
    ]);

    $medication_id = $pdo->lastInsertId();

    // Add price history entry if price was calculated
    if ($price_per_dose !== null) {
        $stmt = $pdo->prepare("
            INSERT INTO medtracker_price_history
            (medication_id, price_per_dose, effective_date)
            VALUES (?, ?, NOW())
        ");
        $stmt->execute([$medication_id, $price_per_dose]);
    }

    echo json_encode([
        'success' => true,
        'medication_id' => $medication_id,
        'price_per_dose' => $price_per_dose,
        'exchange_rate_used' => $exchange_rate_used,
        'message' => 'Medication added successfully'
    ]);
}

function takeMedication() {
    global $pdo;

    $medication_id = intval($_POST['medication_id'] ?? 0);
    $taken_at = $_POST['taken_at'] ?? date('Y-m-d H:i:s');
    $notes = trim($_POST['notes'] ?? '');

    if ($medication_id <= 0) {
        throw new Exception('Valid medication ID is required');
    }

    // Get medication details
    $stmt = $pdo->prepare("SELECT * FROM medtracker_medications WHERE id = ?");
    $stmt->execute([$medication_id]);
    $medication = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$medication) {
        throw new Exception('Medication not found');
    }

    // Start transaction
    $pdo->beginTransaction();

    try {
        // Insert taken log
        $stmt = $pdo->prepare("
            INSERT INTO medtracker_taken_logs
            (medication_id, taken_at, dosage_amount, dosage_unit, price_paid, notes)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $medication_id,
            $taken_at,
            $medication['dosage_amount'],
            $medication['dosage_unit'],
            $medication['price_per_dose'],
            $notes
        ]);

        $log_id = $pdo->lastInsertId();

        // If medication has a cost, record it in purchase_logs and send to hub
        $response_data = [
            'success' => true,
            'log_id' => $log_id,
            'message' => 'Medication taken recorded successfully'
        ];

        if ($medication['price_per_dose'] > 0) {
            // Insert into purchase_logs table for timer8 internal tracking
            // Check if purchase_logs table has source_type column
            $columns_check = $pdo->query("SHOW COLUMNS FROM purchase_logs LIKE 'source_type'");
            $has_source_type = $columns_check->rowCount() > 0;

            if ($has_source_type) {
                $stmt = $pdo->prepare("
                    INSERT INTO purchase_logs
                    (item_id, item_name_snapshot, price_paid, purchase_time, source_type)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $medication_id,
                    $medication['name'],
                    $medication['price_per_dose'],
                    $taken_at,
                    'medtracker'
                ]);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO purchase_logs
                    (item_id, item_name_snapshot, price_paid, purchase_time)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([
                    $medication_id,
                    $medication['name'],
                    $medication['price_per_dose'],
                    $taken_at
                ]);
            }

            $purchase_log_id = $pdo->lastInsertId();
            $response_data['purchase_log_id'] = $purchase_log_id;

            // Send to financial hub
            $hub_result = sendToFinancialHub($medication, $taken_at, $log_id);
            $response_data['hub_integration'] = $hub_result;
        }

        // Update daily summary
        updateDailySummary(date('Y-m-d', strtotime($taken_at)));

        // Commit transaction
        $pdo->commit();

        echo json_encode($response_data);

    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function takeMultipleMedications() {
    global $pdo;

    $medication_ids_raw = $_POST['medication_ids'] ?? [];
    $taken_at = $_POST['taken_at'] ?? date('Y-m-d H:i:s');
    $notes = trim($_POST['notes'] ?? '');

    // Handle JSON string from FormData
    if (is_string($medication_ids_raw)) {
        $medication_ids = json_decode($medication_ids_raw, true);
    } else {
        $medication_ids = $medication_ids_raw;
    }

    if (empty($medication_ids) || !is_array($medication_ids)) {
        throw new Exception('At least one medication must be selected');
    }

    $pdo->beginTransaction();

    try {
        $log_ids = [];
        $hub_results = [];
        $total_cost = 0;

        foreach ($medication_ids as $medication_id) {
            $medication_id = intval($medication_id);

            // Get medication details
            $stmt = $pdo->prepare("SELECT * FROM medtracker_medications WHERE id = ?");
            $stmt->execute([$medication_id]);
            $medication = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$medication) {
                throw new Exception("Medication with ID $medication_id not found");
            }

            // Insert taken log
            $stmt = $pdo->prepare("
                INSERT INTO medtracker_taken_logs
                (medication_id, taken_at, dosage_amount, dosage_unit, price_paid, notes)
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $medication_id,
                $taken_at,
                $medication['dosage_amount'],
                $medication['dosage_unit'],
                $medication['price_per_dose'],
                $notes
            ]);

            $log_id = $pdo->lastInsertId();
            $log_ids[] = $log_id;

            // If medication has a cost, send to hub for financial tracking
            if ($medication['price_per_dose'] > 0) {
                $total_cost += $medication['price_per_dose'];

                // Send to financial hub for cost tracking
                // The hub will handle the financial record keeping
                $hub_result = sendToFinancialHub($medication, $taken_at, $log_id);
                $hub_results[] = $hub_result;
            }
        }

        // Update daily summary
        updateDailySummary(date('Y-m-d', strtotime($taken_at)));

        $pdo->commit();

        $response_data = [
            'success' => true,
            'log_ids' => $log_ids,
            'message' => count($medication_ids) . ' medications taken recorded successfully',
            'total_cost' => $total_cost
        ];

        if (!empty($hub_results)) {
            $response_data['hub_integration'] = $hub_results;
        }

        echo json_encode($response_data);

    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function updateDailySummary($date) {
    global $pdo;

    // Calculate daily totals
    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) as total_medications_taken,
            COALESCE(SUM(price_paid), 0) as total_cost,
            JSON_ARRAYAGG(
                JSON_OBJECT(
                    'medication_id', tl.medication_id,
                    'name', m.name,
                    'taken_at', tl.taken_at,
                    'dosage_amount', tl.dosage_amount,
                    'dosage_unit', tl.dosage_unit,
                    'price_paid', tl.price_paid
                )
            ) as medications_list
        FROM medtracker_taken_logs tl
        JOIN medtracker_medications m ON tl.medication_id = m.id
        WHERE DATE(tl.taken_at) = ?
        ORDER BY tl.taken_at DESC
    ");
    $stmt->execute([$date]);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);

    // Insert or update daily summary
    $stmt = $pdo->prepare("
        INSERT INTO medtracker_daily_summary
        (summary_date, total_medications_taken, total_cost, medications_list)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
        total_medications_taken = VALUES(total_medications_taken),
        total_cost = VALUES(total_cost),
        medications_list = VALUES(medications_list),
        updated_at = CURRENT_TIMESTAMP
    ");

    $stmt->execute([
        $date,
        $summary['total_medications_taken'],
        $summary['total_cost'],
        $summary['medications_list']
    ]);
}

function getDailyRecords() {
    global $pdo;

    $page = intval($_GET['page'] ?? 1);

    if ($page === 1) {
        // Page 1: Show only today's records
        $today = date('Y-m-d');
        $stmt = $pdo->prepare("
            SELECT * FROM medtracker_daily_summary
            WHERE summary_date = ?
            ORDER BY summary_date DESC
        ");
        $stmt->execute([$today]);
        $daily_records = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Calculate total pages: 1 for today + remaining days in groups of 5
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM medtracker_daily_summary WHERE summary_date < ?");
        $stmt->execute([$today]);
        $remaining_days = $stmt->fetchColumn();
        $total_pages = 1 + ceil($remaining_days / 5);

    } else {
        // Page 2+: Show 5 days per page, excluding today
        $limit = 5;
        $offset = ($page - 2) * $limit; // Adjust offset since page 1 is special

        $today = date('Y-m-d');

        // Get total count for pagination (excluding today)
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM medtracker_daily_summary WHERE summary_date < ?");
        $stmt->execute([$today]);
        $remaining_days = $stmt->fetchColumn();
        $total_pages = 1 + ceil($remaining_days / 5);

        // Get daily records with pagination (excluding today)
        $stmt = $pdo->prepare("
            SELECT * FROM medtracker_daily_summary
            WHERE summary_date < ?
            ORDER BY summary_date DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$today, $limit, $offset]);
        $daily_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Decode JSON medications_list for each record and sort by latest taken
    foreach ($daily_records as &$record) {
        if ($record['medications_list']) {
            $record['medications_list'] = json_decode($record['medications_list'], true);
            // Sort medications within each day by latest taken first
            if (is_array($record['medications_list'])) {
                usort($record['medications_list'], function($a, $b) {
                    return strtotime($b['taken_at']) - strtotime($a['taken_at']);
                });
            }
        }
    }

    // Calculate total days for pagination info
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM medtracker_daily_summary");
    $stmt->execute();
    $total_days = $stmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'daily_records' => $daily_records,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $total_pages,
            'total_days' => $total_days,
            'has_next' => $page < $total_pages,
            'has_prev' => $page > 1,
            'is_today_page' => $page === 1
        ]
    ]);
}

function getMedicationHistory() {
    global $pdo;

    $medication_id = intval($_GET['medication_id'] ?? 0);
    $days = intval($_GET['days'] ?? 30);

    if ($medication_id <= 0) {
        throw new Exception('Valid medication ID is required');
    }

    $stmt = $pdo->prepare("
        SELECT tl.*, m.name as medication_name
        FROM medtracker_taken_logs tl
        JOIN medtracker_medications m ON tl.medication_id = m.id
        WHERE tl.medication_id = ?
        AND tl.taken_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
        ORDER BY tl.taken_at DESC
    ");
    $stmt->execute([$medication_id, $days]);
    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'history' => $history
    ]);
}

function importMeds2Prices() {
    global $pdo;

    try {
        // Connect to meds2 database to get all medications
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

        // Get ALL medications from meds2, including those with 'lock' status and without prices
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
            WHERE ml.status IN ('open', 'lock')
            ORDER BY ml.name
        ");
        $stmt->execute();
        $meds2_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $imported_count = 0;
        $updated_count = 0;

        foreach ($meds2_data as $med_data) {
            // Check if medication already exists in medtracker
            $stmt = $pdo->prepare("SELECT id FROM medtracker_medications WHERE name = ?");
            $stmt->execute([$med_data['name']]);
            $existing = $stmt->fetch();

            // Handle medications with or without price data
            $dosage_amount = $med_data['dose_amount'] ?: 1;
            $price_per_dose = null;

            // Prioritize dollar_dose_price (USD) over other price fields
            if (!empty($med_data['dollar_dose_price'])) {
                // Use dollar_dose_price directly (already in USD)
                $price_per_dose = $med_data['dollar_dose_price'];
            } elseif (!empty($med_data['custom_price'])) {
                // Convert custom_price from EGP to USD
                $exchange_rate = getCurrentExchangeRate();
                $price_per_dose = $med_data['custom_price'] / $exchange_rate;
            } elseif (!empty($med_data['price_per_dose'])) {
                // Convert price_per_dose from EGP to USD
                $exchange_rate = getCurrentExchangeRate();
                $price_per_dose = $med_data['price_per_dose'] / $exchange_rate;
            }

            $half_life_hours = $med_data['default_half_life'];

            if ($existing) {
                // Update existing medication
                $stmt = $pdo->prepare("
                    UPDATE medtracker_medications
                    SET dosage_amount = ?, price_per_dose = ?, half_life_hours = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$dosage_amount, $price_per_dose, $half_life_hours, $existing['id']]);
                $updated_count++;
            } else {
                // Insert new medication
                $stmt = $pdo->prepare("
                    INSERT INTO medtracker_medications
                    (name, dosage_amount, dosage_unit, price_per_dose, half_life_hours)
                    VALUES (?, ?, 'mg', ?, ?)
                ");
                $stmt->execute([$med_data['name'], $dosage_amount, $price_per_dose, $half_life_hours]);
                $imported_count++;
            }
        }

        echo json_encode([
            'success' => true,
            'imported_count' => $imported_count,
            'updated_count' => $updated_count,
            'message' => "Successfully imported $imported_count new medications and updated $updated_count existing ones from meds2 (including open and locked medications with their USD prices)"
        ]);

    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'error' => 'Failed to import from meds2: ' . $e->getMessage()
        ]);
    }
}

function getCurrentExchangeRate() {
    global $pdo;

    try {
        $stmt = $pdo->query("SELECT USDEGP FROM user_progress WHERE id = 1");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result) {
            return (float)$result['USDEGP'];
        } else {
            return 50.7; // Default rate
        }
    } catch (Exception $e) {
        return 50.7; // Default rate on error
    }
}

function getCurrentDifficultyMultiplier() {
    global $pdo;

    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'difficulty_multiplier'");
        $stmt->execute();
        $difficulty_value = $stmt->fetchColumn();

        if ($difficulty_value !== false && is_numeric($difficulty_value) && $difficulty_value > 0) {
            return (float)$difficulty_value;
        } else {
            return 1.0; // Default multiplier
        }
    } catch (Exception $e) {
        return 1.0; // Default multiplier on error
    }
}

function getExchangeRate() {
    $rate = getCurrentExchangeRate();

    echo json_encode([
        'success' => true,
        'rate' => $rate
    ]);
}

function toggleMedicationVisibility() {
    global $pdo;

    $medication_id = intval($_POST['medication_id'] ?? 0);
    $is_visible = intval($_POST['is_visible'] ?? 1);

    if ($medication_id <= 0) {
        throw new Exception('Valid medication ID is required');
    }

    $stmt = $pdo->prepare("UPDATE medtracker_medications SET is_visible = ? WHERE id = ?");
    $stmt->execute([$is_visible, $medication_id]);

    if ($stmt->rowCount() > 0) {
        $status = $is_visible ? 'shown' : 'hidden';
        echo json_encode([
            'success' => true,
            'message' => "Medication $status successfully"
        ]);
    } else {
        throw new Exception('Medication not found or no changes made');
    }
}

function updateAllMedicationPrices() {
    global $pdo;

    try {
        // Get current exchange rate (no difficulty adjustment for medication prices)
        $exchange_rate = getCurrentExchangeRate();

        // Get all medications that have EGP pricing data
        $stmt = $pdo->prepare("
            SELECT id, name, total_price_egp, total_units_in_package, dosage_amount, price_per_dose
            FROM medtracker_medications
            WHERE total_price_egp IS NOT NULL
            AND total_price_egp > 0
            AND total_units_in_package IS NOT NULL
            AND total_units_in_package > 0
            AND dosage_amount > 0
        ");
        $stmt->execute();
        $medications = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $updated_count = 0;
        $skipped_count = 0;
        $updated_medications = [];

        $pdo->beginTransaction();

        foreach ($medications as $med) {
            // Calculate new USD price with current exchange rate (no difficulty adjustment)
            $total_price_usd = $med['total_price_egp'] / $exchange_rate;
            $price_per_unit = $total_price_usd / $med['total_units_in_package'];
            $new_price_per_dose = $price_per_unit * $med['dosage_amount'];

            // Only update if the price has changed significantly (more than 0.001 difference)
            $old_price = floatval($med['price_per_dose'] ?? 0);
            if (abs($new_price_per_dose - $old_price) > 0.001) {
                // Update the medication price
                $update_stmt = $pdo->prepare("
                    UPDATE medtracker_medications
                    SET price_per_dose = ?, exchange_rate_used = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                $update_stmt->execute([$new_price_per_dose, $exchange_rate, $med['id']]);

                // Add to price history
                $history_stmt = $pdo->prepare("
                    INSERT INTO medtracker_price_history
                    (medication_id, price_per_dose, effective_date, notes)
                    VALUES (?, ?, NOW(), ?)
                ");
                $notes = "Bulk update: Difficulty={$difficulty_multiplier}, ExchangeRate={$exchange_rate}";
                $history_stmt->execute([$med['id'], $new_price_per_dose, $notes]);

                $updated_medications[] = [
                    'id' => $med['id'],
                    'name' => $med['name'],
                    'old_price' => $old_price,
                    'new_price' => $new_price_per_dose
                ];
                $updated_count++;
            } else {
                $skipped_count++;
            }
        }

        $pdo->commit();

        echo json_encode([
            'success' => true,
            'updated_count' => $updated_count,
            'skipped_count' => $skipped_count,
            'total_medications' => count($medications),
            'exchange_rate' => $exchange_rate,
            'updated_medications' => $updated_medications,
            'message' => "Successfully updated {$updated_count} medication prices. {$skipped_count} medications skipped (no significant change)."
        ]);

    } catch (Exception $e) {
        $pdo->rollBack();
        throw new Exception('Failed to update medication prices: ' . $e->getMessage());
    }
}

function fetchIngredient() {
    $medication_name = trim($_POST['medication_name'] ?? '');

    if (empty($medication_name)) {
        throw new Exception('Medication name is required');
    }

    // Try to extract ingredient from common medication patterns
    $ingredient = extractIngredientFromName($medication_name);

    if (!$ingredient) {
        $ingredient = "Search: '$medication_name active ingredient' on Google";
    }

    echo json_encode([
        'success' => true,
        'ingredient' => $ingredient,
        'search_query' => "$medication_name active ingredient"
    ]);
}

function fetchHalfLife() {
    $ingredient = trim($_POST['ingredient'] ?? '');

    if (empty($ingredient)) {
        throw new Exception('Ingredient name is required');
    }

    // Try to get half-life from known database or provide search guidance
    $half_life = getKnownHalfLife($ingredient);

    if (!$half_life) {
        $half_life = "Search: '$ingredient half-life pharmacokinetics' on Google or medical databases";
    }

    echo json_encode([
        'success' => true,
        'half_life' => $half_life,
        'search_query' => "$ingredient half-life pharmacokinetics"
    ]);
}

function extractIngredientFromName($medication_name) {
    // Common medication name to ingredient mappings
    $common_ingredients = [
        'aspirin' => 'Acetylsalicylic acid',
        'tylenol' => 'Acetaminophen',
        'paracetamol' => 'Acetaminophen',
        'ibuprofen' => 'Ibuprofen',
        'advil' => 'Ibuprofen',
        'motrin' => 'Ibuprofen',
        'vitamin d' => 'Cholecalciferol',
        'vitamin d3' => 'Cholecalciferol',
        'vitamin c' => 'Ascorbic acid',
        'vitamin b12' => 'Cyanocobalamin',
        'melatonin' => 'Melatonin',
        'caffeine' => 'Caffeine',
        'omeprazole' => 'Omeprazole',
        'losartan' => 'Losartan',
        'metformin' => 'Metformin',
        'atorvastatin' => 'Atorvastatin',
        'amlodipine' => 'Amlodipine',
        'lisinopril' => 'Lisinopril',
        'simvastatin' => 'Simvastatin',
        'levothyroxine' => 'Levothyroxine',
        'albuterol' => 'Albuterol',
        'gabapentin' => 'Gabapentin',
        'sertraline' => 'Sertraline',
        'zoloft' => 'Sertraline',
        'prozac' => 'Fluoxetine',
        'fluoxetine' => 'Fluoxetine',
        'xanax' => 'Alprazolam',
        'alprazolam' => 'Alprazolam',
        'lorazepam' => 'Lorazepam',
        'ativan' => 'Lorazepam'
    ];

    $name_lower = strtolower(trim($medication_name));

    // Direct match
    if (isset($common_ingredients[$name_lower])) {
        return $common_ingredients[$name_lower];
    }

    // Partial match
    foreach ($common_ingredients as $med_name => $ingredient) {
        if (strpos($name_lower, $med_name) !== false) {
            return $ingredient;
        }
    }

    return null;
}

function getKnownHalfLife($ingredient) {
    // Common ingredient half-lives (in hours)
    $known_half_lives = [
        'acetylsalicylic acid' => '0.25',
        'acetaminophen' => '2',
        'ibuprofen' => '2.5',
        'cholecalciferol' => '360', // 15 days
        'ascorbic acid' => '0.5',
        'cyanocobalamin' => '8760', // 1 year
        'melatonin' => '0.75',
        'caffeine' => '5',
        'omeprazole' => '1',
        'losartan' => '2',
        'metformin' => '6',
        'atorvastatin' => '14',
        'amlodipine' => '35',
        'lisinopril' => '12',
        'simvastatin' => '3',
        'levothyroxine' => '168', // 7 days
        'albuterol' => '4',
        'gabapentin' => '6',
        'sertraline' => '26',
        'fluoxetine' => '96', // 4 days
        'alprazolam' => '12',
        'lorazepam' => '12'
    ];

    $ingredient_lower = strtolower(trim($ingredient));

    // Direct match
    if (isset($known_half_lives[$ingredient_lower])) {
        return $known_half_lives[$ingredient_lower];
    }

    // Partial match
    foreach ($known_half_lives as $known_ingredient => $half_life) {
        if (strpos($ingredient_lower, $known_ingredient) !== false) {
            return $half_life;
        }
    }

    return null;
}

/**
 * Send medication purchase to financial hub
 */
function sendToFinancialHub($medication, $taken_at, $log_id) {
    try {
        // Determine the hub URL based on current environment
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

        // Construct hub API URL
        $hub_url = $protocol . $host . '/hub/api/record.php';

        // Prepare data for hub API
        $hub_data = [
            'source' => 'timer8_medtracker',
            'transaction_type' => 'medication_purchase',
            'item_id' => $medication['id'],
            'item_name' => $medication['name'],
            'amount' => -1 * abs($medication['price_per_dose']), // Negative for expense
            'currency' => 'USD',
            'transaction_time' => $taken_at,
            'meta_data' => [
                'medication_id' => $medication['id'],
                'dosage_amount' => $medication['dosage_amount'],
                'dosage_unit' => $medication['dosage_unit'],
                'taken_log_id' => $log_id,
                'source_system' => 'timer8_medtracker'
            ],
            'target_bank' => 'timer8' // Update timer8 bank balance
        ];

        // Send to hub via cURL
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $hub_url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($hub_data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Content-Length: ' . strlen(json_encode($hub_data))
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);

        if ($curl_error) {
            error_log("Hub API cURL error: " . $curl_error);
            return [
                'success' => false,
                'error' => 'Network error: ' . $curl_error
            ];
        }

        if ($http_code !== 200) {
            error_log("Hub API HTTP error: " . $http_code . " Response: " . $response);
            return [
                'success' => false,
                'error' => 'HTTP error: ' . $http_code,
                'response' => $response
            ];
        }

        $hub_response = json_decode($response, true);

        if ($hub_response && isset($hub_response['transaction_id'])) {
            error_log("Successfully sent medication purchase to hub. Transaction ID: " . $hub_response['transaction_id']);
            return [
                'success' => true,
                'transaction_id' => $hub_response['transaction_id'],
                'message' => 'Successfully recorded in financial hub'
            ];
        } else {
            error_log("Hub API unexpected response: " . $response);
            return [
                'success' => false,
                'error' => 'Unexpected hub response',
                'response' => $response
            ];
        }

    } catch (Exception $e) {
        error_log("Hub integration error: " . $e->getMessage());
        return [
            'success' => false,
            'error' => 'Hub integration failed: ' . $e->getMessage()
        ];
    }
}

function updateMedicationPrices() {
    global $pdo;

    $price_updates_raw = $_POST['price_updates'] ?? '';

    if (empty($price_updates_raw)) {
        throw new Exception('Price updates data is required');
    }

    // Parse JSON data
    $price_updates = json_decode($price_updates_raw, true);

    if (!is_array($price_updates) || empty($price_updates)) {
        throw new Exception('Invalid price updates format');
    }

    $pdo->beginTransaction();

    try {
        $updated_count = 0;

        foreach ($price_updates as $update) {
            $medication_id = intval($update['medication_id'] ?? 0);
            $new_price = floatval($update['price_per_dose'] ?? 0);

            if ($medication_id <= 0) {
                continue; // Skip invalid medication IDs
            }

            // Verify medication exists
            $stmt = $pdo->prepare("SELECT id, name FROM medtracker_medications WHERE id = ?");
            $stmt->execute([$medication_id]);
            $medication = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$medication) {
                continue; // Skip non-existent medications
            }

            // Update medication price
            $stmt = $pdo->prepare("
                UPDATE medtracker_medications
                SET price_per_dose = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$new_price, $medication_id]);

            if ($stmt->rowCount() > 0) {
                $updated_count++;

                // Add to price history
                $stmt = $pdo->prepare("
                    INSERT INTO medtracker_price_history
                    (medication_id, price_per_dose, effective_date)
                    VALUES (?, ?, NOW())
                ");
                $stmt->execute([$medication_id, $new_price]);
            }
        }

        $pdo->commit();

        echo json_encode([
            'success' => true,
            'updated_count' => $updated_count,
            'message' => "Successfully updated $updated_count medication price" . ($updated_count !== 1 ? 's' : '')
        ]);

    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function updateIndividualMedicationPrice() {
    global $pdo;

    $medication_id = intval($_POST['medication_id'] ?? 0);
    $price_per_dose = floatval($_POST['price_per_dose'] ?? 0);
    $total_price_egp = floatval($_POST['total_price_egp'] ?? 0);
    $total_units_in_package = intval($_POST['total_units_in_package'] ?? 0);
    $exchange_rate_used = floatval($_POST['exchange_rate_used'] ?? 0);

    if ($medication_id <= 0) {
        throw new Exception('Valid medication ID is required');
    }

    if ($price_per_dose < 0) {
        throw new Exception('Price per dose cannot be negative');
    }

    $pdo->beginTransaction();

    try {
        // Verify medication exists
        $stmt = $pdo->prepare("SELECT id, name, dosage_amount FROM medtracker_medications WHERE id = ?");
        $stmt->execute([$medication_id]);
        $medication = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$medication) {
            throw new Exception('Medication not found');
        }

        // Update medication with new price and package information
        $stmt = $pdo->prepare("
            UPDATE medtracker_medications
            SET price_per_dose = ?,
                total_price_egp = ?,
                total_units_in_package = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$price_per_dose, $total_price_egp, $total_units_in_package, $medication_id]);

        // Add to price history with additional details
        $stmt = $pdo->prepare("
            INSERT INTO medtracker_price_history
            (medication_id, price_per_dose, total_price_egp, total_units_in_package, exchange_rate_used, effective_date)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$medication_id, $price_per_dose, $total_price_egp, $total_units_in_package, $exchange_rate_used]);

        $pdo->commit();

        echo json_encode([
            'success' => true,
            'medication_name' => $medication['name'],
            'price_per_dose' => $price_per_dose,
            'message' => "Price updated successfully for {$medication['name']}"
        ]);

    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function updateMedicationPrice() {
    global $pdo;

    $medication_id = intval($_POST['medication_id'] ?? 0);
    $total_mg = floatval($_POST['total_mg'] ?? 0);
    $total_price_egp = floatval($_POST['total_price_egp'] ?? 0);
    $dose_mg = floatval($_POST['dose_mg'] ?? 0);

    if ($medication_id <= 0) {
        throw new Exception('Valid medication ID is required');
    }

    if ($total_mg <= 0) {
        throw new Exception('Total mg must be greater than 0');
    }

    if ($total_price_egp <= 0) {
        throw new Exception('Total price in EGP must be greater than 0');
    }

    if ($dose_mg <= 0) {
        throw new Exception('Dose mg must be greater than 0');
    }

    // Get medication details
    $stmt = $pdo->prepare("SELECT * FROM medtracker_medications WHERE id = ?");
    $stmt->execute([$medication_id]);
    $medication = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$medication) {
        throw new Exception('Medication not found');
    }

    // Get current exchange rate
    $exchange_rate = getCurrentExchangeRate();

    // Calculate price per dose in USD using the formula:
    // Price per dose (USD) = ((Total price in EGP ÷ EGP to USD exchange rate) ÷ Total mg) × Dose mg
    $total_price_usd = $total_price_egp / $exchange_rate;
    $price_per_mg = $total_price_usd / $total_mg;
    $price_per_dose = $price_per_mg * $dose_mg;

    $pdo->beginTransaction();

    try {
        // Update medication with new pricing data
        $stmt = $pdo->prepare("
            UPDATE medtracker_medications
            SET price_per_dose = ?,
                total_price_egp = ?,
                total_units_in_package = ?,
                dosage_amount = ?,
                exchange_rate_used = ?,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ");
        $stmt->execute([$price_per_dose, $total_price_egp, $total_mg, $dose_mg, $exchange_rate, $medication_id]);

        // Add price history entry
        $stmt = $pdo->prepare("
            INSERT INTO medtracker_price_history
            (medication_id, price_per_dose, effective_date, notes)
            VALUES (?, ?, NOW(), ?)
        ");
        $notes = "Updated via price editor: {$total_mg}mg package for {$total_price_egp} EGP, {$dose_mg}mg per dose";
        $stmt->execute([$medication_id, $price_per_dose, $notes]);

        $pdo->commit();

        echo json_encode([
            'success' => true,
            'medication_id' => $medication_id,
            'medication_name' => $medication['name'],
            'total_mg' => $total_mg,
            'total_price_egp' => $total_price_egp,
            'dose_mg' => $dose_mg,
            'total_price_usd' => round($total_price_usd, 4),
            'price_per_mg' => round($price_per_mg, 6),
            'price_per_dose' => round($price_per_dose, 4),
            'exchange_rate_used' => $exchange_rate,
            'message' => "Price updated successfully for {$medication['name']}"
        ]);

    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}
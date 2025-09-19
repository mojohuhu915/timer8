<?php

include_once '../timezone_config.php';
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

function log_action($message, $log_file) {
	$timestamp = date('[H:i:s] ');
	$log_dir = dirname($log_file);
	if (!is_dir($log_dir)) {
		if (!mkdir($log_dir, 0777, true) && !is_dir($log_dir)) {
			return;
		}
	}
	if (!is_writable($log_dir)) {
		return;
	}
	file_put_contents($log_file, $timestamp . $message . "\n", FILE_APPEND);
}

header('Content-Type: application/json');
$response = ['status' => 'error'];
$action_log_file = __DIR__ . '/../logs/get_data.log';

$filter_mode = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$count_only = isset($_GET['count_only']) && $_GET['count_only'] == '1';

try {
	// Try to require DB; if it fails, handle gracefully
	try {
		require_once 'db.php';
	} catch (Throwable $e) {
		if ($count_only) {
			// No DB, return zero count for resilience
			$response = [ 'status' => 'success', 'running_count' => 0 ];
			echo json_encode($response, JSON_NUMERIC_CHECK);
			return;
		}
		throw $e;
	}

	if ($count_only) {
		$stmt_count = $pdo->query('SELECT COUNT(*) as count FROM timers WHERE is_running = 1');
		if ($stmt_count === false) {
			throw new Exception('Failed to count running timers');
		}
		$running_count = (int)$stmt_count->fetchColumn();
		$response = [ 'status' => 'success', 'running_count' => $running_count ];
		echo json_encode($response, JSON_NUMERIC_CHECK);
		return;
	}

	// Fetch settings
// Load difficulty multiplier with safe fallback if settings table is missing
try {
	$stmt_difficulty = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'difficulty_multiplier'");
	$stmt_difficulty->execute();
	$difficulty_value = $stmt_difficulty->fetchColumn();
	$difficulty_multiplier = (is_numeric($difficulty_value) && $difficulty_value > 0) ? (float)$difficulty_value : 1.0;
} catch (Throwable $e) {
	$difficulty_multiplier = 1.0;
	log_action('get_data.php: Settings table unavailable, using default difficulty 1.0. Error: ' . $e->getMessage(), $action_log_file);
}

log_action('get_data.php: Querying levels table...', $action_log_file);
$levels_config_map = [];
try {
	$stmt_all_levels = $pdo->query('SELECT level, hours_required, rank_name, reward_rate_per_hour FROM levels ORDER BY level ASC');
	if ($stmt_all_levels === false) {
		throw new Exception('Database query error fetching levels.');
	}
	$levels_config_map = $stmt_all_levels->fetchAll(PDO::FETCH_ASSOC | PDO::FETCH_UNIQUE);
} catch (Throwable $e) {
	log_action('get_data.php: Levels query failed, using fallback. Error: ' . $e->getMessage(), $action_log_file);
}
// Fallback to bundled levels if table missing or empty
if (empty($levels_config_map)) {
	$fallback_levels_path = __DIR__ . '/../fallback_levels_data.php';
	if (file_exists($fallback_levels_path)) {
		$fallback_levels = include $fallback_levels_path;
		if (is_array($fallback_levels)) {
			foreach ($fallback_levels as $row) {
				$levels_config_map[(int)$row['level']] = [
					'level' => (int)$row['level'],
					'hours_required' => (float)$row['hours_required'],
					'rank_name' => $row['rank_name'],
					'reward_rate_per_hour' => (float)$row['reward_rate_per_hour']
				];
			}
			log_action('get_data.php: Loaded ' . count($levels_config_map) . ' levels from fallback.', $action_log_file);
		}
	}
}
if (empty($levels_config_map)) {
	throw new Exception('Failed to load base level definitions.');
}
log_action('get_data.php: Fetched ' . count($levels_config_map) . ' levels (db or fallback).', $action_log_file);

// Detect timers columns and available tables to build a resilient query
$timer_columns = [];
try {
	$stmt_cols = $pdo->query('DESCRIBE timers');
	if ($stmt_cols) {
		$rows = $stmt_cols->fetchAll(PDO::FETCH_ASSOC);
		foreach ($rows as $c) { $timer_columns[$c['Field']] = true; }
	}
} catch (Throwable $e) {
}
$has_timer_type = !empty($timer_columns['timer_type']);
$has_multiplier = !empty($timer_columns['multiplier']);
$has_last_updated = !empty($timer_columns['last_updated']);

$has_timer_logs = false;
try {
	$stmt_tl = $pdo->query("SHOW TABLES LIKE 'timer_logs'");
	$has_timer_logs = $stmt_tl && $stmt_tl->rowCount() > 0;
} catch (Throwable $e) {
}

// Timers query (supports optional pinned filter) - build columns conditionally
$sql_select = " SELECT\n\t\tt.id, t.name, t.accumulated_seconds, t.start_time, t.is_running,\n\t\tt.current_level, t.notified_level, t.is_pinned";
$sql_select .= $has_timer_type ? ", t.timer_type" : ", 'earning' AS timer_type";
$sql_select .= $has_multiplier ? ", t.multiplier" : ", 1.00 AS multiplier";
$sql_select .= $has_last_updated ? ", t.last_updated" : ", NULL AS last_updated";
$sql_select .= ",\n\t\tl_curr.rank_name, l_curr.reward_rate_per_hour";
$sql_select .= $has_timer_logs ? ",\n\t\tCOALESCE(tl.total_earned, 0.000000) AS total_earned" : ",\n\t\t0.000000 AS total_earned";
$sql_select .= "\n\tFROM timers t\n\tLEFT JOIN levels l_curr ON t.current_level = l_curr.level";
if ($has_timer_logs) {
	$sql_select .= "\n\tLEFT JOIN (\n\t\tSELECT timer_id, SUM(earned_amount) as total_earned\n\t\tFROM timer_logs\n\t\tGROUP BY timer_id\n\t) tl ON t.id = tl.timer_id";
}

$sql_where = ($filter_mode === 'pinned') ? ' WHERE t.is_pinned = 1 ' : '';
// Order by last_updated only if the column exists
$sql_order = $has_last_updated
	? ' ORDER BY t.is_running DESC, CASE WHEN t.is_running = 0 THEN t.last_updated END DESC, t.is_pinned DESC, t.accumulated_seconds DESC'
	: ' ORDER BY t.is_running DESC, t.is_pinned DESC, t.accumulated_seconds DESC';

$final_sql = $sql_select . $sql_where . $sql_order;

	$stmt_timers = $pdo->prepare($final_sql);
	$stmt_timers->execute();
	if ($stmt_timers === false) {
		throw new Exception('Database query error fetching timers.');
	}
	$timers_raw = $stmt_timers->fetchAll(PDO::FETCH_ASSOC);
	log_action('get_data.php: Fetched ' . count($timers_raw) . ' timers (Filter: ' . $filter_mode . ').', $action_log_file);

	$timers_keyed = [];
	$timers_ordered = [];
	foreach ($timers_raw as $timer) {
		$timer_id = (string)$timer['id'];
		$timer['is_running'] = (int)$timer['is_running'];
		$timer['is_pinned'] = (int)$timer['is_pinned'];
		$timer['accumulated_seconds'] = (float)$timer['accumulated_seconds'];
		$timer['current_level'] = (int)$timer['current_level'];
		$timer['total_earned'] = (float)$timer['total_earned'];
		$timers_keyed[$timer_id] = $timer;
		$timers_ordered[] = $timer;
	}

	// Bank balance using helper from db.php
	$balance_log_file = __DIR__ . '/../logs/balance_calculation.log';
	$bank_balance = calculateDynamicBalance($pdo, $balance_log_file);
	log_action('get_data.php: Balance from calculateDynamicBalance: ' . $bank_balance, $action_log_file);

	$running_count = 0;
	foreach ($timers_keyed as $timer) {
		if (!empty($timer['is_running'])) { $running_count++; }
	}

	$response = [
		'status' => 'success',
		'timers' => $timers_keyed,
		'timers_ordered' => $timers_ordered,
		'bank_balance' => $bank_balance,
		'difficulty_multiplier' => $difficulty_multiplier,
		'levels' => $levels_config_map,
		'running_count' => $running_count
	];

} catch (Throwable $e) {
	http_response_code(500);
	log_action('get_data.php ERROR: ' . $e->getMessage(), $action_log_file);
	$response = [
		'status' => 'error',
		'message' => 'Error fetching data. Please check server logs for details.',
		'timers' => [],
		'bank_balance' => null,
		'difficulty_multiplier' => null,
		'levels' => null
	];
}

echo json_encode($response, JSON_NUMERIC_CHECK);
?>

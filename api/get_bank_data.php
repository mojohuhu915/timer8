<?php

include_once '../timezone_config.php';
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');
$response = ['status' => 'error', 'message' => 'Failed to retrieve bank data.'];
$transaction_limit = 50;

try {
	// 1) Try Hub balance first without requiring DB
	$hub_balance = null;
	try {
		$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https://' : 'http://';
		$hub_api_url = $protocol . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/hub/api/get_balance.php';
		$context = stream_context_create(['http' => ['timeout' => 3, 'ignore_errors' => true]]);
		$hub_response = @file_get_contents($hub_api_url, false, $context);
		if ($hub_response !== false) {
			$hub_data = json_decode($hub_response, true);
			if (isset($hub_data['status']) && $hub_data['status'] === 'success' && isset($hub_data['balance'])) {
				$hub_balance = (float)$hub_data['balance'];
			}
		}
	} catch (Throwable $e) {
		// ignore; fall back to DB/local
	}

	// 2) Attempt DB operations; if DB fails, provide minimal JSON with available info
	$pdo_available = false;
	try {
		require_once 'db.php';
		$pdo_available = true;
	} catch (Throwable $e) {
		$pdo_available = false;
	}

	if (!$pdo_available) {
		$response = [
			'status' => 'success',
			'current_balance' => ($hub_balance !== null) ? $hub_balance : 0.0,
			'total_earned_timers' => 0.0,
			'transactions' => [],
			'transaction_limit_applied' => $transaction_limit,
			'balance_source' => ($hub_balance !== null) ? 'hub' : 'unavailable'
		];
		echo json_encode($response);
		return;
	}

	// 3) With DB available, compute balance (prefer Hub value if available)
	$current_balance = ($hub_balance !== null) ? $hub_balance : calculateDynamicBalance($pdo);

	// Combined transactions
	$sql_combined = "
		(
			SELECT
				tl.id as log_id,
				'earn' as type,
				t.name as details,
				tl.timer_id as related_id,
				tl.session_end_time as timestamp,
				tl.duration_seconds as duration,
				tl.earned_amount as amount
			FROM timer_logs tl
			JOIN timers t ON tl.timer_id = t.id
		)
		UNION ALL
		(
			SELECT
				pl.id as log_id,
				'purchase' as type,
				CASE WHEN pl.source_type = 'meds2' THEN CONCAT('[Meds2] ', pl.item_name_snapshot) ELSE pl.item_name_snapshot END as details,
				pl.item_id as related_id,
				pl.purchase_time as timestamp,
				NULL as duration,
				-pl.price_paid as amount
			FROM purchase_logs pl
		)
		UNION ALL
		(
			SELECT
				otn.id as log_id,
				'note' as type,
				CONCAT('Note Payment (', JSON_LENGTH(otn.items_list), ' items)') as details,
				NULL as related_id,
				otn.paid_at as timestamp,
				NULL as duration,
				-otn.total_amount as amount
			FROM on_the_note otn
			WHERE otn.is_paid = 1
		)
		ORDER BY timestamp DESC
		LIMIT :limit
	";

	$stmt_combined = $pdo->prepare($sql_combined);
	$stmt_combined->bindValue(':limit', $transaction_limit, PDO::PARAM_INT);
	$stmt_combined->execute();
	$transactions = $stmt_combined->fetchAll(PDO::FETCH_ASSOC) ?: [];

	// Total earned from timers only
	$total_earned_ever = 0.0;
	try {
		$stmt_total_earned = $pdo->query('SELECT SUM(earned_amount) as total_earned FROM timer_logs');
		if ($stmt_total_earned) {
			$row = $stmt_total_earned->fetch();
			$total_earned_ever = $row && $row['total_earned'] !== null ? (float)$row['total_earned'] : 0.0;
		}
	} catch (Throwable $e) {
		$total_earned_ever = 0.0;
	}

	$response = [
		'status' => 'success',
		'current_balance' => $current_balance,
		'total_earned_timers' => $total_earned_ever,
		'transactions' => $transactions,
		'transaction_limit_applied' => $transaction_limit,
		'balance_source' => ($hub_balance !== null) ? 'hub' : 'local'
	];

} catch (Throwable $e) {
	$response = [
		'status' => 'error',
		'message' => 'Server error processing request.'
	];
}

echo json_encode($response);
?>

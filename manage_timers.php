<?php
// Initialize error reporting
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Include required files
require_once 'api/db.php';
include_once 'timezone_config.php';

// Handle timer type updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    try {
        if ($_POST['action'] === 'update_timer_type') {
            $timer_id = (int)$_POST['timer_id'];
            $timer_type = $_POST['timer_type'];
            $multiplier = (float)$_POST['multiplier'];

            // Validate inputs
            if (!in_array($timer_type, ['earning', 'consuming'])) {
                throw new Exception('Invalid timer type');
            }

            if ($multiplier < 0.1 || $multiplier > 10.0) {
                throw new Exception('Multiplier must be between 0.1 and 10.0');
            }

            // Update timer
            $stmt = $pdo->prepare("UPDATE timers SET timer_type = ?, multiplier = ? WHERE id = ?");
            $stmt->execute([$timer_type, $multiplier, $timer_id]);

            if ($stmt->rowCount() > 0) {
                echo json_encode(['status' => 'success', 'message' => 'Timer updated successfully']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Timer not found or no changes made']);
            }
            exit;
        }
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        exit;
    }
}

// Get only pinned timers (same as index.php)
$stmt = $pdo->query("
    SELECT
        t.id, t.name, t.timer_type, t.multiplier, t.is_running,
        t.accumulated_seconds, t.current_level, t.is_pinned,
        l.rank_name, l.reward_rate_per_hour
    FROM timers t
    LEFT JOIN levels l ON t.current_level = l.level
    WHERE t.is_pinned = 1
    ORDER BY t.name ASC
");
$timers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get difficulty multiplier
$stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'difficulty_multiplier'");
$stmt->execute();
$difficulty_multiplier = (float)($stmt->fetchColumn() ?: 1.0);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Timers - Timer8</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .timer-card {
            background: #2a2a2a;
            border: 1px solid #444;
            border-radius: 8px;
            padding: 15px;
            margin: 10px 0;
        }
        .timer-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        .timer-name {
            font-size: 18px;
            font-weight: bold;
            color: #fff;
        }
        .timer-status {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        .status-running { background: #28a745; color: white; }
        .status-stopped { background: #6c757d; color: white; }
        .timer-controls {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr auto;
            gap: 10px;
            align-items: center;
        }
        .type-select {
            padding: 8px;
            border-radius: 4px;
            border: 1px solid #555;
            background: #333;
            color: #fff;
        }
        .multiplier-input {
            padding: 8px;
            border-radius: 4px;
            border: 1px solid #555;
            background: #333;
            color: #fff;
            width: 80px;
        }
        .update-btn {
            padding: 8px 16px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .update-btn:hover {
            background: #0056b3;
        }
        .earning { border-left: 4px solid #28a745; }
        .consuming { border-left: 4px solid #dc3545; }
        .rate-info {
            font-size: 12px;
            color: #aaa;
            margin-top: 5px;
        }
        .toast {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 4px;
            color: white;
            font-weight: bold;
            z-index: 1000;
            display: none;
        }
        .toast.success { background: #28a745; }
        .toast.error { background: #dc3545; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Manage Pinned Timers</h1>
            <div class="nav-buttons">
                <a href="index.php" class="btn">← Back to Timer8</a>
            </div>
        </div>

        <div class="info-section">
            <h3>Timer Types Explanation</h3>
            <p><strong>📌 Showing only pinned timers</strong> (same as main Timer8 page)</p>
            <p><strong>Earning Timers:</strong> Add money to your balance (Green border)</p>
            <p><strong>Consuming Timers:</strong> Deduct money from your balance with 2x multiplier (Red border)</p>
            <p><strong>Current Difficulty:</strong> <?php echo $difficulty_multiplier; ?>x</p>
        </div>

        <div class="timers-section">
            <?php if (empty($timers)): ?>
                <p>No pinned timers found. Pin some timers on the <a href="index.php">main Timer8 page</a> to manage them here.</p>
            <?php else: ?>
                <?php foreach ($timers as $timer): ?>
                    <?php
                    $base_rate = $timer['reward_rate_per_hour'] ?: 0.10;
                    // For consuming timers: always 2x the earning rate (regardless of stored multiplier)
                    // For earning timers: use the stored multiplier
                    if ($timer['timer_type'] === 'consuming') {
                        $final_rate = $base_rate * $difficulty_multiplier * 2.0; // Always 2x for consuming
                    } else {
                        $final_rate = $base_rate * $difficulty_multiplier * $timer['multiplier']; // Use stored multiplier for earning
                    }
                    $hours = $timer['accumulated_seconds'] / 3600;
                    ?>
                    <div class="timer-card <?php echo $timer['timer_type']; ?>">
                        <div class="timer-header">
                            <span class="timer-name"><?php echo htmlspecialchars($timer['name']); ?></span>
                            <span class="timer-status <?php echo $timer['is_running'] ? 'status-running' : 'status-stopped'; ?>">
                                <?php echo $timer['is_running'] ? 'RUNNING' : 'STOPPED'; ?>
                            </span>
                        </div>

                        <div class="timer-controls">
                            <div>
                                <label>Type:</label>
                                <select class="type-select" data-timer-id="<?php echo $timer['id']; ?>">
                                    <option value="earning" <?php echo $timer['timer_type'] === 'earning' ? 'selected' : ''; ?>>Earning</option>
                                    <option value="consuming" <?php echo $timer['timer_type'] === 'consuming' ? 'selected' : ''; ?>>Consuming</option>
                                </select>
                            </div>

                            <div>
                                <label>Multiplier:</label>
                                <input type="number" class="multiplier-input"
                                       data-timer-id="<?php echo $timer['id']; ?>"
                                       value="<?php echo $timer['multiplier']; ?>"
                                       min="0.1" max="10.0" step="0.1">
                            </div>

                            <div>
                                <strong>$<?php echo number_format($final_rate, 3); ?>/hr</strong>
                            </div>

                            <button class="update-btn" onclick="updateTimer(<?php echo $timer['id']; ?>)">
                                Update
                            </button>
                        </div>

                        <div class="rate-info">
                            Level <?php echo $timer['current_level']; ?> (<?php echo $timer['rank_name']; ?>) •
                            <?php echo number_format($hours, 1); ?> hours •
                            Base: $<?php echo $base_rate; ?>/hr ×
                            Difficulty: <?php echo $difficulty_multiplier; ?>x ×
                            Type: <?php echo $timer['timer_type'] === 'consuming' ? '2.0' : '1.0'; ?>x ×
                            Personal: <?php echo $timer['multiplier']; ?>x
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div id="toast" class="toast"></div>

    <script>
        function updateTimer(timerId) {
            const typeSelect = document.querySelector(`select[data-timer-id="${timerId}"]`);
            const multiplierInput = document.querySelector(`input[data-timer-id="${timerId}"]`);

            const formData = new FormData();
            formData.append('action', 'update_timer_type');
            formData.append('timer_id', timerId);
            formData.append('timer_type', typeSelect.value);
            formData.append('multiplier', multiplierInput.value);

            fetch('manage_timers.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                showToast(data.message, data.status);
                if (data.status === 'success') {
                    // Reload page to show updated rates
                    setTimeout(() => location.reload(), 1000);
                }
            })
            .catch(error => {
                showToast('Error updating timer', 'error');
                console.error('Error:', error);
            });
        }

        function showToast(message, type) {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.className = `toast ${type}`;
            toast.style.display = 'block';

            setTimeout(() => {
                toast.style.display = 'none';
            }, 3000);
        }
    </script>
</body>
</html>

<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// include_once 'includes/header.php'; // Assuming a common header file - REMOVED to prevent duplicate header
require_once 'api/db.php';      // Database connection

$timer_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$timer_name = 'Timer Details'; // Default name
$timer_details = null;
$sessions = [];
$total_duration_seconds = 0;
$total_gained_value = 0;

if ($timer_id > 0) {
    // Fetch timer details
    $stmt = $pdo->prepare("SELECT name FROM timers WHERE id = ?");
    $stmt->execute([$timer_id]);
    $timer_details = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($timer_details) {
        $timer_name = htmlspecialchars($timer_details['name']);
    } else {
        $timer_name = "Timer not found";
    }

    // Fetch timer sessions (logs)
    $log_stmt = $pdo->prepare("SELECT earned_amount, session_start_time, session_end_time FROM timer_logs WHERE timer_id = ? ORDER BY session_start_time DESC");
    $log_stmt->execute([$timer_id]);
    $sessions_raw = $log_stmt->fetchAll(PDO::FETCH_ASSOC);

    $sessions = [];
    $daily_stats = [];
    foreach ($sessions_raw as $session_raw) {
        $start_time_str = $session_raw['session_start_time'];
        $end_time_str = $session_raw['session_end_time'];
        $duration_seconds = 0;
        $earned_amount = (float)($session_raw['earned_amount'] ?? 0);
        $date_key = null;

        if ($start_time_str && $end_time_str) {
            try {
                $start_datetime = new DateTime($start_time_str);
                $end_datetime = new DateTime($end_time_str);
                $duration_seconds = $end_datetime->getTimestamp() - $start_datetime->getTimestamp();
                $date_key = $start_datetime->format('Y-m-d');
            } catch (Exception $e) {
                $duration_seconds = 0;
            }
        } else if ($start_time_str && !$end_time_str) {
            try {
                $start_datetime = new DateTime($start_time_str);
                $date_key = $start_datetime->format('Y-m-d');
            } catch (Exception $e) {
                $duration_seconds = 0;
            }
        }

        if ($date_key) {
            if (!isset($daily_stats[$date_key])) {
                $daily_stats[$date_key] = [
                    'date' => $date_key,
                    'total_duration' => 0,
                    'total_earned' => 0
                ];
            }
            $daily_stats[$date_key]['total_duration'] += ($duration_seconds >= 0 ? $duration_seconds : 0);
            $daily_stats[$date_key]['total_earned'] += $earned_amount;
        }

        $total_duration_seconds += ($duration_seconds >= 0 ? $duration_seconds : 0);
        $total_gained_value += $earned_amount;
    }
    // Sort by date descending
    krsort($daily_stats);

} else {
    $timer_name = "No Timer ID Provided";
}

// Function to format seconds into days, hours, minutes, seconds
function format_duration($total_seconds) {
    if ($total_seconds < 0) {
        return "N/A";
    }
    $days = floor($total_seconds / (3600 * 24));
    $total_seconds %= (3600 * 24);
    $hours = floor($total_seconds / 3600);
    $total_seconds %= 3600;
    $minutes = floor($total_seconds / 60);
    $seconds = $total_seconds % 60;

    $parts = [];
    if ($days > 0) $parts[] = $days . " day" . ($days > 1 ? "s" : "");
    if ($hours > 0) $parts[] = $hours . " hour" . ($hours > 1 ? "s" : "");
    if ($minutes > 0) $parts[] = $minutes . " minute" . ($minutes > 1 ? "s" : "");
    if ($seconds > 0 || empty($parts)) $parts[] = $seconds . " second" . ($seconds > 1 ? "s" : "");

    return implode(', ', $parts);
}

// Shorter duration format for compact table
function short_duration($total_seconds) {
    if ($total_seconds < 0) return "N/A";
    $h = floor($total_seconds / 3600);
    $m = floor(($total_seconds % 3600) / 60);
    $s = $total_seconds % 60;
    $out = [];
    if ($h > 0) $out[] = $h . 'h';
    if ($m > 0) $out[] = $m . 'm';
    if ($s > 0 || empty($out)) $out[] = $s . 's';
    return implode(' ', $out);
}

// Format date from Y-m-d to a more readable format (Month Day)
function format_date($date_string) {
    try {
        $date = new DateTime($date_string);
        return $date->format('M j'); // Format as "May 16"
    } catch (Exception $e) {
        return $date_string;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $timer_name; ?> - Timer Stats</title>
    <!-- Preload DSEG7 font for immediate display -->
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/dseg@0.46.0/fonts/DSEG7-Classic/DSEG7Classic-Regular.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="style/style.css"> <!-- Main stylesheet -->
    <link rel="stylesheet" href="style/notifications.css"> <!-- Notifications stylesheet -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700&family=Roboto:wght@400;500&display=swap" rel="stylesheet"> <!-- Example fonts -->
    <style>
        @font-face {
            font-family: 'DSEG7 Classic';
            src: url('https://cdn.jsdelivr.net/npm/dseg@0.46.0/fonts/DSEG7-Classic/DSEG7Classic-Regular.woff2') format('woff2');
            font-weight: normal;
            font-style: normal;
            font-display: block;
        }

        /* Stats table styling */
        .stats-container {
            position: relative;
            margin: 20px 0;
            border-radius: 8px;
            overflow: hidden;
        }

        .stats-table-wrapper {
            overflow-x: auto;
            position: relative;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            background: var(--bg-dark);
            scrollbar-width: thin;
            scrollbar-color: var(--accent-primary) var(--bg-dark);
        }

        .stats-table-wrapper::-webkit-scrollbar {
            height: 6px;
        }

        .stats-table-wrapper::-webkit-scrollbar-thumb {
            background-color: var(--accent-primary);
            border-radius: 6px;
        }

        .stats-table-wrapper::-webkit-scrollbar-track {
            background: var(--bg-dark);
        }

        .stats-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 1px;
            font-size: 0.95em;
        }

        .stats-table th {
            position: sticky;
            top: 0;
            background: var(--bg-dark);
            color: var(--accent-primary);
            font-weight: 600;
            padding: 10px 12px;
            text-align: center;
            border-bottom: 2px solid var(--accent-primary);
            white-space: nowrap;
        }

        .stats-table th:first-child {
            position: sticky;
            left: 0;
            z-index: 2;
            text-align: left;
            background: var(--bg-dark);
        }

        .stats-table td {
            padding: 10px 14px;
            text-align: center;
            transition: all 0.2s ease;
            background: var(--bg-medium);
            border-bottom: 1px solid rgba(74, 80, 92, 0.3);
        }

        .stats-table td:first-child {
            position: sticky;
            left: 0;
            background: var(--bg-dark);
            color: var(--text-primary);
            font-weight: 500;
            text-align: left;
            z-index: 1;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
        }

        .stats-table tr:nth-child(even) td:not(:first-child) {
            background: var(--bg-light);
        }

        .stats-table tr:hover td:not(:first-child) {
            background: rgba(97, 218, 251, 0.08);
        }

        .stats-table .duration {
            font-family: var(--font-mono), 'Roboto Mono', monospace;
        }

        .stats-table .currency {
            font-family: var(--font-money), 'Roboto', sans-serif;
            font-weight: 500;
            color: var(--accent-secondary);
        }

        /* Add shadow indicators for scroll */
        .shadow-indicator {
            position: absolute;
            top: 0;
            height: 100%;
            width: 20px;
            pointer-events: none;
            z-index: 3;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .shadow-right {
            right: 0;
            background: linear-gradient(to left, var(--bg-dark), transparent);
        }

        .shadow-left {
            left: 0;
            background: linear-gradient(to right, var(--bg-dark), transparent);
        }

        .scrollable .shadow-right {
            opacity: 1;
        }

        .scrolled .shadow-left {
            opacity: 1;
        }

        /* Current day highlight */
        .current-day {
            position: relative;
        }

        .current-day::after {
            content: "";
            position: absolute;
            bottom: -1px;
            left: 0;
            width: 100%;
            height: 3px;
            background: var(--accent-primary);
            border-radius: 2px;
        }
    </style>
</head>
<body>
    <?php include_once 'includes/header_nav.php'; ?> <!-- Common navigation -->
    <div class="container">
        <h1 style="color: var(--accent-primary); font-family: 'Orbitron', 'Roboto', Arial, sans-serif; letter-spacing: 1px; font-size: 2.1rem; margin-bottom: 18px;">Statistics for: <?php echo $timer_name; ?></h1>
        <?php if ($timer_id > 0 && $timer_details): ?>
            <div class="stats-summary" style="background: linear-gradient(90deg, rgba(97,218,251,0.08) 0%, rgba(94,236,179,0.08) 100%); border-radius: 8px; border-left: 5px solid var(--accent-primary); color: var(--text-primary); padding: 15px 20px; margin-bottom: 30px;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <h2 style="color: var(--accent-primary); font-size: 1.3rem; margin-bottom: 10px;">Summary</h2>
                        <p><strong>Total Time Tracked:</strong> <?php echo format_duration($total_duration_seconds); ?></p>
                        <p><strong>Total Earned Amount:</strong> <span style="color: var(--accent-secondary); font-weight: 500;">$<?php echo number_format($total_gained_value, 2); ?></span></p>
                    </div>
                    <div class="balance-container" style="border-left: 1px solid var(--border-color); padding-left: 20px;">
                        <div class="balance-wrapper">
                            <div class="balance-pill">
                                <div class="balance-inner">
                                    <div class="balance-label">BALANCE</div>
                                    <div class="amount-container">
                                        <span class="dollar-sign">$</span>
                                        <span class="balance-amount"><span id="current-balance">---</span></span>
                                    </div>
                                    <div class="balance-glow"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <h2 style="color: var(--accent-primary); margin-top: 30px; margin-bottom: 15px;">Daily Stats</h2>
            <?php if (!empty($daily_stats)): ?>
                <div class="stats-container">
                    <div class="shadow-indicator shadow-left"></div>
                    <div class="shadow-indicator shadow-right"></div>
                    <div class="stats-table-wrapper" id="stats-table-wrapper">
                        <table class="stats-table">
                            <thead>
                                <tr>
                                    <th>Metric</th>
                                    <?php
                                    $today = date('Y-m-d');
                                    foreach ($daily_stats as $stat):
                                        $is_current_day = ($stat['date'] == $today);
                                        $date_class = $is_current_day ? 'current-day' : '';
                                    ?>
                                        <th class="<?php echo $date_class; ?>"><?php echo format_date($stat['date']); ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Duration</td>
                                    <?php foreach ($daily_stats as $stat): ?>
                                        <td class="duration"><?php echo short_duration((float)($stat['total_duration'])); ?></td>
                                    <?php endforeach; ?>
                                </tr>
                                <tr>
                                    <td>Earned</td>
                                    <?php foreach ($daily_stats as $stat): ?>
                                        <td class="currency">$<?php echo number_format((float)($stat['total_earned']), 2); ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <script>
                    // Add scroll indicators
                    document.addEventListener('DOMContentLoaded', function() {
                        const wrapper = document.getElementById('stats-table-wrapper');
                        const container = wrapper.closest('.stats-container');

                        // Check if scrollable
                        if(wrapper.scrollWidth > wrapper.clientWidth) {
                            container.classList.add('scrollable');
                        }

                        // Monitor scroll position
                        wrapper.addEventListener('scroll', function() {
                            if(wrapper.scrollLeft > 0) {
                                container.classList.add('scrolled');
                            } else {
                                container.classList.remove('scrolled');
                            }

                            if(wrapper.scrollLeft + wrapper.clientWidth >= wrapper.scrollWidth - 5) {
                                container.classList.remove('scrollable');
                            } else {
                                container.classList.add('scrollable');
                            }
                        });
                    });
                </script>
            <?php else: ?>
                <p class="no-data" style="color: var(--text-secondary); text-align: center; padding: 20px; background: var(--bg-light); border-radius: 8px;">No daily stats found for this timer.</p>
            <?php endif; ?>
        <?php elseif ($timer_id > 0 && !$timer_details): ?>
            <p class="no-data" style="color: var(--accent-error); text-align: center; padding: 20px; background: var(--bg-light); border-radius: 8px;">Timer with ID <?php echo $timer_id; ?> not found.</p>
        <?php else: ?>
            <p class="no-data" style="color: var(--accent-error); text-align: center; padding: 20px; background: var(--bg-light); border-radius: 8px;">Invalid or no Timer ID provided. Please go back and select a timer.</p>
        <?php endif; ?>
    </div>

    <!-- Stop All Timers Modal -->
    <div id="stop-all-modal" class="modal" style="display:none;">
        <div class="modal-overlay">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title">Stop All Timers</h3>
                </div>
                <div class="modal-body" id="stop-all-modal-body">
                    <p>Are you sure you want to stop all running timers?</p>
                </div>
                <div class="modal-footer">
                    <button class="modal-button cancel-button" id="stop-all-cancel">Cancel</button>
                    <button class="modal-button confirm-button" id="stop-all-confirm" style="background-color: var(--accent-error);">Stop All</button>
                </div>
            </div>
        </div>
    </div>

    <div id="notification-container"></div>
    <!-- Common utilities and scripts -->
    <script src="./js/common.js"></script>
    <script src="./js/modal.js"></script>
    <script src="./js/new_stop_all_button.js"></script>
    <script>
        // Initialize balance display
        document.addEventListener('DOMContentLoaded', function() {
            // Create a function to format the balance
            function formatBalance(balance) {
                return parseFloat(balance).toFixed(2);
            }

            // Function to fetch and update the balance
            async function fetchAndUpdateBalance() {
                try {
                    const response = await fetch('api/get_bank_data.php');
                    const data = await response.json();

                    if (data && data.status === 'success' && data.current_balance !== undefined) {
                        const balanceEl = document.getElementById('current-balance');
                        if (balanceEl) {
                            balanceEl.textContent = formatBalance(data.current_balance);

                            // Add visual feedback
                            const balancePill = document.querySelector('.balance-pill');
                            if (balancePill) {
                                balancePill.classList.add('balance-updated');
                                setTimeout(() => balancePill.classList.remove('balance-updated'), 1800);
                            }
                        }
                    }
                } catch (error) {
                    console.error('Error fetching balance:', error);
                }
            }

            // Make balance pill clickable to go to bank page
            const balanceWrapper = document.querySelector('.balance-wrapper');
            if (balanceWrapper) {
                balanceWrapper.addEventListener('click', function() {
                    window.location.href = 'bank.php';
                });
                balanceWrapper.title = "View Bank Details";
            }

            // Initialize balance
            fetchAndUpdateBalance();

            // Update balance periodically
            setInterval(fetchAndUpdateBalance, 30000);

            // Initialize stop-all button
            const stopAllBtn = document.getElementById('stop-all-btn');
            const stopAllModal = document.getElementById('stop-all-modal');
            const stopAllConfirm = document.getElementById('stop-all-confirm');
            const stopAllCancel = document.getElementById('stop-all-cancel');
            const stopAllModalBody = document.getElementById('stop-all-modal-body');

            if (stopAllBtn && stopAllModal) {
                // Custom handler for stop-all button
                stopAllBtn.addEventListener('click', async function(e) {
                    e.preventDefault();
                    e.stopPropagation();

                    // If no timers are running, do nothing
                    const runningTimersCount = document.getElementById('running-timers-count');
                    if (runningTimersCount && runningTimersCount.textContent === '0') {
                        return;
                    }

                    try {
                        // Fetch running timer details
                        const response = await fetch('api/get_data.php?action=get_data');
                        const data = await response.json();

                        if (data && data.status === 'success' && data.timers) {
                            // Filter running timers
                            const runningTimers = Object.values(data.timers).filter(timer => timer.is_running === '1');
                            const runningCount = runningTimers.length;

                            if (runningCount > 0) {
                                // Create list of running timers
                                let timerNamesList = '';
                                let totalSessionHours = 0;
                                let totalSessionEarnings = 0;

                                runningTimers.forEach(timer => {
                                    const timerName = timer.name;
                                    const sessionDuration = timer.session_duration || 0;
                                    const sessionHours = (sessionDuration / 3600).toFixed(2);
                                    const sessionEarnings = parseFloat(timer.session_earned || 0);

                                    totalSessionHours += parseFloat(sessionHours);
                                    totalSessionEarnings += sessionEarnings;

                                    timerNamesList += `<li style="margin-left: 10px; margin-top: 5px; list-style-type: disc;">
                                        ${timerName} - ${sessionHours}h
                                    </li>`;
                                });

                                // Add summary of total hours and earnings
                                const summaryInfo = `
                                    <div style="margin-top: 15px; padding-top: 10px; border-top: 1px solid rgba(255,255,255,0.2);">
                                        <p style="margin: 5px 0;">Total session hours: <strong>${totalSessionHours.toFixed(2)}h</strong></p>
                                        <p style="margin: 5px 0;">Total earned from sessions: <strong style="color: #67c23a;">+$${totalSessionEarnings.toFixed(2)}</strong></p>
                                    </div>
                                `;

                                // Show the modal with timer details
                                stopAllModalBody.innerHTML = `Are you sure you want to stop all ${runningCount} running timers?<ul style="margin-top: 10px; padding-left: 15px;">${timerNamesList}</ul>${summaryInfo}`;
                                stopAllModal.style.display = 'block';
                            }
                        } else {
                            // Fallback to basic confirmation
                            stopAllModalBody.innerHTML = 'Are you sure you want to stop all running timers?';
                            stopAllModal.style.display = 'block';
                        }
                    } catch (error) {
                        console.error('Error fetching timer details:', error);
                        // Fallback to basic confirmation
                        stopAllModalBody.innerHTML = 'Are you sure you want to stop all running timers?';
                        stopAllModal.style.display = 'block';
                    }
                });

                // Confirm button handler
                stopAllConfirm.addEventListener('click', async function() {
                    stopAllModal.style.display = 'none';

                    // Call the stop all API - Use timer_action.php for proper Hub integration
                    try {
                        const response = await fetch('api/timer_action.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({ action: 'stop_all', user_id: 1 })
                        });

                        const data = await response.json();

                        if (data && data.status === 'success') {
                            // Show success notification
                            const notificationContainer = document.getElementById('notification-container');
                            if (notificationContainer) {
                                const notification = document.createElement('div');
                                notification.className = 'notification';
                                notification.style.backgroundColor = 'var(--bg-dark)';
                                notification.style.color = 'var(--text-primary)';
                                notification.style.borderLeft = '5px solid var(--accent-secondary)';
                                notification.style.padding = '12px 15px';
                                notification.style.margin = '10px 0';
                                notification.style.borderRadius = '4px';
                                notification.style.boxShadow = '0 2px 5px rgba(0,0,0,0.2)';
                                notification.innerHTML = '<span style="color:var(--accent-secondary);">✓</span> All timers stopped successfully';
                                notificationContainer.appendChild(notification);

                                setTimeout(() => {
                                    notification.style.opacity = '0';
                                    notification.style.transition = 'opacity 0.3s ease';
                                    setTimeout(() => notification.remove(), 300);
                                }, 3000);
                            }

                            // Update the running timers count
                            const runningTimersCount = document.getElementById('running-timers-count');
                            if (runningTimersCount) {
                                runningTimersCount.textContent = '0';
                                runningTimersCount.style.display = 'none';
                            }

                            // Update the bank balance
                            fetchAndUpdateBalance();
                        }
                    } catch (error) {
                        console.error('Error stopping all timers:', error);
                    }
                });

                // Cancel button handler
                stopAllCancel.addEventListener('click', function() {
                    stopAllModal.style.display = 'none';
                });

                // Close on overlay click
                stopAllModal.addEventListener('click', function(e) {
                    if (e.target === stopAllModal) {
                        stopAllModal.style.display = 'none';
                    }
                });
            }
        });
    </script>

    <style>
        /* Modal styles */
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            background-color: rgba(0, 0, 0, 0.5);
        }

        .modal-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background-color: var(--bg-medium);
            border-radius: 8px;
            width: 95%;
            max-width: 500px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            max-height: 90vh;
            overflow-y: auto;
            animation: slideIn 0.2s ease-out;
        }

        .modal-header {
            padding: 16px 20px;
            border-bottom: 1px solid var(--border-color);
        }

        .modal-title {
            margin: 0;
            font-size: 1.25em;
            color: var(--text-primary);
        }

        .modal-body {
            padding: 20px;
            color: var(--text-primary);
            line-height: 1.5;
        }

        .modal-footer {
            padding: 16px 20px;
            border-top: 1px solid var(--border-color);
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }

        .modal-button {
            padding: 8px 16px;
            border-radius: 4px;
            border: none;
            font-size: 0.95em;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .modal-button.cancel-button {
            background-color: var(--bg-dark);
            color: var(--text-primary);
        }

        .modal-button.confirm-button {
            background-color: var(--accent-primary);
            color: var(--bg-dark);
        }

        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        /* Balance display styles */
        .balance-wrapper {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            cursor: pointer;
        }

        .balance-pill {
            position: relative;
            border-radius: 10px;
            padding: 1px;
            background: linear-gradient(135deg, var(--accent-primary), var(--accent-secondary));
            box-shadow: 0 0 10px rgba(97, 218, 251, 0.3);
            overflow: hidden;
            min-width: 128px;
            transition: all 0.3s ease;
        }

        .balance-inner {
            display: flex;
            flex-direction: column;
            align-items: center;
            background: linear-gradient(135deg, var(--bg-dark), var(--bg-medium));
            color: var(--text-primary);
            padding: 8px 14px;
            border-radius: 9px;
            position: relative;
            z-index: 1;
        }

        .balance-label {
            font-size: 0.62rem;
            text-transform: uppercase;
            color: var(--accent-primary);
            letter-spacing: 1.1px;
            margin-bottom: 3px;
            font-weight: 700;
            text-shadow: 0 0 5px rgba(97, 218, 251, 0.7);
            line-height: 1;
        }

        .amount-container {
            display: flex;
            align-items: center;
            justify-content: center;
            line-height: 1.1;
        }

        .dollar-sign {
            font-size: 1.2rem;
            font-weight: 700;
            background: linear-gradient(to right, var(--accent-primary), var(--accent-secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-right: 2px;
            text-shadow: 0 0 8px rgba(97, 218, 251, 0.6);
        }

        .balance-amount {
            font-size: 1.25rem;
            letter-spacing: 0.5px;
            font-weight: 700;
            font-family: var(--font-mono), 'Roboto Mono', monospace;
            background: linear-gradient(to right, var(--accent-primary), var(--accent-secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 0 8px rgba(97, 218, 251, 0.6);
            position: relative;
            z-index: 1;
        }

        .balance-glow {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            background: linear-gradient(135deg, rgba(97, 218, 251, 0.1), rgba(94, 236, 179, 0.1));
            opacity: 0;
            transition: opacity 0.3s ease;
            mix-blend-mode: overlay;
            z-index: 0;
        }

        .balance-wrapper:hover .balance-pill {
            box-shadow: 0 0 15px rgba(97, 218, 251, 0.5), 0 0 30px rgba(94, 236, 179, 0.3);
            transform: translateY(-2px) scale(1.02);
        }

        .balance-wrapper:hover .balance-glow {
            opacity: 1;
        }

        .balance-wrapper:active .balance-pill {
            transform: translateY(1px) scale(0.98);
            box-shadow: 0 0 8px rgba(97, 218, 251, 0.4);
        }

        .balance-updated {
            animation: flash-update 1.5s ease;
        }

        @keyframes flash-update {
            0%, 100% {
                box-shadow: 0 0 10px rgba(97, 218, 251, 0.3);
            }
            25% {
                box-shadow: 0 0 20px rgba(97, 218, 251, 0.7), 0 0 30px rgba(94, 236, 179, 0.5);
            }
            50% {
                box-shadow: 0 0 25px rgba(97, 218, 251, 0.8), 0 0 35px rgba(94, 236, 179, 0.6);
            }
            75% {
                box-shadow: 0 0 20px rgba(97, 218, 251, 0.7), 0 0 30px rgba(94, 236, 179, 0.5);
            }
        }

        /* Responsive styling for balance display */
        @media (max-width: 768px) {
            .stats-summary div:first-child {
                flex-direction: column;
                gap: 20px;
            }

            .balance-container {
                border-left: none !important;
                border-top: 1px solid var(--border-color);
                padding-left: 0 !important;
                padding-top: 20px;
                width: 100%;
                display: flex;
                justify-content: center;
            }
        }
    </style>
</body>
</html>
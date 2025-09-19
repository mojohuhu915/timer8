<?php
// timer_details.php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$timer_name_url = isset($_GET['timer_name']) ? $_GET['timer_name'] : null;

// Database connection details (from setup_db.php)
$db_host = 'localhost';
$db_name = 'mcgkxyz_timer_app';
$db_user = 'mcgkxyz_masterpop'; // Assuming admin_user is the correct user for general operations
$db_pass = 'aA0109587045';
$db_charset = 'utf8mb4';

$pdo = null;
$error_message = '';
$logs_by_day = [];
$total_hours_calculated = 0;
$actual_timer_name_from_db = 'N/A';

if ($timer_name_url) {
    try {
        $dsn = "mysql:host=$db_host;dbname=$db_name;charset=$db_charset";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        $pdo = new PDO($dsn, $db_user, $db_pass, $options);

        // First, get the timer ID, actual name, and status info from the timers table
        $stmt_timer = $pdo->prepare("SELECT id, name, is_running, start_time FROM timers WHERE name = :timer_name_url");
        $stmt_timer->bindParam(':timer_name_url', $timer_name_url);
        $stmt_timer->execute();
        $timer_info = $stmt_timer->fetch();

        if ($timer_info) {
            $current_timer_id = $timer_info['id'];
            $actual_timer_name_from_db = htmlspecialchars($timer_info['name']);
            $is_running = $timer_info['is_running'];
            $start_time = $timer_info['start_time'];

            // Initialize logs array
            $logs_by_day = [];

            // Fetch logs for this timer_id
            $stmt_logs = $pdo->prepare(
                "SELECT session_start_time, session_end_time, duration_seconds
                 FROM timer_logs
                 WHERE timer_id = :timer_id
                 ORDER BY DATE(session_start_time) DESC, session_start_time DESC"
            );
            $stmt_logs->bindParam(':timer_id', $current_timer_id, PDO::PARAM_INT);
            $stmt_logs->execute();

            $total_duration_seconds = 0;
            while ($row = $stmt_logs->fetch()) {
                // Instead of using log_date, extract the date part from session_start_time
                $start_time_log = $row['session_start_time'];
                // Extract just the date part (YYYY-MM-DD) from the datetime
                $derived_date = date('Y-m-d', strtotime($start_time_log));

                $logs_by_day[$derived_date][] = [
                    'start' => $row['session_start_time'],
                    'end'   => $row['session_end_time'],
                    'duration' => $row['duration_seconds'],
                    'is_ongoing' => false
                ];
                $total_duration_seconds += (int)$row['duration_seconds'];
            }
            $total_hours_calculated = $total_duration_seconds / 3600;

            // If timer is currently running, add the current session to today's logs at the beginning
            if ($is_running && $start_time) {
                $today_date = date('Y-m-d');
                // Ensure today's date exists in the array
                if (!isset($logs_by_day[$today_date])) {
                    $logs_by_day[$today_date] = [];
                }
                // Add ongoing session at the beginning of today's logs
                array_unshift($logs_by_day[$today_date], [
                    'start' => $start_time,
                    'end' => null, // null indicates ongoing session
                    'duration' => null,
                    'is_ongoing' => true
                ]);
            }

        } else {
            $error_message = "Timer with name '" . htmlspecialchars($timer_name_url) . "' not found.";
            $actual_timer_name_from_db = htmlspecialchars($timer_name_url); // Keep URL name for title if not found
        }

    } catch (PDOException $e) {
        $error_message = "Database error: " . $e->getMessage();
        // Keep URL name for title in case of DB error before fetching actual name
        $actual_timer_name_from_db = $timer_name_url ? htmlspecialchars($timer_name_url) : 'Error';
    }
} else {
    $error_message = "No timer specified.";
    $actual_timer_name_from_db = 'No Timer Specified';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Timer Details: <?php echo $actual_timer_name_from_db; ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            margin: 20px;
            background-color: #f8f9fa;
            color: #212529;
            line-height: 1.6;
        }
        .container {
            background-color: #fff;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.075);
            max-width: 1050px;
            margin: auto;
        }
        h1, h2 {
            color: #343a40;
            margin-top: 0;
        }
        h1 {
            font-size: 2rem;
            margin-bottom: 20px;
        }
        h2 {
            font-size: 1.5rem;
            margin-bottom: 15px;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 5px;
        }
        a {
            color: #007bff;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }
        .title-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .title-row h1 {
            margin: 0;
        }
        .title-row .total-hours {
            margin: 0;
            font-size: 1.2em;
            font-weight: bold;
            color: #28a745;
        }
        .stats-section, .logs-section {
            margin-bottom: 30px;
        }
        #daily-logs-container {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            width: 100%;
        }
        .daily-summary {
            margin-bottom: 15px;
            padding: 15px;
            background-color: #eef1f4;
            border-radius: 6px;
            border-left: 4px solid #007bff;
            box-sizing: border-box;
        }
        .daily-summary h3 {
            margin-top: 0;
            margin-bottom: 5px;
            font-size: 0.85rem;
            color: #0056b3;
            background-color: rgba(0, 123, 255, 0.1);
            padding: 5px 4px;
            border-radius: 3px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .daily-summary h3 .date {
            font-weight: bold;
        }
        .daily-summary h3 .hours-value {
            color: #e83e8c;
            font-weight: bold;
            background-color: rgba(232, 62, 140, 0.1);
            padding: 2px 3px;
            border-radius: 3px;
            font-size: 0.8rem;
        }
        .log-entry {
            margin-bottom: 6px;
            padding: 6px 8px;
            background-color: #fdfdff;
            border-radius: 4px;
            font-size: 0.9rem;
            border: 1px solid #dee2e6;
            position: relative;
            padding-left: 24px;
        }
        .log-entry::before {
            content: "•";
            position: absolute;
            left: 10px;
            color: #007bff;
            font-size: 16px;
            font-weight: bold;
        }
        .log-entry.ongoing {
            background-color: #d4edda;
            border: 2px solid #28a745;
            border-left: 4px solid #28a745;
            animation: pulse 2s infinite;
        }
        .log-entry.ongoing::before {
            content: "🟢";
            font-size: 10px;
        }
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(40, 167, 69, 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(40, 167, 69, 0); }
            100% { box-shadow: 0 0 0 0 rgba(40, 167, 69, 0); }
        }
        .ongoing-text {
            color: #155724;
            font-weight: bold;
        }
        .total-hours {
            font-size: 1.5em;
            font-weight: bold;
            color: #28a745;
        }

        .error-message {
            color: #dc3545;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            padding: 10px 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .no-logs {
            color: #6c757d;
            font-style: italic;
        }
        /* Add styling for hours value */
        .hours-value {
            color: #e83e8c;
            font-weight: bold;
        }

        /* Media queries for responsive layout */
        @media (max-width: 1200px) {
            #daily-logs-container {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        /* Tablets and medium-sized devices */
        @media (max-width: 768px) {
            .container {
                padding: 10px;
                width: 100%;
                box-sizing: border-box;
            }
            .title-row {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            .title-row h1 {
                font-size: 1.6rem;
            }
            .title-row .total-hours {
                font-size: 1.1em;
            }
            .log-entry.ongoing::before {
                font-size: 8px;
            }
            #daily-logs-container {
                grid-template-columns: repeat(3, 1fr);
                gap: 5px;
                width: 100%;
                box-sizing: border-box;
            }
            .daily-summary {
                padding: 8px 6px;
                width: 100%;
                box-sizing: border-box;
                margin-bottom: 5px;
            }
            .daily-summary h3 {
                font-size: 0.75rem;
                padding: 4px 3px;
                flex-direction: column;
                align-items: flex-start;
            }
            .daily-summary h3 .date {
                margin-bottom: 3px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                max-width: 100%;
            }
            .daily-summary h3 .hours-value {
                font-size: 0.7rem;
                padding: 1px 3px;
                align-self: flex-end;
            }
            .log-entry {
                font-size: 0.7rem;
                padding: 4px 6px 4px 22px;
                margin-bottom: 3px;
                word-break: break-word;
            }
            .log-entry::before {
                left: 8px;
            }
        }

        /* Small mobile devices */
        @media (max-width: 576px) {
            .container {
                padding: 8px;
            }
            #daily-logs-container {
                grid-template-columns: repeat(3, 1fr);
                gap: 4px;
            }
            .daily-summary {
                padding: 6px 4px;
            }
            .daily-summary h3 {
                font-size: 0.7rem;
                padding: 3px 2px;
            }
            .daily-summary h3 .hours-value {
                font-size: 0.65rem;
            }
            .log-entry {
                font-size: 0.65rem;
                padding: 3px 4px 3px 18px;
                margin-bottom: 2px;
            }
            .log-entry::before {
                left: 6px;
                font-size: 14px;
            }
            .log-entry.ongoing::before {
                font-size: 7px;
            }
        }

        /* Very small mobile devices */
        @media (max-width: 400px) {
            h1 {
                font-size: 1.4rem;
                margin-bottom: 10px;
            }
            .total-hours {
                font-size: 1.3em;
            }
            #daily-logs-container {
                gap: 3px;
            }
            .daily-summary {
                padding: 5px 3px;
            }
            .daily-summary h3 {
                font-size: 0.65rem;
                padding: 2px;
            }
            .daily-summary h3 .hours-value {
                font-size: 0.6rem;
                padding: 1px 2px;
            }
            .log-entry {
                font-size: 0.6rem;
                padding: 2px 3px 2px 16px;
                margin-bottom: 2px;
            }
            .log-entry::before {
                left: 5px;
                font-size: 12px;
            }
            .log-entry.ongoing::before {
                font-size: 6px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <p class="back-link"><a href="index.php">&laquo; Back to Timers</a></p>
        <div class="title-row">
            <h1>Timer Details: <?php echo $actual_timer_name_from_db; ?></h1>
            <p class="total-hours">Total Hours: <?php echo number_format($total_hours_calculated, 2); ?> h</p>
        </div>

        <?php if ($error_message): ?>
            <p class="error-message"><?php echo $error_message; ?></p>
        <?php else: ?>

            <div class="logs-section">
                <div id="daily-logs-container">
                    <?php if (empty($logs_by_day)): ?>
                        <p class="no-logs">No logs found for this timer.</p>
                    <?php else: ?>
                        <?php foreach ($logs_by_day as $date => $logs): ?>
                            <div class="daily-summary">
                                <?php
                                    $daily_total_seconds = 0;
                                    foreach ($logs as $log) {
                                        // Only add completed sessions to the daily total
                                        if (!isset($log['is_ongoing']) || !$log['is_ongoing']) {
                                            $daily_total_seconds += (int)$log['duration'];
                                        }
                                    }
                                    $daily_total_hours = $daily_total_seconds / 3600;

                                    // Check if the date is valid before formatting
                                    $display_date = "Invalid Date";
                                    if ($date && $date !== '0000-00-00') {
                                        $timestamp = strtotime($date);
                                        if ($timestamp !== false && $timestamp > 0) {
                                            // Changed format to "20 May, 2025" as requested
                                            $display_date = date("j F, Y", $timestamp);
                                        } else {
                                            // Fallback for dates strtotime might not parse well, though YYYY-MM-DD should be fine
                                            $display_date = $date . " (Unable to format)";
                                        }
                                    } else if ($date === '0000-00-00') {
                                        $display_date = "Logs with Undated Entries";
                                    }
                                ?>
                                <h3>
                                    <span class="date"><?php echo $display_date; ?></span>
                                    <span class="hours-value"><?php echo number_format($daily_total_hours, 2); ?> h</span>
                                </h3>
                                <?php foreach ($logs as $log): ?>
                                    <?php if (isset($log['is_ongoing']) && $log['is_ongoing']): ?>
                                        <div class="log-entry ongoing">
                                            <span class="ongoing-text">
                                                <?php
                                                // Convert UTC start time to local timezone for display
                                                $utc_start = new DateTime($log['start'], new DateTimeZone('UTC'));
                                                $utc_start->setTimezone(new DateTimeZone(date_default_timezone_get()));
                                                echo $utc_start->format("g:i:s A");
                                                ?> - ONGOING
                                                (<span id="ongoing-duration-<?php echo $derived_date; ?>">Calculating...</span>)
                                            </span>
                                        </div>
                                    <?php else: ?>
                                        <div class="log-entry">
                                            <?php echo date("g:i:s A", strtotime($log['start'])); ?> - <?php echo date("g:i:s A", strtotime($log['end'])); ?>
                                            (<?php echo number_format($log['duration'] / 3600, 2); ?> hrs)
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($is_running && $start_time): ?>
    <script>
        // JavaScript to update ongoing duration in real-time
        function updateOngoingDuration() {
            // Parse the UTC start time correctly
            const startTimeUTC = '<?php echo $start_time; ?>'; // This is UTC time from database
            const startTime = new Date(startTimeUTC.replace(' ', 'T') + 'Z'); // Add 'Z' to indicate UTC
            const now = new Date();
            const elapsedMs = now - startTime;

            // Calculate elapsed time for current session only
            const totalHours = elapsedMs / (1000 * 60 * 60);
            const formattedDuration = totalHours.toFixed(2) + ' hrs';

            const ongoingElements = document.querySelectorAll('[id^="ongoing-duration-"]');
            ongoingElements.forEach(element => {
                element.textContent = formattedDuration;
            });
        }

        // Update immediately and then every second
        updateOngoingDuration();
        setInterval(updateOngoingDuration, 1000);
    </script>
    <?php endif; ?>
</body>
</html>

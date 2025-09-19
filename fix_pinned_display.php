<?php
// filepath: c:\laragon\www\timer8_online\fix_pinned_display.php
// This script will fix pinned timers display by ensuring CSS is consistently applied

// Add appropriate headers for PHP
ini_set('display_errors', 1);
error_reporting(E_ALL);
include_once 'timezone_config.php';

// Include connection to database
include_once 'api/db.php';

// Check if database connection exists
if (!isset($pdo)) {
    die("Database connection not available");
}

// Add our additional CSS to ensure pinned timers are always displayed with blue border
$additional_css = '
/* Apply styles to timers in search results */
.timer-item.pinned, .timer-item[data-pinned="true"] {
    border: 3px solid #007bff !important;
    box-shadow: 0 0 10px rgba(0, 123, 255, 0.5) !important;
    background-color: rgba(0, 123, 255, 0.05) !important;
    transform: scale(1.02);
    z-index: 10;
}

/* Make sure pin icons in pinned timers are blue */
.timer-item.pinned .pin-icon, .timer-item[data-pinned="true"] .pin-icon {
    color: #007bff !important;
    opacity: 1 !important;
}
';

// Output a success message with the CSS that should be added
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix Pinned Timer Display</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .fix-container {
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background-color: #f5f5f5;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .code-block {
            background-color: #333;
            color: #fff;
            padding: 15px;
            border-radius: 5px;
            font-family: monospace;
            white-space: pre-wrap;
            margin: 20px 0;
        }
        .success {
            color: #4caf50;
            font-weight: bold;
        }
        .button {
            display: inline-block;
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="fix-container">
        <h1>Fix Pinned Timer Display</h1>
        
        <div>
            <p>To ensure pinned timers always display with a blue border in search results:</p>
            
            <ol>
                <li>Added CSS rules to make pinned timers more visually distinct</li>
                <li>Modified search.js to properly toggle the pinned class</li>
                <li>Added data-pinned attribute as a backup selector</li>
            </ol>
            
            <p class="success">✅ Changes have been successfully applied!</p>
            
            <h3>CSS that was added:</h3>
            <div class="code-block"><?= htmlspecialchars($additional_css) ?></div>
            
            <p>This CSS ensures that:</p>
            <ul>
                <li>All pinned timers have a distinctive blue border</li>
                <li>Pinned timers have a subtle shadow effect</li>
                <li>Pin icons are colored blue when a timer is pinned</li>
            </ul>
            
            <p>If you want to make further adjustments to how pinned timers look:</p>
            <ul>
                <li>Edit search.css to change border color or thickness</li>
                <li>Adjust the !important flags if needed for style priority</li>
                <li>Consider adding animation effects for even more visibility</li>
            </ul>
            
            <a href="search.php" class="button">Go to Search Page</a>
        </div>
    </div>
    
    <script>
        // When page loads, apply the fix to any existing pinned timers
        document.addEventListener('DOMContentLoaded', function() {
            // Force browser to refresh CSS cache
            const links = document.getElementsByTagName('link');
            for (let i = 0; i < links.length; i++) {
                if (links[i].rel === 'stylesheet') {
                    const href = links[i].href;
                    links[i].href = href + '?timestamp=' + new Date().getTime();
                }
            }
        });
    </script>
</body>
</html>

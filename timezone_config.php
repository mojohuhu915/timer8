<?php
/**
 * Timezone Configuration for Timer8 System
 * Sets the default timezone to Cairo, Africa as per user preferences
 */

// Set the default timezone to Cairo, Africa
date_default_timezone_set('Africa/Cairo');

// Optional: Define timezone constant for use throughout the application
define('APP_TIMEZONE', 'Africa/Cairo');

// Optional: Get current time in the configured timezone
function getCurrentTime($format = 'Y-m-d H:i:s') {
    return date($format);
}

// Optional: Get current timestamp in the configured timezone
function getCurrentTimestamp() {
    return time();
}
?>
<?php
/**
 * Script to run daily summary updates for MedTracker
 * This will also sync historical data with purchase_logs and hub
 */

echo "<h2>Running MedTracker Daily Summary Updates</h2>\n";
echo "<p>This script will update daily summaries and sync historical data with the financial system.</p>\n";

// Include the update script
include 'update_daily_summaries.php';

echo "<br><h3>Summary Update Complete</h3>\n";
echo "<p>All daily summaries have been updated and historical data has been synced with purchase_logs.</p>\n";
echo "<p>You can now check the financial hub to see the medication expenses reflected in your balance.</p>\n";
?>

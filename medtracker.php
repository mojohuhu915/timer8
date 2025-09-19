<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meds3 - Medication Tracking System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="css/medtracker.css">
    <!-- Font imports -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Orbitron:wght@700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="container">
        <?php
        include_once 'timezone_config.php';
        include 'includes/header_nav.php';
        ?>



        <!-- Take Medications Section -->
        <section class="medtracker-section">
            <h2>Take Medications</h2>

            <div class="medication-controls">
                <div class="visibility-controls">
                    <label class="checkbox-label">
                        <input type="checkbox" id="show-visibility-buttons" />
                        <span class="checkmark"></span>
                        Show hide/unhide buttons
                    </label>
                </div>



                <div class="search-controls">
                    <div class="search-input-container">
                        <input type="text" id="medication-search" placeholder="🔍 Quick search medications..." />
                        <button id="clear-search-btn" class="btn btn-secondary btn-small" style="display: none;">✕ Clear</button>
                    </div>
                </div>

                <div class="add-medication-controls">
                    <button id="add-medication-btn" class="btn btn-primary">
                        ➕ Add New Medication
                    </button>
                    <button id="edit-prices-btn" class="btn btn-secondary" onclick="window.location.href='meds3_prices.php'">
                        💰 Edit Prices
                    </button>
                </div>
            </div>

            <div id="medication-buttons" class="medication-buttons">
                <div class="loading">Loading medications...</div>
            </div>

            <div class="action-buttons">
                <button id="take-selected-btn" class="btn btn-success" disabled>
                    Select medications to take
                </button>
            </div>
        </section>

        <!-- Daily Records Section -->
        <section class="medtracker-section">
            <h2>Daily Medication Records</h2>

            <div id="daily-records-content" class="daily-records">
                <div class="loading">Loading daily records...</div>
            </div>
        </section>
    </div>

    <!-- JavaScript -->
    <script src="js/common.js"></script>
    <script src="js/modal.js"></script>
    <script src="js/new_stop_all_button.js"></script>
    <script src="js/medtracker.js"></script>
</body>
</html>

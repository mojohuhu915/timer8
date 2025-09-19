<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Medication Prices - Meds3</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="css/medtracker.css">
    <!-- Font imports -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Orbitron:wght@700&display=swap" rel="stylesheet">
    <style>
        /* Price editing specific styles */
        .price-edit-container {
            background-color: var(--bg-medium);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: var(--shadow-sm);
        }

        .price-edit-header {
            color: var(--accent-primary);
            font-size: 1.6em;
            font-weight: 700;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 2px solid var(--border-color);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .price-edit-header::before {
            content: "💰";
            font-size: 1.3em;
        }

        .medication-price-card {
            background: linear-gradient(135deg, var(--bg-light), var(--bg-medium));
            border: 2px solid var(--border-color);
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .medication-price-card:hover {
            border-color: var(--accent-primary);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
            transform: translateY(-1px);
        }

        .medication-name {
            font-weight: 700;
            color: var(--text-primary);
            font-size: 1.2em;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .current-price-badge {
            background: linear-gradient(135deg, var(--accent-warning), #ffa726);
            color: var(--bg-dark);
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 0.75em;
            font-weight: 600;
            box-shadow: 0 1px 2px rgba(255, 193, 7, 0.3);
            border: 1px solid rgba(255, 193, 7, 0.5);
        }

        .price-fields {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }

        .field-group {
            display: flex;
            flex-direction: column;
            position: relative;
        }

        .field-label {
            font-size: 0.9em;
            color: var(--text-primary);
            margin-bottom: 6px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .field-input {
            padding: 12px 16px;
            border: 2px solid var(--border-color);
            border-radius: 6px;
            background-color: var(--bg-light);
            color: var(--text-primary);
            font-size: 1.1em;
            font-weight: 500;
            transition: all 0.2s ease;
            min-height: 48px;
            box-sizing: border-box;
        }

        .field-input:focus {
            outline: none;
            border-color: var(--accent-primary);
            box-shadow: 0 0 0 3px rgba(97, 218, 251, 0.2);
            background-color: var(--bg-medium);
        }

        .field-input::placeholder {
            color: var(--text-secondary);
            opacity: 0.7;
            font-weight: 400;
        }

        .field-input.has-data {
            border-color: var(--accent-success);
            background-color: rgba(94, 236, 179, 0.05);
        }

        .field-input.needs-data {
            border-color: var(--accent-warning);
            background-color: rgba(255, 193, 7, 0.05);
        }

        .field-input.needs-data:focus {
            border-color: var(--accent-primary);
            background-color: var(--bg-medium);
        }

        .calculated-price {
            background: linear-gradient(135deg, var(--bg-dark), #1a1a2e);
            border: 2px solid var(--accent-success);
            border-radius: 6px;
            padding: 12px 16px;
            color: var(--accent-success);
            font-weight: 700;
            text-align: center;
            font-family: 'SF Mono', SFMono-Regular, monospace;
            font-size: 1.2em;
            box-shadow: 0 0 8px rgba(94, 236, 179, 0.3);
            min-height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .save-button {
            background: linear-gradient(135deg, var(--accent-success), #4caf50);
            color: var(--bg-dark);
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 1em;
            min-height: 40px;
            box-shadow: 0 2px 6px rgba(94, 236, 179, 0.3);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 10px;
            width: 100%;
        }

        .save-button:hover {
            background: linear-gradient(135deg, var(--accent-primary), #4fc3f7);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(97, 218, 251, 0.4);
        }

        .save-button:disabled {
            background: linear-gradient(135deg, var(--text-secondary), #666);
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .save-status {
            margin-left: 15px;
            font-size: 1em;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .save-status.success {
            color: var(--accent-success);
        }

        .save-status.success::before {
            content: "✅";
        }

        .save-status.error {
            color: var(--accent-danger);
        }

        .save-status.error::before {
            content: "❌";
        }

        .back-navigation {
            margin-bottom: 25px;
        }

        .back-button {
            background: linear-gradient(135deg, var(--bg-medium), var(--bg-light));
            color: var(--text-primary);
            border: 2px solid var(--border-color);
            padding: 12px 20px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            font-size: 1.1em;
            transition: all 0.3s ease;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .back-button:hover {
            background: linear-gradient(135deg, var(--accent-primary), #4fc3f7);
            color: var(--bg-dark);
            border-color: var(--accent-primary);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(97, 218, 251, 0.3);
        }

        .exchange-rate-info {
            background: linear-gradient(135deg, var(--bg-dark), #1a1a2e);
            border: 2px solid var(--accent-warning);
            border-radius: 8px;
            padding: 18px;
            margin-bottom: 25px;
            text-align: center;
            color: var(--text-primary);
            font-size: 1.1em;
            font-weight: 500;
            box-shadow: 0 0 12px rgba(255, 193, 7, 0.2);
        }

        .exchange-rate-value {
            color: var(--accent-warning);
            font-weight: 700;
            font-family: 'SF Mono', SFMono-Regular, monospace;
            font-size: 1.2em;
            text-shadow: 0 0 4px rgba(255, 193, 7, 0.5);
        }

        /* Loading and status states */
        .loading {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 15px;
            padding: 60px 20px;
            color: var(--text-primary);
            font-size: 1.1em;
            font-weight: 500;
        }

        .loading-spinner {
            font-size: 2em;
            animation: spin 2s linear infinite;
        }

        .loading-text {
            color: var(--text-secondary);
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .no-data {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-secondary);
            background: linear-gradient(135deg, var(--bg-light), var(--bg-medium));
            border: 2px dashed var(--border-color);
            border-radius: 12px;
            font-size: 1.2em;
            font-weight: 500;
        }

        .no-data::before {
            content: "📭";
            display: block;
            font-size: 3em;
            margin-bottom: 15px;
        }

        .error {
            text-align: center;
            padding: 40px 20px;
            color: var(--accent-danger);
            background: linear-gradient(135deg, rgba(220, 53, 69, 0.1), rgba(220, 53, 69, 0.05));
            border: 2px solid var(--accent-danger);
            border-radius: 8px;
            font-size: 1.1em;
            font-weight: 600;
        }

        .error::before {
            content: "⚠️";
            display: block;
            font-size: 2em;
            margin-bottom: 10px;
        }

        /* Search section styles */
        .search-section {
            background: linear-gradient(135deg, var(--bg-light), var(--bg-medium));
            border: 2px solid var(--border-color);
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .search-header {
            color: var(--accent-primary);
            font-size: 1.4em;
            font-weight: 700;
            margin-bottom: 20px;
            text-align: center;
        }

        .search-controls {
            display: flex;
            gap: 15px;
            align-items: center;
            margin-bottom: 20px;
        }

        .search-input {
            flex: 1;
            padding: 15px 20px;
            border: 2px solid var(--border-color);
            border-radius: 8px;
            background-color: var(--bg-light);
            color: var(--text-primary);
            font-size: 1.2em;
            font-weight: 500;
            transition: all 0.3s ease;
            min-height: 50px;
            box-sizing: border-box;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--accent-primary);
            box-shadow: 0 0 0 3px rgba(97, 218, 251, 0.2);
            background-color: var(--bg-medium);
        }

        .search-input::placeholder {
            color: var(--text-secondary);
            opacity: 0.8;
        }

        .clear-search-btn {
            background: linear-gradient(135deg, var(--accent-danger), #e57373);
            color: white;
            border: none;
            padding: 15px 20px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 1em;
            min-height: 50px;
            white-space: nowrap;
        }

        .clear-search-btn:hover {
            background: linear-gradient(135deg, #d32f2f, #c62828);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(211, 47, 47, 0.3);
        }



        .search-results {
            min-height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-secondary);
            font-size: 1.1em;
            font-style: italic;
            background: var(--bg-dark);
            border: 1px dashed var(--border-color);
            border-radius: 6px;
            padding: 20px;
        }

        .search-results.has-results {
            background: transparent;
            border: none;
            padding: 0;
            display: block;
        }

        .search-results-header {
            background: var(--bg-dark);
            color: var(--accent-success);
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 15px;
            text-align: center;
            font-weight: 600;
            font-size: 1.1em;
        }

        /* Mobile responsive styles */
        @media (max-width: 768px) {
            .price-fields {
                grid-template-columns: 1fr;
                gap: 10px;
            }

            .medication-name {
                font-size: 1em;
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
            }

            .price-edit-container {
                padding: 15px;
            }

            .search-section {
                padding: 20px;
            }

            .search-controls {
                flex-direction: column;
                gap: 10px;
            }

            .search-input {
                font-size: 16px; /* Prevent zoom on iOS */
                padding: 15px 20px;
                min-height: 50px;
            }

            .clear-search-btn {
                width: 100%;
                padding: 15px;
                font-size: 1.1em;
            }

            .field-input {
                font-size: 16px; /* Prevent zoom on iOS */
                padding: 12px 15px; /* Larger touch targets */
            }

            .save-button {
                padding: 12px 20px;
                font-size: 1em;
                min-height: 44px; /* iOS recommended touch target */
            }

            .medication-price-card {
                padding: 10px;
                margin-bottom: 10px;
            }

            .back-button {
                padding: 12px 20px;
                font-size: 1em;
            }

            .exchange-rate-info {
                padding: 15px;
                font-size: 1em;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 10px;
            }

            .price-edit-header {
                font-size: 1.2em;
            }

            .medication-price-card {
                padding: 10px;
            }

            .field-input {
                padding: 15px;
                font-size: 16px;
            }

            .save-button {
                width: 100%;
                padding: 15px;
                font-size: 1.1em;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <?php
        include_once 'timezone_config.php';
        include 'includes/header_nav.php';
        ?>

        <div class="back-navigation">
            <a href="medtracker.php" class="back-button">
                ← Back to Medication Tracker
            </a>
        </div>

        <div class="price-edit-container">
            <h2 class="price-edit-header">Edit Medication Prices</h2>

            <div class="exchange-rate-info" id="exchange-rate-info">
                <span>Current Exchange Rate: 1 USD = </span>
                <span class="exchange-rate-value" id="current-exchange-rate">Loading...</span>
                <span> EGP</span>
                <br>
                <small>You can update the exchange rate in <a href="difficulty.php" style="color: var(--accent-primary);">Difficulty Settings</a></small>
            </div>

            <!-- Search Section -->
            <div class="search-section">
                <h3 class="search-header">🔍 Search for Medication to Edit Price</h3>
                <div class="search-controls">
                    <input type="text" id="medication-search" class="search-input"
                           placeholder="Type medication name to search..."
                           autocomplete="off">
                    <button id="clear-search" class="clear-search-btn" style="display: none;">
                        ✖️ Clear
                    </button>
                </div>
                <div id="search-results" class="search-results"></div>
            </div>

            <div id="medications-list" style="display: none;">
                <!-- Medications will be loaded here when searched -->
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script src="js/common.js"></script>
    <script src="js/modal.js"></script>
    <script src="js/new_stop_all_button.js"></script>
    <script>
        let currentExchangeRate = 50.7; // Default fallback

        let allMedications = [];
        let searchTimeout = null;

        document.addEventListener('DOMContentLoaded', function() {
            loadExchangeRate();
            loadAllMedications();
            setupSearchFunctionality();
        });

        async function loadExchangeRate() {
            try {
                const response = await fetch('api/exchange_rate_handler.php?action=get_rate');
                const data = await response.json();
                if (data.status === 'success' && data.rate) {
                    currentExchangeRate = parseFloat(data.rate);
                    document.getElementById('current-exchange-rate').textContent = currentExchangeRate.toFixed(2);
                }
            } catch (error) {
                console.error('Error loading exchange rate:', error);
                document.getElementById('current-exchange-rate').textContent = currentExchangeRate.toFixed(2);
            }
        }

        async function loadAllMedications() {
            try {
                const response = await fetch('api/medtracker_api.php?action=get_medications&include_hidden=true');

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }

                const data = await response.json();

                if (data.success && data.medications) {
                    allMedications = data.medications;
                    console.log(`Loaded ${allMedications.length} medications for search`);
                    updateSearchPlaceholder();
                } else {
                    showSearchError('Failed to load medications: ' + (data.message || 'Unknown error'));
                }
            } catch (error) {
                console.error('Error loading medications:', error);
                showSearchError('Network error loading medications. Please check your connection and try refreshing the page.');
            }
        }

        function updateSearchPlaceholder() {
            const searchInput = document.getElementById('medication-search');
            const searchResults = document.getElementById('search-results');

            if (allMedications.length > 0) {
                searchInput.placeholder = `Search among ${allMedications.length} medications...`;
                searchResults.innerHTML = `💊 ${allMedications.length} medications loaded. Start typing to search...`;
            } else {
                searchInput.placeholder = 'No medications found...';
                searchResults.innerHTML = '❌ No medications available for price editing.';
            }
        }

        function showSearchError(message) {
            const searchResults = document.getElementById('search-results');
            searchResults.innerHTML = `<div class="error">${message}</div>`;
        }

        function setupSearchFunctionality() {
            const searchInput = document.getElementById('medication-search');
            const clearButton = document.getElementById('clear-search');
            const searchResults = document.getElementById('search-results');
            const medicationsList = document.getElementById('medications-list');

            // Search input event listener
            searchInput.addEventListener('input', function() {
                const query = this.value.trim();

                // Clear previous timeout
                if (searchTimeout) {
                    clearTimeout(searchTimeout);
                }

                // Show/hide clear button
                if (query.length > 0) {
                    clearButton.style.display = 'block';
                } else {
                    clearButton.style.display = 'none';
                    clearSearch();
                    return;
                }

                // Debounce search
                searchTimeout = setTimeout(() => {
                    performSearch(query);
                }, 300);
            });

            // Clear button event listener
            clearButton.addEventListener('click', function() {
                searchInput.value = '';
                clearButton.style.display = 'none';
                clearSearch();
                searchInput.focus();
            });

            // Enter key to focus on first result
            searchInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    const firstInput = medicationsList.querySelector('.field-input');
                    if (firstInput) {
                        firstInput.focus();
                    }
                }
            });
        }

        function performSearch(query) {
            const searchResults = document.getElementById('search-results');
            const medicationsList = document.getElementById('medications-list');

            if (query.length < 2) {
                searchResults.innerHTML = '💊 Type at least 2 characters to search...';
                medicationsList.style.display = 'none';
                return;
            }

            // Filter medications
            const filteredMeds = allMedications.filter(med =>
                med.name.toLowerCase().includes(query.toLowerCase()) ||
                (med.ingredient && med.ingredient.toLowerCase().includes(query.toLowerCase()))
            );

            if (filteredMeds.length === 0) {
                searchResults.innerHTML = `❌ No medications found matching "${query}"`;
                medicationsList.style.display = 'none';
                return;
            }

            // Show results
            searchResults.innerHTML = `
                <div class="search-results-header">
                    ✅ Found ${filteredMeds.length} medication${filteredMeds.length > 1 ? 's' : ''} matching "${query}"
                </div>
            `;
            searchResults.classList.add('has-results');

            renderMedications(filteredMeds);
            medicationsList.style.display = 'block';
        }

        function clearSearch() {
            const searchResults = document.getElementById('search-results');
            const medicationsList = document.getElementById('medications-list');

            searchResults.classList.remove('has-results');
            updateSearchPlaceholder();
            medicationsList.style.display = 'none';
        }

        function renderMedications(medications) {
            const container = document.getElementById('medications-list');

            if (medications.length === 0) {
                container.innerHTML = `
                    <div class="no-data">
                        No medications found.<br>
                        <small>Try a different search term.</small>
                    </div>
                `;
                return;
            }

            const html = medications.map(med => createMedicationCard(med)).join('');
            container.innerHTML = html;

            // Add event listeners for all input fields
            medications.forEach(med => {
                setupMedicationCard(med.id);
            });

            console.log(`Rendered ${medications.length} medications for price editing`);
        }

        function extractDosageFromName(medicationName) {
            // Extract dosage from medication name using comprehensive patterns
            const patterns = [
                // Standard mg patterns
                /(\d+(?:\.\d+)?)\s*mg(?:\s|$)/i,           // "25mg" or "25 mg"
                /(\d+(?:\.\d+)?)\s*milligram(?:s)?(?:\s|$)/i, // "25 milligram(s)"

                // mcg patterns (convert to mg)
                /(\d+(?:\.\d+)?)\s*mcg(?:\s|$)/i,          // "500mcg"
                /(\d+(?:\.\d+)?)\s*microgram(?:s)?(?:\s|$)/i, // "500 microgram(s)"
                /(\d+(?:\.\d+)?)\s*μg(?:\s|$)/i,           // "500μg"

                // IU patterns (International Units - common for vitamins)
                /(\d+(?:\.\d+)?)\s*iu(?:\s|$)/i,           // "1000iu"
                /(\d+(?:\.\d+)?)\s*i\.u\.(?:\s|$)/i,       // "1000 i.u."

                // Percentage patterns (for creams/solutions)
                /(\d+(?:\.\d+)?)\s*%(?:\s|$)/i,            // "1%" or "0.5%"

                // Gram patterns (convert to mg)
                /(\d+(?:\.\d+)?)\s*g(?:\s|$)/i,            // "1g"
                /(\d+(?:\.\d+)?)\s*gram(?:s)?(?:\s|$)/i,   // "1 gram(s)"

                // Decimal patterns with units
                /(\d*\.\d+)\s*mg(?:\s|$)/i,                // "0.5mg"
                /(\d*\.\d+)\s*mcg(?:\s|$)/i,               // "0.25mcg"

                // Fractional patterns
                /(\d+\/\d+)\s*mg(?:\s|$)/i,                // "1/2mg"

                // Multiple dosage patterns (take the first one)
                /(\d+(?:\.\d+)?)\s*(?:mg|mcg|μg)(?:\s*\/\s*\d+(?:\.\d+)?\s*(?:mg|mcg|μg))?/i
            ];

            for (let pattern of patterns) {
                const match = medicationName.match(pattern);
                if (match) {
                    let dosage = match[1];

                    // Handle fractional dosages
                    if (dosage.includes('/')) {
                        const [numerator, denominator] = dosage.split('/').map(parseFloat);
                        dosage = numerator / denominator;
                    } else {
                        dosage = parseFloat(dosage);
                    }

                    // Convert units to mg
                    const unitMatch = medicationName.match(/\d+(?:\.\d+)?\s*(mcg|microgram|μg|g|gram|iu|i\.u\.|%)/i);
                    if (unitMatch) {
                        const unit = unitMatch[1].toLowerCase();
                        if (unit.includes('mcg') || unit.includes('microgram') || unit === 'μg') {
                            dosage = dosage / 1000; // Convert mcg to mg
                        } else if (unit.includes('g') && !unit.includes('mg')) {
                            dosage = dosage * 1000; // Convert g to mg
                        }
                        // IU and % are kept as-is since they're different measurement systems
                    }

                    return dosage;
                }
            }
            return null;
        }

        function getSimilarMedicationSuggestions(medicationName) {
            // Find medications with similar names for smart suggestions
            const baseName = medicationName.replace(/\d+(?:\.\d+)?\s*(mg|mcg|milligram|microgram)/gi, '').trim();
            const similarMeds = allMedications.filter(med =>
                med.name.toLowerCase().includes(baseName.toLowerCase()) &&
                med.name !== medicationName &&
                (med.total_units_in_package || med.total_price_egp)
            );

            if (similarMeds.length > 0) {
                const avgPackage = similarMeds.reduce((sum, med) => sum + (parseFloat(med.total_units_in_package) || 0), 0) / similarMeds.length;
                const avgPrice = similarMeds.reduce((sum, med) => sum + (parseFloat(med.total_price_egp) || 0), 0) / similarMeds.length;
                return {
                    packageMg: avgPackage > 0 ? Math.round(avgPackage) : null,
                    priceEgp: avgPrice > 0 ? Math.round(avgPrice) : null
                };
            }
            return { packageMg: null, priceEgp: null };
        }

        function createMedicationCard(medication) {
            const currentPrice = medication.price_per_dose ? `$${parseFloat(medication.price_per_dose).toFixed(2)}` : 'No price';
            const totalPriceEgp = medication.total_price_egp || '';
            const totalMg = medication.total_units_in_package || '';

            // Auto-extract dosage from name
            const extractedDosage = extractDosageFromName(medication.name);
            const doseMg = medication.dosage_amount || extractedDosage || '';

            // Get smart suggestions
            const suggestions = getSimilarMedicationSuggestions(medication.name);

            return `
                <div class="medication-price-card" data-med-id="${medication.id}">
                    <div class="medication-name">
                        💊 ${medication.name}
                        <span class="current-price-badge">${currentPrice}</span>
                    </div>

                    <div class="price-fields">
                        <div class="field-group">
                            <label class="field-label">
                                📦 Package mg ${totalMg ? '✅' : '❌'}
                            </label>
                            <input type="number" class="field-input total-mg ${totalMg ? 'has-data' : 'needs-data'}"
                                   value="${totalMg || (suggestions.packageMg || '')}" step="0.01" min="0"
                                   placeholder="${suggestions.packageMg ? `Suggested: ${suggestions.packageMg}` : 'e.g. 1000'}"
                                   title="Total mg in package">
                        </div>

                        <div class="field-group">
                            <label class="field-label">
                                💰 Price (EGP) ${totalPriceEgp ? '✅' : '❌'}
                            </label>
                            <input type="number" class="field-input total-price-egp ${totalPriceEgp ? 'has-data' : 'needs-data'}"
                                   value="${totalPriceEgp || (suggestions.priceEgp || '')}" step="0.01" min="0"
                                   placeholder="${suggestions.priceEgp ? `Suggested: ${suggestions.priceEgp}` : 'e.g. 150'}"
                                   title="Package price in EGP">
                        </div>

                        <div class="field-group">
                            <label class="field-label">
                                💊 Dose mg ${doseMg ? '✅' : '❌'}
                            </label>
                            <input type="number" class="field-input dose-mg ${doseMg ? 'has-data' : 'needs-data'}"
                                   value="${doseMg}" step="0.01" min="0"
                                   placeholder="e.g. 25"
                                   title="Mg per dose">
                        </div>

                        <div class="field-group">
                            <label class="field-label">
                                🧮 Price per dose (USD)
                            </label>
                            <div class="calculated-price" id="calculated-price-${medication.id}">
                                $0.00
                            </div>
                        </div>
                    </div>

                    <button class="save-button" onclick="saveMedicationPrice(${medication.id})">
                        💾 SAVE
                    </button>
                    <span class="save-status" id="save-status-${medication.id}"></span>
                </div>
            `;
        }

        function setupMedicationCard(medicationId) {
            const card = document.querySelector(`[data-med-id="${medicationId}"]`);
            if (!card) return;

            const totalMgInput = card.querySelector('.total-mg');
            const totalPriceEgpInput = card.querySelector('.total-price-egp');
            const doseMgInput = card.querySelector('.dose-mg');
            const calculatedPriceDiv = card.querySelector(`#calculated-price-${medicationId}`);

            // Calculate price whenever any input changes
            function calculatePrice() {
                const totalMg = parseFloat(totalMgInput.value) || 0;
                const totalPriceEgp = parseFloat(totalPriceEgpInput.value) || 0;
                const doseMg = parseFloat(doseMgInput.value) || 0;

                if (totalMg > 0 && totalPriceEgp > 0 && doseMg > 0 && currentExchangeRate > 0) {
                    // Formula: Price per dose (USD) = ((Total price in EGP ÷ EGP to USD exchange rate) ÷ Total mg) × Dose mg
                    const pricePerDose = ((totalPriceEgp / currentExchangeRate) / totalMg) * doseMg;
                    calculatedPriceDiv.textContent = `$${pricePerDose.toFixed(2)}`;
                    calculatedPriceDiv.style.color = 'var(--accent-success)';
                } else {
                    calculatedPriceDiv.textContent = '$0.00';
                    calculatedPriceDiv.style.color = 'var(--text-secondary)';
                }
            }

            // Add event listeners
            totalMgInput.addEventListener('input', calculatePrice);
            totalPriceEgpInput.addEventListener('input', calculatePrice);
            doseMgInput.addEventListener('input', calculatePrice);

            // Calculate initial price
            calculatePrice();
        }

        async function saveMedicationPrice(medicationId) {
            const card = document.querySelector(`[data-med-id="${medicationId}"]`);
            if (!card) return;

            const totalMg = parseFloat(card.querySelector('.total-mg').value) || 0;
            const totalPriceEgp = parseFloat(card.querySelector('.total-price-egp').value) || 0;
            const doseMg = parseFloat(card.querySelector('.dose-mg').value) || 0;
            const saveButton = card.querySelector('.save-button');
            const saveStatus = card.querySelector(`#save-status-${medicationId}`);

            // Validation
            if (totalMg <= 0 || totalPriceEgp <= 0 || doseMg <= 0) {
                showSaveStatus(saveStatus, 'Please fill in all fields with positive values', 'error');
                return;
            }

            // Disable button and show loading
            saveButton.disabled = true;
            saveButton.textContent = 'SAVING...';
            showSaveStatus(saveStatus, 'Saving...', '');

            try {
                const response = await fetch('api/medtracker_api.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams({
                        action: 'update_medication_price',
                        medication_id: medicationId,
                        total_mg: totalMg,
                        total_price_egp: totalPriceEgp,
                        dose_mg: doseMg
                    })
                });

                const data = await response.json();

                if (data.success) {
                    showSaveStatus(saveStatus, 'Saved successfully!', 'success');

                    // Update the current price badge
                    const priceBadge = card.querySelector('.current-price-badge');
                    if (data.price_per_dose) {
                        priceBadge.textContent = `$${parseFloat(data.price_per_dose).toFixed(2)}`;
                    }
                } else {
                    showSaveStatus(saveStatus, data.message || 'Failed to save', 'error');
                }
            } catch (error) {
                console.error('Error saving medication price:', error);
                showSaveStatus(saveStatus, 'Network error', 'error');
            } finally {
                // Re-enable button
                saveButton.disabled = false;
                saveButton.textContent = '💾 SAVE';
            }
        }

        function showSaveStatus(statusElement, message, type) {
            statusElement.textContent = message;
            statusElement.className = `save-status ${type}`;

            if (type === 'success') {
                setTimeout(() => {
                    statusElement.textContent = '';
                    statusElement.className = 'save-status';
                }, 3000);
            }
        }
    </script>
</body>
</html>

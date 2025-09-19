/**
 * MedTracker JavaScript - Handles medication tracking functionality
 */

class MedTracker {
    constructor() {
        this.selectedMedications = new Set();
        this.medications = [];
        this.currentPage = 1;
        this.currentExchangeRate = 50.7;
        this.showVisibilityButtons = false;
        this.showHiddenMedications = false;
        this.priceEditingMode = false;
        this.searchQuery = '';
        this.init();
    }

    init() {
        this.bindEvents();
        this.setupEventListeners();
        this.restoreToggleState();
        this.loadExchangeRate();
        this.loadMedications();
        this.loadDailyRecords();
    }

    bindEvents() {
        // Add medication button to open modal
        const addMedicationBtn = document.getElementById('add-medication-btn');
        if (addMedicationBtn) {
            addMedicationBtn.addEventListener('click', () => this.showAddMedicationModal());
        }

        // Take selected medications button
        const takeSelectedBtn = document.getElementById('take-selected-btn');
        if (takeSelectedBtn) {
            takeSelectedBtn.addEventListener('click', () => this.takeSelectedMedications());
        }


    }

    setupEventListeners() {
        // Fetch half-life button
        const fetchHalfLifeBtn = document.getElementById('fetch-half-life-btn');
        if (fetchHalfLifeBtn) {
            fetchHalfLifeBtn.addEventListener('click', () => this.fetchHalfLife());
        }

        // Show visibility buttons checkbox
        const showVisibilityButtonsCheckbox = document.getElementById('show-visibility-buttons');
        if (showVisibilityButtonsCheckbox) {
            showVisibilityButtonsCheckbox.addEventListener('change', (e) => {
                this.showVisibilityButtons = e.target.checked;
                this.saveToggleState();
                this.renderMedicationButtons();
            });
        }

        // Show hidden medications checkbox
        const showHiddenMedicationsCheckbox = document.getElementById('show-hidden-medications');
        if (showHiddenMedicationsCheckbox) {
            showHiddenMedicationsCheckbox.addEventListener('change', (e) => {
                this.showHiddenMedications = e.target.checked;
                this.saveToggleState();
                this.renderMedicationButtons();
            });
        }



        // Search functionality
        const searchInput = document.getElementById('medication-search');
        if (searchInput) {
            searchInput.addEventListener('input', (e) => {
                const newQuery = e.target.value.trim();
                const hadQuery = this.searchQuery.length > 0;
                const hasQuery = newQuery.length > 0;

                this.searchQuery = newQuery;

                // Reload medications if search state changed (to include/exclude hidden meds)
                if (hadQuery !== hasQuery) {
                    this.loadMedications();
                } else {
                    this.filterMedications();
                }

                this.updateClearButton();
            });
        }

        // Clear search button
        const clearSearchBtn = document.getElementById('clear-search-btn');
        if (clearSearchBtn) {
            clearSearchBtn.addEventListener('click', () => {
                this.clearSearch();
            });
        }

        // Price calculation inputs
        const totalPriceInput = document.getElementById('total_price_egp');
        const totalUnitsInput = document.getElementById('total_units_in_package');
        const dosageAmountInput = document.getElementById('dosage_amount');
        const dosageUnitSelect = document.getElementById('dosage_unit');

        if (totalPriceInput && totalUnitsInput && dosageAmountInput && dosageUnitSelect) {
            totalPriceInput.addEventListener('input', () => this.calculatePricePerDose());
            totalUnitsInput.addEventListener('input', () => this.calculatePricePerDose());
            dosageAmountInput.addEventListener('input', () => this.calculatePricePerDose());
            dosageUnitSelect.addEventListener('change', () => this.calculatePricePerDose());
        }

        // Pagination buttons
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('pagination-btn')) {
                const page = parseInt(e.target.dataset.page);
                this.loadDailyRecords(page);
            }

            // Visibility toggle buttons
            if (e.target.classList.contains('visibility-toggle')) {
                e.stopPropagation(); // Prevent medication selection
                const medId = parseInt(e.target.dataset.medId);
                // If it's a hide button, set visibility to 0 (hide)
                // If it's a show button, set visibility to 1 (show)
                const isVisible = e.target.classList.contains('hide-btn') ? 0 : 1;
                this.toggleMedicationVisibility(medId, isVisible);
            }
        });
    }

    saveToggleState() {
        localStorage.setItem('medtracker-show-visibility-buttons', this.showVisibilityButtons ? '1' : '0');
        localStorage.setItem('medtracker-show-hidden-medications', this.showHiddenMedications ? '1' : '0');
    }

    restoreToggleState() {
        // Restore visibility buttons toggle
        const savedVisibilityState = localStorage.getItem('medtracker-show-visibility-buttons');
        if (savedVisibilityState !== null) {
            this.showVisibilityButtons = savedVisibilityState === '1';
            const showVisibilityButtonsCheckbox = document.getElementById('show-visibility-buttons');
            if (showVisibilityButtonsCheckbox) {
                showVisibilityButtonsCheckbox.checked = this.showVisibilityButtons;
            }
        }

        // Restore hidden medications toggle
        const savedHiddenState = localStorage.getItem('medtracker-show-hidden-medications');
        if (savedHiddenState !== null) {
            this.showHiddenMedications = savedHiddenState === '1';
            const showHiddenMedicationsCheckbox = document.getElementById('show-hidden-medications');
            if (showHiddenMedicationsCheckbox) {
                showHiddenMedicationsCheckbox.checked = this.showHiddenMedications;
            }
        }


    }

    async apiCall(endpoint, options = {}) {
        try {
            let url;
            if (endpoint.startsWith('api/')) {
                url = endpoint;
            } else if (endpoint === '' || !endpoint) {
                url = 'api/medtracker_api.php';
            } else {
                url = `api/medtracker_api.php?${endpoint}`;
            }

            // Don't set Content-Type header for FormData
            const headers = {};
            if (!(options.body instanceof FormData)) {
                headers['Content-Type'] = 'application/json';
            }
            if (options.headers) {
                Object.assign(headers, options.headers);
            }

            const response = await fetch(url, {
                headers,
                ...options
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const text = await response.text();
            let data;

            try {
                data = JSON.parse(text);
            } catch (parseError) {
                console.error('Failed to parse JSON response:', text);
                throw new Error('Invalid response from server');
            }

            if (!data.success) {
                throw new Error(data.error || 'Unknown error occurred');
            }

            return data;
        } catch (error) {
            console.error('API call failed:', error);
            this.showError(error.message);
            throw error;
        }
    }

    async loadMedications() {
        try {
            this.showLoading('medication-buttons');
            // Always include all medications (both visible and hidden)
            const data = await this.apiCall('action=get_medications&include_hidden=1');
            this.medications = data.medications;
            // Load difficulty multiplier for price calculations in forms
            await this.loadDifficultyMultiplier();
            this.renderMedicationButtons();
        } catch (error) {
            this.showError('Failed to load medications');
        }
    }

    renderMedicationButtons() {
        const container = document.getElementById('medication-buttons');
        if (!container) return;

        if (this.medications.length === 0) {
            container.innerHTML = `
                <div class="no-medications">
                    <p>No medications added yet. Add your first medication using the form above.</p>
                </div>
            `;
            return;
        }

        // When searching, include all medications (visible and hidden)
        // When not searching, only show visible medications
        const medicationsToShow = this.searchQuery ?
            this.medications :
            this.medications.filter(med => parseInt(med.is_visible) === 1);

        container.innerHTML = medicationsToShow.map(med => {
            const isHidden = parseInt(med.is_visible) === 0;

            // Only show visibility button if toggle is enabled
            // For hidden medications, show "Show" button instead of "Hide"
            let visibilityButton = '';
            if (this.showVisibilityButtons) {
                if (isHidden) {
                    visibilityButton = `<div class="visibility-button-container"><button class="visibility-toggle show-btn" data-med-id="${med.id}" title="Show medication">Show</button></div>`;
                } else {
                    visibilityButton = `<div class="visibility-button-container"><button class="visibility-toggle hide-btn" data-med-id="${med.id}" title="Hide medication">Hide</button></div>`;
                }
            }

            // Price is already stored with difficulty adjustment in the database
            const pricePerDose = parseFloat(med.price_per_dose || 0);
            const priceDisplay = pricePerDose > 0 ? `<span class="medication-price-inline">$${pricePerDose.toFixed(2)}</span>` : '';

            // Add hidden indicator for hidden medications
            const hiddenIndicator = isHidden ? `<span class="hidden-indicator" title="Hidden medication">[HIDDEN]</span>` : '';

            // Add hidden class for styling
            const hiddenClass = isHidden ? ' hidden-medication' : '';



            return `
                <div class="medication-button${hiddenClass}" data-med-id="${med.id}" onclick="medTracker.toggleMedication(${med.id})">
                    ${visibilityButton}
                    <div class="medication-name-with-price">
                        <span class="medication-name">${this.escapeHtml(med.name)}</span>
                        ${hiddenIndicator}
                        ${priceDisplay}
                    </div>
                </div>
            `;
        }).join('');

        // Apply search filter after rendering
        this.filterMedications();
    }

    toggleMedication(medId) {
        const button = document.querySelector(`[data-med-id="${medId}"]`);
        if (!button) return;

        if (this.selectedMedications.has(medId)) {
            this.selectedMedications.delete(medId);
            button.classList.remove('selected');
        } else {
            this.selectedMedications.add(medId);
            button.classList.add('selected');
        }

        this.updateTakeSelectedButton();
    }

    updateTakeSelectedButton() {
        const button = document.getElementById('take-selected-btn');
        if (!button) return;

        const count = this.selectedMedications.size;
        if (count === 0) {
            button.textContent = 'Select medications to take';
            button.disabled = true;
        } else {
            button.textContent = `Take ${count} selected medication${count > 1 ? 's' : ''}`;
            button.disabled = false;
        }
    }

    async handleAddMedication(e) {
        e.preventDefault();

        const formData = new FormData(e.target);
        formData.append('action', 'add_medication');

        // Add calculated price per dose if available
        const totalPriceEgp = parseFloat(document.getElementById('total_price_egp').value) || 0;
        const totalUnits = parseInt(document.getElementById('total_units_in_package').value) || 0;
        const dosageAmount = parseFloat(document.getElementById('dosage_amount').value) || 1;

        if (totalPriceEgp > 0 && totalUnits > 0) {
            // Calculate price per actual dosage amount (no difficulty adjustment for medication prices)
            const totalPriceUsd = totalPriceEgp / this.currentExchangeRate;
            const pricePerUnit = totalPriceUsd / totalUnits;
            const pricePerDose = pricePerUnit * dosageAmount;
            formData.append('price_per_dose', pricePerDose.toFixed(6));
            formData.append('exchange_rate_used', this.currentExchangeRate);
        }

        try {
            const button = e.target.querySelector('button[type="submit"]');
            const originalText = button.textContent;
            button.textContent = 'Adding...';
            button.disabled = true;

            await this.apiCall('', {
                method: 'POST',
                body: formData
            });

            this.showSuccess('Medication added successfully!');
            e.target.reset();

            // Reset the calculated price display
            const display = document.getElementById('calculated_price_display');
            if (display) {
                display.textContent = '--';
                display.style.color = 'var(--text-secondary)';
            }

            this.loadMedications();

            button.textContent = originalText;
            button.disabled = false;
        } catch (error) {
            const button = e.target.querySelector('button[type="submit"]');
            button.textContent = 'Add Medication';
            button.disabled = false;
        }
    }

    showAddMedicationModal() {
        const formHtml = `
            <form id="modal-add-medication-form" class="modal-medication-form">
                <div class="form-group full-width">
                    <label for="modal-name">Medication Name *</label>
                    <input type="text" id="modal-name" name="name" required placeholder="e.g., Aspirin, Vitamin D">
                </div>

                <div class="form-group">
                    <label for="modal-ingredient">Active Ingredient</label>
                    <input type="text" id="modal-ingredient" name="ingredient" placeholder="e.g., Acetylsalicylic acid">
                </div>

                <div class="form-group">
                    <label for="modal-dosage_amount">Dosage Amount *</label>
                    <input type="number" id="modal-dosage_amount" name="dosage_amount" step="0.01" min="0.01" required placeholder="e.g., 500">
                </div>

                <div class="form-group">
                    <label for="modal-dosage_unit">Dosage Unit</label>
                    <select id="modal-dosage_unit" name="dosage_unit">
                        <option value="mg">mg (milligrams)</option>
                        <option value="g">g (grams)</option>
                        <option value="ml">ml (milliliters)</option>
                        <option value="mcg">mcg (micrograms)</option>
                        <option value="IU">IU (International Units)</option>
                        <option value="tablets">tablets</option>
                        <option value="capsules">capsules</option>
                    </select>
                </div>

                <div class="price-calculation-group">
                    <div class="form-group">
                        <label for="modal-total_price_egp">Total Price (EGP)</label>
                        <input type="number" id="modal-total_price_egp" name="total_price_egp" step="0.01" min="0" placeholder="e.g., 25.50">
                    </div>

                    <div class="form-group">
                        <label for="modal-total_units_in_package">Total Units in Package</label>
                        <input type="number" id="modal-total_units_in_package" name="total_units_in_package" min="1" placeholder="e.g., 20">
                    </div>

                    <div class="form-group">
                        <label for="modal-calculated_price_display">Price per Dose (USD)</label>
                        <div id="modal-calculated_price_display" class="calculated-price">
                            --
                        </div>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="modal-half_life_hours">Half-life (hours)</label>
                        <input type="number" id="modal-half_life_hours" name="half_life_hours" step="0.1" min="0" placeholder="e.g., 4.5">
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary btn-large">
                            ➕ Add Medication
                        </button>
                    </div>
                </div>
            </form>

            <div class="import-section">
                <hr style="margin: 20px 0; border: 1px solid var(--border-color);">
                <h3 style="margin-bottom: 10px; color: var(--text-primary);">Import from Meds2</h3>
                <p style="margin-bottom: 15px; color: var(--text-secondary); font-size: 14px;">
                    Import all medications from your meds2 database, including those without prices.
                </p>
                <button type="button" id="import-meds2-btn" class="btn btn-secondary btn-large">
                    📥 Import All Medications from Meds2
                </button>
                <button type="button" id="update-all-prices-btn" class="btn btn-warning btn-large" style="margin-top: 10px;">
                    🔄 Update All Prices (EGP → USD)
                </button>
            </div>
        `;

        const formElement = document.createElement('div');
        formElement.innerHTML = formHtml;

        modal.show({
            title: '➕ Add New Medication',
            content: formElement,
            onOpen: () => {
                // Set up form submission handler
                const form = document.getElementById('modal-add-medication-form');
                if (form) {
                    form.addEventListener('submit', (e) => this.handleModalAddMedication(e));
                }

                // Set up import button handler
                const importBtn = document.getElementById('import-meds2-btn');
                if (importBtn) {
                    importBtn.addEventListener('click', () => this.handleImportMeds2());
                }

                // Set up update prices button handler
                const updatePricesBtn = document.getElementById('update-all-prices-btn');
                if (updatePricesBtn) {
                    updatePricesBtn.addEventListener('click', () => this.handleUpdateAllPrices());
                }

                // Set up price calculation
                this.setupPriceCalculation('modal-');

                // Focus the first input
                const firstInput = document.getElementById('modal-name');
                if (firstInput) {
                    setTimeout(() => firstInput.focus(), 100);
                }
            }
        });

        // Add the medication-modal class to the modal content
        setTimeout(() => {
            const modalContent = document.querySelector('.modal-content');
            if (modalContent) {
                modalContent.classList.add('medication-modal');
            }
        }, 50);
    }

    async handleModalAddMedication(e) {
        e.preventDefault();

        const formData = new FormData(e.target);
        formData.append('action', 'add_medication');

        // Add calculated price per dose if available
        const totalPriceEgp = parseFloat(document.getElementById('modal-total_price_egp').value) || 0;
        const totalUnits = parseInt(document.getElementById('modal-total_units_in_package').value) || 0;
        const dosageAmount = parseFloat(document.getElementById('modal-dosage_amount').value) || 1;

        if (totalPriceEgp > 0 && totalUnits > 0) {
            // Calculate price per actual dosage amount (no difficulty adjustment for medication prices)
            const totalPriceUsd = totalPriceEgp / this.currentExchangeRate;
            const pricePerUnit = totalPriceUsd / totalUnits;
            const pricePerDose = pricePerUnit * dosageAmount;
            formData.append('price_per_dose', pricePerDose.toFixed(6));
            formData.append('exchange_rate_used', this.currentExchangeRate);
        }

        try {
            const button = e.target.querySelector('button[type="submit"]');
            const originalText = button.textContent;
            button.textContent = 'Adding...';
            button.disabled = true;

            await this.apiCall('', {
                method: 'POST',
                body: formData
            });

            this.showSuccess('Medication added successfully!');
            modal.hide(); // Close the modal
            this.loadMedications(); // Refresh the medications list

            button.textContent = originalText;
            button.disabled = false;
        } catch (error) {
            const button = e.target.querySelector('button[type="submit"]');
            button.textContent = 'Add Medication';
            button.disabled = false;
        }
    }

    async handleImportMeds2() {
        try {
            const button = document.getElementById('import-meds2-btn');
            const originalText = button.textContent;
            button.textContent = 'Importing...';
            button.disabled = true;

            const formData = new FormData();
            formData.append('action', 'import_meds2_prices');

            const data = await this.apiCall('', {
                method: 'POST',
                body: formData
            });

            this.showSuccess(`${data.message}`);
            this.loadMedications(); // Refresh the medications list
            modal.hide(); // Close the modal

            button.textContent = originalText;
            button.disabled = false;
        } catch (error) {
            this.showError(`Import failed: ${error.message}`);
            const button = document.getElementById('import-meds2-btn');
            button.textContent = '📥 Import All Medications from Meds2';
            button.disabled = false;
        }
    }

    async handleUpdateAllPrices() {
        try {
            const button = document.getElementById('update-all-prices-btn');
            const originalText = button.textContent;
            button.textContent = 'Updating...';
            button.disabled = true;

            // Show confirmation dialog
            const confirmed = confirm(
                'This will update all medication prices based on current difficulty and exchange rate settings.\n\n' +
                'Are you sure you want to proceed?'
            );

            if (!confirmed) {
                button.textContent = originalText;
                button.disabled = false;
                return;
            }

            const formData = new FormData();
            formData.append('action', 'update_all_prices');

            const data = await this.apiCall('', {
                method: 'POST',
                body: formData
            });

            // Show detailed success message
            let message = data.message;
            if (data.updated_medications && data.updated_medications.length > 0) {
                message += '\n\nUpdated medications:';
                data.updated_medications.slice(0, 5).forEach(med => {
                    message += `\n• ${med.name}: $${med.old_price.toFixed(3)} → $${med.new_price.toFixed(3)}`;
                });
                if (data.updated_medications.length > 5) {
                    message += `\n... and ${data.updated_medications.length - 5} more`;
                }
            }

            this.showSuccess(message);
            this.loadMedications(); // Refresh the medications list
            modal.hide(); // Close the modal

            button.textContent = originalText;
            button.disabled = false;
        } catch (error) {
            this.showError(`Price update failed: ${error.message}`);
            const button = document.getElementById('update-all-prices-btn');
            button.textContent = '🔄 Update All Prices (EGP → USD)';
            button.disabled = false;
        }
    }













    setupPriceCalculation(prefix = '') {
        const totalPriceInput = document.getElementById(`${prefix}total_price_egp`);
        const totalUnitsInput = document.getElementById(`${prefix}total_units_in_package`);
        const dosageAmountInput = document.getElementById(`${prefix}dosage_amount`);
        const calculatedDisplay = document.getElementById(`${prefix}calculated_price_display`);

        if (!totalPriceInput || !totalUnitsInput || !dosageAmountInput || !calculatedDisplay) {
            return;
        }

        const calculatePrice = () => {
            const totalPriceEgp = parseFloat(totalPriceInput.value) || 0;
            const totalUnits = parseInt(totalUnitsInput.value) || 0;
            const dosageAmount = parseFloat(dosageAmountInput.value) || 1;

            if (totalPriceEgp > 0 && totalUnits > 0 && this.currentExchangeRate > 0) {
                const totalPriceUsd = totalPriceEgp / this.currentExchangeRate;
                const pricePerUnit = totalPriceUsd / totalUnits;
                const pricePerDose = pricePerUnit * dosageAmount;

                calculatedDisplay.textContent = `$${pricePerDose.toFixed(2)}`;
                calculatedDisplay.style.color = 'var(--accent-warning)';
            } else {
                calculatedDisplay.textContent = '--';
                calculatedDisplay.style.color = 'var(--text-secondary)';
            }
        };

        totalPriceInput.addEventListener('input', calculatePrice);
        totalUnitsInput.addEventListener('input', calculatePrice);
        dosageAmountInput.addEventListener('input', calculatePrice);
    }

    async takeSelectedMedications() {
        if (this.selectedMedications.size === 0) {
            this.showError('Please select at least one medication');
            return;
        }

        try {
            const button = document.getElementById('take-selected-btn');
            const originalText = button.textContent;
            button.textContent = 'Recording...';
            button.disabled = true;

            // Get medication details for toast notifications
            const selectedMedDetails = [];
            for (const medId of this.selectedMedications) {
                const med = this.medications.find(m => m.id == medId);
                if (med) {
                    selectedMedDetails.push(med);
                }
            }

            const formData = new FormData();
            formData.append('action', 'take_multiple_medications');
            formData.append('medication_ids', JSON.stringify([...this.selectedMedications]));
            formData.append('taken_at', this.getCurrentCairoDateTime());

            const response = await this.apiCall('', {
                method: 'POST',
                body: formData
            });

            // Show detailed toast notifications for each medication
            const currentTime = this.getCurrentCairoDateTime();
            let totalCost = 0;

            selectedMedDetails.forEach(med => {
                const cost = parseFloat(med.price_per_dose || 0);
                totalCost += cost;

                const details = [`Time: ${this.formatTime(currentTime)}`];
                if (cost > 0) {
                    details.push(`Cost: $${cost.toFixed(2)}`);
                }

                this.showToast({
                    title: '💊 Medication Taken',
                    message: `${med.name}`,
                    details: details,
                    type: 'success',
                    duration: 12000
                });
            });

            // Show summary if multiple medications
            if (selectedMedDetails.length > 1) {
                this.showToast({
                    title: '📋 Summary',
                    message: `${selectedMedDetails.length} medications recorded`,
                    details: [
                        `Total cost: $${totalCost.toFixed(2)}`,
                        `Time: ${this.formatTime(currentTime)}`
                    ],
                    type: 'info',
                    duration: 15000
                });
            }

            // Update balance display with a small delay to ensure hub processing
            if (totalCost > 0) {
                setTimeout(() => {
                    this.updateBalance(-totalCost);
                }, 1000);
            }

            // Clear selections
            this.selectedMedications.clear();
            document.querySelectorAll('.medication-button.selected').forEach(btn => {
                btn.classList.remove('selected');
            });

            this.updateTakeSelectedButton();
            this.loadMedications(); // Refresh to update last taken times
            this.loadDailyRecords(); // Refresh daily records

            button.textContent = originalText;
            button.disabled = false;
        } catch (error) {
            this.showToast({
                title: '❌ Error',
                message: 'Failed to record medications',
                details: [error.message || 'Unknown error occurred'],
                type: 'error',
                duration: 10000
            });

            const button = document.getElementById('take-selected-btn');
            button.textContent = 'Take Selected Medications';
            button.disabled = false;
        }
    }

    async loadDailyRecords(page = 1) {
        try {
            this.currentPage = page;
            this.showLoading('daily-records-content');

            const data = await this.apiCall(`action=get_daily_records&page=${page}`);
            this.renderDailyRecords(data.daily_records, data.pagination);
        } catch (error) {
            this.showError('Failed to load daily records');
        }
    }

    renderDailyRecords(records, pagination) {
        const container = document.getElementById('daily-records-content');
        if (!container) return;

        let recordsHtml = '';

        if (records.length === 0) {
            recordsHtml = `
                <div class="no-records">
                    <p>No medication records found. Start taking medications to see your daily records here.</p>
                </div>
            `;
        } else {
            recordsHtml = records.map(record => `
                <div class="daily-record">
                    <div class="record-date">
                        📅 ${this.formatDate(record.summary_date)}
                    </div>
                    <div class="record-summary">
                        <div class="record-stats">
                            ${record.total_medications_taken} medication${record.total_medications_taken !== 1 ? 's' : ''} taken
                        </div>
                        <div class="record-cost">
                            Total: $${parseFloat(record.total_cost || 0).toFixed(2)}
                        </div>
                    </div>
                    ${this.renderMedicationsList(record.medications_list)}
                </div>
            `).join('');
        }

        const paginationHtml = this.renderPagination(pagination);

        container.innerHTML = recordsHtml + paginationHtml;
    }

    renderMedicationsList(medicationsList) {
        if (!medicationsList || medicationsList.length === 0) {
            return '';
        }

        return `
            <div class="medications-taken">
                ${medicationsList.map(med => `
                    <div class="medication-entry">
                        <div class="medication-entry-info">
                            <span class="medication-entry-name">${this.escapeHtml(med.name)}</span>
                            <span class="medication-entry-time">${this.formatTime(med.taken_at)}</span>
                            <span class="medication-entry-time-ago">(${this.formatTimeAgo(med.taken_at)})</span>
                        </div>
                        <div class="medication-entry-price">
                            ${med.price_paid ? `$${parseFloat(med.price_paid).toFixed(2)}` : ''}
                        </div>
                    </div>
                `).join('')}
            </div>
        `;
    }

    renderPagination(pagination) {
        if (pagination.total_pages <= 1) return '';

        let paginationHtml = '<div class="pagination">';

        // Previous button
        if (pagination.has_prev) {
            const prevLabel = pagination.current_page === 2 ? '← Today' : '← Previous';
            paginationHtml += `<button class="btn btn-secondary pagination-btn" data-page="${pagination.current_page - 1}">${prevLabel}</button>`;
        }

        // Page info with descriptive labels
        let pageLabel;
        if (pagination.current_page === 1) {
            pageLabel = 'Today';
        } else {
            pageLabel = `Page ${pagination.current_page} of ${pagination.total_pages}`;
        }
        paginationHtml += `<div class="pagination-info">${pageLabel}</div>`;

        // Next button
        if (pagination.has_next) {
            const nextLabel = pagination.current_page === 1 ? 'History →' : 'Next →';
            paginationHtml += `<button class="btn btn-secondary pagination-btn" data-page="${pagination.current_page + 1}">${nextLabel}</button>`;
        }

        paginationHtml += '</div>';
        return paginationHtml;
    }

    // Utility functions
    showLoading(containerId) {
        const container = document.getElementById(containerId);
        if (container) {
            container.innerHTML = '<div class="loading">Loading...</div>';
        }
    }

    showError(message) {
        this.showMessage(message, 'error');
    }

    showSuccess(message) {
        this.showMessage(message, 'success');
    }

    showMessage(message, type) {
        // Remove existing messages
        document.querySelectorAll('.error-message, .success-message').forEach(el => el.remove());

        const messageEl = document.createElement('div');
        messageEl.className = `${type}-message`;
        messageEl.textContent = message;

        const container = document.querySelector('.medtracker-section');
        if (container) {
            container.insertBefore(messageEl, container.firstChild);

            // Auto-remove after 5 seconds
            setTimeout(() => {
                messageEl.remove();
            }, 5000);
        }
    }

    // Toast notification system
    showToast(options) {
        const {
            title = '',
            message = '',
            details = [],
            type = 'info', // success, error, warning, info
            duration = 10000
        } = options;

        // Create toast container if it doesn't exist
        let toastContainer = document.getElementById('toast-container');
        if (!toastContainer) {
            toastContainer = document.createElement('div');
            toastContainer.id = 'toast-container';
            toastContainer.className = 'toast-container';
            document.body.appendChild(toastContainer);
        }

        // Create toast element
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;

        const toastContent = `
            <div class="toast-header">
                <div class="toast-title">${this.escapeHtml(title)}</div>
                <button class="toast-close" onclick="this.parentElement.parentElement.remove()">×</button>
            </div>
            <div class="toast-body">
                <div class="toast-message">${this.escapeHtml(message)}</div>
                ${details.length > 0 ? `
                    <div class="toast-details">
                        ${details.map(detail => `<div class="toast-detail">${this.escapeHtml(detail)}</div>`).join('')}
                    </div>
                ` : ''}
            </div>
        `;

        toast.innerHTML = toastContent;

        // Add to container
        toastContainer.appendChild(toast);

        // Trigger animation
        requestAnimationFrame(() => {
            toast.classList.add('toast-show');
        });

        // Auto-remove after duration
        if (duration > 0) {
            setTimeout(() => {
                toast.classList.add('toast-hide');
                setTimeout(() => {
                    if (toast.parentNode) {
                        toast.remove();
                    }
                }, 300);
            }, duration);
        }
    }

    // Update balance display in header
    async updateBalance(costChange) {
        try {
            // Fetch current balance from hub
            const response = await fetch('/hub/api/get_balance.php');
            const data = await response.json();

            if (data.status === 'success' && data.balance !== undefined) {
                // Dispatch event to update header balance
                const event = new CustomEvent('bankBalanceUpdated', {
                    detail: { newBalance: data.balance }
                });
                document.dispatchEvent(event);
            } else {
                // Fallback to local balance API
                const localResponse = await fetch('/timer8/api/get_balance.php');
                const localData = await localResponse.json();

                if (localData.status === 'success' && localData.current_balance !== undefined) {
                    const event = new CustomEvent('bankBalanceUpdated', {
                        detail: { newBalance: localData.current_balance }
                    });
                    document.dispatchEvent(event);
                }
            }
        } catch (error) {
            console.error('Failed to update balance display:', error);
        }
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    formatDateTime(dateString) {
        // Since the server is already in Cairo timezone, just format the datetime directly
        const date = this.parseCairoDateTime(dateString);
        // Format as DD/MM/YYYY HH:MM:SS AM/PM
        const day = date.getDate().toString().padStart(2, '0');
        const month = (date.getMonth() + 1).toString().padStart(2, '0');
        const year = date.getFullYear();
        const timeString = date.toLocaleTimeString('en-US', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: true
        });
        return `${day}/${month}/${year} ${timeString}`;
    }

    formatDate(dateString) {
        const date = this.parseCairoDateTime(dateString);
        // Format as DD/MM/YYYY instead of MM/DD/YYYY
        const day = date.getDate().toString().padStart(2, '0');
        const month = (date.getMonth() + 1).toString().padStart(2, '0');
        const year = date.getFullYear();
        return `${day}/${month}/${year}`;
    }

    formatTime(dateString) {
        // Parse the datetime string and format just the time part
        if (!dateString) return '';

        try {
            // Extract time components directly from the string (YYYY-MM-DD HH:MM:SS)
            const timeMatch = dateString.match(/(\d{4})-(\d{2})-(\d{2})\s+(\d{2}):(\d{2}):(\d{2})/);
            if (timeMatch) {
                const [, year, month, day, hour, minute, second] = timeMatch;

                // Convert to 12-hour format
                let hour12 = parseInt(hour);
                const ampm = hour12 >= 12 ? 'PM' : 'AM';
                hour12 = hour12 % 12;
                hour12 = hour12 ? hour12 : 12; // 0 should be 12

                return `${hour12.toString().padStart(2, '0')}:${minute}:${second} ${ampm}`;
            }
        } catch (e) {
            console.warn('Error parsing time:', e);
        }

        // Fallback to standard parsing
        const date = this.parseCairoDateTime(dateString);
        return date.toLocaleTimeString('en-US', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: true
        });
    }

    formatTimeAgo(dateString) {
        if (!dateString) return '';

        try {
            const takenDate = this.parseCairoDateTime(dateString);
            const now = new Date();

            // Convert current time to Cairo timezone for accurate comparison
            const nowCairo = new Date(now.toLocaleString('en-US', { timeZone: 'Africa/Cairo' }));

            const diffMs = nowCairo - takenDate;
            const diffHours = diffMs / (1000 * 60 * 60);

            if (diffHours < 1) {
                const diffMinutes = Math.floor(diffMs / (1000 * 60));
                if (diffMinutes < 1) {
                    return 'just now';
                }
                return `${diffMinutes} min ago`;
            } else if (diffHours < 24) {
                return `${Math.round(diffHours * 10) / 10} hrs ago`;
            } else {
                const diffDays = Math.floor(diffHours / 24);
                const remainingHours = Math.round((diffHours % 24) * 10) / 10;
                if (remainingHours > 0) {
                    return `${diffDays}d ${remainingHours}h ago`;
                } else {
                    return `${diffDays} day${diffDays > 1 ? 's' : ''} ago`;
                }
            }
        } catch (e) {
            console.warn('Error calculating time ago:', e);
            return '';
        }
    }

    // Helper function to parse datetime strings from server as Cairo timezone
    parseCairoDateTime(dateString) {
        // The server sends datetime in Cairo timezone format (YYYY-MM-DD HH:MM:SS)
        // Since we're using timeZone: 'Africa/Cairo' in the formatting functions,
        // we just need to create a valid Date object and let the formatting handle the timezone
        if (!dateString) return new Date();

        try {
            // Convert to ISO format for parsing
            const isoString = dateString.replace(' ', 'T');
            const date = new Date(isoString);

            // If the date is valid, return it
            if (!isNaN(date.getTime())) {
                return date;
            }
        } catch (e) {
            console.warn('Error parsing datetime:', e);
        }

        // Fallback: try direct parsing
        try {
            return new Date(dateString);
        } catch (e) {
            console.warn('Fallback parsing failed:', e);
            return new Date();
        }
    }

    // Helper function to get current datetime in Cairo timezone formatted for server
    getCurrentCairoDateTime() {
        const now = new Date();
        // Format the current time in Cairo timezone as YYYY-MM-DD HH:MM:SS
        const cairoTime = now.toLocaleString('sv-SE', {
            timeZone: 'Africa/Cairo',
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        });
        return cairoTime.replace('T', ' ');
    }

    // New methods for enhanced functionality
    async loadExchangeRate() {
        try {
            const data = await this.apiCall('action=get_exchange_rate');
            this.currentExchangeRate = data.rate;

            const rateDisplay = document.getElementById('current-exchange-rate');
            if (rateDisplay) {
                rateDisplay.textContent = data.rate.toFixed(2);
            }
        } catch (error) {
            console.error('Failed to load exchange rate:', error);
            // Use default rate
            const rateDisplay = document.getElementById('current-exchange-rate');
            if (rateDisplay) {
                rateDisplay.textContent = this.currentExchangeRate.toFixed(2);
            }
        }
    }

    calculatePricePerDose() {
        const totalPriceEgp = parseFloat(document.getElementById('total_price_egp').value) || 0;
        const totalUnits = parseInt(document.getElementById('total_units_in_package').value) || 0;
        const dosageAmount = parseFloat(document.getElementById('dosage_amount').value) || 1;
        const dosageUnit = document.getElementById('dosage_unit').value || 'mg';
        const display = document.getElementById('calculated_price_display');

        if (!display) return;

        if (totalPriceEgp > 0 && totalUnits > 0 && dosageAmount > 0) {
            const difficultyAdjustedRate = this.currentExchangeRate * (this.difficultyMultiplier || 1.0);
            const totalPriceUsd = totalPriceEgp / difficultyAdjustedRate;
            const pricePerUnit = totalPriceUsd / totalUnits;
            const pricePerDose = pricePerUnit * dosageAmount;

            display.textContent = `$${pricePerDose.toFixed(2)}`;
            display.style.color = 'var(--accent-warning)';
        } else {
            display.textContent = '--';
            display.style.color = 'var(--text-secondary)';
        }
    }

    async toggleMedicationVisibility(medId, isVisible) {
        try {
            const formData = new FormData();
            formData.append('action', 'toggle_medication_visibility');
            formData.append('medication_id', medId);
            formData.append('is_visible', isVisible);

            await this.apiCall('', {
                method: 'POST',
                body: formData
            });

            this.showSuccess(`Medication ${isVisible ? 'shown' : 'hidden'} successfully!`);
            this.loadMedications(); // Refresh the list
        } catch (error) {
            this.showError('Failed to update medication visibility');
        }
    }

    async fetchIngredient() {
        const medicationNameInput = document.getElementById('name');
        if (!medicationNameInput || !medicationNameInput.value.trim()) {
            this.showError('Please enter a medication name first');
            return;
        }

        try {
            const button = document.getElementById('fetch-ingredient-btn');
            const originalText = button.textContent;
            button.textContent = 'Fetching...';
            button.disabled = true;

            const formData = new FormData();
            formData.append('action', 'fetch_ingredient');
            formData.append('medication_name', medicationNameInput.value.trim());

            const data = await this.apiCall('', {
                method: 'POST',
                body: formData
            });

            const ingredientInput = document.getElementById('ingredient');
            if (ingredientInput) {
                ingredientInput.value = data.ingredient;
            }

            if (data.ingredient.includes('Search:')) {
                this.showError(`Ingredient not found automatically. ${data.ingredient}`);
            } else {
                this.showSuccess(`Found ingredient: ${data.ingredient}`);
            }

            button.textContent = originalText;
            button.disabled = false;
        } catch (error) {
            const button = document.getElementById('fetch-ingredient-btn');
            button.textContent = 'Fetch Ingredient';
            button.disabled = false;
        }
    }

    async fetchHalfLife() {
        const ingredientInput = document.getElementById('ingredient');
        if (!ingredientInput || !ingredientInput.value.trim()) {
            this.showError('Please enter an ingredient name first');
            return;
        }

        try {
            const button = document.getElementById('fetch-half-life-btn');
            const originalText = button.textContent;
            button.textContent = 'Fetching...';
            button.disabled = true;

            const formData = new FormData();
            formData.append('action', 'fetch_half_life');
            formData.append('ingredient', ingredientInput.value.trim());

            const data = await this.apiCall('', {
                method: 'POST',
                body: formData
            });

            const halfLifeInput = document.getElementById('half_life_hours');
            if (halfLifeInput) {
                halfLifeInput.value = data.half_life;
            }

            if (data.half_life.includes('Search:')) {
                this.showError(`Half-life not found automatically. ${data.half_life}`);
            } else {
                this.showSuccess(`Found half-life: ${data.half_life} hours`);
            }

            button.textContent = originalText;
            button.disabled = false;
        } catch (error) {
            const button = document.getElementById('fetch-half-life-btn');
            button.textContent = 'Fetch Half-Life';
            button.disabled = false;
        }
    }

    async loadDifficultyMultiplier() {
        try {
            const response = await fetch('api/difficulty_handler.php?action=get_difficulty');
            const data = await response.json();

            if (data.status === 'success') {
                this.difficultyMultiplier = parseFloat(data.multiplier) || 1.0;
            } else {
                this.difficultyMultiplier = 1.0; // Default
            }
        } catch (error) {
            console.error('Failed to load difficulty multiplier:', error);
            this.difficultyMultiplier = 1.0; // Default
        }
    }

    // Search functionality methods
    filterMedications() {
        const medicationButtons = document.querySelectorAll('.medication-button');

        if (!this.searchQuery) {
            // Show all medications when no search query
            medicationButtons.forEach(button => {
                button.classList.remove('search-filtered', 'search-match');
            });
            this.updateNoResultsMessage(true); // Remove no-results message
            return;
        }

        const query = this.searchQuery.toLowerCase();
        let hasMatches = false;

        medicationButtons.forEach(button => {
            const medId = parseInt(button.dataset.medId);
            const medication = this.medications.find(med => med.id == medId);

            if (!medication) {
                button.classList.add('search-filtered');
                button.classList.remove('search-match');
                return;
            }

            // Search in medication name, ingredient, and dosage
            const searchableText = [
                medication.name || '',
                medication.ingredient || '',
                `${medication.dosage_amount}${medication.dosage_unit}` || ''
            ].join(' ').toLowerCase();

            const isMatch = searchableText.includes(query);

            if (isMatch) {
                button.classList.remove('search-filtered');
                button.classList.add('search-match');
                hasMatches = true;
            } else {
                button.classList.add('search-filtered');
                button.classList.remove('search-match');
            }
        });

        // Show "no results" message if no matches
        this.updateNoResultsMessage(hasMatches);
    }

    updateNoResultsMessage(hasMatches) {
        const container = document.getElementById('medication-buttons');
        if (!container) return;

        // Remove existing no-results message
        const existingMessage = container.querySelector('.no-search-results');
        if (existingMessage) {
            existingMessage.remove();
        }

        // Add no-results message if needed
        if (this.searchQuery && !hasMatches) {
            const noResultsDiv = document.createElement('div');
            noResultsDiv.className = 'no-search-results no-medications';
            noResultsDiv.innerHTML = `
                <p>No medications found matching "${this.escapeHtml(this.searchQuery)}"</p>
                <p><small>Try searching by medication name, ingredient, or dosage</small></p>
            `;
            container.appendChild(noResultsDiv);
        }
    }

    clearSearch() {
        const searchInput = document.getElementById('medication-search');
        if (searchInput) {
            searchInput.value = '';
            this.searchQuery = '';
            // Reload medications to respect the "Show hidden medications" checkbox state
            this.loadMedications();
            this.updateClearButton();
            searchInput.focus();
        }
    }

    updateClearButton() {
        const clearBtn = document.getElementById('clear-search-btn');
        if (clearBtn) {
            if (this.searchQuery) {
                clearBtn.style.display = 'inline-flex';
            } else {
                clearBtn.style.display = 'none';
            }
        }
    }



}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.medTracker = new MedTracker();
});

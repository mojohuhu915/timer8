/**
 * New Stop All Timers Button - Complete Rewrite
 * Features:
 * - Counter showing running timers
 * - Different appearance when no timers running
 * - Works across all timer8 pages
 * - Enhanced confirmation popup with timer details and earnings
 */

(function() {
    'use strict';

    // Namespace to avoid conflicts
    window.NewStopAllButton = window.NewStopAllButton || {};

    // Prevent multiple initializations
    if (window.NewStopAllButton.initialized) return;

    // Configuration
    const CONFIG = {
        BUTTON_ID: 'new-stop-all-btn',
        COUNTER_ID: 'new-running-count',
        UPDATE_INTERVAL: 5000, // 5 seconds
        API_ENDPOINTS: {
            GET_DATA: 'api/get_data.php',
            STOP_ALL: 'api/timer_action.php'
        }
    };

    // State variables
    let updateInterval = null;
    let currentRunningTimers = [];
    let isProcessing = false;

    /**
     * Initialize the new stop all button system
     */
    function initialize() {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', createButton);
        } else {
            createButton();
        }
    }

    /**
     * Create and inject the new stop all button
     */
    function createButton() {
        // Remove any existing button
        const existingButton = document.getElementById(CONFIG.BUTTON_ID);
        if (existingButton) {
            existingButton.remove();
        }

        // Find the header controls container
        const headerControls = document.querySelector('.fixed-controls') ||
                              document.querySelector('.page-controls') ||
                              document.querySelector('.header-controls');

        if (!headerControls) {
            console.warn('NewStopAllButton: Could not find header controls container');
            return;
        }

        // Create button HTML
        const buttonHTML = `
            <button id="${CONFIG.BUTTON_ID}" class="new-stop-all-btn" title="Stop All Running Timers">
                <span class="button-icon">⏹</span>
                <span class="button-text">Stop All</span>
                <span id="${CONFIG.COUNTER_ID}" class="timer-counter">0</span>
            </button>
        `;

        // Insert button at the beginning of header controls
        headerControls.insertAdjacentHTML('afterbegin', buttonHTML);

        // Get button reference and add event listener
        const button = document.getElementById(CONFIG.BUTTON_ID);
        if (button) {
            button.addEventListener('click', handleButtonClick);

            // Add styles
            addButtonStyles();

            // Start updating counter
            startCounterUpdates();

            // Mark as initialized
            window.NewStopAllButton.initialized = true;
            window.NewStopAllButton.button = button;

            console.log('NewStopAllButton: Initialized successfully');
        }
    }

    /**
     * Add CSS styles for the new button
     */
    function addButtonStyles() {
        // Check if styles already added
        if (document.getElementById('new-stop-all-styles')) return;

        const styles = `
            <style id="new-stop-all-styles">
                .new-stop-all-btn {
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    gap: 6px;
                    padding: 8px 12px;
                    background-color: var(--bg-dark, #2a2a2a);
                    color: var(--text-primary, #ffffff);
                    border: 1px solid var(--border-color, #444);
                    border-radius: 6px;
                    font-size: 14px;
                    font-weight: 500;
                    cursor: pointer;
                    transition: all 0.3s ease;
                    position: relative;
                    min-width: 100px;
                    margin-right: 8px;
                }

                .new-stop-all-btn:hover {
                    background-color: var(--bg-hover, #3a3a3a);
                    transform: translateY(-1px);
                    box-shadow: 0 2px 8px rgba(0,0,0,0.2);
                }

                .new-stop-all-btn:active {
                    transform: translateY(0);
                }

                .new-stop-all-btn.no-timers {
                    opacity: 0.6;
                    cursor: not-allowed;
                    background-color: var(--bg-dark, #2a2a2a);
                }

                .new-stop-all-btn.has-timers {
                    background-color: #61dafb;
                    border-color: #61dafb;
                    color: white;
                    animation: pulse-glow 2s infinite;
                }

                .new-stop-all-btn.has-timers:hover {
                    background-color: #4a9eff;
                    border-color: #4a9eff;
                }

                .new-stop-all-btn.processing {
                    opacity: 0.7;
                    cursor: wait;
                    pointer-events: none;
                }

                .timer-counter {
                    background-color: #ff4757;
                    color: white;
                    border-radius: 50%;
                    min-width: 20px;
                    height: 20px;
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 12px;
                    font-weight: bold;
                    margin-left: 4px;
                }

                .timer-counter.zero {
                    background-color: #666;
                    color: #999;
                }

                @keyframes pulse-glow {
                    0%, 100% { box-shadow: 0 0 5px rgba(97, 218, 251, 0.5); }
                    50% { box-shadow: 0 0 15px rgba(97, 218, 251, 0.8); }
                }

                /* Mobile responsiveness */
                @media (max-width: 768px) {
                    .new-stop-all-btn {
                        padding: 6px 8px;
                        font-size: 12px;
                        min-width: 80px;
                    }

                    .button-text {
                        display: none;
                    }

                    .timer-counter {
                        min-width: 18px;
                        height: 18px;
                        font-size: 11px;
                    }
                }
            </style>
        `;

        document.head.insertAdjacentHTML('beforeend', styles);
    }

    /**
     * Start periodic counter updates
     */
    function startCounterUpdates() {
        // Clear any existing interval
        if (updateInterval) {
            clearInterval(updateInterval);
        }

        // Update immediately
        updateCounter();

        // Set up periodic updates
        updateInterval = setInterval(updateCounter, CONFIG.UPDATE_INTERVAL);
    }

    /**
     * Update the counter and button state
     */
    async function updateCounter() {
        try {
            const response = await fetch(CONFIG.API_ENDPOINTS.GET_DATA + '?count_only=1&nocache=' + Date.now());
            const data = await response.json();

            if (data && data.status === 'success') {
                const count = parseInt(data.running_count) || 0;
                updateButtonState(count);
            }
        } catch (error) {
            console.error('NewStopAllButton: Error updating counter:', error);
        }
    }

    /**
     * Update button appearance based on running timer count
     */
    function updateButtonState(count) {
        const button = document.getElementById(CONFIG.BUTTON_ID);
        const counter = document.getElementById(CONFIG.COUNTER_ID);

        if (!button || !counter) return;

        // Update counter text
        counter.textContent = count;

        // Update button classes
        button.classList.remove('no-timers', 'has-timers');
        counter.classList.remove('zero');

        if (count === 0) {
            button.classList.add('no-timers');
            counter.classList.add('zero');
            button.title = 'No running timers';
        } else {
            button.classList.add('has-timers');
            button.title = `Stop ${count} running timer${count > 1 ? 's' : ''}`;
        }
    }

    /**
     * Handle button click
     */
    async function handleButtonClick(event) {
        event.preventDefault();
        event.stopPropagation();

        if (isProcessing) return;

        // Prevent simultaneous stop-all operations from different buttons
        if (window.stopAllInProgress) {
            showNotification('Stop all operation already in progress', 'info');
            return;
        }

        const button = document.getElementById(CONFIG.BUTTON_ID);
        if (button.classList.contains('no-timers')) {
            showNotification('No timers are currently running', 'info');
            return;
        }

        try {
            isProcessing = true;
            window.stopAllInProgress = true; // Global flag to prevent duplication
            button.classList.add('processing');

            // Get detailed timer information
            const timerData = await fetchRunningTimerDetails();

            if (timerData.length === 0) {
                showNotification('No running timers found', 'info');
                return;
            }

            // Show confirmation modal
            showConfirmationModal(timerData);

        } catch (error) {
            console.error('NewStopAllButton: Error handling click:', error);
            showNotification('Error loading timer details', 'error');
        } finally {
            isProcessing = false;
            window.stopAllInProgress = false; // Clear global flag
            button.classList.remove('processing');
        }
    }

    /**
     * Fetch detailed information about running timers
     */
    async function fetchRunningTimerDetails() {
        try {
            const response = await fetch(CONFIG.API_ENDPOINTS.GET_DATA + '?nocache=' + Date.now());
            const data = await response.json();

            // console.log('API Response:', data); // Debug log removed

            if (data && data.status === 'success' && data.timers) {
                const runningTimers = [];

                // Convert timers object to array and filter running ones
                Object.values(data.timers).forEach(timer => {
                    if (timer.is_running === 1 || timer.is_running === '1') {
                        // console.log('Processing running timer:', timer); // Debug log removed

                        // Calculate session time and earnings using current time vs start_time
                        const sessionData = calculateSessionData(timer, data.levels);

                        runningTimers.push({
                            ...timer,
                            sessionTime: sessionData.sessionTime,
                            sessionEarnings: sessionData.sessionEarnings,
                            formattedTime: formatTime(sessionData.sessionTime),
                            formattedEarnings: '$' + sessionData.sessionEarnings.toFixed(2) // Changed to 2 decimal places
                        });
                    }
                });

                // console.log('Running timers processed:', runningTimers); // Debug log removed
                return runningTimers;
            }
            return [];
        } catch (error) {
            console.error('NewStopAllButton: Error fetching timer details:', error);
            return [];
        }
    }

    /**
     * Calculate session time and earnings for a timer
     */
    function calculateSessionData(timer, levels) {
        // Get current time in Cairo timezone (UTC+2)
        const now = new Date();
        const cairoNow = new Date(now.getTime() + (3 * 60 * 60 * 1000)); // Add 3 hours for Cairo timezone

        // Use start_time for current session calculation
        let startTime;
        if (timer.start_time) {
            try {
                // The start_time from the database is already a UTC timestamp string (e.g., "YYYY-MM-DD HH:MM:SS")
                // It needs to be parsed as UTC.
                if (typeof timer.start_time !== 'string' || !timer.start_time.includes(':')) {
                    console.error('Invalid start_time string from DB (expected UTC string):', timer.start_time);
                    return { sessionTime: 0, sessionEarnings: 0 };
                }
                // Correctly parse the UTC string by appending 'Z'
                startTime = new Date(timer.start_time.replace(' ', 'T') + 'Z');

                // Verify the date is valid
                if (isNaN(startTime.getTime())) {
                    console.error('Invalid parsed UTC start_time from string:', timer.start_time, startTime);
                    return { sessionTime: 0, sessionEarnings: 0 };
                }
            } catch (e) {
                console.error('Error parsing UTC start_time string:', timer.start_time, e);
                return { sessionTime: 0, sessionEarnings: 0 };
            }
        } else {
            console.warn('Timer missing start_time:', timer);
            return { sessionTime: 0, sessionEarnings: 0 };
        }

        // Calculate actual session time in seconds
        const sessionSeconds = Math.max(0, Math.floor((now - startTime) / 1000));

        // Get reward rate - try multiple sources in order of preference
        let rewardRate = 0;

        // 1. Try to get rate directly from timer (most reliable for current session)
        if (timer.reward_rate_per_hour) {
            rewardRate = parseFloat(timer.reward_rate_per_hour);
        }
        // 2. Try hourly_rate field from timer
        else if (timer.hourly_rate) {
            rewardRate = parseFloat(timer.hourly_rate);
        }
        // 3. Fall back to levels data
        else if (levels && timer.current_level) {
            const levelData = levels[timer.current_level];
            if (levelData) {
                rewardRate = parseFloat(levelData.reward_rate_per_hour || levelData.reward_rate || 0);
            }
        }

        // Calculate current session earnings (only for time since start_time)
        const sessionEarnings = (sessionSeconds / 3600) * rewardRate;

        // console.log('=== SESSION CALCULATION DEBUG ==='); // Debug block removed
        // console.log('Timer Name:', timer.name);
        // console.log('Raw start_time from DB (UTC):', timer.start_time);
        // console.log('Parsed start_time (UTC):', startTime.toISOString());
        // console.log('Current time (UTC):', now.toISOString());
        // console.log('Current time (Cairo):', cairoNow.toISOString());
        // console.log('Time difference (ms):', now - startTime);
        // console.log('Time difference (minutes):', Math.floor((now - startTime) / 1000 / 60));
        // console.log('Session seconds calculated:', sessionSeconds);
        // console.log('Session minutes calculated:', Math.floor(sessionSeconds / 60));
        // console.log('Session hours calculated:', Math.floor(sessionSeconds / 3600));
        // console.log('Reward rate:', rewardRate);
        // console.log('Session earnings:', sessionEarnings);
        // console.log('Formatted time:', formatTime(sessionSeconds));
        // console.log('=== END DEBUG ===');

        return {
            sessionTime: sessionSeconds,
            sessionEarnings: sessionEarnings
        };
    }

    /**
     * Format time in seconds to readable format
     */
    function formatTime(seconds) {
        const hours = Math.floor(seconds / 3600);
        const minutes = Math.floor((seconds % 3600) / 60);
        const secs = Math.floor(seconds % 60);

        if (hours > 0) {
            return `${hours}h ${minutes}m ${secs}s`;
        } else if (minutes > 0) {
            return `${minutes}m ${secs}s`;
        } else {
            return `${secs}s`;
        }
    }

    /**
     * Show confirmation modal with timer details
     */
    function showConfirmationModal(timers) {
        // Calculate totals
        const totalEarnings = timers.reduce((sum, timer) => sum + timer.sessionEarnings, 0);
        const totalTime = timers.reduce((sum, timer) => sum + timer.sessionTime, 0);

        // Create modal HTML
        const modalHTML = `
            <div id="stop-all-modal" class="stop-all-modal-overlay">
                <div class="stop-all-modal">
                    <div class="modal-header">
                        <h3>Stop All Running Timers</h3>
                        <button class="modal-close" onclick="closeStopAllModal()">&times;</button>
                    </div>
                    <div class="modal-body">
                        <p class="modal-warning">
                            Are you sure you want to stop all <strong>${timers.length}</strong> running timer${timers.length > 1 ? 's' : ''}?
                        </p>

                        <div class="timer-summary">
                            <div class="summary-totals">
                                <!-- Total Session Time Removed -->
                                <div class="total-item">
                                    <span class="total-label">Total Earnings:</span>
                                    <span class="total-value earnings">$${totalEarnings.toFixed(2)}</span>
                                </div>
                            </div>
                        </div>

                        <div class="timer-list">
                            <h4>Running Timers:</h4>
                            ${timers.map(timer => `
                                <div class="timer-item">
                                    <div class="timer-name">${escapeHtml(timer.name || 'Timer #' + timer.id)}</div>
                                    <div class="timer-details">
                                        <span class="timer-time">${timer.formattedTime}</span>
                                        <span class="timer-earnings">${timer.formattedEarnings}</span>
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="modal-btn cancel-btn" onclick="closeStopAllModal()">Cancel</button>
                        <button class="modal-btn confirm-btn" onclick="confirmStopAll()">Stop All Timers</button>
                    </div>
                </div>
            </div>
        `;

        // Add modal to page
        document.body.insertAdjacentHTML('beforeend', modalHTML);

        // Add modal styles
        addModalStyles();

        // Store timer data for confirmation
        window.NewStopAllButton.pendingTimers = timers;
    }

    /**
     * Add modal styles
     */
    function addModalStyles() {
        if (document.getElementById('stop-all-modal-styles')) return;

        const styles = `
            <style id="stop-all-modal-styles">
                .stop-all-modal-overlay {
                    position: fixed;
                    top: 0;
                    left: 0;
                    width: 100%;
                    height: 100%;
                    background-color: rgba(0, 0, 0, 0.7);
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    z-index: 10000;
                    animation: fadeIn 0.3s ease;
                }

                .stop-all-modal {
                    background-color: var(--bg-dark, #2a2a2a);
                    border: 1px solid var(--border-color, #444);
                    border-radius: 8px;
                    max-width: 500px;
                    width: 90%;
                    max-height: 80vh;
                    overflow-y: auto;
                    animation: slideIn 0.3s ease;
                }

                .modal-header {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    padding: 20px;
                    border-bottom: 1px solid var(--border-color, #444);
                }

                .modal-header h3 {
                    margin: 0;
                    color: var(--text-primary, #ffffff);
                    font-size: 18px;
                }

                .modal-close {
                    background: none;
                    border: none;
                    font-size: 24px;
                    color: var(--text-secondary, #ccc);
                    cursor: pointer;
                    padding: 0;
                    width: 30px;
                    height: 30px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                }

                .modal-close:hover {
                    color: var(--text-primary, #ffffff);
                }

                .modal-body {
                    padding: 20px;
                }

                .modal-warning {
                    color: var(--text-primary, #ffffff);
                    margin-bottom: 20px;
                    font-size: 16px;
                }

                .timer-summary {
                    background-color: rgba(0, 0, 0, 0.3);
                    border-radius: 6px;
                    padding: 15px;
                    margin-bottom: 20px;
                }

                .summary-totals {
                    display: flex;
                    flex-direction: column;
                    gap: 10px;
                }

                .total-item {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                }

                .total-label {
                    color: var(--text-secondary, #ccc);
                    font-weight: 500;
                }

                .total-value {
                    color: var(--text-primary, #ffffff);
                    font-weight: bold;
                }

                .total-value.earnings {
                    color: #4caf50;
                }

                .timer-list h4 {
                    color: var(--text-primary, #ffffff);
                    margin: 0 0 15px 0;
                    font-size: 16px;
                }

                .timer-item {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    padding: 10px;
                    background-color: rgba(255, 255, 255, 0.05);
                    border-radius: 4px;
                    margin-bottom: 8px;
                }

                .timer-name {
                    color: var(--text-primary, #ffffff);
                    font-weight: 500;
                    flex: 1;
                    margin-right: 15px;
                }

                .timer-details {
                    display: flex;
                    flex-direction: column;
                    align-items: flex-end;
                    gap: 4px;
                }

                .timer-time {
                    color: var(--text-secondary, #ccc);
                    font-size: 14px;
                }

                .timer-earnings {
                    color: #4caf50;
                    font-weight: bold;
                    font-size: 14px;
                }

                .modal-footer {
                    display: flex;
                    justify-content: flex-end;
                    gap: 10px;
                    padding: 20px;
                    border-top: 1px solid var(--border-color, #444);
                }

                .modal-btn {
                    padding: 10px 20px;
                    border: none;
                    border-radius: 4px;
                    font-size: 14px;
                    font-weight: 500;
                    cursor: pointer;
                    transition: all 0.2s ease;
                }

                .cancel-btn {
                    background-color: var(--bg-light, #444);
                    color: var(--text-primary, #ffffff);
                }

                .cancel-btn:hover {
                    background-color: var(--bg-hover, #555);
                }

                .confirm-btn {
                    background-color: #d32f2f;
                    color: white;
                }

                .confirm-btn:hover {
                    background-color: #b71c1c;
                }

                @keyframes fadeIn {
                    from { opacity: 0; }
                    to { opacity: 1; }
                }

                @keyframes slideIn {
                    from { transform: translateY(-50px); opacity: 0; }
                    to { transform: translateY(0); opacity: 1; }
                }

                @keyframes fadeOut {
                    from { opacity: 1; }
                    to { opacity: 0; }
                }

                @keyframes slideInRight {
                    from { transform: translateX(100%); opacity: 0; }
                    to { transform: translateX(0); opacity: 1; }
                }

                @keyframes slideOutRight {
                    from { transform: translateX(0); opacity: 1; }
                    to { transform: translateX(100%); opacity: 0; }
                }

                @media (max-width: 768px) {
                    .stop-all-modal {
                        width: 95%;
                        margin: 10px;
                    }

                    .timer-item {
                        flex-direction: column;
                        align-items: flex-start;
                        gap: 8px;
                    }

                    .timer-details {
                        align-items: flex-start;
                        width: 100%;
                    }
                }
            </style>
        `;

        document.head.insertAdjacentHTML('beforeend', styles);
    }

    /**
     * Utility function to escape HTML
     */
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    /**
     * Show notification message
     */
    function showNotification(message, type = 'info') {
        // Try to use existing notification system
        if (typeof displayNotification === 'function') {
            displayNotification(message, type);
            return;
        }

        // Fallback notification
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.textContent = message;
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background-color: ${type === 'error' ? '#f44336' : type === 'success' ? '#4caf50' : '#2196f3'};
            color: white;
            padding: 12px 20px;
            border-radius: 4px;
            z-index: 10001;
            animation: slideInRight 0.3s ease;
        `;

        document.body.appendChild(notification);

        setTimeout(() => {
            notification.style.animation = 'slideOutRight 0.3s ease';
            setTimeout(() => notification.remove(), 300);
        }, 3000);
    }

    // Store functions in namespace for external access
    window.NewStopAllButton.initialize = initialize;
    window.NewStopAllButton.updateCounter = updateCounter;
    window.NewStopAllButton.cleanup = function() {
        if (updateInterval) {
            clearInterval(updateInterval);
            updateInterval = null;
        }
    };

    // Auto-initialize
    initialize();

    // Cleanup on page unload
    window.addEventListener('beforeunload', window.NewStopAllButton.cleanup);

})();

// Global functions for modal interaction (needed for onclick handlers)
window.closeStopAllModal = function() {
    const modal = document.getElementById('stop-all-modal');
    if (modal) {
        modal.style.animation = 'fadeOut 0.3s ease';
        setTimeout(() => modal.remove(), 300);
    }
    // Clear pending timers
    if (window.NewStopAllButton) {
        window.NewStopAllButton.pendingTimers = null;
    }
};

window.confirmStopAll = async function() {
    const pendingTimers = window.NewStopAllButton?.pendingTimers;
    if (!pendingTimers || pendingTimers.length === 0) {
        window.closeStopAllModal();
        return;
    }

    try {
        // Disable confirm button
        const confirmBtn = document.querySelector('.confirm-btn');
        if (confirmBtn) {
            confirmBtn.disabled = true;
            confirmBtn.textContent = 'Stopping...';
        }

        // Prepare timer data for API
        const timerData = pendingTimers.map(timer => ({
            id: timer.id,
            name: timer.name || `Timer #${timer.id}`
        }));

        // Call stop all API - Use timer_action.php for proper Hub integration
        const response = await fetch('api/timer_action.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-By': 'NewStopAllButton'
            },
            body: JSON.stringify({
                action: 'stop_all',
                timer_names: timerData
            })
        });

        const result = await response.json();

        if (result.status === 'success') {
            // Show success notification - timer_action.php returns different format
            const totalEarnings = result.total_reward_earned_cycle || result.bank_addition || 0;
            const stoppedCount = result.stopped_timers ? result.stopped_timers.length : timerData.length;
            const message = `Successfully stopped ${stoppedCount} timer${stoppedCount > 1 ? 's' : ''}. Earned $${parseFloat(totalEarnings).toFixed(4)}`;

            if (typeof displayNotification === 'function') {
                displayNotification(message, 'success');
            } else {
                alert(message);
            }

            // Close modal
            window.closeStopAllModal();

            // Update counter
            if (window.NewStopAllButton?.updateCounter) {
                setTimeout(() => window.NewStopAllButton.updateCounter(), 1000);
            }

            // Reload page if on main timer page
            if (window.location.pathname.endsWith('index.php') ||
                window.location.pathname.endsWith('/') ||
                window.location.pathname.includes('timer8')) {
                setTimeout(() => location.reload(), 1500);
            }

        } else {
            throw new Error(result.message || 'Failed to stop timers');
        }

    } catch (error) {
        console.error('Error stopping timers:', error);

        if (typeof displayNotification === 'function') {
            displayNotification('Error stopping timers: ' + error.message, 'error');
        } else {
            alert('Error stopping timers: ' + error.message);
        }

        // Re-enable confirm button
        const confirmBtn = document.querySelector('.confirm-btn');
        if (confirmBtn) {
            confirmBtn.disabled = false;
            confirmBtn.textContent = 'Stop All Timers';
        }
    } finally {
        // Clear global flag to allow other stop operations
        window.stopAllInProgress = false;
    }
};

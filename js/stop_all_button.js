// This file has been completely removed and replaced with new_stop_all_button.js
// The old stop all button implementation has been removed
    function showFallbackNotification(message, type = 'info') {
        const notificationContainer = document.getElementById('notification-container');
        if (notificationContainer) {
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;

            const iconSpan = document.createElement('span');
            iconSpan.className = 'notification-icon';
            switch (type) {
                case 'success': iconSpan.textContent = '✓'; break;
                case 'error': iconSpan.textContent = '✕'; break;
                case 'warning': iconSpan.textContent = '!'; break;
                default: iconSpan.textContent = 'ℹ';
            }

            const contentDiv = document.createElement('div');
            contentDiv.className = 'notification-content';
            const messageP = document.createElement('p');
            messageP.textContent = message;
            contentDiv.appendChild(messageP);

            notification.appendChild(iconSpan);
            notification.appendChild(contentDiv);
            notificationContainer.appendChild(notification);

            // Auto-remove after 3 seconds
            setTimeout(() => {
                notification.style.opacity = '0';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        } else {
            // Ultimate fallback - just log to console
            console.log(`Notification (${type}): ${message}`);
        }
    }

    /**
     * Handle the stop all button click
     */
    async function handleStopAllClick(event) {
        // Stop event propagation to prevent other handlers from firing
        event.stopPropagation();
        event.preventDefault();

        const stopAllBtn = window.StopAllButtonManager.stopAllBtn || document.getElementById('stop-all-btn');
        const runningTimersCount = document.getElementById('running-timers-count');

        // Skip if no running timers
        if (runningTimersCount && runningTimersCount.textContent === '0') return;

        // Get running timer details for confirmation
        try {
            const response = await fetch('api/get_data.php');
            const data = await response.json();

            if (data && data.status === 'success' && data.timers) {
                // Filter running timers
                const runningTimers = Object.values(data.timers).filter(timer => timer.is_running === '1');
                const runningCount = runningTimers.length;

                if (runningCount === 0) {
                    return; // No timers running
                }

                // Show confirmation modal
                await showStopAllConfirmation(runningTimers, runningCount);
            } else {
                // Fallback to basic confirmation
                await showBasicStopAllConfirmation();
            }
        } catch (error) {
            console.error('Error fetching timer details:', error);
            // Fallback to basic confirmation
            await showBasicStopAllConfirmation();
        }
    }

    /**
     * Show detailed confirmation modal with timer information
     */
    async function showStopAllConfirmation(runningTimers, runningCount) {
        // Calculate total hours and earnings
        let totalSessionHours = 0;
        let totalSessionEarnings = 0;

        // Generate list of running timers
        const timerNamesList = runningTimers.map(timer => {
            const timerName = timer.name || 'Unnamed Timer';

            // Calculate session time
            const startTime = new Date(timer.start_time);
            const currentTime = new Date();
            const currentSeconds = Math.floor((currentTime - startTime) / 1000);
            const sessionHours = (currentSeconds / 3600).toFixed(2);
            totalSessionHours += parseFloat(sessionHours);

            // Calculate session earnings
            const rewardRate = parseFloat(timer.hourly_rate || 0);
            const sessionEarnings = (currentSeconds / 3600) * rewardRate;
            totalSessionEarnings += sessionEarnings;

            return `<li style="margin-left: 10px; margin-top: 5px; list-style-type: disc;">
                ${timerName} - ${sessionHours}h
            </li>`;
        }).join('');

        // Add summary of total hours and earnings
        const summaryInfo = `
            <div style="margin-top: 15px; padding-top: 10px; border-top: 1px solid rgba(255,255,255,0.2);">
                <p style="margin: 5px 0;">Total session hours: <strong>${totalSessionHours.toFixed(2)}h</strong></p>
                <p style="margin: 5px 0;">Total earned from sessions: <strong style="color: #67c23a;">+$${totalSessionEarnings.toFixed(2)}</strong></p>
            </div>
        `;

        const message = `Are you sure you want to stop all ${runningCount} running timers?<ul style="margin-top: 10px; padding-left: 15px;">${timerNamesList}</ul>${summaryInfo}`;

        // Show confirmation dialog using modal
        if (typeof modal !== 'undefined') {
            modal.show({
                title: 'Stop All Timers',
                message: message,
                confirmText: 'Stop All',
                cancelText: 'Cancel',
                type: 'warning',
                onConfirm: async function() {
                    await executeStopAllTimers(runningTimers);
                }
            });
        } else {
            // Create a modal if it doesn't exist
            if (typeof createSimpleModal === 'function') {
                createSimpleModal('Stop All Timers', message, 'Stop All', 'Cancel', 'warning', async function() {
                    await executeStopAllTimers(runningTimers);
                });
            } else {
                // Ultimate fallback - basic confirm
                if (confirm(`Are you sure you want to stop all ${runningCount} running timers?`)) {
                    await executeStopAllTimers(runningTimers);
                }
            }
        }
    }

    /**
     * Show basic confirmation modal
     */
    async function showBasicStopAllConfirmation() {
        const message = 'Are you sure you want to stop all running timers?';

        if (typeof modal !== 'undefined') {
            modal.show({
                title: 'Stop All Timers',
                message: message,
                confirmText: 'Stop All',
                cancelText: 'Cancel',
                type: 'warning',
                onConfirm: async function() {
                    await executeStopAllTimers([]);
                }
            });
        } else {
            // Create a modal if it doesn't exist
            if (typeof createSimpleModal === 'function') {
                createSimpleModal('Stop All Timers', message, 'Stop All', 'Cancel', 'warning', async function() {
                    await executeStopAllTimers([]);
                });
            } else {
                // Ultimate fallback - basic confirm
                if (confirm(message)) {
                    await executeStopAllTimers([]);
                }
            }
        }
    }

    /**
     * Execute the actual stop all timers operation
     */
    async function executeStopAllTimers(runningTimers) {
        const stopAllBtn = window.StopAllButtonManager.stopAllBtn || document.getElementById('stop-all-btn');
        const runningTimersCount = document.getElementById('running-timers-count');

        // Disable button during operation
        stopAllBtn.disabled = true;
        stopAllBtn.classList.add('stopping');

        try {
            const response = await fetch('api/stop_all_timers.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-By': 'StopAllButtonManager' // Custom header to identify our requests
                },
                body: JSON.stringify({
                    timer_names: runningTimers
                })
            });

            const data = await response.json();

            if (data && data.status === 'success') {
                // Success notification
                if (typeof displayNotification === 'function') {
                    try {
                        displayNotification('All timers stopped successfully', 'success');
                    } catch (notifError) {
                        console.warn('displayNotification failed:', notifError);
                        // Fallback notification
                        showFallbackNotification('All timers stopped successfully', 'success');
                    }
                } else {
                    showFallbackNotification('All timers stopped successfully', 'success');
                }

                // Update the counter to 0
                if (runningTimersCount) {
                    runningTimersCount.textContent = '0';
                    runningTimersCount.style.display = 'none';
                }

                // Update the button state
                stopAllBtn.classList.remove('has-running-timers');

                // Update timer UI if we're not on the search page
                if (!window.isSearchPage && typeof updateRunningTimerCount === 'function') {
                    updateRunningTimerCount();
                }

                // Reload the page if we're on the timer page
                if (window.location.pathname.endsWith('index.php') ||
                    window.location.pathname.endsWith('/')) {
                    setTimeout(() => location.reload(), 1000);
                }
            } else {
                // Error notification
                const message = data?.message || 'Failed to stop all timers';
                if (typeof displayNotification === 'function') {
                    try {
                        displayNotification(message, 'error');
                    } catch (notifError) {
                        console.warn('displayNotification failed:', notifError);
                        // Fallback notification
                        showFallbackNotification(message, 'error');
                    }
                } else {
                    showFallbackNotification(message, 'error');
                }
            }
        } catch (error) {
            console.error('Failed to stop all timers:', error);
            // Error notification
            if (typeof displayNotification === 'function') {
                try {
                    displayNotification('Failed to stop all timers', 'error');
                } catch (notifError) {
                    console.warn('displayNotification failed:', notifError);
                    // Fallback notification
                    showFallbackNotification('Failed to stop all timers', 'error');
                }
            } else {
                showFallbackNotification('Failed to stop all timers', 'error');
            }
        } finally {
            // Re-enable the button
            stopAllBtn.disabled = false;
            stopAllBtn.classList.remove('stopping');
        }
    }

    /**
     * Initialize the running timers counter
     */
    function initializeCounter() {
        // Store reference to our updateRunningCount in the namespace
        window.StopAllButtonManager.updateCount = updateRunningCount;

        // Run it once immediately
        updateRunningCount();

        // Set interval to update count periodically, store the interval ID
        window.StopAllButtonManager.counterInterval = setInterval(updateRunningCount, 30000); // Update every 30 seconds
    }

    /**
     * Update the running timers count
     */
    async function updateRunningCount() {
        const runningTimersCount = document.getElementById('running-timers-count');
        const stopAllBtn = window.StopAllButtonManager.stopAllBtn || document.getElementById('stop-all-btn');

        if (!runningTimersCount || !stopAllBtn) return;

        try {
            const response = await fetch('api/get_data.php?count_only=1&nocache=' + new Date().getTime(), {
                headers: {
                    'X-Requested-By': 'StopAllButtonManager' // Custom header to identify our requests
                }
            });

            const data = await response.json();

            if (data && data.status === 'success') {
                // Get the running count
                let count = 0;

                if (data.running_count !== undefined) {
                    // Direct count from API
                    count = parseInt(data.running_count) || 0;
                } else if (data.timers) {
                    // Calculate from timer data
                    if (Array.isArray(data.timers)) {
                        count = data.timers.filter(timer => timer.is_running === '1').length;
                    } else {
                        count = Object.values(data.timers).filter(timer => timer.is_running === '1').length;
                    }
                }

                // Update the counter display
                runningTimersCount.textContent = count;

                // Update visibility and styling
                if (count === 0) {
                    runningTimersCount.style.display = 'none';
                    stopAllBtn.classList.remove('has-running-timers');
                } else {
                    runningTimersCount.style.display = 'inline-flex';
                    stopAllBtn.classList.add('has-running-timers');
                }

                // Store count in the namespace
                window.StopAllButtonManager.count = count;
            }
        } catch (error) {
            console.error('Error updating running timer count:', error);
        }
    }

    // Ensure fixed controls is displayed
    function ensureFixedControlsVisible() {
        const fixedControls = document.querySelector('.fixed-controls');
        if (fixedControls) {
            fixedControls.style.display = 'flex';
        }
    }

    // Add button style
    function addButtonStyles() {
        // Only add styles once
        if (document.getElementById('stop-all-btn-styles')) return;

        const style = document.createElement('style');
        style.id = 'stop-all-btn-styles';
        style.textContent = `
            #stop-all-btn.stopping {
                opacity: 0.7;
                cursor: wait;
            }
            .fixed-controls {
                display: flex !important;
            }
            #running-timers-count {
                position: absolute;
                top: -5px;
                right: -5px;
                background-color: #ff4d4f;
                color: white;
                border-radius: 10px;
                min-width: 18px;
                height: 18px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 12px;
                font-weight: bold;
                padding: 0 4px;
            }
        `;
        document.head.appendChild(style);
    }

    // Call these functions during initialization
    function initialize() {
        ensureFixedControlsVisible();
        addButtonStyles();
    }

    // Store our functions in the namespace
    window.StopAllButtonManager.initialize = initialize;
    window.StopAllButtonManager.updateRunningCount = updateRunningCount;
    window.StopAllButtonManager.handleStopAllClick = handleStopAllClick;

    // Clean up function for page unload
    function cleanup() {
        if (window.StopAllButtonManager.counterInterval) {
            clearInterval(window.StopAllButtonManager.counterInterval);
        }
    }

    // Add unload event listener
    window.addEventListener('beforeunload', cleanup);

    // Call initialize on load
    initialize();
})();
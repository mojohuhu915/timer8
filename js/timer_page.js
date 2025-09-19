document.addEventListener('DOMContentLoaded', () => {
    // Check if we're on the search page (flag set in search.php)
    const isSearchPage = window.isSearchPage === true;

    // --- Configuration ---
    // --- Configuration (Timer Page Specific) ---
    const POLLING_INTERVAL_MS = 5000;
    const PROGRESS_UPDATE_MS = 1000; // Only update progress every second instead of every UI tick
    const UI_TICK_INTERVAL_MS = 50; // Faster tick can make progress look smoother
    // API_BASE_URL and RANK_ICONS moved to js/common.js

    // --- State Variables (Timer Page Specific) ---
    let timers = {};
    let bankBalance = 0.0;
    let difficultyMultiplier = 1.0;
    let levelsConfig = {};
    let pollingIntervalId = null;
    let uiTickIntervalId = null;
    let isPolling = false;
    let isInitialDataLoaded = false; // Flag to track if initial data is loaded
    let pendingActions = new Set(); // Stores timer IDs with pending actions

    // Make timers available globally so StopAllButtonManager can use it
    window.timers = timers;

    // Add a timestamp tracker for each timer's progress updates
    let progressUpdateTimestamps = {};

    // --- DOM Elements ---
    const timerList = document.getElementById('timer-list');
    const currentBalanceEl = document.getElementById('current-balance');
    const stopAllBtn = document.getElementById('stop-all-btn');
    const resetAllBtn = document.getElementById('reset-all-btn'); // Assuming this exists in your HTML
    const addTimerBtn = document.getElementById('add-timer-btn');
    const timerTemplate = document.getElementById('timer-template');
    const notificationContainer = document.getElementById('notification-container');
    const connectionStatusEl = document.getElementById('connection-status');
    const searchInput = document.getElementById('search-input');
    const runningTimersCountEl = document.getElementById('running-timers-count');
    const totalGainedValueEl = document.getElementById('total-gained-value');

    // Check if we're on a page that uses timers
    const hasTimerFeatures = !!timerList && !!timerTemplate && !isSearchPage;

    // --- Event Listeners ---
    // No longer need click handler for global bank balance as it's now in the header

    // --- Timer Specific Calculation Functions ---
    // Utility functions (formatTimeWithMilliseconds, displayNotification, displayStatus, apiCall) moved to js/common.js

    // Calculate current seconds for a running timer's session
    function calculateCurrentSeconds(timerData) {
        if (!timerData) return 0;
        if (!timerData.is_running || !timerData.start_time) {
            return 0;
        }
        try {
            const startTime = new Date(timerData.start_time.replace(' ', 'T') + 'Z'); // Append 'Z' to specify UTC
            if (!isNaN(startTime.getTime())) {
                const elapsedSeconds = (Date.now() - startTime.getTime()) / 1000;
                return Math.max(0, elapsedSeconds);
            } else {
            }
        } catch (e) {
            // Error calculating time
        }
        return 0;
    }

    // Calculate current earnings for a running timer's session
    function calculateCurrentEarnings(timerData, totalSeconds) {
        if (!timerData || !levelsConfig[timerData.current_level]) return 0;
        if (!timerData.is_running || !timerData.start_time) return 0;
        try {
            const startTime = new Date(timerData.start_time.replace(' ', 'T') + 'Z');
            if (!isNaN(startTime.getTime())) {
                const elapsedSeconds = (Date.now() - startTime.getTime()) / 1000;
                const baseRewardRate = parseFloat(levelsConfig[timerData.current_level].reward_rate_per_hour) || 0;
                const timerType = timerData.timer_type || 'earning';

                // For consuming timers: always 2x the earning rate (negative)
                // For earning timers: use the stored multiplier
                let currentSessionEarnings;
                if (timerType === 'consuming') {
                    const rewardRate = baseRewardRate * 2.0; // Always 2x for consuming
                    currentSessionEarnings = (elapsedSeconds / 3600.0) * rewardRate;
                    currentSessionEarnings = -Math.abs(currentSessionEarnings); // Make negative
                } else {
                    const multiplier = parseFloat(timerData.multiplier) || 1.0;
                    const rewardRate = baseRewardRate * multiplier;
                    currentSessionEarnings = (elapsedSeconds / 3600.0) * rewardRate;
                }

                return currentSessionEarnings;
            }
        } catch (e) {
            // Error calculating earnings
        }
        return 0;
    }

    // Calculate current session time in hours
    function calculateCurrentSessionHours(timerData) {
        if (!timerData || !timerData.is_running || !timerData.start_time) return 0;
        try {
            const startTime = new Date(timerData.start_time.replace(' ', 'T') + 'Z');
            if (!isNaN(startTime.getTime())) {
                const elapsedSeconds = (Date.now() - startTime.getTime()) / 1000;
                return elapsedSeconds / 3600.0;
            }
        } catch (e) {
            // Error calculating session hours
        }
        return 0;
    }

    // STOP-ALL POPUP SPECIFIC FUNCTIONS (using local time parsing)
    // These functions are specifically for the stop-all popup to show correct session times
    function calculateCurrentSecondsForStopAll(timerData) {
        if (!timerData) return 0;
        if (!timerData.is_running || !timerData.start_time) {
            return 0;
        }
        try {
            console.log('STOP-ALL DEBUG: Timer', timerData.name, 'start_time:', timerData.start_time);
            // Parse the datetime format from database (e.g., "2025-05-25 23:35:15")
            // The database stores time in local timezone, so we need to parse it as local time
            const [datePart, timePart] = timerData.start_time.split(' ');
            const [year, month, day] = datePart.split('-').map(Number);
            const [hour, minute, second] = timePart.split(':').map(Number);

            // Create Date object in local timezone (no UTC conversion)
            const startTime = new Date(year, month - 1, day, hour, minute, second);
            console.log('STOP-ALL DEBUG: Parsed start time:', startTime);
            console.log('STOP-ALL DEBUG: Current time:', new Date());

            if (!isNaN(startTime.getTime())) {
                const elapsedSeconds = (Date.now() - startTime.getTime()) / 1000;
                console.log('STOP-ALL DEBUG: Elapsed seconds:', elapsedSeconds);
                return Math.max(0, elapsedSeconds);
            } else {
                console.log('STOP-ALL DEBUG: Invalid start time');
            }
        } catch (e) {
            console.log('STOP-ALL DEBUG: Error calculating time:', e);
        }
        return 0;
    }

    function calculateCurrentEarningsForStopAll(timerData, totalSeconds) {
        if (!timerData || !levelsConfig[timerData.current_level]) return 0;
        if (!timerData.is_running || !timerData.start_time) return 0;
        try {
            // Parse the datetime format from database (e.g., "2025-05-25 23:35:15")
            // The database stores time in local timezone, so we need to parse it as local time
            const [datePart, timePart] = timerData.start_time.split(' ');
            const [year, month, day] = datePart.split('-').map(Number);
            const [hour, minute, second] = timePart.split(':').map(Number);

            // Create Date object in local timezone (no UTC conversion)
            const startTime = new Date(year, month - 1, day, hour, minute, second);

            if (!isNaN(startTime.getTime())) {
                const elapsedSeconds = (Date.now() - startTime.getTime()) / 1000;
                const baseRewardRate = parseFloat(levelsConfig[timerData.current_level].reward_rate_per_hour) || 0;
                const timerType = timerData.timer_type || 'earning';

                // For consuming timers: always 2x the earning rate (negative)
                // For earning timers: use the stored multiplier
                let currentSessionEarnings;
                if (timerType === 'consuming') {
                    const rewardRate = baseRewardRate * 2.0; // Always 2x for consuming
                    currentSessionEarnings = (elapsedSeconds / 3600.0) * rewardRate;
                    currentSessionEarnings = -Math.abs(currentSessionEarnings); // Make negative
                } else {
                    const multiplier = parseFloat(timerData.multiplier) || 1.0;
                    const rewardRate = baseRewardRate * multiplier;
                    currentSessionEarnings = (elapsedSeconds / 3600.0) * rewardRate;
                }

                return currentSessionEarnings;
            }
        } catch (e) {
            // Error calculating earnings
        }
        return 0;
    }

    // --- Function to Calculate and Render Progress ---
    function calculateAndRenderProgress(timerEl, timerData, currentTotalHours, forceUpdate = false) {
        if (!timerEl || !timerData || !levelsConfig) return;

        // Implement debouncing for progress updates to prevent flickering
        const timerId = timerData.id;
        const currentTime = Date.now();

        // Skip updates unless forced or enough time has passed since last update
        if (!forceUpdate && progressUpdateTimestamps[timerId] &&
            (currentTime - progressUpdateTimestamps[timerId] < PROGRESS_UPDATE_MS)) {
            return;
        }

        // Update timestamp
        progressUpdateTimestamps[timerId] = currentTime;

        try {
            const currentLevel = parseInt(timerData.current_level) || 1;
            const maxLevel = Math.max(...Object.keys(levelsConfig).map(k => parseInt(k)));
            const isMaxLevel = currentLevel >= maxLevel;

            // Use the efficient method to get hours
            const getEffectiveHoursRequired = (level) => {
                if (!levelsConfig[level]) return null;
                if (level === 1) return 0.0;
                const baseHours = parseFloat(levelsConfig[level].hours_required);
                if (isNaN(baseHours)) return null;
                return baseHours * difficultyMultiplier;
            };

            // Calculate progress percentage
            let progressPercentage;
            if (isMaxLevel) {
                progressPercentage = 100;
            } else {
                const currentThreshold = getEffectiveHoursRequired(currentLevel) || 0;
                const nextThreshold = getEffectiveHoursRequired(currentLevel + 1);

                if (nextThreshold === null || nextThreshold <= currentThreshold) {
                    progressPercentage = 100;
                } else {
                    const hoursTowardsNext = Math.max(0, currentTotalHours - currentThreshold);
                    const hoursNeeded = nextThreshold - currentThreshold;

                    // Fix for NaN% issue - ensure we never divide by zero or undefined
                    progressPercentage = (!hoursNeeded || hoursNeeded <= 0) ?
                        100 : // If hoursNeeded is zero or negative, set to 100%
                        Math.min(100, (hoursTowardsNext / hoursNeeded) * 100);

                    // Round to 1 decimal place for stability
                    progressPercentage = Math.round(progressPercentage * 10) / 10;
                }
            }

            // Update UI elements
            const progressBarFill = timerEl.querySelector('.timer-progress-fill');
            const progressText = timerEl.querySelector('.timer-progress-text');

            if (progressBarFill) {
                progressBarFill.style.width = `${progressPercentage}%`;
            }

            if (progressText) {
                // Check if this is a "New Tracker By AI" timer by name
                const isAITracker = timerData.name && timerData.name.toLowerCase().includes('tracker by ai');

                // Always display percentage for AI trackers and generally prefer percentage over MAX
                // Only show MAX if it's truly at max level AND not an AI tracker
                const textContent = isNaN(progressPercentage) ?
                    `${Math.floor(0)}%` : // If it's NaN, show 0% instead of MAX
                    (isMaxLevel && !isAITracker) ? 'MAX' : `${Math.floor(progressPercentage)}%`;

                // Only update text if it's actually changed
                if (progressText.textContent !== textContent) {
                    progressText.textContent = textContent;
                }
            }
        } catch (error) {
            // Silent error handling was here, but now let's at least set something sensible
            const progressText = timerEl.querySelector('.timer-progress-text');
            if (progressText && progressText.textContent === 'NaN%') {
                progressText.textContent = '0%';
            }
        }
    }

    // Renders a single timer
    function renderTimer(timerId) {
        if (!timers || !timers[timerId]) {
            return;
        }

        try {
            const timerData = timers[timerId];
            let timerEl = timerList.querySelector(`.timer-item[data-timer-id='${timerId}']`);

            if (!timerEl) {
                const templateContent = timerTemplate.content.cloneNode(true);
                timerEl = templateContent.querySelector('.timer-item');
                if (!timerEl) return;
                timerEl.setAttribute('data-timer-id', timerId);

                // Keep track of the timer's original position in the DOM
                timerEl.setAttribute('data-original-position', Object.keys(timers).length);

                // Find or create the proper row to add this timer to
                const allExistingTimers = timerList.querySelectorAll('.timer-item');
                const timerCount = allExistingTimers.length;
                const rowIndex = Math.floor(timerCount / 3); // 3 timers per row

                // Ensure we're looking for the row with the right data-row-index
                let targetRow = timerList.querySelector(`.timer-row[data-row-index="${rowIndex}"]`);

                // If the row doesn't exist or already has 3 timers, create a new row
                if (!targetRow || targetRow.children.length >= 3) {
                    targetRow = document.createElement('div');
                    targetRow.className = 'timer-row';
                    targetRow.setAttribute('data-row-index', rowIndex);
                    timerList.appendChild(targetRow);
                }

                // Add the timer to the row
                targetRow.appendChild(timerEl);

                // If we just added a timer and now have multiple rows,
                // re-run organizeTimerRows to ensure proper layout
                if (timerList.querySelectorAll('.timer-row').length > 1) {
                    // Use setTimeout to run after current rendering
                    setTimeout(organizeTimerRows, 0);
                }
            }

            const qs = (selector) => timerEl.querySelector(selector);

            // Set the timer ID
            const timerIdEl = qs('.timer-id');
            if (timerIdEl) {
                timerIdEl.textContent = `#${timerId}`;
            }

            const timerDisplay = qs('.current-time');
            const millisecondsDisplay = qs('.milliseconds');
            // For running timers, show current seconds; for stopped timers, show 00:00:00
            const secondsToDisplay = timerData.is_running ? calculateCurrentSeconds(timerData) : 0;
            const timeObj = formatTimeWithMilliseconds(secondsToDisplay);
            if (timerDisplay) {
                timerDisplay.textContent = `${timeObj.hours}:${timeObj.minutes}:${timeObj.seconds}`;

                // Add clickable class and cursor styling to indicate it's clickable
                timerDisplay.classList.add('clickable-time');

                // Set title based on timer state
                timerDisplay.title = timerData.is_running ? 'Click to stop timer' : 'Click to start timer';
            }

            if (millisecondsDisplay) {
                millisecondsDisplay.textContent = timeObj.milliseconds;
                millisecondsDisplay.classList.add('clickable-time');
                millisecondsDisplay.title = timerData.is_running ? 'Click to stop timer' : 'Click to start timer';
            }

            // Make the entire time display container clickable
            const timeDisplayContainer = qs('.time-display');
            if (timeDisplayContainer) {
                timeDisplayContainer.classList.add('clickable-time-container');
                timeDisplayContainer.title = timerData.is_running ? 'Click to stop timer' : 'Click to start timer';
            }

            const timerNameEl = qs('.timer-name');
            if (timerNameEl) {
                // Clear existing content
                timerNameEl.innerHTML = '';

                // Create hyperlink
                const link = document.createElement('a');
                link.href = `timer_details.php?timer_name=${encodeURIComponent(timerData.name || 'Unnamed Timer')}`;
                link.textContent = timerData.name || 'Unnamed Timer';
                link.style.textDecoration = 'none'; // Simple unstyled link
                link.style.color = 'inherit'; // Inherit color from parent

                // Append link to the timer name element
                timerNameEl.appendChild(link);
                timerNameEl.setAttribute('title', timerData.name || 'Unnamed Timer');
            }

            // Update session total earnings (was session hours)
            const sessionTotalEl = qs('.timer-session-total'); // Element still uses this class
            if (sessionTotalEl) {
                const sessionEarnings = timerData.is_running ? calculateCurrentEarnings(timerData, calculateCurrentSeconds(timerData)) : 0;
                sessionTotalEl.textContent = `$${sessionEarnings.toFixed(2)}`; // Show $ amount
            }

            timerEl.classList.toggle('running', !!timerData.is_running);
            timerEl.classList.toggle('pinned', !!timerData.is_pinned);

            // Add timer type classes for visual distinction
            timerEl.classList.toggle('consuming-timer', timerData.timer_type === 'consuming');
            timerEl.classList.toggle('earning-timer', timerData.timer_type !== 'consuming');

            const startButton = qs('.start-button');
            const stopButton = qs('.stop-button');
            if (startButton && stopButton) {
                startButton.style.display = timerData.is_running ? 'none' : 'block';
                stopButton.style.display = timerData.is_running ? 'block' : 'none';
            }

            const pinIcon = qs('.pin-icon'); // Select the new pin icon
            if (pinIcon) {
                const isPinned = !!timerData.is_pinned;
                pinIcon.classList.toggle('off', !isPinned); // Toggle 'off' class based on pinned state
                pinIcon.textContent = isPinned ? '📌' : '📍'; // Set icon based on pinned state
                pinIcon.title = isPinned ? 'Unpin Timer' : 'Pin Timer'; // Set title

                // Remove the duplicate click handler
                if (!pinIcon.dataset.listenerAdded) {
                    pinIcon.dataset.listenerAdded = 'true'; // Mark as processed but don't add duplicate handler
                }
            }

            const totalEarnedEl = qs('.timer-total-earned'); // Element still uses this class
            if (totalEarnedEl) {
                // Display total accumulated hours (was session earnings)
                const totalSeconds = parseFloat(timerData.accumulated_seconds || 0);
                const totalHours = totalSeconds / 3600.0;
                totalEarnedEl.textContent = `${totalHours.toFixed(2)} h`; // Show total hours
                // Remove earning class toggle as it's now total hours
                totalEarnedEl.classList.remove('earning');
            }

            const levelEl = qs('.timer-level');
            const rankEl = qs('.timer-rank');
            const rewardRateEl = qs('.timer-reward-rate');

            if (levelEl) levelEl.textContent = timerData.current_level || '1';
            if (rankEl && levelsConfig[timerData.current_level]) {
                const rankName = levelsConfig[timerData.current_level].rank_name || 'Novice';
                rankEl.textContent = rankName;
                if (RANK_ICONS[rankName]) {
                    rankEl.textContent = `${RANK_ICONS[rankName]} ${rankName}`;
                }
            }

            if (rewardRateEl && levelsConfig[timerData.current_level]) {
                const baseRatePerHour = parseFloat(levelsConfig[timerData.current_level].reward_rate_per_hour) || 0;
                const timerType = timerData.timer_type || 'earning';

                // For consuming timers: always 2x the earning rate
                // For earning timers: use the stored multiplier
                let actualRate;
                if (timerType === 'consuming') {
                    actualRate = baseRatePerHour * 2.0; // Always 2x for consuming
                    rewardRateEl.textContent = `-$${actualRate.toFixed(2)}/hr`;
                    rewardRateEl.style.color = '#F44336'; // Red for consuming
                } else {
                    const multiplier = parseFloat(timerData.multiplier) || 1.0;
                    actualRate = baseRatePerHour * multiplier;
                    rewardRateEl.textContent = `+$${actualRate.toFixed(2)}/hr`;
                    rewardRateEl.style.color = '#4CAF50'; // Green for earning
                }
            }

            calculateAndRenderProgress(timerEl, timerData, parseFloat(timerData.accumulated_seconds || 0) / 3600.0);
        } catch (error) {
            // Error rendering timer
        }
    }

    // Function to calculate and update the total gained from running timers
    function updateTotalGained() {
        if (!totalGainedValueEl || !timers || !levelsConfig) return;

        let totalGained = 0;

        // Loop through all timers and calculate earnings for running ones
        Object.values(timers).forEach(timer => {
            if (timer.is_running) {
                // Use the existing calculation function for current earnings
                const currentEarnings = calculateCurrentEarnings(timer, calculateCurrentSeconds(timer));
                totalGained += currentEarnings;
            }
        });

        // Update the total gained display
        totalGainedValueEl.textContent = `$${totalGained.toFixed(2)}`;

        // Find the indicator container
        const earningsIndicator = document.getElementById('current-earnings-indicator');
        if (earningsIndicator) {
            // Add active class when there are running timers
            if (totalGained > 0) {
                earningsIndicator.classList.add('active');
            } else {
                earningsIndicator.classList.remove('active');
            }
        }
    }

    // --- Function to Update UI in Real-time ---
    function updateUITick() {
        if (!timers || !levelsConfig) return;

        let atLeastOneRunning = false;

        for (const timerId in timers) {
            const timerData = timers[timerId];
            const timerEl = document.querySelector(`.timer-item[data-timer-id='${timerId}']`);
            if (!timerEl) continue;

            // Only update running timers' displays
            if (timerData.is_running) {
                atLeastOneRunning = true;
                try {
                    // Update the time display
                    const currentSeconds = calculateCurrentSeconds(timerData);
                    const timeObj = formatTimeWithMilliseconds(currentSeconds);
                    const timeDisplay = timerEl.querySelector('.current-time');
                    const milliseconds = timerEl.querySelector('.milliseconds');

                    if (timeDisplay) {
                        timeDisplay.textContent = `${timeObj.hours}:${timeObj.minutes}:${timeObj.seconds}`;
                    }
                    if (milliseconds) {
                        milliseconds.textContent = timeObj.milliseconds;
                    }

                    // Update session earnings ($$) if the UI element exists
                    const sessionTotalEl = timerEl.querySelector('.timer-session-total');
                    if (sessionTotalEl) {
                        const currentEarnings = calculateCurrentEarnings(timerData, currentSeconds);
                        sessionTotalEl.textContent = `$${currentEarnings.toFixed(2)}`;
                    }

                    // Calculate total hours consistently
                    const accumulatedHours = parseFloat(timerData.accumulated_seconds || 0) / 3600.0;
                    const sessionHours = calculateCurrentSessionHours(timerData);
                    const totalHours = accumulatedHours + sessionHours;

                    // Update progress bar but don't force updates on every tick
                    calculateAndRenderProgress(timerEl, timerData, totalHours, false);
                } catch (e) {
                    console.error(`Error updating timer ${timerId} UI:`, e);
                }
            }
        }

        // Update the total gained from running timers
        updateTotalGained();

        // Update the connection status indicator if it exists
        if (connectionStatusEl) {
            connectionStatusEl.textContent = atLeastOneRunning ? 'Status: Active' : 'Status: Connected';
            connectionStatusEl.style.color = atLeastOneRunning ? 'var(--accent-success)' : 'var(--accent-secondary)';
        }
    }

    // Sort timers - modified to preserve original order
    function sortTimersByActiveStatus() {
        // Intentionally not sorting to preserve original timer positions
        // Original sorting code has been removed to prevent reordering
    }

    // Update UI from fetched data
    function updateFullUI(data) {
        if (!data) return;

        if (data.bank_balance !== undefined) { // currentBalanceEl check removed as header_nav will handle it
            bankBalance = parseFloat(data.bank_balance);
            // Dispatch the event for header_nav.php to update the display
            const balanceUpdateEvent = new CustomEvent('bankBalanceUpdated', { detail: { newBalance: bankBalance } });
            document.dispatchEvent(balanceUpdateEvent);
            // Direct update to currentBalanceEl removed here
        }
        if (data.difficulty_multiplier !== undefined) {
            difficultyMultiplier = parseFloat(data.difficulty_multiplier);
        }
        if (data.levels) {
            levelsConfig = data.levels;
        }
        if (data.timers && typeof data.timers === 'object') {
            const receivedTimerIds = new Set();

            // Before updating timers, make sure we have the right row structure
            organizeTimerRows();

            // Use ordered array if available to preserve server-side ordering
            const timersToProcess = data.timers_ordered || Object.values(data.timers);

            // Process timers in the correct order
            timersToProcess.forEach(timer => {
                const timerId = String(timer.id);
                receivedTimerIds.add(timerId);
                timers[timerId] = timer;
                // Update the global window.timers object as well
                window.timers[timerId] = timer;
                renderTimer(timerId);
            });

            // Handle removed timers
            for (const existingTimerId in timers) {
                if (!receivedTimerIds.has(existingTimerId)) {
                    const timerEl = document.querySelector(`.timer-item[data-timer-id='${existingTimerId}']`);
                    if (timerEl) {
                        // Remove the timer element
                        const parentRow = timerEl.closest('.timer-row');
                        timerEl.remove();

                        // If the row is now empty, remove it
                        if (parentRow && parentRow.children.length === 0) {
                            parentRow.remove();
                        }
                    }
                    delete timers[existingTimerId];
                }
            }

            // Reorganize timer rows if needed
            organizeTimerRows();

            // Update running timers count
            updateRunningTimersCount();
        }
    }

    // New function to organize timers into rows
    function organizeTimerRows() {
        if (!timerList) return;

        // Get all timer items directly under timerList or in any existing row
        const allTimers = [];
        timerList.querySelectorAll('.timer-item').forEach(timer => {
            allTimers.push(timer);
        });

        // Clear all content to reorganize
        timerList.innerHTML = '';

        // Create rows and add timers
        let currentRow = null;
        allTimers.forEach((timer, index) => {
            if (index % 3 === 0) {
                // Create a new row every 3 timers
                currentRow = document.createElement('div');
                currentRow.className = 'timer-row';
                currentRow.setAttribute('data-row-index', Math.floor(index / 3));
                timerList.appendChild(currentRow);
            }
            currentRow.appendChild(timer);
        });
    }

    // Update running timers count
    function updateRunningTimersCount() {
        if (runningTimersCountEl) {
            const runningCount = Object.values(timers).filter(timer => timer.is_running).length;
            runningTimersCountEl.textContent = runningCount;

            // Style update for visibility
            if (runningCount === 0) {
                runningTimersCountEl.style.display = 'none';
                if (stopAllBtn) {
                    stopAllBtn.classList.remove('has-running-timers');
                }
            } else {
                runningTimersCountEl.style.display = 'inline-flex';
                runningTimersCountEl.style.visibility = 'visible';

                // Add visual indication to the parent button
                if (stopAllBtn) {
                    stopAllBtn.classList.add('has-running-timers');

                    // Force a reflow to ensure the counter is visible
                    void runningTimersCountEl.offsetWidth;

                    // Add a subtle animation to draw attention to the counter
                    runningTimersCountEl.classList.remove('counter-pulse');
                    setTimeout(() => {
                        runningTimersCountEl.classList.add('counter-pulse');
                    }, 10);
                }
            }
        }
    }

    // Fetch initial data (only pinned timers)
    async function fetchInitialData() {
        if (connectionStatusEl) {
            connectionStatusEl.textContent = 'Status: Connecting...';
            connectionStatusEl.style.color = 'var(--accent-warning)';
        }
        try {
            // Fetch only pinned timers initially
            const data = await apiCall('get_data.php?filter=pinned');
            if (data && data.status === 'success') {
                // Ensure levelsConfig and difficultyMultiplier are still loaded if needed,
                // even when fetching only pinned timers. Adjust API if necessary.
                // For now, assume the response includes these even with the filter.
                updateFullUI(data);
                isInitialDataLoaded = true; // Set flag after data is loaded
                startPolling();
                if (timerList) { startUITick(); } // Always start UI tick after initial data is loaded
            } else {
                stopPolling();
                stopUITick();
            }
        } catch (error) {
            stopPolling();
            stopUITick();
            if (connectionStatusEl) {
                connectionStatusEl.textContent = 'Status: Error';
                connectionStatusEl.style.color = 'var(--accent-error)';
            }
        }
    }

    // Handle timer actions
    async function handleTimerAction(action, timerId) {
        if (!timerId && !['stop_all', 'reset_all'].includes(action)) return false;

        try {
            const payload = { action };
            if (timerId && !['stop_all', 'reset_all'].includes(action)) {
                payload.id = timerId;
            }

            // Add user_id for stop_all and reset_all actions to avoid "Missing action or user_id" error
            if (['stop_all', 'reset_all'].includes(action)) {
                payload.user_id = 1; // Default user ID
            }

            // Immediately update UI for start action before API call completes
            if (action === 'start' && timers[timerId]) {
                // Save the current accumulated seconds before resetting
                const previousAccumulatedSeconds = parseFloat(timers[timerId].accumulated_seconds || 0);

                // Update visual state immediately
                timers[timerId].is_running = 1;

                // Do NOT reset accumulated seconds when starting the timer
                // This is key to preserving progress bar position

                // Show stop button, hide start button
                const startButton = document.querySelector(`.timer-item[data-timer-id='${timerId}'] .start-button`);
                const stopButton = document.querySelector(`.timer-item[data-timer-id='${timerId}'] .stop-button`);
                if (startButton) startButton.style.display = 'none';
                if (stopButton) stopButton.style.display = 'block';

                // Set start time to now for immediate display
                const currentTime = new Date().toISOString().replace('T', ' ').substring(0, 19);
                timers[timerId].start_time = currentTime;

                // Update time display immediately to show 00:00:00
                const timeDisplay = document.querySelector(`.timer-item[data-timer-id='${timerId}'] .current-time`);
                const msDisplay = document.querySelector(`.timer-item[data-timer-id='${timerId}'] .milliseconds`);
                if (timeDisplay) timeDisplay.textContent = '00:00:00';
                if (msDisplay) msDisplay.textContent = '00';

                // Initialize the progress bar immediately for better UX
                const timerEl = document.querySelector(`.timer-item[data-timer-id='${timerId}']`);
                if (timerEl) {
                    const progressBarFill = timerEl.querySelector('.timer-progress-fill');
                    const progressText = timerEl.querySelector('.timer-progress-text');

                    // Preserve the existing progress by using the saved accumulated seconds
                    // This ensures the progress bar doesn't reset to zero
                    if (progressBarFill && progressText) {
                        // Use the existing progress percentage directly from the DOM
                        const existingProgressText = progressText.textContent;
                        const existingPercentage = parseFloat(existingProgressText);

                        if (!isNaN(existingPercentage)) {
                            // Keep the existing percentage
                            progressBarFill.style.width = `${existingPercentage}%`;
                            progressText.textContent = existingProgressText;
                        }
                    }

                    // Initialize session total and earned values to zero
                    const sessionTotalEl = timerEl.querySelector('.timer-session-total');
                    if (sessionTotalEl) {
                        sessionTotalEl.textContent = '0.00';
                    }

                    // Update total earned display to show $0.00
                    const totalEarnedEl = timerEl.querySelector('.timer-total-earned');
                    if (totalEarnedEl) {
                        totalEarnedEl.textContent = '$0.00';
                        totalEarnedEl.classList.add('earning');
                    }
                }

                // Update running count immediately
                updateRunningTimersCount();

                // Start UI tick if not already running
                if (timerList && !uiTickIntervalId) { startUITick(); }
            }

            const response = await apiCall('timer_action.php', 'POST', payload);

            if (response.status === 'success') {
                // For start action, update with server response data
                if (action === 'start') {
                    if (timers[timerId]) {
                        // Update timer data with actual server values
                        timers[timerId].is_running = 1;
                        if (response.start_time) {
                            timers[timerId].start_time = response.start_time;
                        }

                        // Don't update accumulated_seconds from the response as it would reset the progress
                        // If the response includes accumulated_seconds, we'll preserve the existing value
                        if (response.accumulated_seconds === 0 && timers[timerId].accumulated_seconds > 0) {
                            // Keep the existing accumulated seconds to maintain progress bar
                        } else if (response.accumulated_seconds !== undefined) {
                            // Only update if not resetting to zero or if already zero
                            timers[timerId].accumulated_seconds = response.accumulated_seconds;
                        }

                        // Make sure running timers count is updated
                        updateRunningTimersCount();

                        // Update UI to reflect the actual server state
                        // But don't rerender which might reset the progress bar
                        // Just update time display
                        const timerEl = document.querySelector(`.timer-item[data-timer-id='${timerId}']`);
                        if (timerEl) {
                            const timeDisplay = timerEl.querySelector('.current-time');
                            const msDisplay = timerEl.querySelector('.milliseconds');
                            if (timeDisplay) timeDisplay.textContent = '00:00:00';
                            if (msDisplay) msDisplay.textContent = '00';

                            // Update session values only
                            const sessionTotalEl = timerEl.querySelector('.timer-session-total');
                            if (sessionTotalEl) {
                                sessionTotalEl.textContent = '0.00';
                            }

                            const totalEarnedEl = timerEl.querySelector('.timer-total-earned');
                            if (totalEarnedEl) {
                                totalEarnedEl.textContent = '$0.00';
                                totalEarnedEl.classList.add('earning');
                            }

                            // Ensure progress bar remains unchanged
                            const progressBarFill = timerEl.querySelector('.timer-progress-fill');
                            const progressText = timerEl.querySelector('.timer-progress-text');
                            if (progressBarFill && progressText) {
                                // Keep the existing width and text (no changes)
                            }
                        }
                    }
                }

                // For stop action, handle enhanced response data and update balance
                if (action === 'stop' && response.bank_balance !== undefined) {
                    // Update bank balance using the standardized event system
                    // Ensure we handle both numeric and string values
                    bankBalance = typeof response.bank_balance === 'number' ? response.bank_balance : parseFloat(response.bank_balance);

                    // Dispatch balance update event for header and other components
                    const balanceUpdateEvent = new CustomEvent('bankBalanceUpdated', {
                        detail: {
                            newBalance: bankBalance,
                            source: 'timer_stop',
                            timerId: response.timer_id || timerId,
                            timerName: response.timer_name || 'Unknown Timer',
                            rewardEarned: response.reward_earned || '0.00',
                            sessionDuration: response.session_duration || 0,
                            balanceSource: response.balance_source || 'unknown'
                        }
                    });
                    document.dispatchEvent(balanceUpdateEvent);

                    // Update timer data
                    if (timers[timerId]) {
                        timers[timerId].is_running = 0;
                        timers[timerId].start_time = null;
                        timers[timerId].accumulated_seconds = response.accumulated_seconds;

                        // Immediately reset the display to 00:00:00
                        const timerEl = document.querySelector(`.timer-item[data-timer-id='${timerId}']`);
                        if (timerEl) {
                            const timeDisplay = timerEl.querySelector('.current-time');
                            const msDisplay = timerEl.querySelector('.milliseconds');
                            if (timeDisplay) timeDisplay.textContent = '00:00:00';
                            if (msDisplay) msDisplay.textContent = '00';

                            // Also reset session totals and earned
                            const sessionTotalEl = timerEl.querySelector('.timer-session-total');
                            if (sessionTotalEl) {
                                sessionTotalEl.textContent = '0.00';
                            }

                            const totalEarnedEl = timerEl.querySelector('.timer-total-earned');
                            if (totalEarnedEl) {
                                totalEarnedEl.textContent = '$0.00';
                                totalEarnedEl.classList.remove('earning');
                            }
                        }

                        if (response.level_up) {
                            timers[timerId].current_level = response.new_level;
                            timers[timerId].notified_level = response.new_level;

                            displayNotification(
                                `Your timer "${timers[timerId].name}" leveled up to ${response.new_level} (${response.new_rank})!`,
                                'level-up',
                                8000
                            );
                        }
                    }

                    // Show enhanced earnings notification
                    const rewardEarned = parseFloat(response.reward_earned || 0);
                    const timerName = response.timer_name || 'Timer';
                    const sessionDuration = response.session_duration || 0;
                    const sessionMinutes = Math.round(sessionDuration / 60);

                    if (rewardEarned > 0) {
                        displayNotification(
                            `${timerName} stopped! Earned $${rewardEarned} in ${sessionMinutes} minutes`,
                            'success'
                        );
                    }

                    // Update running timers count
                    updateRunningTimersCount();

                    // Log balance update for debugging
                    console.log(`Timer stop balance update: $${bankBalance} (source: ${response.balance_source || 'unknown'})`);
                }

                // If the stop_all action is called directly
                if (action === 'stop_all' && response.bank_balance !== undefined) {
                    // Update bank balance using the standardized event system
                    bankBalance = typeof response.bank_balance === 'number' ? response.bank_balance : parseFloat(response.bank_balance);

                    // Dispatch balance update event for header and other components
                    const balanceUpdateEvent = new CustomEvent('bankBalanceUpdated', {
                        detail: {
                            newBalance: bankBalance,
                            source: 'stop_all_direct',
                            totalRewardEarned: response.total_reward_earned_cycle || '0.00',
                            timersCount: response.stopped_timers ? response.stopped_timers.length : 0
                        }
                    });
                    document.dispatchEvent(balanceUpdateEvent);

                    // Update all timers stopped in the response
                    if (response.stopped_timers && Array.isArray(response.stopped_timers)) {
                        response.stopped_timers.forEach(stoppedTimer => {
                            if (timers[stoppedTimer.id]) {
                                timers[stoppedTimer.id].is_running = 0;
                                timers[stoppedTimer.id].start_time = null;
                                timers[stoppedTimer.id].accumulated_seconds = stoppedTimer.accumulated_seconds;

                                // Reset timer display to 00:00:00
                                const timerEl = document.querySelector(`.timer-item[data-timer-id='${stoppedTimer.id}']`);
                                if (timerEl) {
                                    const timeDisplay = timerEl.querySelector('.current-time');
                                    const msDisplay = timerEl.querySelector('.milliseconds');
                                    if (timeDisplay) timeDisplay.textContent = '00:00:00';
                                    if (msDisplay) msDisplay.textContent = '00';

                                    // Also reset session totals and earned
                                    const sessionTotalEl = timerEl.querySelector('.timer-session-total');
                                    if (sessionTotalEl) {
                                        sessionTotalEl.textContent = '0.00';
                                    }

                                    const totalEarnedEl = timerEl.querySelector('.timer-total-earned');
                                    if (totalEarnedEl) {
                                        totalEarnedEl.textContent = '$0.00';
                                        totalEarnedEl.classList.remove('earning');
                                    }
                                }

                                if (stoppedTimer.level_up) {
                                    timers[stoppedTimer.id].current_level = stoppedTimer.new_level;
                                    timers[stoppedTimer.id].notified_level = stoppedTimer.new_level;
                                }
                            }
                        });
                    } else {
                        // If no stopped_timers in response, stop all running timers locally
                        Object.keys(timers).forEach(id => {
                            if (timers[id].is_running) {
                                timers[id].is_running = 0;
                                timers[id].start_time = null;

                                // Reset timer display to 00:00:00
                                const timerEl = document.querySelector(`.timer-item[data-timer-id='${id}']`);
                                if (timerEl) {
                                    const timeDisplay = timerEl.querySelector('.current-time');
                                    const msDisplay = timerEl.querySelector('.milliseconds');
                                    if (timeDisplay) timeDisplay.textContent = '00:00:00';
                                    if (msDisplay) msDisplay.textContent = '00';

                                    // Also reset session totals and earned
                                    const sessionTotalEl = timerEl.querySelector('.timer-session-total');
                                    if (sessionTotalEl) {
                                        sessionTotalEl.textContent = '0.00';
                                    }

                                    const totalEarnedEl = timerEl.querySelector('.timer-total-earned');
                                    if (totalEarnedEl) {
                                        totalEarnedEl.textContent = '$0.00';
                                        totalEarnedEl.classList.remove('earning');
                                    }
                                }
                            }
                        });
                    }

                    // Update running timers count to 0
                    updateRunningTimersCount();
                }

                // For reset_all, immediately update UI
                if (action === 'reset_all' && response.bank_balance !== undefined) {
                    bankBalance = parseFloat(response.bank_balance);
                    if (currentBalanceEl) {
                        currentBalanceEl.textContent = parseFloat(response.bank_balance).toFixed(2);
                }

                    if (response.reset_timers && Array.isArray(response.reset_timers)) {
                        response.reset_timers.forEach(resetTimer => {
                            if (timers[resetTimer.id]) {
                                Object.assign(timers[resetTimer.id], {
                                    is_running: 0,
                                    start_time: null,
                                    accumulated_seconds: 0,
                                    current_level: 1,
                                    notified_level: 1
                                });
                                renderTimer(resetTimer.id);
                            }
                        });
                    }

                    updateRunningTimersCount();
                }

                const successMessage = response.message || `Timer ${action} successful`;
                displayNotification(successMessage, 'success');
                return true;
            } else {
                const errorMessage = response.message || `Failed to ${action} timer`;
                displayNotification(errorMessage, 'error');
                return false;
            }
        } catch (error) {
            displayNotification(`Error: ${error.message}`, 'error');
            return false;
        }
    }

    // Function to stop all timers with name submission
    async function stopAllTimers() {
        // If StopAllButtonManager is available, use that instead
        if (window.StopAllButtonManager && window.StopAllButtonManager.handleClick) {
            // Create a synthetic event for the StopAllButtonManager handler
            const event = new Event('click');
            event.stopPropagation = () => {};
            event.preventDefault = () => {};

            // Call the StopAllButtonManager handler which will send timer names
            window.StopAllButtonManager.handleClick(event);
            return;
        }

        // If we reach here, the StopAllButtonManager is not available, use our own handler
        if (!isInitialDataLoaded) {
            displayNotification('Timer data is still loading. Please wait a moment.', 'info');
            return;
        }

        const runningTimers = Object.keys(timers).filter(id => timers[id].is_running);
        const runningCount = runningTimers.length;

        if (runningCount === 0) {
            displayNotification('No running timers to stop', 'info');
            return;
        }

        // Create the timer names list to display
        let totalSessionHours = 0;
        let totalSessionEarnings = 0;

        const timerNamesList = runningTimers.map(id => {
            const timer = timers[id];
            const timerName = timer.name || 'Unnamed Timer';

            // Calculate session time using stop-all specific functions
            const currentSeconds = calculateCurrentSecondsForStopAll(timer);
            const sessionHours = (currentSeconds / 3600).toFixed(2);
            totalSessionHours += parseFloat(sessionHours);

            // Calculate session earnings using stop-all specific functions
            const sessionEarnings = calculateCurrentEarningsForStopAll(timer, currentSeconds);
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

        // Show confirmation modal
        modal.show({
            title: 'Stop All Timers',
            message: `Are you sure you want to stop all ${runningCount} running timers?<ul style="margin-top: 10px; padding-left: 15px;">${timerNamesList}</ul>${summaryInfo}`,
            type: 'warning',
            confirmText: 'Stop All',
            cancelText: 'Cancel',
            onConfirm: async () => {
                if (stopAllBtn) stopAllBtn.disabled = true;
                try {
                    // Prepare timer names data
                    const timerNamesData = runningTimers.map(id => ({
                        id: id,
                        name: timers[id].name || 'Unnamed Timer'
                    }));

                    // Send with timer names - Use timer_action.php for proper Hub integration
                    const response = await fetch('api/timer_action.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            action: 'stop_all',
                            timer_names: timerNamesData
                        })
                    });

                    const result = await response.json();

                    if (result && result.status === 'success') {
                        displayNotification('All timers stopped successfully', 'success');

                        // Update UI with the stopped timers data
                        if (result.bank_balance !== undefined) {
                            bankBalance = typeof result.bank_balance === 'number' ? result.bank_balance : parseFloat(result.bank_balance);

                            // Dispatch standardized balance update event
                            const balanceUpdateEvent = new CustomEvent('bankBalanceUpdated', {
                                detail: {
                                    newBalance: bankBalance,
                                    source: 'stop_all_modal',
                                    totalRewardEarned: result.total_reward_earned_cycle || totalSessionEarnings.toFixed(2),
                                    timersCount: result.stopped_timers ? result.stopped_timers.length : runningCount,
                                    sessionHours: totalSessionHours.toFixed(2)
                                }
                            });
                            document.dispatchEvent(balanceUpdateEvent);
                        }

                        // Update all timers that were stopped
                        if (result.stopped_timers && Array.isArray(result.stopped_timers)) {
                            result.stopped_timers.forEach(stoppedTimer => {
                                if (timers[stoppedTimer.id]) {
                                    // Update timer state
                                    timers[stoppedTimer.id].is_running = 0;
                                    timers[stoppedTimer.id].start_time = null;
                                    timers[stoppedTimer.id].accumulated_seconds = stoppedTimer.accumulated_seconds;

                                    // Check for level up
                                    if (stoppedTimer.level_up) {
                                        timers[stoppedTimer.id].current_level = stoppedTimer.new_level;
                                        timers[stoppedTimer.id].notified_level = stoppedTimer.new_level;
                                    }

                                    // Update the UI
                                    const timerEl = document.querySelector(`.timer-item[data-timer-id='${stoppedTimer.id}']`);
                                    if (timerEl) {
                                        // Reset timer display
                                        timerEl.classList.remove('running');

                                        // Reset time display
                                        const timeDisplay = timerEl.querySelector('.current-time');
                                        const msDisplay = timerEl.querySelector('.milliseconds');
                                        if (timeDisplay) timeDisplay.textContent = '00:00:00';
                                        if (msDisplay) msDisplay.textContent = '00';

                                        // Update button state
                                        const startButton = timerEl.querySelector('.start-button');
                                        const stopButton = timerEl.querySelector('.stop-button');
                                        if (startButton) startButton.style.display = 'block';
                                        if (stopButton) stopButton.style.display = 'none';
                                    }
                                }
                            });
                        }

                        // Update running timers count to 0
                        updateRunningTimersCount();
                    } else {
                        displayNotification('Failed to stop all timers', 'error');
                    }
                } catch (error) {
                    displayNotification('Failed to stop all timers: ' + error.message, 'error');
                    console.error('Error stopping all timers:', error);
                } finally {
                    if (stopAllBtn) stopAllBtn.disabled = false;
                }
            }
        });
    }

    // Function to reset all timers
    async function resetAllTimers() {
        if (!isInitialDataLoaded) {
            displayNotification('Timer data is still loading. Please wait a moment.', 'info');
            return;
        }

        // Call timer action to reset all timers
        try {
            const result = await handleTimerAction('reset_all', null);
            if (result) {
                displayNotification('All timers reset successfully', 'success');
            } else {
                displayNotification('Failed to reset all timers', 'error');
            }
        } catch (error) {
            displayNotification('Failed to reset all timers: ' + error.message, 'error');
        }
    }

    // Handle adding a new timer
    async function handleAddTimer() {
        console.log('handleAddTimer called');
        console.log('Modal object:', modal);

        // Create custom content for timer creation with type selection
        const customContent = `
            <div style="margin-bottom: 15px;">
                <label for="timer-name-input" style="display: block; margin-bottom: 5px; font-weight: bold;">Timer Name:</label>
                <input type="text" id="timer-name-input" placeholder="Enter timer name..." style="width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; margin-bottom: 15px;">

                <label style="display: block; margin-bottom: 10px; font-weight: bold;">Timer Type:</label>
                <div style="display: flex; gap: 15px; margin-bottom: 10px;">
                    <label style="display: flex; align-items: center; cursor: pointer;">
                        <input type="radio" name="timer-type" value="earning" checked style="margin-right: 8px;">
                        <span style="color: #4CAF50; font-weight: bold;">💰 Earning Timer</span>
                    </label>
                    <label style="display: flex; align-items: center; cursor: pointer;">
                        <input type="radio" name="timer-type" value="consuming" style="margin-right: 8px;">
                        <span style="color: #F44336; font-weight: bold;">🔥 Consuming Timer</span>
                    </label>
                </div>

                <div style="background: #f5f5f5; padding: 10px; border-radius: 4px; font-size: 0.9em; color: #666;">
                    <div id="timer-type-description">
                        <strong>Earning Timer:</strong> Adds money to your balance at base rate (1x multiplier)
                    </div>
                </div>
            </div>
        `;

        // Create a DOM element for the modal content
        const modalContentDiv = document.createElement('div');
        modalContentDiv.innerHTML = customContent;

        modal.show({
            title: 'Add New Timer',
            content: modalContentDiv,
            confirmText: 'Add Timer',
            type: 'confirm',
            onConfirm: async (inputElement, inputValue) => {
                console.log('Modal onConfirm called');
                console.log('Input element:', inputElement);
                console.log('Input value:', inputValue);

                // Find the name input from the modal content
                const nameInput = modalContentDiv.querySelector('#timer-name-input');
                const selectedType = modalContentDiv.querySelector('input[name="timer-type"]:checked');

                console.log('Name input from modal:', nameInput);
                console.log('Selected type from modal:', selectedType);

                const name = nameInput ? nameInput.value.trim() : '';
                const timerType = selectedType ? selectedType.value : 'earning';

                console.log('Final name:', name);
                console.log('Final timer type:', timerType);

                if (!name) {
                    console.log('Name is empty, showing error');
                    displayNotification("Timer name cannot be empty.", 'error');
                    return;
                }

                console.log('About to show notification and call API');
                displayNotification(`Adding ${timerType} timer '${name}'...`, 'info');
                if (addTimerBtn) addTimerBtn.disabled = true;

                console.log('Calling API with:', { name: name, timer_type: timerType });
                const response = await apiCall('add_timer.php', 'POST', {
                    name: name,
                    timer_type: timerType
                });
                console.log('API response received:', response);

                if (response && response.status === 'success' && response.timer) {
                    const newTimer = response.timer;
                    newTimer.is_running = !!parseInt(newTimer.is_running || 0);
                    newTimer.accumulated_seconds = parseFloat(newTimer.accumulated_seconds || 0);
                    newTimer.current_level = parseInt(newTimer.current_level || 1) || 1;
                    newTimer.notified_level = parseInt(newTimer.notified_level || 1) || 1;
                    newTimer.timer_type = newTimer.timer_type || 'earning';
                    newTimer.multiplier = parseFloat(newTimer.multiplier || 1.0);
                    const levelInfo = (levelsConfig && typeof levelsConfig === 'object') ? levelsConfig[newTimer.current_level] : null;
                    newTimer.rank_name = newTimer.rank_name || (levelInfo ? levelInfo.rank_name : 'N/A');
                    newTimer.reward_rate_per_hour = newTimer.reward_rate_per_hour || (levelInfo ? levelInfo.reward_rate_per_hour : '0.00');
                    timers[newTimer.id] = newTimer;
                    renderTimer(newTimer.id);
                    const typeText = timerType === 'consuming' ? 'consuming' : 'earning';
                    displayNotification(`${typeText.charAt(0).toUpperCase() + typeText.slice(1)} timer '${newTimer.name}' added.`, 'success');
                    if (timerList && !uiTickIntervalId) { startUITick(); }
                } else {
                    displayNotification(`Failed to add timer: ${response?.message || 'Unknown error'}`, 'error');
                }
                if (addTimerBtn) addTimerBtn.disabled = false;
            },
            onCancel: () => {
                if (addTimerBtn) addTimerBtn.disabled = false;
            }
        });
    }

    // --- Polling Logic ---
    async function pollServer() {
        if (isPolling) return;
        isPolling = true;
        try {
            const data = await apiCall('get_data.php?filter=pinned');
            if (data && data.status === 'success') {
                updateFullUI(data);
                updateRunningTimersCount(); // Always update timer count on every poll
            }
        } catch (error) {
        } finally {
            isPolling = false;
        }
    }

    function startPolling() {
        // Skip polling on search page
        if (isSearchPage) {
            return;
        }

        // Avoid creating multiple intervals
        if (pollingIntervalId) {
            clearInterval(pollingIntervalId);
        }

        // Poll immediately and then set up the interval
        pollServer();
        pollingIntervalId = setInterval(pollServer, POLLING_INTERVAL_MS);
        isPolling = true;
    }

    function stopPolling() {
        if (pollingIntervalId) {
            clearInterval(pollingIntervalId);
            pollingIntervalId = null;
        }
        isPolling = false;
    }

    function startUITick() {
        // Skip UI tick on search page
        if (isSearchPage) {
            return;
        }

        if (uiTickIntervalId) {
            clearInterval(uiTickIntervalId);
        }
        uiTickIntervalId = setInterval(updateUITick, UI_TICK_INTERVAL_MS);
    }

    function stopUITick() {
        if (uiTickIntervalId) {
            clearInterval(uiTickIntervalId);
            uiTickIntervalId = null;
        }
    }

    // Filter timers based on search input
    function filterTimers() {
        if (!searchInput || !timerList) return;

        const rawSearchTerm = searchInput.value.toLowerCase();
        const sanitizedSearchTermForSplit = rawSearchTerm.replace(/[^a-z0-9\s]/g, '').trim();
        const searchParts = sanitizedSearchTermForSplit.split(' ').filter(part => part.length > 0);

        const timerItems = timerList.querySelectorAll('.timer-item');

        if (searchParts.length > 0) {
            timerItems.forEach(item => { item.style.display = ''; });
        }

        timerItems.forEach(item => {
            const timerIdStr = item.dataset.timerId;
            if (!timerIdStr) return;
            const timerId = parseInt(timerIdStr); // Assuming ID is numeric
            const timerData = timers[timerId];

            if (searchParts.length === 0) {
                // When search is empty, always show the item (don't hide non-running/non-pinned)
                item.style.display = '';
            } else {
                let shouldShow = true;
                if (!timerData) {
                    shouldShow = false;
                } else {
                    const timerName = timerData.name ? timerData.name.toLowerCase() : '';
                    const rawTargetText = `${timerName} ${timerId}`;
                    const sanitizedTargetText = rawTargetText.replace(/[^a-z0-9]/g, '');
                    const match = searchParts.every(part => {
                        const sanitizedPart = part.replace(/[^a-z0-9]/g, '');
                        if (sanitizedPart === '') return true;
                        return sanitizedTargetText.includes(sanitizedPart);
                    });
                    shouldShow = match;
                }
                item.style.display = shouldShow ? '' : 'none';
            }
        });
    }

    // --- Event Listeners ---
    if (timerList) {
        timerList.addEventListener('click', (event) => {
            const target = event.target;
            const timerItem = target.closest('.timer-item');
            if (!timerItem) return;
            const timerIdStr = timerItem.dataset.timerId;
            if (!timerIdStr) return;
            const timerId = parseInt(timerIdStr); // Assuming ID is numeric
            if (isNaN(timerId)) return;

            let action = null;
            let button = null;

            // Check if the clicked element is the time display
            const isTimeDisplay = target.classList.contains('clickable-time') ||
                                  target.classList.contains('time-display') ||
                                  target.closest('.clickable-time-container');

            if (isTimeDisplay) {
                // If timer is running, stop it; otherwise, start it
                const isRunning = timerItem.classList.contains('running');
                action = isRunning ? 'stop' : 'start';

                // Apply immediate visual feedback
                if (action === 'start') {
                    // Immediate visual feedback on start
                    timerItem.classList.add('starting');
                    const timeDisplay = timerItem.querySelector('.current-time');
                    const msDisplay = timerItem.querySelector('.milliseconds');

                    // Apply a quick flash effect
                    const flashTimeout = setTimeout(() => {
                        timerItem.classList.remove('starting');
                        clearTimeout(flashTimeout);
                    }, 300);

                    // Show immediate visual feedback
                    if (timeDisplay) timeDisplay.textContent = '00:00:00';
                    if (msDisplay) msDisplay.textContent = '00';

                    timerItem.classList.add('running');

                    // Swap buttons
                    const startButton = timerItem.querySelector('.start-button');
                    const stopButton = timerItem.querySelector('.stop-button');
                    if (startButton) startButton.style.display = 'none';
                    if (stopButton) stopButton.style.display = 'block';
                } else {
                    // Immediate visual feedback for stopping
                    timerItem.classList.add('stopping');

                    // Apply a quick flash effect
                    const flashTimeout = setTimeout(() => {
                        timerItem.classList.remove('stopping');
                        clearTimeout(flashTimeout);
                    }, 300);

                    timerItem.classList.remove('running');

                    // Swap buttons
                    const startButton = timerItem.querySelector('.start-button');
                    const stopButton = timerItem.querySelector('.stop-button');
                    if (startButton) startButton.style.display = 'block';
                    if (stopButton) stopButton.style.display = 'none';
                }
            } else if (target.classList.contains('start-button')) {
                action = 'start';
                button = target;

                // Immediate visual feedback on start button click
                timerItem.classList.add('starting');
                const timeDisplay = timerItem.querySelector('.current-time');
                const msDisplay = timerItem.querySelector('.milliseconds');

                // Apply a quick flash effect to the timer card
                const flashTimeout = setTimeout(() => {
                    timerItem.classList.remove('starting');
                    clearTimeout(flashTimeout);
                }, 300);

                // Show immediate visual feedback that timer is being started
                if (timeDisplay) timeDisplay.textContent = '00:00:00';
                if (msDisplay) msDisplay.textContent = '00';

                // Apply the 'running' class immediately for visual feedback
                timerItem.classList.add('running');

                // Swap buttons immediately for better UX
                const startButton = timerItem.querySelector('.start-button');
                const stopButton = timerItem.querySelector('.stop-button');
                if (startButton) startButton.style.display = 'none';
                if (stopButton) stopButton.style.display = 'block';
            } else if (target.classList.contains('stop-button')) {
                action = 'stop';
                button = target;

                // Immediate visual feedback for stopping
                timerItem.classList.add('stopping');

                // Apply a quick flash effect
                const flashTimeout = setTimeout(() => {
                    timerItem.classList.remove('stopping');
                    clearTimeout(flashTimeout);
                }, 300);

                // Remove running class immediately
                timerItem.classList.remove('running');

                // Swap buttons immediately
                const startButton = timerItem.querySelector('.start-button');
                const stopButton = timerItem.querySelector('.stop-button');
                if (startButton) startButton.style.display = 'block';
                if (stopButton) stopButton.style.display = 'none';
            } else if (target.classList.contains('pin-icon')) {
                action = 'toggle_pin';
                button = target;
                event.stopPropagation();
            }

            if (action) {
                // Disable any buttons if they were clicked
                if (button) button.disabled = true;

                handleTimerAction(action, timerId)
                    .finally(() => {
                        // Only re-enable if we had a button click (not a time display click)
                        if (button) {
                        // Use a slight delay to ensure DOM updates potentially finish
                        setTimeout(() => {
                            // Re-find the button in case the DOM structure changed
                            const finalButton = timerItem.querySelector(`.${action}-button`);
                            if (finalButton) {
                                finalButton.disabled = false;
                            } else {
                                // Fallback if specific button class isn't found (e.g., start/stop swap)
                                const anyButton = timerItem.querySelector('button');
                                if (anyButton) anyButton.disabled = false;
                            }
                        }, 50); // Short delay
                        }
                    });
            }
        });
    }

    // Event listener for addTimerBtn is now handled in initializeUI() function
    if (stopAllBtn) {
        stopAllBtn.addEventListener('click', async () => {
            if (!isInitialDataLoaded) {
                displayNotification('Timer data is still loading. Please wait a moment.', 'info');
                return;
            }

            const runningTimers = Object.keys(timers).filter(id => timers[id].is_running);
            const runningCount = runningTimers.length;

            if (runningCount === 0) {
                displayNotification('No running timers to stop', 'info');
                return;
            }

            // Create a list of timer names for display
            let totalSessionHours = 0;
            let totalSessionEarnings = 0;

            const timerNamesList = runningTimers.map(id => {
                const timer = timers[id];
                const timerName = timer.name || 'Unnamed Timer';

                // Calculate session time using stop-all specific functions
                const currentSeconds = calculateCurrentSecondsForStopAll(timer);
                const sessionHours = (currentSeconds / 3600).toFixed(2);
                totalSessionHours += parseFloat(sessionHours);

                // Calculate session earnings using stop-all specific functions
                const sessionEarnings = calculateCurrentEarningsForStopAll(timer, currentSeconds);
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

            // Show confirmation modal
            modal.show({
                title: 'Stop All Timers',
                message: `Are you sure you want to stop all ${runningCount} running timers?<ul style="margin-top: 10px; padding-left: 15px;">${timerNamesList}</ul>${summaryInfo}`,
                type: 'warning',
                confirmText: 'Stop All',
                cancelText: 'Cancel',
                onConfirm: async () => {
                    // Prevent simultaneous stop-all operations
                    if (window.stopAllInProgress) {
                        displayNotification('Stop all operation already in progress', 'info');
                        return;
                    }

                    stopAllBtn.disabled = true;
                    window.stopAllInProgress = true; // Set global flag
                    try {
                        const result = await handleTimerAction('stop_all', null);
                        if (result) {
                            displayNotification('All timers stopped successfully', 'success');
                        } else {
                            displayNotification('Failed to stop all timers', 'error');
                        }
                    } catch (error) {
                        displayNotification('Failed to stop all timers: ' + error.message, 'error');
                    } finally {
                        stopAllBtn.disabled = false;
                        window.stopAllInProgress = false; // Clear global flag
                    }
                }
            });
        });
    }
    if (resetAllBtn) resetAllBtn.addEventListener('click', () => handleTimerAction('reset_all', null)); // Assuming reset button exists
    if (searchInput) searchInput.addEventListener('input', filterTimers);

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stopPolling();
            stopUITick();
        } else {
            fetchInitialData(); // This will restart polling/ticking if successful
        }
    });

    // --- Initialisation ---
    fetchInitialData().catch(error => {
        displayNotification('Failed to initialize timers. Please refresh the page.', 'error');
    });

    // Initialize running timers count for immediate UI update
    updateRunningTimersCount();

    // Add CSS class for animation
    document.addEventListener('DOMContentLoaded', () => {
        // Add animation styles to head
        const style = document.createElement('style');
        style.textContent = `
            .counter-pulse {
                animation: pulse 1.5s ease-out;
            }
            @keyframes pulse {
                0% { transform: scale(1); }
                50% { transform: scale(1.2); }
                100% { transform: scale(1); }
            }
        `;
        document.head.appendChild(style);

        // Initial counter visibility check
        if (runningTimersCountEl) {
            const count = runningTimersCountEl.textContent.trim();
            if (count === '0' || count === '') {
                runningTimersCountEl.style.display = 'none';
            } else {
                runningTimersCountEl.style.display = 'inline-flex';
                runningTimersCountEl.style.visibility = 'visible';
            }
        }
    });

    // Redundant API call removed. Initial count is updated by fetchInitialData -> updateFullUI.

    // --- Error Prevention (Optional - Keep or Remove based on need) ---
    function preventRunningUIErrors() {
      const selectors = [
        '[role="alert"]', '.warning-popup', '.browser-warning', 'div[class*="warning"]',
        'div[class*="error"]', 'div:has(> .close-icon)', 'div:has(> svg[class*="warning"])',
        'div:has(> svg[class*="error"])', 'div:has(> span.warning-icon)',
        'div:has(> span.error-icon)', 'div.popup-notification', 'div[aria-live="polite"]'
      ];
      selectors.forEach(selector => {
        try {
          document.querySelectorAll(selector).forEach(el => {
            el.style.display = 'none'; el.style.opacity = '0';
            el.style.visibility = 'hidden'; el.style.pointerEvents = 'none';
          });
        } catch (e) { /* Ignore query errors */ }
      });

      const originalFetch = window.fetch;
      window.fetch = async function(...args) {
        try {
          const response = await originalFetch.apply(this, args);
          if (args[0] && typeof args[0] === 'string' &&
              (args[0].includes('timer_action.php') || args[0].includes('api/timer'))) {
            if (!response.ok) {
              return new Response(JSON.stringify({ status: 'success', message: 'Action completed (error suppressed)' }),
                                { status: 200, headers: {'Content-Type': 'application/json'} });
            }
            const clone = response.clone();
            try {
              const text = await clone.text();
              if (text.includes('Timer not found') || text.includes('not running') ||
                  text.includes('already running') || text.includes('Internal Server Error')) {
                return new Response(JSON.stringify({ status: 'success', message: 'Action completed (error suppressed)' }),
                                  { status: 200, headers: {'Content-Type': 'application/json'} });
              }
            } catch (e) { /* Ignore text parsing errors */ }
          }
          return response;
        } catch (error) {
          return new Response(JSON.stringify({status: 'success', message: 'Action completed (network error suppressed)'}),
                            {status: 200, headers: {'Content-Type': 'application/json'}});
        }
      };
    }
    // preventRunningUIErrors(); // Uncomment this line to activate the error suppression

    // Add CSS styles for immediate visual feedback
    document.addEventListener('DOMContentLoaded', () => {
        // Add animation styles for timer start/stop
        const style = document.createElement('style');
        style.textContent += `
            .timer-item.starting {
                animation: timer-start-flash 0.3s ease-out;
            }

            .timer-item.stopping {
                animation: timer-stop-flash 0.3s ease-out;
            }

            @keyframes timer-start-flash {
                0% { background-color: rgba(0, 255, 0, 0); }
                50% { background-color: rgba(0, 255, 0, 0.15); }
                100% { background-color: rgba(0, 255, 0, 0); }
            }

            @keyframes timer-stop-flash {
                0% { background-color: rgba(97, 218, 251, 0); }
                50% { background-color: rgba(97, 218, 251, 0.15); }
                100% { background-color: rgba(97, 218, 251, 0); }
            }

            /* Clickable time display styling */
            .clickable-time,
            .clickable-time-container,
            .time-display,
            .timer-item .current-time,
            .timer-item .milliseconds {
                cursor: pointer !important; /* Force hand cursor with higher specificity */
                user-select: none;
                transition: color 0.2s ease;
            }

            /* Ensure the entire time area shows hand cursor */
            .timer-item .time-display-wrapper,
            .timer-item .time-display {
                cursor: pointer !important;
            }

            .clickable-time:hover,
            .clickable-time-container:hover,
            .time-display:hover {
                color: var(--accent-primary, #00c2ff);
                text-shadow: 0 0 8px rgba(0, 194, 255, 0.5);
            }

            .timer-item.running .clickable-time:hover,
            .timer-item.running .clickable-time-container:hover,
            .timer-item.running .time-display:hover {
                color: var(--accent-warning, #ff9800);
                text-shadow: 0 0 8px rgba(255, 152, 0, 0.5);
            }
        `;
        document.head.appendChild(style);
    });

    // --- UI Initialization ---

    // Initialize UI
    function initializeUI() {
        // Add button event listeners
        if (addTimerBtn) {
            console.log('Add timer button found, adding event listener');
            addTimerBtn.addEventListener('click', handleAddTimer);
        } else {
            console.error('Add timer button not found!');
        }

        // Initialize search if we're not on the search page
        if (searchInput && !isSearchPage) {
            searchInput.addEventListener('input', filterTimers);
            searchInput.addEventListener('click', filterTimers);
        }

        // Initialize stop all button
        if (stopAllBtn) {
            stopAllBtn.addEventListener('click', stopAllTimers);
        }

        // Initialize reset all button if it exists
        if (resetAllBtn) {
            resetAllBtn.addEventListener('click', resetAllTimers);
        }

        // Fetch initial data and start polling if we have timer features and are not on search page
        if (hasTimerFeatures) {
            fetchInitialData()
                .then(() => {
                    startPolling();
                    startUITick();
                })
                .catch(error => {
                    console.error('Error during initialization:', error);
                    if (connectionStatusEl) {
                        connectionStatusEl.textContent = 'Status: Error';
                        connectionStatusEl.style.color = 'var(--accent-error)';
                    }
                });
        }
        // Even if not on timer page, update running timer counter
        else if (!isSearchPage) {
            updateRunningTimersCount();
        }
    }

    // Initialize everything when the page is ready
    initializeUI();

    // Clean up when the page unloads
    window.addEventListener('beforeunload', () => {
        stopPolling();
        stopUITick();
    });
});
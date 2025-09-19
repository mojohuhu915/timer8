<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Timer Search</title>    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="search.css">
    <link rel="stylesheet" href="style/pinned_timers.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700&family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <!-- Added grid layout styles for search results -->
    <style id="search-page-inline-styles">
        body #search-page-inline-styles #timer-list {
            display: grid;
            grid-template-columns: repeat(3, 1fr) !important;
            gap: 20px;
            width: 100%;
            max-width: 100%;
        }
        #search-page-inline-styles .timer-item {
            margin-bottom: 0 !important;
            height: 100%;
            display: flex;
            flex-direction: column;
            transition: all 0.3s ease !important;
            border: 2px solid #555555 !important; /* Dark grey border for all timers */
            box-shadow: none !important;
            background-color: transparent !important;
            transform: none !important;
            position: relative !important;
            z-index: 1 !important;
        }

        /* Highlighted border for pinned timers - dramatically enhanced visibility */
        #search-page-inline-styles .timer-item.pinned,
        #search-page-inline-styles .pinned-timer,
        #search-page-inline-styles .timer-item[data-pinned="true"] {
            border-width: 3px !important;
            border-style: solid !important;
            border-color: #007bff !important; /* Explicitly set blue color */
            box-shadow: 0 0 12px rgba(0, 123, 255, 0.7) !important;
            background-color: rgba(0, 123, 255, 0.05) !important;
            transform: scale(1.02) !important;
            position: relative !important;
            z-index: 10 !important;
        }

        /* Special style for working earning timers */
        #search-page-inline-styles .timer-item.working.earning-timer,
        #search-page-inline-styles .timer-item[data-working="true"].earning-timer {
            border-width: 3px !important;
            border-style: solid !important;
            border-color: #61dafb !important; /* Blue border for working earning timers */
            box-shadow: 0 0 12px rgba(97, 218, 251, 0.7) !important;
            background-color: rgba(97, 218, 251, 0.05) !important;
            transform: scale(1.02) !important;
            position: relative !important;
            z-index: 20 !important; /* Higher z-index than pinned timers */
        }

        /* Special style for working consuming timers */
        #search-page-inline-styles .timer-item.working.consuming-timer,
        #search-page-inline-styles .timer-item[data-working="true"].consuming-timer {
            border-width: 3px !important;
            border-style: solid !important;
            border-color: #F44336 !important; /* Red border for working consuming timers */
            box-shadow: 0 0 12px rgba(244, 67, 54, 0.7) !important;
            background-color: rgba(244, 67, 54, 0.05) !important;
            transform: scale(1.02) !important;
            position: relative !important;
            z-index: 20 !important; /* Higher z-index than pinned timers */
        }

        /* Pulsing effect for working timers */
        #search-page-inline-styles .timer-item.working::before,
        #search-page-inline-styles .timer-item[data-working="true"]::before {
            content: '';
            position: absolute;
            top: -3px;
            left: -3px;
            right: -3px;
            bottom: -3px;
            border: 3px solid #28a745;
            border-radius: 5px;
            animation: pulse 2s infinite;
            z-index: -1;
        }

        /* Add 'Running' label to working timers */
        #search-page-inline-styles .timer-item.working::after,
        #search-page-inline-styles .timer-item[data-working="true"]::after {
            content: 'RUNNING';
            position: absolute;
            top: 5px;
            right: 5px;
            font-size: 0.7rem;
            font-weight: bold;
            color: white;
            background-color: #28a745;
            padding: 2px 6px;
            border-radius: 10px;
            opacity: 0.9;
        }

        /* Blue pin icon for pinned timers - with !important flags to override any other styles */
        #search-page-inline-styles .pin-icon {
            cursor: pointer !important;
            font-size: 1.1em !important;
            opacity: 0.7 !important;
            margin-left: 8px !important;
            transition: all 0.2s ease !important;
            color: #555; /* Default gray color */
        }
        #search-page-inline-styles .pin-icon:hover {
            opacity: 1 !important;
        }
        #search-page-inline-styles .pin-icon.pinned {
            opacity: 1 !important;
            color: #007bff !important; /* Blue color for pinned icons */
            transform: scale(1.2) !important;
        }
        /* Additional selector to ensure blue pin icon */
        #search-page-inline-styles .timer-item.pinned .pin-icon,
        #search-page-inline-styles .timer-item[data-pinned="true"] .pin-icon,
        #search-page-inline-styles .pinned-timer .pin-icon {
            color: #007bff !important;
        }
        @keyframes pulse {
            0% { opacity: 0.6; transform: scale(1); }
            50% { opacity: 0.3; transform: scale(1.05); }
            100% { opacity: 0.6; transform: scale(1); }
        }
        #search-page-inline-styles .delete-icon {
            cursor: pointer;
            font-size: 0.9em;
            opacity: 0.7;
            margin-left: 8px;
            transition: opacity 0.2s;
        }
        #search-page-inline-styles .delete-icon:hover {
            opacity: 1;
        }
        /* Mobile: 1 column */
        @media screen and (max-width: 768px) {
            body #search-page-inline-styles #timer-list {
                grid-template-columns: 1fr !important;
            }
        }

        /* Tablet: 2 columns */
        @media screen and (min-width: 769px) and (max-width: 1200px) {
            body #search-page-inline-styles #timer-list {
                grid-template-columns: repeat(2, 1fr) !important;
            }
        }

        /* Desktop: 3 columns */
        @media screen and (min-width: 1201px) {
            body #search-page-inline-styles #timer-list {
                grid-template-columns: repeat(3, 1fr) !important;
            }
        }
            #search-page-inline-styles #timer-list {
                grid-template-columns: repeat(2, 1fr); /* 2 columns on tablets */
            }
        }
        /* ENSURE PINNED STYLES ARE APPLIED LAST (already moved and now ID-prefixed) */
        #search-page-inline-styles .timer-item.pinned,
        #search-page-inline-styles .pinned-timer,
        #search-page-inline-styles .timer-item[data-pinned="true"] {
            border-width: 3px !important;
            border-style: solid !important;
            border-color: #007bff !important;
            box-shadow: 0 0 12px rgba(0, 123, 255, 0.7) !important;
            background-color: rgba(0, 123, 255, 0.05) !important;
            transform: scale(1.02) !important;
            position: relative !important;
            z-index: 10 !important;
        }
        #search-page-inline-styles .timer-item.pinned::before {
            content: '';
            position: absolute;
            top: -3px;
            left: -3px;
            right: -3px;
            bottom: -3px;
            border: 3px solid #007bff;
            border-radius: 5px;
            animation: pulse 2s infinite;
            z-index: -1;
        }
        #search-page-inline-styles .pin-icon.pinned {
            opacity: 1 !important;
            color: #007bff !important;
            transform: scale(1.2) !important;
        }
        #search-page-inline-styles .timer-item.pinned .pin-icon,
        #search-page-inline-styles .timer-item[data-pinned="true"] .pin-icon,
        #search-page-inline-styles .pinned-timer .pin-icon {
            color: #007bff !important;
        }
        @media (min-width: 1201px) {
            #search-page-inline-styles #timer-list {
                grid-template-columns: repeat(3, 1fr);
            }
        }
    </style>
    <!-- Completely disable timer_page.js functionality for search page -->
    <script>
        // Set multiple flags to ensure search page behavior is preserved
        window.isSearchPage = true;
        window.disableTimerPagePolling = true;
        window.preventPageReload = true;

        // Override any reload functions
        if (typeof window.location.reload !== 'undefined') {
            const originalReload = window.location.reload;
            window.location.reload = function() {
                return false;
            };
        }

        // Store and restore search results on tab visibility change
        document.addEventListener('DOMContentLoaded', function() {
            // Functionality to restore last search query and results on page load has been removed.
            // Functionality to restore search on tab visibility change has been removed.
        });
    </script>
</head>
<body>
    <div class="container">
        <?php
        include_once 'timezone_config.php';
        include 'includes/header_nav.php';
        ?>

        <section class="search-section">
            <div class="search-container">
                <div id="search-form">
                    <input type="text" id="search-input" class="search-input" placeholder="Search timers by name or ID...">
                    <button id="search-clear" class="search-clear-btn">✖</button>
                </div>
            </div>

            <div id="search-results">
                <div id="search-placeholder" class="search-placeholder">
                    <div class="search-icon">🔍</div>
                    <p>Use the search box above to find timers</p>
                </div>
                <ul id="timer-list" style="display: none;">
                    <!-- Timer items will be added here by JavaScript -->
                </ul>
            </div>
        </section>
    </div>

    <!-- Timer Item Template -->
    <template id="timer-template">
        <li class="timer-item" data-timer-id="">
            <div class="timer-name-header">
                <span class="timer-id">#ID</span>
                <span class="timer-name">Timer Name</span>
                <span class="pin-icon" title="Pin Timer" style="color: #555;">📌</span>
                <span class="delete-icon" title="Delete Timer">🗑️</span>
            </div>
            <div class="timer-display-wrapper">
                <div class="timer-display">
                    <span class="current-time">00:00:00</span>.<span class="milliseconds">00</span>
                </div>
                <div class="accumulated-time">Total: 0.00h</div>
            </div>
            <div class="timer-info">
                <div class="timer-progress-container">
                    <div class="timer-progress-bar">
                        <div class="timer-progress-fill"></div>
                    </div>
                    <span class="timer-progress-text">0%</span>
                </div>
                <div class="timer-details">
                    <span class="timer-level-rank">Lvl <span class="timer-level">1</span> (<span class="timer-rank">Novice</span>)</span>
                    <span class="timer-reward-rate">$0.00/hr</span>
                </div>
            </div>
        </li>
    </template>

    <div id="notification-container"></div>
    <!-- Load required scripts -->
    <script src="./js/common.js"></script>
    <script src="./js/modal.js"></script>
    <!-- Load the new stop-all button script -->
    <script src="./js/new_stop_all_button.js"></script>

    <!-- Custom search script with persistent results -->
    <script>
        // Declare displaySearchResults in global scope to be accessible by other scripts
        window.displaySearchResults = function(data) {
            const searchPlaceholder = document.getElementById('search-placeholder');
            const timerList = document.getElementById('timer-list');

            // Hide placeholder, show results
            if (searchPlaceholder) searchPlaceholder.style.display = 'none';
            if (timerList) {
                timerList.style.display = 'grid';
                timerList.style.gridTemplateColumns = 'repeat(3, 1fr)';
                timerList.style.width = '100%';
            }

            // Clear previous results
            if (timerList) timerList.innerHTML = '';

            if (!data || !data.timers || data.timers.length === 0) {
                // No results - show a message in the timer list
                if (searchPlaceholder) {
                    searchPlaceholder.style.display = 'flex';
                    searchPlaceholder.innerHTML = '<div class="search-icon">🔍</div><p>No timers found matching your search</p>';
                }
                return;
            }

            // Sort timers: working timers first, then by latest stopped (last_updated DESC), then pinned timers, then the rest
            const sortedTimers = [...data.timers].sort((a, b) => {
                const aIsRunning = a.is_running === '1' || a.is_running === 1;
                const bIsRunning = b.is_running === '1' || b.is_running === 1;
                const aIsPinned = a.is_pinned === '1' || a.is_pinned === 1;
                const bIsPinned = b.is_pinned === '1' || b.is_pinned === 1;

                // Working timers first
                if (aIsRunning && !bIsRunning) return -1;
                if (!aIsRunning && bIsRunning) return 1;

                // For stopped timers, sort by last_updated DESC (latest stopped first)
                if (!aIsRunning && !bIsRunning) {
                    const aLastUpdated = new Date(a.last_updated || 0);
                    const bLastUpdated = new Date(b.last_updated || 0);
                    if (aLastUpdated > bLastUpdated) return -1;
                    if (aLastUpdated < bLastUpdated) return 1;
                }

                // Then pinned timers
                if (aIsPinned && !bIsPinned) return -1;
                if (!aIsPinned && bIsPinned) return 1;

                // Otherwise sort by name
                return (a.name || '').localeCompare(b.name || '');
            });

            // Create and append timer elements
            if (timerList && sortedTimers) {
                // Log all pinned timers for debugging
                console.log('Pinned timers:', sortedTimers.filter(t => t.is_pinned === '1').map(t => t.id));

                sortedTimers.forEach(timer => {
                    const timerElement = createTimerElement(timer);
                    if (timerElement) timerList.appendChild(timerElement);

                    // Force blue border on pinned timers immediately after they're added to DOM
                    // This entire setTimeout block for styling is now redundant.
                    // createTimerElement is responsible for all initial styling,
                    // including classes, data-attributes, and inline styles for border/icon.
                });
            }
        };

        // Create timer element from template
        function createTimerElement(timer) {
            const timerTemplate = document.getElementById('timer-template');
            if (!timerTemplate || !timerTemplate.content) {
                // Fallback if template not supported
                const fallback = document.createElement('li');
                fallback.textContent = timer.name || 'Unnamed Timer';
                return fallback;
            }

            // Clone template
            const element = document.importNode(timerTemplate.content, true).querySelector('.timer-item');

            // Set timer data
            element.dataset.timerId = timer.id;
            element.dataset.timerName = (timer.name || 'Unnamed Timer').toLowerCase();

            // Check if timer is running and set working status
            const isRunning = timer.is_running === '1' || timer.is_running === 1;
            if (isRunning) {
                element.classList.add('working');
                element.setAttribute('data-working', 'true');
            }

            // Set text content
            element.querySelector('.timer-id').textContent = `#${timer.id}`;
            element.querySelector('.timer-name').textContent = timer.name || 'Unnamed Timer';

            // Set current time display
            const timeDisplay = element.querySelector('.current-time');
            const milliseconds = element.querySelector('.milliseconds');

            if (timeDisplay && milliseconds) {
                const totalSeconds = parseFloat(timer.accumulated_seconds) || 0;
                const timeObj = formatTimeWithMilliseconds ?
                    formatTimeWithMilliseconds(totalSeconds) :
                    { hours: '00', minutes: '00', seconds: '00', milliseconds: '00' };

                timeDisplay.textContent = `${timeObj.hours}:${timeObj.minutes}:${timeObj.seconds}`;
                milliseconds.textContent = timeObj.milliseconds;
            }

            // Set accumulated time
            const accTimeDisplay = element.querySelector('.accumulated-time');
            if (accTimeDisplay) {
                const totalHours = ((parseFloat(timer.accumulated_seconds) || 0) / 3600).toFixed(2);
                accTimeDisplay.textContent = `Total: ${totalHours}h`;
            }

            // Set level and rank
            const levelDisplay = element.querySelector('.timer-level');
            const rankDisplay = element.querySelector('.timer-rank');
            if (levelDisplay) levelDisplay.textContent = timer.current_level || '1';
            if (rankDisplay) rankDisplay.textContent = timer.rank_name || 'Novice';

            // Set reward rate
            const rateDisplay = element.querySelector('.timer-reward-rate');
            if (rateDisplay) {
                const rate = parseFloat(timer.hourly_rate || 0).toFixed(2);
                rateDisplay.textContent = `$${rate}/hr`;
            }

            // Set progress bar
            const progressFill = element.querySelector('.timer-progress-fill');
            const progressText = element.querySelector('.timer-progress-text');
            if (progressFill && progressText && timer.progress_percent !== undefined) {
                const percent = Math.min(100, Math.max(0, parseFloat(timer.progress_percent) || 0));
                progressFill.style.width = `${percent}%`;
                progressText.textContent = `${Math.round(percent)}%`;
            }

            // Add event listeners
            const nameHeader = element.querySelector('.timer-name-header');
            if (nameHeader) {
                nameHeader.addEventListener('click', (e) => {
                    e.preventDefault(); // Prevent default behavior

                    // Open timer in new tab
                    window.open(`index.php?timer_id=${timer.id}`, '_blank');

                    return false; // Prevent event bubbling
                });
            }

            // Add pin functionality
            const pinIcon = element.querySelector('.pin-icon');
            if (pinIcon) {
                // Set initial pin state based on API data
                const isInitiallyPinned = timer.is_pinned === '1' || timer.is_pinned === 1;
                pinIcon.classList.toggle('pinned', isInitiallyPinned);
                element.classList.toggle('pinned', isInitiallyPinned);
                pinIcon.title = isInitiallyPinned ? 'Unpin Timer' : 'Pin Timer';

                // Apply visual styling based on whether the timer is running or pinned
                if (isRunning) {
                    // Check if it's a consuming timer
                    const isConsuming = timer.timer_type === 'consuming';
                    if (isConsuming) {
                        // Consuming working timers get a red border
                        element.style.border = '3px solid #F44336'; // Red border
                        element.style.boxShadow = '0 0 12px rgba(244, 67, 54, 0.7)';
                    } else {
                        // Earning working timers get a blue border
                        element.style.border = '3px solid #61dafb'; // Blue border
                        element.style.boxShadow = '0 0 12px rgba(97, 218, 251, 0.7)';
                    }
                    element.setAttribute('data-working', 'true');
                } else if (isInitiallyPinned) {
                    // Pinned timers get a blue border (secondary priority)
                    element.style.border = '3px solid #007bff'; // Blue border
                    element.style.boxShadow = '0 0 12px rgba(0, 123, 255, 0.7)';
                    element.setAttribute('data-pinned', 'true');
                } else {
                    // Non-pinned, non-working timers get the default style
                    element.style.border = '2px solid #555555';
                    element.style.boxShadow = 'none';
                    element.removeAttribute('data-pinned');
                    element.removeAttribute('data-working');
                }

                pinIcon.addEventListener('click', async (e) => {
                    e.stopPropagation();
                    e.preventDefault(); // Ensure no other actions are triggered

                    const currentTimerElement = e.target.closest('.timer-item');
                    const timerId = currentTimerElement.dataset.timerId;
                    let isPinned = currentTimerElement.classList.contains('pinned');

                    // Optimistically toggle UI
                    isPinned = !isPinned; // This is the new state we want
                    currentTimerElement.classList.toggle('pinned', isPinned);
                    e.target.classList.toggle('pinned', isPinned);
                    e.target.title = isPinned ? 'Unpin Timer' : 'Pin Timer';
                    // Rely on CSS class '.pinned' for border and shadow changes.
                    // The class currentTimerElement.classList.toggle('pinned', isPinned) is handled prior.

                    try {
                        const response = await fetch('api/timer_action.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'Origin': window.location.origin
                            },
                            body: JSON.stringify({ action: 'toggle_pin', id: timerId }) // Server toggles based on current DB state
                        });

                        const data = await response.json();

                        if (data.status === 'success') {
                            if (typeof displayNotification === 'function') {
                                displayNotification(`Timer ${data.is_pinned ? 'pinned' : 'unpinned'}`, 'success');
                            }
                            // Ensure UI matches the definitive server state
                            currentTimerElement.classList.toggle('pinned', data.is_pinned);
                            e.target.classList.toggle('pinned', data.is_pinned);
                            e.target.title = data.is_pinned ? 'Unpin Timer' : 'Pin Timer';
                            // Rely on CSS class '.pinned' for border and shadow changes.
                            // The class currentTimerElement.classList.toggle('pinned', data.is_pinned) is handled prior.
                        } else {
                            // Revert optimistic update on failure
                            isPinned = !isPinned;
                            currentTimerElement.classList.toggle('pinned', isPinned);
                            e.target.classList.toggle('pinned', isPinned);
                            e.target.title = isPinned ? 'Unpin Timer' : 'Pin Timer';
                           // Rely on CSS class '.pinned' for border and shadow changes.
                           // The class currentTimerElement.classList.toggle('pinned', isPinned) is handled prior for revert.
                            if (typeof displayNotification === 'function') {
                                displayNotification(data.message || 'Error updating pin status', 'error');
                            }
                        }
                    } catch (error) {
                        // Revert optimistic update on network error
                        isPinned = !isPinned;
                        currentTimerElement.classList.toggle('pinned', isPinned);
                        e.target.classList.toggle('pinned', isPinned);
                        e.target.title = isPinned ? 'Unpin Timer' : 'Pin Timer';
                         // Rely on CSS class '.pinned' for border and shadow changes.
                         // The class currentTimerElement.classList.toggle('pinned', isPinned) is handled prior for revert.
                        console.error('Error toggling pin:', error);
                        if (typeof displayNotification === 'function') {
                            displayNotification('Network error, could not update pin status.', 'error');
                        }
                    }
                });
            }

            // Add delete functionality
            const deleteIcon = element.querySelector('.delete-icon');
            if (deleteIcon) {
                deleteIcon.addEventListener('click', async (e) => {
                    e.stopPropagation();
                    e.preventDefault();

                    // Show confirmation modal with timer name
                    const timerName = timer.name || 'Unnamed Timer';
                    const timerId = timer.id;



                    if (confirm(`Are you sure you want to delete "${timerName}"?`)) {
                        try {
                            const response = await fetch('https://jackpplmon.store/timer8/api/timer_action.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'Origin': window.location.origin
                                },
                                body: JSON.stringify({
                                    action: 'delete',
                                    id: parseInt(timerId, 10) // Ensure ID is an integer
                                })
                            });

                            const data = await response.json();

                            if (data.status === 'success') {

                                // Fade out and remove the timer element
                                element.style.opacity = '0';
                                element.style.transition = 'opacity 0.3s ease';

                                setTimeout(() => {
                                    element.remove();

                                    if (typeof displayNotification === 'function') {
                                        displayNotification('Timer deleted successfully', 'success');
                                    }

                                    // Update sessionStorage to remove deleted timer
                                    const lastResults = sessionStorage.getItem('lastSearchResults');
                                    if (lastResults) {
                                        try {
                                            const results = JSON.parse(lastResults);
                                            results.timers = results.timers.filter(t => t.id !== timerId);
                                            sessionStorage.setItem('lastSearchResults', JSON.stringify(results));
                                        } catch (e) {
                                            console.error('Error updating session storage:', e);
                                        }
                                    }

                                // Check if we have any remaining visible timers after animation
                                const visibleTimers = timerList.querySelectorAll('.timer-item:not([style*="display: none"])');
                                if (visibleTimers.length <= 1) { // Use <= 1 because the deleted timer hasn't been removed yet
                                    // Show no results message if all timers are hidden/deleted
                                    searchPlaceholder.style.display = 'flex';
                                    searchPlaceholder.innerHTML = '<div class="search-icon">🔍</div><p>No timers found matching your search</p>';
                                    timerList.style.display = 'none';
                                }
                            }, 300); // Match the transition duration
                            } else {
                                throw new Error(data.message || 'Failed to delete timer');
                            }
                        } catch (error) {
                            console.error('Error deleting timer:', error);
                            if (typeof displayNotification === 'function') {
                                displayNotification('Error deleting timer', 'error');
                            }
                        }
                    }
                });
            }

            return element;
        }

        document.addEventListener('DOMContentLoaded', function() {
            // DOM elements
            const searchInput = document.getElementById('search-input');
            const searchClear = document.getElementById('search-clear');
            const timerList = document.getElementById('timer-list');
            const searchPlaceholder = document.getElementById('search-placeholder');

            // Add global CSS for pinned timers that will apply to any timer with pinned class
            const globalStyle = document.createElement('style');
            globalStyle.textContent = `
                .timer-item.pinned, .pinned-timer, [data-pinned="true"] {
                    border: 3px solid #007bff !important;
                    box-shadow: 0 0 12px rgba(0, 123, 255, 0.7) !important;
                    background-color: rgba(0, 123, 255, 0.05) !important;
                    transform: scale(1.02) !important;
                    position: relative !important;
                    z-index: 10 !important;
                }

                .pin-icon.pinned {
                    color: #007bff !important;
                    opacity: 1 !important;
                    transform: scale(1.2) !important;
                }
            `;
            document.head.appendChild(globalStyle);

            // Initialize by restoring previous search if exists - REMOVED
            // const lastQuery = sessionStorage.getItem('lastSearchQuery');
            // if (lastQuery && searchInput) {
            //     searchInput.value = lastQuery;
            //
            //     // Restore search results from session storage
            //     const lastResults = sessionStorage.getItem('lastSearchResults');
            //     if (lastResults) {
            //         try {
            //             const data = JSON.parse(lastResults);
            //             displaySearchResults(data);
            //         } catch(e) {
            //             console.error('Error restoring search results:', e);
            //         }
            //     }
            // }

            // Initialize search functionality
            function initSearch() {
                if (!searchInput || !timerList) return;

                // Add event listeners
                searchInput.addEventListener('input', handleSearch);

                // Add keyboard support
                searchInput.addEventListener('keyup', function(event) {
                    // Trigger search on Enter key
                    if (event.key === 'Enter') {
                        handleSearch();
                    }

                    // Apply client-side filtering on each keypress for immediate feedback
                    // This gives a responsive feel while the server request is processing
                    clientSideFilter(searchInput.value.trim());
                });

                if (searchClear) {
                    searchClear.addEventListener('click', clearSearch);
                }

                // Focus search input on page load
                setTimeout(() => searchInput.focus(), 100);
            }

            // Handle search input changes
            async function handleSearch() {
                const query = searchInput.value.trim();

                // Store the query in sessionStorage - REMOVED
                // if (query) {
                //     sessionStorage.setItem('lastSearchQuery', query);
                // } else {
                //     sessionStorage.removeItem('lastSearchQuery');
                //     sessionStorage.removeItem('lastSearchResults');
                // }

                // Show/hide clear button
                if (searchClear) {
                    searchClear.style.display = query ? 'block' : 'none';
                }

                // Show placeholder if query is empty
                if (!query) {
                    timerList.style.display = 'none';
                    searchPlaceholder.style.display = 'flex';
                    return;
                }

                try {
                    // Show a loading indicator in the search results area
                    searchPlaceholder.style.display = 'flex';
                    searchPlaceholder.innerHTML = '<div class="search-icon">⏳</div><p>Searching...</p>';

                    // Fetch search results
                    const response = await fetch(`https://jackpplmon.store/timer8/api/search_timers.php?action=search&query=${encodeURIComponent(query)}`);
                    const data = await response.json();



                    // Store results in sessionStorage
                    // Store results in sessionStorage - REMOVED
                    // if (data.status === 'success') {
                    //     sessionStorage.setItem('lastSearchResults', JSON.stringify(data));
                    // }

                    // Display results
                    displaySearchResults(data);
                } catch (error) {
                    console.error('Search error:', error);
                    // Show a notification if displayNotification function exists
                    if (typeof displayNotification === 'function') {
                        displayNotification('Error searching timers', 'error');
                    }

                    // Show error in search results area
                    searchPlaceholder.style.display = 'flex';
                    searchPlaceholder.innerHTML = '<div class="search-icon">❌</div><p>Error searching timers</p>';
                }
            }

            // Clear search input and results
            function clearSearch() {
                searchInput.value = '';
                searchInput.focus();

                if (searchClear) {
                    searchClear.style.display = 'none';
                }

                timerList.style.display = 'none';
                searchPlaceholder.style.display = 'flex';

                // Clear sessionStorage - REMOVED
                // sessionStorage.removeItem('lastSearchQuery');
                // sessionStorage.removeItem('lastSearchResults');
            }

            // Initialize search
            initSearch();

            /**
             * Perform client-side filtering on existing timer elements
             * This serves as a backup in case server-side filtering doesn't work
             */
            function clientSideFilter(query) {
                if (!query || !timerList) return;

                // Get all timer items
                const timerItems = timerList.querySelectorAll('.timer-item');
                if (!timerItems.length) return;

                // Split query into words and remove empty strings
                const queryWords = query.toLowerCase().split(/\s+/).filter(word => word.trim() !== '');

                // No words to filter by
                if (!queryWords.length) {
                    timerItems.forEach(item => {
                        item.style.display = '';
                    });
                    return;
                }

                // Check each timer against all words (must match ALL words)
                timerItems.forEach(item => {
                    const timerName = item.dataset.timerName || '';
                    const timerId = item.dataset.timerId || '';

                    // Check if timer matches all query words
                    const matchesAll = queryWords.every(word => {
                        return timerName.includes(word) || timerId === word;
                    });

                    // Show/hide based on match result
                    item.style.display = matchesAll ? '' : 'none';
                });

                // Check if we have any visible results
                const visibleItems = timerList.querySelectorAll('.timer-item[style="display: none;"]');

                // Show no results message if all items are hidden
                if (visibleItems.length === timerItems.length) {
                    searchPlaceholder.style.display = 'flex';
                    searchPlaceholder.innerHTML = '<div class="search-icon">🔍</div><p>No timers found matching your search</p>';
                    timerList.style.display = 'none';
                } else {
                    searchPlaceholder.style.display = 'none';
                    timerList.style.display = 'grid';
                }
            }

            // Block any potential reload attempts from other scripts
            window.stopPolling = window.stopPolling || function() {};
            window.stopPolling();

            // Override any interval that might try to reload data
            const originalSetInterval = window.setInterval;
            window.setInterval = function(callback, delay, ...args) {
                // Skip any intervals with short polling times (likely data refresh)
                if (delay < 10000 && typeof callback === 'function') {
                    return null;
                }
                return originalSetInterval(callback, delay, ...args);
            };

            // Initialize pinned timers functionality
            initPinnedTimersFeature();
        });

        // Function to initialize pinned timers feature
        function initPinnedTimersFeature() {
            // Get all timer items
            const timerItems = document.querySelectorAll('.timer-item');
            if (!timerItems.length) return;

            // Get pinned timers from localStorage
            const pinnedTimers = JSON.parse(localStorage.getItem('pinnedTimers') || '[]');

            // Apply pinned class to timers that are in localStorage
            timerItems.forEach(item => {
                const timerId = item.dataset.timerId;
                if (timerId && pinnedTimers.includes(timerId)) {
                    // Add multiple ways to mark as pinned
                    item.classList.add('pinned');
                    item.setAttribute('data-pinned', 'true');

                    // Apply styles directly to ensure they take effect
                    item.style.border = '4px solid #007bff';
                    item.style.boxShadow = '0 0 15px rgba(0, 123, 255, 0.8)';

                    // Find pin icon and mark it as pinned
                    const pinIcon = item.querySelector('.pin-icon');
                    if (pinIcon) {
                        pinIcon.classList.add('pinned');
                        pinIcon.style.color = '#007bff'; // Set blue color explicitly
                        pinIcon.title = 'Unpin Timer';
                        // Force the color to be blue
                        pinIcon.setAttribute('style', 'color: #007bff !important; opacity: 1 !important;');
                    }
                }
            });

            // Add click event to pin icons
            document.querySelectorAll('.pin-icon').forEach(pinIcon => {
                // Remove any existing click listeners to avoid duplicates
                const newPinIcon = pinIcon.cloneNode(true);
                pinIcon.parentNode.replaceChild(newPinIcon, pinIcon);

                newPinIcon.addEventListener('click', function(e) {
                    e.stopPropagation(); // Prevent timer activation

                    // Get timer item and ID
                    const timerItem = this.closest('.timer-item');
                    const timerId = timerItem.dataset.timerId;

                    if (!timerId) return;

                    // Get pinned timers from localStorage
                    let pinnedTimers = JSON.parse(localStorage.getItem('pinnedTimers') || '[]');
                    const isPinned = pinnedTimers.includes(timerId);

                    // Toggle pin status
                    if (isPinned) {
                        // Remove from pinned timers
                        pinnedTimers = pinnedTimers.filter(id => id !== timerId);

                        // Remove pinned styling
                        timerItem.classList.remove('pinned');
                        timerItem.removeAttribute('data-pinned');
                        timerItem.style.border = '2px solid #555555';
                        timerItem.style.boxShadow = 'none';

                        // Update pin icon
                        this.classList.remove('pinned');
                        this.setAttribute('style', 'color: #555 !important; opacity: 0.7 !important;');
                        this.title = 'Pin Timer';

                        // Try server-side unpinning if available
                        fetch('https://jackpplmon.store/timer8/api/timer_action.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'Origin': window.location.origin
                            },
                            body: JSON.stringify({ action: 'toggle_pin', id: timerId })
                        }).catch(err => console.log('Server-side unpinning failed, but local unpinning succeeded'));

                        // Show notification if function exists
                        if (typeof displayNotification === 'function') {
                            displayNotification('Timer unpinned', 'success');
                        }
                    } else {
                        // Add to pinned timers
                        pinnedTimers.push(timerId);

                        // Add pinned styling
                        timerItem.classList.add('pinned');
                        timerItem.setAttribute('data-pinned', 'true');
                        timerItem.style.border = '4px solid #007bff';
                        timerItem.style.boxShadow = '0 0 15px rgba(0, 123, 255, 0.8)';

                        // Update pin icon
                        this.classList.add('pinned');
                        this.setAttribute('style', 'color: #007bff !important; opacity: 1 !important;');
                        this.title = 'Unpin Timer';

                        // Try server-side pinning if available
                        fetch('https://jackpplmon.store/timer8/api/timer_action.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'Origin': window.location.origin
                            },
                            body: JSON.stringify({ action: 'toggle_pin', id: timerId })
                        }).catch(err => console.log('Server-side pinning failed, but local pinning succeeded'));

                        // Show notification if function exists
                        if (typeof displayNotification === 'function') {
                            displayNotification('Timer pinned', 'success');
                        }
                    }

                    // Save to localStorage
                    localStorage.setItem('pinnedTimers', JSON.stringify(pinnedTimers));
                });
            });
        }
    </script>
</body>
</html>
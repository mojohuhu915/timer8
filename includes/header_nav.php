<!-- header_nav.php - Shared header and navigation component -->
<header>
    <h1><a href="index.php" style="text-decoration: none; color: var(--text-primary);">TIMER SYSTEM</a></h1>
    <div class="header-controls">
        <!-- Bank Balance Display - Moved to top for prominence -->
        <div class="balance-display">
            <div class="balance-wrapper">
                <div class="balance-pill">
                    <div class="balance-inner">
                        <div class="balance-label">BALANCE</div>
                        <div class="amount-container">
                            <span class="dollar-sign">$</span>
                            <span class="balance-amount"><span id="current-balance">---</span></span>
                        </div>
                        <div class="balance-glow"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Standardized Page Navigation -->
        <div class="page-navigation">
            <?php
            $current_page = basename($_SERVER['PHP_SELF']);

            // Navigation links with conditionally added "active" class
            $nav_links = [
                'index.php' => '🏠 Home',
                '../index.php' => '🌐 Main',
                '../hub/index.php' => '🏦 Bank',
                'stats.php' => '📊 Stats',
                'search.php' => '🔍 Search',
                'marketplace.php' => '🛒 Marketplace',
                'medtracker.php' => '💊 Meds3'
            ];

            // Add ManageType link only on index.php
            if ($current_page === 'index.php') {
                $nav_links['manage_timers.php'] = '⚙️ ManageType';
            }

            foreach ($nav_links as $page => $label) {
                $active_class = ($current_page === $page) ? ' active' : '';
                $extra_style = '';
                if ($page === 'search.php') {
                    $extra_style = ' style="margin-right:8px;"';
                }
                echo '<a href="' . $page . '" class="button-link button-link-nav' . $active_class . '" title="' . $label . '"' . $extra_style . '>' . $label . '</a>';
            }
            ?>
        </div>

        <!-- Fixed Controls -->
        <div class="page-controls fixed-controls">
            <!-- New stop all button will be injected here by new_stop_all_button.js -->
            <?php if ($current_page === 'index.php'): ?>
            <button id="add-timer-btn" class="button-link nav-button" title="Add New Timer">➕</button>
            <?php endif; ?>
            <a href="difficulty.php" id="difficulty-btn" class="button-link nav-button<?php echo ($current_page === 'difficulty.php') ? ' active' : ''; ?>" title="Difficulty Settings">⚙️</a>
        </div>
    </div>
</header>

<!-- Add balance display styles -->
<style>
    /* Font consistency rule for balance display */
    .balance-amount,
    .balance-amount *,
    #current-balance,
    .dollar-sign {
        font-family: 'SF Mono', SFMono-Regular, 'JetBrains Mono', Menlo, Monaco, Consolas, monospace !important;
        letter-spacing: 0.5px !important;
        font-weight: 700 !important;
        font-size: 1.25rem !important;
    }

    :root {
        --neon-cyan: #00ffd5;
        --neon-blue: #00c3ff;
        --dark-bg-1: #1a1a2e;
        --dark-bg-2: #16213e;
        --dark-text: #e7e7e7;
    }

    /* Header Layout */
    header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 1px solid var(--border-color);
        padding-bottom: 20px;
        margin-bottom: 30px;
        flex-wrap: wrap;
        gap: 15px;
        position: static;
        top: auto;
        left: auto;
        right: auto;
        z-index: auto;
        background-color: transparent;
        box-shadow: none;
    }

    .header-controls {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        margin-bottom: 10px;
        width: 100%;
        margin-left: 0;
    }

    .balance-display {
        margin-right: auto;
        order: 1;
    }

    .balance-wrapper {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    /* Main balance pill */
    .balance-pill {
        position: relative;
        border-radius: 10px;
        padding: 1px;
        background: linear-gradient(135deg, var(--neon-cyan), var(--neon-blue));
        box-shadow: 0 0 10px rgba(0, 255, 213, 0.3);
        overflow: hidden;
        min-width: 128px;
        transition: all 0.3s ease;
    }

    .balance-inner {
        display: flex;
        flex-direction: column;
        align-items: center;
        background: linear-gradient(135deg, var(--dark-bg-1), var(--dark-bg-2));
        color: var(--dark-text);
        padding: 8px 14px;
        border-radius: 9px;
        position: relative;
        cursor: pointer;
        z-index: 1;
    }

    /* Label styling */
    .balance-label {
        font-size: 0.62rem;
        text-transform: uppercase;
        color: var(--neon-blue);
        letter-spacing: 1.1px;
        margin-bottom: 3px;
        font-weight: 700;
        text-shadow: 0 0 5px rgba(0, 195, 255, 0.7);
        line-height: 1;
    }

    /* Amount container */
    .amount-container {
        display: flex;
        align-items: center;
        justify-content: center;
        line-height: 1.1;
    }

    /* Dollar sign */
    .dollar-sign {
        font-size: 1.2rem;
        font-weight: 700;
        background: linear-gradient(to right, var(--neon-cyan), var(--neon-blue));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        margin-right: 2px;
        text-shadow: 0 0 8px rgba(0, 255, 213, 0.6);
    }

    /* Balance amount styling */
    .balance-amount {
        font-size: 1.25rem;
        letter-spacing: 0.5px;
        font-weight: 700;
        font-family: 'SF Mono', SFMono-Regular, ui-monospace, 'JetBrains Mono', monospace;
        background: linear-gradient(to right, var(--neon-cyan), var(--neon-blue));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        text-shadow: 0 0 8px rgba(0, 255, 213, 0.6);
        position: relative;
        z-index: 1;
    }

    /* Glow effect */
    .balance-glow {
        position: absolute;
        width: 100%;
        height: 100%;
        top: 0;
        left: 0;
        background: linear-gradient(135deg, rgba(0, 255, 213, 0.1), rgba(0, 195, 255, 0.1));
        opacity: 0;
        transition: opacity 0.3s ease;
        mix-blend-mode: overlay;
        z-index: 0;
    }

    /* Hover and active states */
    .balance-wrapper:hover .balance-pill {
        box-shadow: 0 0 15px rgba(0, 255, 213, 0.5), 0 0 30px rgba(0, 195, 255, 0.3);
        transform: translateY(-2px) scale(1.02);
    }

    .balance-wrapper:hover .balance-glow {
        opacity: 1;
    }

    .balance-wrapper:active .balance-pill {
        transform: translateY(1px) scale(0.98);
        box-shadow: 0 0 8px rgba(0, 255, 213, 0.4);
    }

    /* Page Navigation */
    .page-navigation {
        display: flex;
        flex-wrap: wrap;
        gap: 2px;
        justify-content: center;
        order: 2;
    }

    /* Fixed Controls */
    .fixed-controls {
        display: flex;
        align-items: center;
        gap: 0px;
        margin-left: auto;
        order: 3;
    }

    /* Mobile responsive styles - match hub/index.php */
    @media (max-width: 768px) {
        /* Header Controls Mobile - Compressed */
        .header-controls {
            gap: 5px;
        }

        /* Balance Wrapper Mobile - Compressed */
        .balance-wrapper {
            margin: 0;
        }

        .balance-inner {
            padding: 6px 10px;
        }

        .balance-label {
            font-size: 0.7em;
            margin-bottom: 2px;
        }

        /* Page Navigation Mobile - Compressed */
        .page-navigation {
            gap: 3px;
        }

        .page-navigation .button-link {
            padding: 5px 7px;
            font-size: 11px;
        }

        .balance-pill {
            position: relative;
            z-index: 10;
        }
    }

    @media (max-width: 480px) {
        /* Extra small screens - Maximum compression */
        .button-link-nav,
        .nav-button {
            padding: 5px 7px;
            font-size: 11px;
            margin: 1px;
        }

        .balance-pill {
            min-width: 100px;
        }

        .balance-amount {
            font-size: 0.9rem;
        }

        .dollar-sign {
            font-size: 0.9rem;
        }

        /* Header spacing extra small */
        header {
            gap: 5px;
            padding: 5px 0;
        }

        .header-controls {
            gap: 3px;
        }

        .balance-inner {
            padding: 4px 8px;
        }

        .balance-label {
            font-size: 0.65em;
            margin-bottom: 1px;
        }

        /* Page navigation extra small */
        .page-navigation {
            gap: 2px;
        }

        .page-navigation .button-link {
            padding: 4px 5px;
            font-size: 10px;
        }
    }

    /* Balance update visual feedback */
    .balance-updated {
        animation: flash-update 1.5s ease;
    }

    @keyframes flash-update {
        0%, 100% {
            box-shadow: 0 0 10px rgba(0, 255, 213, 0.3);
        }
        25% {
            box-shadow: 0 0 20px rgba(0, 255, 213, 0.7), 0 0 30px rgba(0, 195, 255, 0.5);
        }
        50% {
            box-shadow: 0 0 25px rgba(0, 255, 213, 0.8), 0 0 35px rgba(0, 195, 255, 0.6);
        }
        75% {
            box-shadow: 0 0 20px rgba(0, 255, 213, 0.7), 0 0 30px rgba(0, 195, 255, 0.5);
        }
    }
</style>

<!-- Initialize balance display -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const balanceEl = document.getElementById('current-balance');
    const balancePill = document.querySelector('.balance-pill');
    const balanceWrapper = document.querySelector('.balance-wrapper');

    if (balanceWrapper) {
        balanceWrapper.addEventListener('click', function() {
            window.location.href = '../hub/index.php';
        });
        balanceWrapper.title = "View Bank Details";
    }

    function updateHeaderDisplay(newBalance) {
        if (balanceEl) {
            balanceEl.textContent = parseFloat(newBalance).toFixed(2);
            if (balancePill) {
                balancePill.classList.add('balance-updated');
                setTimeout(() => balancePill.classList.remove('balance-updated'), 1800);
            }
        }
    }

    document.addEventListener('bankBalanceUpdated', function(event) {
        if (event.detail && event.detail.newBalance !== undefined) {
            // Log balance update for debugging
            console.log('Header balance update received:', {
                newBalance: event.detail.newBalance,
                source: event.detail.source || 'unknown',
                timerId: event.detail.timerId,
                timerName: event.detail.timerName,
                rewardEarned: event.detail.rewardEarned
            });

            updateHeaderDisplay(event.detail.newBalance);
        }
    });

    async function fetchInitialHeaderBalance() {
        try {
            // Query local unified balance endpoint which already prefers Hub when available
            const localResponse = await fetch('/timer8/api/get_balance.php');
            const localData = await localResponse.json();
            if (localData.status === 'success') {
                const value = (localData.current_balance !== undefined) ? localData.current_balance : localData.balance;
                if (value !== undefined) {
                    updateHeaderDisplay(value);
                    return;
                }
            }
            // As a last resort try Hub directly
            const response = await fetch('/hub/api/get_balance.php');
            const data = await response.json();
            if (data.status === 'success' && data.balance !== undefined) {
                updateHeaderDisplay(data.balance);
            }
        } catch (error) {
            console.error('Failed to fetch header balance:', error);
            if(balanceEl) balanceEl.textContent = "--.--";
        }
    }

    fetchInitialHeaderBalance();

    async function apiCall(endpoint, method = 'GET', body = null) {
        const url = endpoint.startsWith('api/') ? endpoint : ('api/' + endpoint);
        const options = {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
        };
        if (body) {
            options.body = JSON.stringify(body);
        }
        try {
            const response = await fetch(url, options);
            const responseText = await response.text();
            if (!responseText.trim()) return { status: 'error' };
            try {
                return JSON.parse(responseText);
            } catch (e) {
                console.error('Error parsing API data in header_nav:', e, 'Response:', responseText);
                return { status: 'error', message: 'Parse error' };
            }
        } catch (error) {
            console.error('Header_nav API error:', error);
            return { status: 'error', message: error.message };
        }
    }

    // Timer count is now handled by new_stop_all_button.js
});
</script>
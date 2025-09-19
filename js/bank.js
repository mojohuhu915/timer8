document.addEventListener('DOMContentLoaded', () => {
    // --- Configuration ---
    const API_BASE_URL = 'api/';
    const REFRESH_INTERVAL = 5000; // 5 seconds interval for balance updates

    // --- DOM Elements ---
    const currentBalanceEl = document.getElementById('bank-current-balance');
    const totalEarnedEl = document.getElementById('bank-total-earned');
    const transactionListEl = document.getElementById('transaction-list');
    const transactionTemplate = document.getElementById('transaction-item-template');
    const loadingMessageEl = document.getElementById('transactions-loading');
    const emptyMessageEl = document.getElementById('transactions-empty');
    const countShownEl = document.getElementById('transaction-count-shown');
    const limitNoteEl = document.querySelector('.transaction-limit-note');
    const limitSpanEl = document.getElementById('transaction-limit');

    // --- Utility Functions ---
    // Using formatCurrency from common.js

    // Enhanced currency formatter for bank log
    function formatLogCurrency(amount, type) {
        const num = parseFloat(amount);
        if (isNaN(num)) {
            return '$--.--';
        }
        // Always show sign for purchases, optional for earnings
        const sign = type === 'purchase' || type === 'note' ? '-' : (num > 0 ? '+' : '');
        const absNum = Math.abs(num);
        return `${sign}$${absNum.toFixed(2)}`;
    }

    // Simple duration formatter (from seconds)
    function formatDuration(totalSeconds) {
        if (isNaN(totalSeconds) || totalSeconds < 0) {
            return '0s';
        }
        totalSeconds = Math.floor(totalSeconds);
        const hours = Math.floor(totalSeconds / 3600);
        const minutes = Math.floor((totalSeconds % 3600) / 60);
        const seconds = totalSeconds % 60;

        let parts = [];
        if (hours > 0) parts.push(`${hours}h`);
        if (minutes > 0) parts.push(`${minutes}m`);
        if (seconds > 0 || parts.length === 0) parts.push(`${seconds}s`); // Always show seconds if no h/m or if duration is 0

        return parts.join(' ');
    }

    // Format duration (show '-' for purchases)
    function formatLogDuration(durationSeconds, type) {
        if (type === 'purchase' || type === 'note') return '-';
        return formatDuration(durationSeconds); // Use existing helper
    }

    // Get note details
    async function fetchNoteDetails(noteId) {
        try {
            const response = await apiCall(`get_note_details.php?id=${noteId}`);
            return response;
        } catch (error) {
            return null;
        }
    }

    // Show note details modal
    function showNoteDetailsModal(noteId, details) {
        // Create modal container if it doesn't exist
        let modal = document.getElementById('note-details-modal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'note-details-modal';
            modal.className = 'modal';
            document.body.appendChild(modal);
        }
        
        // Populate modal content
        modal.innerHTML = `
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Note Payment Details</h3>
                    <button class="close-button">&times;</button>
                </div>
                <div class="modal-body">
                    <p>Note ID: ${noteId}</p>
                    <p>Payment Time: ${formatTimestamp(details.paid_at || '')}</p>
                    <p>Total Amount: ${formatCurrency(details.total_amount || 0)}</p>
                    <h4>Items:</h4>
                    <ul class="note-items-list">
                        ${renderNoteItems(details.items_list || '[]')}
                    </ul>
                </div>
            </div>
        `;
        
        // Add event listener to close button
        const closeButton = modal.querySelector('.close-button');
        if (closeButton) {
            closeButton.addEventListener('click', () => {
                modal.style.display = 'none';
            });
        }
        
        // Add click outside to close
        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        });
        
        // Show the modal
        modal.style.display = 'block';
    }
    
    // Render note items list
    function renderNoteItems(itemsListJson) {
        try {
            const itemsList = typeof itemsListJson === 'string' ? 
                JSON.parse(itemsListJson) : itemsListJson;
                
            if (!Array.isArray(itemsList) || itemsList.length === 0) {
                return '<li>No items found</li>';
            }
            
            return itemsList.map(item => `
                <li class="note-item">
                    <div class="note-item-name">${item.name || 'Unknown Item'}</div>
                    <div class="note-item-price">${formatCurrency(item.price || 0)}</div>
                </li>
            `).join('');
        } catch (error) {
            return '<li>Error loading items</li>';
        }
    }

    // Format timestamp (basic)
    function formatTimestamp(dateTimeString) {
        try {
            // Remove the Z suffix that's forcing UTC interpretation
            // The server already returns dates in the correct timezone (Africa/Cairo)
            const date = new Date(dateTimeString.replace(' ', 'T'));
            if (isNaN(date.getTime())) return 'Invalid Date';
            // Use browser's local time formatting
            return date.toLocaleString(undefined, {
                year: 'numeric', month: 'short', day: 'numeric',
                hour: 'numeric', minute: '2-digit'
            });
        } catch (e) {
            return dateTimeString; // Fallback
        }
    }

    // Basic API Call function
    async function apiCall(endpoint, method = 'GET', body = null) {
        const url = API_BASE_URL + endpoint;
        const options = {
            method: method,
            headers: {
                'Accept': 'application/json'
            },
        };
         if (method === 'POST' && body) {
             options.headers['Content-Type'] = 'application/json';
             options.body = JSON.stringify(body);
        }

        try {
            const response = await fetch(url, options);
            const responseText = await response.text();

            if (!response.ok) {
                let errorMsg = `HTTP error ${response.status} calling ${endpoint}`;
                try { const errorData = JSON.parse(responseText); errorMsg = errorData.message || errorMsg;}
                catch (e) { errorMsg += ` - Response: ${responseText.substring(0, 100)}`; }
                throw new Error(errorMsg);
            }

            if (!responseText.trim()) return { status: 'success', message: 'Empty response' };
            try {
                const data = JSON.parse(responseText);
                return data;
            } catch (e) {
                 throw new Error(`Failed to parse JSON from ${endpoint}: ${e.message}`);
             }
         } catch (error) {
             // Display error to user appropriately elsewhere
             return { status: 'error', message: error.message };
         }
     }

    // --- UI Update Function ---
    function updateBankUI(data, updateTransactions = true) {
         if (!data || data.status !== 'success') {
            currentBalanceEl.textContent = 'Error loading';
            totalEarnedEl.textContent = 'Error loading';
            if (updateTransactions) {
                loadingMessageEl.textContent = 'Failed to load transaction data.';
                emptyMessageEl.style.display = 'none';
                loadingMessageEl.style.display = 'block';
            }
            return;
         }

        // Store the old balance for animation
        const oldBalance = currentBalanceEl.dataset.balance;
        const newBalance = data.current_balance;
        
        // Update Summary Cards
        if (oldBalance !== newBalance) {
            // Apply animation class if balance changed
            if (oldBalance) {
                currentBalanceEl.classList.add('balance-changed');
                // Remove the class after the animation completes
                setTimeout(() => {
                    currentBalanceEl.classList.remove('balance-changed');
                }, 2000);
            }
            
            // Update the balance
            currentBalanceEl.textContent = formatCurrency(newBalance);
            currentBalanceEl.dataset.balance = newBalance;
            
            // Update class based on balance value
            currentBalanceEl.classList.remove('positive', 'negative');
            currentBalanceEl.classList.add(newBalance >= 0 ? 'positive' : 'negative');
            
            // Dispatch a custom event with the new balance
            const balanceUpdateEvent = new CustomEvent('bankBalanceUpdated', { detail: { newBalance: newBalance } });
            document.dispatchEvent(balanceUpdateEvent);
        }
        
        // Update total earned - this doesn't need animation since it usually changes less frequently
        if (data.total_earned_timers !== undefined) {
            totalEarnedEl.textContent = formatCurrency(data.total_earned_timers);
            totalEarnedEl.classList.add('loaded');
        } else {
            totalEarnedEl.textContent = formatCurrency(0); // Default to 0 if missing
        }
        
        // Add classes to show they're loaded
        currentBalanceEl.classList.add('loaded');

        // Only update transactions if requested (full refresh)
        if (updateTransactions) {
            // Update Transactions
            const transactions = data.transactions || [];
            transactionListEl.innerHTML = '';

            if (transactions.length > 0) {
                 loadingMessageEl.style.display = 'none';
                 emptyMessageEl.style.display = 'none';
                 transactionListEl.style.display = 'block';

                 transactions.forEach(tx => {
                     if (!transactionTemplate || !transactionTemplate.content) {
                         return;
                     }

                    const templateContent = transactionTemplate.content.cloneNode(true);
                    const item = templateContent.querySelector('.transaction-item');
                    
                    if (!item) {
                        return;
                    }
                    
                    const nameEl = item.querySelector('.transaction-timer-name');
                    const timeEl = item.querySelector('.transaction-time');
                    const durationEl = item.querySelector('.transaction-duration');
                    const earnedEl = item.querySelector('.transaction-earned');

                    // Add class based on type
                    item.classList.add(`transaction-${tx.type}`);

                    if (nameEl) nameEl.textContent = tx.details || (tx.type === 'earn' ? `Timer #${tx.related_id}`: `Item #${tx.related_id}`);
                    if (timeEl) timeEl.textContent = formatTimestamp(tx.timestamp);
                    if (durationEl) durationEl.textContent = formatLogDuration(tx.duration, tx.type);
                    if (earnedEl) earnedEl.textContent = formatLogCurrency(tx.amount, tx.type);
                    
                    // Add appropriate CSS classes
                    if (earnedEl) {
                        if (tx.type === 'earn') earnedEl.classList.add('positive-amount');
                        else earnedEl.classList.add('negative-amount');
                    }
                    
                    // For notes, add click listener to show details modal
                    if (tx.type === 'note' && tx.related_id) {
                        item.addEventListener('click', async () => {
                            const noteDetails = await fetchNoteDetails(tx.log_id);
                            if (noteDetails && noteDetails.status === 'success') {
                                showNoteDetailsModal(tx.log_id, noteDetails.note);
                            } else {
                                // Show some error indication
                                console.error('Failed to fetch note details');
                            }
                        });
                        item.classList.add('clickable');
                    }
                    
                    transactionListEl.appendChild(item);
                });
                
                // Update transaction count
                countShownEl.textContent = transactions.length;
                
                // Show limit notice if applicable
                if (data.transaction_limit_applied) {
                    limitNoteEl.style.display = 'block';
                    limitSpanEl.textContent = data.transaction_limit_applied;
                } else {
                    limitNoteEl.style.display = 'none';
                }
                
            } else {
                 loadingMessageEl.style.display = 'none';
                 emptyMessageEl.style.display = 'block';
                 transactionListEl.style.display = 'none';
                 countShownEl.textContent = '0';
                 limitNoteEl.style.display = 'none';
            }
        }
     }

    // --- Data Fetching ---
    async function fetchBankData(updateTransactions = true) {
        try {
            // Fetch all data (balance, total earned for timer8, and transactions for timer8)
            // from the Hub API, assuming it supports ?source=timer8
            const hubEndpoint = '/hub/api/get_balance.php?source=timer8';
            const hubDataResponse = await fetch(hubEndpoint);
            
            if (!hubDataResponse.ok) {
                let errorMsg = `HTTP error ${hubDataResponse.status} calling ${hubEndpoint}`;
                try {
                    const errorText = await hubDataResponse.text();
                    const errorData = JSON.parse(errorText);
                    errorMsg = errorData.message || errorMsg;
                } catch (e) {
                    // If parsing fails, use the original error
                }
                throw new Error(errorMsg);
            }

            const hubFullData = await hubDataResponse.json();

            if (hubFullData && hubFullData.status === 'success') {
                // Prepare data in the structure expected by updateBankUI
                const displayData = {
                    status: 'success',
                    current_balance: hubFullData.balance, // Balance for timer8 from Hub
                    total_earned_timers: hubFullData.total_earned, // Total earned for timer8 from Hub
                    transactions: hubFullData.transactions || [], // Transactions for timer8 from Hub
                    transaction_limit_applied: hubFullData.transaction_limit_applied || null
                };
                updateBankUI(displayData, updateTransactions); // updateTransactions flag might be less relevant now
                return displayData;
            } else {
                const errorMessage = hubFullData.message || 'Failed to fetch or parse Hub data for timer8 source.';
                console.error(errorMessage);
                updateBankUI({ status: 'error', message: errorMessage }, updateTransactions);
                return null;
            }
        } catch (error) {
            console.error('Failed to fetch bank data:', error);
            updateBankUI(null, updateTransactions);
            return null;
        }
    }

    // --- Initialize bank page and set up auto refresh ---
    // Do a full fetch initially
    fetchBankData(true);
    
    // Set up periodic balance updates (without refreshing transactions)
    setInterval(() => {
        fetchBankData(false);
    }, REFRESH_INTERVAL);

    // --- Event Listeners (if any) ---
    // None required for the basic bank page
});
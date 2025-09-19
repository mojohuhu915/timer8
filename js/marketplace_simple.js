document.addEventListener('DOMContentLoaded', () => {
    // --- Configuration ---
    const API_BASE_URL = 'api/';

    // --- State Variables ---
    let marketplaceItems = [];

    // --- DOM Elements ---
    const itemTemplate = document.getElementById('item-template');
    const loadingMessageEl = document.getElementById('items-loading');
    const emptyMessageEl = document.getElementById('items-empty');
    const currentBalanceSpan = document.getElementById('current-balance');
    const notificationContainer = document.getElementById('notification-container');
    const mainItemGrid = document.getElementById('main-item-grid');

    // Check if required elements exist
    if (!itemTemplate || !mainItemGrid) {
        console.error('Required DOM elements not found');
        return;
    }

    // --- Utility Functions ---
    function displayNotification(message, type = 'info', duration = 4000) {
        if (!notificationContainer) return;
        const notification = document.createElement('div');
        notification.className = `notification notification-${type} show`;
        notification.textContent = message;
        notificationContainer.appendChild(notification);
        setTimeout(() => {
            notification.remove();
        }, duration);
    }

    function formatMarketCurrency(amount) {
        const num = parseFloat(amount);
        return isNaN(num) ? '$--.--' : '$' + num.toFixed(2);
    }

    // --- API Call Function ---
    async function apiCall(endpoint, method = 'GET', body = null) {
        const url = endpoint;
        const options = {
            method: method,
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
        };
        if (method === 'POST' && body) {
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
        }
        try {
            const response = await fetch(url, options);
            if (!response.ok) {
                throw new Error(`HTTP error ${response.status}: ${response.statusText}`);
            }
            const data = await response.json();
            return data;
        } catch (error) {
            throw error;
        }
    }

    // --- Render Items ---
    function renderMarketplace(data) {
        if (!data || data.status !== 'success') {
            emptyMessageEl.textContent = `Error loading marketplace: ${data?.message || 'Unknown error'}`;
            emptyMessageEl.style.display = 'block';
            // Clear grid but keep it visible
            mainItemGrid.innerHTML = '';
            currentBalanceSpan.textContent = 'Error';
            return;
        }

        const items = data.items || [];
        marketplaceItems = items;

        // Clear grid
        mainItemGrid.innerHTML = '';

        // Update balance display
        currentBalanceSpan.textContent = parseFloat(data.current_balance).toFixed(2);

        if (items.length > 0) {
            emptyMessageEl.style.display = 'none';
            mainItemGrid.style.display = 'grid';

            items.forEach(itemData => {
                if (!itemTemplate?.content) return;

                const templateContent = itemTemplate.content.cloneNode(true);
                const card = templateContent.querySelector('.item-card');
                const imgContainer = card.querySelector('.item-image-container');
                const img = card.querySelector('.item-image');
                const nameEl = card.querySelector('.item-name');
                const priceEl = card.querySelector('.item-price');
                const buyButton = card.querySelector('.buy-button');

                card.dataset.itemId = itemData.id;
                if (img) {
                    img.src = itemData.image_url || 'https://via.placeholder.com/150/CCCCCC/FFFFFF?text=No+Image';
                    img.alt = itemData.name;
                }
                if (nameEl) nameEl.textContent = itemData.name;
                if (priceEl) priceEl.textContent = formatMarketCurrency(itemData.price);

                const canAffordItem = parseFloat(data.current_balance) >= parseFloat(itemData.price);
                if (buyButton) {
                    buyButton.disabled = !canAffordItem;
                    buyButton.dataset.itemId = itemData.id;
                    buyButton.title = canAffordItem ? `Add ${itemData.name} to Basket` : "Insufficient funds";
                }

                // Make image container clickable for direct purchase
                if (imgContainer) {
                    imgContainer.style.cursor = 'pointer';
                    imgContainer.dataset.itemId = itemData.id;
                    imgContainer.title = `Click to buy ${itemData.name} directly`;
                    imgContainer.addEventListener('click', async function(event) {
                        event.stopPropagation();
                        await handleDirectBuyClick(itemData, card, parseFloat(data.current_balance));
                    });
                }

                // Set up the add to note button
                const addToNoteButton = card.querySelector('.add-to-note-button');
                if (addToNoteButton) {
                    addToNoteButton.dataset.itemId = itemData.id;
                    addToNoteButton.title = `Add ${itemData.name} to note`;
                }

                // Add event listener for buy button
                if (buyButton) {
                    buyButton.addEventListener('click', function(event) {
                        event.stopPropagation();
                        const itemImage = card.querySelector('.item-image')?.src || '';
                        const addToBasketEvent = new CustomEvent('add-to-basket', {
                            detail: {
                                itemId: itemData.id,
                                name: itemData.name,
                                price: parseFloat(itemData.price),
                                image_url: itemImage
                            }
                        });
                        document.dispatchEvent(addToBasketEvent);
                    });
                }

                // Handle delete button for admin mode
                const deleteButton = card.querySelector('.delete-item-button');
                if (deleteButton) {
                    const isAdmin = document.body.classList.contains('admin-mode') ||
                                   window.location.search.includes('admin=1');
                    if (isAdmin) {
                        deleteButton.style.display = 'inline-flex';
                        deleteButton.dataset.itemId = itemData.id;
                        deleteButton.title = `Delete ${itemData.name}`;
                    }
                }

                mainItemGrid.appendChild(card);
            });

        } else {
            emptyMessageEl.style.display = 'block';
            // Clear grid but keep it visible
            mainItemGrid.innerHTML = '';
        }
    }

    // --- Function to update buy button states based on balance ---
    window.updateAffordability = function(currentBalance) {
        const allBuyButtons = mainItemGrid.querySelectorAll('.buy-button');
        allBuyButtons.forEach(button => {
            const card = button.closest('.item-card');
            if (!card) return;
            const priceEl = card.querySelector('.item-price');
            if (!priceEl) return;

            const price = parseFloat(priceEl.textContent.replace('$', ''));
            const canAfford = !isNaN(price) && currentBalance >= price;

            button.disabled = !canAfford;
            button.title = canAfford ? `Add ${card.querySelector('.item-name').textContent} to Basket` : "Insufficient funds";
        });
    }

    // --- Direct Buy Handling ---
    async function handleDirectBuyClick(itemData, itemCardElement, currentBalance) {
        const itemId = itemData.id;
        const itemName = itemData.name;
        const itemPrice = parseFloat(itemData.price);
        const itemImage = itemCardElement.querySelector('.item-image')?.src || '';

        const buyButtonForFeedback = itemCardElement.querySelector('.buy-button');

        if (itemPrice > currentBalance) {
            displayNotification(`Insufficient funds to buy ${itemName}.`, 'error');
            if (buyButtonForFeedback) {
                buyButtonForFeedback.disabled = true;
                buyButtonForFeedback.title = "Insufficient funds";
            }
            return;
        }

        if (buyButtonForFeedback) {
            buyButtonForFeedback.disabled = true;
        }
        itemCardElement.classList.add('processing-direct-buy');

        try {
            const USER_TOKEN_KEY = 'timer_app_user_token';
            let userToken = localStorage.getItem(USER_TOKEN_KEY);

            const purchaseData = {
                items: [{
                    id: parseInt(itemId),
                    name: itemName,
                    quantity: 1,
                    price: itemPrice,
                    image_url: itemImage
                }],
                total_amount: itemPrice,
                user_token: userToken
            };

            const result = await apiCall('/hub/api/process_purchase.php', 'POST', purchaseData);

            if (result && result.status === 'success') {
                displayNotification(result.message || `Successfully purchased ${itemName}!`, 'success');
                if (currentBalanceSpan && result.new_balance !== undefined) {
                    const newBalance = parseFloat(result.new_balance);
                    currentBalanceSpan.textContent = newBalance.toFixed(2);
                    if (window.updateAffordability) {
                        window.updateAffordability(newBalance);
                    }
                }
                document.dispatchEvent(new CustomEvent('purchases-updated'));
            } else {
                displayNotification(result.message || `Failed to purchase ${itemName}.`, 'error');
            }
        } catch (error) {
            displayNotification(`Purchase error: ${error.message}`, 'error');
        } finally {
            itemCardElement.classList.remove('processing-direct-buy');
            if (buyButtonForFeedback) {
                const updatedBalance = parseFloat(currentBalanceSpan.textContent);
                if (!isNaN(updatedBalance)) {
                    if (updatedBalance >= itemPrice) {
                        buyButtonForFeedback.disabled = false;
                        buyButtonForFeedback.title = `Add ${itemName} to Basket`;
                    } else {
                        buyButtonForFeedback.disabled = true;
                        buyButtonForFeedback.title = "Insufficient funds";
                    }
                }
            }
        }
    }

    // --- Fetch Marketplace Data ---
    async function fetchMarketplaceData() {
        // Don't show loading message - items will appear instantly
        emptyMessageEl.style.display = 'none';
        mainItemGrid.style.display = 'grid';

        try {
            // Start all API calls in parallel for maximum speed
            const cacheBuster = Date.now() + '_' + Math.random().toString(36).substr(2, 9);
            const itemsPromise = apiCall(API_BASE_URL + 'get_marketplace_data.php?_nocache=' + cacheBuster);
            const balancePromise = apiCall('/hub/api/get_balance.php');
            const hubPurchasesPromise = apiCall('/hub/api/get_hub_purchases.php?_nocache=' + cacheBuster + '&limit=50');

            // Load items immediately (fastest call)
            const itemsData = await itemsPromise;
            if (itemsData && itemsData.status === 'success') {
                // Render items immediately with local balance
                renderMarketplace({
                    status: 'success',
                    items: itemsData.items || [],
                    current_balance: itemsData.current_balance || 0
                });
            } else {
                throw new Error(itemsData?.message || 'Failed to load marketplace items.');
            }

            // Update balance and reorder items when other APIs respond (in background)
            try {
                const [balanceData, hubPurchasesData] = await Promise.all([balancePromise, hubPurchasesPromise]);

                let currentBalance = 0;
                if (balanceData && balanceData.status === 'success' && balanceData.balance !== undefined) {
                    currentBalance = parseFloat(balanceData.balance);
                } else {
                    // Use local balance as fallback
                    currentBalance = parseFloat(itemsData.current_balance || 0);
                }

                // Update balance display
                if (currentBalanceSpan) currentBalanceSpan.textContent = currentBalance.toFixed(2);

                // Reorder items if we have purchase data
                let orderedItems = itemsData.items || [];
                if (hubPurchasesData && hubPurchasesData.status === 'success' && hubPurchasesData.purchases) {
                    orderedItems = reorderItemsByLatestPurchases(itemsData.items || [], hubPurchasesData.purchases);

                    // Re-render with correct order and updated balance
                    renderMarketplace({
                        status: 'success',
                        items: orderedItems,
                        current_balance: currentBalance
                    });
                }

                // Update affordability globally after rendering
                if (window.updateAffordability) {
                    window.updateAffordability(currentBalance);
                }
            } catch (backgroundError) {
                console.error('Background API error:', backgroundError);
                // Items are already loaded, so this is not critical
            }
        } catch (error) {
            console.error('Error fetching marketplace data:', error);
            emptyMessageEl.textContent = `Error loading marketplace: ${error.message}`;
            emptyMessageEl.style.display = 'block';
            // Clear grid but keep it visible
            mainItemGrid.innerHTML = '';
            if (currentBalanceSpan) currentBalanceSpan.textContent = 'Error';
        }
    }

    // --- Reorder items based on Hub API purchase data ---
    function reorderItemsByLatestPurchases(items, purchases) {
        // Create a map of item_id to latest purchase time
        const latestPurchaseMap = new Map();

        purchases.forEach(purchase => {
            const itemId = parseInt(purchase.item_id);
            const purchaseTime = new Date(purchase.purchase_time).getTime();

            if (!latestPurchaseMap.has(itemId) || purchaseTime > latestPurchaseMap.get(itemId)) {
                latestPurchaseMap.set(itemId, purchaseTime);
            }
        });

        // Sort items: purchased items first (by latest purchase time), then unpurchased items
        return items.sort((a, b) => {
            const aId = parseInt(a.id);
            const bId = parseInt(b.id);
            const aLatest = latestPurchaseMap.get(aId) || 0;
            const bLatest = latestPurchaseMap.get(bId) || 0;

            // If both have purchases, sort by latest purchase time (descending)
            if (aLatest && bLatest) {
                return bLatest - aLatest;
            }

            // If only one has purchases, prioritize the purchased one
            if (aLatest && !bLatest) return -1;
            if (!aLatest && bLatest) return 1;

            // If neither has purchases, sort by item ID (descending)
            return bId - aId;
        });
    }

    // Add refresh button functionality
    const refreshMarketplaceButton = document.getElementById('refresh-marketplace');
    if (refreshMarketplaceButton) {
        refreshMarketplaceButton.addEventListener('click', () => {
            displayNotification('Refreshing marketplace...', 'info');
            fetchMarketplaceData();
        });
    }

    // Setup delegated event handlers for delete buttons
    if (mainItemGrid) {
        mainItemGrid.addEventListener('click', (event) => {
            if (event.target.classList.contains('delete-item-button')) {
                handleDeleteClick(event);
            }
        });
    }

    // Add admin mode toggle functionality
    const adminToggleBtn = document.getElementById('toggle-admin-mode');
    if (adminToggleBtn) {
        // Check URL for admin parameter
        const urlParams = new URLSearchParams(window.location.search);
        const adminParam = urlParams.get('admin');

        // Set initial state
        if (adminParam === '1') {
            document.body.classList.add('admin-mode');
            adminToggleBtn.classList.add('active');
        }

        // Add click handler
        adminToggleBtn.addEventListener('click', () => {
            document.body.classList.toggle('admin-mode');
            adminToggleBtn.classList.toggle('active');

            // Update URL
            const newUrl = document.body.classList.contains('admin-mode') ?
                updateQueryStringParameter(window.location.href, 'admin', '1') :
                removeQueryStringParameter(window.location.href, 'admin');

            // Update browser history without reloading
            window.history.replaceState({}, document.title, newUrl);

            // Show/hide delete buttons
            const deleteButtons = document.querySelectorAll('.delete-item-button');
            const isAdmin = document.body.classList.contains('admin-mode');

            deleteButtons.forEach(button => {
                button.style.display = isAdmin ? 'inline-flex' : 'none';
            });

            // Display notification
            displayNotification(
                isAdmin ? 'Admin mode activated. Delete buttons visible.' : 'Admin mode deactivated.',
                isAdmin ? 'info' : 'success'
            );
        });
    }

    // Listen for purchases-updated events to refresh marketplace
    document.addEventListener('purchases-updated', () => {
        fetchMarketplaceData(); // Refresh marketplace when purchases are made
    });

    // Listen for marketplace refresh events
    document.addEventListener('marketplace-refresh-needed', () => {
        fetchMarketplaceData(); // Refresh marketplace when items are deleted
    });

    // Initial fetch of marketplace data
    fetchMarketplaceData();
});

// Helper functions for URL manipulation
function updateQueryStringParameter(uri, key, value) {
    const re = new RegExp("([?&])" + key + "=.*?(&|$)", "i");
    const separator = uri.indexOf('?') !== -1 ? "&" : "?";

    if (uri.match(re)) {
        return uri.replace(re, '$1' + key + "=" + value + '$2');
    } else {
        return uri + separator + key + "=" + value;
    }
}

function removeQueryStringParameter(uri, key) {
    const re = new RegExp("([?&])" + key + "=.*?(&|$)", "i");

    if (uri.match(re)) {
        return uri.replace(re, function(str, p1, p2) {
            return p2 ? p1 : '';
        }).replace(/[?&]$/, '');
    }

    return uri;
}

// Handle delete button clicks
async function handleDeleteClick(event) {
    const button = event.target;
    const itemId = button.dataset.itemId;
    const card = button.closest('.item-card');
    const itemName = card?.querySelector('.item-name')?.textContent || 'this item';

    if (!itemId) {
        displayNotification('Error: Item ID not found', 'error');
        return;
    }

    // Confirm deletion
    if (!confirm(`Are you sure you want to delete "${itemName}"? This action cannot be undone.`)) {
        return;
    }

    try {
        button.disabled = true;
        button.textContent = '⏳';

        const response = await apiCall('delete_item.php', 'POST', {
            item_id: itemId
        });

        if (response && response.status === 'success') {
            displayNotification(response.message || `Successfully deleted ${itemName}`, 'success');

            // Remove the item card from the DOM
            if (card) {
                card.remove();
            }

            // Refresh marketplace data to ensure consistency
            setTimeout(() => {
                const refreshEvent = new CustomEvent('marketplace-refresh-needed');
                document.dispatchEvent(refreshEvent);
            }, 500);
        } else {
            throw new Error(response?.message || 'Failed to delete item');
        }
    } catch (error) {
        console.error('Delete error:', error);
        displayNotification(`Error deleting ${itemName}: ${error.message}`, 'error');

        // Reset button state
        button.disabled = false;
        button.textContent = '🗑️';
    }
}

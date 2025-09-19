document.addEventListener('DOMContentLoaded', () => {
    // --- Configuration ---
    const API_BASE_URL = 'api/';

    // --- State Variables ---
    let marketplaceItems = []; // To store fetched marketplace items

    // --- DOM Elements ---
    const itemGrid = document.getElementById('item-grid'); // Keep for backward compatibility
    const itemTemplate = document.getElementById('item-template');
    const loadingMessageEl = document.getElementById('items-loading');
    const emptyMessageEl = document.getElementById('items-empty');
    const currentBalanceSpan = document.getElementById('current-balance');
    const notificationContainer = document.getElementById('notification-container');
    const basketItemTemplate = document.getElementById('basket-item-template');

    // Price tier section elements
    const budgetSection = document.getElementById('budget-section');
    const midrangeSection = document.getElementById('midrange-section');
    const premiumSection = document.getElementById('premium-section');
    const budgetGrid = document.getElementById('budget-grid');
    const midrangeGrid = document.getElementById('midrange-grid');
    const premiumGrid = document.getElementById('premium-grid');

    // Check if required elements exist

    if (!itemTemplate || !budgetSection || !midrangeSection || !premiumSection) {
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
        const url = endpoint; // Allow full URLs for hub calls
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

            // Log response status for debugging

            if (!response.ok) {
                throw new Error(`HTTP error ${response.status}: ${response.statusText}`);
            }

            const data = await response.json();
            return data;
        } catch (error) {
            throw error;
        }
    }

    // --- Helper function to determine price tier ---
    function getPriceTier(price) {
        const numPrice = parseFloat(price);
        if (numPrice <= 10.00) return 'budget';
        if (numPrice <= 50.00) return 'midrange';
        return 'premium';
    }

    // --- Helper function to get grid container for price tier ---
    function getGridForTier(tier) {
        switch (tier) {
            case 'budget': return budgetGrid;
            case 'midrange': return midrangeGrid;
            case 'premium': return premiumGrid;
            default: return budgetGrid;
        }
    }

    // --- Render Items ---
    function renderMarketplace(data) {
        if (!data || data.status !== 'success') {
            emptyMessageEl.textContent = `Error loading marketplace: ${data?.message || 'Unknown error'}`;
            emptyMessageEl.style.display = 'block';
            // Clear grids but keep sections visible
            budgetGrid.innerHTML = '';
            midrangeGrid.innerHTML = '';
            premiumGrid.innerHTML = '';
            currentBalanceSpan.textContent = 'Error';
            return;
        }

        const items = data.items || [];
        marketplaceItems = items; // Store fetched items in the state variable

        // Clear all grids
        budgetGrid.innerHTML = '';
        midrangeGrid.innerHTML = '';
        premiumGrid.innerHTML = '';

        // Update balance display
        currentBalanceSpan.textContent = parseFloat(data.current_balance).toFixed(2);

        if (items.length > 0) {
            emptyMessageEl.style.display = 'none';

            // Group items by price tier
            const itemsByTier = {
                budget: [],
                midrange: [],
                premium: []
            };

            items.forEach(itemData => {
                const tier = getPriceTier(itemData.price);
                itemsByTier[tier].push(itemData);
            });

            // Render each tier section
            Object.keys(itemsByTier).forEach(tier => {
                const tierItems = itemsByTier[tier];
                const grid = getGridForTier(tier);
                const section = tier === 'budget' ? budgetSection :
                              tier === 'midrange' ? midrangeSection : premiumSection;

                if (tierItems.length > 0) {
                    section.style.display = 'block';

                    tierItems.forEach(itemData => {
                        if (!itemTemplate?.content) return;

                        const templateContent = itemTemplate.content.cloneNode(true);
                        const card = templateContent.querySelector('.item-card');
                        const imgContainer = card.querySelector('.item-image-container');
                        const img = card.querySelector('.item-image');
                        const nameEl = card.querySelector('.item-name');
                        const descEl = card.querySelector('.item-description');
                        const priceEl = card.querySelector('.item-price');
                        const buyButton = card.querySelector('.buy-button');

                        card.dataset.itemId = itemData.id;
                        if (img) {
                            img.src = itemData.image_url || 'https://via.placeholder.com/150/CCCCCC/FFFFFF?text=No+Image';
                            img.alt = itemData.name;
                        }
                        if (nameEl) nameEl.textContent = itemData.name;
                        if (descEl && descEl.textContent) descEl.textContent = itemData.description || 'No description available.';
                        if (priceEl) priceEl.textContent = formatMarketCurrency(itemData.price);

                        const canAffordItem = parseFloat(data.current_balance) >= parseFloat(itemData.price);
                        if (buyButton) {
                            buyButton.disabled = !canAffordItem;
                            buyButton.dataset.itemId = itemData.id;
                            buyButton.title = canAffordItem ? `Add ${itemData.name} to Basket` : "Insufficient funds";
                        }

                        if (imgContainer) {
                            imgContainer.style.cursor = 'pointer';
                            imgContainer.title = `Buy ${itemData.name} Now`;
                            imgContainer.addEventListener('click', async function(event) {
                                event.stopPropagation();
                                await handleDirectBuyClick(itemData, card, parseFloat(data.current_balance));
                            });
                        }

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

                        const addToNoteButton = card.querySelector('.add-to-note-button');
                        if (addToNoteButton) {
                            addToNoteButton.dataset.itemId = itemData.id;
                            addToNoteButton.title = `Add ${itemData.name} to note`;
                        }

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

                        grid.appendChild(card);
                    });
                } else {
                    section.style.display = 'none';
                }
            });

        } else {
            emptyMessageEl.style.display = 'block';
            // Clear grids but keep sections visible
            budgetGrid.innerHTML = '';
            midrangeGrid.innerHTML = '';
            premiumGrid.innerHTML = '';
        }
    }

    // --- Direct Buy Handling (formerly part of handlePurchaseClick) ---
    async function handleDirectBuyClick(itemData, itemCardElement, currentHubBalance) {
        const itemId = itemData.id;
        const itemName = itemData.name;
        const itemPrice = parseFloat(itemData.price);
        const itemImage = itemCardElement.querySelector('.item-image')?.src || '';

        const buyButtonForFeedback = itemCardElement.querySelector('.buy-button');

        if (itemPrice > currentHubBalance) {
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

    // --- Function to update buy button states based on balance ---
    window.updateAffordability = function(currentBalance) {
        // Get all buy buttons from all grids
        const allGrids = [budgetGrid, midrangeGrid, premiumGrid];
        allGrids.forEach(grid => {
            if (grid) {
                const buyButtons = grid.querySelectorAll('.buy-button');
                buyButtons.forEach(button => {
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
        });
    }

    // --- EDIT PRICE HANDLING ---
    async function handleEditClick(event) {
        const button = event.target;
        const card = button.closest('.item-card');
        const itemId = card?.dataset.itemId;
        if (!itemId) {
            return;
        }

        const itemName = card.querySelector('.item-name')?.textContent || `Item #${itemId}`;
        const priceEl = card.querySelector('.item-price');
        const currentPrice = priceEl ? parseFloat(priceEl.textContent.replace('$', '')) : 0;

        // Create a simple prompt for the new price
        const newPrice = prompt(`Enter new price for "${itemName}" (current: $${currentPrice.toFixed(2)}):`, currentPrice.toFixed(2));

        // Check if the user canceled or entered an invalid value
        if (newPrice === null) return; // User canceled

        const newPriceValue = parseFloat(newPrice);
        if (isNaN(newPriceValue) || newPriceValue < 0) {
            displayNotification('Please enter a valid price.', 'error');
            return;
        }

        button.disabled = true;
        button.textContent = '...';

        try {
            const result = await apiCall(API_BASE_URL + 'update_item_price.php', 'POST', {
                item_id: parseInt(itemId),
                new_price: newPriceValue
            });

            if (result && result.status === 'success') {
                displayNotification(result.message || 'Price updated successfully!', 'success');

                // Update the price in the UI
                if (priceEl) {
                    priceEl.textContent = formatMarketCurrency(newPriceValue);
                }

                // Re-evaluate affordability for this item
                const currentBalance = parseFloat(currentBalanceSpan.textContent);
                if (!isNaN(currentBalance)) {
                    const canAfford = currentBalance >= newPriceValue;
                    const buyButton = card.querySelector('.buy-button');
                    if (buyButton) {
                        buyButton.disabled = !canAfford;
                        buyButton.title = canAfford ? `Buy ${itemName}` : "Insufficient funds";
                    }
                }
            } else {
                displayNotification(result.message || 'Failed to update price.', 'error');
            }
        } catch (error) {
            displayNotification('Error updating price: ' + error.message, 'error');
        } finally {
            button.disabled = false;
            button.textContent = '✏️';
        }
    }

    // --- DELETE ITEM HANDLING ---
    async function handleDeleteClick(event) {
        const button = event.target;
        const card = button.closest('.item-card');
        const itemId = card?.dataset.itemId;
        if (!itemId) return;

        const itemName = card.querySelector('.item-name')?.textContent || `Item #${itemId}`;
        const itemPrice = card.querySelector('.item-price')?.textContent;

        // Show enhanced confirmation dialog
        if (typeof modal !== 'undefined' && modal.show) {
            modal.show({
                title: 'Confirm Deletion',
                customContent: `
                    <div class="confirm-delete-dialog">
                        <p>Are you sure you want to delete this item?</p>
                        <div class="delete-item-preview">
                            <strong>${itemName}</strong>
                            <span>${itemPrice}</span>
                        </div>
                        <p class="delete-warning">This action cannot be undone.</p>
                    </div>
                `,
                type: 'warning', // Use warning type for a delete action
                confirmText: 'Delete Item',
                cancelText: 'Cancel',
                onConfirm: async () => {
                    try {
                        button.disabled = true;

                        const result = await apiCall(API_BASE_URL + 'delete_item.php', 'POST', {
                            item_id: parseInt(itemId)
                        });

                        if (result && result.status === 'success') {
                            // Remove the card from the UI with animation
                            card.style.opacity = '0';
                            setTimeout(() => {
                                card.remove();
                                // Check if there are any items left in any grid
                                const totalItems = budgetGrid.children.length +
                                                 midrangeGrid.children.length +
                                                 premiumGrid.children.length;
                                if (totalItems === 0) {
                                    emptyMessageEl.style.display = 'block';
                                    budgetSection.style.display = 'none';
                                    midrangeSection.style.display = 'none';
                                    premiumSection.style.display = 'none';
                                }
                                // Hide section if it becomes empty
                                const parentGrid = card.closest('.item-grid-container');
                                if (parentGrid && parentGrid.children.length === 0) {
                                    const parentSection = parentGrid.closest('.price-tier-section');
                                    if (parentSection) {
                                        parentSection.style.display = 'none';
                                    }
                                }
                            }, 300);

                            displayNotification(result.message || 'Item deleted successfully!', 'success');
                        } else {
                            button.disabled = false;
                            displayNotification(result.message || 'Failed to delete item.', 'error');
                        }
                    } catch (error) {
                        button.disabled = false;
                        displayNotification('Error deleting item: ' + error.message, 'error');
                    }
                }
            });
        } else {
            // Fallback to basic confirmation
            if (confirm(`Are you sure you want to delete "${itemName}"? This cannot be undone.`)) {
                try {
                    const result = await apiCall(API_BASE_URL + 'delete_item.php', 'POST', {
                        item_id: parseInt(itemId)
                    });

                    if (result && result.status === 'success') {
                        card.remove();
                        displayNotification('Item deleted successfully!', 'success');

                        // Check if there are any items left in any grid
                        const totalItems = budgetGrid.children.length +
                                         midrangeGrid.children.length +
                                         premiumGrid.children.length;
                        if (totalItems === 0) {
                            emptyMessageEl.style.display = 'block';
                            budgetSection.style.display = 'none';
                            midrangeSection.style.display = 'none';
                            premiumSection.style.display = 'none';
                        }
                        // Hide section if it becomes empty
                        const parentGrid = card.closest('.item-grid-container');
                        if (parentGrid && parentGrid.children.length === 0) {
                            const parentSection = parentGrid.closest('.price-tier-section');
                            if (parentSection) {
                                parentSection.style.display = 'none';
                            }
                        }
                    } else {
                        displayNotification(result.message || 'Failed to delete item.', 'error');
                    }
                } catch (error) {
                    displayNotification('Error deleting item: ' + error.message, 'error');
                }
            }
        }
    }

    // --- Fetch Marketplace Data ---
    async function fetchMarketplaceData() {
        // Don't show loading message - items will appear instantly
        emptyMessageEl.style.display = 'none';
        // Show all sections immediately
        budgetSection.style.display = 'block';
        midrangeSection.style.display = 'block';
        premiumSection.style.display = 'block';

        try {
            // Start both API calls in parallel for maximum speed
            const itemsPromise = apiCall(API_BASE_URL + 'get_marketplace_data_ordered.php?_nocache=' + Date.now());
            const balancePromise = apiCall('/hub/api/get_balance.php');

            // Load items immediately (fastest call)
            const itemsData = await itemsPromise;
            if (itemsData && itemsData.status === 'success') {
                // Render items immediately with local balance from items API
                renderMarketplace({
                    status: 'success',
                    items: itemsData.items || [],
                    current_balance: itemsData.current_balance || 0
                });
            } else {
                throw new Error(itemsData?.message || 'Failed to load marketplace items.');
            }

            // Update balance when hub API responds (in background)
            try {
                const balanceData = await balancePromise;
                let currentBalance = 0;
                if (balanceData && balanceData.status === 'success' && balanceData.balance !== undefined) {
                    currentBalance = parseFloat(balanceData.balance);
                    // Update balance display and affordability
                    if (currentBalanceSpan) currentBalanceSpan.textContent = currentBalance.toFixed(2);
                    if (window.updateAffordability) {
                        window.updateAffordability(currentBalance);
                    }
                } else {
                    console.error('Failed to fetch balance from hub:', balanceData?.message || 'Unknown error');
                    // Keep using local balance from items API - no error notification needed
                }
            } catch (balanceError) {
                console.error('Hub balance API error:', balanceError);
                // Keep using local balance from items API - no error notification needed
            }

        } catch (error) {
            console.error('Error fetching marketplace data:', error);
            emptyMessageEl.textContent = `Error loading marketplace: ${error.message}`;
            emptyMessageEl.style.display = 'block';
            // Keep sections visible but clear their content
            budgetGrid.innerHTML = '';
            midrangeGrid.innerHTML = '';
            premiumGrid.innerHTML = '';
            if (currentBalanceSpan) currentBalanceSpan.textContent = 'Error';
        }
    }

    // Setup delegated event handlers for item buttons on all grids
    const allGrids = [budgetGrid, midrangeGrid, premiumGrid];
    allGrids.forEach(grid => {
        if (grid) {
            grid.addEventListener('click', (event) => {
                if (event.target.classList.contains('edit-button')) {
                    handleEditClick(event);
                } else if (event.target.classList.contains('delete-item-button')) {
                    handleDeleteClick(event);
                }
            });
        }
    });

    // Initial fetch of marketplace data
    fetchMarketplaceData();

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

// Expose updateAffordability globally (already exists, just confirming)
// window.updateAffordability = updateAffordability; // This line was already present and is now above
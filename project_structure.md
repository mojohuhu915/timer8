# Timer8 Project Structure Documentation

## Overview

Timer8 is a web-based timer application that allows users to track time spent on various activities. The application features a leveling system where timers accumulate experience (hours) and progress through levels, earning virtual currency at rates determined by their level. Users can spend this currency in a marketplace to purchase items.

## Directory Structure

### Root Directory

The root directory contains the main application files, including the primary UI components, core functionality scripts, and entry points.

- `index.php` - Main application entry point, displays the timers interface
- `script.js` - Core JavaScript for timer functionality
- `style.css` - Main styling for the application
- `timer_stats.php` - Displays statistics related to timers
- `marketplace.php` - Virtual marketplace where users can spend earned currency
- `search.php` - Timer search functionality
- `bank.php` - Bank functionality to view balance and transaction history
- `difficulty.php` - Interface for adjusting difficulty settings

### /api Directory

Contains server-side PHP scripts that handle data processing, database operations, and serve as endpoints for AJAX requests.

- `db.php` - Database connection configuration and utility functions
- `timer_action.php` - Handles timer operations (start, stop, reset)
- `get_data.php` - Retrieves timer and system data
- `get_bank_data.php` - Fetches bank balance and transaction information
- `purchase_item.php` - Processes marketplace purchases
- `add_marketplace_item.php` - Adds new items to the marketplace
- `add_timer.php` - Creates new timers
- `delete_item.php` - Removes items from the marketplace
- `pay_note.php` - Handles payment for "on-the-note" purchases
- `difficulty_handler.php` - Manages difficulty adjustment settings
- `search_timers.php` - API endpoint for searching timers

### /includes Directory

Contains reusable PHP components and utility functions.

- `header.php` - Common header HTML
- `header_nav.php` - Navigation menu included on all pages
- `level_functions.php` - Functions for calculating level progress and requirements

### /style Directory

Contains additional CSS files for specific components or pages.

- `pinned_timers.css` - Styling for pinned timer functionality
- `search.css` - Styling for search interface
- `notifications.css` - Styling for notification system

### /js Directory

Contains JavaScript modules organized by functionality.

- `timer_page.js` - Timer page-specific functionality
- `search.js` - Search functionality
- `bank.js` - Bank interface operations
- `notes.js` - "On-the-note" purchase system
- `purchases.js` - Purchase history and management
- `basket.js` - Shopping basket functionality
- `marketplace.js` - Marketplace interactions
- `modal.js` - Modal dialog functionality
- `common.js` - Shared utility functions

### /uploads Directory

Storage for user-uploaded content.

- `/market_images` - Images for marketplace items

### /memory-bank Directory

Project documentation files.

- `projectbrief.md` - Core project requirements and goals
- `productContext.md` - Product background and purpose
- `systemPatterns.md` - System architecture and design patterns
- `techContext.md` - Technical information and constraints
- `activeContext.md` - Current work focus and recent changes
- `progress.md` - Development status and remaining tasks

### Other Directories

- `/logs` - Application log files
- `/.vscode` - VS Code editor configuration
- `/.git` - Git repository data
- `/.roo`, `/.qodo` - Possibly IDE or deployment tool configurations

## Database Structure

The application uses a MySQL database with the following key tables:

### Tables

1. **timers**

   - Stores timer information including name, accumulated time, and level
   - Tracks running status and start time for active timers
   - Contains pinned status for prioritizing timers in UI

2. **levels**

   - Defines the leveling system with hours required for each level
   - Sets reward rates based on level
   - Provides rank names for different level ranges

3. **timer_logs**

   - Records individual timer sessions
   - Tracks earnings per session
   - Stores start/stop times

4. **user_progress**

   - Stores user's bank balance (though dynamically calculated in most cases)
   - Tracks other user progression metrics

5. **marketplace_items**

   - Inventory of purchasable items
   - Includes prices, descriptions, and image references

6. **purchase_logs**

   - Records of marketplace purchases
   - Tracks spending history

7. **on_the_note**

   - Records items purchased on credit
   - Tracks payment status

8. **settings**
   - System-wide configuration settings
   - Includes difficulty multiplier for level progression

## Application Workflow

### Timer Core Functionality

1. **Timer Creation**:

   - User creates a new timer via UI
   - `save_timer.php` processes the request
   - New timer is added to the database with default values

2. **Starting Timers**:

   - User clicks start on a timer in the UI
   - JavaScript sends an AJAX request to `api/timer_action.php` with action='start'
   - Server records start time and marks timer as running
   - UI updates to show running state with visual indicators

3. **Stopping Timers**:

   - User clicks stop on a running timer
   - AJAX request to `api/timer_action.php` with action='stop'
   - Server calculates elapsed time and earned amount based on level's reward rate
   - Timer's accumulated time is updated
   - Session is logged in timer_logs table
   - UI updates to show stopped state and new balance

4. **Level Progression**:
   - When a timer is stopped, total accumulated time is calculated
   - System checks if timer has reached hours threshold for next level
   - If threshold reached, timer's level is increased
   - UI notifies user of level up
   - Higher levels provide increased reward rates

### Bank and Currency System

1. **Bank Balance Calculation**:

   - Bank balance is now managed through the centralized Hub system
   - Balance is displayed in the UI header and fetched from the Hub API
   - The Bank button redirects to the Hub for comprehensive financial management

2. **Transaction History**:
   - Financial data is now centralized in the Hub system
   - Hub provides comprehensive transaction tracking across all systems

### Marketplace System

1. **Browsing Items**:

   - Users browse available items in marketplace.php
   - Item data is loaded via api/get_marketplace_data.php

2. **Purchasing Items**:

   - User selects items to purchase
   - Items can be purchased directly or added to basket
   - Purchase is processed via api/purchase_item.php
   - Bank balance is reduced by item price
   - Purchase is logged in purchase_logs table

3. **"On-the-Note" System**:
   - Alternative to direct purchase
   - Items are bought on credit via api/add_to_note.php
   - Debt is tracked in on_the_note table
   - Can be paid later via api/pay_note.php or api/pay_all_notes.php

### Search Functionality

1. **Searching Timers**:
   - User enters search terms in search.php
   - Results are fetched via api/search_timers.php
   - Results can be filtered and sorted

### Difficulty System

1. **Difficulty Adjustment**:
   - Admin can adjust system difficulty via difficulty.php
   - Changes are processed by api/difficulty_handler.php
   - Difficulty multiplier affects hours required for level advancement

## Security and Performance Considerations

1. **Database Security**:

   - PDO is used for database interactions
   - Prepared statements prevent SQL injection
   - Error handling avoids exposing sensitive information

2. **Performance Optimization**:
   - Client-side timer updates for responsive UI
   - Server polling optimized at 5-second intervals
   - UI rendering optimized for smooth operation

## Integration Points

1. **Timer System + Bank System**:

   - Timers generate income that goes to bank balance
   - Bank balance is displayed consistently across pages

2. **Bank System + Marketplace**:

   - Bank balance limits purchasing power in marketplace
   - Purchases reduce bank balance

3. **Levels + Timer Earnings**:
   - Timer level determines earning rate
   - Higher levels yield higher rewards

## File Interactions and Dependencies

1. **Core Dependencies**:

   - All pages depend on api/db.php for database connectivity
   - Most UI pages include includes/header_nav.php for navigation
   - JavaScript functionality leverages js/common.js for shared utilities

2. **API Integration**:

   - Front-end JavaScript communicates with back-end PHP via AJAX
   - API endpoints follow a consistent response format (JSON with status and data)

3. **Timer Update Cycle**:
   - Client-side polling fetches latest timer data from api/get_data.php
   - UI is updated to reflect current state
   - User actions trigger specific API calls to modify timer state

## Deployment and Setup

1. **Database Setup**:

   - Database schema created via setup_db.php
   - Level data populated from predefined array
   - Local development uses setup_local_db.php

2. **Development Workflow**:
   - Local development via Laragon environment
   - Changes deployed manually via SFTP
   - Debug tools available in several files (check_db.php, debug_bank.php)

## Conclusion

The Timer8 application is a comprehensive time tracking system with integrated virtual economy features. It follows a clear separation between front-end and back-end components, with the front-end handling UI rendering and immediate feedback while the back-end focuses on data persistence and business logic. The system's modular approach allows for extension through additional marketplace items, timer features, or progression mechanics.

# MedTracker - Medication Tracking System

## Overview

MedTracker is a comprehensive medication tracking system integrated into the Timer8 application. It allows users to manage their medications, track when they take them, and view detailed daily records with cost tracking.

## Features

### 1. Add New Medications

- **Medication Name**: Enter the name of your medication
- **Dosage Amount**: Specify the amount per dose (e.g., 500)
- **Dosage Unit**: Choose from mg, g, ml, mcg, IU, tablets, capsules
- **Price per Dose**: Optional cost tracking in USD
- **Half-life**: Optional half-life duration in hours
- **Description**: Optional notes about the medication

### 2. Take Medications

- **Multi-select Interface**: Click on medication buttons to select multiple medications
- **Batch Recording**: Take multiple medications at once with a single timestamp
- **Visual Feedback**: Selected medications are highlighted
- **Last Taken Tracking**: Shows when each medication was last taken

### 3. Smart Search

- **Comprehensive Search**: Search medications by name, ingredient, or dosage
- **Includes Hidden Medications**: Search automatically includes hidden medications for complete results
- **Real-time Filtering**: Instant results with no page reloads needed
- **Smart Visibility**: Hidden medications appear in search but are visually distinct
- **Clear Search**: Quick button to reset search filters

### 4. Daily Records Display

- **Chronological View**: Medications organized by day
- **Cost Tracking**: Daily totals and individual medication costs
- **Detailed History**: Time stamps for each medication taken
- **Pagination**: 10 days of records per page for easy navigation

### 5. Import from Meds2

- **Complete Data Migration**: Import ALL medications from the meds2 system, including those without prices
- **Price Synchronization**: Automatically sync pricing information when available
- **Duplicate Prevention**: Avoids creating duplicate medications
- **Comprehensive Import**: Includes medications with and without pricing data

## Database Structure

### Tables Created

1. **medtracker_medications**: Stores medication definitions
2. **medtracker_taken_logs**: Records when medications are taken
3. **medtracker_daily_summary**: Cached daily summaries for performance
4. **medtracker_price_history**: Tracks price changes over time

## API Endpoints

### GET Endpoints

- `get_medications`: Retrieve all medications with usage statistics
- `get_daily_records`: Get paginated daily medication records
- `get_medication_history`: Get history for a specific medication

### POST Endpoints

- `add_medication`: Add a new medication
- `take_medication`: Record taking a single medication
- `take_multiple_medications`: Record taking multiple medications
- `import_meds2_prices`: Import data from meds2 system

## Usage Instructions

### Adding Your First Medication

1. Navigate to the MedTracker page via the navigation menu (💊 MedTracker)
2. Fill out the "Add New Medication" form
3. Required fields: Medication Name and Dosage Amount
4. Optional: Add price, half-life, and description
5. Click "Add Medication"

### Recording Medication Intake

1. In the "Take Medications" section, click on medication buttons to select them
2. Selected medications will be highlighted in green
3. Click "Take Selected Medications" to record the current time
4. The system automatically records the timestamp and calculates costs

### Searching for Medications

1. Use the search box at the top of the medications section
2. Type medication name, ingredient, or dosage to filter results
3. **Hidden medications are automatically included** in search results
4. Hidden medications appear grayed out but are still selectable
5. Click the "×" button or clear the search box to return to normal view

### Viewing Your History

1. Scroll down to the "Daily Medication Records" section
2. View medications taken each day with timestamps and costs
3. Use pagination controls to navigate through different days
4. Each day shows total medications taken and total cost

### Importing from Meds2

1. Click "➕ Add New Medication" to open the medication modal
2. In the modal, scroll down to the "Import from Meds2" section
3. Click "📥 Import All Medications from Meds2" button
4. This will automatically import ALL medications from your meds2 database, including:
   - Medications with complete pricing information
   - Medications without prices (price will be set to null)
   - All medication names, dosages, and half-life data
5. Existing medications will be updated, new ones will be added
6. A success message will show the number of imported and updated medications

## Technical Details

### File Structure

```
timer8/
├── medtracker.php              # Main page
├── api/
│   ├── medtracker_api.php      # API endpoints
│   └── setup_medtracker_tables.php  # Database setup
├── css/
│   └── medtracker.css          # Styling
├── js/
│   └── medtracker.js           # Frontend functionality
└── test_medtracker.php         # Test script
```

### Dependencies

- Timer8 base system (styling, navigation, database connection)
- PHP 7.4+ with PDO MySQL extension
- Modern web browser with JavaScript enabled

### Database Requirements

- MySQL 5.7+ or MariaDB 10.2+
- Access to timer8 database (mcgkxyz_timer_app)
- Optional: Access to meds2 database for import functionality

## Troubleshooting

### Common Issues

1. **"Loading..." never disappears**

   - Check browser console for JavaScript errors
   - Verify API endpoints are accessible
   - Ensure database tables were created properly

2. **Import from Meds2 fails**

   - Verify meds2 database credentials in API file
   - Check that meds2 database is accessible
   - Ensure proper table structure in meds2

3. **Medications not saving**
   - Check required fields are filled
   - Verify database connection
   - Check for duplicate medication names

### Setup Verification

1. Run `setup_medtracker_tables.php` to create database tables
2. Run `test_medtracker.php` to add sample data and verify functionality
3. Check that navigation link appears in timer8 header

## Security Considerations

- All database queries use prepared statements to prevent SQL injection
- Input validation on both client and server side
- CORS headers configured for API endpoints
- No sensitive data exposed in client-side code

## Future Enhancements

Potential improvements that could be added:

- Medication reminders and notifications
- Interaction checking between medications
- Export functionality for medication history
- Mobile app integration
- Advanced analytics and reporting
- Integration with external pharmacy APIs

## Support

For issues or questions:

1. Check the browser console for error messages
2. Verify database connectivity
3. Ensure all required files are present
4. Test with sample data using the test script

<?php
/**
 * Migration Configuration File
 * 
 * Configure the migration settings for importing data from meds2 to MedTracker
 */

return [
    // Source database configuration (meds2 system)
    'source_database' => [
        'host' => 'localhost',
        'dbname' => 'mcgkxyz_meds2', // Change this to your meds2 database name
        'username' => 'mcgkxyz_masterpop',           // Change this to your database username
        'password' => 'aA0109587045',               // Change this to your database password
        'charset' => 'utf8mb4',
        'port' => 3306
    ],
    
    // Migration options
    'migration_options' => [
        'backup_enabled' => true,           // Create backups before migration
        'migrate_medications' => true,      // Import medication list
        'migrate_history' => true,          // Import intake history
        'migrate_prices' => true,           // Import price information
        'dry_run' => false,                 // Set to true to preview without making changes
        'batch_size' => 100,                // Process records in batches
        'continue_on_error' => true,        // Continue migration even if some records fail
        'verbose_logging' => true           // Show detailed progress information
    ],
    
    // Field mapping configuration
    'field_mapping' => [
        // Map meds2 fields to MedTracker fields
        'medication_fields' => [
            'name' => 'name',                           // Direct mapping
            'default_half_life' => 'half_life_hours',   // Direct mapping
            'status' => 'is_visible',                   // Requires conversion (open=1, lock=0)
            'price' => 'total_price_egp',               // From med_prices table
            'doses_per_package' => 'total_units_in_package'
        ],
        
        // History fields mapping
        'history_fields' => [
            'medname' => 'medication_id',               // Requires lookup
            'dose_date' => 'taken_at',                  // Requires date parsing
            'details' => 'notes'                       // Direct mapping
        ]
    ],
    
    // Data validation rules
    'validation_rules' => [
        'medication_name_required' => true,
        'dosage_amount_min' => 0.01,
        'dosage_amount_max' => 10000,
        'half_life_min' => 0.1,
        'half_life_max' => 168, // 7 days in hours
        'price_min' => 0,
        'price_max' => 10000
    ],
    
    // Status conversion mapping
    'status_conversion' => [
        'open' => 1,        // Visible
        'lock' => 0,        // Hidden
        'locked' => 0,      // Hidden (alternative spelling)
        'closed' => 0,      // Hidden
        'active' => 1,      // Visible
        'inactive' => 0     // Hidden
    ],
    
    // Default values for missing data
    'default_values' => [
        'dosage_amount' => 1.0,
        'dosage_unit' => 'mg',
        'is_visible' => 1,
        'ingredient' => null,
        'description' => null
    ],
    
    // Date format patterns for parsing meds2 dates
    'date_formats' => [
        'Y-m-d H:i:s',      // 2024-01-15 14:30:00
        'Y-m-d',            // 2024-01-15
        'd M, Y',           // 15 Jan, 2024
        'd/m/Y H:i:s',      // 15/01/2024 14:30:00
        'd/m/Y',            // 15/01/2024
        'm/d/Y H:i:s',      // 01/15/2024 14:30:00
        'm/d/Y',            // 01/15/2024
        'j M Y',            // 15 Jan 2024
        'M j, Y',           // Jan 15, 2024
        'Y/m/d H:i:s',      // 2024/01/15 14:30:00
        'Y/m/d'             // 2024/01/15
    ],
    
    // Dosage extraction patterns
    'dosage_patterns' => [
        '/(\d+(?:\.\d+)?)\s*(mg|g|mcg|ml|iu|units?)\b/i',
        '/(\d+(?:\.\d+)?)\s*(milligrams?|grams?|micrograms?|milliliters?)\b/i',
        '/(\d+(?:\.\d+)?)\s*(international\s+units?)\b/i'
    ],
    
    // Unit standardization
    'unit_standardization' => [
        'milligram' => 'mg',
        'milligrams' => 'mg',
        'gram' => 'g',
        'grams' => 'g',
        'microgram' => 'mcg',
        'micrograms' => 'mcg',
        'milliliter' => 'ml',
        'milliliters' => 'ml',
        'international unit' => 'IU',
        'international units' => 'IU',
        'unit' => 'units',
        'iu' => 'IU'
    ],
    
    // Error handling configuration
    'error_handling' => [
        'log_errors' => true,
        'log_file' => 'migration_errors.log',
        'email_on_completion' => false,
        'email_address' => '',
        'max_errors_before_abort' => 50
    ],
    
    // Performance settings
    'performance' => [
        'memory_limit' => '1G',
        'execution_time_limit' => 1800, // 30 minutes
        'progress_update_frequency' => 10 // Update progress every N records
    ],
    
    // Backup settings
    'backup_settings' => [
        'backup_prefix' => 'migration_backup_',
        'backup_timestamp_format' => 'Y_m_d_H_i_s',
        'keep_backups' => true,
        'backup_location' => 'backups/'
    ]
];
?>

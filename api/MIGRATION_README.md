# MedTracker Migration Guide

This guide will help you migrate your medication data from the meds2 system to the current MedTracker system.

## 📋 Overview

The migration process includes:
- **Medications**: Import all medications from `medlist` table with proper visibility conversion
- **Historical Data**: Import intake history from `medtrack` table
- **Price Information**: Import pricing data from `med_prices` table
- **Visibility Conversion**: Convert meds2 "lock/unlock" status to MedTracker "hidden/visible" system

## 🚀 Quick Start

### 1. Pre-Migration Setup

1. **Configure Database Connection**
   - Edit `migration_config.php`
   - Update the `source_database` section with your meds2 database credentials:
   ```php
   'source_database' => [
       'host' => 'localhost',
       'dbname' => 'your_meds2_database_name',
       'username' => 'your_username',
       'password' => 'your_password'
   ]
   ```

2. **Check System Status**
   - Visit: `http://yoursite.com/timer8/api/check_migration_status.php`
   - Verify both databases are accessible
   - Review current system statistics

### 2. Run Migration

**Option A: Complete Migration (Recommended)**
```
http://yoursite.com/timer8/api/run_complete_migration.php
```

**Option B: Step-by-Step Migration**
1. Medications only: `http://yoursite.com/timer8/api/migrate_from_meds2.php`
2. History only: `http://yoursite.com/timer8/api/migrate_history_from_meds2.php`

### 3. Post-Migration Verification

1. **Check Results**
   - Visit: `http://yoursite.com/timer8/api/check_migration_status.php`
   - Verify data integrity and statistics

2. **Test Functionality**
   - Visit: `http://yoursite.com/timer8/medtracker.php`
   - Test visibility toggle (show/hide medications)
   - Verify price calculations work correctly
   - Test adding new medications and recording intake

## 📊 Migration Details

### Field Mapping

| meds2 Field | MedTracker Field | Conversion |
|-------------|------------------|------------|
| `name` | `name` | Direct copy |
| `default_half_life` | `half_life_hours` | Direct copy |
| `status` | `is_visible` | `open`→1, `lock`→0 |
| `price_egp` | `total_price_egp` | From med_prices table |
| `doses_per_package` | `total_units_in_package` | From med_prices table |

### Visibility Conversion

The migration automatically converts meds2 status values:
- **`open`** → **Visible** (is_visible = 1)
- **`lock`** → **Hidden** (is_visible = 0)
- **`locked`** → **Hidden** (is_visible = 0)
- **`closed`** → **Hidden** (is_visible = 0)

### Dosage Extraction

The migration attempts to extract dosage information from medication names:
- "Aspirin 500mg" → dosage_amount: 500, dosage_unit: mg
- "Vitamin D 1000 IU" → dosage_amount: 1000, dosage_unit: IU
- Falls back to 1mg if no dosage found

## ⚙️ Configuration Options

Edit `migration_config.php` to customize:

```php
'migration_options' => [
    'backup_enabled' => true,        // Create backups before migration
    'migrate_medications' => true,   // Import medication list
    'migrate_history' => true,       // Import intake history
    'dry_run' => false,             // Preview without making changes
    'continue_on_error' => true,    // Continue if some records fail
]
```

## 🛡️ Safety Features

### Automatic Backups
- Creates timestamped backup tables before migration
- Backup format: `medtracker_medications_backup_YYYY_MM_DD_HH_MM_SS`
- Backups include all existing data

### Duplicate Prevention
- Checks for existing medications by name
- Skips duplicates automatically
- Reports skipped items in migration log

### Data Validation
- Validates required fields (name, dosage_amount)
- Checks data ranges (dosage > 0, reasonable half-life values)
- Reports validation errors without stopping migration

## 📈 Expected Results

After successful migration, you should see:

1. **Medications Tab**
   - All meds2 medications imported
   - Locked medications appear as "hidden"
   - Visibility toggle buttons work correctly

2. **Intake History**
   - Historical intake records preserved
   - Dates properly converted
   - Linked to correct medications

3. **Price Information**
   - EGP prices imported where available
   - Price-per-dose calculations work
   - Exchange rate conversions function

## 🔧 Troubleshooting

### Common Issues

**Database Connection Failed**
- Check credentials in `migration_config.php`
- Verify database names are correct
- Ensure both databases are accessible

**No Medications Found**
- Verify meds2 database name is correct
- Check if `medlist` table exists
- Confirm table has data: `SELECT COUNT(*) FROM medlist`

**Migration Stops with Errors**
- Check error messages in migration output
- Set `continue_on_error` to `true` in config
- Review data validation rules

**Visibility Not Working**
- Verify `is_visible` column was added to medtracker_medications
- Run: `http://yoursite.com/timer8/api/update_medtracker_schema.php`
- Check JavaScript console for errors

### Performance Issues

**Large Dataset Migration**
- Increase `memory_limit` in config
- Increase `execution_time_limit`
- Consider migrating in smaller batches

**Slow Queries After Migration**
- Run: `ANALYZE TABLE medtracker_medications, medtracker_taken_logs`
- Check database indexes are present
- Consider optimizing queries

## 📞 Support

If you encounter issues:

1. **Check Status**: Run `check_migration_status.php`
2. **Review Logs**: Check migration output for error messages
3. **Validate Data**: Verify source data in meds2 database
4. **Test Incrementally**: Try migrating small batches first

## 🧹 Cleanup

After successful migration and testing:

1. **Remove Backup Tables** (optional)
   ```sql
   DROP TABLE medtracker_medications_backup_YYYY_MM_DD_HH_MM_SS;
   DROP TABLE medtracker_taken_logs_backup_YYYY_MM_DD_HH_MM_SS;
   ```

2. **Archive Migration Scripts** (optional)
   - Move migration files to archive folder
   - Keep configuration for future reference

## ✅ Migration Checklist

- [ ] Configure database credentials
- [ ] Run pre-migration status check
- [ ] Backup current data (automatic)
- [ ] Run medication migration
- [ ] Run history migration
- [ ] Verify data integrity
- [ ] Test visibility functionality
- [ ] Test price calculations
- [ ] Test new medication entry
- [ ] Test intake recording
- [ ] Clean up backup tables (optional)

---

**🎉 Congratulations!** Your meds2 data has been successfully migrated to MedTracker with full visibility control and price calculation functionality.

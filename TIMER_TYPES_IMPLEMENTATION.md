# Timer Types Implementation

This document outlines the implementation of earning vs consuming timer types in the Timer8 system.

## Overview

The Timer8 system now supports two types of timers:

1. **Earning Timers** (💰): Add money to your balance (default behavior)
2. **Consuming Timers** (🔥): Deduct money from your balance (2x multiplier)

## Database Changes

### New Columns Added to `timers` Table

```sql
ALTER TABLE timers ADD COLUMN timer_type ENUM('earning','consuming') NOT NULL DEFAULT 'earning' AFTER categories;
ALTER TABLE timers ADD COLUMN multiplier DECIMAL(4,2) NOT NULL DEFAULT '1.00' AFTER timer_type;
```

### Migration Script

- **File**: `api/add_timer_type_columns.php`
- **Purpose**: Safely adds the new columns to existing installations
- **Usage**: Run once to migrate existing database

## Backend Changes

### 1. Timer Creation (`api/add_timer.php`)

- **New Parameters**: 
  - `timer_type`: 'earning' or 'consuming'
  - Automatically sets `multiplier` based on type (1.00 for earning, 2.00 for consuming)

- **Example Request**:
```json
{
    "name": "Social Media",
    "timer_type": "consuming"
}
```

### 2. Timer Data Retrieval (`api/get_data.php`)

- **Updated Query**: Now includes `timer_type` and `multiplier` fields
- **Response**: All timer objects now include type and multiplier information

### 3. Timer Actions (`api/timer_action.php`)

#### Reward Calculation Changes:
```php
// Old calculation
$rewardEarned = ($elapsedSeconds / 3600.0) * $rewardRate;

// New calculation
$baseRewardRate = $levels_config_map[$currentLevel]['reward_rate_per_hour'];
$timerMultiplier = $timer['multiplier'];
$rewardRate = $baseRewardRate * $timerMultiplier;
$rewardEarned = ($elapsedSeconds / 3600.0) * $rewardRate;

// For consuming timers, make negative
if ($timerType === 'consuming') {
    $rewardEarned = -abs($rewardEarned);
}
```

#### Hub Integration:
- **Earning Timers**: Use `recordIncome()` method
- **Consuming Timers**: Use `recordExpense()` method

### 4. Timer Settings (`api/update_timer_settings.php`)

- **New Endpoint**: Allows changing timer type after creation
- **Parameters**: `timer_id`, `timer_type`
- **Functionality**: Updates type and automatically adjusts multiplier

## Frontend Changes

### 1. Timer Creation Modal

- **Enhanced UI**: Radio button selection for timer type
- **Visual Feedback**: Dynamic description updates based on selection
- **Type Indicators**: Clear labeling with emojis and colors

### 2. Timer Display

#### Visual Distinctions:
- **Earning Timers**: 
  - Green border and background gradient
  - 💰 emoji indicator
  - Green reward rate display (+$0.10/hr)
  
- **Consuming Timers**:
  - Red border and background gradient  
  - 🔥 emoji indicator
  - Red reward rate display (-$0.20/hr)

#### Running State Animations:
- **Earning Timers**: Green glow and pulse
- **Consuming Timers**: Red glow and pulse

### 3. Earnings Calculations

Updated JavaScript functions to handle multipliers and negative earnings:

```javascript
// Apply multiplier to base rate
const baseRewardRate = levelsConfig[timerData.current_level].reward_rate_per_hour;
const multiplier = parseFloat(timerData.multiplier) || 1.0;
const rewardRate = baseRewardRate * multiplier;
let earnings = (elapsedSeconds / 3600.0) * rewardRate;

// For consuming timers, make negative
if (timerData.timer_type === 'consuming') {
    earnings = -Math.abs(earnings);
}
```

## CSS Styling

### Timer Type Classes

```css
.timer-item.consuming-timer {
    border-left: 4px solid #F44336;
    background: linear-gradient(135deg, rgba(244, 67, 54, 0.05), rgba(244, 67, 54, 0.1));
}

.timer-item.earning-timer {
    border-left: 4px solid #4CAF50;
    background: linear-gradient(135deg, rgba(76, 175, 80, 0.05), rgba(76, 175, 80, 0.1));
}
```

### Type Indicators

```css
.timer-item.consuming-timer::before {
    content: "🔥";
    position: absolute;
    top: 10px;
    right: 10px;
}

.timer-item.earning-timer::before {
    content: "💰";
    position: absolute;
    top: 10px;
    right: 10px;
}
```

## Usage Examples

### Creating an Earning Timer
```javascript
const response = await apiCall('add_timer.php', 'POST', {
    name: 'Coding Project',
    timer_type: 'earning'
});
// Creates timer with 1.00x multiplier, adds money to balance
```

### Creating a Consuming Timer
```javascript
const response = await apiCall('add_timer.php', 'POST', {
    name: 'Social Media',
    timer_type: 'consuming'
});
// Creates timer with 2.00x multiplier, deducts money from balance
```

### Changing Timer Type
```javascript
const response = await apiCall('update_timer_settings.php', 'POST', {
    timer_id: 123,
    timer_type: 'consuming'
});
// Changes existing timer to consuming type
```

## Testing

### Test Page
- **File**: `test_timer_types.html`
- **Purpose**: Visual demonstration of timer types
- **Features**: 
  - Sample earning and consuming timers
  - Interactive timer creation modal
  - Toggle running states
  - Visual styling demonstration

### Key Test Scenarios

1. **Timer Creation**: Verify both types can be created with correct multipliers
2. **Visual Distinction**: Confirm different styling for each type
3. **Earnings Calculation**: Test positive/negative earnings
4. **Hub Integration**: Verify income vs expense recording
5. **Type Switching**: Test changing timer types

## Migration Notes

### For Existing Installations

1. **Run Migration**: Execute `api/add_timer_type_columns.php`
2. **Default Behavior**: All existing timers become 'earning' type with 1.00x multiplier
3. **No Breaking Changes**: Existing functionality remains unchanged
4. **Gradual Adoption**: Users can create consuming timers as needed

### Backward Compatibility

- All existing API endpoints continue to work
- Default timer type is 'earning' (preserves current behavior)
- Frontend gracefully handles missing timer_type/multiplier fields

## Future Enhancements

### Potential Features

1. **Custom Multipliers**: Allow users to set custom multiplier values
2. **Timer Type Categories**: Group timers by type in the interface
3. **Balance Warnings**: Alert when consuming timers would create negative balance
4. **Type-Based Statistics**: Separate analytics for earning vs consuming time
5. **Bulk Type Changes**: Change multiple timer types at once

### Configuration Options

1. **Default Multipliers**: Make multiplier values configurable
2. **Type Restrictions**: Option to disable consuming timers
3. **Visual Themes**: Customizable colors for timer types
4. **Notification Settings**: Different alerts for different timer types

## Summary

The timer types implementation provides a comprehensive solution for tracking both productive (earning) and counterproductive (consuming) activities. The system maintains backward compatibility while adding powerful new functionality with clear visual distinctions and proper financial tracking integration.

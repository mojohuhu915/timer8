# Timer8 Leveling Mechanism and Reward System

## Overview

Timer8 features a comprehensive leveling system that rewards users for accumulated time tracked in their timers. As timers accumulate hours, they increase in level, which in turn increases the rate at which they earn virtual currency.

## Leveling Mechanism

### Basic Principles

1. **Accumulated Time**: Timers track accumulated time in seconds, which is converted to hours for level calculations.
2. **Level Requirements**: Each level has a specific number of hours required to achieve it.
3. **Automatic Progression**: Levels are automatically calculated and updated when timers are stopped.
4. **Difficulty Multiplier**: A system-wide setting that can adjust how quickly timers level up.

### Level Structure

The system has 100 levels divided into 8 ranks:

| Level Range | Rank         | Reward Range ($/hr) |
|-------------|--------------|---------------------|
| 1-10        | Novice       | $0.10 - $0.19       |
| 11-20       | Apprentice   | $0.25 - $0.43       |
| 21-30       | Intermediate | $0.50 - $0.77       |
| 31-40       | Advanced     | $0.85 - $1.21       |
| 41-50       | Specialist   | $1.30 - $1.75       |
| 51-60       | Expert       | $1.85 - $2.39       |
| 61-70       | Elite        | $2.50 - $3.22       |
| 71-80       | Master       | $3.40 - $4.30       |
| 81-90       | Grandmaster  | $4.50 - $5.85       |
| 91-100      | Legendary    | $6.10 - $8.00       |

### Level Calculation

The system determines the appropriate level using the `getLevelForHours()` function in `includes/level_functions.php`:

```php
function getLevelForHours($totalHours, $levels_config_map, $difficulty_multiplier) {
    $achieved_level = 1; // Default to level 1

    // Loop through each level definition
    foreach ($levels_config_map as $level_num => $level_def) {
        // Get required hours with difficulty adjustment (except level 1)
        $base_hours_req = (float)$level_def['hours_required'];
        $effective_hours_required = ($level_num == 1) ? 0.0 : 
                                   round($base_hours_req * (float)$difficulty_multiplier, 6);
        
        // If timer has sufficient hours, it achieves this level
        if ($totalHours >= $effective_hours_required) {
            $achieved_level = max($achieved_level, (int)$level_num);
        } else {
            // Stop checking once a requirement isn't met (levels are in order)
            break;
        }
    }
    
    return $achieved_level;
}
```

## Reward System ($ Per Level)

### How Rewards Work

1. **Reward Rate**: Each level has a specific `reward_rate_per_hour` that determines how much virtual currency is earned per hour of timer running.
2. **Real-time Calculation**: When a timer is running, earnings accumulate in real-time at the rate specified by the timer's current level.
3. **Session Earnings**: When a timer is stopped, earned amount is calculated using: `($elapsedSeconds / 3600.0) * $rewardRate`
4. **Bank Balance**: Earned amounts are added to the user's bank balance when timers are stopped.

### Example Reward Rates

Level progression is designed with increasing rewards:

| Level | Hours Required | Rank       | Reward Rate ($/hr) |
|-------|----------------|------------|-------------------|
| 1     | 0              | Novice     | $0.10            |
| 10    | 50             | Novice     | $0.19            |
| 20    | 200            | Apprentice | $0.43            |
| 30    | 450            | Intermediate | $0.77          |
| 50    | 1000           | Specialist | $1.75            |
| 75    | 1750           | Master     | $3.80            |
| 100   | 2600           | Ultimate   | $8.00            |

## Difficulty Multiplier

The difficulty multiplier affects how quickly timers level up:

1. **What It Does**: Multiplies the base hours required for each level, making levels easier or harder to achieve.
2. **Default Value**: The default multiplier is 1.0 (standard progression).
3. **Range**: The system supports multipliers from very easy (0.00012) to harder (1.5).
4. **Effect**:
   - Lower values (e.g., 0.00012) make leveling extremely easy, requiring only a tiny fraction of normal hours.
   - Higher values (e.g., 1.5) make leveling more challenging, requiring 50% more time than standard.

### Available Difficulty Settings

```
'0.00012', '0.00028', '0.001', '0.005', '0.01', '0.03', '0.05',
'0.10', '0.25', '0.50', '0.75', '1.0', '1.25', '1.5'
```

## Level-Up Process

When a timer accumulates enough hours to qualify for a new level:

1. The system updates the timer's `current_level` attribute.
2. A level-up notification is displayed to the user.
3. The reward rate is instantly updated to the new level's rate.
4. The level-up is logged in the `timer_logs` table.

## Technical Implementation

- Level definitions are stored in the `levels` table in the database.
- Each timer's current level is stored in the `current_level` field in the `timers` table.
- The difficulty multiplier is stored in the `settings` table with the key `difficulty_multiplier`.
- Level calculations occur when timers are stopped or during automatic system cycles.

## Earning Calculation Example

For a timer at Level 10 (reward rate $0.19/hour) that runs for 30 minutes:

```
earnedAmount = (1800 seconds / 3600 seconds/hour) * $0.19/hour
earnedAmount = 0.5 hours * $0.19/hour
earnedAmount = $0.095
```

This amount would be added to the user's bank balance when the timer is stopped.
<?php
// Simple script to set up just the levels table if it's missing
echo "Setting up levels table...\n\n";

try {
    // Include the database connection
    require_once 'api/db.php';
    echo "✅ Database connection successful!\n";
    
    // Check if levels table exists
    $tableCheck = $pdo->query("SHOW TABLES LIKE 'levels'");
    if ($tableCheck->rowCount() == 0) {
        echo "📝 Creating levels table...\n";
        
        // Create levels table
        $createTable = "
        CREATE TABLE levels (
            level INT UNSIGNED PRIMARY KEY,
            hours_required DECIMAL(10, 4) NOT NULL DEFAULT 0.0000,
            rank_name VARCHAR(50) NOT NULL,
            reward_rate_per_hour DECIMAL(10, 4) DEFAULT 0.0000 NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";
        $pdo->exec($createTable);
        echo "✅ Levels table created!\n";
    } else {
        echo "✅ Levels table already exists!\n";
    }
    
    // Check if table has data
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM levels");
    $row = $stmt->fetch();
    $rowCount = $row['count'];
    
    if ($rowCount == 0) {
        echo "📝 Populating levels table with basic data...\n";
        
        $insertStmt = $pdo->prepare("INSERT INTO levels (level, hours_required, rank_name, reward_rate_per_hour) VALUES (?, ?, ?, ?)");
        
        $basicLevels = [
            [1, 0, 'Novice', 0.10],
            [2, 5, 'Novice', 0.11],
            [3, 10, 'Novice', 0.12],
            [4, 15, 'Novice', 0.13],
            [5, 20, 'Novice', 0.14],
            [6, 26, 'Novice', 0.15],
            [7, 32, 'Novice', 0.16],
            [8, 38, 'Novice', 0.17],
            [9, 44, 'Novice', 0.18],
            [10, 50, 'Novice', 0.19],
            [11, 60, 'Apprentice', 0.25],
            [12, 70, 'Apprentice', 0.27],
            [13, 80, 'Apprentice', 0.29],
            [14, 90, 'Apprentice', 0.31],
            [15, 100, 'Apprentice', 0.33],
            [16, 120, 'Apprentice', 0.35],
            [17, 140, 'Apprentice', 0.37],
            [18, 160, 'Apprentice', 0.39],
            [19, 180, 'Apprentice', 0.41],
            [20, 200, 'Apprentice', 0.43]
        ];
        
        foreach ($basicLevels as $level) {
            $insertStmt->execute($level);
        }
        
        echo "✅ Inserted " . count($basicLevels) . " levels!\n";
    } else {
        echo "✅ Levels table already has {$rowCount} rows!\n";
    }
    
    // Test a sample query
    echo "\n📊 Sample level data:\n";
    $stmt = $pdo->query("SELECT level, hours_required, rank_name, reward_rate_per_hour FROM levels ORDER BY level ASC LIMIT 5");
    $levels = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($levels as $level) {
        echo "Level {$level['level']}: {$level['rank_name']} - {$level['hours_required']}h required - \${$level['reward_rate_per_hour']}/hr\n";
    }
    
    echo "\n🎉 Setup completed successfully!\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Full error details: " . $e->getFile() . " on line " . $e->getLine() . "\n";
}
?>

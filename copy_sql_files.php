<?php
// Copy SQL files to timer8 directory for import
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h2>SQL Files Copy Script</h2>";
echo "<pre>";

$source_dir = '../';
$target_dir = './';

$files_to_copy = [
    'mcgkxyz_timer_app.sql',
    'mcgkxyz_hub.sql'
];

echo "Copying SQL files from $source_dir to $target_dir...\n";
echo "----------------------------------------\n";

foreach ($files_to_copy as $file) {
    $source_path = $source_dir . $file;
    $target_path = $target_dir . $file;
    
    echo "Copying $file...\n";
    
    if (!file_exists($source_path)) {
        echo "✗ Source file not found: $source_path\n";
        continue;
    }
    
    if (copy($source_path, $target_path)) {
        $size = filesize($target_path);
        echo "✓ Copied successfully (" . number_format($size) . " bytes)\n";
    } else {
        echo "✗ Failed to copy $file\n";
    }
    
    echo "\n";
}

echo "----------------------------------------\n";
echo "Copy process completed!\n";
echo "\nNext step: Run the import script\n";
echo "https://jackpplmon.store/timer8/import_databases.php\n";

echo "</pre>";
?>

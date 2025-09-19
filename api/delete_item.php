<?php

include_once '../timezone_config.php';
// api/delete_item.php

ini_set('display_errors', 0); // Production should hide errors
ini_set('log_errors', 1);
error_reporting(E_ALL);

require_once 'db.php';
header('Content-Type: application/json');

$log_file = __DIR__ . '/../logs/delete_item.log'; // Optional logging
function log_delete($message, $log_file) { file_put_contents($log_file, date('[Y-m-d H:i:s] ').$message."\n", FILE_APPEND); }

$response = ['status' => 'error', 'message' => 'Invalid request.'];

// Expecting item ID via POST data (usually sent via JS fetch)
$input = json_decode(file_get_contents('php://input'), true);
$item_id = isset($input['item_id']) ? filter_var($input['item_id'], FILTER_VALIDATE_INT) : null;

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$item_id) {
    log_delete("Invalid request: Method={$_SERVER['REQUEST_METHOD']} ID={$item_id}", $log_file);
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method or missing item ID.']);
    exit;
}

log_delete("Attempting delete for item ID: $item_id", $log_file);
$pdo->beginTransaction(); // Use transaction for multiple operations

try {
    // 1. Get the item data (name, image_url) before deleting for logging and file deletion
    $stmt_get = $pdo->prepare("SELECT name, image_url FROM marketplace_items WHERE id = :id");
    $stmt_get->execute([':id' => $item_id]);
    $item_data = $stmt_get->fetch();

    if (!$item_data) {
        throw new Exception("Item not found.", 404);
    }
    $item_name = $item_data['name'];
    $image_url = $item_data['image_url'];
    log_delete("Found item '{$item_name}'. Image URL: '{$image_url}'", $log_file);

    // 2. Delete associated purchase logs for this item
    log_delete("Deleting purchase logs for item ID: $item_id", $log_file);
    $stmt_delete_logs = $pdo->prepare("DELETE FROM purchase_logs WHERE item_id = :item_id");
    $stmt_delete_logs->execute([':item_id' => $item_id]);
    $deleted_logs_count = $stmt_delete_logs->rowCount();
    log_delete("Deleted {$deleted_logs_count} purchase log(s) for item ID: $item_id", $log_file);

    // 3. Attempt to delete the item from the marketplace_items table
    log_delete("Deleting item from marketplace_items, ID: $item_id", $log_file);
    $stmt_delete_item = $pdo->prepare("DELETE FROM marketplace_items WHERE id = :id");
    $stmt_delete_item->execute([':id' => $item_id]);
    $rowCount = $stmt_delete_item->rowCount();

    if ($rowCount > 0) {
        log_delete("Successfully deleted item ID: $item_id from DB. Rows affected: $rowCount", $log_file);

        // 4. Optional & Important: Delete the associated image file
        if ($image_url) {
            $filePath = __DIR__ . '/../' . $image_url; // Construct path relative to this script
            $filePath = realpath($filePath); // Get absolute path to be safe

            // Basic security check: Ensure the path is within your uploads directory
            $allowedDir = realpath(__DIR__ . '/../uploads/market_images');
            if ($filePath && $allowedDir && strpos($filePath, $allowedDir) === 0 && file_exists($filePath)) {
                if (unlink($filePath)) {
                    log_delete("Successfully deleted image file: $filePath", $log_file);
                } else {
                    // Log failure but maybe don't fail the whole request? Or do? Depends on requirements.
                     $response['warning'] = "Item and purchase logs deleted, but failed to delete image file.";
                }
            } else {
                log_delete("Image file not found or outside allowed directory: {$filePath} (resolved) from {$image_url} ", $log_file);
                 if ($image_url && $allowedDir) { // Only add warning if image_url was set and allowedDir is valid
                    $response['warning'] = "Item and purchase logs deleted, but image file '{$image_url}' was not found or is outside allowed directory.";
                }
            }
        }

        $pdo->commit(); // Commit only if all DB operations succeeded
        $response = ['status' => 'success', 'message' => "Item '{$item_name}' and its {$deleted_logs_count} purchase log(s) deleted successfully."];
        if (isset($response['warning'])) {
            $response['status'] = 'success_with_warning'; // Custom status
        }

    } else {
         // Item might have been deleted already, or ID was invalid, but didn't throw error above?
         log_delete("Item ID: $item_id not found during delete execution from marketplace_items, or already deleted.", $log_file);
         throw new Exception("Item not found in marketplace or could not be deleted.", 404); // Treat as not found
    }

} catch (PDOException $e) {
    $pdo->rollBack();
    // The 409 conflict for foreign keys should no longer happen if purchase_logs are deleted first.
    // However, keeping a general PDO error handler is good practice.
    http_response_code(500); // Internal Server Error
    $response['message'] = 'Database error during deletion: ' . $e->getMessage();
    log_delete("PDOException during delete: " . $e->getMessage() . " SQLSTATE: " . $e->getCode(), $log_file);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $httpStatusCode = is_callable([$e, 'getCode']) && $e->getCode() >= 400 ? $e->getCode() : 500;
    http_response_code($httpStatusCode);
    $response['message'] = 'Failed to delete item: ' . $e->getMessage();
    log_delete("Exception during delete: " . $e->getMessage(), $log_file);
}

echo json_encode($response);
?>
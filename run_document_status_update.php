<?php
require_once 'config/database.php';

try {
    $db = new Database();
    
    echo "Starting document status flow update...\n";
    
    // Check if ready_date column exists and remove it
    $db->query("SHOW COLUMNS FROM document_requests LIKE 'ready_date'");
    $ready_date_exists = $db->single();
    
    if ($ready_date_exists) {
        $db->query("ALTER TABLE document_requests DROP COLUMN ready_date");
        $db->execute();
        echo "✓ Removed ready_date column\n";
    } else {
        echo "✓ ready_date column already removed\n";
    }
    
    // Update status enum to remove 'ready' status
    $db->query("ALTER TABLE document_requests 
               MODIFY COLUMN status ENUM('pending', 'processing', 'released') DEFAULT 'pending'");
    $db->execute();
    echo "✓ Updated status enum to remove 'ready' status\n";
    
    echo "Document status flow update completed successfully!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>

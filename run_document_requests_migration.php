<?php
require_once 'config/database.php';

try {
    $db = new Database();
    
    echo "Starting document_requests table modification...\n";
    
    // Check if columns already exist
    $db->query("SHOW COLUMNS FROM document_requests LIKE 'full_name'");
    $full_name_exists = $db->single();
    
    if (!$full_name_exists) {
        // Add new columns
        $db->query("ALTER TABLE document_requests 
                   ADD COLUMN full_name VARCHAR(255) NOT NULL AFTER document_type,
                   ADD COLUMN address TEXT NOT NULL AFTER full_name,
                   ADD COLUMN progress_percentage INT DEFAULT 0 AFTER status,
                   ADD COLUMN ready_date TIMESTAMP NULL AFTER release_date,
                   ADD COLUMN admin_notes TEXT NULL AFTER notes");
        $db->execute();
        echo "✓ Added new columns to document_requests table\n";
    } else {
        echo "✓ Columns already exist in document_requests table\n";
    }
    
    // Update status enum
    $db->query("ALTER TABLE document_requests 
               MODIFY COLUMN status ENUM('pending', 'processing', 'ready', 'released') DEFAULT 'pending'");
    $db->execute();
    echo "✓ Updated status enum values\n";
    
    echo "Document requests table modification completed successfully!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>

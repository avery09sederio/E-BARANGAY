<?php
require_once 'config/database.php';

try {
    $db = new Database();
    
    echo "Starting document_amount column addition...\n";
    
    // Check if document_amount column already exists
    $db->query("SHOW COLUMNS FROM document_requests LIKE 'document_amount'");
    $column_exists = $db->single();
    
    if (!$column_exists) {
        // Add document_amount column
        $db->query("ALTER TABLE document_requests 
                   ADD COLUMN document_amount DECIMAL(10,2) NULL AFTER business_address");
        $db->execute();
        echo "✓ Added document_amount column to document_requests table\n";
        echo "  - document_amount (DECIMAL 10,2) - for storing document fees\n";
    } else {
        echo "✓ document_amount column already exists\n";
    }
    
    echo "Document amount migration completed successfully!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>

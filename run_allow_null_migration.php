<?php
require_once 'config/database.php';

try {
    $db = new Database();
    
    echo "Starting full_name and address NULL modification...\n";
    
    // Modify full_name column to allow NULL
    $db->query("ALTER TABLE document_requests 
               MODIFY COLUMN full_name VARCHAR(255) NULL");
    $db->execute();
    echo "✓ Modified full_name column to allow NULL values\n";
    
    // Modify address column to allow NULL
    $db->query("ALTER TABLE document_requests 
               MODIFY COLUMN address TEXT NULL");
    $db->execute();
    echo "✓ Modified address column to allow NULL values\n";
    
    echo "NULL modification migration completed successfully!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>

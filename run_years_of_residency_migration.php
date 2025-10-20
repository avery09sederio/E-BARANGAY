<?php
require_once 'config/database.php';

try {
    $db = new Database();
    
    echo "Starting years_of_residency column addition...\n";
    
    // Check if years_of_residency column already exists
    $db->query("SHOW COLUMNS FROM document_requests LIKE 'years_of_residency'");
    $column_exists = $db->single();
    
    if (!$column_exists) {
        // Add years_of_residency column
        $db->query("ALTER TABLE document_requests 
                   ADD COLUMN years_of_residency INT NULL AFTER address");
        $db->execute();
        echo "✓ Added years_of_residency column to document_requests table\n";
    } else {
        echo "✓ years_of_residency column already exists\n";
    }
    
    echo "Years of residency migration completed successfully!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>

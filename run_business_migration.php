<?php
require_once 'config/database.php';

try {
    $db = new Database();
    
    echo "Starting business columns addition...\n";
    
    // Check if business_name column already exists
    $db->query("SHOW COLUMNS FROM document_requests LIKE 'business_name'");
    $business_column_exists = $db->single();
    
    if (!$business_column_exists) {
        // Add business columns
        $db->query("ALTER TABLE document_requests 
                   ADD COLUMN business_name VARCHAR(255) NULL AFTER flood_incident_date,
                   ADD COLUMN business_owner_name VARCHAR(255) NULL AFTER business_name,
                   ADD COLUMN business_address TEXT NULL AFTER business_owner_name");
        $db->execute();
        echo "✓ Added business columns to document_requests table\n";
        echo "  - business_name (VARCHAR 255)\n";
        echo "  - business_owner_name (VARCHAR 255)\n";
        echo "  - business_address (TEXT)\n";
    } else {
        echo "✓ Business columns already exist\n";
    }
    
    echo "Business migration completed successfully!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>

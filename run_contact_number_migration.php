<?php
require_once 'config/database.php';

try {
    $db = new Database();
    
    echo "Starting contact_number column addition...\n";
    
    // Check if contact_number column already exists
    $db->query("SHOW COLUMNS FROM barangay_officers LIKE 'contact_number'");
    $column_exists = $db->single();
    
    if (!$column_exists) {
        // Add contact_number column
        $db->query("ALTER TABLE barangay_officers 
                   ADD COLUMN contact_number VARCHAR(20) NULL AFTER email");
        $db->execute();
        echo "✓ Added contact_number column to barangay_officers table\n";
        echo "  - contact_number (VARCHAR 20) - for storing phone numbers\n";
    } else {
        echo "✓ contact_number column already exists\n";
    }
    
    echo "Contact number migration completed successfully!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>

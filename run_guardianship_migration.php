<?php
require_once 'config/database.php';

try {
    $db = new Database();
    
    echo "Starting guardianship columns addition...\n";
    
    // Check if guardian_name column already exists
    $db->query("SHOW COLUMNS FROM document_requests LIKE 'guardian_name'");
    $guardian_column_exists = $db->single();
    
    if (!$guardian_column_exists) {
        // Add guardianship columns
        $db->query("ALTER TABLE document_requests 
                   ADD COLUMN guardian_name VARCHAR(255) NULL AFTER years_of_residency,
                   ADD COLUMN ward_name VARCHAR(255) NULL AFTER guardian_name,
                   ADD COLUMN ward_address TEXT NULL AFTER ward_name");
        $db->execute();
        echo "✓ Added guardianship columns to document_requests table\n";
        echo "  - guardian_name (VARCHAR 255)\n";
        echo "  - ward_name (VARCHAR 255)\n";
        echo "  - ward_address (TEXT)\n";
    } else {
        echo "✓ Guardianship columns already exist\n";
    }
    
    echo "Guardianship migration completed successfully!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>

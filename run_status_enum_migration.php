<?php
require_once 'config/database.php';

try {
    $db = new Database();
    
    echo "Starting status enum update...\n";
    
    // Update the enum values for status column
    $db->query("ALTER TABLE barangay_officers 
               MODIFY COLUMN status ENUM('single', 'married') DEFAULT 'single'");
    $db->execute();
    
    echo "✓ Updated status enum to single/married\n";
    echo "Status enum migration completed successfully!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>

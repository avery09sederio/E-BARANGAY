<?php
require_once 'config/database.php';

try {
    $db = new Database();
    
    echo "Starting flood_incident_date column addition...\n";
    
    // Check if flood_incident_date column already exists
    $db->query("SHOW COLUMNS FROM document_requests LIKE 'flood_incident_date'");
    $column_exists = $db->single();
    
    if (!$column_exists) {
        // Add flood_incident_date column
        $db->query("ALTER TABLE document_requests 
                   ADD COLUMN flood_incident_date DATE NULL AFTER ward_address");
        $db->execute();
        echo "✓ Added flood_incident_date column to document_requests table\n";
    } else {
        echo "✓ flood_incident_date column already exists\n";
    }
    
    echo "Flood incident date migration completed successfully!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>

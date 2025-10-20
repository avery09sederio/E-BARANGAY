<?php
require_once 'config/database.php';

try {
    $db = new Database();
    
    echo "Starting barangay officers table creation...\n";
    
    // Check if barangay_officers table already exists
    $db->query("SHOW TABLES LIKE 'barangay_officers'");
    $table_exists = $db->single();
    
    if (!$table_exists) {
        // Create barangay_officers table
        $db->query("CREATE TABLE barangay_officers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(255) NOT NULL,
            position VARCHAR(255) NOT NULL,
            email VARCHAR(255) NULL,
            profile_picture VARCHAR(255) NULL,
            status ENUM('active', 'inactive') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->execute();
        
        // Add indexes
        $db->query("CREATE INDEX idx_barangay_officers_status ON barangay_officers(status)");
        $db->execute();
        
        $db->query("CREATE INDEX idx_barangay_officers_position ON barangay_officers(position)");
        $db->execute();
        
        echo "✓ Created barangay_officers table with indexes\n";
    } else {
        echo "✓ barangay_officers table already exists\n";
    }
    
    echo "Barangay officers migration completed successfully!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>

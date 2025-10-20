<?php
require_once 'config/database.php';

try {
    $db = new Database();
    
    echo "Starting announcement views table creation...\n";
    
    // Check if announcement_views table already exists
    $db->query("SHOW TABLES LIKE 'announcement_views'");
    $table_exists = $db->single();
    
    if (!$table_exists) {
        // Create announcement_views table
        $db->query("CREATE TABLE announcement_views (
            id INT AUTO_INCREMENT PRIMARY KEY,
            announcement_id INT NOT NULL,
            user_id INT NOT NULL,
            viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (announcement_id) REFERENCES announcements(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            UNIQUE KEY unique_announcement_user (announcement_id, user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->execute();
        
        // Add indexes
        $db->query("CREATE INDEX idx_announcement_views_announcement_id ON announcement_views(announcement_id)");
        $db->execute();
        
        $db->query("CREATE INDEX idx_announcement_views_user_id ON announcement_views(user_id)");
        $db->execute();
        
        $db->query("CREATE INDEX idx_announcement_views_viewed_at ON announcement_views(viewed_at)");
        $db->execute();
        
        echo "✓ Created announcement_views table with indexes\n";
    } else {
        echo "✓ announcement_views table already exists\n";
    }
    
    echo "Announcement views migration completed successfully!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>

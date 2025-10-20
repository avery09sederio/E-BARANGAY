<?php
// Database update script for adding messaging functionality
require_once 'config/database.php';

echo "<h2>E-Barangay Database Update</h2>";
echo "<p>Adding messaging functionality...</p>";

try {
    $db = new Database();
    
    // Check if messages table already exists
    $db->query("SHOW TABLES LIKE 'messages'");
    $messages_exists = $db->single();
    
    if (!$messages_exists) {
        echo "<p>Creating messages table...</p>";
        
        // Create messages table
        $db->query("CREATE TABLE messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            sender_id INT NOT NULL,
            receiver_id INT NULL,
            subject VARCHAR(200) NOT NULL,
            message TEXT NOT NULL,
            status ENUM('unread', 'read', 'replied') DEFAULT 'unread',
            priority ENUM('low', 'normal', 'high', 'urgent') DEFAULT 'normal',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE SET NULL
        )");
        $db->execute();
        
        echo "<p style='color: green;'>✅ Messages table created successfully!</p>";
    } else {
        echo "<p style='color: blue;'>ℹ️ Messages table already exists.</p>";
    }
    
    // Check if message_replies table already exists
    $db->query("SHOW TABLES LIKE 'message_replies'");
    $replies_exists = $db->single();
    
    if (!$replies_exists) {
        echo "<p>Creating message_replies table...</p>";
        
        // Create message_replies table
        $db->query("CREATE TABLE message_replies (
            id INT AUTO_INCREMENT PRIMARY KEY,
            message_id INT NOT NULL,
            sender_id INT NOT NULL,
            reply_text TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (message_id) REFERENCES messages(id) ON DELETE CASCADE,
            FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
        )");
        $db->execute();
        
        echo "<p style='color: green;'>✅ Message replies table created successfully!</p>";
    } else {
        echo "<p style='color: blue;'>ℹ️ Message replies table already exists.</p>";
    }
    
    echo "<h3 style='color: green;'>✅ Database update completed successfully!</h3>";
    echo "<p><strong>New features added:</strong></p>";
    echo "<ul>";
    echo "<li>Residents can send messages to admins</li>";
    echo "<li>Admins can view, reply to, and delete messages</li>";
    echo "<li>Message priority system (Low, Normal, High, Urgent)</li>";
    echo "<li>Message status tracking (Unread, Read, Replied)</li>";
    echo "<li>Reply threading system</li>";
    echo "</ul>";
    
    echo "<p><strong>Next steps:</strong></p>";
    echo "<ol>";
    echo "<li><a href='dashboard.php'>Go to Dashboard</a></li>";
    echo "<li><a href='messages.php'>Try the new messaging system</a></li>";
    echo "<li>If you're an admin, check <a href='admin/messages.php'>Admin Messages</a></li>";
    echo "</ol>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error updating database: " . $e->getMessage() . "</p>";
    echo "<p><strong>Common solutions:</strong></p>";
    echo "<ul>";
    echo "<li>Make sure XAMPP MySQL is running</li>";
    echo "<li>Check if the database 'ebarangay' exists</li>";
    echo "<li>Verify database connection settings in config/database.php</li>";
    echo "</ul>";
}
?>

<style>
body { 
    font-family: Arial, sans-serif; 
    margin: 20px; 
    background: #f8f9fa;
}
h2, h3 { 
    color: #333; 
}
p { 
    margin: 10px 0; 
}
ul, ol { 
    margin: 10px 0 10px 20px; 
}
a { 
    color: #007bff; 
    text-decoration: none; 
}
a:hover { 
    text-decoration: underline; 
}
</style>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Message Soft Delete Migration - E-Barangay System</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
        .success { color: green; background: #d4edda; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .error { color: red; background: #f8d7da; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .info { color: blue; background: #d1ecf1; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
        .btn:hover { background: #0056b3; }
    </style>
</head>
<body>
    <h1>🗂️ Message Soft Delete Migration</h1>
    <p>This migration will add soft delete functionality for messages, allowing residents to delete messages from their view while keeping them visible to admins.</p>
    
<?php
require_once 'config/database.php';

try {
    $db = new Database();
    
    echo "<h2>Step 1: Checking Current Database Structure</h2>";
    
    // Check if columns already exist
    $db->query("SHOW COLUMNS FROM messages LIKE 'deleted_by_resident'");
    $deleted_by_resident_exists = $db->single();
    
    if ($deleted_by_resident_exists) {
        echo "<p class='info'>ℹ️ Soft delete columns already exist in messages table.</p>";
    } else {
        echo "<h2>Step 2: Adding Soft Delete Columns</h2>";
        
        // Read and execute the migration SQL
        $sql = file_get_contents('migrations/add_message_soft_delete.sql');
        
        // Split by semicolon and execute each statement
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        
        foreach ($statements as $statement) {
            if (!empty($statement)) {
                echo "<p>Executing: " . htmlspecialchars(substr($statement, 0, 100)) . "...</p>";
                $db->query($statement);
                $db->execute();
            }
        }
        
        echo "<p class='success'>✅ Soft delete columns added successfully!</p>";
    }
    
    echo "<h2>Step 3: Verification</h2>";
    
    // Verify the columns were added
    $db->query("SHOW COLUMNS FROM messages");
    $columns = $db->resultset();
    
    $has_deleted_by_resident = false;
    $has_deleted_at = false;
    
    foreach ($columns as $column) {
        if ($column->Field === 'deleted_by_resident') {
            $has_deleted_by_resident = true;
        }
        if ($column->Field === 'deleted_at') {
            $has_deleted_at = true;
        }
    }
    
    if ($has_deleted_by_resident && $has_deleted_at) {
        echo "<p class='success'>✅ All required columns are present!</p>";
        echo "<p class='success'>📊 Residents can now delete messages from their view without removing them from admin view.</p>";
    } else {
        echo "<p class='error'>❌ Some columns are missing. Please check the migration.</p>";
    }
    
    echo "<h2>✅ Migration Complete!</h2>";
    echo "<p><strong>New Features:</strong></p>";
    echo "<ul>";
    echo "<li>Residents can delete messages from their conversation list</li>";
    echo "<li>Deleted messages remain visible to admins for record keeping</li>";
    echo "<li>Soft delete system prevents data loss</li>";
    echo "</ul>";
    
    echo "<p><a href='messages.php' class='btn'>Go to Messages</a></p>";
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Please check your database connection and try again.</p>";
}
?>

</body>
</html>

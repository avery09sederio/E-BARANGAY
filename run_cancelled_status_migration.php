<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Cancelled Status Migration - E-Barangay System</title>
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
    <h1>🔄 Add Cancelled Status Migration</h1>
    <p>This migration will add 'cancelled' as a valid status option to the schedule_requests table.</p>
    
    <div class="info">
        <strong>📋 What this migration does:</strong>
        <ul>
            <li>Adds 'cancelled' to the status ENUM values</li>
            <li>Allows proper display of cancelled schedule requests</li>
            <li>Fixes the empty status badge issue for cancelled requests</li>
        </ul>
    </div>
    
<?php
require_once 'config/database.php';

try {
    $db = new Database();
    
    // Read and execute the migration SQL
    $sql = file_get_contents('migrations/add_cancelled_status.sql');
    
    // Split by semicolon and execute each statement
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            $db->query($statement);
            $db->execute();
        }
    }
    
    echo '<p class="success">✅ Cancelled status added successfully!</p>';
    echo '<p class="success">🎯 Schedule requests can now be properly marked as cancelled.</p>';
    echo '<p class="success">📱 Cancelled status badges will now display correctly for residents.</p>';
    echo '<p><a href="schedule_request.php" class="btn">Go to Schedule Request Page</a></p>';
    
} catch (Exception $e) {
    echo '<p class="error">❌ Error running migration: ' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<p class="error">Please check your database connection and try again.</p>';
}
?>

</body>
</html>

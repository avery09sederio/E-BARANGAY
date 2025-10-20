<!DOCTYPE html>
<html>
<head>
    <title>Cancellation System Migration</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .success { color: green; }
        .error { color: red; }
    </style>
</head>
<body>
    <h2>Schedule Request Cancellation System Migration</h2>
    
<?php
require_once 'config/database.php';

try {
    $db = new Database();
    
    // Read and execute the migration SQL
    $sql = file_get_contents('migrations/add_cancellation_system.sql');
    
    // Split by semicolon and execute each statement
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            $db->query($statement);
            $db->execute();
        }
    }
    
    echo '<p class="success">✅ Cancellation system columns added successfully!</p>';
    echo '<p class="success">📋 Residents can now request cancellation of approved schedule requests.</p>';
    echo '<p class="success">👨‍💼 Admins can approve or deny cancellation requests.</p>';
    echo '<p><a href="schedule_request.php">Go to Schedule Request Page</a></p>';
    
} catch (Exception $e) {
    echo '<p class="error">❌ Error adding cancellation system: ' . $e->getMessage() . '</p>';
}
?>

</body>
</html>

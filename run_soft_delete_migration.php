<!DOCTYPE html>
<html>
<head>
    <title>Soft Delete Migration</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .success { color: green; }
        .error { color: red; }
    </style>
</head>
<body>
    <h2>Schedule Request Soft Delete Migration</h2>
    
<?php
require_once 'config/database.php';

try {
    $db = new Database();
    
    // Read and execute the migration SQL
    $sql = file_get_contents('migrations/add_deleted_by_resident_column.sql');
    
    // Split by semicolon and execute each statement
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            $db->query($statement);
            $db->execute();
        }
    }
    
    echo '<p class="success">✅ Soft delete columns added successfully!</p>';
    echo '<p class="success">📊 Residents can now "delete" requests without removing them from admin view.</p>';
    echo '<p><a href="schedule_request.php">Go to Schedule Request Page</a></p>';
    
} catch (Exception $e) {
    echo '<p class="error">❌ Error adding soft delete columns: ' . $e->getMessage() . '</p>';
}
?>

</body>
</html>

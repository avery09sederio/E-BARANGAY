<!DOCTYPE html>
<html>
<head>
    <title>Schedule Views Migration</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .success { color: green; }
        .error { color: red; }
    </style>
</head>
<body>
    <h2>Schedule Request Views Migration</h2>

<?php
require_once 'config/database.php';

try {
    $db = new Database();

    // Read and execute the migration SQL
    $sql = file_get_contents('migrations/create_schedule_request_views_table.sql');

    // Split by semicolon and execute each statement
    $statements = array_filter(array_map('trim', explode(';', $sql)));

    foreach ($statements as $statement) {
        if (!empty($statement)) {
            $db->query($statement);
            $db->execute();
        }
    }

    echo '<p class="success">✅ Schedule request views table created successfully!</p>';
    echo '<p class="success">📊 Residents will now see notifications for approved/rejected schedule requests.</p>';
    echo '<p><a href="schedule_request.php">Go to Schedule Request Page</a></p>';

} catch (Exception $e) {
    echo '<p class="error">❌ Error creating schedule request views table: ' . $e->getMessage() . '</p>';
}
?>

</body>
</html>

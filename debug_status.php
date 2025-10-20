<?php
require_once 'config/database.php';

echo "<h2>Debug: Schedule Request Status Values</h2>";

try {
    $db = new Database();
    
    // Check the current table structure
    echo "<h3>1. Current Table Structure:</h3>";
    $db->query("DESCRIBE schedule_requests");
    $columns = $db->resultset();
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($column->Field) . "</td>";
        echo "<td>" . htmlspecialchars($column->Type) . "</td>";
        echo "<td>" . htmlspecialchars($column->Null) . "</td>";
        echo "<td>" . htmlspecialchars($column->Key) . "</td>";
        echo "<td>" . htmlspecialchars($column->Default) . "</td>";
        echo "<td>" . htmlspecialchars($column->Extra) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check current status values in the database
    echo "<h3>2. Current Status Values in Database:</h3>";
    $db->query("SELECT id, status, cancellation_requested, cancellation_status FROM schedule_requests ORDER BY id DESC LIMIT 10");
    $requests = $db->resultset();
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Status</th><th>Cancellation Requested</th><th>Cancellation Status</th></tr>";
    foreach ($requests as $request) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($request->id) . "</td>";
        echo "<td>" . htmlspecialchars($request->status) . "</td>";
        echo "<td>" . htmlspecialchars($request->cancellation_requested ?? 'NULL') . "</td>";
        echo "<td>" . htmlspecialchars($request->cancellation_status ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check if there are any requests with empty status
    echo "<h3>3. Requests with Empty or NULL Status:</h3>";
    $db->query("SELECT id, status, LENGTH(status) as status_length FROM schedule_requests WHERE status = '' OR status IS NULL");
    $empty_status = $db->resultset();
    
    if (empty($empty_status)) {
        echo "<p>No requests with empty or NULL status found.</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Status</th><th>Status Length</th></tr>";
        foreach ($empty_status as $request) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($request->id) . "</td>";
            echo "<td>'" . htmlspecialchars($request->status) . "'</td>";
            echo "<td>" . htmlspecialchars($request->status_length) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Test if we can insert a cancelled status
    echo "<h3>4. Test Cancelled Status:</h3>";
    try {
        $db->query("SELECT 'cancelled' as test_status");
        $test = $db->single();
        echo "<p>✅ 'cancelled' string works fine</p>";
        
        // Try to update a test record (if any exists)
        $db->query("SELECT id FROM schedule_requests LIMIT 1");
        $test_record = $db->single();
        
        if ($test_record) {
            echo "<p>Testing update with cancelled status on record ID: " . $test_record->id . "</p>";
            // Don't actually update, just test the query
            echo "<p>Would run: UPDATE schedule_requests SET status = 'cancelled' WHERE id = " . $test_record->id . "</p>";
        }
        
    } catch (Exception $e) {
        echo "<p>❌ Error testing cancelled status: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>

<style>
    table { margin: 10px 0; }
    th, td { padding: 8px; text-align: left; }
    th { background-color: #f2f2f2; }
</style>

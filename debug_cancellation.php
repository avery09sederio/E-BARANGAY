<?php
require_once 'includes/session.php';
require_once 'config/database.php';

// Require login
requireLogin();

// Get current user
$current_user = getCurrentUser();

try {
    $db = new Database();
    
    // Get all schedule requests with cancellation info
    $db->query('SELECT sr.*,
                       CONCAT(u.first_name, " ", u.last_name) as requester_name
                FROM schedule_requests sr
                LEFT JOIN users u ON sr.user_id = u.id
                WHERE sr.cancellation_requested = 1
                ORDER BY sr.created_at DESC');
    $requests = $db->resultset();
    
    echo "<h2>Debug: Cancellation Requests</h2>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr>
            <th>ID</th>
            <th>Requester</th>
            <th>Venue</th>
            <th>Status</th>
            <th>Cancellation Requested</th>
            <th>Cancellation Status</th>
            <th>Cancellation Reason</th>
            <th>Requested At</th>
            <th>Reviewed At</th>
          </tr>";
    
    foreach ($requests as $request) {
        echo "<tr>";
        echo "<td>" . $request->id . "</td>";
        echo "<td>" . htmlspecialchars($request->requester_name) . "</td>";
        echo "<td>" . htmlspecialchars($request->venue) . "</td>";
        echo "<td>" . $request->status . "</td>";
        echo "<td>" . ($request->cancellation_requested ? 'Yes' : 'No') . "</td>";
        echo "<td>" . ($request->cancellation_status ?? 'NULL') . "</td>";
        echo "<td>" . htmlspecialchars($request->cancellation_reason ?? 'NULL') . "</td>";
        echo "<td>" . ($request->cancellation_requested_at ?? 'NULL') . "</td>";
        echo "<td>" . ($request->cancellation_reviewed_at ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    // Check if columns exist
    echo "<h3>Database Schema Check:</h3>";
    $db->query("DESCRIBE schedule_requests");
    $columns = $db->resultset();
    
    $cancellation_columns = [];
    foreach ($columns as $column) {
        if (strpos($column->Field, 'cancellation') !== false) {
            $cancellation_columns[] = $column->Field . " (" . $column->Type . ")";
        }
    }
    
    echo "<p><strong>Cancellation columns found:</strong></p>";
    echo "<ul>";
    foreach ($cancellation_columns as $col) {
        echo "<li>" . $col . "</li>";
    }
    echo "</ul>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>

<p><a href="schedule_request.php">Back to Schedule Requests</a></p>

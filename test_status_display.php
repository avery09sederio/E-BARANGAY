<?php
require_once 'includes/session.php';
require_once 'config/database.php';

// Require login
requireLogin();

// Get current user
$current_user = getCurrentUser();

echo "<h2>Status Display Test</h2>";

try {
    $db = new Database();
    
    // Get user's schedule requests
    $db->query('SELECT sr.*,
                       CONCAT(u.first_name, " ", u.last_name) as reviewed_by_name
                FROM schedule_requests sr
                LEFT JOIN users u ON sr.reviewed_by = u.id
                WHERE sr.user_id = :user_id
                ORDER BY sr.created_at DESC');
    $db->bind(':user_id', $current_user['id']);
    $requests = $db->resultset();
    
    echo "<h3>Raw Data from Database:</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Venue</th><th>Status (Raw)</th><th>Status Length</th><th>Cancellation Requested</th><th>Cancellation Status</th></tr>";
    
    foreach ($requests as $request) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($request->id) . "</td>";
        echo "<td>" . htmlspecialchars($request->venue) . "</td>";
        echo "<td>'" . htmlspecialchars($request->status) . "' (" . gettype($request->status) . ")</td>";
        echo "<td>" . strlen($request->status) . "</td>";
        echo "<td>" . htmlspecialchars($request->cancellation_requested ?? 'NULL') . "</td>";
        echo "<td>" . htmlspecialchars($request->cancellation_status ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>Status Display Logic Test:</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Venue</th><th>Status</th><th>Badge Class</th><th>Display Text</th><th>Rendered Badge</th></tr>";
    
    foreach ($requests as $request) {
        // Test the exact logic from the schedule_request.php file
        $badge_class = $request->status === 'approved' ? 'success' :
                      ($request->status === 'rejected' ? 'danger' :
                      ($request->status === 'cancelled' ? 'secondary' : 'warning'));
        
        $display_text = ucfirst($request->status);
        
        echo "<tr>";
        echo "<td>" . htmlspecialchars($request->id) . "</td>";
        echo "<td>" . htmlspecialchars($request->venue) . "</td>";
        echo "<td>" . htmlspecialchars($request->status) . "</td>";
        echo "<td>bg-" . htmlspecialchars($badge_class) . "</td>";
        echo "<td>" . htmlspecialchars($display_text) . "</td>";
        echo "<td><span class='badge bg-" . htmlspecialchars($badge_class) . "' style='padding: 4px 8px; border-radius: 4px; color: white; background-color: " . 
             ($badge_class === 'success' ? '#28a745' : 
              ($badge_class === 'danger' ? '#dc3545' : 
               ($badge_class === 'secondary' ? '#6c757d' : '#ffc107'))) . ";'>" . 
             htmlspecialchars($display_text) . "</span></td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>Debug Information:</h3>";
    echo "<ul>";
    echo "<li>Current User ID: " . $current_user['id'] . "</li>";
    echo "<li>Current User Type: " . $current_user['user_type'] . "</li>";
    echo "<li>Total Requests Found: " . count($requests) . "</li>";
    echo "</ul>";
    
    // Test specific status comparisons
    echo "<h3>Status Comparison Tests:</h3>";
    foreach ($requests as $request) {
        echo "<div style='border: 1px solid #ccc; padding: 10px; margin: 5px 0;'>";
        echo "<strong>Request ID " . $request->id . " (" . htmlspecialchars($request->venue) . "):</strong><br>";
        echo "Status value: '" . htmlspecialchars($request->status) . "'<br>";
        echo "Status === 'cancelled': " . ($request->status === 'cancelled' ? 'TRUE' : 'FALSE') . "<br>";
        echo "Status == 'cancelled': " . ($request->status == 'cancelled' ? 'TRUE' : 'FALSE') . "<br>";
        echo "Status comparison result: " . var_export($request->status === 'cancelled', true) . "<br>";
        echo "ASCII values: ";
        for ($i = 0; $i < strlen($request->status); $i++) {
            echo ord($request->status[$i]) . " ";
        }
        echo "<br>";
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>

<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    table { margin: 10px 0; }
    th, td { padding: 8px; text-align: left; }
    th { background-color: #f2f2f2; }
</style>

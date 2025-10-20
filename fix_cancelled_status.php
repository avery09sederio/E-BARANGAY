<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix Cancelled Status - E-Barangay System</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 1000px; margin: 20px auto; padding: 20px; }
        .success { color: green; background: #d4edda; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .error { color: red; background: #f8d7da; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .info { color: blue; background: #d1ecf1; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .warning { color: orange; background: #fff3cd; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
        .btn:hover { background: #0056b3; }
        table { border-collapse: collapse; width: 100%; margin: 10px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <h1>🔧 Fix Cancelled Status Issue</h1>
    
<?php
require_once 'config/database.php';

try {
    $db = new Database();
    
    echo "<h2>Step 1: Check Current Table Structure</h2>";
    
    // Check current ENUM values
    $db->query("SHOW COLUMNS FROM schedule_requests LIKE 'status'");
    $status_column = $db->single();
    
    echo "<div class='info'>";
    echo "<strong>Current status column definition:</strong><br>";
    echo "Type: " . htmlspecialchars($status_column->Type) . "<br>";
    echo "Default: " . htmlspecialchars($status_column->Default) . "<br>";
    echo "</div>";
    
    // Check if 'cancelled' is already in the ENUM
    $has_cancelled = strpos($status_column->Type, 'cancelled') !== false;
    
    if ($has_cancelled) {
        echo "<div class='success'>✅ 'cancelled' status is already in the ENUM definition.</div>";
    } else {
        echo "<div class='warning'>⚠️ 'cancelled' status is NOT in the ENUM definition. Need to add it.</div>";
        
        echo "<h3>Adding 'cancelled' to status ENUM...</h3>";
        
        try {
            $db->query("ALTER TABLE schedule_requests MODIFY COLUMN status ENUM('pending', 'approved', 'rejected', 'cancelled') DEFAULT 'pending'");
            $db->execute();
            echo "<div class='success'>✅ Successfully added 'cancelled' to status ENUM!</div>";
        } catch (Exception $e) {
            echo "<div class='error'>❌ Failed to modify ENUM: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
    }
    
    echo "<h2>Step 2: Check Current Status Values</h2>";
    
    // Get all requests with their current status
    $db->query("SELECT id, status, cancellation_requested, cancellation_status, venue FROM schedule_requests ORDER BY id DESC LIMIT 10");
    $requests = $db->resultset();
    
    echo "<table>";
    echo "<tr><th>ID</th><th>Venue</th><th>Status</th><th>Cancellation Requested</th><th>Cancellation Status</th></tr>";
    
    $problematic_requests = [];
    
    foreach ($requests as $request) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($request->id) . "</td>";
        echo "<td>" . htmlspecialchars($request->venue) . "</td>";
        echo "<td>" . htmlspecialchars($request->status) . "</td>";
        echo "<td>" . htmlspecialchars($request->cancellation_requested ?? '0') . "</td>";
        echo "<td>" . htmlspecialchars($request->cancellation_status ?? 'NULL') . "</td>";
        echo "</tr>";
        
        // Check for problematic requests
        if ($request->cancellation_requested == 1 && $request->cancellation_status == 'approved' && $request->status != 'cancelled') {
            $problematic_requests[] = $request;
        }
    }
    echo "</table>";
    
    echo "<h2>Step 3: Fix Problematic Requests</h2>";
    
    if (empty($problematic_requests)) {
        echo "<div class='success'>✅ No problematic requests found. All cancelled requests have correct status.</div>";
    } else {
        echo "<div class='warning'>Found " . count($problematic_requests) . " requests that should be marked as 'cancelled':</div>";
        
        foreach ($problematic_requests as $request) {
            echo "<div class='info'>";
            echo "Request ID: " . $request->id . " (" . htmlspecialchars($request->venue) . ")<br>";
            echo "Current status: " . htmlspecialchars($request->status) . "<br>";
            echo "Should be: cancelled<br>";
            echo "</div>";
            
            try {
                $db->query("UPDATE schedule_requests SET status = 'cancelled' WHERE id = :id");
                $db->bind(':id', $request->id);
                $db->execute();
                echo "<div class='success'>✅ Fixed request ID " . $request->id . "</div>";
            } catch (Exception $e) {
                echo "<div class='error'>❌ Failed to fix request ID " . $request->id . ": " . htmlspecialchars($e->getMessage()) . "</div>";
            }
        }
    }
    
    echo "<h2>Step 4: Test Status Display</h2>";
    
    // Test the status display logic
    $test_statuses = ['pending', 'approved', 'rejected', 'cancelled'];
    
    echo "<table>";
    echo "<tr><th>Status</th><th>Badge Class</th><th>Display Text</th></tr>";
    
    foreach ($test_statuses as $status) {
        $badge_class = $status === 'approved' ? 'success' :
                      ($status === 'rejected' ? 'danger' :
                      ($status === 'cancelled' ? 'secondary' : 'warning'));
        
        echo "<tr>";
        echo "<td>" . htmlspecialchars($status) . "</td>";
        echo "<td>bg-" . htmlspecialchars($badge_class) . "</td>";
        echo "<td>" . ucfirst($status) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h2>Step 5: Verification</h2>";
    
    // Re-check the table structure
    $db->query("SHOW COLUMNS FROM schedule_requests LIKE 'status'");
    $updated_status_column = $db->single();
    
    echo "<div class='info'>";
    echo "<strong>Updated status column definition:</strong><br>";
    echo "Type: " . htmlspecialchars($updated_status_column->Type) . "<br>";
    echo "</div>";
    
    $has_cancelled_now = strpos($updated_status_column->Type, 'cancelled') !== false;
    
    if ($has_cancelled_now) {
        echo "<div class='success'>✅ Status ENUM now includes 'cancelled'!</div>";
        echo "<div class='success'>🎉 The cancelled status should now display properly in the resident view.</div>";
    } else {
        echo "<div class='error'>❌ Status ENUM still doesn't include 'cancelled'. Manual intervention may be required.</div>";
    }
    
    echo "<p><a href='schedule_request.php' class='btn'>Go to Schedule Request Page</a></p>";
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</div>";
}
?>

</body>
</html>

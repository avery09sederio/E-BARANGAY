<?php
require_once 'includes/session.php';
require_once 'config/database.php';

// Require login
requireLogin();

// Set JSON header
header('Content-Type: application/json');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors in output, but log them

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get POST data
$venue = trim($_POST['venue'] ?? '');
$start_date = $_POST['start_date'] ?? '';
$end_date = $_POST['end_date'] ?? '';
$start_time = $_POST['start_time'] ?? '';
$end_time = $_POST['end_time'] ?? '';

// Debug: Log received data
error_log("Conflict check - Venue: $venue, Start: $start_date $start_time, End: $end_date $end_time");

// Validate required fields
if (empty($venue) || empty($start_date) || empty($end_date) || empty($start_time) || empty($end_time)) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields', 'debug' => [
        'venue' => $venue,
        'start_date' => $start_date,
        'end_date' => $end_date,
        'start_time' => $start_time,
        'end_time' => $end_time
    ]]);
    exit;
}

try {
    $db = new Database();
    
    // Check for overlapping bookings (pending and approved) for the same venue
    $db->query('SELECT sr.id,
                       CONCAT(u.first_name, " ", u.last_name) as requester_name,
                       sr.start_date, sr.end_date, sr.start_time, sr.end_time, sr.event_type, sr.status
                FROM schedule_requests sr
                LEFT JOIN users u ON sr.user_id = u.id
                WHERE sr.venue = :venue
                AND sr.status IN ("pending", "approved")
                AND (sr.deleted_by_resident IS NULL OR sr.deleted_by_resident = 0)
                AND (sr.cancellation_status IS NULL OR sr.cancellation_status != "approved")
                AND (
                    -- Check for date range overlap
                    (sr.start_date <= :end_date AND sr.end_date >= :start_date)
                )');
    
    $db->bind(':venue', $venue);
    $db->bind(':start_date', $start_date);
    $db->bind(':end_date', $end_date);
    
    $conflicting_bookings = $db->resultset();
    
    if (!empty($conflicting_bookings)) {
        foreach ($conflicting_bookings as $booking) {
            // Check for time overlap within the date range
            $booking_start = new DateTime($booking->start_date . ' ' . $booking->start_time);
            $booking_end = new DateTime($booking->end_date . ' ' . $booking->end_time);
            $request_start = new DateTime($start_date . ' ' . $start_time);
            $request_end = new DateTime($end_date . ' ' . $end_time);
            
            // Check if there's a time overlap
            if ($request_start < $booking_end && $request_end > $booking_start) {
                $conflict_date = date('M j, Y', strtotime($booking->start_date));
                $conflict_time = date('g:i A', strtotime($booking->start_time)) . ' - ' . date('g:i A', strtotime($booking->end_time));
                
                if ($booking->start_date !== $booking->end_date) {
                    $conflict_date .= ' - ' . date('M j, Y', strtotime($booking->end_date));
                }
                
                $status_text = $booking->status === 'approved' ? 'approved' : 'pending approval';
                $conflict_message = "The venue '{$venue}' is already booked on {$conflict_date} from {$conflict_time} by {$booking->requester_name} for {$booking->event_type} ({$status_text}). Please choose a different time or date.";
                
                echo json_encode([
                    'success' => false, 
                    'conflict' => true,
                    'message' => $conflict_message,
                    'conflicting_booking' => [
                        'requester' => $booking->requester_name,
                        'date' => $conflict_date,
                        'time' => $conflict_time,
                        'event_type' => $booking->event_type,
                        'status' => $status_text
                    ]
                ]);
                exit;
            }
        }
    }
    
    // No conflicts found
    echo json_encode(['success' => true, 'message' => 'No conflicts found']);
    
} catch (Exception $e) {
    error_log('Booking conflict check error: ' . $e->getMessage());
    error_log('Stack trace: ' . $e->getTraceAsString());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while checking for conflicts',
        'debug' => [
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]
    ]);
}
?>

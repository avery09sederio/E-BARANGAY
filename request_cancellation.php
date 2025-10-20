<?php
require_once 'includes/session.php';
require_once 'config/database.php';

// Require login
requireLogin();

// Get current user
$current_user = getCurrentUser();

// Only allow residents to request cancellation
if (isAdmin() || isStaff()) {
    setFlashMessage('danger', 'Access denied.');
    header('Location: schedule_request.php');
    exit();
}

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    setFlashMessage('danger', 'Invalid request method.');
    header('Location: schedule_request.php');
    exit();
}

$request_id = (int)($_POST['request_id'] ?? 0);
$cancellation_reason = trim($_POST['cancellation_reason'] ?? '');

if ($request_id <= 0) {
    setFlashMessage('danger', 'Invalid request ID.');
    header('Location: schedule_request.php');
    exit();
}

if (empty($cancellation_reason)) {
    setFlashMessage('danger', 'Cancellation reason is required.');
    header('Location: schedule_request.php');
    exit();
}

try {
    $db = new Database();
    
    // First, verify the request belongs to the current user and is approved
    $db->query('SELECT * FROM schedule_requests WHERE id = :id AND user_id = :user_id');
    $db->bind(':id', $request_id);
    $db->bind(':user_id', $current_user['id']);
    $request = $db->single();
    
    if (!$request) {
        setFlashMessage('danger', 'Request not found or you do not have permission to cancel it.');
        header('Location: schedule_request.php');
        exit();
    }
    
    // Check if request is approved
    if ($request->status !== 'approved') {
        setFlashMessage('warning', 'Only approved requests can be cancelled. You can delete pending or rejected requests instead.');
        header('Location: schedule_request.php');
        exit();
    }
    
    // Check if cancellation was already requested and is still pending
    if (isset($request->cancellation_requested) && $request->cancellation_requested == 1) {
        if (isset($request->cancellation_status) && $request->cancellation_status === 'pending') {
            setFlashMessage('warning', 'Cancellation request is already pending review.');
            header('Location: schedule_request.php');
            exit();
        } elseif (isset($request->cancellation_status) && $request->cancellation_status === 'approved') {
            setFlashMessage('info', 'This request has already been cancelled.');
            header('Location: schedule_request.php');
            exit();
        }
        // If cancellation was denied, allow re-requesting (continue with the process)
    }
    
    // Check if request was deleted by resident
    if (isset($request->deleted_by_resident) && $request->deleted_by_resident == 1) {
        setFlashMessage('warning', 'Cannot request cancellation for a deleted request.');
        header('Location: schedule_request.php');
        exit();
    }
    
    // Update the request with cancellation information (or update if re-requesting)
    $db->query('UPDATE schedule_requests
                SET cancellation_requested = 1,
                    cancellation_reason = :reason,
                    cancellation_requested_at = NOW(),
                    cancellation_status = "pending",
                    cancellation_reviewed_by = NULL,
                    cancellation_reviewed_at = NULL,
                    cancellation_admin_notes = NULL
                WHERE id = :id AND user_id = :user_id');
    $db->bind(':reason', $cancellation_reason);
    $db->bind(':id', $request_id);
    $db->bind(':user_id', $current_user['id']);
    
    if ($db->execute()) {
        setFlashMessage('success', 'Cancellation request submitted successfully. The administrator will review your request.');
    } else {
        setFlashMessage('danger', 'Failed to submit cancellation request. Please try again.');
    }
    
} catch (Exception $e) {
    error_log('Request cancellation error: ' . $e->getMessage());
    setFlashMessage('danger', 'An error occurred while submitting the cancellation request. Please try again.');
}

header('Location: schedule_request.php');
exit();
?>

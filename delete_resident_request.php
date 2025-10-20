<?php
require_once 'includes/session.php';
require_once 'config/database.php';

// Require login
requireLogin();

// Get current user
$current_user = getCurrentUser();

// Only allow residents to delete their own requests
if (isAdmin() || isStaff()) {
    setFlashMessage('danger', 'Access denied.');
    header('Location: schedule_request.php');
    exit();
}

$request_id = (int)($_GET['id'] ?? 0);

if ($request_id <= 0) {
    setFlashMessage('danger', 'Invalid request ID.');
    header('Location: schedule_request.php');
    exit();
}

try {
    $db = new Database();
    
    // First, verify the request belongs to the current user and get details
    $db->query('SELECT * FROM schedule_requests WHERE id = :id AND user_id = :user_id');
    $db->bind(':id', $request_id);
    $db->bind(':user_id', $current_user['id']);
    $request = $db->single();
    
    if (!$request) {
        setFlashMessage('danger', 'Request not found or you do not have permission to delete it.');
        header('Location: schedule_request.php');
        exit();
    }
    
    // Check if request is already deleted by resident
    if (isset($request->deleted_by_resident) && $request->deleted_by_resident == 1) {
        setFlashMessage('warning', 'This request has already been deleted.');
        header('Location: schedule_request.php');
        exit();
    }

    // Check if request can be deleted (optional: you might want to prevent deletion of approved requests)
    if ($request->status === 'approved') {
        setFlashMessage('warning', 'Cannot delete an approved request. Please contact the administrator if you need to cancel.');
        header('Location: schedule_request.php');
        exit();
    }

    // Soft delete: Mark as deleted by resident instead of actually deleting
    $db->query('UPDATE schedule_requests
                SET deleted_by_resident = 1, deleted_at = NOW()
                WHERE id = :id AND user_id = :user_id');
    $db->bind(':id', $request_id);
    $db->bind(':user_id', $current_user['id']);

    if ($db->execute()) {
        setFlashMessage('success', 'Schedule request deleted successfully.');
    } else {
        setFlashMessage('danger', 'Failed to delete the schedule request. Please try again.');
    }
    
} catch (Exception $e) {
    error_log('Delete resident request error: ' . $e->getMessage());
    setFlashMessage('danger', 'An error occurred while deleting the request. Please try again.');
}

header('Location: schedule_request.php');
exit();
?>

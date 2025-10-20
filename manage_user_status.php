<?php
require_once 'includes/session.php';
require_once 'config/database.php';

// Require admin access
requireAdmin();

// Get parameters
$action = $_GET['action'] ?? '';
$user_id = (int)($_GET['id'] ?? 0);

// Validate parameters
if (!$action || !$user_id) {
    setFlashMessage('danger', 'Invalid parameters.');
    header('Location: user_management.php');
    exit();
}

// Validate action
$valid_actions = ['approve', 'reject', 'activate', 'deactivate'];
if (!in_array($action, $valid_actions)) {
    setFlashMessage('danger', 'Invalid action.');
    header('Location: user_management.php');
    exit();
}

try {
    $db = new Database();
    
    // Get user details
    $db->query('SELECT id, first_name, last_name, email, status, user_type FROM users WHERE id = :user_id');
    $db->bind(':user_id', $user_id);
    $user = $db->single();
    
    if (!$user) {
        setFlashMessage('danger', 'User not found.');
        header('Location: user_management.php');
        exit();
    }
    
    // Prevent modifying admin accounts
    if ($user->user_type !== 'resident') {
        setFlashMessage('danger', 'Cannot modify admin accounts.');
        header('Location: user_management.php');
        exit();
    }
    
    $user_name = $user->first_name . ' ' . $user->last_name;
    $new_status = '';
    $success_message = '';
    
    // Process action
    switch ($action) {
        case 'approve':
            if ($user->status !== 'pending') {
                setFlashMessage('warning', 'User is not pending approval.');
                header('Location: user_management.php');
                exit();
            }
            $new_status = 'active';
            $success_message = "User '{$user_name}' has been approved and activated successfully.";
            break;
            
        case 'reject':
            if ($user->status !== 'pending') {
                setFlashMessage('warning', 'User is not pending approval.');
                header('Location: user_management.php');
                exit();
            }
            $new_status = 'rejected';
            $success_message = "User '{$user_name}' has been rejected.";
            break;
            
        case 'activate':
            if ($user->status === 'active') {
                setFlashMessage('warning', 'User is already active.');
                header('Location: user_management.php');
                exit();
            }
            $new_status = 'active';
            $success_message = "User '{$user_name}' has been activated successfully.";
            break;
            
        case 'deactivate':
            if ($user->status !== 'active') {
                setFlashMessage('warning', 'User is not active.');
                header('Location: user_management.php');
                exit();
            }
            $new_status = 'inactive';
            $success_message = "User '{$user_name}' has been deactivated.";
            break;
    }
    
    // Update user status
    $db->query('UPDATE users SET status = :status, updated_at = NOW() WHERE id = :user_id');
    $db->bind(':status', $new_status);
    $db->bind(':user_id', $user_id);
    
    if ($db->execute()) {
        // Log the action (optional - you can create an admin_logs table for this)
        error_log("Admin action: User {$user_id} ({$user_name}) status changed from {$user->status} to {$new_status} by admin " . getCurrentUser()['id']);
        
        setFlashMessage('success', $success_message);
    } else {
        setFlashMessage('danger', 'Failed to update user status. Please try again.');
    }
    
} catch (Exception $e) {
    error_log('Manage user status error: ' . $e->getMessage());
    setFlashMessage('danger', 'An error occurred while updating user status. Please try again.');
}

header('Location: user_management.php');
exit();
?>

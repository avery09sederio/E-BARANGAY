<?php
require_once 'includes/session.php';
require_once 'config/database.php';

// Require login and ensure not admin
requireLogin();

// Get current user
$current_user = getCurrentUser();

// Prevent admins from using this endpoint
if (isAdmin() || isStaff()) {
    setFlashMessage('danger', 'Access denied. Admins should use the admin delete function.');
    header('Location: messages.php');
    exit();
}

// Get message ID
$message_id = $_GET['id'] ?? 0;

if (!$message_id) {
    setFlashMessage('danger', 'Invalid message ID.');
    header('Location: messages.php');
    exit();
}

try {
    $db = new Database();
    
    // Verify message exists and user is involved in the conversation
    $db->query('SELECT id, subject, sender_id, receiver_id 
                FROM messages 
                WHERE id = :message_id 
                AND (sender_id = :user_id OR receiver_id = :user_id)');
    $db->bind(':message_id', $message_id);
    $db->bind(':user_id', $current_user['id']);
    $message = $db->single();
    
    if (!$message) {
        setFlashMessage('danger', 'Message not found or you do not have permission to delete it.');
        header('Location: messages.php');
        exit();
    }
    
    // Check if message is already deleted by resident
    $db->query('SELECT deleted_by_resident FROM messages WHERE id = :message_id');
    $db->bind(':message_id', $message_id);
    $current_status = $db->single();
    
    if ($current_status && $current_status->deleted_by_resident == 1) {
        setFlashMessage('warning', 'This message has already been deleted.');
        header('Location: messages.php');
        exit();
    }

    // Soft delete: Mark as deleted by resident instead of actually deleting
    $db->query('UPDATE messages
                SET deleted_by_resident = 1, deleted_at = NOW()
                WHERE id = :id 
                AND (sender_id = :user_id OR receiver_id = :user_id)');
    $db->bind(':id', $message_id);
    $db->bind(':user_id', $current_user['id']);

    if ($db->execute()) {
        setFlashMessage('success', 'Message deleted successfully from your view.');
    } else {
        setFlashMessage('danger', 'Failed to delete the message. Please try again.');
    }
    
} catch (Exception $e) {
    error_log('Delete resident message error: ' . $e->getMessage());
    setFlashMessage('danger', 'An error occurred while deleting the message. Please try again.');
}

header('Location: messages.php');
exit();
?>

<?php
require_once 'includes/session.php';
require_once 'config/database.php';

// Require admin access
requireAdmin();

// Get message ID
$message_id = $_GET['id'] ?? 0;

if (!$message_id) {
    setFlashMessage('danger', 'Invalid message ID.');
    header('Location: messages.php');
    exit();
}

try {
    // Create database connection
    $db = new Database();
    
    // Verify message exists
    $db->query('SELECT id FROM messages WHERE id = :message_id');
    $db->bind(':message_id', $message_id);
    $message = $db->single();
    
    if (!$message) {
        setFlashMessage('danger', 'Message not found.');
        header('Location: messages.php');
        exit();
    }
    
    // Delete message replies first (due to foreign key constraint)
    $db->query('DELETE FROM message_replies WHERE message_id = :message_id');
    $db->bind(':message_id', $message_id);
    $db->execute();
    
    // Delete the message
    $db->query('DELETE FROM messages WHERE id = :message_id');
    $db->bind(':message_id', $message_id);
    
    if ($db->execute()) {
        setFlashMessage('success', 'Message deleted successfully.');
    } else {
        throw new Exception('Failed to delete message.');
    }
    
} catch (Exception $e) {
    // Database error
    error_log('Delete message error: ' . $e->getMessage());
    setFlashMessage('danger', 'An error occurred while deleting the message. Please try again.');
}

header('Location: messages.php');
exit();
?>

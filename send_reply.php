<?php
require_once 'includes/session.php';
require_once 'config/database.php';

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: messages.php');
    exit();
}

// Require login
requireLogin();

// Get current user
$current_user = getCurrentUser();

// Get form data
$message_id = $_POST['message_id'] ?? 0;
$reply_text = trim($_POST['reply_text'] ?? '');

// Validate input
if (!$message_id || empty($reply_text)) {
    setFlashMessage('danger', 'Invalid reply data.');
    header('Location: messages.php');
    exit();
}

try {
    // Create database connection
    $db = new Database();
    
    // Verify message exists and user has permission to reply
    $db->query('SELECT * FROM messages WHERE id = :message_id AND (sender_id = :user_id OR receiver_id = :user_id)');
    $db->bind(':message_id', $message_id);
    $db->bind(':user_id', $current_user['id']);
    $message = $db->single();
    
    if (!$message) {
        setFlashMessage('danger', 'Message not found or you do not have permission to reply.');
        header('Location: messages.php');
        exit();
    }
    
    // Insert reply
    $db->query('INSERT INTO message_replies (message_id, sender_id, reply_text) 
                VALUES (:message_id, :sender_id, :reply_text)');
    
    $db->bind(':message_id', $message_id);
    $db->bind(':sender_id', $current_user['id']);
    $db->bind(':reply_text', $reply_text);
    
    if ($db->execute()) {
        // Update message status to replied
        $db->query('UPDATE messages SET status = "replied", updated_at = CURRENT_TIMESTAMP WHERE id = :message_id');
        $db->bind(':message_id', $message_id);
        $db->execute();
        
        setFlashMessage('success', 'Your reply has been sent successfully!');
        header('Location: view_message.php?id=' . $message_id);
        exit();
    } else {
        throw new Exception('Failed to send reply.');
    }
    
} catch (Exception $e) {
    // Database error
    error_log('Send reply error: ' . $e->getMessage());
    setFlashMessage('danger', 'An error occurred while sending your reply. Please try again.');
    header('Location: view_message.php?id=' . $message_id);
    exit();
}
?>

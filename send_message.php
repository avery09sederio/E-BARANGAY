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
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');
$priority = $_POST['priority'] ?? 'normal';

// Validate input
$errors = [];

if (empty($subject)) {
    $errors[] = 'Subject is required.';
}

if (empty($message)) {
    $errors[] = 'Message content is required.';
}

if (!in_array($priority, ['low', 'normal', 'high', 'urgent'])) {
    $priority = 'normal';
}

// If there are validation errors, redirect back with errors
if (!empty($errors)) {
    setFlashMessage('danger', implode('<br>', $errors));
    header('Location: messages.php');
    exit();
}

try {
    // Create database connection
    $db = new Database();
    
    // Get the first admin user to send message to
    $db->query('SELECT id FROM users WHERE user_type = "admin" AND status = "active" ORDER BY id ASC LIMIT 1');
    $admin = $db->single();
    
    if (!$admin) {
        setFlashMessage('danger', 'No admin available to receive your message. Please try again later.');
        header('Location: messages.php');
        exit();
    }
    
    // Insert new message
    $db->query('INSERT INTO messages (sender_id, receiver_id, subject, message, priority, status) 
                VALUES (:sender_id, :receiver_id, :subject, :message, :priority, "unread")');
    
    $db->bind(':sender_id', $current_user['id']);
    $db->bind(':receiver_id', $admin->id);
    $db->bind(':subject', $subject);
    $db->bind(':message', $message);
    $db->bind(':priority', $priority);
    
    if ($db->execute()) {
        // Message sent successfully
        setFlashMessage('success', 'Your message has been sent successfully! An admin will respond soon.');
        header('Location: messages.php');
        exit();
    } else {
        throw new Exception('Failed to send message.');
    }
    
} catch (Exception $e) {
    // Database error
    error_log('Send message error: ' . $e->getMessage());
    setFlashMessage('danger', 'An error occurred while sending your message. Please try again.');
    header('Location: messages.php');
    exit();
}
?>

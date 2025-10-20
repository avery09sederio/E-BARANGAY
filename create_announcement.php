<?php
require_once 'includes/session.php';
require_once 'config/database.php';

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: announcements.php');
    exit();
}

// Require admin access
requireAdmin();

// Get current user
$current_user = getCurrentUser();

// Get form data
$title = trim($_POST['title'] ?? '');
$content = trim($_POST['content'] ?? '');
$status = $_POST['status'] ?? 'draft';

// Validate input
$errors = [];

if (empty($title)) {
    $errors[] = 'Title is required.';
}

if (empty($content)) {
    $errors[] = 'Content is required.';
}

if (!in_array($status, ['draft', 'published'])) {
    $status = 'draft';
}

// If there are validation errors, redirect back with errors
if (!empty($errors)) {
    setFlashMessage('danger', implode('<br>', $errors));
    header('Location: announcements.php');
    exit();
}

try {
    // Create database connection
    $db = new Database();
    
    // Insert new announcement
    $db->query('INSERT INTO announcements (title, content, author_id, status) 
                VALUES (:title, :content, :author_id, :status)');
    
    $db->bind(':title', $title);
    $db->bind(':content', $content);
    $db->bind(':author_id', $current_user['id']);
    $db->bind(':status', $status);
    
    if ($db->execute()) {
        // Announcement created successfully
        $message = $status === 'published' 
            ? 'Announcement created and published successfully!' 
            : 'Announcement saved as draft successfully!';
        setFlashMessage('success', $message);
        header('Location: announcements.php');
        exit();
    } else {
        throw new Exception('Failed to create announcement.');
    }
    
} catch (Exception $e) {
    // Database error
    error_log('Create announcement error: ' . $e->getMessage());
    setFlashMessage('danger', 'An error occurred while creating the announcement. Please try again.');
    header('Location: announcements.php');
    exit();
}
?>

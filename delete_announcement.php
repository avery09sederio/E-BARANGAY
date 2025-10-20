<?php
require_once 'includes/session.php';
require_once 'config/database.php';

// Require admin access
requireAdmin();

// Get announcement ID
$announcement_id = $_GET['id'] ?? 0;

if (!$announcement_id) {
    setFlashMessage('danger', 'Invalid announcement ID.');
    header('Location: announcements.php');
    exit();
}

try {
    // Create database connection
    $db = new Database();
    
    // Verify announcement exists
    $db->query('SELECT id, title FROM announcements WHERE id = :announcement_id');
    $db->bind(':announcement_id', $announcement_id);
    $announcement = $db->single();
    
    if (!$announcement) {
        setFlashMessage('danger', 'Announcement not found.');
        header('Location: announcements.php');
        exit();
    }
    
    // Delete the announcement
    $db->query('DELETE FROM announcements WHERE id = :announcement_id');
    $db->bind(':announcement_id', $announcement_id);
    
    if ($db->execute()) {
        setFlashMessage('success', 'Announcement deleted successfully.');
    } else {
        throw new Exception('Failed to delete announcement.');
    }
    
} catch (Exception $e) {
    // Database error
    error_log('Delete announcement error: ' . $e->getMessage());
    setFlashMessage('danger', 'An error occurred while deleting the announcement. Please try again.');
}

header('Location: announcements.php');
exit();
?>

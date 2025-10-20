<?php
require_once 'includes/session.php';
require_once 'config/database.php';

// Require admin access
requireAdmin();

// Get parameters
$announcement_id = $_GET['id'] ?? 0;
$new_status = $_GET['status'] ?? '';

if (!$announcement_id || !in_array($new_status, ['published', 'archived', 'draft'])) {
    setFlashMessage('danger', 'Invalid parameters.');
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
    
    // Update announcement status
    $db->query('UPDATE announcements SET status = :status, updated_at = CURRENT_TIMESTAMP WHERE id = :announcement_id');
    $db->bind(':status', $new_status);
    $db->bind(':announcement_id', $announcement_id);
    
    if ($db->execute()) {
        $message = '';
        switch ($new_status) {
            case 'published':
                $message = 'Announcement published successfully! It is now visible to all residents.';
                break;
            case 'archived':
                $message = 'Announcement archived successfully! It is no longer visible to residents.';
                break;
            case 'draft':
                $message = 'Announcement moved to draft successfully!';
                break;
        }
        setFlashMessage('success', $message);
    } else {
        throw new Exception('Failed to update announcement status.');
    }
    
} catch (Exception $e) {
    // Database error
    error_log('Update announcement status error: ' . $e->getMessage());
    setFlashMessage('danger', 'An error occurred while updating the announcement status. Please try again.');
}

header('Location: announcements.php');
exit();
?>

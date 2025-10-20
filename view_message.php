<?php
$page_title = "View Message";
require_once 'includes/session.php';
require_once 'config/database.php';

// Require login
requireLogin();

// Get current user
$current_user = getCurrentUser();

// Get message ID
$message_id = $_GET['id'] ?? 0;

if (!$message_id) {
    setFlashMessage('danger', 'Invalid message ID.');
    header('Location: messages.php');
    exit();
}

try {
    $db = new Database();
    
    // Get message details
    $db->query('SELECT m.*,
                       CONCAT(sender.first_name, " ", sender.last_name) as sender_name,
                       sender.user_type as sender_type,
                       CONCAT(receiver.first_name, " ", receiver.last_name) as receiver_name,
                       receiver.user_type as receiver_type
                FROM messages m
                LEFT JOIN users sender ON m.sender_id = sender.id
                LEFT JOIN users receiver ON m.receiver_id = receiver.id
                WHERE m.id = :message_id
                AND (m.sender_id = :user_id OR m.receiver_id = :user_id)');
    $db->bind(':message_id', $message_id);
    $db->bind(':user_id', $current_user['id']);
    $message = $db->single();
    
    if (!$message) {
        setFlashMessage('danger', 'Message not found or you do not have permission to view it.');
        header('Location: messages.php');
        exit();
    }
    
    // Mark message as read if current user is the receiver
    if ($message->receiver_id == $current_user['id'] && $message->status == 'unread') {
        $db->query('UPDATE messages SET status = "read" WHERE id = :message_id');
        $db->bind(':message_id', $message_id);
        $db->execute();
    }

    // Update message view tracking (for notification badges) - only if table exists
    try {
        $db->query("SHOW TABLES LIKE 'message_views'");
        $views_table_exists = $db->single();

        if ($views_table_exists) {
            $db->query('INSERT INTO message_views (message_id, user_id, last_viewed_at)
                        VALUES (:message_id, :user_id, NOW())
                        ON DUPLICATE KEY UPDATE last_viewed_at = NOW()');
            $db->bind(':message_id', $message_id);
            $db->bind(':user_id', $current_user['id']);
            $db->execute();
        }
    } catch (Exception $e) {
        // Silently fail if message_views table doesn't exist
        error_log('Message views tracking error: ' . $e->getMessage());
    }
    
    // Get replies
    $db->query('SELECT r.*, 
                       CONCAT(u.first_name, " ", u.last_name) as sender_name,
                       u.user_type as sender_type
                FROM message_replies r 
                LEFT JOIN users u ON r.sender_id = u.id 
                WHERE r.message_id = :message_id 
                ORDER BY r.created_at ASC');
    $db->bind(':message_id', $message_id);
    $replies = $db->resultset();
    
} catch (Exception $e) {
    error_log('View message error: ' . $e->getMessage());
    setFlashMessage('danger', 'An error occurred while loading the message.');
    header('Location: messages.php');
    exit();
}

// Get flash message
$flash = getFlashMessage();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - E-Barangay System</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="assets/css/style.css?v=<?php echo time(); ?>" rel="stylesheet">
</head>
<body>
    <!-- Sidebar Overlay for Mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    
    <div class="dashboard-layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <main class="main-content" id="mainContent">
            <!-- Top Header -->
            <header class="top-header">
                <div class="header-left">
                    <button class="sidebar-toggle" id="sidebarToggle">
                        <i class="bi bi-list"></i>
                    </button>
                    <h1 class="page-title">View Message</h1>
                </div>
                
                <div class="header-right">
                    <a href="messages.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Back to Messages
                    </a>
                </div>
            </header>

            <!-- Message Content -->
            <div class="dashboard-content">
                <!-- Flash Messages -->
                <?php if ($flash): ?>
                <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($flash['message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-12">
                        <div class="message-thread">
                            <!-- Message Header -->
                            <div class="message-thread-header">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h3 class="mb-2"><?php echo htmlspecialchars($message->subject); ?></h3>
                                        <div class="d-flex align-items-center gap-3 mb-2">
                                            <span class="priority-indicator <?php echo $message->priority; ?>">
                                                <div class="message-priority priority-<?php echo $message->priority; ?>"></div>
                                                <?php echo ucfirst($message->priority); ?> Priority
                                            </span>
                                            <span class="badge bg-<?php
                                                echo $message->status === 'unread' ? 'warning' :
                                                    ($message->status === 'read' ? 'info' : 'success');
                                            ?>">
                                                <?php echo ucfirst($message->status); ?>
                                            </span>
                                            <?php if (isset($message->deleted_by_resident) && $message->deleted_by_resident == 1): ?>
                                            <span class="badge bg-secondary">
                                                <i class="bi bi-trash"></i> Deleted by Resident
                                            </span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-muted">
                                            <small>
                                                <i class="bi bi-person"></i> 
                                                From: <?php echo htmlspecialchars($message->sender_name); ?> 
                                                (<?php echo ucfirst($message->sender_type); ?>)
                                                <br>
                                                <i class="bi bi-calendar"></i> 
                                                <?php echo date('F j, Y \a\t g:i A', strtotime($message->created_at)); ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Deleted by Resident Warning (for admins) -->
                            <?php if (isset($message->deleted_by_resident) && $message->deleted_by_resident == 1 && (isAdmin() || isStaff())): ?>
                            <div class="deleted-message-warning" style="
                                background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
                                border: 1px solid #f39c12;
                                border-left: 4px solid #f39c12;
                                border-radius: 8px;
                                padding: 16px;
                                margin-bottom: 24px;
                                box-shadow: 0 2px 8px rgba(243, 156, 18, 0.1);
                                position: relative;
                                z-index: 1000;
                            ">
                                <div style="display: flex; align-items: flex-start; gap: 12px;">
                                    <div style="flex-shrink: 0;">
                                        <i class="bi bi-exclamation-triangle-fill" style="color: #f39c12; font-size: 20px;"></i>
                                    </div>
                                    <div style="flex: 1;">
                                        <h6 style="margin: 0 0 8px 0; color: #856404; font-weight: 600; font-size: 16px;">
                                            <i class="bi bi-trash me-2"></i>Message Deleted by Resident
                                        </h6>
                                        <p style="margin: 0; color: #856404; font-size: 14px; line-height: 1.5;">
                                            This message has been deleted by the resident. Replies are disabled to prevent sending messages to users who have removed this conversation from their view.
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- Message Body -->
                            <div class="message-thread-body">
                                <!-- Original Message -->
                                <div class="message-content message-<?php echo $message->sender_type; ?>">
                                    <div class="message-sender">
                                        <i class="bi bi-<?php echo $message->sender_type === 'admin' ? 'shield-check' : 'person'; ?>"></i>
                                        <?php echo htmlspecialchars($message->sender_name); ?>
                                        <span class="badge bg-<?php echo $message->sender_type === 'admin' ? 'primary' : 'success'; ?> ms-2">
                                            <?php echo ucfirst($message->sender_type); ?>
                                        </span>
                                    </div>
                                    <div class="message-time">
                                        <?php echo date('F j, Y \a\t g:i A', strtotime($message->created_at)); ?>
                                    </div>
                                    <div class="message-text">
                                        <?php echo nl2br(htmlspecialchars($message->message)); ?>
                                    </div>
                                </div>
                                
                                <!-- Replies -->
                                <?php if (!empty($replies)): ?>
                                    <h5 class="mt-4 mb-3">Replies</h5>
                                    <?php foreach ($replies as $reply): ?>
                                    <div class="message-content message-<?php echo $reply->sender_type; ?>">
                                        <div class="message-sender">
                                            <i class="bi bi-<?php echo $reply->sender_type === 'admin' ? 'shield-check' : 'person'; ?>"></i>
                                            <?php echo htmlspecialchars($reply->sender_name); ?>
                                            <span class="badge bg-<?php echo $reply->sender_type === 'admin' ? 'primary' : 'success'; ?> ms-2">
                                                <?php echo ucfirst($reply->sender_type); ?>
                                            </span>
                                        </div>
                                        <div class="message-time">
                                            <?php echo date('F j, Y \a\t g:i A', strtotime($reply->created_at)); ?>
                                        </div>
                                        <div class="message-text">
                                            <?php echo nl2br(htmlspecialchars($reply->reply_text)); ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                
                                <!-- Reply Form -->
                                <?php
                                // Show reply form only if user has permission AND message is not deleted by resident
                                $can_reply = (isAdmin() || isStaff() || $message->sender_id == $current_user['id']);
                                $is_deleted_by_resident = isset($message->deleted_by_resident) && $message->deleted_by_resident == 1;

                                if ($can_reply && !$is_deleted_by_resident):
                                ?>
                                <div class="reply-form">
                                    <h6 class="mb-3">Send Reply</h6>
                                    <form action="send_reply.php" method="POST">
                                        <input type="hidden" name="message_id" value="<?php echo $message->id; ?>">
                                        <div class="mb-3">
                                            <textarea class="form-control" name="reply_text" rows="4"
                                                      placeholder="Type your reply here..." required></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-reply"></i> Send Reply
                                        </button>
                                    </form>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="assets/js/main.js"></script>
    <!-- Sidebar JS -->
    <script src="assets/js/sidebar.js"></script>

    <script>
        // Ensure deleted message warning is never hidden
        document.addEventListener('DOMContentLoaded', function() {
            const deletedWarning = document.querySelector('.deleted-message-warning');
            if (deletedWarning) {
                // Prevent any auto-dismiss functionality
                deletedWarning.style.display = 'block';
                deletedWarning.style.visibility = 'visible';
                deletedWarning.style.opacity = '1';

                // Override any potential hiding attempts
                const observer = new MutationObserver(function(mutations) {
                    mutations.forEach(function(mutation) {
                        if (mutation.type === 'attributes' &&
                            (mutation.attributeName === 'style' || mutation.attributeName === 'class')) {
                            if (deletedWarning.style.display === 'none' ||
                                deletedWarning.style.visibility === 'hidden' ||
                                deletedWarning.style.opacity === '0') {
                                deletedWarning.style.display = 'block';
                                deletedWarning.style.visibility = 'visible';
                                deletedWarning.style.opacity = '1';
                            }
                        }
                    });
                });

                observer.observe(deletedWarning, {
                    attributes: true,
                    attributeFilter: ['style', 'class']
                });
            }
        });
    </script>
</body>
</html>

<?php
$page_title = "Messages";
require_once 'includes/session.php';
require_once 'config/database.php';

// Require login
requireLogin();

// Get current user
$current_user = getCurrentUser();

try {
    $db = new Database();

    // Check if message_views table exists
    $db->query("SHOW TABLES LIKE 'message_views'");
    $views_table_exists = $db->single();

    if ($views_table_exists) {
        // Get user's messages with new reply notification information
        // Filter out messages deleted by residents (unless user is admin)
        $where_clause = '(m.sender_id = :user_id OR m.receiver_id = :user_id)';
        if (!isAdmin() && !isStaff()) {
            $where_clause .= ' AND (m.deleted_by_resident IS NULL OR m.deleted_by_resident = 0)';
        }

        $db->query('SELECT m.*,
                           CONCAT(u.first_name, " ", u.last_name) as sender_name,
                           u.user_type as sender_type,
                           COUNT(r.id) as reply_count,
                           MAX(r.created_at) as latest_reply_date,
                           mv.last_viewed_at,
                           COUNT(CASE
                               WHEN r.created_at > COALESCE(mv.last_viewed_at, "1970-01-01 00:00:00")
                               AND r.sender_id != :user_id
                               THEN 1
                           END) as new_replies_count
                    FROM messages m
                    LEFT JOIN users u ON m.sender_id = u.id
                    LEFT JOIN message_replies r ON m.id = r.message_id
                    LEFT JOIN message_views mv ON m.id = mv.message_id AND mv.user_id = :user_id
                    WHERE ' . $where_clause . '
                    GROUP BY m.id
                    ORDER BY
                        CASE
                            WHEN m.status = "unread" AND m.receiver_id = :user_id THEN 1
                            WHEN COUNT(CASE WHEN r.created_at > COALESCE(mv.last_viewed_at, "1970-01-01 00:00:00") AND r.sender_id != :user_id THEN 1 END) > 0 THEN 2
                            ELSE 3
                        END,
                        GREATEST(m.updated_at, COALESCE(MAX(r.created_at), m.created_at)) DESC');
    } else {
        // Fallback query without message_views table - show all replies from others as "new"
        // Filter out messages deleted by residents (unless user is admin)
        $where_clause = '(m.sender_id = :user_id OR m.receiver_id = :user_id)';
        if (!isAdmin() && !isStaff()) {
            $where_clause .= ' AND (m.deleted_by_resident IS NULL OR m.deleted_by_resident = 0)';
        }

        $db->query('SELECT m.*,
                           CONCAT(u.first_name, " ", u.last_name) as sender_name,
                           u.user_type as sender_type,
                           COUNT(r.id) as reply_count,
                           MAX(r.created_at) as latest_reply_date,
                           NULL as last_viewed_at,
                           COUNT(CASE WHEN r.sender_id != :user_id THEN 1 END) as new_replies_count
                    FROM messages m
                    LEFT JOIN users u ON m.sender_id = u.id
                    LEFT JOIN message_replies r ON m.id = r.message_id
                    WHERE ' . $where_clause . '
                    GROUP BY m.id
                    ORDER BY
                        CASE
                            WHEN m.status = "unread" AND m.receiver_id = :user_id THEN 1
                            WHEN COUNT(CASE WHEN r.sender_id != :user_id THEN 1 END) > 0 THEN 2
                            ELSE 3
                        END,
                        GREATEST(m.updated_at, COALESCE(MAX(r.created_at), m.created_at)) DESC');
    }

    $db->bind(':user_id', $current_user['id']);
    $user_messages = $db->resultset();
    
    // Count unread messages
    $db->query('SELECT COUNT(*) as count FROM messages WHERE receiver_id = :user_id AND status = "unread"');
    $db->bind(':user_id', $current_user['id']);
    $unread_count = $db->single()->count;
    
} catch (Exception $e) {
    error_log('Messages error: ' . $e->getMessage());
    $user_messages = [];
    $unread_count = 0;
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

    <!-- SweetAlert Button Spacing Fix -->
    <style>
        .swal2-actions {
            gap: 15px !important;
            justify-content: center !important;
        }
        .swal2-confirm {
            margin-right: 15px !important;
        }
        .swal2-cancel {
            margin-left: 0 !important;
        }
    </style>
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
                    <h1 class="page-title">Messages</h1>
                </div>
                
                <div class="header-right">
                    <div class="user-menu" onclick="window.location.href='profile.php'" title="Go to Profile">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($current_user['first_name'], 0, 1) . substr($current_user['last_name'], 0, 1)); ?>
                        </div>
                        <div class="user-info">
                            <div class="user-name"><?php echo htmlspecialchars($current_user['first_name'] . ' ' . $current_user['last_name']); ?></div>
                            <div class="user-role"><?php echo ucfirst($current_user['user_type']); ?></div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Messages Content -->
            <div class="dashboard-content">
                <!-- Flash Messages -->
                <?php if ($flash): ?>
                <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($flash['message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <div class="row">
                    <!-- Messages List (Full Width) -->
                    <div class="col-12">
                        <div class="modern-card">
                            <div class="card-header-modern">
                                <h3 class="card-title-modern">
                                    <i class="bi bi-chat-dots"></i>
                                    My Messages
                                    <?php if ($unread_count > 0): ?>
                                    <span class="badge bg-danger ms-2"><?php echo $unread_count; ?> unread</span>
                                    <?php endif; ?>
                                </h3>
                            </div>
                            <div class="card-body-modern">
                                <?php if (!empty($user_messages)): ?>
                                    <div class="messages-list">
                                        <?php foreach ($user_messages as $message): ?>
                                        <div class="message-item <?php
                                            $classes = [];
                                            if ($message->status === 'unread' && $message->receiver_id == $current_user['id']) {
                                                $classes[] = 'unread';
                                            }
                                            if ($message->new_replies_count > 0) {
                                                $classes[] = 'has-new-replies';
                                            }
                                            echo implode(' ', $classes);
                                        ?>" data-message-id="<?php echo $message->id; ?>"
                                        data-debug="total_replies:<?php echo $message->reply_count; ?>,new_replies:<?php echo $message->new_replies_count; ?>,last_viewed:<?php echo $message->last_viewed_at; ?>"
                                        style="<?php if ($message->new_replies_count > 0): ?>border: 3px solid #f44336 !important; background: linear-gradient(135deg, #ffebee 0%, #ffffff 100%) !important;<?php endif; ?>">
                                            <div class="message-header">
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="message-priority priority-<?php echo $message->priority; ?>"></div>
                                                    <h6 class="message-subject mb-0"><?php echo htmlspecialchars($message->subject); ?></h6>

                                                    <!-- New message indicator -->
                                                    <?php if ($message->status === 'unread' && $message->receiver_id == $current_user['id']): ?>
                                                    <span class="badge bg-primary">
                                                        <i class="bi bi-envelope"></i> New
                                                    </span>
                                                    <?php endif; ?>

                                                    <!-- New replies notification badge -->
                                                    <?php if ($message->new_replies_count > 0): ?>
                                                    <span class="badge bg-danger text-white new-reply-badge">
                                                        <i class="bi bi-bell-fill"></i>
                                                        <?php echo $message->new_replies_count; ?>
                                                        <?php echo $message->new_replies_count == 1 ? 'reply' : 'replies'; ?>
                                                    </span>
                                                    <span class="badge bg-warning text-dark ms-1">
                                                        <i class="bi bi-exclamation-triangle-fill"></i> NEW
                                                    </span>
                                                    <?php endif; ?>

                                                    <!-- Deleted by resident indicator (for admins) -->
                                                    <?php if ((isAdmin() || isStaff()) && isset($message->deleted_by_resident) && $message->deleted_by_resident == 1): ?>
                                                    <span class="badge bg-secondary ms-1">
                                                        <i class="bi bi-trash"></i> Deleted by Resident
                                                    </span>
                                                    <?php endif; ?>

                                                    <!-- Debug info (only show when requested) -->
                                                    <?php if (isset($_GET['debug'])): ?>
                                                    <small class="text-muted d-block mt-1">
                                                        [Debug: total_replies=<?php echo $message->reply_count; ?>,
                                                        new_replies=<?php echo $message->new_replies_count; ?>,
                                                        last_viewed=<?php echo $message->last_viewed_at ?? 'never'; ?>,
                                                        user_id=<?php echo $current_user['id']; ?>]
                                                    </small>
                                                    <?php endif; ?>
                                                </div>
                                                <small class="text-muted">
                                                    <?php
                                                    $display_date = $message->latest_reply_date ? $message->latest_reply_date : $message->created_at;
                                                    echo date('M j, Y g:i A', strtotime($display_date));
                                                    ?>
                                                    <?php if ($message->latest_reply_date): ?>
                                                    <span class="text-success">(Last reply)</span>
                                                    <?php endif; ?>
                                                </small>
                                            </div>
                                            <div class="message-meta">
                                                <small class="text-muted">
                                                    <?php if ($message->sender_id == $current_user['id']): ?>
                                                        <i class="bi bi-arrow-right"></i> To: Admin
                                                    <?php else: ?>
                                                        <i class="bi bi-arrow-left"></i> From: <?php echo htmlspecialchars($message->sender_name); ?>
                                                    <?php endif; ?>
                                                </small>
                                            </div>
                                            <div class="message-preview">
                                                <?php echo substr(htmlspecialchars($message->message), 0, 150) . '...'; ?>
                                            </div>
                                            <div class="message-actions">
                                                <?php if (isAdmin() || isStaff()): ?>
                                                <?php if (!isset($message->deleted_by_resident) || $message->deleted_by_resident != 1): ?>
                                                <!-- Show reply button only if message is not deleted by resident -->
                                                <button class="btn btn-sm btn-outline-success reply-message"
                                                        data-message-id="<?php echo $message->id; ?>">
                                                    <i class="bi bi-reply"></i> Reply
                                                </button>
                                                <?php endif; ?>
                                                <?php if (isset($message->deleted_by_resident) && $message->deleted_by_resident == 1): ?>
                                                <!-- Show delete button only for messages deleted by residents -->
                                                <button class="btn btn-sm btn-outline-danger delete-message"
                                                        data-message-id="<?php echo $message->id; ?>"
                                                        data-message-subject="<?php echo htmlspecialchars($message->subject); ?>"
                                                        title="Permanently delete this message">
                                                    <i class="bi bi-trash"></i> Delete
                                                </button>
                                                <?php endif; ?>
                                                <?php else: ?>
                                                <!-- Resident delete button -->
                                                <button class="btn btn-sm btn-outline-danger delete-resident-message"
                                                        data-message-id="<?php echo $message->id; ?>"
                                                        data-message-subject="<?php echo htmlspecialchars($message->subject); ?>">
                                                    <i class="bi bi-trash"></i> Delete
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-5">
                                        <div class="stats-icon primary mx-auto mb-3" style="width: 60px; height: 60px; font-size: 1.5rem;">
                                            <i class="bi bi-chat-dots"></i>
                                        </div>
                                        <h5>No messages yet</h5>
                                        <p class="text-muted">Send your first message to the barangay administration.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Floating Action Button (Residents Only) -->
    <?php
    // Debug: Check user type
    $show_fab = !isAdmin() && !isStaff();
    $user_type = $current_user['user_type'] ?? 'unknown';

    // Show for residents or if user_type is 'resident'
    if ($user_type === 'resident' || $show_fab): ?>
    <button class="fab-button" id="newMessageFab" title="Send New Message"
            style="position: fixed; bottom: 2rem; right: 2rem; width: 60px; height: 60px;
                   background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
                   border: none; border-radius: 50%; color: white; font-size: 1.5rem;
                   cursor: pointer; box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
                   z-index: 1000; display: flex; align-items: center; justify-content: center;">
        <i class="bi bi-plus"></i>
    </button>
    <!-- Debug info -->
    <?php if (isset($_GET['debug'])): ?>
    <div style="position: fixed; top: 10px; right: 10px; background: black; color: white; padding: 10px; z-index: 9999;">
        User Type: <?php echo $user_type; ?><br>
        Show FAB: <?php echo $show_fab ? 'Yes' : 'No'; ?><br>
        isAdmin(): <?php echo isAdmin() ? 'Yes' : 'No'; ?><br>
        isStaff(): <?php echo isStaff() ? 'Yes' : 'No'; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>

    <!-- New Message Modal -->
    <div class="modal fade" id="newMessageModal" tabindex="-1" aria-labelledby="newMessageModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="newMessageModalLabel">
                        <i class="bi bi-envelope-plus"></i>
                        Send New Message
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form action="send_message.php" method="POST" class="needs-validation" novalidate id="newMessageForm">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="modalPriority" class="form-label">
                                    <i class="bi bi-flag"></i> Priority
                                </label>
                                <select class="form-select" id="modalPriority" name="priority" required>
                                    <option value="normal" selected>Normal</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                                <div class="invalid-feedback">
                                    Please select a priority level.
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="modalSubject" class="form-label">
                                    <i class="bi bi-chat-square-text"></i> Subject
                                </label>
                                <input type="text" class="form-control" id="modalSubject" name="subject"
                                       placeholder="Enter message subject" required>
                                <div class="invalid-feedback">
                                    Please enter a subject.
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="modalMessage" class="form-label">
                                <i class="bi bi-chat-dots"></i> Message
                            </label>
                            <textarea class="form-control" id="modalMessage" name="message" rows="8"
                                      placeholder="Type your message here..." required></textarea>
                            <div class="invalid-feedback">
                                Please enter your message.
                            </div>
                            <div class="form-text">
                                <i class="bi bi-info-circle"></i>
                                Your message will be sent to the barangay administration.
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Cancel
                    </button>
                    <button type="submit" form="newMessageForm" class="btn btn-primary">
                        <i class="bi bi-send"></i> Send Message
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Custom JS -->
    <script src="assets/js/main.js"></script>
    <!-- Sidebar JS -->
    <script src="assets/js/sidebar.js"></script>

    <script>
        // Floating Action Button functionality with modern animation
        document.getElementById('newMessageFab')?.addEventListener('click', function(e) {
            const fabButton = this;
            const modalElement = document.getElementById('newMessageModal');
            const modalDialog = modalElement.querySelector('.modal-dialog');

            // Get FAB position for transform origin
            const fabRect = fabButton.getBoundingClientRect();
            const viewportWidth = window.innerWidth;
            const viewportHeight = window.innerHeight;
            const originX = (fabRect.left + fabRect.width / 2) / viewportWidth * 100;
            const originY = (fabRect.top + fabRect.height / 2) / viewportHeight * 100;

            // Set custom transform origin and initial state
            modalDialog.style.transformOrigin = `${originX}% ${originY}%`;
            modalDialog.style.transform = 'scale(0.3)';
            modalDialog.style.opacity = '0';

            // Add FAB click animation
            fabButton.classList.add('clicked');
            setTimeout(() => fabButton.classList.remove('clicked'), 400);

            // Show modal using Bootstrap
            const modal = new bootstrap.Modal(modalElement);
            modal.show();

            // Force animation after modal is shown
            setTimeout(() => {
                modalDialog.style.transform = 'scale(1)';
                modalDialog.style.opacity = '1';
            }, 50);

            // Focus on subject field when modal is shown
            modalElement.addEventListener('shown.bs.modal', function() {
                document.getElementById('modalSubject').focus();
            }, { once: true });

            // Reset transform origin when modal is hidden
            modalElement.addEventListener('hidden.bs.modal', function() {
                modalDialog.style.transformOrigin = '';
                modalDialog.style.transform = '';
                modalDialog.style.opacity = '';
            }, { once: true });
        });

        // Form validation
        document.getElementById('newMessageForm')?.addEventListener('submit', function(e) {
            if (!this.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            this.classList.add('was-validated');
        });

        // Auto-resize textarea
        document.getElementById('modalMessage')?.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = this.scrollHeight + 'px';
        });

        // Make message items clickable to view
        document.querySelectorAll('.message-item').forEach(item => {
            item.addEventListener('click', function(e) {
                // Don't trigger if clicking on action buttons
                if (e.target.closest('.message-actions')) {
                    return;
                }

                const messageId = this.getAttribute('data-message-id');
                window.location.href = `view_message.php?id=${messageId}`;
            });
        });

        // Reply message functionality (for admins)
        document.querySelectorAll('.reply-message').forEach(button => {
            button.addEventListener('click', function(e) {
                e.stopPropagation(); // Prevent message item click
                const messageId = this.getAttribute('data-message-id');
                window.location.href = `view_message.php?id=${messageId}`;
            });
        });

        // Delete message functionality (for admins)
        document.querySelectorAll('.delete-message').forEach(button => {
            button.addEventListener('click', function(e) {
                e.stopPropagation(); // Prevent message item click
                const messageId = this.getAttribute('data-message-id');
                const messageSubject = this.getAttribute('data-message-subject');
                const deleteButton = this;

                // SweetAlert confirmation dialog
                Swal.fire({
                    title: 'Delete Message?',
                    html: `
                        <div class="text-start">
                            <p><strong>Subject:</strong> ${messageSubject}</p>
                            <p class="text-muted">This action cannot be undone and will also delete all replies to this message.</p>
                        </div>
                    `,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: '<i class="bi bi-trash"></i> Yes, Delete',
                    cancelButtonText: '<i class="bi bi-x"></i> Cancel',
                    reverseButtons: true,
                    customClass: {
                        confirmButton: 'btn btn-danger',
                        cancelButton: 'btn btn-secondary'
                    },
                    buttonsStyling: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Show loading state
                        deleteButton.innerHTML = '<i class="bi bi-hourglass-split"></i> Deleting...';
                        deleteButton.disabled = true;

                        // Show loading alert
                        Swal.fire({
                            title: 'Deleting Message...',
                            text: 'Please wait while we delete the message.',
                            icon: 'info',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            showConfirmButton: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });

                        // Redirect to delete handler
                        window.location.href = `delete_message.php?id=${messageId}`;
                    }
                });
            });
        });

        // Delete message functionality (for residents)
        document.querySelectorAll('.delete-resident-message').forEach(button => {
            button.addEventListener('click', function(e) {
                e.stopPropagation(); // Prevent message item click
                const messageId = this.getAttribute('data-message-id');
                const messageSubject = this.getAttribute('data-message-subject');
                const deleteButton = this;

                // SweetAlert confirmation dialog
                Swal.fire({
                    title: 'Delete Message?',
                    html: `
                        <div class="text-start">
                            <p><strong>Subject:</strong> ${messageSubject}</p>
                            <p class="text-muted">This will remove the message from your view. The message will still be visible to administrators for record keeping.</p>
                        </div>
                    `,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: '<i class="bi bi-trash"></i> Yes, Delete',
                    cancelButtonText: '<i class="bi bi-x"></i> Cancel',
                    reverseButtons: true,
                    customClass: {
                        confirmButton: 'btn btn-danger',
                        cancelButton: 'btn btn-secondary'
                    },
                    buttonsStyling: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Show loading state
                        deleteButton.innerHTML = '<i class="bi bi-hourglass-split"></i> Deleting...';
                        deleteButton.disabled = true;

                        // Show loading alert
                        Swal.fire({
                            title: 'Deleting Message...',
                            text: 'Please wait while we remove the message from your view.',
                            icon: 'info',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            showConfirmButton: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });

                        // Redirect to delete handler
                        window.location.href = `delete_resident_message.php?id=${messageId}`;
                    }
                });
            });
        });
    </script>
</body>
</html>

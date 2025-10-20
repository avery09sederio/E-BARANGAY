<?php
$page_title = "Announcements";
require_once 'includes/session.php';
require_once 'config/database.php';

// Require login
requireLogin();

// Get current user
$current_user = getCurrentUser();

try {
    $db = new Database();

    if (isAdmin() || isStaff()) {
        // Admin/Staff: Get all announcements
        $db->query('SELECT a.*,
                           CONCAT(u.first_name, " ", u.last_name) as author_name
                    FROM announcements a
                    LEFT JOIN users u ON a.author_id = u.id
                    ORDER BY a.created_at DESC');
        $announcements = $db->resultset();

        // Get statistics for admin
        $db->query('SELECT
                        COUNT(*) as total,
                        SUM(CASE WHEN status = "published" THEN 1 ELSE 0 END) as published,
                        SUM(CASE WHEN status = "draft" THEN 1 ELSE 0 END) as draft,
                        SUM(CASE WHEN status = "archived" THEN 1 ELSE 0 END) as archived
                    FROM announcements');
        $stats = $db->single();
    } else {
        // Residents: Get published announcements only
        $db->query('SELECT a.*,
                           CONCAT(u.first_name, " ", u.last_name) as author_name
                    FROM announcements a
                    LEFT JOIN users u ON a.author_id = u.id
                    WHERE a.status = "published"
                    ORDER BY a.created_at DESC');
        $announcements = $db->resultset();
        $stats = null;

        // Mark all published announcements as viewed by this resident
        if (!empty($announcements)) {
            // Check if announcement_views table exists
            $db->query("SHOW TABLES LIKE 'announcement_views'");
            $views_table_exists = $db->single();

            if ($views_table_exists) {
                foreach ($announcements as $announcement) {
                    // Insert or update view record for each announcement
                    $db->query('INSERT INTO announcement_views (announcement_id, user_id, viewed_at)
                               VALUES (:announcement_id, :user_id, NOW())
                               ON DUPLICATE KEY UPDATE viewed_at = NOW()');
                    $db->bind(':announcement_id', $announcement->id);
                    $db->bind(':user_id', $current_user['id']);
                    $db->execute();
                }
            }
        }
    }

} catch (Exception $e) {
    error_log('Announcements error: ' . $e->getMessage());
    $announcements = [];
    $stats = null;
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
                    <h1 class="page-title">Announcements</h1>
                </div>
                
                <div class="header-right">
                    <?php if (isAdmin() || isStaff()): ?>
                    <button class="btn btn-gradient-primary btn-enhanced" data-bs-toggle="modal" data-bs-target="#createAnnouncementModal"
                            style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; color: white; font-weight: 600; padding: 0.75rem 1.5rem; border-radius: 12px; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3); transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 0.5rem;"
                            onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 8px 25px rgba(102, 126, 234, 0.4)';"
                            onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 15px rgba(102, 126, 234, 0.3)';">
                        <i class="bi bi-plus-circle-fill"></i>
                        <span>Create Announcement</span>
                    </button>
                    <?php endif; ?>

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

            <!-- Announcements Content -->
            <div class="dashboard-content">
                <!-- Flash Messages -->
                <?php if ($flash): ?>
                <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($flash['message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                



                <!-- Announcements List -->
                <?php if (!empty($announcements)): ?>
                    <?php if (isAdmin() || isStaff()): ?>
                    <!-- Admin Table View -->
                    <div class="modern-card">
                        <div class="card-header-modern">
                            <h3 class="card-title-modern">
                                <i class="bi bi-list-ul"></i>
                                All Announcements
                            </h3>
                        </div>
                        <div class="card-body-modern">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Title</th>
                                            <th>Author</th>
                                            <th>Status</th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($announcements as $announcement): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($announcement->title); ?></strong>
                                                <br>
                                                <small class="text-muted">
                                                    <?php echo substr(htmlspecialchars($announcement->content), 0, 100) . '...'; ?>
                                                </small>
                                            </td>
                                            <td><?php echo htmlspecialchars($announcement->author_name ?? 'Unknown'); ?></td>
                                            <td>
                                                <span class="badge bg-<?php
                                                    echo $announcement->status === 'published' ? 'success' :
                                                        ($announcement->status === 'draft' ? 'warning' : 'secondary');
                                                ?>">
                                                    <?php echo ucfirst($announcement->status); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small><?php echo date('M j, Y', strtotime($announcement->created_at)); ?></small>
                                                <br>
                                                <small class="text-muted"><?php echo date('g:i A', strtotime($announcement->created_at)); ?></small>
                                            </td>
                                            <td>
                                                <div class="action-buttons-group" style="display: flex; gap: 0.5rem; justify-content: center; align-items: center;">
                                                    <button class="btn-action btn-action-edit edit-btn"
                                                            data-announcement-id="<?php echo $announcement->id; ?>"
                                                            title="Edit Announcement"
                                                            style="width: 36px; height: 36px; border-radius: 8px; border: none; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; cursor: pointer; transition: all 0.3s ease;">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </button>

                                                    <?php if ($announcement->status === 'draft'): ?>
                                                    <button class="btn-action btn-action-publish publish-btn"
                                                            data-announcement-id="<?php echo $announcement->id; ?>"
                                                            title="Publish Announcement"
                                                            style="width: 36px; height: 36px; border-radius: 8px; border: none; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; cursor: pointer; transition: all 0.3s ease;">
                                                        <i class="bi bi-check-circle-fill"></i>
                                                    </button>
                                                    <?php elseif ($announcement->status === 'published'): ?>
                                                    <button class="btn-action btn-action-archive archive-btn"
                                                            data-announcement-id="<?php echo $announcement->id; ?>"
                                                            title="Archive Announcement"
                                                            style="width: 36px; height: 36px; border-radius: 8px; border: none; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); color: white; cursor: pointer; transition: all 0.3s ease;">
                                                        <i class="bi bi-archive-fill"></i>
                                                    </button>
                                                    <?php endif; ?>

                                                    <button class="btn-action btn-action-delete delete-btn"
                                                            data-announcement-id="<?php echo $announcement->id; ?>"
                                                            data-announcement-title="<?php echo htmlspecialchars($announcement->title); ?>"
                                                            title="Delete Announcement"
                                                            style="width: 36px; height: 36px; border-radius: 8px; border: none; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%); color: white; cursor: pointer; transition: all 0.3s ease;">
                                                        <i class="bi bi-trash3-fill"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                    <!-- Resident Card View -->
                    <div class="row">
                        <?php foreach ($announcements as $announcement): ?>
                        <div class="col-12 mb-4">
                            <div class="modern-card announcement-card">
                                <div class="card-body-modern">
                                    <div class="d-flex align-items-start gap-3">
                                        <div class="flex-shrink-0">
                                            <div class="stats-icon primary" style="width: 50px; height: 50px; font-size: 1.2rem;">
                                                <i class="bi bi-megaphone"></i>
                                            </div>
                                        </div>
                                        <div class="flex-grow-1">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <h4 class="announcement-title mb-0"><?php echo htmlspecialchars($announcement->title); ?></h4>
                                                <small class="text-muted">
                                                    <i class="bi bi-calendar3"></i>
                                                    <?php echo date('M j, Y', strtotime($announcement->created_at)); ?>
                                                </small>
                                            </div>

                                            <div class="announcement-meta mb-3">
                                                <small class="text-muted">
                                                    <i class="bi bi-person"></i>
                                                    By: <?php echo htmlspecialchars($announcement->author_name ?? 'Barangay Admin'); ?>
                                                    <span class="mx-2">•</span>
                                                    <i class="bi bi-clock"></i>
                                                    <?php echo date('g:i A', strtotime($announcement->created_at)); ?>
                                                </small>
                                            </div>

                                            <div class="announcement-content">
                                                <?php echo nl2br(htmlspecialchars($announcement->content)); ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="modern-card">
                        <div class="card-body-modern">
                            <div class="text-center py-5">
                                <div class="stats-icon primary mx-auto mb-3" style="width: 80px; height: 80px; font-size: 2rem;">
                                    <i class="bi bi-megaphone"></i>
                                </div>
                                <h4>No Announcements Yet</h4>
                                <p class="text-muted mb-0">There are currently no announcements to display. Check back later for updates from your barangay administration.</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Create Announcement Modal -->
    <?php if (isAdmin() || isStaff()): ?>
    <div class="modal fade" id="createAnnouncementModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create New Announcement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="create_announcement.php" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="title" class="form-label">Title</label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>
                        <div class="mb-3">
                            <label for="content" class="form-label">Content</label>
                            <textarea class="form-control" id="content" name="content" rows="8" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="draft">Save as Draft</option>
                                <option value="published">Publish Immediately</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create Announcement</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Custom JS -->
    <script src="assets/js/main.js"></script>
    <!-- Sidebar JS -->
    <script src="assets/js/sidebar.js"></script>

    <?php if (isAdmin() || isStaff()): ?>
    <script>
        // Edit announcement functionality
        document.querySelectorAll('.edit-btn').forEach(button => {
            button.addEventListener('click', function() {
                const announcementId = this.getAttribute('data-announcement-id');
                window.location.href = `edit_announcement.php?id=${announcementId}`;
            });
        });

        // Publish announcement functionality
        document.querySelectorAll('.publish-btn').forEach(button => {
            button.addEventListener('click', function() {
                const announcementId = this.getAttribute('data-announcement-id');

                Swal.fire({
                    title: 'Publish Announcement?',
                    text: 'This will make the announcement visible to all residents.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#28a745',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: '<i class="bi bi-check"></i> Yes, Publish',
                    cancelButtonText: '<i class="bi bi-x"></i> Cancel',
                    customClass: {
                        confirmButton: 'btn btn-success',
                        cancelButton: 'btn btn-secondary'
                    },
                    buttonsStyling: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = `update_announcement_status.php?id=${announcementId}&status=published`;
                    }
                });
            });
        });

        // Archive announcement functionality
        document.querySelectorAll('.archive-btn').forEach(button => {
            button.addEventListener('click', function() {
                const announcementId = this.getAttribute('data-announcement-id');

                Swal.fire({
                    title: 'Archive Announcement?',
                    text: 'This will hide the announcement from residents.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#ffc107',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: '<i class="bi bi-archive"></i> Yes, Archive',
                    cancelButtonText: '<i class="bi bi-x"></i> Cancel',
                    customClass: {
                        confirmButton: 'btn btn-warning',
                        cancelButton: 'btn btn-secondary'
                    },
                    buttonsStyling: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = `update_announcement_status.php?id=${announcementId}&status=archived`;
                    }
                });
            });
        });

        // Delete announcement functionality
        document.querySelectorAll('.delete-btn').forEach(button => {
            button.addEventListener('click', function() {
                const announcementId = this.getAttribute('data-announcement-id');
                const announcementTitle = this.getAttribute('data-announcement-title');

                Swal.fire({
                    title: 'Delete Announcement?',
                    html: `
                        <div class="text-start">
                            <p><strong>Title:</strong> ${announcementTitle}</p>
                            <p class="text-muted">This action cannot be undone.</p>
                        </div>
                    `,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: '<i class="bi bi-trash"></i> Yes, Delete',
                    cancelButtonText: '<i class="bi bi-x"></i> Cancel',
                    customClass: {
                        confirmButton: 'btn btn-danger',
                        cancelButton: 'btn btn-secondary'
                    },
                    buttonsStyling: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = `delete_announcement.php?id=${announcementId}`;
                    }
                });
            });
        });
    </script>
    <?php endif; ?>
</body>
</html>

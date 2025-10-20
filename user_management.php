<?php
$page_title = "User Management";
require_once 'includes/session.php';
require_once 'config/database.php';

// Require admin access
requireAdmin();

// Get current user
$current_user = getCurrentUser();

try {
    $db = new Database();
    
    // Get all users with their registration status
    $db->query('SELECT u.*, 
                       DATE_FORMAT(u.created_at, "%M %d, %Y at %h:%i %p") as formatted_created_at,
                       DATE_FORMAT(u.updated_at, "%M %d, %Y at %h:%i %p") as formatted_updated_at
                FROM users u 
                WHERE u.user_type = "resident"
                ORDER BY 
                    CASE u.status 
                        WHEN "pending" THEN 1 
                        WHEN "active" THEN 2 
                        WHEN "rejected" THEN 3 
                        WHEN "inactive" THEN 4 
                        ELSE 5 
                    END,
                    u.created_at DESC');
    $users = $db->resultset();
    
    // Get counts for dashboard stats
    $db->query('SELECT 
                    COUNT(*) as total_users,
                    SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) as pending_users,
                    SUM(CASE WHEN status = "active" THEN 1 ELSE 0 END) as active_users,
                    SUM(CASE WHEN status = "rejected" THEN 1 ELSE 0 END) as rejected_users,
                    SUM(CASE WHEN status = "inactive" THEN 1 ELSE 0 END) as inactive_users
                FROM users 
                WHERE user_type = "resident"');
    $stats = $db->single();
    
} catch (Exception $e) {
    error_log('User management error: ' . $e->getMessage());
    setFlashMessage('danger', 'An error occurred while loading users.');
    $users = [];
    $stats = (object)['total_users' => 0, 'pending_users' => 0, 'active_users' => 0, 'rejected_users' => 0, 'inactive_users' => 0];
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
    <link href="assets/css/style.css" rel="stylesheet">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .btn-action:active {
            transform: translateY(0);
        }

        .action-buttons-group .btn-action {
            transition: all 0.3s ease;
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
                    <h1 class="page-title">User Management</h1>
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

            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <!-- Flash Messages -->
                <?php if ($flash): ?>
                <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($flash['message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>



                <!-- Users Table -->
                <div class="modern-card">
                    <div class="card-header-modern">
                        <div class="d-flex justify-content-between align-items-center">
                            <h3 class="card-title-modern">
                                <i class="bi bi-people"></i>
                                Resident Users
                            </h3>
                            <div class="d-flex gap-2">
                                <button class="btn btn-outline-secondary btn-sm" onclick="filterUsers('all')">
                                    All (<?php echo $stats->total_users; ?>)
                                </button>
                                <button class="btn btn-outline-warning btn-sm" onclick="filterUsers('pending')">
                                    Pending (<?php echo $stats->pending_users; ?>)
                                </button>
                                <button class="btn btn-outline-success btn-sm" onclick="filterUsers('active')">
                                    Active (<?php echo $stats->active_users; ?>)
                                </button>
                                <button class="btn btn-outline-danger btn-sm" onclick="filterUsers('rejected')">
                                    Rejected (<?php echo $stats->rejected_users; ?>)
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body-modern">
                        <?php if (empty($users)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-people text-muted" style="font-size: 3rem;"></i>
                            <h5 class="text-muted mt-3">No users found</h5>
                            <p class="text-muted">No resident users have registered yet.</p>
                        </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>User</th>
                                        <th>Contact Info</th>
                                        <th>Address</th>
                                        <th>Status</th>
                                        <th>Registered</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                    <tr class="user-row" data-status="<?php echo $user->status; ?>">
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-circle me-3">
                                                    <?php echo strtoupper(substr($user->first_name, 0, 1) . substr($user->last_name, 0, 1)); ?>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0"><?php echo htmlspecialchars($user->first_name . ' ' . $user->last_name); ?></h6>
                                                    <small class="text-muted"><?php echo htmlspecialchars($user->email); ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div>
                                                <small class="d-block">
                                                    <i class="bi bi-telephone me-1"></i>
                                                    <?php echo htmlspecialchars($user->phone ?? 'N/A'); ?>
                                                </small>
                                                <small class="text-muted">
                                                    <i class="bi bi-envelope me-1"></i>
                                                    <?php echo htmlspecialchars($user->email); ?>
                                                </small>
                                            </div>
                                        </td>
                                        <td>
                                            <small><?php echo htmlspecialchars($user->address ?? 'N/A'); ?></small>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $user->status === 'active' ? 'success' : 
                                                    ($user->status === 'pending' ? 'warning' : 
                                                    ($user->status === 'rejected' ? 'danger' : 'secondary')); 
                                            ?>">
                                                <?php echo ucfirst($user->status); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small class="text-muted"><?php echo $user->formatted_created_at; ?></small>
                                        </td>
                                        <td>
                                            <div class="action-buttons-group" style="display: flex; gap: 0.5rem; justify-content: center; align-items: center;">
                                                <!-- View button (always available) -->
                                                <button class="btn-action btn-action-view view-user-btn"
                                                        data-user-id="<?php echo $user->id; ?>"
                                                        title="View Details"
                                                        style="width: 36px; height: 36px; border-radius: 8px; border: none; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; cursor: pointer; transition: all 0.3s ease;">
                                                    <i class="bi bi-eye-fill"></i>
                                                </button>

                                                <?php if ($user->status === 'pending'): ?>
                                                <!-- Approve button -->
                                                <button class="btn-action btn-action-approve approve-user-btn"
                                                        data-user-id="<?php echo $user->id; ?>"
                                                        data-user-name="<?php echo htmlspecialchars($user->first_name . ' ' . $user->last_name); ?>"
                                                        title="Approve User"
                                                        style="width: 36px; height: 36px; border-radius: 8px; border: none; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; cursor: pointer; transition: all 0.3s ease;">
                                                    <i class="bi bi-check-circle-fill"></i>
                                                </button>
                                                <!-- Reject button -->
                                                <button class="btn-action btn-action-reject reject-user-btn"
                                                        data-user-id="<?php echo $user->id; ?>"
                                                        data-user-name="<?php echo htmlspecialchars($user->first_name . ' ' . $user->last_name); ?>"
                                                        title="Reject User"
                                                        style="width: 36px; height: 36px; border-radius: 8px; border: none; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%); color: white; cursor: pointer; transition: all 0.3s ease;">
                                                    <i class="bi bi-x-circle-fill"></i>
                                                </button>

                                                <?php elseif ($user->status === 'active'): ?>
                                                <!-- Deactivate button -->
                                                <button class="btn-action btn-action-deactivate deactivate-user-btn"
                                                        data-user-id="<?php echo $user->id; ?>"
                                                        data-user-name="<?php echo htmlspecialchars($user->first_name . ' ' . $user->last_name); ?>"
                                                        title="Deactivate User"
                                                        style="width: 36px; height: 36px; border-radius: 8px; border: none; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%); color: white; cursor: pointer; transition: all 0.3s ease;">
                                                    <i class="bi bi-pause-circle-fill"></i>
                                                </button>

                                                <?php elseif ($user->status === 'inactive'): ?>
                                                <!-- Activate button -->
                                                <button class="btn-action btn-action-activate activate-user-btn"
                                                        data-user-id="<?php echo $user->id; ?>"
                                                        data-user-name="<?php echo htmlspecialchars($user->first_name . ' ' . $user->last_name); ?>"
                                                        title="Activate User"
                                                        style="width: 36px; height: 36px; border-radius: 8px; border: none; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; cursor: pointer; transition: all 0.3s ease;">
                                                    <i class="bi bi-play-circle-fill"></i>
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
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
        // Filter users by status
        function filterUsers(status) {
            const rows = document.querySelectorAll('.user-row');
            const buttons = document.querySelectorAll('.card-header .btn');

            // Reset button states
            buttons.forEach(btn => {
                btn.classList.remove('btn-primary');
                btn.classList.add('btn-outline-secondary', 'btn-outline-warning', 'btn-outline-success', 'btn-outline-danger');
            });

            // Highlight active filter
            event.target.classList.remove('btn-outline-secondary', 'btn-outline-warning', 'btn-outline-success', 'btn-outline-danger');
            event.target.classList.add('btn-primary');

            rows.forEach(row => {
                if (status === 'all' || row.dataset.status === status) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        // View user details
        document.querySelectorAll('.view-user-btn').forEach(button => {
            button.addEventListener('click', function() {
                const userId = this.getAttribute('data-user-id');
                window.location.href = `view_user.php?id=${userId}`;
            });
        });

        // Approve user
        document.querySelectorAll('.approve-user-btn').forEach(button => {
            button.addEventListener('click', function() {
                const userId = this.getAttribute('data-user-id');
                const userName = this.getAttribute('data-user-name');

                Swal.fire({
                    title: 'Approve User?',
                    html: `
                        <div class="text-start">
                            <p><strong>User:</strong> ${userName}</p>
                            <p class="text-muted">This will activate the user account and allow them to access the system.</p>
                        </div>
                    `,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#28a745',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: '<i class="bi bi-check"></i> Yes, Approve',
                    cancelButtonText: '<i class="bi bi-x"></i> Cancel',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = `manage_user_status.php?action=approve&id=${userId}`;
                    }
                });
            });
        });

        // Reject user
        document.querySelectorAll('.reject-user-btn').forEach(button => {
            button.addEventListener('click', function() {
                const userId = this.getAttribute('data-user-id');
                const userName = this.getAttribute('data-user-name');

                Swal.fire({
                    title: 'Reject User?',
                    html: `
                        <div class="text-start">
                            <p><strong>User:</strong> ${userName}</p>
                            <p class="text-muted">This will reject the user registration. They will not be able to access the system.</p>
                        </div>
                    `,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: '<i class="bi bi-x"></i> Yes, Reject',
                    cancelButtonText: '<i class="bi bi-arrow-left"></i> Cancel',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = `manage_user_status.php?action=reject&id=${userId}`;
                    }
                });
            });
        });

        // Deactivate user
        document.querySelectorAll('.deactivate-user-btn').forEach(button => {
            button.addEventListener('click', function() {
                const userId = this.getAttribute('data-user-id');
                const userName = this.getAttribute('data-user-name');

                Swal.fire({
                    title: 'Deactivate User?',
                    html: `
                        <div class="text-start">
                            <p><strong>User:</strong> ${userName}</p>
                            <p class="text-muted">This will temporarily disable the user account. They will not be able to log in.</p>
                        </div>
                    `,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#ffc107',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: '<i class="bi bi-pause"></i> Yes, Deactivate',
                    cancelButtonText: '<i class="bi bi-x"></i> Cancel',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = `manage_user_status.php?action=deactivate&id=${userId}`;
                    }
                });
            });
        });

        // Activate user
        document.querySelectorAll('.activate-user-btn').forEach(button => {
            button.addEventListener('click', function() {
                const userId = this.getAttribute('data-user-id');
                const userName = this.getAttribute('data-user-name');

                Swal.fire({
                    title: 'Activate User?',
                    html: `
                        <div class="text-start">
                            <p><strong>User:</strong> ${userName}</p>
                            <p class="text-muted">This will reactivate the user account and allow them to log in again.</p>
                        </div>
                    `,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#28a745',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: '<i class="bi bi-play"></i> Yes, Activate',
                    cancelButtonText: '<i class="bi bi-x"></i> Cancel',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = `manage_user_status.php?action=activate&id=${userId}`;
                    }
                });
            });
        });
    </script>
</body>
</html>

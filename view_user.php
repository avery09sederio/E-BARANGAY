<?php
$page_title = "View User Details";
require_once 'includes/session.php';
require_once 'config/database.php';

// Require admin access
requireAdmin();

// Get current user for sidebar
$current_user = getCurrentUser();

// Get user ID
$user_id = (int)($_GET['id'] ?? 0);

if (!$user_id) {
    setFlashMessage('danger', 'Invalid user ID.');
    header('Location: user_management.php');
    exit();
}

// Initialize variables for sidebar
$user = null;
$activity = null;

try {
    $db = new Database();
    
    // Get user details
    $db->query('SELECT u.*, 
                       DATE_FORMAT(u.created_at, "%M %d, %Y at %h:%i %p") as formatted_created_at,
                       DATE_FORMAT(u.updated_at, "%M %d, %Y at %h:%i %p") as formatted_updated_at
                FROM users u 
                WHERE u.id = :user_id AND u.user_type = "resident"');
    $db->bind(':user_id', $user_id);
    $user = $db->single();
    
    if (!$user) {
        setFlashMessage('danger', 'User not found.');
        header('Location: user_management.php');
        exit();
    }
    
    // Get user activity stats
    $db->query('SELECT
                    COUNT(DISTINCT m.id) as total_messages,
                    COUNT(DISTINCT sr.id) as total_schedule_requests,
                    COUNT(DISTINCT CASE WHEN sr.status = "approved" THEN sr.id END) as approved_requests,
                    COUNT(DISTINCT CASE WHEN sr.status = "pending" THEN sr.id END) as pending_requests
                FROM users u
                LEFT JOIN messages m ON (m.sender_id = u.id OR m.receiver_id = u.id)
                LEFT JOIN schedule_requests sr ON sr.user_id = u.id
                WHERE u.id = :user_id');
    $db->bind(':user_id', $user_id);
    $activity = $db->single();

    // Ensure activity data has default values
    if (!$activity) {
        $activity = (object)[
            'total_messages' => 0,
            'total_schedule_requests' => 0,
            'approved_requests' => 0,
            'pending_requests' => 0
        ];
    }

} catch (Exception $e) {
    error_log('View user error: ' . $e->getMessage());
    setFlashMessage('danger', 'An error occurred while loading user details.');
    header('Location: user_management.php');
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
    <link href="assets/css/style.css" rel="stylesheet">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
                    <h1 class="page-title">User Details</h1>
                </div>
                
                <div class="header-right">
                    <div class="d-flex align-items-center gap-3">
                        <a href="user_management.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Back to User Management
                        </a>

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

                <div class="row">
                    <!-- User Information -->
                    <div class="col-lg-8">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white border-bottom">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">
                                        <i class="bi bi-person me-2"></i>User Information
                                    </h5>
                                    <span class="badge bg-<?php
                                        echo ($user && $user->status === 'active') ? 'success' :
                                            (($user && $user->status === 'pending') ? 'warning' :
                                            (($user && $user->status === 'rejected') ? 'danger' : 'secondary'));
                                    ?> fs-6">
                                        <?php echo $user ? ucfirst($user->status) : 'Unknown'; ?>
                                    </span>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label text-muted">First Name</label>
                                            <p class="mb-0"><?php echo $user ? htmlspecialchars($user->first_name) : 'N/A'; ?></p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label text-muted">Last Name</label>
                                            <p class="mb-0"><?php echo $user ? htmlspecialchars($user->last_name) : 'N/A'; ?></p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label text-muted">Email Address</label>
                                            <p class="mb-0">
                                                <i class="bi bi-envelope me-2"></i>
                                                <?php echo $user ? htmlspecialchars($user->email) : 'N/A'; ?>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label text-muted">Phone Number</label>
                                            <p class="mb-0">
                                                <i class="bi bi-telephone me-2"></i>
                                                <?php echo $user ? htmlspecialchars($user->phone ?? 'Not provided') : 'N/A'; ?>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="mb-3">
                                            <label class="form-label text-muted">Address</label>
                                            <p class="mb-0">
                                                <i class="bi bi-geo-alt me-2"></i>
                                                <?php echo $user ? htmlspecialchars($user->address ?? 'Not provided') : 'N/A'; ?>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label text-muted">Registration Date</label>
                                            <p class="mb-0">
                                                <i class="bi bi-calendar me-2"></i>
                                                <?php echo $user ? $user->formatted_created_at : 'N/A'; ?>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label text-muted">Last Updated</label>
                                            <p class="mb-0">
                                                <i class="bi bi-clock me-2"></i>
                                                <?php echo $user ? $user->formatted_updated_at : 'N/A'; ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Activity Summary & Actions -->
                    <div class="col-lg-4">
                        <!-- Activity Summary -->
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-white border-bottom">
                                <h6 class="mb-0">
                                    <i class="bi bi-activity me-2"></i>Activity Summary
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="text-muted">Messages</span>
                                    <span class="badge bg-primary"><?php echo $activity ? $activity->total_messages : 0; ?></span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="text-muted">Schedule Requests</span>
                                    <span class="badge bg-info"><?php echo $activity ? $activity->total_schedule_requests : 0; ?></span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="text-muted">Approved Requests</span>
                                    <span class="badge bg-success"><?php echo $activity ? $activity->approved_requests : 0; ?></span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-muted">Pending Requests</span>
                                    <span class="badge bg-warning"><?php echo $activity ? $activity->pending_requests : 0; ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white border-bottom">
                                <h6 class="mb-0">
                                    <i class="bi bi-gear me-2"></i>Actions
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <?php if ($user && $user->status === 'pending'): ?>
                                    <button class="btn btn-success approve-user-btn"
                                            data-user-id="<?php echo $user->id; ?>"
                                            data-user-name="<?php echo htmlspecialchars($user->first_name . ' ' . $user->last_name); ?>">
                                        <i class="bi bi-check me-2"></i>Approve User
                                    </button>
                                    <button class="btn btn-danger reject-user-btn"
                                            data-user-id="<?php echo $user->id; ?>"
                                            data-user-name="<?php echo htmlspecialchars($user->first_name . ' ' . $user->last_name); ?>">
                                        <i class="bi bi-x me-2"></i>Reject User
                                    </button>
                                    <?php elseif ($user && $user->status === 'active'): ?>
                                    <button class="btn btn-warning deactivate-user-btn"
                                            data-user-id="<?php echo $user->id; ?>"
                                            data-user-name="<?php echo htmlspecialchars($user->first_name . ' ' . $user->last_name); ?>">
                                        <i class="bi bi-pause me-2"></i>Deactivate User
                                    </button>
                                    <?php elseif ($user && $user->status === 'inactive'): ?>
                                    <button class="btn btn-success activate-user-btn"
                                            data-user-id="<?php echo $user->id; ?>"
                                            data-user-name="<?php echo htmlspecialchars($user->first_name . ' ' . $user->last_name); ?>">
                                        <i class="bi bi-play me-2"></i>Activate User
                                    </button>
                                    <?php elseif (!$user): ?>
                                    <div class="alert alert-warning">
                                        <i class="bi bi-exclamation-triangle me-2"></i>
                                        User data not available.
                                    </div>
                                    <?php else: ?>
                                    <div class="alert alert-info">
                                        <i class="bi bi-info-circle me-2"></i>
                                        No actions available for this user status.
                                    </div>
                                    <?php endif; ?>
                                </div>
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

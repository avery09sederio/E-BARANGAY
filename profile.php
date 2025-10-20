<?php
$page_title = "Profile";
require_once 'includes/session.php';
require_once 'config/database.php';

// Require login
requireLogin();

// Get current user
$current_user = getCurrentUser();

// Get complete user data from database for profile display
try {
    $db = new Database();
    $db->query('SELECT id, username, email, first_name, last_name, phone, address, user_type, status, created_at, updated_at
                FROM users WHERE id = :user_id');
    $db->bind(':user_id', $current_user['id']);
    $user_data = $db->single();

    if ($user_data) {
        // Merge session data with database data
        $current_user = array_merge($current_user, (array)$user_data);
    }
} catch (Exception $e) {
    error_log('Error fetching user data: ' . $e->getMessage());
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'change_password') {
        // Handle password change
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        $errors = [];
        
        // Validate input
        if (empty($current_password)) {
            $errors[] = 'Current password is required.';
        }
        
        if (empty($new_password)) {
            $errors[] = 'New password is required.';
        } elseif (strlen($new_password) < 6) {
            $errors[] = 'New password must be at least 6 characters long.';
        }
        
        if ($new_password !== $confirm_password) {
            $errors[] = 'New password and confirmation do not match.';
        }
        
        // Verify current password
        if (empty($errors)) {
            try {
                $db = new Database();
                $db->query('SELECT password FROM users WHERE id = :user_id');
                $db->bind(':user_id', $current_user['id']);
                $user_data = $db->single();
                
                if (!$user_data || !password_verify($current_password, $user_data->password)) {
                    $errors[] = 'Current password is incorrect.';
                }
            } catch (Exception $e) {
                $errors[] = 'Error verifying current password.';
            }
        }
        
        if (empty($errors)) {
            try {
                $db = new Database();
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                
                $db->query('UPDATE users SET password = :password, updated_at = NOW() WHERE id = :user_id');
                $db->bind(':password', $hashed_password);
                $db->bind(':user_id', $current_user['id']);
                
                if ($db->execute()) {
                    setFlashMessage('success', 'Password changed successfully!');
                    header('Location: profile.php');
                    exit();
                } else {
                    setFlashMessage('danger', 'Failed to change password. Please try again.');
                }
            } catch (Exception $e) {
                error_log('Password change error: ' . $e->getMessage());
                setFlashMessage('danger', 'An error occurred while changing your password.');
            }
        } else {
            setFlashMessage('danger', implode('<br>', $errors));
        }
    }
}

// Get updated user data
$current_user = getCurrentUser();

// Get complete updated user data from database
try {
    $db = new Database();
    $db->query('SELECT id, username, email, first_name, last_name, phone, address, user_type, status, created_at, updated_at
                FROM users WHERE id = :user_id');
    $db->bind(':user_id', $current_user['id']);
    $user_data = $db->single();

    if ($user_data) {
        // Merge session data with database data
        $current_user = array_merge($current_user, (array)$user_data);
    }
} catch (Exception $e) {
    error_log('Error fetching updated user data: ' . $e->getMessage());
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
                    <h1 class="page-title">My Profile</h1>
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

            <!-- Profile Content -->
            <div class="dashboard-content">
                <!-- Flash Messages -->
                <?php if ($flash): ?>
                <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show" role="alert">
                    <?php echo $flash['message']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <div class="row">
                    <!-- Profile Information -->
                    <div class="col-lg-8">
                        <div class="modern-card">
                            <div class="card-header-modern">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h3 class="card-title-modern">
                                        <i class="bi bi-person"></i>
                                        Profile Information
                                    </h3>
                                    <button type="button" class="btn btn-warning" id="changePasswordBtn">
                                        <i class="bi bi-key me-1"></i>Change Password
                                    </button>
                                </div>
                            </div>
                            <div class="card-body-modern">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">
                                            <i class="bi bi-person me-1"></i>First Name
                                        </label>
                                        <div class="form-control-plaintext bg-light p-3 rounded">
                                            <?php echo htmlspecialchars($current_user['first_name']); ?>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">
                                            <i class="bi bi-person me-1"></i>Last Name
                                        </label>
                                        <div class="form-control-plaintext bg-light p-3 rounded">
                                            <?php echo htmlspecialchars($current_user['last_name']); ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">
                                        <i class="bi bi-envelope me-1"></i>Email Address
                                    </label>
                                    <div class="form-control-plaintext bg-light p-3 rounded">
                                        <?php echo htmlspecialchars($current_user['email']); ?>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">
                                        <i class="bi bi-telephone me-1"></i>Phone Number
                                    </label>
                                    <div class="form-control-plaintext bg-light p-3 rounded">
                                        <?php echo htmlspecialchars($current_user['phone'] ?? 'Not provided'); ?>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">
                                        <i class="bi bi-geo-alt me-1"></i>Address
                                    </label>
                                    <div class="form-control-plaintext bg-light p-3 rounded" style="min-height: 80px;">
                                        <?php echo htmlspecialchars($current_user['address'] ?? 'Not provided'); ?>
                                    </div>
                                </div>

                                <div class="alert alert-info d-flex align-items-center" role="alert">
                                    <i class="bi bi-info-circle me-2"></i>
                                    <div>
                                        <strong>Note:</strong> To update your profile information, please contact the administrator.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Account Details -->
                    <div class="col-lg-4">
                        <!-- Account Details -->
                        <div class="modern-card">
                            <div class="card-header-modern">
                                <h6 class="mb-0">
                                    <i class="bi bi-info-circle me-2"></i>Account Details
                                </h6>
                            </div>
                            <div class="card-body-modern">
                                <div class="mb-3">
                                    <small class="text-muted">User Type</small>
                                    <p class="mb-0 fw-semibold"><?php echo ucfirst($current_user['user_type']); ?></p>
                                </div>
                                <div class="mb-3">
                                    <small class="text-muted">Account Status</small>
                                    <p class="mb-0">
                                        <?php
                                        $status = isset($current_user['status']) ? $current_user['status'] : 'active';
                                        $badge_color = $status === 'active' ? 'success' : 'warning';
                                        ?>
                                        <span class="badge bg-<?php echo $badge_color; ?>">
                                            <?php echo ucfirst($status); ?>
                                        </span>
                                    </p>
                                </div>
                                <div class="mb-3">
                                    <small class="text-muted">Member Since</small>
                                    <p class="mb-0">
                                        <?php
                                        if (isset($current_user['created_at']) && $current_user['created_at']) {
                                            echo date('F j, Y', strtotime($current_user['created_at']));
                                        } else {
                                            echo 'Not available';
                                        }
                                        ?>
                                    </p>
                                </div>
                                <div class="mb-4">
                                    <small class="text-muted">Last Updated</small>
                                    <p class="mb-0">
                                        <?php
                                        if (isset($current_user['updated_at']) && $current_user['updated_at']) {
                                            echo date('F j, Y g:i A', strtotime($current_user['updated_at']));
                                        } else {
                                            echo 'Not available';
                                        }
                                        ?>
                                    </p>
                                </div>

                                <!-- Security Section -->
                                <div class="border-top pt-3">
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="bi bi-shield-check text-success me-2"></i>
                                        <small class="text-muted">Account Security</small>
                                    </div>
                                    <p class="small text-muted mb-0">
                                        Your account is protected with secure password encryption.
                                        Use the "Change Password" button to update your password when needed.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Change Password Modal -->
    <div class="modal fade" id="changePasswordModal" tabindex="-1" aria-labelledby="changePasswordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="changePasswordModalLabel">
                        <i class="bi bi-shield-lock me-2"></i>Change Password
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" class="needs-validation" novalidate id="passwordForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="change_password">

                        <div class="mb-3">
                            <label for="current_password" class="form-label">
                                <i class="bi bi-lock me-1"></i>Current Password
                            </label>
                            <input type="password" class="form-control" id="current_password" name="current_password" required>
                            <div class="invalid-feedback">
                                Please enter your current password.
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="new_password" class="form-label">
                                <i class="bi bi-key me-1"></i>New Password
                            </label>
                            <input type="password" class="form-control" id="new_password" name="new_password"
                                   minlength="6" required>
                            <div class="invalid-feedback">
                                Password must be at least 6 characters long.
                            </div>
                            <div class="form-text">Password must be at least 6 characters long.</div>
                        </div>

                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">
                                <i class="bi bi-check-circle me-1"></i>Confirm New Password
                            </label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                                   minlength="6" required>
                            <div class="invalid-feedback">
                                Please confirm your new password.
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x me-1"></i>Cancel
                        </button>
                        <button type="submit" class="btn btn-warning">
                            <i class="bi bi-key me-1"></i>Change Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="assets/js/main.js"></script>
    <!-- Sidebar JS -->
    <script src="assets/js/sidebar.js"></script>

    <script>
        // Change Password Modal
        document.getElementById('changePasswordBtn').addEventListener('click', function() {
            // Reset form
            const passwordForm = document.getElementById('passwordForm');
            passwordForm.reset();
            passwordForm.classList.remove('was-validated');

            // Clear any previous validation states
            const inputs = passwordForm.querySelectorAll('.form-control');
            inputs.forEach(input => {
                input.classList.remove('is-invalid', 'is-valid');
                input.setCustomValidity('');
            });

            // Show modal
            const modal = new bootstrap.Modal(document.getElementById('changePasswordModal'));
            modal.show();
        });

        // Password form validation
        (function() {
            'use strict';

            const passwordForm = document.getElementById('passwordForm');
            if (passwordForm) {
                passwordForm.addEventListener('submit', function(event) {
                    const newPassword = document.getElementById('new_password').value;
                    const confirmPassword = document.getElementById('confirm_password').value;

                    // Check if passwords match
                    if (newPassword !== confirmPassword) {
                        event.preventDefault();
                        event.stopPropagation();

                        document.getElementById('confirm_password').setCustomValidity('Passwords do not match');
                        document.getElementById('confirm_password').classList.add('is-invalid');

                        Swal.fire({
                            title: 'Password Mismatch',
                            text: 'New password and confirmation do not match.',
                            icon: 'error',
                            confirmButtonColor: '#dc3545'
                        });

                        return false;
                    } else {
                        document.getElementById('confirm_password').setCustomValidity('');
                        document.getElementById('confirm_password').classList.remove('is-invalid');
                    }

                    if (!passwordForm.checkValidity()) {
                        event.preventDefault();
                        event.stopPropagation();
                    } else {
                        // Show confirmation dialog
                        event.preventDefault();

                        Swal.fire({
                            title: 'Change Password?',
                            text: 'Are you sure you want to change your password?',
                            icon: 'question',
                            showCancelButton: true,
                            confirmButtonColor: '#ffc107',
                            cancelButtonColor: '#6c757d',
                            confirmButtonText: '<i class="bi bi-key"></i> Yes, Change Password',
                            cancelButtonText: '<i class="bi bi-x"></i> Cancel',
                            reverseButtons: true
                        }).then((result) => {
                            if (result.isConfirmed) {
                                // Hide modal first
                                const modal = bootstrap.Modal.getInstance(document.getElementById('changePasswordModal'));
                                modal.hide();

                                // Show loading
                                Swal.fire({
                                    title: 'Changing Password...',
                                    text: 'Please wait while we update your password.',
                                    icon: 'info',
                                    allowOutsideClick: false,
                                    allowEscapeKey: false,
                                    showConfirmButton: false,
                                    didOpen: () => {
                                        Swal.showLoading();
                                    }
                                });

                                // Submit the form
                                passwordForm.submit();
                            }
                        });
                    }

                    passwordForm.classList.add('was-validated');
                }, false);

                // Real-time password confirmation validation
                document.getElementById('confirm_password').addEventListener('input', function() {
                    const newPassword = document.getElementById('new_password').value;
                    const confirmPassword = this.value;

                    if (confirmPassword && newPassword !== confirmPassword) {
                        this.setCustomValidity('Passwords do not match');
                        this.classList.add('is-invalid');
                    } else {
                        this.setCustomValidity('');
                        this.classList.remove('is-invalid');
                    }
                });
            }
        })();
    </script>
</body>
</html>

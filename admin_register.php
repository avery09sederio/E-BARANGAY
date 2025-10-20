<?php
$page_title = "Admin Registration";
require_once 'includes/header.php';

// Require admin access
requireAdmin();

// Get flash message
$flash = getFlashMessage();
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card dashboard-card">
                <div class="card-header bg-danger text-white">
                    <h4 class="mb-0">
                        <i class="bi bi-shield-plus"></i> Create Admin Account
                    </h4>
                    <small>Only existing admins can create new admin accounts</small>
                </div>
                
                <div class="card-body">
                    <!-- Flash Messages -->
                    <?php if ($flash): ?>
                    <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($flash['message']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <div class="alert alert-warning" role="alert">
                        <i class="bi bi-exclamation-triangle"></i>
                        <strong>Important:</strong> You are creating an administrator account with full system access. 
                        Please ensure this person is authorized to have admin privileges.
                    </div>

                    <form action="auth/admin_register_process.php" method="POST" class="needs-validation" novalidate>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="first_name" name="first_name" placeholder="First Name" required>
                                    <label for="first_name"><i class="bi bi-person"></i> First Name</label>
                                    <div class="invalid-feedback">
                                        Please enter the first name.
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="last_name" name="last_name" placeholder="Last Name" required>
                                    <label for="last_name"><i class="bi bi-person"></i> Last Name</label>
                                    <div class="invalid-feedback">
                                        Please enter the last name.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="username" name="username" placeholder="Username" required>
                            <label for="username"><i class="bi bi-at"></i> Username</label>
                            <div class="invalid-feedback">
                                Please choose a username.
                            </div>
                            <div class="form-text">Username must be at least 3 characters and contain only letters, numbers, and underscores.</div>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="email" class="form-control" id="email" name="email" placeholder="Email" required>
                            <label for="email"><i class="bi bi-envelope"></i> Email Address</label>
                            <div class="invalid-feedback">
                                Please enter a valid email address.
                            </div>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="tel" class="form-control" id="phone" name="phone" placeholder="Phone Number">
                            <label for="phone"><i class="bi bi-telephone"></i> Phone Number</label>
                        </div>

                        <div class="form-floating mb-3">
                            <textarea class="form-control" id="address" name="address" placeholder="Address" style="height: 80px;" required></textarea>
                            <label for="address"><i class="bi bi-geo-alt"></i> Complete Address</label>
                            <div class="invalid-feedback">
                                Please enter the complete address.
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <select class="form-select" id="user_type" name="user_type" required>
                                        <option value="">Select Role</option>
                                        <option value="admin">Administrator</option>
                                        <option value="staff">Staff</option>
                                    </select>
                                    <label for="user_type"><i class="bi bi-person-badge"></i> User Role</label>
                                    <div class="invalid-feedback">
                                        Please select a user role.
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <select class="form-select" id="status" name="status" required>
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                    </select>
                                    <label for="status"><i class="bi bi-toggle-on"></i> Account Status</label>
                                </div>
                            </div>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
                            <label for="password"><i class="bi bi-lock"></i> Password</label>
                            <div class="invalid-feedback">
                                Please enter a password.
                            </div>
                        </div>

                        <!-- Password Strength Indicator -->
                        <div id="password-strength" class="mb-3" style="display: none;">
                            <div class="progress" style="height: 5px;">
                                <div class="progress-bar" role="progressbar" style="width: 0%"></div>
                            </div>
                            <small class="strength-text text-muted"></small>
                            <small class="strength-feedback text-muted d-block"></small>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirm Password" required>
                            <label for="confirm_password"><i class="bi bi-lock-fill"></i> Confirm Password</label>
                            <div class="invalid-feedback">
                                Please confirm the password.
                            </div>
                        </div>

                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" id="send_credentials" name="send_credentials" checked>
                            <label class="form-check-label" for="send_credentials">
                                <i class="bi bi-envelope"></i> Send login credentials to user's email
                            </label>
                        </div>

                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="dashboard.php" class="btn btn-secondary me-md-2">
                                <i class="bi bi-arrow-left"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-danger">
                                <i class="bi bi-shield-plus"></i> Create Admin Account
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <!-- Role Information -->
            <div class="card dashboard-card mt-4">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="bi bi-info-circle"></i> Role Permissions</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-danger"><i class="bi bi-shield-fill"></i> Administrator</h6>
                            <ul class="list-unstyled">
                                <li><i class="bi bi-check-circle text-success"></i> Full system access</li>
                                <li><i class="bi bi-check-circle text-success"></i> Manage all users</li>
                                <li><i class="bi bi-check-circle text-success"></i> Create admin accounts</li>
                                <li><i class="bi bi-check-circle text-success"></i> System configuration</li>
                                <li><i class="bi bi-check-circle text-success"></i> All document management</li>
                                <li><i class="bi bi-check-circle text-success"></i> Announcement management</li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-warning"><i class="bi bi-person-gear"></i> Staff</h6>
                            <ul class="list-unstyled">
                                <li><i class="bi bi-check-circle text-success"></i> Manage residents</li>
                                <li><i class="bi bi-check-circle text-success"></i> Process documents</li>
                                <li><i class="bi bi-check-circle text-success"></i> Create announcements</li>
                                <li><i class="bi bi-x-circle text-danger"></i> Cannot create admins</li>
                                <li><i class="bi bi-x-circle text-danger"></i> Limited system access</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Show password strength indicator when user starts typing
    document.getElementById('password').addEventListener('input', function() {
        document.getElementById('password-strength').style.display = 'block';
    });

    // Role selection helper
    document.getElementById('user_type').addEventListener('change', function() {
        const roleInfo = document.querySelector('.card-header.bg-info');
        if (this.value === 'admin') {
            roleInfo.scrollIntoView({ behavior: 'smooth' });
        }
    });
</script>

<?php require_once 'includes/footer.php'; ?>

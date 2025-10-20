<?php
// One-time setup page for creating the first admin
require_once 'config/database.php';

// Check if admin already exists
try {
    $db = new Database();
    $db->query('SELECT COUNT(*) as count FROM users WHERE user_type = "admin" AND status = "active"');
    $result = $db->single();
    
    if ($result->count > 0) {
        // Admin exists, redirect to login
        header('Location: login.php');
        exit();
    }
} catch (Exception $e) {
    // Database might not exist yet
    $db_error = $e->getMessage();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    $errors = [];
    
    // Validation
    if (empty($first_name)) $errors[] = 'First name is required.';
    if (empty($last_name)) $errors[] = 'Last name is required.';
    if (empty($username)) $errors[] = 'Username is required.';
    if (empty($email)) $errors[] = 'Email is required.';
    if (empty($password)) $errors[] = 'Password is required.';
    if ($password !== $confirm_password) $errors[] = 'Passwords do not match.';
    
    if (empty($errors)) {
        try {
            $db = new Database();
            
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert admin user
            $db->query('INSERT INTO users (username, email, password, first_name, last_name, phone, address, user_type, status) 
                        VALUES (:username, :email, :password, :first_name, :last_name, "", "System Administrator", "admin", "active")');
            
            $db->bind(':username', $username);
            $db->bind(':email', $email);
            $db->bind(':password', $hashed_password);
            $db->bind(':first_name', $first_name);
            $db->bind(':last_name', $last_name);
            
            if ($db->execute()) {
                $success = "Admin account created successfully! You can now login.";
            } else {
                $errors[] = "Failed to create admin account.";
            }
        } catch (Exception $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Barangay Setup</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card" style="max-width: 500px;">
            <div class="auth-header">
                <i class="bi bi-gear-fill" style="font-size: 3rem;"></i>
                <h2>E-Barangay Setup</h2>
                <p class="mb-0">Create your first administrator account</p>
            </div>
            
            <div class="auth-body">
                <?php if (isset($db_error)): ?>
                <div class="alert alert-danger">
                    <strong>Database Error:</strong> <?php echo htmlspecialchars($db_error); ?>
                    <hr>
                    <small>
                        <strong>To fix this:</strong><br>
                        1. Make sure XAMPP MySQL is running<br>
                        2. Import database/ebarangay.sql in phpMyAdmin<br>
                        3. Refresh this page
                    </small>
                </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $error): ?>
                        <?php echo htmlspecialchars($error); ?><br>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <?php if (isset($success)): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($success); ?>
                    <hr>
                    <a href="login.php" class="btn btn-success">Go to Login</a>
                </div>
                <?php else: ?>

                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i>
                    <strong>First Time Setup:</strong> This page will create your first admin account and then be disabled.
                </div>

                <form method="POST" class="needs-validation" novalidate>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-floating mb-3">
                                <input type="text" class="form-control" id="first_name" name="first_name" 
                                       value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>" required>
                                <label for="first_name">First Name</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating mb-3">
                                <input type="text" class="form-control" id="last_name" name="last_name" 
                                       value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>" required>
                                <label for="last_name">Last Name</label>
                            </div>
                        </div>
                    </div>

                    <div class="form-floating mb-3">
                        <input type="text" class="form-control" id="username" name="username" 
                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
                        <label for="username">Username</label>
                    </div>

                    <div class="form-floating mb-3">
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                        <label for="email">Email Address</label>
                    </div>

                    <div class="form-floating mb-3">
                        <input type="password" class="form-control" id="password" name="password" required>
                        <label for="password">Password</label>
                    </div>

                    <div class="form-floating mb-3">
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        <label for="confirm_password">Confirm Password</label>
                    </div>

                    <button type="submit" class="btn btn-primary btn-auth">
                        <i class="bi bi-shield-plus"></i> Create Admin Account
                    </button>
                </form>

                <hr>
                <div class="text-center">
                    <small class="text-muted">
                        Already have an admin account? <a href="login.php">Login here</a>
                    </small>
                </div>

                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
// Simple admin creation page - no login required
require_once 'config/database.php';

$message = '';
$success = false;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    $errors = [];
    
    // Basic validation
    if (empty($first_name)) $errors[] = 'First name is required.';
    if (empty($last_name)) $errors[] = 'Last name is required.';
    if (empty($username)) $errors[] = 'Username is required.';
    if (empty($email)) $errors[] = 'Email is required.';
    if (empty($password)) $errors[] = 'Password is required.';
    if ($password !== $confirm_password) $errors[] = 'Passwords do not match.';
    
    // Password strength validation
    if (!empty($password)) {
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long.';
        }
    }
    
    if (empty($errors)) {
        try {
            $db = new Database();
            
            // Check if username already exists
            $db->query('SELECT id FROM users WHERE username = :username');
            $db->bind(':username', $username);
            if ($db->single()) {
                $errors[] = 'Username already exists. Please choose a different username.';
            } else {
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert new admin user
                $db->query('INSERT INTO users (username, email, password, first_name, last_name, phone, address, user_type, status) 
                            VALUES (:username, :email, :password, :first_name, :last_name, "", "System Administrator", "admin", "active")');
                
                $db->bind(':username', $username);
                $db->bind(':email', $email);
                $db->bind(':password', $hashed_password);
                $db->bind(':first_name', $first_name);
                $db->bind(':last_name', $last_name);
                
                if ($db->execute()) {
                    $success = true;
                    $message = "✅ Admin account created successfully!<br><br>
                               <strong>Login Details:</strong><br>
                               Username: <strong>$username</strong><br>
                               Password: <strong>$password</strong><br><br>
                               <a href='login.php' class='btn btn-success'>Go to Login Page</a>";
                } else {
                    $errors[] = "Failed to create admin account.";
                }
            }
        } catch (Exception $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
    
    if (!empty($errors)) {
        $message = "❌ " . implode('<br>❌ ', $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Admin Account - E-Barangay</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card" style="max-width: 500px;">
            <div class="auth-header">
                <i class="bi bi-shield-plus" style="font-size: 3rem;"></i>
                <h2>Create Admin Account</h2>
                <p class="mb-0">Create a new administrator account for the system</p>
            </div>
            
            <div class="auth-body">
                <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $success ? 'success' : 'danger'; ?>">
                    <?php echo $message; ?>
                </div>
                <?php endif; ?>

                <?php if (!$success): ?>
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle"></i>
                    <strong>Admin Creation:</strong> This will create a new administrator account with full system access.
                </div>

                <form method="POST" class="needs-validation" novalidate>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-floating mb-3">
                                <input type="text" class="form-control" id="first_name" name="first_name" 
                                       value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>" 
                                       placeholder="First Name" required>
                                <label for="first_name"><i class="bi bi-person"></i> First Name</label>
                                <div class="invalid-feedback">Please enter first name.</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating mb-3">
                                <input type="text" class="form-control" id="last_name" name="last_name" 
                                       value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>" 
                                       placeholder="Last Name" required>
                                <label for="last_name"><i class="bi bi-person"></i> Last Name</label>
                                <div class="invalid-feedback">Please enter last name.</div>
                            </div>
                        </div>
                    </div>

                    <div class="form-floating mb-3">
                        <input type="text" class="form-control" id="username" name="username" 
                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" 
                               placeholder="Username" required>
                        <label for="username"><i class="bi bi-at"></i> Username</label>
                        <div class="invalid-feedback">Please enter username.</div>
                        <div class="form-text">This will be used to login to the system.</div>
                    </div>

                    <div class="form-floating mb-3">
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                               placeholder="Email" required>
                        <label for="email"><i class="bi bi-envelope"></i> Email Address</label>
                        <div class="invalid-feedback">Please enter a valid email.</div>
                    </div>

                    <div class="form-floating mb-3">
                        <input type="password" class="form-control" id="password" name="password" 
                               placeholder="Password" required minlength="8">
                        <label for="password"><i class="bi bi-lock"></i> Password</label>
                        <div class="invalid-feedback">Password must be at least 8 characters.</div>
                    </div>

                    <div class="form-floating mb-3">
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                               placeholder="Confirm Password" required>
                        <label for="confirm_password"><i class="bi bi-lock-fill"></i> Confirm Password</label>
                        <div class="invalid-feedback">Please confirm your password.</div>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-danger btn-lg">
                            <i class="bi bi-shield-plus"></i> Create Admin Account
                        </button>
                    </div>
                </form>

                <hr class="my-4">
                
                <div class="text-center">
                    <small class="text-muted">
                        Already have an account? <a href="login.php">Login here</a><br>
                        Need resident account? <a href="register.php">Register as resident</a>
                    </small>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            
            if (password !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>
</html>

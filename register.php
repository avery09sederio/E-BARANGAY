<?php
$page_title = "Register";
require_once 'includes/session.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: dashboard.php');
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
    <title>Register - E-Barangay System</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">

    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow-x: hidden;
        }

        .register-container {
            display: flex;
            min-height: 100vh;
            width: 100vw;
        }

        .welcome-section {
            flex: 1;
            background: linear-gradient(135deg, #f39c12 0%, #f1c40f 50%, #e67e22 100%);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            color: white;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .welcome-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 1000"><defs><radialGradient id="a" cx="50%" cy="50%"><stop offset="0%" stop-color="%23ffffff" stop-opacity="0.1"/><stop offset="100%" stop-color="%23ffffff" stop-opacity="0"/></radialGradient></defs><circle cx="200" cy="300" r="150" fill="url(%23a)"/><circle cx="800" cy="700" r="200" fill="url(%23a)"/><circle cx="600" cy="200" r="100" fill="url(%23a)"/></svg>') no-repeat center center;
            background-size: cover;
            opacity: 0.3;
        }

        .welcome-content {
            position: relative;
            z-index: 2;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            height: 100%;
            text-align: center;
            padding-top: 15vh;
        }

        .logo-container {
            margin-bottom: 2rem;
            animation: logoFloat 3s ease-in-out infinite;
        }

        .logo-image {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 4px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            object-fit: cover;
            transition: all 0.3s ease;
        }

        .logo-image:hover {
            transform: scale(1.05);
            border-color: rgba(255, 255, 255, 0.6);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3);
        }

        @keyframes logoFloat {
            0%, 100% {
                transform: translateY(0px);
            }
            50% {
                transform: translateY(-10px);
            }
        }

        .welcome-title {
            font-size: 3.5rem;
            font-weight: 300;
            letter-spacing: 8px;
            margin-bottom: 1rem;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }

        .welcome-subtitle {
            font-size: 1.1rem;
            font-weight: 300;
            margin-bottom: 2rem;
            opacity: 0.9;
            max-width: 300px;
            line-height: 1.6;
        }

        .welcome-btn {
            background: transparent;
            border: 2px solid rgba(255,255,255,0.8);
            color: white;
            padding: 12px 30px;
            border-radius: 30px;
            font-weight: 500;
            letter-spacing: 2px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .welcome-btn:hover {
            background: rgba(255,255,255,0.2);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.2);
        }

        .register-section {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            background: #f8f9fa;
        }

        .register-form-container {
            width: 100%;
            max-width: 450px;
            background: white;
            padding: 3rem;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
            position: relative;
        }

        .register-logo {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            margin: 0 auto 1.5rem;
            display: block;
            border: 2px solid rgba(40, 167, 69, 0.2);
            object-fit: cover;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .register-title {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
            font-size: 1.8rem;
            font-weight: 600;
            color: #2c3e50;
        }

        .brand-text {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 600;
        }

        .register-subtitle {
            text-align: center;
            color: #6c757d;
            margin-bottom: 2rem;
            font-size: 0.95rem;
        }

        .form-floating {
            margin-bottom: 1rem;
        }

        .form-floating > .form-control {
            border: 2px solid #e9ecef;
            border-radius: 12px;
            padding: 1rem 0.75rem;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .form-floating > .form-control:focus {
            border-color: #f39c12;
            box-shadow: 0 0 0 0.2rem rgba(243, 156, 18, 0.25);
        }

        .form-floating > label {
            color: #6c757d;
            font-size: 0.9rem;
        }

        .btn-modern {
            border: none;
            border-radius: 12px;
            padding: 14px 24px;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            position: relative;
            overflow: hidden;
            text-transform: none;
            letter-spacing: 0.5px;
            width: 100%;
        }

        .btn-modern-primary {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(243, 156, 18, 0.3);
        }

        .btn-modern-primary:hover {
            background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(243, 156, 18, 0.4);
            color: white;
        }

        .btn-modern-outline {
            background: transparent;
            border: 2px solid #f39c12;
            color: #f39c12;
        }

        .btn-modern-outline:hover {
            background: #f39c12;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(243, 156, 18, 0.3);
        }

        .form-check-input:checked {
            background-color: #f39c12;
            border-color: #f39c12;
        }

        .form-check-input:focus {
            border-color: #f39c12;
            box-shadow: 0 0 0 0.25rem rgba(243, 156, 18, 0.25);
        }

        .alert-info {
            background: linear-gradient(135deg, rgba(40, 167, 69, 0.1) 0%, rgba(32, 201, 151, 0.1) 100%);
            border: 1px solid rgba(40, 167, 69, 0.2);
            border-radius: 12px;
        }

        /* Large Tablets */
        @media (max-width: 1024px) {
            .welcome-title {
                font-size: 3rem;
                letter-spacing: 6px;
            }

            .welcome-subtitle {
                font-size: 1rem;
                max-width: 280px;
            }

            .register-form-container {
                padding: 2.5rem;
                max-width: 450px;
            }
        }

        /* Tablets */
        @media (max-width: 768px) {
            .register-container {
                flex-direction: column;
            }

            .welcome-section {
                min-height: 35vh;
                padding: 1.5rem;
            }

            .welcome-title {
                font-size: 2.5rem;
                letter-spacing: 4px;
                margin-bottom: 0.8rem;
            }

            .welcome-subtitle {
                font-size: 0.95rem;
                max-width: 250px;
                margin-bottom: 1.5rem;
            }

            .logo-image {
                width: 100px;
                height: 100px;
            }

            .logo-container {
                margin-bottom: 1.5rem;
            }

            .register-section {
                min-height: 65vh;
                padding: 1rem;
            }

            .register-form-container {
                padding: 2rem;
                margin: 0;
                border-radius: 15px;
                max-width: none;
            }

            .register-logo {
                width: 50px;
                height: 50px;
                margin-bottom: 1rem;
            }

            .register-title {
                font-size: 1.5rem;
                margin-bottom: 0.3rem;
            }

            .register-subtitle {
                font-size: 0.85rem;
                margin-bottom: 1.5rem;
            }

            .form-floating {
                margin-bottom: 0.8rem;
            }
        }

        /* Mobile Landscape */
        @media (max-width: 640px) {
            .welcome-section {
                min-height: 30vh;
            }

            .register-section {
                min-height: 70vh;
                padding: 0.8rem;
            }

            .register-form-container {
                padding: 1.8rem;
            }

            .row {
                margin: 0 -0.5rem;
            }

            .row > * {
                padding: 0 0.5rem;
            }
        }

        /* Mobile Portrait */
        @media (max-width: 480px) {
            .welcome-section {
                min-height: 25vh;
                padding: 1rem;
            }

            .welcome-title {
                font-size: 2rem;
                letter-spacing: 2px;
            }

            .welcome-subtitle {
                font-size: 0.9rem;
                max-width: 220px;
            }

            .logo-image {
                width: 80px;
                height: 80px;
            }

            .welcome-btn {
                padding: 10px 25px;
                font-size: 0.85rem;
                letter-spacing: 1px;
            }

            .register-section {
                min-height: 75vh;
                padding: 0.5rem;
            }

            .register-form-container {
                padding: 1.5rem;
                border-radius: 12px;
            }

            .register-logo {
                width: 45px;
                height: 45px;
            }

            .register-title {
                font-size: 1.3rem;
                flex-direction: column;
                gap: 0.2rem;
                text-align: center;
            }

            .register-subtitle {
                font-size: 0.8rem;
                margin-bottom: 1.2rem;
            }

            .form-floating > .form-control {
                padding: 0.9rem 0.75rem;
                font-size: 0.9rem;
                border-radius: 10px;
            }

            .form-floating > label {
                font-size: 0.85rem;
            }

            .btn-modern {
                padding: 12px 20px;
                font-size: 0.9rem;
                border-radius: 10px;
            }

            .alert {
                padding: 0.8rem;
                font-size: 0.85rem;
                border-radius: 10px;
            }

            .form-check {
                margin-bottom: 1rem;
            }

            .form-check-label {
                font-size: 0.85rem;
            }
        }

        /* Extra Small Screens */
        @media (max-width: 360px) {
            .welcome-section {
                min-height: 20vh;
                padding: 0.8rem;
            }

            .welcome-title {
                font-size: 1.8rem;
                letter-spacing: 1px;
            }

            .welcome-subtitle {
                font-size: 0.85rem;
                max-width: 200px;
            }

            .logo-image {
                width: 70px;
                height: 70px;
            }

            .register-section {
                min-height: 80vh;
                padding: 0.3rem;
            }

            .register-form-container {
                padding: 1.2rem;
            }

            .register-title {
                font-size: 1.2rem;
            }

            .register-subtitle {
                font-size: 0.75rem;
            }

            .form-floating > .form-control {
                padding: 0.8rem 0.7rem;
                font-size: 0.85rem;
            }

            .form-floating > label {
                font-size: 0.8rem;
            }

            .btn-modern {
                padding: 11px 18px;
                font-size: 0.85rem;
            }
        }

        /* Landscape orientation adjustments */
        @media (max-height: 600px) and (orientation: landscape) {
            .register-container {
                flex-direction: row;
            }

            .welcome-section {
                min-height: 100vh;
                flex: 0.8;
            }

            .register-section {
                min-height: 100vh;
                flex: 1.2;
                overflow-y: auto;
            }

            .welcome-title {
                font-size: 2rem;
                letter-spacing: 2px;
            }

            .welcome-subtitle {
                font-size: 0.85rem;
                margin-bottom: 1rem;
            }

            .logo-image {
                width: 70px;
                height: 70px;
            }

            .register-form-container {
                padding: 1.5rem;
                margin: 1rem 0;
            }

            .form-floating {
                margin-bottom: 0.6rem;
            }
        }

        /* High DPI / Retina Display Optimizations */
        @media (-webkit-min-device-pixel-ratio: 2), (min-resolution: 192dpi) {
            .logo-image, .register-logo {
                image-rendering: -webkit-optimize-contrast;
                image-rendering: crisp-edges;
            }
        }

        /* Print Styles */
        @media print {
            .register-container {
                flex-direction: column;
            }

            .welcome-section {
                display: none;
            }

            .register-section {
                min-height: auto;
                padding: 0;
            }

            .register-form-container {
                box-shadow: none;
                border: 1px solid #ddd;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <!-- Welcome Section -->
        <div class="welcome-section">
            <div class="welcome-content">
                <div class="logo-container">
                    <img src="uploads/logo.jpg" alt="E-Barangay Logo" class="logo-image">
                </div>
                <h1 class="welcome-title">JOIN US!</h1>
                <p class="welcome-subtitle">BECOME PART OF OUR BARANGAY COMMUNITY TODAY</p>
                <a href="login.php" class="welcome-btn">SIGN IN</a>
            </div>
        </div>

        <!-- Register Section -->
        <div class="register-section">
            <div class="register-form-container">
                <img src="uploads/logo.jpg" alt="E-Barangay Logo" class="register-logo">
                <h2 class="register-title">
                    <span class="brand-text">E-Barangay</span> Registration
                </h2>
                <p class="register-subtitle">Create your resident account</p>

                <!-- Flash Messages -->
                <?php if ($flash): ?>
                <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($flash['message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <div class="alert alert-info" role="alert">
                    <i class="bi bi-info-circle me-2"></i>
                    <small><strong>Note:</strong> Your account will be pending approval by the barangay administration.</small>
                </div>

                <form action="auth/register_process.php" method="POST" class="needs-validation" novalidate>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-floating mb-3">
                                <input type="text" class="form-control" id="first_name" name="first_name" placeholder="First Name" required>
                                <label for="first_name"><i class="bi bi-person"></i> First Name</label>
                                <div class="invalid-feedback">
                                    Please enter your first name.
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating mb-3">
                                <input type="text" class="form-control" id="last_name" name="last_name" placeholder="Last Name" required>
                                <label for="last_name"><i class="bi bi-person"></i> Last Name</label>
                                <div class="invalid-feedback">
                                    Please enter your last name.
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
                            Please enter your complete address.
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
                            Please confirm your password.
                        </div>
                    </div>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="terms" name="terms" required>
                        <label class="form-check-label" for="terms">
                            I agree to the <a href="#" class="text-decoration-none">Terms and Conditions</a>
                        </label>
                        <div class="invalid-feedback">
                            You must agree to the terms and conditions.
                        </div>
                    </div>

                    <button type="submit" class="btn-modern btn-modern-primary">
                        <i class="bi bi-person-plus me-2"></i>Create Account
                    </button>
                </form>


            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="assets/js/main.js"></script>
    
    <script>
        // Show password strength indicator when user starts typing
        document.getElementById('password').addEventListener('input', function() {
            document.getElementById('password-strength').style.display = 'block';
        });
    </script>
</body>
</html>

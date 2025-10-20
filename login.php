<?php
$page_title = "Login";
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
    <title>Login - E-Barangay System</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">

    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow: hidden;
        }

        .login-container {
            display: flex;
            height: 100vh;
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
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 1000"><defs><radialGradient id="a" cx="50%" cy="50%"><stop offset="0%" stop-color="%23ffffff" stop-opacity="0.15"/><stop offset="100%" stop-color="%23ffffff" stop-opacity="0"/></radialGradient><radialGradient id="b" cx="50%" cy="50%"><stop offset="0%" stop-color="%23ffd700" stop-opacity="0.1"/><stop offset="100%" stop-color="%23ffd700" stop-opacity="0"/></radialGradient></defs><circle cx="150" cy="200" r="120" fill="url(%23a)"/><circle cx="850" cy="800" r="180" fill="url(%23a)"/><circle cx="700" cy="150" r="90" fill="url(%23b)"/><circle cx="300" cy="750" r="140" fill="url(%23b)"/><circle cx="500" cy="400" r="60" fill="url(%23a)"/></svg>') no-repeat center center;
            background-size: cover;
            opacity: 0.4;
        }

        .welcome-content {
            position: relative;
            z-index: 2;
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

        .login-logo {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            margin: 0 auto 1.5rem;
            display: block;
            border: 2px solid rgba(102, 126, 234, 0.2);
            object-fit: cover;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .login-title {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
        }

        .brand-text {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 600;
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
            background: rgba(255,255,255,0.15);
            border: 2px solid rgba(255,255,255,0.9);
            color: white;
            padding: 12px 30px;
            border-radius: 30px;
            font-weight: 500;
            letter-spacing: 2px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            backdrop-filter: blur(10px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .welcome-btn:hover {
            background: rgba(255,255,255,0.25);
            border-color: white;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.2);
        }

        .login-section {
            flex: 1;
            background: #f8f9fa;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 2rem;
        }

        .login-form-container {
            width: 100%;
            max-width: 400px;
        }

        .login-title {
            font-size: 2.5rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 0.5rem;
            text-align: center;
        }

        .login-subtitle {
            color: #666;
            margin-bottom: 2rem;
            text-align: center;
            font-size: 0.95rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            color: #555;
            font-weight: 500;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .form-input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }

        .form-input:focus {
            outline: none;
            border-color: #f39c12;
            box-shadow: 0 0 0 3px rgba(243, 156, 18, 0.1);
        }

        .login-btn {
            width: 100%;
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            color: white;
            border: none;
            padding: 15px;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 1rem;
            box-shadow: 0 4px 15px rgba(243, 156, 18, 0.3);
        }

        .login-btn:hover {
            background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(243, 156, 18, 0.4);
        }

        .form-links {
            text-align: center;
            margin-top: 1.5rem;
        }

        .form-links a {
            color: #667eea;
            text-decoration: none;
            font-size: 0.9rem;
        }

        .form-links a:hover {
            text-decoration: underline;
        }

        .alert {
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }

        /* Tablet Styles */
        @media (max-width: 1024px) {
            .welcome-title {
                font-size: 3rem;
                letter-spacing: 6px;
            }

            .welcome-subtitle {
                font-size: 1rem;
                max-width: 280px;
            }

            .login-form-container {
                padding: 2.5rem;
            }
        }

        /* Mobile Landscape */
        @media (max-width: 768px) {
            .login-container {
                flex-direction: column;
            }

            .welcome-section {
                min-height: 45vh;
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

            .login-section {
                min-height: 55vh;
                padding: 1rem;
            }

            .login-form-container {
                padding: 2rem;
                margin: 0;
                border-radius: 15px;
            }

            .login-logo {
                width: 50px;
                height: 50px;
                margin-bottom: 1rem;
            }

            .login-title {
                font-size: 1.5rem;
                margin-bottom: 0.3rem;
            }

            .login-subtitle {
                font-size: 0.85rem;
                margin-bottom: 1.5rem;
            }
        }

        /* Mobile Portrait */
        @media (max-width: 480px) {
            .welcome-section {
                min-height: 40vh;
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

            .login-section {
                min-height: 60vh;
                padding: 0.5rem;
            }

            .login-form-container {
                padding: 1.5rem;
                border-radius: 12px;
            }

            .login-logo {
                width: 45px;
                height: 45px;
            }

            .login-title {
                font-size: 1.3rem;
                flex-direction: column;
                gap: 0.2rem;
            }

            .form-floating > .form-control {
                padding: 0.9rem 0.75rem;
                font-size: 0.9rem;
            }

            .form-floating > label {
                font-size: 0.85rem;
            }

            .btn-login {
                padding: 12px;
                font-size: 0.9rem;
            }
        }

        /* Extra Small Screens */
        @media (max-width: 360px) {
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

            .login-form-container {
                padding: 1.2rem;
            }

            .login-title {
                font-size: 1.2rem;
            }

            .form-links {
                font-size: 0.8rem;
            }

            .alert {
                padding: 0.8rem;
                font-size: 0.85rem;
            }
        }

        /* Landscape orientation adjustments */
        @media (max-height: 600px) and (orientation: landscape) {
            .login-container {
                flex-direction: row;
            }

            .welcome-section {
                min-height: 100vh;
                flex: 0.8;
            }

            .login-section {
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

            .login-form-container {
                padding: 1.5rem;
                margin: 1rem 0;
            }
        }

        /* High DPI / Retina Display Optimizations */
        @media (-webkit-min-device-pixel-ratio: 2), (min-resolution: 192dpi) {
            .logo-image, .login-logo {
                image-rendering: -webkit-optimize-contrast;
                image-rendering: crisp-edges;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <!-- Welcome Section -->
        <div class="welcome-section">
            <div class="welcome-content">
                <div class="logo-container">
                    <img src="uploads/logo.jpg" alt="E-Barangay Logo" class="logo-image">
                </div>
                <h1 class="welcome-title">WELCOME!</h1>
                <p class="welcome-subtitle">TO KEEP CONNECTED WITH US PLEASE LOGIN YOUR PERSONAL INFO</p>
                <a href="register.php" class="welcome-btn">SIGN UP</a>
            </div>
        </div>

        <!-- Login Section -->
        <div class="login-section">
            <div class="login-form-container">
                <img src="uploads/logo.jpg" alt="E-Barangay Logo" class="login-logo">
                <h2 class="login-title">
                    <span class="brand-text">Barangay 185 Zone 19</span>
                </h2>
                <p class="login-subtitle">Sign in to continue</p>

                <!-- Flash Messages -->
                <?php if ($flash): ?>
                <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($flash['message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <form action="auth/login_process.php" method="POST" class="needs-validation" novalidate>
                    <div class="form-group">
                        <label for="username" class="form-label">EMAIL</label>
                        <input type="text" class="form-input" id="username" name="username" placeholder="Username" required>
                        <div class="invalid-feedback">
                            Please enter your username.
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password" class="form-label">PASSWORD</label>
                        <input type="password" class="form-input" id="password" name="password" placeholder="••••••" required>
                        <div class="invalid-feedback">
                            Please enter your password.
                        </div>
                    </div>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="remember_me" name="remember_me">
                        <label class="form-check-label" for="remember_me">
                            Remember me
                        </label>
                    </div>

                    <button type="submit" class="login-btn">
                        login
                    </button>
                </form>

                <div class="form-links">
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="assets/js/main.js"></script>
</body>
</html>

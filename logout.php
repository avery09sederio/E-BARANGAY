<?php
require_once 'includes/session.php';

// Clear remember me cookie if it exists
if (isset($_COOKIE['remember_user'])) {
    setcookie('remember_user', '', time() - 3600, '/');
}

// Set logout message
setFlashMessage('info', 'You have been successfully logged out.');

// Destroy session
session_destroy();

// Redirect to login page
header('Location: login.php');
exit();
?>

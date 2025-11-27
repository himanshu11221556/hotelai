<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Clear all session data
session_unset();
session_destroy();

// Start a new session for any flash messages
session_start();

// Set a success message
$_SESSION['success'] = 'You have been successfully logged out.';

// Redirect to login page
header("Location: login.php");
exit();
?>
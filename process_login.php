<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

if (isLoggedIn()) {
    header("Location: " . BASE_URL . "/index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error'] = 'Invalid request method';
    header("Location: " . BASE_URL . "/login.php");
    exit();
}

$username = trim($_POST['username']);
$password = trim($_POST['password']);

if (empty($username) || empty($password)) {
    $_SESSION['error'] = 'Please enter both username and password';
    header("Location: " . BASE_URL . "/login.php");
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        // Login successful
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];
        
        // Generate and store API key
        $_SESSION['api_key'] = bin2hex(random_bytes(32));
        
        // Redirect based on role
        if ($user['role'] === 'admin') {
            header("Location: " . BASE_URL . "/admin/dashboard.php");
        } else {
            header("Location: " . BASE_URL . "/index.php");
        }
        exit();
    } else {
        $_SESSION['error'] = 'Invalid username or password';
        header("Location: " . BASE_URL . "/login.php");
        exit();
    }
} catch (PDOException $e) {
    error_log("Login error: " . $e->getMessage());
    $_SESSION['error'] = 'An error occurred during login. Please try again.';
    header("Location: " . BASE_URL . "/login.php");
    exit();
}
?>
<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode([
        'success' => false,
        'error' => 'Authentication required'
    ]);
    exit;
}

// Verify API key if provided
$apiKey = $_SERVER['HTTP_X_API_KEY'] ?? '';
error_log("Received API key: " . $apiKey);
error_log("Session API key: " . ($_SESSION['api_key'] ?? 'not set'));

// For testing purposes, allow requests without API key
if (empty($apiKey)) {
    error_log("No API key provided, but allowing request for testing");
} else if ($apiKey !== $_SESSION['api_key']) {
    error_log("API key mismatch");
    echo json_encode([
        'success' => false,
        'error' => 'Invalid API key'
    ]);
    exit;
}

try {
    // Get today's date
    $today = date('Y-m-d');
    
    // Get total arrivals for today
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM reservations WHERE DATE(check_in) = ?");
    $stmt->execute([$today]);
    $totalArrivals = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Get checked in count
    $stmt = $pdo->prepare("SELECT COUNT(*) as checked_in FROM reservations WHERE DATE(check_in) = ? AND status = 'checked_in'");
    $stmt->execute([$today]);
    $checkedIn = $stmt->fetch(PDO::FETCH_ASSOC)['checked_in'];
    
    // Calculate pending check-ins
    $pending = $totalArrivals - $checkedIn;
    
    echo json_encode([
        'success' => true,
        'totalArrivals' => $totalArrivals,
        'checkedIn' => $checkedIn,
        'pending' => $pending
    ]);
} catch (PDOException $e) {
    error_log("Error fetching check-ins: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch check-in data'
    ]);
} 
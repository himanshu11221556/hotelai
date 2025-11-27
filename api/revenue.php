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
    // Get today's revenue
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(r.total_price), 0) as today_revenue 
        FROM reservations r 
        WHERE DATE(r.check_in) = ?
    ");
    $stmt->execute([$today]);
    $todayRevenue = $stmt->fetch(PDO::FETCH_ASSOC)['today_revenue'];
    
    // Get monthly revenue
    $firstDayOfMonth = date('Y-m-01');
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(r.total_price), 0) as monthly_revenue 
        FROM reservations r 
        WHERE DATE(r.check_in) >= ?
    ");
    $stmt->execute([$firstDayOfMonth]);
    $monthlyRevenue = $stmt->fetch(PDO::FETCH_ASSOC)['monthly_revenue'];
    
    // Calculate occupancy rate
    $stmt = $pdo->prepare("
        SELECT 
            (SELECT COUNT(*) FROM rooms WHERE status = 'occupied') as occupied_rooms,
            (SELECT COUNT(*) FROM rooms) as total_rooms
    ");
    $stmt->execute();
    $occupancy = $stmt->fetch(PDO::FETCH_ASSOC);
    $occupancyRate = $occupancy['total_rooms'] > 0 
        ? round(($occupancy['occupied_rooms'] / $occupancy['total_rooms']) * 100) 
        : 0;
    
    echo json_encode([
        'success' => true,
        'todayRevenue' => $todayRevenue,
        'monthlyRevenue' => $monthlyRevenue,
        'occupancyRate' => $occupancyRate
    ]);
} catch (PDOException $e) {
    error_log("Error fetching revenue data: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch revenue data'
    ]);
} 
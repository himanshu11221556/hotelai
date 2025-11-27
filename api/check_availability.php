<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Set content type to JSON
header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode([
        'success' => false,
        'error' => 'Authentication required'
    ]);
    exit;
}

// Get API key from header
$apiKey = $_SERVER['HTTP_X_API_KEY'] ?? '';

// Verify API key
if (empty($apiKey) || $apiKey !== $_SESSION['api_key']) {
    echo json_encode([
        'success' => false,
        'error' => 'Invalid API key'
    ]);
    exit;
}

try {
    // Get available rooms
    $stmt = $pdo->query("
        SELECT 
            room_type,
            COUNT(*) as available_count,
            price
        FROM rooms 
        WHERE status = 'available'
        GROUP BY room_type, price
        ORDER BY price ASC
    ");
    
    $availableRooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'availableRooms' => $availableRooms
    ]);
} catch (PDOException $e) {
    error_log("Database error in check_availability.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Database error occurred'
    ]);
} 
<?php
require_once '../config.php';

header('Content-Type: application/json');

try {
    $conn = getConnection();
    
    // Get today's check-ins
    $today = date('Y-m-d');
    $stmt = $conn->prepare("
        SELECT COUNT(*) as today_count 
        FROM attendance 
        WHERE DATE(scan_time) = ?
    ");
    $stmt->bind_param('s', $today);
    $stmt->execute();
    $result = $stmt->get_result();
    $todayData = $result->fetch_assoc();
    
    // Get total check-ins
    $stmt2 = $conn->prepare("
        SELECT COUNT(*) as total_count 
        FROM attendance
    ");
    $stmt2->execute();
    $result2 = $stmt2->get_result();
    $totalData = $result2->fetch_assoc();
    
    echo json_encode([
        'success' => true,
        'today' => (int)$todayData['today_count'],
        'total' => (int)$totalData['total_count']
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'today' => 0,
        'total' => 0,
        'message' => 'Error loading stats'
    ]);
}
?>
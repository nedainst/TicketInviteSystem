<?php
require_once 'config.php';

// Get approved registration
$conn = getConnection();
$result = $conn->query("SELECT qr_code, name, status FROM registrations WHERE status = 'approved' LIMIT 1");

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo "Testing with approved registration:\n";
    echo "QR Code: " . $row['qr_code'] . "\n";
    echo "Name: " . $row['name'] . "\n";
    echo "Status: " . $row['status'] . "\n\n";
    
    // Simulate POST request
    $_POST['code'] = $row['qr_code'];
    
    echo "Simulating check-in...\n";
    include 'validate_guest_checkin.php';
} else {
    echo "No approved registrations found. Please approve a registration first.\n";
}
?>

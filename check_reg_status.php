<?php
require_once 'config.php';

$code = 'REG-1-1770418021';

$stmt = $conn->prepare("SELECT id, name, email, status, qr_code FROM registrations WHERE qr_code = ?");
$stmt->bind_param("s", $code);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    echo "ID: " . $row['id'] . "\n";
    echo "Name: " . $row['name'] . "\n";
    echo "Email: " . $row['email'] . "\n";
    echo "Status: " . $row['status'] . "\n";
    echo "QR Code: " . $row['qr_code'] . "\n";
} else {
    echo "Not found\n";
}

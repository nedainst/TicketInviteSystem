<?php
/**
 * API untuk mendapatkan detail pendaftaran
 */

session_start();
require_once 'config.php';

header('Content-Type: application/json');

// Cek login admin
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'Invalid ID']);
    exit();
}

$query = "SELECT r.*, e.event_name as event_name, e.event_date as event_date, e.event_location as event_location,
          a.scan_time as check_in_time,
          CASE WHEN a.id IS NOT NULL THEN 1 ELSE 0 END as has_attended
          FROM registrations r
          JOIN events e ON r.event_id = e.id
          LEFT JOIN attendance a ON r.id = a.invitation_id AND a.source = 'registration'
          WHERE r.id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $reg = $result->fetch_assoc();
    $reg['event_date'] = date('d M Y', strtotime($reg['event_date']));
    if ($reg['check_in_time']) {
        $reg['check_in_time'] = date('d/m/Y H:i', strtotime($reg['check_in_time']));
    }
    echo json_encode(['success' => true, 'registration' => $reg]);
} else {
    echo json_encode(['success' => false, 'message' => 'Registration not found']);
}
?>

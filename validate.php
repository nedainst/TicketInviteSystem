<?php
require_once 'config.php';
require_once 'SecurityManager.php';

header('Content-Type: application/json');

// Cek apakah ada kode yang dikirim
if (!isset($_POST['code']) || empty($_POST['code'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Kode undangan tidak valid'
    ]);
    exit;
}

$code = $_POST['code'];
$conn = getConnection();

// Initialize Security Manager
$security = new SecurityManager();

// Cari undangan berdasarkan kode (case-insensitive)
$code_escaped = $conn->real_escape_string(strtoupper(trim($code)));
$query = "SELECT i.*, e.event_name, e.event_date, e.event_time, e.event_location, e.event_description
          FROM invitations i
          JOIN events e ON i.event_id = e.id
          WHERE UPPER(i.invitation_code) = '$code_escaped'";

$result = $conn->query($query);

if ($result->num_rows == 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Kode undangan tidak ditemukan atau tidak valid',
        'debug' => [
            'code_sent' => $code,
            'code_normalized' => $code_escaped
        ]
    ]);
    $conn->close();
    exit;
}

$invitation = $result->fetch_assoc();

// Validate security before processing scan
$security_check = $security->validateScan($invitation['id'], $invitation['event_id'], 'invitation');

if (!$security_check['allowed']) {
    echo json_encode([
        'success' => false,
        'message' => $security_check['message'],
        'security_blocked' => true,
        'violations' => $security_check['violations']
    ]);
    $conn->close();
    exit;
}

// Cek apakah sudah pernah absensi
$attendance_check = $conn->query("SELECT scan_time FROM attendance WHERE invitation_id = {$invitation['id']}");
$already_attended = $attendance_check->num_rows > 0;

if ($already_attended) {
    $attendance_data = $attendance_check->fetch_assoc();
    $scan_time_formatted = date('d/m/Y H:i:s', strtotime($attendance_data['scan_time']));
} else {
    // Get device info for security logging
    $device_info = [
        'ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
        'fingerprint' => hash('sha256', ($_SERVER['HTTP_USER_AGENT'] ?? '') . ($_POST['screen_resolution'] ?? '')),
        'latitude' => $_POST['latitude'] ?? null,
        'longitude' => $_POST['longitude'] ?? null
    ];
    
    // Catat kehadiran dengan data keamanan
    $stmt = $conn->prepare("
        INSERT INTO attendance 
        (invitation_id, event_id, scan_status, ip_address, device_fingerprint, location_lat, location_lng, scan_source) 
        VALUES (?, ?, 'hadir', ?, ?, ?, ?, 'web')
    ");
    $stmt->bind_param(
        "iissdd", 
        $invitation['id'], 
        $invitation['event_id'], 
        $device_info['ip'], 
        $device_info['fingerprint'],
        $device_info['latitude'], 
        $device_info['longitude']
    );
    $stmt->execute();
    $stmt->close();
    
    $scan_time_formatted = date('d/m/Y H:i:s');
}

// Format tanggal dan waktu untuk response
$event_date_formatted = formatTanggalIndo($invitation['event_date']);
$event_time_formatted = date('H:i', strtotime($invitation['event_time'])) . ' WIB';

// Response
$response = [
    'success' => true,
    'guest_name' => $invitation['guest_name'],
    'event_name' => $invitation['event_name'],
    'event_date' => $event_date_formatted,
    'event_time' => $event_time_formatted,
    'event_location' => $invitation['event_location'],
    'scan_time' => $scan_time_formatted,
    'already_attended' => $already_attended
];

echo json_encode($response);

$conn->close();
?>

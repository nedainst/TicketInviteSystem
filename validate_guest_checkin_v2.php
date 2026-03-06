<?php
// Sistem Check-in Simple dan Reliable
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config.php';
require_once 'SecurityManager.php';

ob_end_clean();
header('Content-Type: application/json');

// Rate limiting
$now = time();
if (!isset($_SESSION['checkin_attempts'])) {
    $_SESSION['checkin_attempts'] = 0;
    $_SESSION['checkin_time'] = $now;
}

if ($now - $_SESSION['checkin_time'] > 60) {
    $_SESSION['checkin_attempts'] = 0;
    $_SESSION['checkin_time'] = $now;
}

if ($_SESSION['checkin_attempts'] > 50) {
    echo json_encode(['success' => false, 'message' => 'Terlalu banyak percobaan. Tunggu 1 menit.']);
    exit;
}

$_SESSION['checkin_attempts']++;

// Validasi input
if (!isset($_POST['code']) || empty($_POST['code'])) {
    echo json_encode(['success' => false, 'message' => 'Kode undangan tidak dikirim.']);
    exit;
}

$code = strtoupper(trim($_POST['code']));

if (strlen($code) > 100 || preg_match('/[;\'"<>]/', $code)) {
    echo json_encode(['success' => false, 'message' => 'Input tidak valid.']);
    exit;
}

try {
    $conn = getConnection();
    $code_safe = $conn->real_escape_string($code);
    
    // STEP 1: Cari di invitations
    $sql1 = "SELECT i.id, i.invitation_code as code, i.guest_name, i.guest_email, i.guest_phone,
                    e.id as event_id, e.event_name, e.event_date, e.event_time, e.event_location,
                    'invitation' as source
             FROM invitations i
             JOIN events e ON i.event_id = e.id
             WHERE UPPER(i.invitation_code) = '$code_safe'
             LIMIT 1";
    
    $result1 = $conn->query($sql1);
    $guest = null;
    
    if ($result1 && $result1->num_rows > 0) {
        $guest = $result1->fetch_assoc();
    } else {
        // STEP 2: Cari di registrations
        $sql2 = "SELECT r.id, r.qr_code as code, r.name as guest_name, r.email as guest_email, r.phone as guest_phone,
                        e.id as event_id, e.event_name, e.event_date, e.event_time, e.event_location,
                        'registration' as source
                 FROM registrations r
                 JOIN events e ON r.event_id = e.id
                 WHERE UPPER(r.qr_code) = '$code_safe'
                 AND r.status = 'approved'
                 LIMIT 1";
        
        $result2 = $conn->query($sql2);
        
        if ($result2 && $result2->num_rows > 0) {
            $guest = $result2->fetch_assoc();
        }
    }
    
    // STEP 3: Validasi tamu ditemukan
    if (!$guest) {
        echo json_encode([
            'success' => false,
            'message' => 'Kode undangan tidak ditemukan atau belum disetujui.'
        ]);
        $conn->close();
        exit;
    }
    
    // STEP 4: Cek apakah sudah check-in
    $guest_id = (int)$guest['id'];
    $event_id = (int)$guest['event_id'];
    $source = $guest['source'];
    
    // STEP 4.5: Security validation
    $security = new SecurityManager();
    $security_check = $security->validateScan($guest_id, $event_id, $source);
    
    if (!$security_check['allowed']) {
        echo json_encode([
            'success' => false,
            'security_blocked' => true,
            'message' => $security_check['message'],
            'violations' => $security_check['violations']
        ]);
        $conn->close();
        exit;
    }
    
    $check_sql = "SELECT scan_time FROM attendance 
                  WHERE invitation_id = $guest_id 
                  AND event_id = $event_id 
                  AND source = '$source'
                  LIMIT 1";
    
    $check_result = $conn->query($check_sql);
    
    if ($check_result && $check_result->num_rows > 0) {
        $row = $check_result->fetch_assoc();
        echo json_encode([
            'success' => false,
            'already_checked' => true,
            'guest_name' => $guest['guest_name'],
            'scan_time' => date('d/m/Y H:i:s', strtotime($row['scan_time']))
        ]);
        $conn->close();
        exit;
    }
    
    // STEP 5: Insert attendance with security data
    $scan_time = date('Y-m-d H:i:s');
    
    // Get device info
    $device_info = [
        'ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
        'fingerprint' => hash('sha256', ($_SERVER['HTTP_USER_AGENT'] ?? '') . ($_POST['screen_resolution'] ?? '')),
        'latitude' => $_POST['latitude'] ?? null,
        'longitude' => $_POST['longitude'] ?? null
    ];
    
    // Prepare statement for security
    $stmt = $conn->prepare(
        "INSERT INTO attendance (invitation_id, event_id, scan_time, source, scan_status, ip_address, device_fingerprint, location_lat, location_lng, scan_source) 
         VALUES (?, ?, ?, ?, 'hadir', ?, ?, ?, ?, 'web')"
    );
    
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Gagal menyiapkan query.']);
        $conn->close();
        exit;
    }
    
    $stmt->bind_param(
        "iissssdd",
        $guest_id,
        $event_id,
        $scan_time,
        $source,
        $device_info['ip'],
        $device_info['fingerprint'],
        $device_info['latitude'],
        $device_info['longitude']
    );
    
    if ($stmt->execute()) {
        // Sukses!
        echo json_encode([
            'success' => true,
            'guest_name' => $guest['guest_name'],
            'event_name' => $guest['event_name'],
            'event_date' => formatTanggalIndo($guest['event_date']),
            'event_time' => date('H:i', strtotime($guest['event_time'])) . ' WIB',
            'event_location' => $guest['event_location'],
            'check_in_time' => date('d/m/Y H:i:s', strtotime($scan_time))
        ]);
        $stmt->close();
    } else {
        // Gagal insert - kemungkinan duplicate
        if ($conn->errno == 1062) {
            // Duplicate - query ulang scan_time
            $recheck = $conn->query($check_sql);
            if ($recheck && $recheck->num_rows > 0) {
                $row = $recheck->fetch_assoc();
                echo json_encode([
                    'success' => false,
                    'already_checked' => true,
                    'guest_name' => $guest['guest_name'],
                    'scan_time' => date('d/m/Y H:i:s', strtotime($row['scan_time']))
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Check-in sudah dilakukan. Silakan refresh halaman.'
                ]);
            }
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Gagal menyimpan data. Silakan coba lagi.'
            ]);
        }
    }
    
    $conn->close();
    
} catch (Exception $e) {
    error_log("Check-in error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Terjadi kesalahan sistem. Silakan coba lagi.'
    ]);
}
?>

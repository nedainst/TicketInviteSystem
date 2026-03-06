<?php
// Start output buffering to catch any errors
ob_start();

// Start session first
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config.php';
require_once 'SecurityManager.php';

// Clear any output buffer and set JSON header
ob_end_clean();
header('Content-Type: application/json');

// Simple rate limiting
$now = time();
$rate_limit_key = 'checkin_attempts';
$rate_limit_time = 'checkin_time';

if (!isset($_SESSION[$rate_limit_key])) {
    $_SESSION[$rate_limit_key] = 0;
    $_SESSION[$rate_limit_time] = $now;
}

// Reset counter setiap 60 detik
if ($now - $_SESSION[$rate_limit_time] > 60) {
    $_SESSION[$rate_limit_key] = 0;
    $_SESSION[$rate_limit_time] = $now;
}

// Max 50 attempts per minute (increased for busy events)
if ($_SESSION[$rate_limit_key] > 50) {
    echo json_encode([
        'success' => false,
        'message' => 'Terlalu banyak percobaan. Silakan tunggu beberapa saat.'
    ]);
    exit;
}

$_SESSION[$rate_limit_key]++;

if (isset($_POST['code']) && !empty($_POST['code'])) {
    try {
        $conn = getConnection();
        $code_normalized = strtoupper(trim($_POST['code']));
        
        // Basic security check
        if (strlen($code_normalized) > 100 || preg_match('/[;\'"<>]/', $code_normalized)) {
            echo json_encode([
                'success' => false,
                'message' => 'Input tidak valid'
            ]);
            exit;
        }
        
        $code_escaped = $conn->real_escape_string($code_normalized);
        
        // Debug: Log kode yang dicari
        error_log("Searching for code: " . $code_normalized);
        
        // Query dengan SUBQUERY seperti di invitations.php - untuk konsistensi
        $query = "
            SELECT 
                i.id,
                i.invitation_code as code,
                i.guest_name,
                i.guest_email,
                i.guest_phone,
                'invitation' as source,
                e.id as event_id,
                e.event_name,
                e.event_date,
                e.event_time,
                e.event_location,
                (SELECT COUNT(*) FROM attendance WHERE invitation_id = i.id AND event_id = e.id AND source = 'invitation') as has_attended,
                (SELECT scan_time FROM attendance WHERE invitation_id = i.id AND event_id = e.id AND source = 'invitation' ORDER BY scan_time DESC LIMIT 1) as scan_time
            FROM invitations i
            JOIN events e ON i.event_id = e.id
            WHERE UPPER(i.invitation_code) = '$code_escaped'
            
            UNION ALL
            
            SELECT 
                r.id,
                r.qr_code as code,
                r.name as guest_name,
                r.email as guest_email,
                r.phone as guest_phone,
                'registration' as source,
                e.id as event_id,
                e.event_name,
                e.event_date,
                e.event_time,
                e.event_location,
                (SELECT COUNT(*) FROM attendance WHERE invitation_id = r.id AND event_id = e.id AND source = 'registration') as has_attended,
                (SELECT scan_time FROM attendance WHERE invitation_id = r.id AND event_id = e.id AND source = 'registration' ORDER BY scan_time DESC LIMIT 1) as scan_time
            FROM registrations r
            JOIN events e ON r.event_id = e.id
            WHERE UPPER(r.qr_code) = '$code_escaped'
            AND r.status = 'approved'
            
            LIMIT 1
        ";
        
        error_log("Executing query: " . substr($query, 0, 300));
        
        $result = $conn->query($query);
        
        error_log("Query result: " . ($result ? "Success, rows: " . $result->num_rows : "Failed: " . $conn->error));
        
        if (!$result) {
            echo json_encode([
                'success' => false,
                'message' => 'Query error: ' . $conn->error,
                'debug' => [
                    'query' => $query,
                    'error' => $conn->error
                ]
            ]);
            $conn->close();
            exit;
        }
        
        if ($result->num_rows == 0) {
            // Debug: cek apakah data ada di registrations
            $debug_reg = $conn->query("SELECT id, qr_code, name, status FROM registrations WHERE UPPER(qr_code) = '$code_escaped' LIMIT 1");
            $debug_reg_data = $debug_reg ? $debug_reg->fetch_assoc() : null;
            
            echo json_encode([
                'success' => false,
                'message' => 'Kode undangan tidak ditemukan atau tidak valid.',
                'debug' => [
                    'code_searched' => $code_normalized,
                    'registration_data' => $debug_reg_data,
                    'query_used' => substr($query, 0, 500)
                ]
            ]);
            $conn->close();
            exit;
        }
        
        $guest_data = $result->fetch_assoc();
        
        // Debug log
        error_log("Check-in attempt: " . json_encode([
            'code' => $code_normalized,
            'guest_id' => $guest_data['id'],
            'source' => $guest_data['source'],
            'has_attended' => $guest_data['has_attended'],
            'guest_name' => $guest_data['guest_name']
        ]));
        
        // Format tanggal
        $event_date = formatTanggalIndo($guest_data['event_date']);
        $event_time = date('H:i', strtotime($guest_data['event_time'])) . ' WIB';
        
        // Cek apakah sudah check-in berdasarkan has_attended dari SUBQUERY
        if ($guest_data['has_attended'] > 0) {
            // Sudah check-in
            $scan_time_display = date('d/m/Y H:i:s', strtotime($guest_data['scan_time']));
            
            echo json_encode([
                'success' => false,
                'already_checked' => true,
                'guest_name' => $guest_data['guest_name'],
                'scan_time' => $scan_time_display
            ]);
            $conn->close();
            exit;
        }
        
        // Belum check-in, validate security first
        $guest_id = $guest_data['id'];
        $event_id = $guest_data['event_id'];
        $source = $guest_data['source'];
        $scan_time = date('Y-m-d H:i:s');
        
        // Initialize Security Manager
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
        
        // Get device info for logging
        $device_info = [
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
            'fingerprint' => hash('sha256', ($_SERVER['HTTP_USER_AGENT'] ?? '') . ($_POST['screen_resolution'] ?? '')),
            'latitude' => $_POST['latitude'] ?? null,
            'longitude' => $_POST['longitude'] ?? null
        ];
        
        // Suppress MySQL error reporting
        mysqli_report(MYSQLI_REPORT_OFF);
        
        // Insert with security data
        $stmt = $conn->prepare(
            "INSERT INTO attendance (invitation_id, event_id, scan_time, source, scan_status, ip_address, device_fingerprint, location_lat, location_lng, scan_source) 
             VALUES (?, ?, ?, ?, 'hadir', ?, ?, ?, ?, 'web')"
        );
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
        
        $insert_result = $stmt->execute();
        $stmt->close();
        
        if ($insert_result) {
            // Success!
            $scan_time_display = date('d/m/Y H:i:s', strtotime($scan_time));
            
            echo json_encode([
                'success' => true,
                'guest_name' => $guest_data['guest_name'],
                'event_name' => $guest_data['event_name'],
                'event_date' => $event_date,
                'event_time' => $event_time,
                'event_location' => $guest_data['event_location'],
                'check_in_time' => $scan_time_display
            ]);
        } else {
            // Insert gagal - cek errno
            if ($conn->errno == 1062) {
                // Duplicate key - query ulang untuk ambil data terbaru
                $recheck_query = "
                    SELECT 
                        (SELECT COUNT(*) FROM attendance WHERE invitation_id = $guest_id AND event_id = $event_id AND source = '$source') as has_attended,
                        (SELECT scan_time FROM attendance WHERE invitation_id = $guest_id AND event_id = $event_id AND source = '$source' ORDER BY scan_time DESC LIMIT 1) as scan_time
                ";
                
                $recheck_result = $conn->query($recheck_query);
                
                if ($recheck_result && $recheck_result->num_rows > 0) {
                    $recheck_data = $recheck_result->fetch_assoc();
                    
                    if ($recheck_data['has_attended'] > 0 && $recheck_data['scan_time']) {
                        $scan_time_display = date('d/m/Y H:i:s', strtotime($recheck_data['scan_time']));
                        
                        echo json_encode([
                            'success' => false,
                            'already_checked' => true,
                            'guest_name' => $guest_data['guest_name'],
                            'scan_time' => $scan_time_display
                        ]);
                    } else {
                        echo json_encode([
                            'success' => false,
                            'message' => 'Terjadi kesalahan. Silakan coba lagi.'
                        ]);
                    }
                } else {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Terjadi kesalahan verifikasi. Silakan coba lagi.'
                    ]);
                }
            } else {
                // Error lain
                echo json_encode([
                    'success' => false,
                    'message' => 'Gagal menyimpan check-in. Silakan coba lagi.'
                ]);
            }
        }
        
        // Restore error reporting
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        
        $conn->close();
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage(),
            'debug' => [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Kode undangan tidak dikirim.'
    ]);
}
?>

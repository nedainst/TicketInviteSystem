<?php
/**
 * RESTful API untuk Sistem Absensi Acara
 * Endpoint untuk integrasi dengan aplikasi mobile
 * 
 * Base URL: /api/v1/
 * Authentication: API Key di header X-API-Key
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-API-Key');

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../../config.php';
require_once '../../SecurityManager.php';

// API Configuration
define('API_KEY', 'YOUR_SECRET_API_KEY_HERE'); // Ganti dengan API key yang aman
define('API_VERSION', 'v1');

/**
 * Validasi API Key
 */
function validateApiKey() {
    $headers = getallheaders();
    $apiKey = $headers['X-API-Key'] ?? $headers['x-api-key'] ?? '';
    
    if ($apiKey !== API_KEY) {
        sendResponse(401, false, 'Invalid API key');
    }
}

/**
 * Kirim response JSON
 */
function sendResponse($code, $success, $message, $data = null) {
    http_response_code($code);
    
    $response = [
        'success' => $success,
        'message' => $message,
        'timestamp' => date('c'),
        'version' => API_VERSION
    ];
    
    if ($data !== null) {
        $response['data'] = $data;
    }
    
    echo json_encode($response, JSON_PRETTY_PRINT);
    exit;
}

/**
 * Parse URL path
 */
function parsePath() {
    $path = $_SERVER['PATH_INFO'] ?? $_SERVER['REQUEST_URI'] ?? '';
    $path = str_replace('/api/v1/', '', $path);
    $path = trim($path, '/');
    return explode('/', $path);
}

// Validate API key
validateApiKey();

// Parse path dan method
$pathParts = parsePath();
$method = $_SERVER['REQUEST_METHOD'];
$resource = $pathParts[0] ?? '';
$id = $pathParts[1] ?? null;

try {
    // Routing
    switch ($resource) {
        case 'events':
            handleEvents($method, $id);
            break;
            
        case 'invitations':
            handleInvitations($method, $id);
            break;
            
        case 'attendance':
            handleAttendance($method, $id);
            break;
            
        case 'checkin':
            handleCheckin($method);
            break;
            
        case 'validate':
            handleValidate($method);
            break;
            
        case 'stats':
            handleStats($method, $id);
            break;
            
        default:
            sendResponse(404, false, 'Endpoint not found');
    }
    
} catch (PDOException $e) {
    sendResponse(500, false, 'Database error: ' . $e->getMessage());
} catch (Exception $e) {
    sendResponse(500, false, 'Server error: ' . $e->getMessage());
}

/**
 * Handle /events endpoint
 */
function handleEvents($method, $id) {
    global $pdo;
    
    switch ($method) {
        case 'GET':
            if ($id) {
                // Get single event
                $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
                $stmt->execute([$id]);
                $event = $stmt->fetch();
                
                if ($event) {
                    // Get statistics
                    $stmt = $pdo->prepare("
                        SELECT 
                            COUNT(DISTINCT i.id) as total_invited,
                            COUNT(DISTINCT a.id) as total_attended
                        FROM invitations i
                        LEFT JOIN attendance a ON i.id = a.invitation_id
                        WHERE i.event_id = ?
                    ");
                    $stmt->execute([$id]);
                    $stats = $stmt->fetch();
                    
                    $event['stats'] = $stats;
                    sendResponse(200, true, 'Event found', $event);
                } else {
                    sendResponse(404, false, 'Event not found');
                }
            } else {
                // Get all events
                $upcoming = $_GET['upcoming'] ?? false;
                $past = $_GET['past'] ?? false;
                
                $where = '';
                if ($upcoming) {
                    $where = "WHERE event_date >= CURDATE()";
                } elseif ($past) {
                    $where = "WHERE event_date < CURDATE()";
                }
                
                $stmt = $pdo->query("SELECT * FROM events $where ORDER BY event_date DESC");
                $events = $stmt->fetchAll();
                
                sendResponse(200, true, 'Events retrieved', ['events' => $events, 'total' => count($events)]);
            }
            break;
            
        default:
            sendResponse(405, false, 'Method not allowed');
    }
}

/**
 * Handle /invitations endpoint
 */
function handleInvitations($method, $id) {
    global $pdo;
    
    switch ($method) {
        case 'GET':
            $event_id = $_GET['event_id'] ?? null;
            $code = $_GET['code'] ?? null;
            
            if ($code) {
                // Get by invitation code
                $stmt = $pdo->prepare("
                    SELECT i.*, e.event_name, e.event_date, e.event_time, e.event_location, e.event_description
                    FROM invitations i
                    JOIN events e ON i.event_id = e.id
                    WHERE i.invitation_code = ?
                ");
                $stmt->execute([$code]);
                $invitation = $stmt->fetch();
                
                if ($invitation) {
                    // Check attendance status
                    $stmt = $pdo->prepare("SELECT * FROM attendance WHERE invitation_id = ?");
                    $stmt->execute([$invitation['id']]);
                    $attendance = $stmt->fetch();
                    
                    $invitation['is_checked_in'] = $attendance ? true : false;
                    $invitation['checkin_time'] = $attendance['scan_time'] ?? null;
                    
                    sendResponse(200, true, 'Invitation found', $invitation);
                } else {
                    sendResponse(404, false, 'Invitation not found');
                }
            } elseif ($event_id) {
                // Get all invitations for event
                $stmt = $pdo->prepare("
                    SELECT i.*, 
                           CASE WHEN a.id IS NOT NULL THEN 1 ELSE 0 END as is_checked_in,
                           a.scan_time as checkin_time
                    FROM invitations i
                    LEFT JOIN attendance a ON i.id = a.invitation_id
                    WHERE i.event_id = ?
                    ORDER BY i.guest_name
                ");
                $stmt->execute([$event_id]);
                $invitations = $stmt->fetchAll();
                
                sendResponse(200, true, 'Invitations retrieved', [
                    'invitations' => $invitations,
                    'total' => count($invitations)
                ]);
            } else {
                sendResponse(400, false, 'Missing parameter: event_id or code');
            }
            break;
            
        default:
            sendResponse(405, false, 'Method not allowed');
    }
}

/**
 * Handle /attendance endpoint
 */
function handleAttendance($method, $id) {
    global $pdo;
    
    switch ($method) {
        case 'GET':
            $event_id = $_GET['event_id'] ?? null;
            
            if ($event_id) {
                $stmt = $pdo->prepare("
                    SELECT a.*, i.guest_name, i.guest_email, i.invitation_code
                    FROM attendance a
                    JOIN invitations i ON a.invitation_id = i.id
                    WHERE a.event_id = ?
                    ORDER BY a.scan_time DESC
                ");
                $stmt->execute([$event_id]);
                $attendance = $stmt->fetchAll();
                
                sendResponse(200, true, 'Attendance retrieved', [
                    'attendance' => $attendance,
                    'total' => count($attendance)
                ]);
            } else {
                sendResponse(400, false, 'Missing parameter: event_id');
            }
            break;
            
        default:
            sendResponse(405, false, 'Method not allowed');
    }
}

/**
 * Handle /checkin endpoint (POST only)
 */
function handleCheckin($method) {
    global $pdo;
    
    if ($method !== 'POST') {
        sendResponse(405, false, 'Method not allowed');
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    $code = $input['invitation_code'] ?? '';
    
    if (empty($code)) {
        sendResponse(400, false, 'Missing invitation_code');
    }
    
    // Cari undangan
    $stmt = $pdo->prepare("SELECT * FROM invitations WHERE invitation_code = ?");
    $stmt->execute([$code]);
    $invitation = $stmt->fetch();
    
    if (!$invitation) {
        sendResponse(404, false, 'Invalid invitation code');
    }
    
    // Initialize Security Manager
    $security = new SecurityManager();
    $security_check = $security->validateScan($invitation['id'], $invitation['event_id'], 'api');
    
    if (!$security_check['allowed']) {
        sendResponse(403, false, $security_check['message'], [
            'security_blocked' => true,
            'violations' => $security_check['violations']
        ]);
    }
    
    // Cek sudah check-in
    $stmt = $pdo->prepare("SELECT * FROM attendance WHERE invitation_id = ?");
    $stmt->execute([$invitation['id']]);
    
    if ($stmt->fetch()) {
        sendResponse(400, false, 'Already checked in');
    }
    
    // Get device info for security
    $device_info = [
        'ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
        'fingerprint' => hash('sha256', ($_SERVER['HTTP_USER_AGENT'] ?? '') . ($input['device_id'] ?? '')),
        'latitude' => $input['latitude'] ?? null,
        'longitude' => $input['longitude'] ?? null
    ];
    
    // Insert attendance with security data
    $stmt = $pdo->prepare("
        INSERT INTO attendance (invitation_id, event_id, scan_time, scan_status, ip_address, device_fingerprint, location_lat, location_lng, scan_source) 
        VALUES (?, ?, NOW(), 'hadir', ?, ?, ?, ?, 'api')
    ");
    
    if ($stmt->execute([
        $invitation['id'], 
        $invitation['event_id'],
        $device_info['ip'],
        $device_info['fingerprint'],
        $device_info['latitude'],
        $device_info['longitude']
    ])) {
        // Get event info
        $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
        $stmt->execute([$invitation['event_id']]);
        $event = $stmt->fetch();
        
        sendResponse(200, true, 'Check-in successful', [
            'guest_name' => $invitation['guest_name'],
            'event_name' => $event['event_name'],
            'checkin_time' => date('Y-m-d H:i:s')
        ]);
    } else {
        sendResponse(500, false, 'Check-in failed');
    }
}

/**
 * Handle /validate endpoint
 */
function handleValidate($method) {
    global $pdo;
    
    if ($method !== 'POST') {
        sendResponse(405, false, 'Method not allowed');
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    $code = $input['invitation_code'] ?? '';
    
    if (empty($code)) {
        sendResponse(400, false, 'Missing invitation_code');
    }
    
    // Validasi kode
    $stmt = $pdo->prepare("
        SELECT i.*, e.event_name, e.event_date, e.event_time
        FROM invitations i
        JOIN events e ON i.event_id = e.id
        WHERE i.invitation_code = ?
    ");
    $stmt->execute([$code]);
    $invitation = $stmt->fetch();
    
    if (!$invitation) {
        sendResponse(404, false, 'Invalid invitation code');
    }
    
    // Cek status check-in
    $stmt = $pdo->prepare("SELECT scan_time FROM attendance WHERE invitation_id = ?");
    $stmt->execute([$invitation['id']]);
    $attendance = $stmt->fetch();
    
    $invitation['is_valid'] = true;
    $invitation['is_checked_in'] = $attendance ? true : false;
    $invitation['checkin_time'] = $attendance['scan_time'] ?? null;
    
    sendResponse(200, true, 'Invitation is valid', $invitation);
}

/**
 * Handle /stats endpoint
 */
function handleStats($method, $id) {
    global $pdo;
    
    if ($method !== 'GET') {
        sendResponse(405, false, 'Method not allowed');
    }
    
    if ($id) {
        // Stats for specific event
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(DISTINCT i.id) as total_invited,
                COUNT(DISTINCT a.id) as total_attended,
                ROUND((COUNT(DISTINCT a.id) / COUNT(DISTINCT i.id)) * 100, 2) as attendance_percentage
            FROM invitations i
            LEFT JOIN attendance a ON i.id = a.invitation_id
            WHERE i.event_id = ?
        ");
        $stmt->execute([$id]);
        $stats = $stmt->fetch();
        
        sendResponse(200, true, 'Event statistics', $stats);
    } else {
        // Overall stats
        $totalEvents = $pdo->query("SELECT COUNT(*) as total FROM events")->fetch()['total'];
        $totalInvitations = $pdo->query("SELECT COUNT(*) as total FROM invitations")->fetch()['total'];
        $totalAttendance = $pdo->query("SELECT COUNT(*) as total FROM attendance")->fetch()['total'];
        
        sendResponse(200, true, 'Overall statistics', [
            'total_events' => $totalEvents,
            'total_invitations' => $totalInvitations,
            'total_attendance' => $totalAttendance
        ]);
    }
}

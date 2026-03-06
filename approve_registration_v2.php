<?php
// Sistem Pendaftaran Simple - API untuk approve/reject

// Start output buffering to prevent any output before JSON
ob_start();

session_start();
require_once 'config.php';

// Clear buffer and set JSON header
ob_end_clean();
header('Content-Type: application/json');

// Check admin login
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Get JSON input or fallback to POST
$input = json_decode(file_get_contents('php://input'), true);
if ($input === null) {
    $input = $_POST;
}

if (!isset($input['id']) || !isset($input['action'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$reg_id = (int)$input['id'];
$action = $input['action']; // 'approve' or 'reject'

if (!in_array($action, ['approve', 'reject'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit;
}

try {
    $conn = getConnection();
    
    // Get registration data
    $stmt = $conn->prepare("SELECT r.*, e.event_name FROM registrations r JOIN events e ON r.event_id = e.id WHERE r.id = ?");
    $stmt->bind_param("i", $reg_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Registration not found']);
        exit;
    }
    
    $registration = $result->fetch_assoc();
    $stmt->close();
    
    if ($action === 'approve') {
        // Approve - update status dan set approved_at
        $update_stmt = $conn->prepare("UPDATE registrations SET status = 'approved', approved_at = NOW(), approved_by = ? WHERE id = ?");
        $update_stmt->bind_param("ii", $_SESSION['admin_id'], $reg_id);
        
        if ($update_stmt->execute()) {
            // Log activity
            if (function_exists('logActivity')) {
                global $pdo;
                logActivity($pdo, $_SESSION['admin_id'], 'approve_registration', "Approved registration: {$registration['name']} for {$registration['event_name']}");
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Pendaftaran berhasil disetujui!',
                'data' => [
                    'name' => $registration['name'],
                    'email' => $registration['email'],
                    'qr_code' => $registration['qr_code']
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal mengupdate status']);
        }
        
        $update_stmt->close();
        
    } else {
        // Reject
        $update_stmt = $conn->prepare("UPDATE registrations SET status = 'rejected' WHERE id = ?");
        $update_stmt->bind_param("i", $reg_id);
        
        if ($update_stmt->execute()) {
            // Log activity
            if (function_exists('logActivity')) {
                global $pdo;
                logActivity($pdo, $_SESSION['admin_id'], 'reject_registration', "Rejected registration: {$registration['name']} for {$registration['event_name']}");
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Pendaftaran ditolak'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal mengupdate status']);
        }
        
        $update_stmt->close();
    }
    
    $conn->close();
    
} catch (Exception $e) {
    error_log("Approve/Reject Registration Error: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'System error occurred',
        'debug' => $e->getMessage()
    ]);
}
?>

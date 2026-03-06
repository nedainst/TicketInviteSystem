<?php
session_start();
require_once '../config.php';

header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (!isset($_GET['event_id'])) {
    echo json_encode(['success' => false, 'message' => 'Event ID required']);
    exit;
}

$event_id = (int)$_GET['event_id'];
$conn = getConnection();

try {
    // Get statistics
    $stats = [];
    $stats['total_invitations'] = $conn->query("SELECT COUNT(*) as count FROM invitations WHERE event_id = $event_id")->fetch_assoc()['count'];
    $stats['total_registrations'] = $conn->query("SELECT COUNT(*) as count FROM registrations WHERE event_id = $event_id AND status = 'approved'")->fetch_assoc()['count'];
    $stats['pending_registrations'] = $conn->query("SELECT COUNT(*) as count FROM registrations WHERE event_id = $event_id AND status = 'pending'")->fetch_assoc()['count'];
    $stats['rejected_registrations'] = $conn->query("SELECT COUNT(*) as count FROM registrations WHERE event_id = $event_id AND status = 'rejected'")->fetch_assoc()['count'];
    $stats['total_all'] = $stats['total_invitations'] + $stats['total_registrations'];

    // Hitung total attended
    $attended_query = "
        SELECT COUNT(*) as count FROM attendance a 
        WHERE a.event_id = $event_id 
        AND (
            (a.source = 'invitation' AND EXISTS (SELECT 1 FROM invitations i WHERE i.id = a.invitation_id AND i.event_id = $event_id))
            OR
            (a.source = 'registration' AND EXISTS (SELECT 1 FROM registrations r WHERE r.id = a.invitation_id AND r.event_id = $event_id))
        )
    ";
    $stats['total_attended'] = $conn->query($attended_query)->fetch_assoc()['count'];
    $stats['total_not_attended'] = $stats['total_all'] - $stats['total_attended'];
    $stats['attendance_rate'] = $stats['total_all'] > 0 ? round(($stats['total_attended'] / $stats['total_all']) * 100, 1) : 0;

    // Get pending registrations
    $pending_query = "SELECT r.id, r.name, r.email, r.phone, r.registered_at
                      FROM registrations r
                      WHERE r.event_id = $event_id AND r.status = 'pending'
                      ORDER BY r.registered_at DESC
                      LIMIT 50";
    $pending_result = $conn->query($pending_query);
    $pending = [];
    while ($row = $pending_result->fetch_assoc()) {
        $pending[] = $row;
    }

    // Get invitations/participants list
    $invitations_query = "
        SELECT 
            i.id,
            i.invitation_code,
            i.guest_name,
            i.guest_email,
            i.guest_phone,
            i.created_at,
            'invitation' as source,
            (SELECT COUNT(*) FROM attendance WHERE invitation_id = i.id AND source = 'invitation') as has_attended,
            (SELECT scan_time FROM attendance WHERE invitation_id = i.id AND source = 'invitation' ORDER BY scan_time DESC LIMIT 1) as scan_time
        FROM invitations i 
        WHERE i.event_id = $event_id
        
        UNION ALL
        
        SELECT 
            r.id,
            r.qr_code as invitation_code,
            r.name as guest_name,
            r.email as guest_email,
            r.phone as guest_phone,
            r.approved_at as created_at,
            'registration' as source,
            (SELECT COUNT(*) FROM attendance WHERE invitation_id = r.id AND source = 'registration') as has_attended,
            (SELECT scan_time FROM attendance WHERE invitation_id = r.id AND source = 'registration' ORDER BY scan_time DESC LIMIT 1) as scan_time
        FROM registrations r
        WHERE r.event_id = $event_id 
        AND r.status = 'approved'
        
        ORDER BY created_at DESC
        LIMIT 500
    ";
    $invitations_result = $conn->query($invitations_query);
    $invitations = [];
    while ($row = $invitations_result->fetch_assoc()) {
        $invitations[] = $row;
    }

    $conn->close();

    echo json_encode([
        'success' => true,
        'stats' => $stats,
        'pending' => $pending,
        'invitations' => $invitations,
        'timestamp' => time()
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

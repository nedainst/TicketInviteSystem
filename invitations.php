<?php
session_start();
require_once 'config.php';

// Check authentication
checkAdminLogin();

// Get event_id
if (!isset($_GET['event_id'])) {
    header('Location: events.php');
    exit;
}

$event_id = (int)$_GET['event_id'];
$conn = getConnection();
global $pdo;

// Get event details
$event_query = $conn->query("SELECT * FROM events WHERE id = $event_id");
if ($event_query->num_rows == 0) {
    die("Acara tidak ditemukan!");
}
$event = $event_query->fetch_assoc();

// Handle create invitation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_invitation'])) {
    $guest_name = $conn->real_escape_string(trim($_POST['guest_name']));
    $guest_email = $conn->real_escape_string(trim($_POST['guest_email'] ?? ''));
    $guest_phone = $conn->real_escape_string(trim($_POST['guest_phone'] ?? ''));
    
    if (empty($guest_name)) {
        $error = "Nama tamu tidak boleh kosong!";
    } else {
        $invitation_code = generateUniqueCode();
        $sql = "INSERT INTO invitations (event_id, invitation_code, guest_name, guest_email, guest_phone) 
                VALUES ($event_id, '$invitation_code', '$guest_name', '$guest_email', '$guest_phone')";
        
        if ($conn->query($sql)) {
            $success = "Undangan berhasil dibuat!";
            logActivity($pdo, $_SESSION['admin_id'], 'create_invitation', "Created invitation for: $guest_name (Event ID: $event_id)");
        } else {
            $error = "Error: " . $conn->error;
        }
    }
}

// Handle delete invitation
if (isset($_GET['delete_invitation'])) {
    $invitation_id = (int)$_GET['delete_invitation'];
    $inv = $conn->query("SELECT guest_name FROM invitations WHERE id = $invitation_id")->fetch_assoc();
    if ($conn->query("DELETE FROM invitations WHERE id = $invitation_id")) {
        $success = "Undangan berhasil dihapus!";
        logActivity($pdo, $_SESSION['admin_id'], 'delete_invitation', "Deleted invitation for: " . ($inv['guest_name'] ?? 'Unknown'));
    }
}

// Handle approve/reject registration via GET (for quick actions)
if (isset($_GET['approve_reg'])) {
    $reg_id = (int)$_GET['approve_reg'];
    header('Content-Type: application/json');
    
    $_POST['action'] = 'approve';
    $_POST['id'] = $reg_id;
    include 'approve_registration_v2.php';
    exit;
}

if (isset($_GET['reject_reg'])) {
    $reg_id = (int)$_GET['reject_reg'];
    header('Content-Type: application/json');
    
    $_POST['action'] = 'reject';
    $_POST['id'] = $reg_id;
    include 'approve_registration_v2.php';
    exit;
}

// Get statistics - gabungkan invitations dan registrations
$stats = [];
$stats['total_invitations'] = $conn->query("SELECT COUNT(*) as count FROM invitations WHERE event_id = $event_id")->fetch_assoc()['count'];
$stats['total_registrations'] = $conn->query("SELECT COUNT(*) as count FROM registrations WHERE event_id = $event_id AND status = 'approved'")->fetch_assoc()['count'];
$stats['pending_registrations'] = $conn->query("SELECT COUNT(*) as count FROM registrations WHERE event_id = $event_id AND status = 'pending'")->fetch_assoc()['count'];
$stats['rejected_registrations'] = $conn->query("SELECT COUNT(*) as count FROM registrations WHERE event_id = $event_id AND status = 'rejected'")->fetch_assoc()['count'];
$stats['total_all'] = $stats['total_invitations'] + $stats['total_registrations'];

// Hitung total attended dari kedua sumber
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

// Get all invitations - UNION dengan registrations yang approved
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
        (SELECT scan_time FROM attendance WHERE invitation_id = i.id AND source = 'invitation' ORDER BY scan_time DESC LIMIT 1) as scan_time,
        (SELECT ip_address FROM attendance WHERE invitation_id = i.id AND source = 'invitation' ORDER BY scan_time DESC LIMIT 1) as ip_address,
        (SELECT device_fingerprint FROM attendance WHERE invitation_id = i.id AND source = 'invitation' ORDER BY scan_time DESC LIMIT 1) as device_fingerprint,
        (SELECT scan_source FROM attendance WHERE invitation_id = i.id AND source = 'invitation' ORDER BY scan_time DESC LIMIT 1) as scan_source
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
        (SELECT scan_time FROM attendance WHERE invitation_id = r.id AND source = 'registration' ORDER BY scan_time DESC LIMIT 1) as scan_time,
        (SELECT ip_address FROM attendance WHERE invitation_id = r.id AND source = 'registration' ORDER BY scan_time DESC LIMIT 1) as ip_address,
        (SELECT device_fingerprint FROM attendance WHERE invitation_id = r.id AND source = 'registration' ORDER BY scan_time DESC LIMIT 1) as device_fingerprint,
        (SELECT scan_source FROM attendance WHERE invitation_id = r.id AND source = 'registration' ORDER BY scan_time DESC LIMIT 1) as scan_source
    FROM registrations r
    WHERE r.event_id = $event_id 
    AND r.status = 'approved'
    
    ORDER BY created_at DESC
";
$invitations = $conn->query($invitations_query);

// Get pending registrations for approval
$pending_query = "SELECT r.*, e.event_name
                  FROM registrations r
                  JOIN events e ON r.event_id = e.id
                  WHERE r.event_id = $event_id AND r.status = 'pending'
                  ORDER BY r.registered_at DESC";
$pending_registrations = $conn->query($pending_query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Undangan - <?= e($event['event_name']) ?></title>
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', sans-serif;
            background: linear-gradient(135deg, #0ea5e9 0%, #3b82f6 100%);
            min-height: 100vh;
            padding: 20px;
            position: relative;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 50%, rgba(59, 130, 246, 0.3), transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(14, 165, 233, 0.3), transparent 50%),
                radial-gradient(circle at 40% 20%, rgba(96, 165, 250, 0.2), transparent 50%);
            z-index: -1;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 30px;
            border-radius: 20px;
            margin-bottom: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.5);
        }

        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .header h1 {
            background: linear-gradient(135deg, #0ea5e9 0%, #3b82f6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 32px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .header-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .event-info {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            padding: 20px;
            border-radius: 15px;
            display: flex;
            flex-wrap: wrap;
            gap: 24px;
            border: 2px solid rgba(59, 130, 246, 0.1);
        }

        .event-info-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #1e40af;
            font-size: 14px;
            font-weight: 500;
        }

        .event-info-item strong {
            color: #1e3a8a;
        }

        .btn {
            padding: 10px 20px;
            background: linear-gradient(135deg, #0ea5e9 0%, #3b82f6 100%);
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 14px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(14, 165, 233, 0.4);
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(14, 165, 233, 0.5);
        }

        .btn:active {
            transform: translateY(0);
        }

        .btn-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.4);
        }

        .btn-success:hover {
            box-shadow: 0 8px 25px rgba(16, 185, 129, 0.5);
        }

        .btn-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            box-shadow: 0 4px 15px rgba(239, 68, 68, 0.4);
        }

        .btn-danger:hover {
            box-shadow: 0 8px 25px rgba(239, 68, 68, 0.5);
        }

        .btn-sm {
            padding: 8px 12px;
            font-size: 13px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 25px;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.5);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(135deg, #0ea5e9 0%, #3b82f6 100%);
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
        }

        .stat-card h3 {
            color: #64748b;
            font-size: 13px;
            margin-bottom: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-card .number {
            background: linear-gradient(135deg, #0ea5e9 0%, #3b82f6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 36px;
            font-weight: 800;
        }

        .card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
            border: 1px solid rgba(255, 255, 255, 0.5);
        }

        .card h2 {
            background: linear-gradient(135deg, #0ea5e9 0%, #3b82f6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 20px;
            font-size: 22px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 0;
        }

        .form-group label {
            display: block;
            color: #374151;
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 14px;
            font-family: inherit;
            transition: all 0.3s ease;
            background: white;
        }

        .form-control:focus {
            outline: none;
            border-color: #0ea5e9;
            box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.1);
        }

        .alert {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.3s ease-out;
        }

        .alert-success {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            color: #065f46;
            border-left: 4px solid #10b981;
        }

        .alert-error {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #991b1b;
            border-left: 4px solid #ef4444;
        }

        .invitation-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }

        .invitation-table th {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            padding: 16px;
            text-align: left;
            font-weight: 700;
            font-size: 13px;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #e2e8f0;
        }

        .invitation-table th:first-child {
            border-top-left-radius: 10px;
        }

        .invitation-table th:last-child {
            border-top-right-radius: 10px;
        }

        .invitation-table td {
            padding: 16px;
            font-size: 14px;
            color: #1e293b;
            border-bottom: 1px solid #f1f5f9;
            transition: background 0.2s ease;
        }

        .invitation-table tr:hover td {
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
        }

        .invitation-table tr:last-child td:first-child {
            border-bottom-left-radius: 10px;
        }

        .invitation-table tr:last-child td:last-child {
            border-bottom-right-radius: 10px;
        }

        .status-badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-badge.attended {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            color: #065f46;
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.2);
        }

        .status-badge.not-attended {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #991b1b;
            box-shadow: 0 2px 8px rgba(239, 68, 68, 0.2);
        }

        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .action-buttons .btn-sm {
            padding: 8px 10px;
            min-width: 36px;
            justify-content: center;
        }

        .qr-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(5px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s ease;
        }

        .qr-modal.active {
            display: flex;
        }

        .qr-modal-content {
            background: white;
            padding: 40px;
            border-radius: 20px;
            max-width: 420px;
            text-align: center;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.5);
            animation: scaleIn 0.3s ease;
        }

        .qr-modal-content h3 {
            margin-bottom: 20px;
            color: #1e293b;
            font-size: 24px;
            font-weight: 700;
        }

        .qr-code-container {
            margin: 25px 0;
            display: flex;
            justify-content: center;
            padding: 20px;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-radius: 15px;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes scaleIn {
            from {
                opacity: 0;
                transform: scale(0.9);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        @keyframes pulse {
            0%, 100% {
                opacity: 1;
                transform: scale(1);
            }
            50% {
                opacity: 0.8;
                transform: scale(1.05);
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 10px;
            }

            .header {
                padding: 20px;
            }

            .header h1 {
                font-size: 24px;
            }

            .header-top {
                flex-direction: column;
                gap: 15px;
                align-items: stretch;
            }

            .header-buttons {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 8px;
            }

            .event-info {
                flex-direction: column;
                gap: 12px;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }

            .stat-card {
                padding: 20px 15px;
            }

            .stat-card .number {
                font-size: 28px;
            }

            .card {
                padding: 20px;
            }

            .card h2 {
                font-size: 18px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .invitation-table {
                font-size: 12px;
            }

            .invitation-table th,
            .invitation-table td {
                padding: 10px 8px;
            }

            .action-buttons {
                flex-wrap: wrap;
            }

            .qr-modal-content {
                padding: 25px;
                margin: 0 10px;
            }
        }

        /* Additional modern enhancements */
        .source-badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .source-badge.manual {
            background: linear-gradient(135deg, #e0f2fe 0%, #bae6fd 100%);
            color: #0369a1;
        }

        .source-badge.registration {
            background: linear-gradient(135deg, #dbeafe 0%, #93c5fd 100%);
            color: #1e40af;
        }

        .badge-count {
            padding: 6px 12px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .security-info-cell {
            min-width: 200px;
            max-width: 250px;
        }

        .security-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 4px;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border: 1px solid #e2e8f0;
            color: #475569;
            width: 100%;
            justify-content: flex-start;
        }

        .security-badge .icon {
            font-size: 13px;
            opacity: 0.8;
        }

        .security-badge .label {
            font-weight: 700;
            color: #334155;
            min-width: 50px;
        }

        .security-badge .value {
            font-family: 'Courier New', monospace;
            color: #64748b;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            flex: 1;
            text-align: left;
        }

        .badge-count.manual {
            background: linear-gradient(135deg, #e0f2fe 0%, #bae6fd 100%);
            color: #0369a1;
        }

        .badge-count.registration {
            background: linear-gradient(135deg, #dbeafe 0%, #93c5fd 100%);
            color: #1e40af;
        }

        #refreshIndicator {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            padding: 6px 12px;
            border-radius: 20px;
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.2);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-top">
                <h1>🎫 Kelola Undangan</h1>
                <div class="header-buttons">
                    <button id="toggleRefreshBtn" onclick="toggleAutoRefresh()" class="btn" style="background: #f59e0b;">
                        ⏸️ Hentikan Auto-Refresh
                    </button>
                    <a href="events.php" class="btn">⬅️ Kembali</a>
                    <a href="dashboard.php" class="btn">📊 Dashboard</a>
                    <a href="logout.php" class="btn btn-danger">🚪 Logout</a>
                </div>
            </div>
            <div class="event-info">
                <div class="event-info-item">
                    <strong>🎪 Acara:</strong> <?= e($event['event_name']) ?>
                </div>
                <div class="event-info-item">
                    <strong>📅 Tanggal:</strong> <?= date('d M Y', strtotime($event['event_date'])) ?>
                </div>
                <div class="event-info-item">
                    <strong>🕐 Waktu:</strong> <?= date('H:i', strtotime($event['event_time'])) ?>
                </div>
                <div class="event-info-item">
                    <strong>📍 Lokasi:</strong> <?= e($event['event_location']) ?>
                </div>
                <div class="event-info-item" id="refreshIndicator" style="display: flex; align-items: center; gap: 5px; color: #10b981; font-weight: 600;">
                    <span style="display: inline-block; width: 8px; height: 8px; background: #10b981; border-radius: 50%; animation: pulse 1s ease-in-out infinite;"></span>
                    Live
                </div>
            </div>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success">✅ <?= e($success) ?></div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-error">❌ <?= e($error) ?></div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Undangan Manual</h3>
                <div class="number" data-stat="invitations"><?= $stats['total_invitations'] ?></div>
            </div>
            
            <div class="stat-card">
                <h3>Peserta Disetujui</h3>
                <div class="number" data-stat="registrations"><?= $stats['total_registrations'] ?></div>
            </div>
            
            <div class="stat-card" style="border-left: 3px solid #f59e0b;">
                <h3>Menunggu Persetujuan</h3>
                <div class="number" style="color: #f59e0b;" data-stat="pending"><?= $stats['pending_registrations'] ?></div>
            </div>
            
            <div class="stat-card">
                <h3>Total Peserta</h3>
                <div class="number" data-stat="total"><?= $stats['total_all'] ?></div>
            </div>
            
            <div class="stat-card">
                <h3>Sudah Hadir</h3>
                <div class="number" data-stat="attended"><?= $stats['total_attended'] ?></div>
            </div>
            
            <div class="stat-card">
                <h3>Tingkat Kehadiran</h3>
                <div class="number" data-stat="rate"><?= $stats['attendance_rate'] ?>%</div>
            </div>
        </div>

        <?php if ($pending_registrations && $pending_registrations->num_rows > 0): ?>
        <div class="card" id="pendingSection" style="border-left: 4px solid #f59e0b;">
            <h2>⏳ Pendaftaran Menunggu Persetujuan (<?= $pending_registrations->num_rows ?>)</h2>
            <div style="overflow-x: auto;">
                <table class="invitation-table">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>No. Telepon</th>
                            <th>Tanggal Daftar</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="pendingTableBody">
                        <?php while ($pending = $pending_registrations->fetch_assoc()): ?>
                        <tr>
                            <td><?= e($pending['name']) ?></td>
                            <td><?= e($pending['email']) ?></td>
                            <td><?= e($pending['phone'] ?? '-') ?></td>
                            <td><?= date('d M Y H:i', strtotime($pending['registered_at'])) ?></td>
                            <td>
                                <div style="display: flex; gap: 5px;">
                                    <button onclick="approveRegistration(<?= $pending['id'] ?>)" class="btn btn-success" style="padding: 6px 12px; font-size: 12px;">
                                        ✅ Setujui
                                    </button>
                                    <button onclick="rejectRegistration(<?= $pending['id'] ?>)" class="btn btn-danger" style="padding: 6px 12px; font-size: 12px;">
                                        ❌ Tolak
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php else: ?>
        <div class="card" id="pendingSection" style="display: none; border-left: 4px solid #f59e0b;">
            <h2>⏳ Pendaftaran Menunggu Persetujuan (0)</h2>
            <div style="overflow-x: auto;">
                <table class="invitation-table">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>No. Telepon</th>
                            <th>Tanggal Daftar</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="pendingTableBody"></tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <div class="card">
            <h2>➕ Buat Undangan Baru</h2>
            <form method="POST" action="">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="guest_name">Nama Tamu *</label>
                        <input type="text" id="guest_name" name="guest_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="guest_email">Email</label>
                        <input type="email" id="guest_email" name="guest_email" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="guest_phone">No. Telepon</label>
                        <input type="text" id="guest_phone" name="guest_phone" class="form-control">
                    </div>
                </div>
                <button type="submit" name="create_invitation" class="btn btn-success" style="width: auto; margin-top: 10px;">+ Buat Undangan</button>
            </form>
        </div>

        <div class="card">
            <h2>📋 Daftar Undangan & Peserta (<?= $stats['total_all'] ?>)</h2>
            <div style="display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap;">
                <span class="badge-count manual">
                    📧 Manual: <?= $stats['total_invitations'] ?>
                </span>
                <span class="badge-count registration">
                    👥 Pendaftaran: <?= $stats['total_registrations'] ?>
                </span>
            </div>

            <!-- Filter & Search Section -->
            <div style="background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%); padding: 20px; border-radius: 15px; margin-bottom: 20px; border: 2px solid rgba(14, 165, 233, 0.1);">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; margin-bottom: 15px;">
                    <div>
                        <label style="display: block; color: #0c4a6e; font-weight: 600; margin-bottom: 8px; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px;">
                            🔍 Cari
                        </label>
                        <input type="text" id="searchInput" class="form-control" placeholder="Cari nama, email, atau kode..." onkeyup="filterTable()" style="background: white;">
                    </div>
                    <div>
                        <label style="display: block; color: #0c4a6e; font-weight: 600; margin-bottom: 8px; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px;">
                            📊 Status Kehadiran
                        </label>
                        <select id="statusFilter" class="form-control" onchange="filterTable()" style="background: white;">
                            <option value="all">Semua Status</option>
                            <option value="attended">✓ Sudah Hadir</option>
                            <option value="not-attended">○ Belum Hadir</option>
                        </select>
                    </div>
                    <div>
                        <label style="display: block; color: #0c4a6e; font-weight: 600; margin-bottom: 8px; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px;">
                            📝 Sumber
                        </label>
                        <select id="sourceFilter" class="form-control" onchange="filterTable()" style="background: white;">
                            <option value="all">Semua Sumber</option>
                            <option value="invitation">📧 Manual</option>
                            <option value="registration">👥 Pendaftaran</option>
                        </select>
                    </div>
                </div>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <button onclick="resetFilters()" class="btn" style="background: linear-gradient(135deg, #64748b 0%, #475569 100%); box-shadow: 0 4px 15px rgba(100, 116, 139, 0.4); padding: 8px 16px; font-size: 13px;">
                        🔄 Reset Filter
                    </button>
                    <span id="filterResultCount" style="color: #0c4a6e; font-weight: 600; font-size: 14px;"></span>
                </div>
            </div>
            <?php if ($invitations->num_rows > 0): ?>
                <div style="overflow-x: auto;">
                    <table class="invitation-table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama</th>
                                <th>Email</th>
                                <th>Telepon</th>
                                <th>Sumber</th>
                                <th>Status</th>
                                <th>Waktu Check-in</th>
                                <th>Info Security</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="invitationsTableBody">
                            <?php while ($inv = $invitations->fetch_assoc()): ?>
                                <tr data-source="<?= e($inv['source']) ?>" data-status="<?= $inv['has_attended'] ? 'attended' : 'not-attended' ?>">
                                    <td><strong><?= e($inv['invitation_code']) ?></strong></td>
                                    <td><?= e($inv['guest_name']) ?></td>
                                    <td><?= e($inv['guest_email']) ?></td>
                                    <td><?= e($inv['guest_phone'] ?: '-') ?></td>
                                    <td>
                                        <?php if ($inv['source'] === 'registration'): ?>
                                            <span class="source-badge registration">
                                                👥 Daftar
                                            </span>
                                        <?php else: ?>
                                            <span class="source-badge manual">
                                                📧 Manual
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($inv['has_attended']): ?>
                                            <span class="status-badge attended">✓ Hadir</span>
                                        <?php else: ?>
                                            <span class="status-badge not-attended">○ Belum</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= $inv['scan_time'] ? date('d/m/Y H:i', strtotime($inv['scan_time'])) : '-' ?>
                                    </td>
                                    <td class="security-info-cell">
                                        <?php if ($inv['has_attended']): ?>
                                            <?php if ($inv['scan_source']): ?>
                                                <div class="security-badge">
                                                    <span class="icon">📱</span>
                                                    <span class="label">Via:</span>
                                                    <span class="value"><?= ucfirst(e($inv['scan_source'])) ?></span>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($inv['ip_address']): ?>
                                                <div class="security-badge">
                                                    <span class="icon">🌐</span>
                                                    <span class="label">IP:</span>
                                                    <span class="value" title="<?= e($inv['ip_address']) ?>"><?= e($inv['ip_address']) ?></span>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($inv['device_fingerprint']): ?>
                                                <div class="security-badge">
                                                    <span class="icon">📲</span>
                                                    <span class="label">Device:</span>
                                                    <span class="value" title="<?= e($inv['device_fingerprint']) ?>"><?= e(substr($inv['device_fingerprint'], 0, 16)) ?>...</span>
                                                </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span style="color: #cbd5e1; font-size: 14px;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button onclick="showQR('<?= e($inv['invitation_code']) ?>', '<?= e($inv['guest_name']) ?>')" class="btn btn-sm" title="Lihat QR Code">
                                                📱
                                            </button>
                                            <a href="share_invitation.php?code=<?= e($inv['invitation_code']) ?>" target="_blank" class="btn btn-success btn-sm" title="Share Undangan">
                                                📤
                                            </a>
                                            <?php if ($inv['source'] === 'registration'): ?>
                                                <a href="registration_status.php?code=<?= e($inv['invitation_code']) ?>" target="_blank" class="btn btn-sm" title="Lihat Detail">
                                                    👁️
                                                </a>
                                            <?php else: ?>
                                                <a href="my_invitation.php?code=<?= e($inv['invitation_code']) ?>" target="_blank" class="btn btn-sm" title="Lihat Undangan">
                                                    👁️
                                                </a>
                                                <a href="?event_id=<?= $event_id ?>&delete_invitation=<?= $inv['id'] ?>" 
                                                   class="btn btn-danger btn-sm" 
                                                   onclick="return confirm('Yakin hapus undangan ini?')"
                                                   title="Hapus">
                                                    🗑️
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: #666;">
                    <div style="font-size: 3em; margin-bottom: 15px;">📭</div>
                    <p>Belum ada undangan atau peserta pendaftaran.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- QR Modal -->
    <div id="qrModal" class="qr-modal">
        <div class="qr-modal-content">
            <h3 id="modalGuestName"></h3>
            <div class="qr-code-container" id="qrcode"></div>
            <p style="color: #666; margin-bottom: 15px;">Kode: <strong id="modalCode"></strong></p>
            <button onclick="closeQR()" class="btn btn-danger">Tutup</button>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <script>
        let currentQR = null;
        let isRefreshing = false;
        let refreshInterval = null;
        const eventId = <?= $event_id ?>;

        // Start auto-refresh
        function startAutoRefresh() {
            refreshInterval = setInterval(refreshData, 5000); // Refresh setiap 5 detik
            document.getElementById('refreshIndicator').style.display = 'flex';
        }

        // Stop auto-refresh
        function stopAutoRefresh() {
            if (refreshInterval) {
                clearInterval(refreshInterval);
                refreshInterval = null;
            }
            document.getElementById('refreshIndicator').style.display = 'none';
        }

        // Toggle auto-refresh
        function toggleAutoRefresh() {
            if (refreshInterval) {
                stopAutoRefresh();
                document.getElementById('toggleRefreshBtn').innerHTML = '▶️ Aktifkan Auto-Refresh';
                document.getElementById('toggleRefreshBtn').style.background = '#10b981';
            } else {
                startAutoRefresh();
                document.getElementById('toggleRefreshBtn').innerHTML = '⏸️ Hentikan Auto-Refresh';
                document.getElementById('toggleRefreshBtn').style.background = '#f59e0b';
            }
        }

        // Refresh data
        async function refreshData() {
            if (isRefreshing) return;
            isRefreshing = true;

            try {
                const response = await fetch(`api/get_invitations_data.php?event_id=${eventId}`);
                const data = await response.json();

                if (data.success) {
                    updateStats(data.stats);
                    updatePendingTable(data.pending);
                    updateInvitationsTable(data.invitations);
                    
                    // Show refresh indicator animation
                    const indicator = document.getElementById('refreshIndicator');
                    indicator.style.animation = 'pulse 0.3s ease-in-out';
                    setTimeout(() => {
                        indicator.style.animation = '';
                    }, 300);
                }
            } catch (error) {
                console.error('Refresh error:', error);
            } finally {
                isRefreshing = false;
            }
        }

        // Update statistics
        function updateStats(stats) {
            document.querySelector('[data-stat="invitations"]').textContent = stats.total_invitations;
            document.querySelector('[data-stat="registrations"]').textContent = stats.total_registrations;
            document.querySelector('[data-stat="pending"]').textContent = stats.pending_registrations;
            document.querySelector('[data-stat="total"]').textContent = stats.total_all;
            document.querySelector('[data-stat="attended"]').textContent = stats.total_attended;
            document.querySelector('[data-stat="rate"]').textContent = stats.attendance_rate + '%';
        }

        // Update pending registrations table
        function updatePendingTable(pending) {
            const currentCount = document.querySelectorAll('#pendingTableBody tr').length;
            const newCount = pending.length;

            // Show notification if new pending registration
            if (newCount > currentCount && currentCount > 0) {
                showNotification(`🔔 ${newCount - currentCount} pendaftaran baru!`, 'info');
            }

            const tbody = document.getElementById('pendingTableBody');
            if (!tbody) return;

            const container = document.getElementById('pendingSection');
            if (pending.length === 0) {
                if (container) container.style.display = 'none';
                return;
            }

            if (container) container.style.display = 'block';
            
            tbody.innerHTML = pending.map(p => `
                <tr>
                    <td>${escapeHtml(p.name)}</td>
                    <td>${escapeHtml(p.email)}</td>
                    <td>${escapeHtml(p.phone || '-')}</td>
                    <td>${formatDate(p.registered_at)}</td>
                    <td>
                        <div style="display: flex; gap: 5px;">
                            <button onclick="approveRegistration(${p.id})" class="btn btn-success" style="padding: 6px 12px; font-size: 12px;">
                                ✅ Setujui
                            </button>
                            <button onclick="rejectRegistration(${p.id})" class="btn btn-danger" style="padding: 6px 12px; font-size: 12px;">
                                ❌ Tolak
                            </button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        // Update invitations table
        function updateInvitationsTable(invitations) {
            const tbody = document.getElementById('invitationsTableBody');
            if (!tbody) return;

            tbody.innerHTML = invitations.map(inv => `
                <tr data-source="${inv.source}" data-status="${inv.has_attended > 0 ? 'attended' : 'not-attended'}">
                    <td><strong>${escapeHtml(inv.invitation_code)}</strong></td>
                    <td>${escapeHtml(inv.guest_name)}</td>
                    <td>${escapeHtml(inv.guest_email || '-')}</td>
                    <td>${escapeHtml(inv.guest_phone || '-')}</td>
                    <td>
                        ${inv.source === 'registration' 
                            ? '<span style="background: #dbeafe; color: #1e40af; padding: 3px 8px; border-radius: 4px; font-size: 11px; font-weight: 500;">👥</span>'
                            : '<span style="background: #e0f2fe; color: #0369a1; padding: 3px 8px; border-radius: 4px; font-size: 11px; font-weight: 500;">📧</span>'
                        }
                    </td>
                    <td>
                        ${inv.has_attended > 0
                            ? '<span class="status-badge attended">✓ Hadir</span>'
                            : '<span class="status-badge not-attended">○ Belum</span>'
                        }
                    </td>
                    <td>${inv.scan_time ? formatDate(inv.scan_time) : '-'}</td>
                    <td>
                        <div class="action-buttons">
                            <button onclick="showQR('${escapeHtml(inv.invitation_code)}', '${escapeHtml(inv.guest_name)}')" class="btn btn-sm" title="Lihat QR Code">
                                📱
                            </button>
                            <a href="share_invitation.php?code=${escapeHtml(inv.invitation_code)}" target="_blank" class="btn btn-success btn-sm" title="Share Undangan">
                                📤
                            </a>
                            ${inv.source === 'registration'
                                ? `<a href="registration_status.php?code=${escapeHtml(inv.invitation_code)}" target="_blank" class="btn btn-sm" title="Lihat Detail">👁️</a>`
                                : `<a href="my_invitation.php?code=${escapeHtml(inv.invitation_code)}" target="_blank" class="btn btn-sm" title="Lihat Undangan">👁️</a>
                                   <a href="?event_id=${eventId}&delete_invitation=${inv.id}" class="btn btn-danger btn-sm" onclick="return confirm('Yakin hapus undangan ini?')" title="Hapus">🗑️</a>`
                            }
                        </div>
                    </td>
                </tr>
            `).join('');
            
            // Re-apply filters after update
            filterTable();
        }

        // Utility functions
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function formatDate(dateStr) {
            const date = new Date(dateStr);
            const day = String(date.getDate()).padStart(2, '0');
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const year = date.getFullYear();
            const hours = String(date.getHours()).padStart(2, '0');
            const minutes = String(date.getMinutes()).padStart(2, '0');
            return `${day}/${month}/${year} ${hours}:${minutes}`;
        }

        function showNotification(message, type = 'success') {
            const notification = document.createElement('div');
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: ${type === 'success' ? '#10b981' : type === 'info' ? '#3b82f6' : '#ef4444'};
                color: white;
                padding: 15px 25px;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                z-index: 10000;
                animation: slideIn 0.3s ease-out;
                font-weight: 500;
            `;
            notification.textContent = message;
            document.body.appendChild(notification);

            setTimeout(() => {
                notification.style.animation = 'slideOut 0.3s ease-out';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }

        function showQR(code, guestName) {
            document.getElementById('modalGuestName').textContent = guestName;
            document.getElementById('modalCode').textContent = code;
            
            const qrContainer = document.getElementById('qrcode');
            qrContainer.innerHTML = '';
            
            currentQR = new QRCode(qrContainer, {
                text: code,
                width: 256,
                height: 256,
                colorDark: '#000000',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.H
            });
            
            document.getElementById('qrModal').classList.add('active');
        }

        function closeQR() {
            document.getElementById('qrModal').classList.remove('active');
        }

        document.getElementById('qrModal').addEventListener('click', function(e) {
            if (e.target === this) closeQR();
        });
        
        function approveRegistration(id) {
            if (!confirm('Setujui pendaftaran ini? Email undangan akan dikirim otomatis.')) return;
            
            fetch('approve_registration_v2.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({action: 'approve', id: id})
            })
            .then(res => {
                // Check if response is JSON
                const contentType = res.headers.get('content-type');
                if (contentType && contentType.includes('application/json')) {
                    return res.json();
                } else {
                    return res.text().then(text => {
                        throw new Error('Server returned non-JSON response: ' + text.substring(0, 100));
                    });
                }
            })
            .then(data => {
                if (data.success) {
                    showNotification('✅ Pendaftaran disetujui! Email undangan telah dikirim.', 'success');
                    refreshData();
                } else {
                    showNotification('❌ Gagal: ' + (data.message || 'Unknown error'), 'error');
                }
            })
            .catch(err => {
                console.error('Approval error:', err);
                showNotification('❌ Error: ' + err.message, 'error');
            });
        }
        
        function rejectRegistration(id) {
            if (!confirm('Tolak pendaftaran ini?')) return;
            
            fetch('approve_registration_v2.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({action: 'reject', id: id})
            })
            .then(res => {
                const contentType = res.headers.get('content-type');
                if (contentType && contentType.includes('application/json')) {
                    return res.json();
                } else {
                    return res.text().then(text => {
                        throw new Error('Server returned non-JSON response: ' + text.substring(0, 100));
                    });
                }
            })
            .then(data => {
                if (data.success) {
                    showNotification('✅ Pendaftaran ditolak.', 'success');
                    refreshData();
                } else {
                    showNotification('❌ Gagal: ' + (data.message || 'Unknown error'), 'error');
                }
            })
            .catch(err => {
                showNotification('❌ Error: ' + err.message, 'error');
            });
        }

        // Add CSS animations
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideIn {
                from { transform: translateX(400px); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            @keyframes slideOut {
                from { transform: translateX(0); opacity: 1; }
                to { transform: translateX(400px); opacity: 0; }
            }
            @keyframes pulse {
                0%, 100% { opacity: 1; }
                50% { opacity: 0.5; }
            }
        `;
        document.head.appendChild(style);

        // Filter and Search Functions
        function filterTable() {
            const searchInput = document.getElementById('searchInput').value.toLowerCase();
            const statusFilter = document.getElementById('statusFilter').value;
            const sourceFilter = document.getElementById('sourceFilter').value;
            const table = document.getElementById('invitationsTableBody');
            const rows = table.getElementsByTagName('tr');
            
            let visibleCount = 0;
            
            for (let i = 0; i < rows.length; i++) {
                const row = rows[i];
                const code = row.cells[0].textContent.toLowerCase();
                const name = row.cells[1].textContent.toLowerCase();
                const email = row.cells[2].textContent.toLowerCase();
                const phone = row.cells[3].textContent.toLowerCase();
                const source = row.getAttribute('data-source');
                const status = row.getAttribute('data-status');
                
                // Check search match
                const searchMatch = searchInput === '' || 
                    code.includes(searchInput) || 
                    name.includes(searchInput) || 
                    email.includes(searchInput) ||
                    phone.includes(searchInput);
                
                // Check status filter
                const statusMatch = statusFilter === 'all' || status === statusFilter;
                
                // Check source filter
                const sourceMatch = sourceFilter === 'all' || source === sourceFilter;
                
                // Show/hide row
                if (searchMatch && statusMatch && sourceMatch) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            }
            
            // Update result count
            const totalCount = rows.length;
            const resultText = visibleCount === totalCount 
                ? `Menampilkan semua ${totalCount} data`
                : `Menampilkan ${visibleCount} dari ${totalCount} data`;
            document.getElementById('filterResultCount').textContent = resultText;
        }

        function resetFilters() {
            document.getElementById('searchInput').value = '';
            document.getElementById('statusFilter').value = 'all';
            document.getElementById('sourceFilter').value = 'all';
            filterTable();
        }

        // Initialize filter count on load
        window.addEventListener('load', function() {
            filterTable();
        });

        // Start auto-refresh on page load
        window.addEventListener('load', function() {
            startAutoRefresh();
        });

        // Stop auto-refresh when page is hidden
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                stopAutoRefresh();
            } else {
                startAutoRefresh();
            }
        });
    </script>
</body>
</html>

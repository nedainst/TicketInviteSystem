<?php
require_once 'config.php';

$invitation_code = isset($_GET['code']) ? $_GET['code'] : '';
$event_id = filter_input(INPUT_GET, 'event_id', FILTER_VALIDATE_INT);
$mode = $_GET['mode'] ?? 'view'; // view, register
$guest_data = null;
$checked_in = false;
$qr_url = '';
$event = null;
$success = false;
$error = '';

// Handle email-based invitation lookup
if (isset($_GET['email']) && !empty($_GET['email'])) {
    $search_email = trim($_GET['email']);
    
    // Search in invitations table first
    $stmt = $conn->prepare("SELECT invitation_code FROM invitations WHERE guest_email = ? LIMIT 1");
    $stmt->bind_param("s", $search_email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        header('Location: guest_dashboard.php?code=' . urlencode($row['invitation_code']));
        exit;
    }
    
    // If not found, search in registrations table
    $stmt = $conn->prepare("SELECT qr_code FROM registrations WHERE email = ? AND status = 'approved' LIMIT 1");
    $stmt->bind_param("s", $search_email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        header('Location: guest_dashboard.php?code=' . urlencode($row['qr_code']));
        exit;
    }
    
    // If not found anywhere
    $error = 'Undangan tidak ditemukan untuk email: ' . htmlspecialchars($search_email);
}

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $event_id = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    
    // Validasi
    if (empty($name) || empty($email)) {
        $error = 'Nama dan Email harus diisi!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid!';
    } elseif (!$event_id) {
        $error = 'Event tidak valid!';
    } else {
        // Cek apakah sudah pernah daftar
        $check_stmt = $conn->prepare("SELECT id, status FROM registrations WHERE email = ? AND event_id = ?");
        $check_stmt->bind_param("si", $email, $event_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $existing = $check_result->fetch_assoc();
            if ($existing['status'] === 'pending') {
                $error = 'Email Anda sudah terdaftar dan menunggu persetujuan admin.';
            } elseif ($existing['status'] === 'approved') {
                $error = 'Email Anda sudah terdaftar dan disetujui. Cek email Anda untuk undangan.';
            } else {
                $error = 'Email Anda pernah ditolak. Silakan hubungi admin untuk informasi lebih lanjut.';
            }
        } else {
            // Insert pendaftaran baru
            $qr_code = 'REG-' . $event_id . '-' . time();
            $insert_stmt = $conn->prepare("INSERT INTO registrations (event_id, name, email, phone, address, notes, status, qr_code) VALUES (?, ?, ?, ?, ?, ?, 'pending', ?)");
            $insert_stmt->bind_param("issssss", $event_id, $name, $email, $phone, $address, $notes, $qr_code);
            
            if ($insert_stmt->execute()) {
                if (class_exists('Logger')) {
                    Logger::info("Pendaftaran baru dari $email untuk event ID $event_id dengan kode $qr_code");
                }
                
                // Redirect ke halaman cek pendaftaran dengan email
                header('Location: check_registration.php?email=' . urlencode($email) . '&registered=1');
                exit();
            } else {
                $error = 'Gagal menyimpan pendaftaran. Silakan coba lagi.';
            }
            $insert_stmt->close();
        }
        $check_stmt->close();
    }
}

// If code is provided, show invitation
if (!empty($invitation_code)) {
    $conn = getConnection();
    $code_normalized = strtoupper(trim($invitation_code));
    $code_escaped = $conn->real_escape_string($code_normalized);
    
    // Check in invitations table with security info
    $query = "SELECT i.id, i.event_id, i.invitation_code, i.guest_name, 
                     i.guest_email, i.guest_phone, i.created_at,
                     e.event_name, e.event_date, e.event_time, e.event_location, e.event_description,
                     a.scan_time, a.ip_address, a.device_fingerprint, a.scan_source, 'invitation' as source
              FROM invitations i
              JOIN events e ON i.event_id = e.id
              LEFT JOIN attendance a ON i.id = a.invitation_id AND a.source = 'invitation'
              WHERE UPPER(i.invitation_code) = '$code_escaped'
              
              UNION
              
              SELECT r.id, r.event_id, r.qr_code as invitation_code, r.name as guest_name, 
                     r.email as guest_email, r.phone as guest_phone, r.approved_at as created_at,
                     e.event_name, e.event_date, e.event_time, e.event_location, e.event_description,
                     a.scan_time, a.ip_address, a.device_fingerprint, a.scan_source, 'registration' as source
              FROM registrations r
              JOIN events e ON r.event_id = e.id
              LEFT JOIN attendance a ON r.id = a.invitation_id AND a.source = 'registration'
              WHERE UPPER(r.qr_code) = '$code_escaped' AND r.status = 'approved'";
    
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        $guest_data = $result->fetch_assoc();
        $checked_in = !is_null($guest_data['scan_time']);
        
        // Generate QR Code URL
        $qr_url = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($code_normalized);
    }
    
    $conn->close();
}

// If event_id is provided and mode is register, show registration form
if ($event_id && $mode === 'register') {
    $stmt = $conn->prepare("SELECT * FROM events WHERE id = ?");
    $stmt->bind_param("i", $event_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $event = $result->fetch_assoc();
    }
    $stmt->close();
}

// Get all upcoming events for registration
$events_list = [];
if (!$invitation_code && !$event_id) {
    $events_query = "SELECT id, event_name, event_date, event_time, event_location, category 
                     FROM events 
                     ORDER BY event_date ASC";
    $events_result = $conn->query($events_query);
    if ($events_result) {
        while ($row = $events_result->fetch_assoc()) {
            $events_list[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= $guest_data ? 'Undangan - ' . e($guest_data['guest_name']) : 'Dashboard Tamu' ?> | E-Invite</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
        }
        
        :root {
            --gradient-start: #3b82f6;
            --gradient-end: #60a5fa;
            --primary: #3b82f6;
            --success: #3b82f6;
            --warning: #60a5fa;
            --danger: #93c5fd;
            --text-dark: #1e293b;
            --text-gray: #64748b;
            --bg-light: #f8fafc;
            --border: #e2e8f0;
        }
        
        html, body {
            height: 100%;
            overflow-x: hidden;
        }
        
        body {
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, var(--gradient-start) 0%, var(--gradient-end) 100%);
            color: var(--text-dark);
            line-height: 1.6;
        }
        
        /* LOADING SCREEN */
        .loading-screen {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, var(--gradient-start) 0%, var(--gradient-end) 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            opacity: 1;
            transition: opacity 0.5s ease-out;
        }
        
        .loading-screen.hidden {
            opacity: 0;
            pointer-events: none;
        }
        
        .spinner {
            width: 50px;
            height: 50px;
            border: 4px solid rgba(255,255,255,0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .loading-text {
            color: white;
            margin-top: 20px;
            font-size: 14px;
            font-weight: 500;
        }
        
        /* CONTAINER */
        .container {
            max-width: 500px;
            margin: 0 auto;
            padding: 20px 15px;
            opacity: 0;
            animation: fadeInUp 0.8s cubic-bezier(0.4, 0, 0.2, 1) 0.2s forwards;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* ERROR STATE */
        .error-container {
            text-align: center;
            padding: 40px 20px;
        }
        
        .error-icon {
            font-size: 80px;
            margin-bottom: 20px;
        }
        
        .error-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
        }
        
        .error-title {
            font-size: 24px;
            font-weight: 700;
            color: var(--danger);
            margin-bottom: 10px;
        }
        
        .error-text {
            color: var(--text-gray);
            margin-bottom: 20px;
        }
        
        /* HEADER CARD */
        .header-card {
            background: white;
            border-radius: 24px;
            padding: 32px 24px;
            margin-bottom: 20px;
            box-shadow: 0 4px 24px rgba(59, 130, 246, 0.12), 0 2px 8px rgba(0,0,0,0.04);
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .header-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: linear-gradient(90deg, var(--gradient-start), var(--gradient-end));
        }
        
        .guest-avatar {
            width: 90px;
            height: 90px;
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            margin: 0 auto 18px;
            box-shadow: 0 8px 32px rgba(59, 130, 246, 0.25), 0 2px 8px rgba(59, 130, 246, 0.15);
            color: white;
            font-weight: 700;
        }
        
        .guest-name {
            font-size: 24px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 8px;
            letter-spacing: -0.5px;
        }
        
        .invitation-code {
            display: inline-block;
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
            color: var(--primary);
            padding: 10px 20px;
            border-radius: 16px;
            font-family: 'Courier New', monospace;
            font-weight: 700;
            font-size: 14px;
            letter-spacing: 2px;
            margin-top: 12px;
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.15);
        }
        
        /* EVENT CARD */
        .event-card {
            background: white;
            border-radius: 24px;
            padding: 28px 24px;
            margin-bottom: 20px;
            box-shadow: 0 4px 24px rgba(59, 130, 246, 0.12), 0 2px 8px rgba(0,0,0,0.04);
        }
        
        .event-title {
            font-size: 22px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            letter-spacing: -0.5px;
        }
        
        .event-info {
            display: flex;
            align-items: flex-start;
            padding: 14px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .event-info:last-child {
            border-bottom: none;
        }
        
        .event-icon {
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, #eff6ff, #dbeafe);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.1);
        }
        
        .event-details {
            flex: 1;
            margin-left: 16px;
        }
        
        .event-label {
            font-size: 11px;
            color: #94a3b8;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 1px;
            margin-bottom: 4px;
        }
        
        .event-value {
            font-size: 15px;
            color: var(--text-dark);
            font-weight: 600;
            margin-top: 2px;
            line-height: 1.5;
        }
        
        .event-description {
            background: var(--bg-light);
            padding: 15px;
            border-radius: 12px;
            color: var(--text-gray);
            font-size: 14px;
            line-height: 1.7;
            margin-top: 15px;
        }
        
        /* QR CODE CARD */
        .qr-card {
            background: white;
            border-radius: 24px;
            padding: 32px 24px;
            margin-bottom: 20px;
            box-shadow: 0 4px 24px rgba(59, 130, 246, 0.12), 0 2px 8px rgba(0,0,0,0.04);
            text-align: center;
        }
        
        .qr-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            letter-spacing: -0.5px;
        }
        
        .qr-container {
            background: linear-gradient(135deg, #f8fafc, #f1f5f9);
            padding: 24px;
            border-radius: 20px;
            display: inline-block;
            margin-bottom: 20px;
            box-shadow: inset 0 2px 8px rgba(0,0,0,0.04);
        }
        
        .qr-container img {
            display: block;
            width: 260px;
            height: 260px;
            border-radius: 16px;
            background: white;
            box-shadow: 0 4px 16px rgba(0,0,0,0.08);
        }
        
        .qr-instruction {
            color: var(--text-gray);
            font-size: 13px;
            line-height: 1.6;
            margin-bottom: 15px;
        }
        
        /* STATUS BADGE */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            border-radius: 50px;
            font-size: 14px;
            font-weight: 700;
            margin-top: 16px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .status-badge.checked-in {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            color: #065f46;
        }
        
        .status-badge.pending {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            color: #92400e;
        }
        
        /* ACTIONS */
        .actions {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-top: 20px;
        }
        
        .btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 16px 28px;
            border: none;
            border-radius: 16px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            font-family: 'Poppins', sans-serif;
            letter-spacing: -0.3px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            color: white;
            box-shadow: 0 4px 16px rgba(59, 130, 246, 0.3);
        }
        
        .btn-primary:active {
            transform: translateY(1px);
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3);
        }
        
        .btn-secondary {
            background: white;
            color: var(--primary);
            border: 2px solid #e0f2fe;
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.1);
        }
        
        .btn-secondary:active {
            background: #f8fafc;
        }
        
        .btn-success {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: white;
            box-shadow: 0 4px 16px rgba(59, 130, 246, 0.3);
        }
        
        .btn-download {
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            color: white;
            box-shadow: 0 4px 16px rgba(59, 130, 246, 0.3);
        }
        
        /* SHARE BUTTONS */
        .share-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-top: 15px;
        }
        
        .share-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 15px 10px;
            background: var(--bg-light);
            border-radius: 12px;
            text-decoration: none;
            color: var(--text-dark);
            font-size: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .share-btn:active {
            background: var(--border);
            transform: scale(0.95);
        }
        
        .share-icon {
            font-size: 24px;
            margin-bottom: 5px;
        }
        
        /* FOOTER */
        .footer {
            text-align: center;
            padding: 20px;
            color: white;
            font-size: 13px;
            opacity: 0.9;
        }
        
        .footer a {
            color: white;
            text-decoration: none;
            font-weight: 600;
        }
        
        /* RESPONSIVE */
        @media (max-width: 480px) {
            .container {
                padding: 15px 12px;
            }
            
            .header-card,
            .event-card,
            .qr-card {
                border-radius: 20px;
                padding: 24px 20px;
            }
            
            .guest-avatar {
                width: 80px;
                height: 80px;
                font-size: 36px;
            }
            
            .guest-name {
                font-size: 22px;
            }
            
            .event-title {
                font-size: 20px;
            }
            
            .qr-container {
                padding: 20px;
            }
            
            .qr-container img {
                width: 240px;
                height: 240px;
            }
            
            .share-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 10px;
            }
            
            .share-btn {
                padding: 14px 10px;
                font-size: 11px;
            }
            
            .btn {
                padding: 14px 24px;
                font-size: 14px;
            }
        }
        
        @media (max-width: 360px) {
            .container {
                padding: 12px 10px;
            }
            
            .header-card,
            .event-card,
            .qr-card {
                padding: 20px 16px;
            }
            
            .qr-container img {
                width: 220px;
                height: 220px;
            }
        }
        
        /* ANIMATIONS */
        .fade-in {
            animation: fadeIn 0.5s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .slide-up {
            animation: slideUp 0.5s ease-out;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* REGISTRATION FORM STYLES */
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--border);
            border-radius: 12px;
            font-size: 15px;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        textarea.form-control {
            resize: vertical;
            min-height: 80px;
        }
        

        
        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            color: #065f46;
            border: 2px solid #10b981;
        }
        
        .alert-error {
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            color: #991b1b;
            border: 2px solid #ef4444;
        }
    </style>
</head>
<body>
    <!-- Loading Screen -->
    <div class="loading-screen" id="loadingScreen">
        <div class="spinner"></div>
        <div class="loading-text">Memuat undangan...</div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <?php if (isset($_GET['registered'])): ?>
            <div class="alert alert-success slide-up">
                ✅ Pendaftaran berhasil! Silakan tunggu persetujuan dari admin. Undangan akan dikirim ke email Anda.
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error slide-up">
                ❌ <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($guest_data): ?>
            <!-- INVITATION VIEW -->
            <!-- Header Card -->
            <div class="header-card slide-up">
                <div class="guest-avatar">
                    <?= mb_substr($guest_data['guest_name'], 0, 1, 'UTF-8') ?>
                </div>
                <div class="guest-name"><?= e($guest_data['guest_name']) ?></div>
                <div class="invitation-code"><?= e($guest_data['invitation_code']) ?></div>
                
                <?php if ($checked_in): ?>
                    <div class="status-badge checked-in">
                        <span>✓</span>
                        <span>Sudah Check-in</span>
                    </div>
                <?php else: ?>
                    <div class="status-badge pending">
                        <span>⏳</span>
                        <span>Belum Check-in</span>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Event Details Card -->
            <div class="event-card fade-in">
                <div class="event-title">
                    <span>🎉</span>
                    <span><?= e($guest_data['event_name']) ?></span>
                </div>
                
                <div class="event-info">
                    <div class="event-icon">📅</div>
                    <div class="event-details">
                        <div class="event-label">Tanggal</div>
                        <div class="event-value"><?= formatTanggalIndo($guest_data['event_date']) ?></div>
                    </div>
                </div>
                
                <div class="event-info">
                    <div class="event-icon">🕐</div>
                    <div class="event-details">
                        <div class="event-label">Waktu</div>
                        <div class="event-value"><?= date('H:i', strtotime($guest_data['event_time'])) ?> WIB</div>
                    </div>
                </div>
                
                <div class="event-info">
                    <div class="event-icon">📍</div>
                    <div class="event-details">
                        <div class="event-label">Lokasi</div>
                        <div class="event-value"><?= e($guest_data['event_location']) ?></div>
                    </div>
                </div>
                
                <?php if (!empty($guest_data['event_description'])): ?>
                    <div class="event-description">
                        <?= nl2br(e($guest_data['event_description'])) ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($checked_in): ?>
                    <div class="event-info" style="margin-top: 15px; border-top: 1px solid var(--border); padding-top: 15px;">
                        <div class="event-icon">✓</div>
                        <div class="event-details">
                            <div class="event-label">Check-in Pada</div>
                            <div class="event-value"><?= date('d/m/Y H:i', strtotime($guest_data['scan_time'])) ?> WIB</div>
                        </div>
                    </div>
                    
                    <?php if ($guest_data['scan_source']): ?>
                    <div class="event-info">
                        <div class="event-icon">📱</div>
                        <div class="event-details">
                            <div class="event-label">Scan Via</div>
                            <div class="event-value"><?= e(ucfirst($guest_data['scan_source'])) ?></div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($guest_data['ip_address']): ?>
                    <div class="event-info">
                        <div class="event-icon">🌐</div>
                        <div class="event-details">
                            <div class="event-label">IP Address</div>
                            <div class="event-value" style="font-family: 'Courier New', monospace; font-size: 13px;"><?= e($guest_data['ip_address']) ?></div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($guest_data['device_fingerprint']): ?>
                    <div class="event-info">
                        <div class="event-icon">📲</div>
                        <div class="event-details">
                            <div class="event-label">Device ID</div>
                            <div class="event-value" style="font-family: 'Courier New', monospace; font-size: 11px; word-break: break-all;"><?= e(substr($guest_data['device_fingerprint'], 0, 32)) ?>...</div>
                        </div>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- QR Code Card -->
            <div class="qr-card fade-in">
                <div class="qr-title">
                    <span>📱</span>
                    <span>QR Code Check-in</span>
                </div>
                
                <div class="qr-container">
                    <img src="<?= $qr_url ?>" alt="QR Code" id="qrImage" loading="lazy">
                </div>
                
                <div class="qr-instruction">
                    Tunjukkan QR Code ini kepada panitia saat check-in di lokasi acara
                </div>
                
                <div class="actions">
                    <button class="btn btn-download" onclick="downloadQR()">
                        <span>📥</span>
                        <span>Download QR Code</span>
                    </button>
                    <button class="btn btn-secondary" onclick="shareInvitation()">
                        <span>📤</span>
                        <span>Bagikan Undangan</span>
                    </button>
                </div>
                
                <!-- Share Options -->
                <div class="share-grid" style="display: none;" id="shareOptions">
                    <a href="https://wa.me/?text=<?= urlencode('Undangan Acara: ' . $guest_data['event_name'] . "\n" . getBaseUrl() . 'guest_dashboard.php?code=' . $guest_data['invitation_code']) ?>" class="share-btn" target="_blank">
                        <span class="share-icon">💬</span>
                        <span>WhatsApp</span>
                    </a>
                    <a href="https://t.me/share/url?url=<?= urlencode(getBaseUrl() . 'guest_dashboard.php?code=' . $guest_data['invitation_code']) ?>&text=<?= urlencode('Undangan: ' . $guest_data['event_name']) ?>" class="share-btn" target="_blank">
                        <span class="share-icon">✈️</span>
                        <span>Telegram</span>
                    </a>
                    <a href="#" class="share-btn" onclick="copyLink(event)">
                        <span class="share-icon">🔗</span>
                        <span>Copy Link</span>
                    </a>
                </div>
            </div>

        <?php elseif ($event && $mode === 'register'): ?>
            <!-- REGISTRATION FORM -->
            <div class="event-card slide-up">
                <div class="event-title">
                    <span>📝</span>
                    <span>Daftar Sebagai Peserta</span>
                </div>
                
                <div class="event-info" style="background: var(--bg-light); padding: 20px; border-radius: 12px; margin-bottom: 20px;">
                    <div style="font-size: 20px; font-weight: 700; color: var(--text-dark); margin-bottom: 10px;">
                        <?= e($event['event_name']) ?>
                    </div>
                    <div style="display: flex; gap: 20px; flex-wrap: wrap; color: var(--text-gray); font-size: 14px;">
                        <div>📅 <?= date('d M Y', strtotime($event['event_date'])) ?></div>
                        <div>🕐 <?= date('H:i', strtotime($event['event_time'])) ?> WIB</div>
                        <div>📍 <?= e($event['event_location']) ?></div>
                    </div>
                </div>
                
                <form method="POST" action="">
                    <input type="hidden" name="event_id" value="<?= $event['id'] ?>">
                    
                    <div class="form-group">
                        <label for="name">Nama Lengkap *</label>
                        <input type="text" class="form-control" id="name" name="name" required placeholder="Masukkan nama lengkap Anda">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" class="form-control" id="email" name="email" required placeholder="contoh@email.com">
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Nomor Telepon</label>
                        <input type="tel" class="form-control" id="phone" name="phone" placeholder="08xxxxxxxxxx">
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Alamat</label>
                        <textarea class="form-control" id="address" name="address" placeholder="Alamat lengkap Anda"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="notes">Catatan</label>
                        <textarea class="form-control" id="notes" name="notes" placeholder="Catatan atau pesan (opsional)"></textarea>
                    </div>
                    
                    <div class="actions">
                        <button type="submit" name="register" class="btn btn-primary">
                            <span>✅</span>
                            <span>Daftar Sekarang</span>
                        </button>
                        <a href="guest_dashboard.php" class="btn btn-secondary">
                            <span>←</span>
                            <span>Kembali</span>
                        </a>
                    </div>
                </form>
            </div>
            
        <?php else: ?>
            <!-- WELCOME SCREEN -->
            <div class="header-card slide-up">
                <div class="guest-avatar" style="background: linear-gradient(135deg, #3b82f6, #60a5fa);">
                    🎉
                </div>
                <div class="guest-name" style="font-size: 26px;">Selamat Datang!</div>
                <p style="color: var(--text-gray); font-size: 15px; margin-top: 8px; line-height: 1.6;">
                    Event Ticket system
                </p>
            </div>
            
            <!-- Quick Actions -->
            <div class="event-card fade-in" style="margin-bottom: 20px;">
                <div class="event-title" style="font-size: 20px; margin-bottom: 20px;">
                    <span>🎯</span>
                    <span>Menu Utama</span>
                </div>
                
                <div style="display: grid; gap: 12px;">
                    <a href="events_list.php" class="btn btn-primary" style="width: 100%;">
                        <span>📋</span>
                        <span>Lihat Daftar Event</span>
                    </a>
                    
                    <button class="btn btn-secondary" onclick="showViewInvitationModal()" style="width: 100%;">
                        <span>🎫</span>
                        <span>Lihat Ticket Saya</span>
                    </button>
                    
                    <button class="btn btn-secondary" onclick="showCheckStatusModal()" style="width: 100%;">
                        <span>🔍</span>
                        <span>Cek Status Pendaftaran</span>
                    </button>
                </div>
            </div>
            
            <!-- Info Card -->
            <div class="event-card fade-in">
                <div class="event-title" style="font-size: 18px; margin-bottom: 16px;">
                    <span>ℹ️</span>
                    <span>Informasi</span>
                </div>
                
                <div style="background: linear-gradient(135deg, #eff6ff, #dbeafe); padding: 20px; border-radius: 16px;">
                    <div style="display: flex; gap: 12px; margin-bottom: 12px;">
                        <div style="flex-shrink: 0; font-size: 24px;">💡</div>
                        <div>
                            <div style="font-weight: 700; color: var(--text-dark); margin-bottom: 4px;">Tips</div>
                            <div style="font-size: 14px; color: var(--text-gray); line-height: 1.6;">
                                Jika Anda memiliki kode undangan, masukkan email Anda untuk melihat detail undangan dan QR code check-in.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
        <?php endif; ?>
        
        <?php if (false): // Hidden event list section ?>
            <!-- Error State -->
            <div class="error-container slide-up">
                <div class="error-icon">❌</div>
                <div class="error-card">
                    <div class="error-title">Tidak Ditemukan</div>
                    <div class="error-text">
                        Kode undangan tidak valid atau tidak ada acara yang tersedia saat ini.
                    </div>
                    <a href="index.php" class="btn btn-primary">
                        <span>🏠</span>
                        <span>Kembali ke Beranda</span>
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Modal Cek Status -->
    <div id="checkStatusModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.7); z-index: 10000; align-items: center; justify-content: center;">
        <div style="background: white; border-radius: 20px; padding: 30px; max-width: 400px; width: 90%; margin: 20px;">
            <h2 style="color: var(--text-dark); margin-bottom: 20px; font-size: 20px;">🔍 Cek Status Pendaftaran</h2>
            <p style="color: var(--text-gray); font-size: 14px; margin-bottom: 20px;">Masukkan email yang Anda gunakan untuk mendaftar</p>
            
            <form action="check_registration.php" method="POST">
                <div class="form-group">
                    <label for="check_email">Email</label>
                    <input type="email" class="form-control" id="check_email" name="email" required placeholder="contoh@email.com">
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 20px;">
                    <button type="button" class="btn btn-secondary" onclick="closeCheckStatusModal()">Batal</button>
                    <button type="submit" class="btn btn-primary">Cek Status</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal Lihat Undangan -->
    <div id="viewInvitationModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.7); z-index: 10000; align-items: center; justify-content: center;">
        <div style="background: white; border-radius: 20px; padding: 30px; max-width: 400px; width: 90%; margin: 20px;">
            <h2 style="color: var(--text-dark); margin-bottom: 20px; font-size: 20px;">🎫 Lihat Undangan</h2>
            <p style="color: var(--text-gray); font-size: 14px; margin-bottom: 20px;">Masukkan email yang terdaftar</p>
            
            <form id="viewInvitationForm" onsubmit="viewInvitation(event)">
                <div class="form-group">
                    <label for="invitation_email">Email</label>
                    <input type="email" class="form-control" id="invitation_email" name="email" required placeholder="contoh@email.com">
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 20px;">
                    <button type="button" class="btn btn-secondary" onclick="closeViewInvitationModal()">Batal</button>
                    <button type="submit" class="btn btn-primary">Lihat</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Footer -->
    <div class="footer">
        <p>Powered by <a href="index.php">E-Invitation System</a></p>
        <p style="margin-top: 5px; font-size: 12px;">© <?= date('Y') ?> All rights reserved</p>
    </div>

    <script>
        // Hide loading screen when page is loaded
        window.addEventListener('load', function() {
            setTimeout(function() {
                document.getElementById('loadingScreen').classList.add('hidden');
            }, 500);
        });
        
        // Modal functions
        function showCheckStatusModal() {
            document.getElementById('checkStatusModal').style.display = 'flex';
        }
        
        function closeCheckStatusModal() {
            document.getElementById('checkStatusModal').style.display = 'none';
        }
        
        function showViewInvitationModal() {
            document.getElementById('viewInvitationModal').style.display = 'flex';
        }
        
        function closeViewInvitationModal() {
            document.getElementById('viewInvitationModal').style.display = 'none';
        }
        
        function viewInvitation(event) {
            event.preventDefault();
            const email = document.getElementById('invitation_email').value.trim();
            if (email) {
                window.location.href = 'guest_dashboard.php?email=' + encodeURIComponent(email);
            }
        }
        
        // Close modal when clicking outside
        document.getElementById('checkStatusModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeCheckStatusModal();
            }
        });
        
        document.getElementById('viewInvitationModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeViewInvitationModal();
            }
        });

        // Download QR Code
        function downloadQR() {
            const qrImage = document.getElementById('qrImage');
            const link = document.createElement('a');
            link.href = qrImage.src;
            link.download = 'qrcode-<?= $guest_data['invitation_code'] ?? 'invitation' ?>.png';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            // Show feedback
            showToast('✅ QR Code berhasil didownload!');
        }

        // Share Invitation
        function shareInvitation() {
            const shareOptions = document.getElementById('shareOptions');
            if (shareOptions.style.display === 'none' || shareOptions.style.display === '') {
                shareOptions.style.display = 'grid';
                shareOptions.classList.add('slide-up');
            } else {
                shareOptions.style.display = 'none';
            }
        }

        // Copy Link
        function copyLink(event) {
            event.preventDefault();
            const url = window.location.href;
            
            if (navigator.clipboard) {
                navigator.clipboard.writeText(url).then(function() {
                    showToast('✅ Link berhasil dicopy!');
                }).catch(function() {
                    fallbackCopyText(url);
                });
            } else {
                fallbackCopyText(url);
            }
        }

        // Fallback copy method
        function fallbackCopyText(text) {
            const textArea = document.createElement('textarea');
            textArea.value = text;
            textArea.style.position = 'fixed';
            textArea.style.left = '-999999px';
            document.body.appendChild(textArea);
            textArea.select();
            
            try {
                document.execCommand('copy');
                showToast('✅ Link berhasil dicopy!');
            } catch (err) {
                showToast('❌ Gagal copy link');
            }
            
            document.body.removeChild(textArea);
        }

        // Toast notification
        function showToast(message) {
            const toast = document.createElement('div');
            toast.textContent = message;
            toast.style.cssText = `
                position: fixed;
                bottom: 20px;
                left: 50%;
                transform: translateX(-50%);
                background: rgba(0,0,0,0.85);
                color: white;
                padding: 12px 24px;
                border-radius: 50px;
                font-size: 14px;
                font-weight: 600;
                z-index: 10000;
                animation: slideUp 0.3s ease-out;
            `;
            
            document.body.appendChild(toast);
            
            setTimeout(function() {
                toast.style.animation = 'fadeOut 0.3s ease-out';
                setTimeout(function() {
                    document.body.removeChild(toast);
                }, 300);
            }, 2000);
        }
        
        // Prevent zoom on double tap (iOS)
        let lastTouchEnd = 0;
        document.addEventListener('touchend', function(event) {
            const now = (new Date()).getTime();
            if (now - lastTouchEnd <= 300) {
                event.preventDefault();
            }
            lastTouchEnd = now;
        }, false);
    </script>
</body>
</html>

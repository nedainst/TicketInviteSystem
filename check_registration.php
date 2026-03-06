<?php
/**
 * Cek Status Pendaftaran - Enhanced Version
 * Peserta bisa cek status pendaftaran mereka dengan email
 * Features: Real-time status, QR code display, timeline tracking
 */

require_once 'config.php';

$email = '';
$registration = null;
$error = '';
$searched = false;
$registrations = [];
$stats = ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];

// Handle GET parameter from URL (email from modal)
if (isset($_GET['email']) && !empty($_GET['email'])) {
    $_POST['email'] = $_GET['email'];
    $_SERVER['REQUEST_METHOD'] = 'POST';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $searched = true;
    
    if (empty($email)) {
        $error = 'Mohon masukkan email Anda!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid!';
    } else {
        // Get registrations with more details
        $stmt = $conn->prepare("SELECT r.*, 
                                e.event_name, e.event_date, e.event_time, e.event_location, e.event_description,
                                a.scan_time,
                                (SELECT COUNT(*) FROM registrations WHERE event_id = r.event_id AND status = 'approved') as total_participants
                                FROM registrations r
                                JOIN events e ON r.event_id = e.id
                                LEFT JOIN attendance a ON r.id = a.invitation_id AND a.source = 'registration'
                                WHERE r.email = ?
                                ORDER BY r.registered_at DESC");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $registrations[] = $row;
                $stats['total']++;
                $stats[$row['status']]++;
            }
        } else {
            $error = 'Tidak ditemukan pendaftaran dengan email tersebut.';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Cek Status Pendaftaran | E-Invite</title>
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
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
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
            max-width: 900px;
            margin: 0 auto;
            padding: 20px 15px 100px;
            opacity: 0;
            animation: fadeInUp 0.8s cubic-bezier(0.4, 0, 0.2, 1) 0.2s forwards;
            min-height: 100vh;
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
        
        /* HEADER */
        .page-header {
            background: white;
            border-radius: 24px;
            padding: 32px 24px;
            margin-bottom: 24px;
            box-shadow: 0 4px 24px rgba(59, 130, 246, 0.12), 0 2px 8px rgba(0,0,0,0.04);
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: linear-gradient(90deg, var(--gradient-start), var(--gradient-end));
        }
        
        .page-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            margin: 0 auto 16px;
            box-shadow: 0 8px 32px rgba(59, 130, 246, 0.25);
        }
        
        .page-title {
            font-size: 28px;
            font-weight: 800;
            color: var(--text-dark);
            margin-bottom: 8px;
            letter-spacing: -0.5px;
        }
        
        .page-subtitle {
            color: var(--text-gray);
            font-size: 15px;
            line-height: 1.6;
        }
        
        /* CARD */
        .card {
            background: white;
            border-radius: 24px;
            padding: 28px 24px;
            margin-bottom: 20px;
            box-shadow: 0 4px 24px rgba(59, 130, 246, 0.12), 0 2px 8px rgba(0,0,0,0.04);
        }
        
        /* FORM */
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            font-weight: 700;
            margin-bottom: 10px;
            color: var(--text-dark);
            font-size: 14px;
            letter-spacing: -0.2px;
        }
        
        input[type="email"] {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid var(--border);
            border-radius: 16px;
            font-size: 15px;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
        }
        
        /* BUTTONS */
        .btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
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
        
        /* STATS GRID */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 0;
        }
        
        .stat-card {
            background: white;
            padding: 20px 16px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 2px 12px rgba(59, 130, 246, 0.08);
            border: 2px solid #eff6ff;
        }
        
        .stat-icon {
            font-size: 28px;
            margin-bottom: 8px;
            display: block;
        }
        
        .stat-number {
            font-size: 28px;
            font-weight: 800;
            color: var(--primary);
            line-height: 1;
            margin-bottom: 6px;
            display: block;
        }
        
        .stat-label {
            font-size: 11px;
            font-weight: 700;
            color: var(--text-gray);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: block;
        }
        
        /* ALERT */
        .alert {
            padding: 18px 20px;
            border-radius: 16px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 600;
        }
        
        .alert-error {
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            color: #991b1b;
            border: 2px solid #ef4444;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            color: #065f46;
            border: 2px solid #10b981;
        }
        
        /* REGISTRATION CARDS */
        .registrations-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        
        .registrations-title {
            font-size: 20px;
            font-weight: 800;
            color: var(--text-dark);
            letter-spacing: -0.5px;
        }
        
        .registration-card {
            background: white;
            border-radius: 20px;
            padding: 24px;
            margin-bottom: 20px;
            box-shadow: 0 4px 24px rgba(59, 130, 246, 0.12), 0 2px 8px rgba(0,0,0,0.04);
            border-left: 6px solid var(--primary);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .registration-card:hover {
            transform: translateX(4px);
            box-shadow: 0 8px 32px rgba(59, 130, 246, 0.2);
        }
        
        .registration-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 20px;
            padding-bottom: 16px;
            border-bottom: 2px solid var(--bg-light);
        }
        
        .event-name {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-dark);
            line-height: 1.3;
            letter-spacing: -0.3px;
            flex: 1;
        }
        
        .status-badge {
            padding: 10px 18px;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            flex-shrink: 0;
        }
        
        .status-pending {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            color: #92400e;
        }
        
        .status-approved {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            color: #065f46;
        }
        
        .status-rejected {
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            color: #991b1b;
        }
        
        /* INFO GRID */
        .info-grid {
            display: grid;
            gap: 12px;
            margin-bottom: 20px;
        }
        
        .info-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px 16px;
            background: var(--bg-light);
            border-radius: 14px;
        }
        
        .info-icon {
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, #eff6ff, #dbeafe);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.1);
        }
        
        .info-content {
            flex: 1;
        }
        
        .info-label {
            font-size: 11px;
            color: #94a3b8;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 1px;
            margin-bottom: 4px;
        }
        
        .info-value {
            font-size: 15px;
            color: var(--text-dark);
            font-weight: 600;
            line-height: 1.4;
        }
        
        /* TIMELINE */
        .timeline {
            position: relative;
            padding-left: 40px;
            margin: 20px 0;
        }
        
        .timeline::before {
            content: '';
            position: absolute;
            left: 16px;
            top: 8px;
            bottom: 8px;
            width: 3px;
            background: linear-gradient(to bottom, var(--primary), #dbeafe);
            border-radius: 2px;
        }
        
        .timeline-item {
            position: relative;
            padding-bottom: 24px;
        }
        
        .timeline-item:last-child {
            padding-bottom: 0;
        }
        
        .timeline-dot {
            position: absolute;
            left: -32px;
            top: 4px;
            width: 12px;
            height: 12px;
            background: white;
            border: 3px solid var(--primary);
            border-radius: 50%;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
        }
        
        .timeline-dot.active {
            background: var(--primary);
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% {
                box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.2);
            }
            50% {
                box-shadow: 0 0 0 8px rgba(59, 130, 246, 0.1);
            }
        }
        
        .timeline-content {
            background: var(--bg-light);
            padding: 14px 16px;
            border-radius: 12px;
        }
        
        .timeline-title {
            font-weight: 700;
            color: var(--text-dark);
            font-size: 14px;
            margin-bottom: 4px;
        }
        
        .timeline-time {
            font-size: 12px;
            color: var(--text-gray);
        }
        
        /* QR CODE SECTION */
        .qr-section {
            text-align: center;
            padding: 24px;
            background: linear-gradient(135deg, #eff6ff, #dbeafe);
            border-radius: 16px;
            margin-top: 20px;
        }
        
        .qr-container {
            display: inline-block;
            padding: 16px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 16px rgba(59, 130, 246, 0.15);
            margin-bottom: 16px;
        }
        
        .qr-container img {
            display: block;
            width: 200px;
            height: 200px;
            border-radius: 12px;
        }
        
        .qr-label {
            font-size: 15px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 12px;
        }
        
        /* ACTION BUTTONS */
        .action-buttons {
            display: flex;
            gap: 12px;
            margin-top: 20px;
        }
        
        .btn-small {
            padding: 12px 20px;
            font-size: 14px;
            flex: 1;
        }
        
        /* REJECTION REASON */
        .rejection-box {
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            border: 2px solid #ef4444;
            padding: 18px;
            border-radius: 14px;
            margin-top: 16px;
        }
        
        .rejection-title {
            font-weight: 700;
            color: #991b1b;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .rejection-text {
            color: #991b1b;
            font-size: 14px;
            line-height: 1.6;
        }
        
        /* BACK BUTTON */
        .back-button {
            position: fixed;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 100;
            display: flex;
            align-items: center;
            gap: 10px;
            background: white;
            color: var(--primary);
            padding: 14px 28px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 700;
            font-size: 15px;
            box-shadow: 0 8px 32px rgba(59, 130, 246, 0.25), 0 4px 12px rgba(0,0,0,0.1);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .back-button:active {
            transform: translateX(-50%) translateY(2px);
            box-shadow: 0 4px 16px rgba(59, 130, 246, 0.2);
        }
        
        /* EMPTY STATE */
        .empty-state {
            text-align: center;
            padding: 48px 24px;
        }
        
        .empty-icon {
            font-size: 80px;
            margin-bottom: 16px;
            opacity: 0.5;
        }
        
        .empty-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 8px;
        }
        
        .empty-text {
            color: var(--text-gray);
            font-size: 14px;
            line-height: 1.6;
        }
        
        /* RESPONSIVE */
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 15px 12px 100px;
            }
            
            .page-header {
                padding: 24px 20px;
                border-radius: 20px;
            }
            
            .page-icon {
                width: 70px;
                height: 70px;
                font-size: 36px;
            }
            
            .page-title {
                font-size: 24px;
            }
            
            .card {
                padding: 24px 20px;
                border-radius: 20px;
            }
            
            .registration-card {
                padding: 20px;
                border-radius: 16px;
            }
            
            .registration-header {
                flex-direction: column;
            }
            
            .status-badge {
                align-self: flex-start;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .qr-container img {
                width: 180px;
                height: 180px;
            }
            
            .back-button {
                bottom: 16px;
                padding: 12px 24px;
                font-size: 14px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }
            
            .stat-card {
                padding: 16px 12px;
            }
            
            .stat-icon {
                font-size: 24px;
            }
            
            .stat-number {
                font-size: 24px;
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
            animation: slideUp 0.6s ease-out;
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
    </style>
</head>
<body>
    <!-- Loading Screen -->
    <div class="loading-screen" id="loadingScreen">
        <div class="spinner"></div>
        <div class="loading-text">Memuat data...</div>
    </div>

    <div class="container">
        <!-- Page Header -->
        <div class="page-header slide-up">
            <div class="page-icon">🔍</div>
            <div class="page-title">Cek Status Pendaftaran</div>
            <div class="page-subtitle">Masukkan email Anda untuk melihat status pendaftaran acara</div>
        </div>
        
        <!-- Search Form -->
        <div class="card fade-in">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="email">📧 Alamat Email</label>
                    <input type="email" name="email" id="email" required 
                           placeholder="nama@email.com"
                           value="<?php echo htmlspecialchars($email); ?>">
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <span>🔍</span>
                    <span>Cek Status Sekarang</span>
                </button>
            </form>
        </div>

        <!-- Results Section -->
        <?php if ($searched): ?>
            <?php if ($error): ?>
                <div class="card slide-up">
                    <div class="alert alert-error">
                        <span style="font-size: 24px;">❌</span>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                    <div class="empty-state">
                        <div class="empty-icon">📭</div>
                        <div class="empty-title">Tidak Ditemukan</div>
                        <div class="empty-text">
                            Email yang Anda masukkan tidak terdaftar dalam sistem.<br>
                            Pastikan email yang digunakan sudah benar.
                        </div>
                    </div>
                </div>
            <?php elseif (!empty($registrations)): ?>
                <!-- Statistics -->
                <div class="card fade-in">
                    <div class="registrations-header">
                        <div class="registrations-title">📊 Ringkasan Pendaftaran</div>
                    </div>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <span class="stat-icon">📝</span>
                            <span class="stat-number"><?php echo $stats['total']; ?></span>
                            <span class="stat-label">Total</span>
                        </div>
                        <div class="stat-card">
                            <span class="stat-icon">⏳</span>
                            <span class="stat-number"><?php echo $stats['pending']; ?></span>
                            <span class="stat-label">Pending</span>
                        </div>
                        <div class="stat-card">
                            <span class="stat-icon">✅</span>
                            <span class="stat-number"><?php echo $stats['approved']; ?></span>
                            <span class="stat-label">Disetujui</span>
                        </div>
                        <div class="stat-card">
                            <span class="stat-icon">❌</span>
                            <span class="stat-number"><?php echo $stats['rejected']; ?></span>
                            <span class="stat-label">Ditolak</span>
                        </div>
                    </div>
                </div>
                
                <!-- Registration Cards -->
                <?php foreach ($registrations as $index => $reg): ?>
                    <div class="registration-card slide-up" style="animation-delay: <?php echo ($index * 0.1); ?>s;">
                        <div class="registration-header">
                            <div class="event-name"><?php echo e($reg['event_name']); ?></div>
                            <span class="status-badge status-<?php echo $reg['status']; ?>">
                                <?php 
                                if ($reg['status'] === 'pending') {
                                    echo '<span>⏳</span><span>Menunggu</span>';
                                } elseif ($reg['status'] === 'approved') {
                                    echo '<span>✅</span><span>Disetujui</span>';
                                } else {
                                    echo '<span>❌</span><span>Ditolak</span>';
                                }
                                ?>
                            </span>
                        </div>
                        
                        <div class="info-grid">
                            <div class="info-item">
                                <div class="info-icon">📅</div>
                                <div class="info-content">
                                    <div class="info-label">Tanggal Acara</div>
                                    <div class="info-value"><?php echo date('d F Y', strtotime($reg['event_date'])); ?></div>
                                </div>
                            </div>
                            
                            <div class="info-item">
                                <div class="info-icon">🕐</div>
                                <div class="info-content">
                                    <div class="info-label">Waktu</div>
                                    <div class="info-value"><?php echo date('H:i', strtotime($reg['event_time'])); ?> WIB</div>
                                </div>
                            </div>
                            
                            <div class="info-item">
                                <div class="info-icon">📍</div>
                                <div class="info-content">
                                    <div class="info-label">Lokasi</div>
                                    <div class="info-value"><?php echo e($reg['event_location']); ?></div>
                                </div>
                            </div>
                            
                            <div class="info-item">
                                <div class="info-icon">👥</div>
                                <div class="info-content">
                                    <div class="info-label">Total Peserta</div>
                                    <div class="info-value"><?php echo number_format($reg['total_participants']); ?> Orang</div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Timeline -->
                        <div class="timeline">
                            <div class="timeline-item">
                                <div class="timeline-dot"></div>
                                <div class="timeline-content">
                                    <div class="timeline-title">📝 Pendaftaran Diterima</div>
                                    <div class="timeline-time"><?php echo date('d M Y, H:i', strtotime($reg['registered_at'])); ?> WIB</div>
                                </div>
                            </div>
                            
                            <?php if ($reg['status'] === 'approved' && !empty($reg['approved_at'])): ?>
                                <div class="timeline-item">
                                    <div class="timeline-dot"></div>
                                    <div class="timeline-content">
                                        <div class="timeline-title">✅ Disetujui Admin</div>
                                        <div class="timeline-time"><?php echo date('d M Y, H:i', strtotime($reg['approved_at'])); ?> WIB</div>
                                    </div>
                                </div>
                                
                                <?php if (!empty($reg['scan_time'])): ?>
                                    <div class="timeline-item">
                                        <div class="timeline-dot active"></div>
                                        <div class="timeline-content">
                                            <div class="timeline-title">🎉 Check-in Berhasil</div>
                                            <div class="timeline-time"><?php echo date('d M Y, H:i', strtotime($reg['scan_time'])); ?> WIB</div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="timeline-item">
                                        <div class="timeline-dot active"></div>
                                        <div class="timeline-content">
                                            <div class="timeline-title">⏳ Menunggu Check-in</div>
                                            <div class="timeline-time">Tunjukkan QR Code saat acara</div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            <?php elseif ($reg['status'] === 'pending'): ?>
                                <div class="timeline-item">
                                    <div class="timeline-dot active"></div>
                                    <div class="timeline-content">
                                        <div class="timeline-title">⏳ Menunggu Persetujuan</div>
                                        <div class="timeline-time">Admin sedang meninjau pendaftaran Anda</div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Actions / QR Code -->
                        <?php if ($reg['status'] === 'approved' && !empty($reg['qr_code'])): ?>
                            <div class="qr-section">
                                <div class="qr-label">🎫 QR Code Check-in</div>
                                <div class="qr-container">
                                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=<?php echo urlencode($reg['qr_code']); ?>" 
                                         alt="QR Code" loading="lazy">
                                </div>
                                <div style="font-size: 13px; color: var(--text-gray); margin-bottom: 12px;">
                                    Tunjukkan QR Code ini saat check-in
                                </div>
                            </div>
                            
                            <div class="action-buttons">
                                <a href="guest_dashboard.php?code=<?php echo urlencode($reg['qr_code']); ?>" 
                                   class="btn btn-primary btn-small">
                                    <span>🎫</span>
                                    <span>Lihat Detail</span>
                                </a>
                                <button onclick="downloadQR('<?php echo $reg['qr_code']; ?>')" 
                                        class="btn btn-secondary btn-small">
                                    <span>📥</span>
                                    <span>Download QR</span>
                                </button>
                            </div>
                        <?php elseif ($reg['status'] === 'pending'): ?>
                            <div class="alert alert-success" style="margin-top: 20px;">
                                <span>⏳</span>
                                <span>Pendaftaran Anda sedang ditinjau admin. Undangan akan dikirim ke email Anda setelah disetujui.</span>
                            </div>
                        <?php elseif ($reg['status'] === 'rejected' && !empty($reg['rejection_reason'])): ?>
                            <div class="rejection-box">
                                <div class="rejection-title">❌ Alasan Penolakan</div>
                                <div class="rejection-text"><?php echo nl2br(e($reg['rejection_reason'])); ?></div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Back Button -->
    <a href="guest_dashboard.php" class="back-button">
        <span>←</span>
        <span>Kembali</span>
    </a>

    <script>
        // Hide loading screen
        window.addEventListener('load', function() {
            setTimeout(function() {
                document.getElementById('loadingScreen').classList.add('hidden');
            }, 500);
        });
        
        // Download QR Code function
        function downloadQR(code) {
            const qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' + encodeURIComponent(code);
            const link = document.createElement('a');
            link.href = qrUrl;
            link.download = 'qrcode-' + code + '.png';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            showToast('✅ QR Code berhasil didownload!');
        }
        
        // Toast notification
        function showToast(message) {
            const toast = document.createElement('div');
            toast.textContent = message;
            toast.style.cssText = `
                position: fixed;
                bottom: 80px;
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
        
        // Prevent zoom on double tap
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

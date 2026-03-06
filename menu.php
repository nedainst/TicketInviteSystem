<?php
session_start();
require_once 'config.php';

// Check authentication
checkAdminLogin();

$admin_name = $_SESSION['admin_name'] ?? 'Admin';
$admin_role = $_SESSION['admin_role'] ?? 'admin';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Admin - E-Invitation System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        :root {
            --primary: #3b82f6;
            --primary-dark: #2563eb;
            --success: #3b82f6;
            --warning: #60a5fa;
            --danger: #93c5fd;
            --info: #0ea5e9;
            --text-dark: #1e293b;
            --text-gray: #64748b;
            --bg-light: #f8fafc;
            --border: #e2e8f0;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            background: white;
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header-left h1 {
            color: var(--text-dark);
            font-size: 2em;
            margin-bottom: 8px;
        }
        
        .header-left p {
            color: var(--text-gray);
        }
        
        .header-right {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-badge {
            background: var(--primary);
            color: white;
            padding: 8px 16px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9em;
        }
        
        .btn-logout {
            padding: 10px 20px;
            background: var(--danger);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .btn-logout:hover {
            background: #60a5fa;
            transform: translateY(-2px);
        }
        
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .menu-card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            transition: all 0.3s;
            text-decoration: none;
            color: inherit;
            display: block;
        }
        
        .menu-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
        }
        
        .menu-icon {
            font-size: 3em;
            margin-bottom: 15px;
            display: block;
        }
        
        .menu-card h3 {
            color: var(--text-dark);
            font-size: 1.3em;
            margin-bottom: 8px;
        }
        
        .menu-card p {
            color: var(--text-gray);
            font-size: 0.9em;
            line-height: 1.5;
        }
        
        .menu-badge {
            display: inline-block;
            padding: 4px 12px;
            background: var(--success);
            color: white;
            border-radius: 20px;
            font-size: 0.7em;
            font-weight: 700;
            margin-top: 10px;
            text-transform: uppercase;
        }
        
        .menu-badge.new {
            background: var(--warning);
        }
        
        .menu-badge.admin-only {
            background: var(--danger);
        }
        
        .section-title {
            color: white;
            font-size: 1.5em;
            font-weight: 700;
            margin-bottom: 20px;
            padding-left: 10px;
        }
        
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                text-align: center;
                gap: 20px;
            }
            
            .menu-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- HEADER -->
        <div class="header">
            <div class="header-left">
                <h1>🎫 Menu Admin E-Invitation</h1>
                <p>Sistem Manajemen Undangan Digital Enterprise</p>
            </div>
            <div class="header-right">
                <span class="user-badge">👤 <?php echo e($admin_name); ?> (<?php echo e($admin_role); ?>)</span>
                <a href="logout.php" class="btn-logout">🚪 Logout</a>
            </div>
        </div>

        <!-- DASHBOARD & ANALYTICS -->
        <h2 class="section-title">📊 Dashboard & Analytics</h2>
        <div class="menu-grid">
            <a href="dashboard.php" class="menu-card">
                <span class="menu-icon">📊</span>
                <h3>Dashboard Real-time</h3>
                <p>Dashboard interaktif dengan grafik statistik real-time dan auto-refresh</p>
                <span class="menu-badge new">New!</span>
            </a>
            
            <a href="admin.php" class="menu-card">
                <span class="menu-icon">🏠</span>
                <h3>Dashboard Klasik</h3>
                <p>Halaman admin utama untuk manajemen acara dan overview sistem</p>
            </a>
            
            <a href="report.php" class="menu-card">
                <span class="menu-icon">📈</span>
                <h3>Laporan Kehadiran</h3>
                <p>Lihat dan export laporan kehadiran per acara dalam format Excel/PDF</p>
            </a>
        </div>

        <!-- EVENT & INVITATION MANAGEMENT -->
        <h2 class="section-title">🎪 Manajemen Acara & Undangan</h2>
        <div class="menu-grid">
            <a href="events.php" class="menu-card">
                <span class="menu-icon">🎪</span>
                <h3>Kelola Acara & Undangan</h3>
                <p>Kelola acara, undangan manual, dan approve pendaftaran peserta</p>
            </a>
            
            <a href="import_guests.php" class="menu-card">
                <span class="menu-icon">📤</span>
                <h3>Import Tamu (CSV/Excel)</h3>
                <p>Upload file CSV atau Excel untuk membuat undangan secara massal</p>
                <span class="menu-badge new">New!</span>
            </a>
            
            <a href="export_data.php" class="menu-card">
                <span class="menu-icon">📥</span>
                <h3>Export Data</h3>
                <p>Download data undangan dan kehadiran dalam format Excel atau CSV</p>
                <span class="menu-badge new">New!</span>
            </a>
        </div>

        <!-- SCANNING & VALIDATION -->
        <h2 class="section-title">📱 Scanning & Validasi</h2>
        <div class="menu-grid">
            <a href="scan_qr.php" class="menu-card">
                <span class="menu-icon">📱</span>
                <h3>Scan QR Code</h3>
                <p>Scan QR code undangan untuk check-in tamu menggunakan kamera</p>
            </a>
            
            <a href="display_barcode.php" class="menu-card">
                <span class="menu-icon">🎫</span>
                <h3>Display QR Codes</h3>
                <p>Tampilkan dan cetak semua QR code undangan untuk satu acara</p>
            </a>
            
            <a href="validate_guest_checkin.php" class="menu-card">
                <span class="menu-icon">✅</span>
                <h3>Validasi Check-in</h3>
                <p>Validasi manual check-in tamu tanpa scan QR code</p>
            </a>
        </div>

        <!-- EMAIL & NOTIFICATIONS -->
        <h2 class="section-title">📧 Email & Notifikasi</h2>
        <div class="menu-grid">
            <a href="send_reminders.php" class="menu-card">
                <span class="menu-icon">📧</span>
                <h3>Kirim Reminder Email</h3>
                <p>Kirim email reminder otomatis H-3 dan H-1 ke semua tamu</p>
                <span class="menu-badge new">New!</span>
            </a>
            
            <a href="share_invitation.php" class="menu-card">
                <span class="menu-icon">📨</span>
                <h3>Share Undangan</h3>
                <p>Share undangan melalui WhatsApp, Email, atau Social Media</p>
            </a>
        </div>

        <!-- USER & SECURITY MANAGEMENT -->
        <h2 class="section-title">👥 User & Keamanan</h2>
        <div class="menu-grid">
            <a href="security_monitoring.php" class="menu-card">
                <span class="menu-icon">🛡️</span>
                <h3>Security Monitoring</h3>
                <p>Monitor keamanan sistem, deteksi aktivitas mencurigakan, dan kelola blacklist</p>
                <span class="menu-badge new">New!</span>
            </a>
            
            <a href="manage_admin.php" class="menu-card">
                <span class="menu-icon">👥</span>
                <h3>Kelola Admin</h3>
                <p>Manajemen multi-admin dengan 3 role: Super Admin, Admin, Operator</p>
                <span class="menu-badge new">New!</span>
                <?php if ($admin_role !== 'super_admin'): ?>
                    <span class="menu-badge admin-only">Super Admin Only</span>
                <?php endif; ?>
            </a>
            
            <a href="activity_log.php" class="menu-card">
                <span class="menu-icon">📋</span>
                <h3>Activity Log</h3>
                <p>Audit trail semua aktivitas admin untuk keamanan dan tracking</p>
                <span class="menu-badge new">New!</span>
            </a>
            
            <a href="login.php" class="menu-card">
                <span class="menu-icon">🔐</span>
                <h3>Ganti Password</h3>
                <p>Update password dan pengaturan akun Anda</p>
            </a>
        </div>

        <!-- API & INTEGRATION -->
        <h2 class="section-title">🔌 API & Integrasi</h2>
        <div class="menu-grid">
            <a href="api/v1/" class="menu-card">
                <span class="menu-icon">🔌</span>
                <h3>RESTful API</h3>
                <p>API endpoint untuk integrasi dengan aplikasi mobile atau sistem lain</p>
                <span class="menu-badge new">New!</span>
            </a>
            
            <a href="API_DOCUMENTATION.md" class="menu-card" target="_blank">
                <span class="menu-icon">📖</span>
                <h3>Dokumentasi API</h3>
                <p>Dokumentasi lengkap API endpoints, authentication, dan contoh request</p>
            </a>
        </div>

        <!-- DOCUMENTATION -->
        <h2 class="section-title">📚 Dokumentasi</h2>
        <div class="menu-grid">
            <a href="ADMIN_MANUAL.md" class="menu-card" target="_blank">
                <span class="menu-icon">📖</span>
                <h3>Manual Admin</h3>
                <p>Panduan lengkap penggunaan sistem untuk admin</p>
            </a>
            
            <a href="FEATURE_LIST.md" class="menu-card" target="_blank">
                <span class="menu-icon">📝</span>
                <h3>Daftar Fitur</h3>
                <p>List lengkap semua fitur sistem dengan penjelasan</p>
            </a>
            
            <a href="README.md" class="menu-card" target="_blank">
                <span class="menu-icon">ℹ️</span>
                <h3>README</h3>
                <p>Informasi umum tentang sistem E-Invitation</p>
            </a>
        </div>
    </div>
</body>
</html>

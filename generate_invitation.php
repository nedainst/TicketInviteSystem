<?php
session_start();
require_once 'config.php';

// Redirect to new invitations page
if (isset($_GET['event_id'])) {
    header('Location: invitations.php?event_id=' . (int)$_GET['event_id']);
} else {
    header('Location: events.php');
}
exit;

$event_id = (int)$_GET['event_id'];
$conn = getConnection();
global $pdo;

$event_query = $conn->query("SELECT * FROM events WHERE id = $event_id");
if ($event_query->num_rows == 0) {
    die("Acara tidak ditemukan!");
}
$event = $event_query->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_invitation'])) {
    $guest_name = $conn->real_escape_string(trim($_POST['guest_name']));
    $guest_email = $conn->real_escape_string(trim($_POST['guest_email']));
    $guest_phone = $conn->real_escape_string(trim($_POST['guest_phone']));
    
    if (empty($guest_name)) {
        $error = "Nama tamu tidak boleh kosong!";
    } elseif (strlen($guest_name) > 255) {
        $error = "Nama tamu terlalu panjang!";
    } else {
        $invitation_code = generateUniqueCode();
        $sql = "INSERT INTO invitations (event_id, invitation_code, guest_name, guest_email, guest_phone) 
                VALUES ($event_id, '$invitation_code', '$guest_name', '$guest_email', '$guest_phone')";
        
        if ($conn->query($sql)) {
            $success = "Ticket berhasil dibuat!";
            logActivity($pdo, $_SESSION['admin_id'], 'create_invitation', "Created invitation for: $guest_name (Event ID: $event_id)");
            $guest_name = $guest_email = $guest_phone = '';
        } else {
            $error = "Error: " . $conn->error;
        }
    }
}

if (isset($_GET['delete_invitation'])) {
    $invitation_id = (int)$_GET['delete_invitation'];
    $inv = $conn->query("SELECT guest_name FROM invitations WHERE id = $invitation_id")->fetch_assoc();
    if ($conn->query("DELETE FROM invitations WHERE id = $invitation_id")) {
        $success = "Ticket berhasil dihapus!";
        logActivity($pdo, $_SESSION['admin_id'], 'delete_invitation', "Deleted invitation for: " . ($inv['guest_name'] ?? 'Unknown'));
    }
}

$invitations = $conn->query("SELECT i.*, 
                             (SELECT COUNT(*) FROM attendance WHERE invitation_id = i.id) as has_attended
                             FROM invitations i 
                             WHERE i.event_id = $event_id 
                             ORDER BY i.created_at DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Ticket - <?php echo e($event['event_name']); ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        :root {
            --navbar-height: 70px;
            --primary: #0ea5e9;
            --primary-dark: #0284c7;
            --primary-light: #e0f2fe;
            --text-dark: #1e293b;
            --text-light: #64748b;
            --bg-light: #f8fafc;
            --bg-lighter: #f1f5f9;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
            --shadow-lg: 0 10px 15px rgba(0, 0, 0, 0.1);
        }
        
        body {
            background: linear-gradient(135deg, #f0f4f8 0%, #e9f0f8 100%);
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            color: var(--text-dark);
            min-height: 100vh;
        }
        
        /* NAVBAR */
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: var(--navbar-height);
            background: white;
            border-bottom: 2px solid var(--primary-light);
            box-shadow: var(--shadow-lg);
            z-index: 1000;
            display: flex;
            align-items: center;
            padding: 0 20px;
        }
        
        .navbar-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5em;
            color: var(--primary);
            cursor: pointer;
            margin-right: 15px;
            transition: transform 0.3s ease;
        }
        
        .navbar-toggle:hover {
            transform: scale(1.15);
        }
        
        .navbar-brand {
            font-size: 1.3em;
            font-weight: 800;
            color: var(--primary);
            margin-right: auto;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .navbar-menu {
            display: flex;
            gap: 30px;
            align-items: center;
        }
        
        .navbar-menu a {
            color: var(--text-light);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9em;
            transition: all 0.3s ease;
            padding: 8px 0;
            border-bottom: 2px solid transparent;
        }
        
        .navbar-menu a:hover {
            color: var(--primary);
            border-bottom-color: var(--primary);
        }
        
        /* SIDEBAR */
        .sidebar {
            position: fixed;
            left: 0;
            top: var(--navbar-height);
            width: 280px;
            height: calc(100vh - var(--navbar-height));
            background: white;
            border-right: 1px solid var(--bg-lighter);
            overflow-y: auto;
            padding: 25px 0;
            z-index: 999;
            transform: translateX(0);
            transition: transform 0.4s ease;
            box-shadow: var(--shadow);
        }
        
        .sidebar.hidden {
            transform: translateX(-100%);
        }
        
        .sidebar-menu {
            list-style: none;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 14px 20px;
            color: var(--text-light);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95em;
            border-left: 4px solid transparent;
            transition: all 0.3s ease;
        }
        
        .sidebar-menu a:hover {
            background: var(--bg-lighter);
            color: var(--primary);
        }
        
        .sidebar-menu a.active {
            color: var(--primary);
            background: linear-gradient(90deg, var(--primary-light) 0%, transparent 100%);
            border-left-color: var(--primary);
            padding-left: 24px;
        }
        
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: var(--navbar-height);
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 998;
        }
        
        .sidebar-overlay.active {
            display: block;
        }
        
        /* MAIN CONTENT */
        .main-container {
            margin-left: 280px;
            margin-top: var(--navbar-height);
            padding: 40px 30px;
            min-height: calc(100vh - var(--navbar-height));
            transition: margin-left 0.4s ease;
        }
        
        .main-container.expanded {
            margin-left: 0;
        }
        
        /* CONTENT WRAPPER */
        .content-wrapper {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        /* PAGE HEADER */
        .page-header {
            margin-bottom: 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .page-header h1 {
            font-size: 2rem;
            color: var(--primary);
            font-weight: 800;
            margin: 0;
        }
        
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            background: var(--text-light);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.9em;
            transition: all 0.3s ease;
        }
        
        .back-link:hover {
            background: var(--text-dark);
            transform: translateY(-2px);
        }
        
        /* EVENT INFO BANNER */
        .event-info-banner {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 40px;
            box-shadow: var(--shadow-lg);
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
        }
        
        .event-info-item {
            display: flex;
            gap: 15px;
            align-items: flex-start;
        }
        
        .event-info-icon {
            font-size: 2em;
            flex-shrink: 0;
            opacity: 0.9;
        }
        
        .event-info-label {
            font-size: 0.75em;
            opacity: 0.8;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 700;
        }
        
        .event-info-value {
            font-size: 1.1em;
            font-weight: 700;
            margin-top: 5px;
        }
        
        /* ALERTS */
        .alert {
            padding: 18px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            font-weight: 500;
            border-left: 5px solid;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideDown 0.4s ease;
            box-shadow: var(--shadow);
        }
        
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .alert-success {
            background: #ecfdf5;
            color: #065f46;
            border-left-color: #3b82f6;
        }
        
        .alert-danger {
            background: #fef2f2;
            color: #991b1b;
            border-left-color: #93c5fd;
        }
        
        /* GRID LAYOUT */
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            gap: 30px;
        }
        
        /* CARD */
        .card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: var(--shadow);
            border: 1px solid var(--bg-lighter);
            transition: all 0.3s ease;
            height: fit-content;
        }
        
        .card:hover {
            box-shadow: var(--shadow-lg);
        }
        
        .card h2 {
            color: var(--primary);
            margin: 0 0 25px 0;
            font-size: 1.4em;
            font-weight: 700;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--bg-lighter);
        }
        
        /* FORM */
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group:last-child {
            margin-bottom: 0;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--text-dark);
            font-weight: 700;
            font-size: 0.95em;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--bg-lighter);
            border-radius: 8px;
            font-size: 1em;
            font-family: inherit;
            background: var(--bg-light);
            transition: all 0.3s ease;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: var(--primary);
            background: white;
            box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.1);
        }
        
        .form-group input::placeholder {
            color: var(--text-light);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            padding: 14px 28px;
            border: none;
            border-radius: 8px;
            font-size: 1em;
            font-weight: 700;
            cursor: pointer;
            width: 100%;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            margin-top: 10px;
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(14, 165, 233, 0.3);
        }
        
        .btn-primary:active {
            transform: translateY(-1px);
        }
        
        /* TABLE */
        .table-wrapper {
            overflow-x: auto;
            margin-top: 20px;
            border-radius: 8px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.95em;
        }
        
        thead {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
        }
        
        th {
            padding: 16px;
            text-align: left;
            font-weight: 700;
        }
        
        td {
            padding: 16px;
            border-bottom: 1px solid var(--bg-lighter);
        }
        
        tbody tr {
            transition: all 0.2s ease;
        }
        
        tbody tr:hover {
            background: var(--bg-light);
        }
        
        /* BADGES */
        .code-badge {
            display: inline-block;
            background: var(--bg-lighter);
            padding: 6px 12px;
            border-radius: 6px;
            font-family: 'Courier New', monospace;
            font-size: 0.85em;
            color: var(--primary);
            font-weight: 700;
            word-break: break-all;
        }
        
        .status-badge {
            display: inline-block;
            padding: 8px 14px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 700;
            text-align: center;
        }
        
        .status-attended {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }
        
        /* ACTION BUTTONS */
        .btn-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .btn-action {
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.8em;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: white;
            box-shadow: var(--shadow);
        }
        
        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(59, 130, 246, 0.3);
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #93c5fd, #60a5fa);
            color: white;
            box-shadow: var(--shadow);
        }
        
        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(239, 68, 68, 0.3);
        }
        
        /* EMPTY STATE */
        .empty-state {
            text-align: center;
            padding: 60px 40px;
            color: var(--text-light);
        }
        
        .empty-icon {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.8;
        }
        
        .empty-state p {
            font-size: 1em;
            margin: 10px 0;
            line-height: 1.6;
        }
        
        .empty-state strong {
            color: var(--text-dark);
            font-weight: 700;
        }
        
        /* RESPONSIVE */
        @media (max-width: 1024px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
            
            .card {
                height: auto;
            }
        }
        
        @media (max-width: 768px) {
            .navbar-toggle {
                display: block;
            }
            
            .navbar-menu {
                display: none;
            }
            
            .sidebar {
                width: 100%;
                transform: translateX(-100%);
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-container {
                margin-left: 0;
                padding: 20px 15px;
            }
            
            .page-header {
                flex-direction: column-reverse;
                margin-bottom: 30px;
            }
            
            .page-header h1 {
                font-size: 1.6rem;
            }
            
            .event-info-banner {
                grid-template-columns: 1fr;
                padding: 20px;
                gap: 20px;
                margin-bottom: 30px;
            }
            
            .card {
                padding: 20px;
                margin-bottom: 20px;
            }
            
            .card h2 {
                font-size: 1.2em;
                margin-bottom: 20px;
            }
            
            .table-wrapper {
                margin-top: 15px;
            }
            
            table {
                font-size: 0.85em;
            }
            
            th, td {
                padding: 12px;
            }
            
            .btn-action {
                padding: 6px 10px;
                font-size: 0.75em;
            }
        }
        
        @media (max-width: 480px) {
            .navbar-brand {
                font-size: 1.1em;
            }
            
            .main-container {
                padding: 16px 12px;
            }
            
            .page-header h1 {
                font-size: 1.4rem;
            }
            
            .event-info-banner {
                padding: 16px;
            }
            
            .event-info-icon {
                font-size: 1.5em;
            }
            
            .card {
                padding: 16px;
            }
            
            .form-group input {
                padding: 10px;
                font-size: 16px;
            }
            
            .btn-primary {
                padding: 12px 20px;
            }
            
            table {
                font-size: 0.8em;
            }
            
            th, td {
                padding: 10px 6px;
            }
            
            .btn-action {
                padding: 5px 8px;
                font-size: 0.65em;
                display: block;
                width: 100%;
                text-align: center;
            }
            
            .btn-actions {
                flex-direction: column;
                gap: 6px;
            }
            
            .empty-state {
                padding: 40px 20px;
            }
            
            .empty-icon {
                font-size: 3rem;
            }
        }
    </style>
</head>
<body>
    <!-- NAVBAR -->
    <nav class="navbar">
        <button class="navbar-toggle" id="sidebarToggle">☰</button>
        <a href="admin.php" class="navbar-brand">🎫 Generate</a>
        <div class="navbar-menu">
            <a href="admin.php">Acara</a>
            <a href="scan_qr.php">Scan</a>
            <a href="report.php">Laporan</a>
        </div>
    </nav>
    
    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
        <ul class="sidebar-menu">
            <li><a href="admin.php">📋 Acara</a></li>
            <li><a href="generate_invitation.php" class="active">🎫 Generate</a></li>
            <li><a href="scan_qr.php">📱 Scan</a></li>
            <li><a href="report.php">📊 Laporan</a></li>
            <li><a href="index.php">🏠 Beranda</a></li>
        </ul>
    </aside>
    
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    
    <!-- MAIN CONTENT -->
    <div class="main-container" id="mainContainer">
        <div class="content-wrapper">
            <!-- PAGE HEADER -->
            <div class="page-header">
                <h1>📨 Generate Ticket</h1>
                <a href="admin.php" class="back-link">← Kembali</a>
            </div>
            
            <!-- EVENT INFO BANNER -->
            <div class="event-info-banner">
                <div class="event-info-item">
                    <div class="event-info-icon">🎫</div>
                    <div>
                        <div class="event-info-label">Nama Acara</div>
                        <div class="event-info-value"><?php echo e($event['event_name']); ?></div>
                    </div>
                </div>
                <div class="event-info-item">
                    <div class="event-info-icon">📅</div>
                    <div>
                        <div class="event-info-label">Tanggal</div>
                        <div class="event-info-value"><?php echo formatTanggalIndo($event['event_date']); ?></div>
                    </div>
                </div>
                <div class="event-info-item">
                    <div class="event-info-icon">🕐</div>
                    <div>
                        <div class="event-info-label">Waktu</div>
                        <div class="event-info-value"><?php echo date('H:i', strtotime($event['event_time'])); ?> WIB</div>
                    </div>
                </div>
                <div class="event-info-item">
                    <div class="event-info-icon">📍</div>
                    <div>
                        <div class="event-info-label">Lokasi</div>
                        <div class="event-info-value"><?php echo e($event['event_location']); ?></div>
                    </div>
                </div>
            </div>
            
            <!-- ALERTS -->
            <?php if (isset($success)): ?>
                <div class="alert alert-success">
                    <span>✅</span>
                    <span><?php echo e($success); ?></span>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger">
                    <span>❌</span>
                    <span><?php echo e($error); ?></span>
                </div>
            <?php endif; ?>
            
            <!-- CONTENT GRID -->
            <div class="content-grid">
                <!-- FORM COLUMN -->
                <div class="card">
                    <h2>✨ Buat Ticket Baru</h2>
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="guest_name">Nama Tamu *</label>
                            <input type="text" id="guest_name" name="guest_name" required 
                                   placeholder="Masukkan nama lengkap tamu"
                                   value="<?php echo isset($guest_name) ? e($guest_name) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="guest_email">Email Tamu</label>
                            <input type="email" id="guest_email" name="guest_email" 
                                   placeholder="email@contoh.com"
                                   value="<?php echo isset($guest_email) ? e($guest_email) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="guest_phone">No. Telepon</label>
                            <input type="tel" id="guest_phone" name="guest_phone" 
                                   placeholder="08xxxxxxxxxx" maxlength="50"
                                   value="<?php echo isset($guest_phone) ? e($guest_phone) : ''; ?>">
                        </div>
                        
                        <button type="submit" name="create_invitation" class="btn-primary">
                            🎫 Generate Ticket
                        </button>
                    </form>
                </div>
                
                <!-- LIST COLUMN -->
                <div class="card">
                    <h2>📋 Daftar Ticket (<?php echo $invitations->num_rows; ?>)</h2>
                    
                    <?php if ($invitations && $invitations->num_rows > 0): ?>
                        <div class="table-wrapper">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Nama Tamu</th>
                                        <th>Kontak</th>
                                        <th>Kode</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($inv = $invitations->fetch_assoc()): ?>
                                        <tr>
                                            <td><strong><?php echo e($inv['guest_name']); ?></strong></td>
                                            <td>
                                                <?php if ($inv['guest_email']): ?>
                                                    <small>📧 <?php echo e($inv['guest_email']); ?></small><br>
                                                <?php endif; ?>
                                                <?php if ($inv['guest_phone']): ?>
                                                    <small>📱 <?php echo e($inv['guest_phone']); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td><span class="code-badge"><?php echo e($inv['invitation_code']); ?></span></td>
                                            <td>
                                                <span class="status-badge <?php echo $inv['has_attended'] > 0 ? 'status-attended' : 'status-pending'; ?>">
                                                    <?php echo $inv['has_attended'] > 0 ? '✓ Hadir' : '⏳ Belum'; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-actions">
                                                    <a href="share_invitation.php?invitation_id=<?php echo $inv['id']; ?>" 
                                                       class="btn-action btn-secondary" title="Share">📨</a>
                                                    <a href="invitation.php?code=<?php echo $inv['invitation_code']; ?>" 
                                                       target="_blank" class="btn-action btn-secondary" title="View">👁️</a>
                                                    <a href="?event_id=<?php echo $event_id; ?>&delete_invitation=<?php echo $inv['id']; ?>" 
                                                       class="btn-action btn-danger" title="Delete"
                                                       onclick="return confirm('Yakin ingin menghapus ticket ini?')">🗑️</a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-icon">📭</div>
                                <p><strong>Belum ada ticket</strong></p>
                                <p>Buat ticket baru di sisi kiri untuk memulai</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        const btn = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        const main = document.getElementById('mainContainer');
        
        btn.addEventListener('click', () => {
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        });
        
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>

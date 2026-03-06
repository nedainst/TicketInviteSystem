<?php
session_start();
require_once 'config.php';

// Check authentication
checkAdminLogin();

$conn = getConnection();

// Ambil event_id jika ada
$event_id = isset($_GET['event_id']) ? (int)$_GET['event_id'] : 0;

// Ambil semua acara untuk dropdown
$events = $conn->query("SELECT * FROM events ORDER BY event_date DESC");

// Query untuk laporan
if ($event_id > 0) {
    // Laporan untuk acara tertentu
    $event_query = $conn->query("SELECT * FROM events WHERE id = $event_id");
    $event = $event_query->fetch_assoc();
    
    // Ambil data kehadiran dengan info security
    $attendance_query = "SELECT i.guest_name, i.guest_email, i.guest_phone, i.invitation_code,
                         a.scan_time, a.scan_status, a.ip_address, a.device_fingerprint, 
                         a.location_lat, a.location_lng, a.scan_source
                         FROM invitations i
                         LEFT JOIN attendance a ON i.id = a.invitation_id
                         WHERE i.event_id = $event_id
                         ORDER BY a.scan_time DESC, i.guest_name ASC";
    $attendances = $conn->query($attendance_query);
    
    // Hitung statistik
    $total_invitations = $conn->query("SELECT COUNT(*) as total FROM invitations WHERE event_id = $event_id")->fetch_assoc()['total'];
    $total_attended = $conn->query("SELECT COUNT(*) as total FROM attendance WHERE event_id = $event_id")->fetch_assoc()['total'];
    $total_not_attended = $total_invitations - $total_attended;
    $attendance_percentage = $total_invitations > 0 ? round(($total_attended / $total_invitations) * 100, 2) : 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Kehadiran - Sistem Absensi</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --navbar-height: 70px;
            --sidebar-width: 280px;
        }
        
        body {
            background: #f0f4f8;
            padding: 0 !important;
            margin: 0 !important;
        }
        
        /* NAVBAR */
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: var(--navbar-height);
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            border-bottom: 2px solid var(--primary-light);
            box-shadow: 0 5px 20px rgba(14, 165, 233, 0.1);
            z-index: 1000;
            display: flex;
            align-items: center;
            padding: 0 20px;
        }
        
        .navbar-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.8em;
            color: var(--primary);
            cursor: pointer;
            margin-right: 20px;
            transition: all 0.3s ease;
        }
        
        .navbar-toggle:hover {
            color: var(--primary-dark);
            transform: scale(1.1);
        }
        
        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 1.7em;
            font-weight: 700;
            color: var(--primary);
            margin-right: auto;
            text-decoration: none;
        }
        
        .navbar-brand span {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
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
            transition: all 0.3s ease;
            font-size: 0.9em;
        }
        
        .navbar-menu a:hover {
            color: var(--primary);
        }
        
        /* SIDEBAR */
        .sidebar {
            position: fixed;
            left: 0;
            top: var(--navbar-height);
            width: var(--sidebar-width);
            height: calc(100vh - var(--navbar-height));
            background: white;
            border-right: 2px solid var(--primary-light);
            box-shadow: 5px 0 20px rgba(14, 165, 233, 0.1);
            overflow-y: auto;
            padding: 30px 0;
            transform: translateX(0);
            transition: transform 0.4s ease;
            z-index: 999;
        }
        
        .sidebar.hidden {
            transform: translateX(-100%);
        }
        
        .sidebar-menu {
            list-style: none;
        }
        
        .sidebar-menu li {
            margin: 0;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 16px 25px;
            color: var(--text-light);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
            font-size: 0.95em;
        }
        
        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            color: var(--primary);
            background: var(--primary-light);
            border-left-color: var(--primary);
            padding-left: 30px;
        }
        
        .sidebar-menu a span {
            font-size: 1.3em;
        }
        
        /* MAIN CONTENT */
        .main-container {
            margin-top: var(--navbar-height);
            margin-left: var(--sidebar-width);
            padding: 30px;
            transition: margin-left 0.4s ease;
            min-height: calc(100vh - var(--navbar-height));
        }
        
        .main-container.expanded {
            margin-left: 0;
        }
        
        /* OVERLAY */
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
        
        .page-header {
            margin-bottom: 30px;
        }
        
        .page-header h1 {
            font-size: 2em;
            color: var(--primary);
            margin-bottom: 10px;
        }
        
        .page-header p {
            color: var(--text-light);
            font-size: 1.05em;
        }
        
        .card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            margin-bottom: 30px;
            border-left: 4px solid var(--primary);
        }
        
        .card h2 {
            color: var(--primary);
            margin-bottom: 25px;
            font-size: 1.6em;
            font-weight: 600;
            border-bottom: 2px solid var(--primary-light);
            padding-bottom: 15px;
        }
        
        .event-info {
            background: var(--primary-light);
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            border-left: 4px solid var(--primary);
        }
        
        .event-info p {
            color: var(--primary-dark);
            margin: 8px 0;
            font-weight: 500;
            font-size: 0.95em;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #1e293b;
            font-weight: 600;
            font-size: 1em;
        }
        
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--primary-light);
            border-radius: 8px;
            font-size: 1em;
            cursor: pointer;
            transition: all 0.3s ease;
            background: #f8fafc;
            font-family: inherit;
        }
        
        .form-group select:focus {
            outline: none;
            border-color: var(--primary);
            background: white;
            box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.1);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(14, 165, 233, 0.2);
            transition: all 0.3s ease;
            text-align: center;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(14, 165, 233, 0.3);
        }
        
        .stat-card h3 {
            font-size: 0.95em;
            margin-bottom: 12px;
            opacity: 0.95;
            font-weight: 600;
        }
        
        .stat-card .number {
            font-size: 2.8em;
            font-weight: bold;
            line-height: 1;
        }
        
        .stat-card .label {
            font-size: 0.9em;
            margin-top: 8px;
            opacity: 0.85;
        }
        
        .stat-card.green {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
        }
        
        .stat-card.orange {
            background: linear-gradient(135deg, #60a5fa, #d97706);
        }
        
        .stat-card.purple {
            background: linear-gradient(135deg, #8b5cf6, #7c3aed);
        }
        
        .table-wrapper {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        thead {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
        }
        
        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        
        tbody tr {
            transition: all 0.2s ease;
        }
        
        tbody tr:hover {
            background: #f8fafc;
            box-shadow: inset 0 0 0 1px var(--primary-light);
        }
        
        .badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
        }
        
        .badge-success {
            background: #d1fae5;
            color: #065f46;
        }
        
        .badge-warning {
            background: #fef3c7;
            color: #92400e;
        }
        
        .code-badge {
            background: #f1f5f9;
            padding: 6px 12px;
            border-radius: 6px;
            font-family: 'Courier New', monospace;
            font-size: 0.9em;
            color: var(--primary);
            font-weight: 600;
        }
        
        .btn-print {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: white;
            padding: 11px 24px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin-bottom: 20px;
            transition: all 0.3s ease;
            font-size: 0.95em;
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.2);
        }
        
        .btn-print:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 25px rgba(16, 185, 129, 0.35);
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 30px;
            color: var(--text-light);
        }
        
        .empty-state p {
            font-size: 1.1em;
            margin-bottom: 20px;
        }
        
        @media print {
            body {
                background: white;
            }
            .navbar, .sidebar, .sidebar-overlay, .btn-print {
                display: none !important;
            }
            .main-container {
                margin: 0;
                padding: 20px;
            }
            .card {
                box-shadow: none;
                page-break-inside: avoid;
            }
        }
        
        /* RESPONSIVE DESIGN - TABLET */
        @media (max-width: 1024px) {
            :root {
                --sidebar-width: 250px;
            }
        }
        
        /* RESPONSIVE DESIGN - MOBILE */
        @media (max-width: 768px) {
            :root {
                --sidebar-width: 100%;
                --navbar-height: 56px;
            }
            
            .navbar-toggle {
                display: block;
                font-size: 1.4em;
            }
            
            .navbar-brand {
                font-size: 1.4em;
            }
            
            .navbar-menu {
                display: none;
            }
            
            .sidebar {
                width: 100%;
                box-shadow: 0 5px 20px rgba(0, 0, 0, 0.3);
            }
            
            .sidebar-menu a {
                padding: 14px 16px;
                font-size: 0.95em;
            }
            
            .main-container {
                margin-left: 0;
                padding: 18px;
            }
            
            .page-header h1 {
                font-size: 1.6em;
            }
            
            .card {
                padding: 20px;
                margin-bottom: 20px;
            }
            
            .card h2 {
                font-size: 1.35em;
                margin-bottom: 15px;
                padding-bottom: 10px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
                gap: 15px;
            }
            
            .stat-card {
                padding: 20px;
            }
            
            .stat-card h3 {
                font-size: 0.85em;
            }
            
            .stat-card .number {
                font-size: 2.2em;
            }
            
            .form-group select {
                padding: 10px 12px;
                font-size: 0.95em;
            }
            
            table {
                font-size: 0.85em;
            }
            
            th, td {
                padding: 10px 8px;
            }
        }
        
        /* RESPONSIVE DESIGN - SMALL MOBILE */
        @media (max-width: 480px) {
            :root {
                --navbar-height: 52px;
            }
            
            .navbar-toggle {
                font-size: 1.2em;
                margin-right: 12px;
            }
            
            .navbar-brand {
                font-size: 1.3em;
                gap: 8px;
            }
            
            .sidebar-menu a {
                padding: 12px 14px;
                font-size: 0.9em;
                gap: 10px;
            }
            
            .sidebar-menu a span {
                font-size: 1.1em;
            }
            
            .main-container {
                padding: 16px 12px;
            }
            
            .page-header h1 {
                font-size: 1.4em;
                margin-bottom: 8px;
            }
            
            .page-header p {
                font-size: 0.95em;
            }
            
            .event-info {
                padding: 16px;
                margin-bottom: 20px;
            }
            
            .event-info p {
                font-size: 0.9em;
                margin: 5px 0;
            }
            
            .card {
                padding: 16px;
                margin-bottom: 16px;
                border-radius: 12px;
            }
            
            .card h2 {
                font-size: 1.2em;
                margin-bottom: 12px;
                padding-bottom: 8px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 12px;
                margin-bottom: 20px;
            }
            
            .stat-card {
                padding: 18px;
                border-radius: 10px;
            }
            
            .stat-card h3 {
                font-size: 0.85em;
                margin-bottom: 8px;
            }
            
            .stat-card .number {
                font-size: 2em;
            }
            
            .form-group label {
                font-size: 0.9em;
            }
            
            .form-group select {
                padding: 10px;
                font-size: 16px; /* Prevents zoom on iOS */
            }
            
            .btn-print {
                width: 100%;
                text-align: center;
                padding: 12px 16px;
                font-size: 0.9em;
            }
            
            table {
                font-size: 0.75em;
            }
            
            th, td {
                padding: 8px 6px;
            }
            
            .badge {
                padding: 4px 10px;
                font-size: 0.75em;
            }
            
            .code-badge {
                padding: 4px 8px;
                font-size: 0.75em;
            }
            
            .empty-state {
                padding: 40px 20px;
            }
        }
    </style>
</head>
<body>
    <!-- NAVBAR -->
    <nav class="navbar">
        <button class="navbar-toggle" id="sidebarToggle">☰</button>
        <a href="admin.php" class="navbar-brand">
            📊 <span>Laporan Kehadiran</span>
        </a>
        <div class="navbar-menu">
            <a href="admin.php">Kelola Acara</a>
            <a href="generate_invitation.php">Generate</a>
            <a href="scan_qr.php">Scan QR</a>
        </div>
    </nav>
    
    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
        <ul class="sidebar-menu">
            <li><a href="admin.php"><span>📋</span> Kelola Acara</a></li>
            <li><a href="generate_invitation.php"><span>🎫</span> Generate Undangan</a></li>
            <li><a href="scan_qr.php"><span>📱</span> Scan Kehadiran</a></li>
            <li><a href="report.php" class="active"><span>📊</span> Laporan</a></li>
            <li><a href="index.php"><span>🏠</span> Beranda</a></li>
        </ul>
    </aside>
    
    <!-- OVERLAY -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    
    <!-- MAIN CONTENT -->
    <div class="main-container" id="mainContainer">
        <div class="page-header">
            <h1>📊 Laporan Kehadiran</h1>
            <p>Monitoring dan Analisis Kehadiran Acara</p>
        </div>
        
        <!-- SELECT EVENT CARD -->
        <div class="card">
            <h2>🎯 Pilih Acara</h2>
            <form method="GET" action="">
                <div class="form-group">
                    <label for="event_id">Pilih Acara untuk Melihat Laporan</label>
                    <select name="event_id" id="event_id" onchange="this.form.submit()">
                        <option value="">-- Pilih Acara --</option>
                        <?php 
                        $events->data_seek(0);
                        while ($evt = $events->fetch_assoc()): 
                        ?>
                            <option value="<?php echo $evt['id']; ?>" <?php echo $event_id == $evt['id'] ? 'selected' : ''; ?>>
                                <?php echo e($evt['event_name']); ?> - <?php echo formatTanggalIndo($evt['event_date']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </form>
        </div>
        
        <?php if ($event_id > 0 && isset($event)): ?>
            <!-- EVENT INFO -->
            <div class="event-info">
                <p><strong>📋 Acara:</strong> <?php echo e($event['event_name']); ?></p>
                <p><strong>📅 Tanggal:</strong> <?php echo formatTanggalIndo($event['event_date']); ?></p>
                <p><strong>🕐 Waktu:</strong> <?php echo date('H:i', strtotime($event['event_time'])); ?> WIB</p>
                <p><strong>📍 Lokasi:</strong> <?php echo e($event['event_location']); ?></p>
                <?php if (!empty($event['category'])): ?>
                <p><strong>🏷️ Kategori:</strong> <span style="background: linear-gradient(135deg, #e9d5ff, #ddd6fe); color: #6b21a8; padding: 4px 12px; border-radius: 12px; font-weight: 600;"><?php echo e($event['category']); ?></span></p>
                <?php endif; ?>
            </div>
            
            <!-- STATISTICS CARDS -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>📨 Total Undangan</h3>
                    <div class="number"><?php echo $total_invitations; ?></div>
                    <div class="label">Peserta</div>
                </div>
                
                <div class="stat-card green">
                    <h3>✅ Sudah Hadir</h3>
                    <div class="number"><?php echo $total_attended; ?></div>
                    <div class="label">Peserta</div>
                </div>
                
                <div class="stat-card orange">
                    <h3>⏳ Belum Hadir</h3>
                    <div class="number"><?php echo $total_not_attended; ?></div>
                    <div class="label">Peserta</div>
                </div>
                
                <div class="stat-card purple">
                    <h3>📈 Persentase</h3>
                    <div class="number"><?php echo $attendance_percentage; ?>%</div>
                    <div class="label">Tingkat Kehadiran</div>
                </div>
            </div>
            
            <!-- ATTENDANCE DETAIL -->
            <div class="card">
                <button onclick="window.print()" class="btn-print">🖨️ Cetak Laporan</button>
                <h2>📋 Detail Kehadiran</h2>
                
                <?php if ($attendances && $attendances->num_rows > 0): ?>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Tamu</th>
                                    <th>Kontak</th>
                                    <th>Kategori</th>
                                    <th>Kode</th>
                                    <th>Status</th>
                                    <th>Waktu Scan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                while ($att = $attendances->fetch_assoc()): 
                                ?>
                                    <tr>
                                        <td><strong><?php echo $no++; ?></strong></td>
                                        <td><?php echo e($att['guest_name']); ?></td>
                                        <td>
                                            <?php if ($att['guest_email']): ?>
                                                <small>📧 <?php echo e($att['guest_email']); ?></small><br>
                                            <?php endif; ?>
                                            <?php if ($att['guest_phone']): ?>
                                                <small>📱 <?php echo e($att['guest_phone']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($att['category'])): ?>
                                                <span style="background: linear-gradient(135deg, #e9d5ff, #ddd6fe); color: #6b21a8; padding: 4px 10px; border-radius: 12px; font-size: 11px; font-weight: 600; display: inline-block;">
                                                    🏷️ <?= e($att['category']) ?>
                                                </span>
                                            <?php else: ?>
                                                <span style="color: #94a3b8; font-size: 11px;">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="code-badge"><?php echo e($att['invitation_code']); ?></span>
                                        </td>
                                        <td>
                                            <?php if ($att['scan_time']): ?>
                                                <span class="badge badge-success">✓ Hadir</span>
                                            <?php else: ?>
                                                <span class="badge badge-warning">⏳ Belum</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($att['scan_time']): ?>
                                                <small><?php echo date('d/m H:i', strtotime($att['scan_time'])); ?></small>
                                            <?php else: ?>
                                                <small style="color: #94a3b8;">-</small>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <p>📭 Belum ada data kehadiran.</p>
                        <p>Kehadiran akan muncul setelah peserta melakukan scan.</p>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="empty-state">
                    <p style="font-size: 1.3em; margin-bottom: 10px;">🎯 Pilih Acara</p>
                    <p>Silakan pilih acara di atas untuk melihat laporan kehadiran lengkap</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        const mainContainer = document.getElementById('mainContainer');
        
        function toggleSidebar() {
            sidebar.classList.toggle('hidden');
            overlay.classList.toggle('active');
            mainContainer.classList.toggle('expanded');
        }
        
        sidebarToggle.addEventListener('click', toggleSidebar);
        overlay.addEventListener('click', toggleSidebar);
        
        // Set active menu item
        document.querySelectorAll('.sidebar-menu a').forEach(link => {
            if (window.location.pathname.includes(link.getAttribute('href').split('?')[0])) {
                document.querySelectorAll('.sidebar-menu a').forEach(l => l.classList.remove('active'));
                link.classList.add('active');
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>

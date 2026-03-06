<?php
session_start();
require_once 'config.php';

// Proteksi halaman admin
checkAdminLogin();

// Ambil statistik real-time
$stats = [];

try {
    // Total acara
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM events");
    $stats['total_events'] = $stmt->fetch()['total'];
    
    // Total undangan
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM invitations");
    $stats['total_invitations'] = $stmt->fetch()['total'];
    
    // Total kehadiran
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM attendance");
    $stats['total_attendance'] = $stmt->fetch()['total'];
    
    // Acara hari ini
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM events WHERE event_date = CURDATE()");
    $stmt->execute();
    $stats['events_today'] = $stmt->fetch()['total'];
    
    // Statistik per acara (untuk chart)
    $stmt = $pdo->query("
        SELECT 
            e.event_name,
            COUNT(DISTINCT i.id) as total_invited,
            COUNT(DISTINCT a.id) as total_attended
        FROM events e
        LEFT JOIN invitations i ON e.id = i.event_id
        LEFT JOIN attendance a ON i.id = a.invitation_id
        WHERE e.event_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY e.id, e.event_name
        ORDER BY e.event_date DESC
        LIMIT 10
    ");
    $stats['event_stats'] = $stmt->fetchAll();
    
    // Check-in per hari (7 hari terakhir)
    $stmt = $pdo->query("
        SELECT 
            DATE(scan_time) as date,
            COUNT(*) as count
        FROM attendance
        WHERE scan_time >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY DATE(scan_time)
        ORDER BY date ASC
    ");
    $stats['daily_checkins'] = $stmt->fetchAll();
    
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Dashboard - Sistem Absensi Acara</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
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
            --text-dark: #1e293b;
            --text-gray: #64748b;
            --bg-light: #f8fafc;
            --border: #e2e8f0;
        }

        body {
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, var(--gradient-start) 0%, var(--gradient-end) 100%);
            min-height: 100vh;
            padding: 15px;
            line-height: 1.6;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            opacity: 0;
            animation: fadeInUp 0.8s cubic-bezier(0.4, 0, 0.2, 1) 0.1s forwards;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .header {
            background: white;
            padding: 24px;
            border-radius: 24px;
            margin-bottom: 20px;
            box-shadow: 0 4px 24px rgba(59, 130, 246, 0.12), 0 2px 8px rgba(0,0,0,0.04);
            position: relative;
            overflow: hidden;
        }

        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: linear-gradient(90deg, var(--gradient-start), var(--gradient-end));
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
        }

        .header h1 {
            color: var(--text-dark);
            font-size: 28px;
            font-weight: 800;
            letter-spacing: -0.5px;20px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: white;
            padding: 20px 18px;
            border-radius: 20px;
            box-shadow: 0 4px 24px rgba(59, 130, 246, 0.12), 0 2px 8px rgba(0,0,0,0.04);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border-left: 5px solid var(--primary);
            position: relative;
            overflow: hidden;
            min-height: 100px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.05), rgba(96, 165, 250, 0.1));
            border-radius: 50%;
            transform: translate(30%, -30%);
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 32px rgba(59, 130, 246, 0.2);
        }

        .stat-card h3 {
            color: var(--text-gray);
            font-size: 11px;
            margin-bottom: 10px;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.8px;
            line-height: 1.3;
        }

        .stat-card .number {
            color: var(--primary);
            font-size: 32px;
            font-weight: 800;
            line-height: 1;
            position: relative;
            z-index: 1;
        }

        .stat-card .icon {
            position: absolute;
            top: 16px;
            right: 16px;
            font-size: 28px;
            opacity: 0.15x;
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            color: white;
            text-decoration: none;
            border-radius: 16px;
            font-weight: 700;
            border: none;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-size: 14px;
            letter-spacing: -0.3px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 4px 16px rgba(59, 130, 246, 0.3);
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(59, 130, 246, 0.4);
        }

        .btn:active {
            transform: translateY(0);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .chart-card {
            background: white;
            padding: 28px 24px;
            border-radius: 24px;
            box-shadow: 0 4px 24px rgba(59, 130, 246, 0.12), 0 2px 8px rgba(0,0,0,0.04);
        }

        .chart-card h2 {
            color: var(--text-dark);
            margin-bottom: 24px;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .nav-menu {
            background: white;
            padding: 20px;
            border-radius: 24px;
            box-shadow: 0 4px 24px rgba(59, 130, 246, 0.12), 0 2px 8px rgba(0,0,0,0.04);
            margin-bottom: 20px;
        }

        .nav-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 12px;
        }

        .chart-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }

        .chart-card {
            background: white;
            padding: 28px 24px;
            border-radius: 24px;
            box-shadow: 0 4px 24px rgba(59, 130, 246, 0.12), 0 2px 8px rgba(0,0,0,0.04);
        }

        .chart-card h2 {
            color: var(--text-dark);
            margin-bottom: 24px;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* LOADING INDICATOR */
        .loading {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 9999;
            display: none;
        }

        .loading.active {
            display: block;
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
                <div class="user-info">
                    <span>👤 <?= e($_SESSION['admin_name']) ?></span>
                    <span class="badge"><?= e($_SESSION['admin_role']) ?></span>
                    <a href="logout.php" class="btn">
                        <span>🚪</span>
                        <span>Logout</span>
                    </a>
                </div
                flex-direction: column;
                align-items: flex-start;
            }

            .user-info {
                width: 100%;
                justify-content: space-between;
            }

            .stats-grid { fade-in">
                <span class="icon">🎯</span>
                <h3>Total Acara</h3>
                <div class="number"><?= $stats['total_events'] ?></div>
            </div>
            
            <div class="stat-card fade-in" style="animation-delay: 0.1s;">
                <span class="icon">🎫</span>
                <h3>Total Undangan</h3>
                <div class="number"><?= $stats['total_invitations'] ?></div>
            </div>
            
            <div class="stat-card fade-in" style="animation-delay: 0.2s;">
                <span class="icon">✅</span>
                <h3>Total Check-in</h3>
                <div class="number"><?= $stats['total_attendance'] ?></div>
            </div>
            
            <div class="stat-card fade-in" style="animation-delay: 0.3s;">
                <span class="icon">📅</spanx;
            }

            .chart-card h2 {
                font-size: 18px;
            }

            .nav-menu {
                padding: 16px;
                border-radius: 20px;
            }

            .nav-menu a {
                font-size: 13px;
                padding: 10px 16px;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 8px;
            }

            .header {
                padding: 18px 14px;
            }

            .header h1 {
                font-size: 20px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
                gap: 10px;
            }

            .stat-card {
                padding: 16px;
                min-height: 80px;
            }

            .stat-card .number {
                font-size: 28px;
            }

            .btn {
                padding: 10px 18px;
                font-size: 13px;
            }

            .nav-grid {
                grid-template-columns: 1fr;
            }

            .nav-menu a {
                padding: 12px 16px;
                justify-content: flex-start;
            }
        }

        /* NAV MENU STYLES */
        .nav-menu a {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 14px 16px;
            color: var(--primary);
            text-decoration: none;
            border-radius: 14px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-weight: 700;
            font-size: 13px;
            background: var(--bg-light);
            border: 2px solid transparent;
            letter-spacing: -0.2px;
            text-align: center;
            white-space: nowrap;
        }

        .nav-menu a:hover {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }

        .nav-menu a:active {
            transform: translateY(0);
        }

        /* RESPONSIVE STYLES */
        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 10px;
            }

            .header {
                padding: 20px 16px;
                border-radius: 20px;
            }

            .header h1 {
                font-size: 22px;
                width: 100%;
            }

            .header-content {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }

            .user-info {
                width: 100%;
                justify-content: space-between;
                flex-wrap: wrap;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }

            .stat-card {
                padding: 16px 14px;
                min-height: 90px;
            }

            .stat-card h3 {
                font-size: 10px;
                margin-bottom: 8px;
            }

            .stat-card .number {
                font-size: 28px;
            }

            .stat-card .icon {
                font-size: 24px;
                top: 14px;
                right: 14px;
            }

            .chart-card {
                padding: 18px 14px;
                border-radius: 20px;
            }

            .chart-card h2 {
                font-size: 16px;
                margin-bottom: 16px;
            }

            .nav-menu {
                padding: 16px;
                border-radius: 20px;
            }

            .nav-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }

            .nav-menu a {
                font-size: 12px;
                padding: 12px 12px;
            }

            .chart-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 8px;
            }

            .header {
                padding: 18px 14px;
            }

            .header h1 {
                font-size: 20px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
                gap: 10px;
            }

            .stat-card {
                padding: 16px;
                min-height: 80px;
            }

            .stat-card .number {
                font-size: 28px;
            }

            .btn {
                padding: 10px 18px;
                font-size: 13px;
            }

            .nav-grid {
                grid-template-columns: 1fr;
            }

            .nav-menu a {
                padding: 12px 16px;
                justify-content: flex-start;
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
    </style>
</head>
<body>
    <div class="loading" id="loadingIndicator">
        <div class="spinner"></div>
    </div>

    <div class="container">
        <div class="header">
            <div class="header-content">
                <h1>📊 Dashboard Admin</h1>
                <div class="user-info">
                    <span>👤 <?= e($_SESSION['admin_name']) ?></span>
                    <span class="badge"><?= e($_SESSION['admin_role']) ?></span>
                    <a href="logout.php" class="btn">🚪 Logout</a>
                </div>
            </div>
        </div>

        <div class="nav-menu">
            <div class="nav-grid">
                <a href="dashboard.php">📊 Dashboard</a>
                <a href="events.php">🎯 Kelola Acara</a>
                <a href="menu.php">📋 Menu</a>
                <a href="scan_qr.php">📷 Scan QR</a>
                <a href="report.php">📈 Laporan</a>
                <a href="invitations.php">🎫 Undangan</a>
                <a href="import_guests.php">📤 Import</a>
                <?php if (checkPermission('admin')): ?>
                    <a href="manage_admin.php">👥 Admin</a>
                    <a href="activity_log.php">📝 Log</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Acara</h3>
                <div class="num60 detik dengan loading indicator
        setInterval(() => {
            document.getElementById('loadingIndicator').classList.add('active');
            setTimeout(() => {
                location.reload();
            }, 500);
        }, 60000);

        // Prevent zoom on double tap
        let lastTouchEnd = 0;
        document.addEventListener('touchend', function(event) {
            const now = (new Date()).getTime();
            if (now - lastTouchEnd <= 300) {
                event.preventDefault();
            }
            lastTouchEnd = now;
        }, false);

        // Touch feedback for nav menu
        document.querySelectorAll('.nav-menu a').forEach(link => {
            link.addEventListener('touchstart', function() {
                this.style.transform = 'scale(0.95)';
            });
            link.addEventListener('touchend', function() {
                this.style.transform = '';
            });
        } class="stat-card">
                <h3>Total Undangan</h3>
                <div class="number"><?= $stats['total_invitations'] ?></div>
            </div>
            
            <div class="stat-card">
                <h3>Total Check-in</h3>
                <div class="number"><?= $stats['total_attendance'] ?></div>
            </div>
            
            <div class="stat-card">
                <h3>Acara Hari Ini</h3>
                <div class="number"><?= $stats['events_today'] ?></div>
            </div>
        </div>

        <div class="chart-grid">
            <div class="chart-card">
                <h2>📊 Kehadiran per Acara</h2>
                <canvas id="eventChart"></canvas>
            </div>
            
            <div class="chart-card">
                <h2>📈 Check-in 7 Hari Terakhir</h2>
                <canvas id="dailyChart"></canvas>
            </div>
        </div>
    </div>

    <script>
        // Data untuk chart kehadiran per acara
        const eventData = <?= json_encode($stats['event_stats']) ?>;
        const eventLabels = eventData.map(e => e.event_name.substring(0, 20));
        const invitedData = eventData.map(e => parseInt(e.total_invited));
        const attendedData = eventData.map(e => parseInt(e.total_attended));

        // Chart kehadiran per acara
        new Chart(document.getElementById('eventChart'), {
            type: 'bar',
            data: {
                labels: eventLabels,
                datasets: [
                    {
                        label: 'Diundang',
                        data: invitedData,
                        backgroundColor: 'rgba(102, 126, 234, 0.5)',
                        borderColor: 'rgba(102, 126, 234, 1)',
                        borderWidth: 2
                    },
                    {
                        label: 'Hadir',
                        data: attendedData,
                        backgroundColor: 'rgba(118, 75, 162, 0.5)',
                        borderColor: 'rgba(118, 75, 162, 1)',
                        borderWidth: 2
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });

        // Data untuk chart check-in harian
        const dailyData = <?= json_encode($stats['daily_checkins']) ?>;
        const dailyLabels = dailyData.map(d => {
            const date = new Date(d.date);
            return date.toLocaleDateString('id-ID', { month: 'short', day: 'numeric' });
        });
        const dailyCounts = dailyData.map(d => parseInt(d.count));

        // Chart check-in harian
        new Chart(document.getElementById('dailyChart'), {
            type: 'line',
            data: {
                labels: dailyLabels,
                datasets: [{
                    label: 'Check-in',
                    data: dailyCounts,
                    backgroundColor: 'rgba(102, 126, 234, 0.2)',
                    borderColor: 'rgba(102, 126, 234, 1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });

        // Auto refresh setiap 30 detik
        setInterval(() => {
            location.reload();
        }, 30000);
    </script>
</body>
</html>

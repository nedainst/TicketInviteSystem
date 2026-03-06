<?php
session_start();
require_once 'config.php';
global $pdo;

// Handle create event
if (isset($_POST['create_event'])) {
    $event_name = $conn->real_escape_string(trim($_POST['event_name']));
    $event_date = $conn->real_escape_string(trim($_POST['event_date']));
    $event_time = $conn->real_escape_string(trim($_POST['event_time']));
    $event_location = $conn->real_escape_string(trim($_POST['event_location']));
    $event_description = $conn->real_escape_string(trim($_POST['event_description'] ?? ''));

    if (empty($event_name) || empty($event_date) || empty($event_time) || empty($event_location)) {
        $error = "Semua field wajib diisi!";
    } else {
        $sql = "INSERT INTO events (event_name, event_date, event_time, event_location, event_description) 
                VALUES ('$event_name', '$event_date', '$event_time', '$event_location', '$event_description')";
        
        if ($conn->query($sql)) {
            $success = "Acara berhasil dibuat!";
            logActivity($pdo, $_SESSION['admin_id'], 'create_event', "Created event: $event_name");
        } else {
            $error = "Error: " . $conn->error;
        }
    }
}

// Handle delete event
if (isset($_GET['delete_event'])) {
    $event_id = (int)$_GET['delete_event'];
    $event = $conn->query("SELECT event_name FROM events WHERE id = $event_id")->fetch_assoc();
    if ($conn->query("DELETE FROM events WHERE id = $event_id")) {
        $success = "Acara berhasil dihapus!";
        logActivity($pdo, $_SESSION['admin_id'], 'delete_event', "Deleted event: " . ($event['event_name'] ?? 'Unknown'));
    }
}

// Get statistics
$total_events = $conn->query("SELECT COUNT(*) as count FROM events")->fetch_assoc()['count'];
$total_invitations = $conn->query("SELECT COUNT(*) as count FROM invitations")->fetch_assoc()['count'];
$total_attendance = $conn->query("SELECT COUNT(*) as count FROM attendance")->fetch_assoc()['count'];
$upcoming_events = $conn->query("SELECT COUNT(*) as count FROM events WHERE event_date >= CURDATE()")->fetch_assoc()['count'];

// Get all events
$events = $conn->query("SELECT e.*, 
    (SELECT COUNT(*) FROM invitations WHERE event_id = e.id) as invitation_count,
    (SELECT COUNT(*) FROM attendance a JOIN invitations i ON a.invitation_id = i.id WHERE i.event_id = e.id) as attendance_count
    FROM events e ORDER BY event_date DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - E-Invitation</title>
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
            background: var(--bg-light);
            color: var(--text-dark);
        }
        
        /* NAVBAR */
        .navbar {
            background: white;
            border-bottom: 1px solid var(--border);
            padding: 0 20px;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        
        .navbar-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 64px;
        }
        
        .navbar-brand {
            font-size: 1.4em;
            font-weight: 800;
            color: var(--primary);
            text-decoration: none;
        }
        
        .navbar-user {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .user-avatar {
            width: 36px;
            height: 36px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }
        
        .user-name {
            font-weight: 600;
            color: var(--text-dark);
            font-size: 0.9em;
        }
        
        .btn-logout {
            padding: 8px 16px;
            background: var(--danger);
            color: white;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.85em;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .btn-logout:hover {
            background: #60a5fa;
        }
        
        /* CONTAINER */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 24px 20px;
        }
        
        /* HEADER */
        .page-header {
            margin-bottom: 30px;
        }
        
        .page-header h1 {
            font-size: 2em;
            color: var(--text-dark);
            margin-bottom: 8px;
        }
        
        .page-header p {
            color: var(--text-gray);
        }
        
        /* STATS GRID */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            border: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 16px;
        }
        
        .stat-icon {
            width: 56px;
            height: 56px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8em;
        }
        
        .stat-icon.blue { background: #dbeafe; }
        .stat-icon.green { background: #d1fae5; }
        .stat-icon.orange { background: #fed7aa; }
        .stat-icon.purple { background: #e9d5ff; }
        
        .stat-content h3 {
            font-size: 2em;
            font-weight: 800;
            color: var(--text-dark);
            margin-bottom: 4px;
        }
        
        .stat-content p {
            color: var(--text-gray);
            font-size: 0.85em;
            font-weight: 500;
        }
        
        /* TWO COLUMN LAYOUT */
        .two-column {
            display: grid;
            grid-template-columns: 1fr;
            gap: 24px;
        }
        
        @media (min-width: 1024px) {
            .two-column {
                grid-template-columns: 1fr 1fr;
            }
        }
        
        /* CARD */
        .card {
            background: white;
            border-radius: 12px;
            border: 1px solid var(--border);
            padding: 24px;
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 16px;
            border-bottom: 2px solid var(--bg-light);
        }
        
        .card-title {
            font-size: 1.3em;
            font-weight: 700;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        /* FORM */
        .form-group {
            margin-bottom: 18px;
        }
        
        .form-label {
            display: block;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 8px;
            font-size: 0.9em;
        }
        
        .form-control {
            width: 100%;
            padding: 10px 14px;
            border: 2px solid var(--border);
            border-radius: 8px;
            font-size: 0.95em;
            font-family: inherit;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
        
        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr;
            gap: 16px;
        }
        
        @media (min-width: 640px) {
            .form-row {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        /* BUTTONS */
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.9em;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            box-shadow: 0 2px 10px rgba(99, 102, 241, 0.2);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
        }
        
        .btn-secondary {
            background: var(--text-gray);
            color: white;
        }
        
        .btn-secondary:hover {
            background: #475569;
        }
        
        .btn-success {
            background: var(--success);
            color: white;
        }
        
        .btn-info {
            background: var(--info);
            color: white;
        }
        
        .btn-danger {
            background: var(--danger);
            color: white;
        }
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 0.8em;
        }
        
        .btn-block {
            width: 100%;
            justify-content: center;
        }
        
        /* EVENT LIST */
        .event-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        
        .event-item {
            padding: 16px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--bg-light);
            transition: all 0.3s;
        }
        
        .event-item:hover {
            border-color: var(--primary);
            background: white;
            transform: translateX(4px);
        }
        
        .event-title {
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 8px;
            font-size: 1.05em;
        }
        
        .event-meta {
            display: flex;
            flex-direction: column;
            gap: 4px;
            font-size: 0.85em;
            color: var(--text-gray);
            margin-bottom: 12px;
        }
        
        .event-stats {
            display: flex;
            gap: 16px;
            margin-bottom: 12px;
            padding: 10px;
            background: white;
            border-radius: 6px;
            font-size: 0.85em;
        }
        
        .event-stat {
            display: flex;
            align-items: center;
            gap: 6px;
            color: var(--text-gray);
        }
        
        .event-stat strong {
            color: var(--text-dark);
            font-weight: 700;
        }
        
        .event-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        /* ALERT */
        .alert {
            padding: 14px 18px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.9em;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border-left: 4px solid var(--success);
        }
        
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border-left: 4px solid var(--danger);
        }
        
        /* EMPTY STATE */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--text-gray);
        }
        
        .empty-state-icon {
            font-size: 3em;
            margin-bottom: 16px;
        }
        
        /* RESPONSIVE */
        @media (max-width: 640px) {
            .navbar-container {
                padding: 0 12px;
            }
            
            .container {
                padding: 16px 12px;
            }
            
            .page-header h1 {
                font-size: 1.5em;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .card {
                padding: 18px;
            }
            
            .event-actions {
                flex-direction: column;
            }
            
            .event-actions .btn {
                width: 100%;
                justify-content: center;
            }
            
            .user-name {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- NAVBAR -->
    <nav class="navbar">
        <div class="navbar-container">
            <a href="admin.php" class="navbar-brand">🎫 E-Invite Admin</a>
            <div class="navbar-user">
                <a href="dashboard.php" class="btn btn-primary" style="margin-right: 10px; padding: 8px 16px; font-size: 0.85em;">📊 Dashboard Baru</a>
                <div class="user-info">
                    <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['admin_name'], 0, 1)); ?></div>
                    <span class="user-name"><?php echo e($_SESSION['admin_name']); ?></span>
                </div>
                <a href="?logout=1" class="btn-logout">🚪 Logout</a>
            </div>
        </div>
    </nav>

    <!-- CONTAINER -->
    <div class="container">
        <!-- HEADER -->
        <div class="page-header">
            <h1>📊 Dashboard Admin</h1>
            <p>Kelola acara dan ticket dengan mudah</p>
        </div>

        <!-- ALERTS -->
        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                ✅ <?php echo e($success); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                ❌ <?php echo e($error); ?>
            </div>
        <?php endif; ?>

        <!-- STATISTICS -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">🎪</div>
                <div class="stat-content">
                    <h3><?php echo $total_events; ?></h3>
                    <p>Total Acara</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon green">✉️</div>
                <div class="stat-content">
                    <h3><?php echo $total_invitations; ?></h3>
                    <p>Total Ticket</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon orange">✅</div>
                <div class="stat-content">
                    <h3><?php echo $total_attendance; ?></h3>
                    <p>Total Kehadiran</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon purple">📅</div>
                <div class="stat-content">
                    <h3><?php echo $upcoming_events; ?></h3>
                    <p>Acara Mendatang</p>
                </div>
            </div>
        </div>

        <!-- TWO COLUMN LAYOUT -->
        <div class="two-column">
            <!-- LEFT COLUMN: CREATE EVENT FORM -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">📝 Buat Acara Baru</h2>
                </div>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label class="form-label">Nama Acara *</label>
                        <input type="text" name="event_name" class="form-control" 
                               placeholder="Contoh: Seminar Teknologi 2026" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Tanggal *</label>
                            <input type="date" name="event_date" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Waktu *</label>
                            <input type="time" name="event_time" class="form-control" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Lokasi *</label>
                        <input type="text" name="event_location" class="form-control" 
                               placeholder="Contoh: Gedung Serbaguna Lt.3" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="event_description" class="form-control" 
                                  placeholder="Jelaskan detail acara..."></textarea>
                    </div>

                    <button type="submit" name="create_event" class="btn btn-primary btn-block">
                        ✨ Buat Acara
                    </button>
                </form>
            </div>

            <!-- RIGHT COLUMN: EVENTS LIST -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">📋 Daftar Acara</h2>
                </div>

                <?php if ($events && $events->num_rows > 0): ?>
                    <div class="event-list">
                        <?php while ($event = $events->fetch_assoc()): ?>
                            <div class="event-item">
                                <div class="event-title"><?php echo e($event['event_name']); ?></div>
                                <div class="event-meta">
                                    <span>📅 <?php echo formatTanggalIndo($event['event_date']); ?></span>
                                    <span>🕐 <?php echo date('H:i', strtotime($event['event_time'])); ?> WIB</span>
                                    <span>📍 <?php echo e($event['event_location']); ?></span>
                                </div>
                                
                                <div class="event-stats">
                                    <div class="event-stat">
                                        <span>✉️</span>
                                        <span><strong><?php echo $event['invitation_count']; ?></strong> ticket</span>
                                    </div>
                                    <div class="event-stat">
                                        <span>✅</span>
                                        <span><strong><?php echo $event['attendance_count']; ?></strong> hadir</span>
                                    </div>
                                </div>
                                
                                <div class="event-actions">
                                    <a href="generate_invitation.php?event_id=<?php echo $event['id']; ?>" 
                                       class="btn btn-secondary btn-sm">
                                       ✉️ Ticket
                                    </a>
                                    <a href="report.php?event_id=<?php echo $event['id']; ?>" 
                                       class="btn btn-info btn-sm">
                                        📊 Laporan
                                    </a>
                                    <a href="scan.php?event_id=<?php echo $event['id']; ?>" 
                                       class="btn btn-success btn-sm">
                                        📱 Scan
                                    </a>
                                    <a href="?delete_event=<?php echo $event['id']; ?>" 
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Yakin ingin menghapus acara ini beserta semua ticket?')">
                                        🗑️ Hapus
                                    </a>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📭</div>
                        <p style="font-weight: 600; margin-bottom: 8px;">Belum ada acara</p>
                        <p style="font-size: 0.9em;">Buat acara baru untuk memulai</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>


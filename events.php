<?php
session_start();
require_once 'config.php';

// Check authentication
checkAdminLogin();

$conn = getConnection();
global $pdo;

// Handle create event
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_event'])) {
    $event_name = $conn->real_escape_string(trim($_POST['event_name']));
    $event_date = $conn->real_escape_string(trim($_POST['event_date']));
    $event_time = $conn->real_escape_string(trim($_POST['event_time']));
    $event_location = $conn->real_escape_string(trim($_POST['event_location']));
    $event_description = $conn->real_escape_string(trim($_POST['event_description'] ?? ''));
    $category = $conn->real_escape_string(trim($_POST['category'] ?? ''));

    if (empty($event_name) || empty($event_date) || empty($event_time) || empty($event_location)) {
        $error = "Semua field wajib diisi!";
    } else {
        $sql = "INSERT INTO events (event_name, event_date, event_time, event_location, event_description, category) 
                VALUES ('$event_name', '$event_date', '$event_time', '$event_location', '$event_description', '$category')";
        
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

// Get all events with stats
$events = $conn->query("SELECT e.*, 
    (SELECT COUNT(*) FROM invitations WHERE event_id = e.id) as invitation_count,
    (SELECT COUNT(*) FROM attendance a JOIN invitations i ON a.invitation_id = i.id WHERE i.event_id = e.id) as attendance_count,
    (SELECT COUNT(*) FROM registrations WHERE event_id = e.id) as registration_count,
    (SELECT COUNT(*) FROM registrations WHERE event_id = e.id AND status = 'pending') as pending_count,
    (SELECT COUNT(*) FROM registrations WHERE event_id = e.id AND status = 'approved') as approved_count,
    ((SELECT COUNT(*) FROM invitations WHERE event_id = e.id) + (SELECT COUNT(*) FROM registrations WHERE event_id = e.id AND status = 'approved')) as total_count
    FROM events e ORDER BY event_date DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Acara - E-Invitation</title>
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
            --success: #10b981;
            --warning: #60a5fa;
            --danger: #93c5fd;
            --secondary: #6b7280;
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
            padding: 25px 30px;
            margin-bottom: 25px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            color: var(--text-dark);
            font-size: 1.8em;
        }
        
        .header-buttons {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }
        
        .btn-danger {
            background: var(--danger);
            color: white;
        }
        
        .btn-danger:hover {
            background: #60a5fa;
        }
        
        .btn-success {
            background: var(--success);
            color: white;
        }
        
        .btn-success:hover {
            background: #059669;
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: var(--secondary);
            color: white;
        }
        
        .btn-secondary:hover {
            background: #4b5563;
        }
        
        .btn-info {
            background: #0ea5e9;
            color: white;
        }
        
        .btn-info:hover {
            background: #0284c7;
            transform: translateY(-2px);
        }
        
        .card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }
        
        .card h2 {
            color: var(--text-dark);
            margin-bottom: 20px;
            font-size: 1.3em;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            color: var(--text-dark);
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--border);
            border-radius: 8px;
            font-size: 1em;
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
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        
        .alert {
            padding: 14px 18px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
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
        
        .event-list {
            display: grid;
            gap: 15px;
        }
        
        .event-item {
            background: var(--bg-light);
            padding: 20px;
            border-radius: 12px;
            display: flex;
            flex-direction: column;
            gap: 15px;
            border: 2px solid transparent;
            transition: all 0.3s;
        }
        
        .event-item:hover {
            border-color: var(--primary);
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.1);
        }
        
        .event-info h3 {
            color: var(--text-dark);
            margin-bottom: 8px;
            font-size: 1.2em;
        }
        
        .event-meta {
            display: flex;
            gap: 20px;
            color: var(--text-gray);
            font-size: 0.9em;
            margin-bottom: 8px;
        }
        
        .event-stats {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 10px;
        }
        
        .stat-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
        }
        
        .stat-badge.blue {
            background: #dbeafe;
            color: #1e40af;
        }
        
        .stat-badge.green {
            background: #d1fae5;
            color: #065f46;
        }
        
        .stat-badge.orange {
            background: #fed7aa;
            color: #92400e;
        }
        
        .stat-badge.yellow {
            background: #fef3c7;
            color: #92400e;
        }
        
        .stat-badge.purple {
            background: #e9d5ff;
            color: #6b21a8;
        }
        
        .category-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
            background: linear-gradient(135deg, #e9d5ff, #ddd6fe);
            color: #6b21a8;
        }
        
        .event-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            padding-top: 12px;
            margin-top: 12px;
            border-top: 1px solid #e5e7eb;
        }
        
        .btn-sm {
            padding: 8px 14px;
            font-size: 0.85em;
            white-space: nowrap;
            flex-shrink: 0;
        }
        
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 15px;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .event-item {
                padding: 15px;
            }
            
            .event-meta {
                flex-direction: column;
                gap: 5px;
            }
            
            .event-actions {
                flex-direction: column;
            }
            
            .btn-sm {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🎪 Kelola Acara</h1>
            <div class="header-buttons">
                <a href="dashboard.php" class="btn btn-primary">📊 Dashboard</a>
                <a href="menu.php" class="btn btn-primary">🎯 Menu</a>
                <a href="logout.php" class="btn btn-danger">🚪 Logout</a>
            </div>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success">✅ <?= e($success) ?></div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-error">❌ <?= e($error) ?></div>
        <?php endif; ?>

        <!-- Form Create Event -->
        <div class="card">
            <h2>➕ Buat Acara Baru</h2>
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="event_name">Nama Acara *</label>
                        <input type="text" id="event_name" name="event_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="event_location">Lokasi *</label>
                        <input type="text" id="event_location" name="event_location" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="event_date">Tanggal *</label>
                        <input type="date" id="event_date" name="event_date" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="event_time">Waktu *</label>
                        <input type="time" id="event_time" name="event_time" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="event_description">Deskripsi</label>
                    <textarea id="event_description" name="event_description" class="form-control" rows="3"></textarea>
                </div>
                
                <button type="submit" name="create_event" class="btn btn-success" style="margin-top: 20px;">✅ Buat Acara</button>
            </form>
        </div>

        <!-- List Events -->
        <div class="card">
            <h2>📋 Daftar Acara</h2>
            <div class="event-list">
                <?php if ($events->num_rows > 0): ?>
                    <?php while ($event = $events->fetch_assoc()): ?>
                        <div class="event-item">
                            <div class="event-info">
                                <h3><?= e($event['event_name']) ?></h3>
                                <div class="event-meta">
                                    <span>📅 <?= date('d M Y', strtotime($event['event_date'])) ?></span>
                                    <span>🕐 <?= date('H:i', strtotime($event['event_time'])) ?></span>
                                    <span>📍 <?= e($event['event_location']) ?></span>
                                    <?php if (!empty($event['category'])): ?>
                                        <span class="category-badge">🏷️ <?= e($event['category']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="event-stats">
                                    <span class="stat-badge blue">🎫 <?= $event['invitation_count'] ?> Undangan</span>
                                    <span class="stat-badge green">✅ <?= $event['attendance_count'] ?> Hadir</span>
                                    <span class="stat-badge orange">📋 <?= $event['registration_count'] ?> Pendaftar</span>
                                    <?php if ($event['pending_count'] > 0): ?>
                                        <span class="stat-badge yellow">⏳ <?= $event['pending_count'] ?> Pending</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="event-actions">
                                <!-- Main Actions -->
                                <a href="invitations.php?event_id=<?= $event['id'] ?>" class="btn btn-success btn-sm">
                                    📋 Kelola Undangan (<?= $event['total_count'] ?>)
                                    <?php if ($event['pending_count'] > 0): ?>
                                        <span style="background: #fbbf24; color: #78350f; padding: 2px 6px; border-radius: 10px; font-size: 11px; margin-left: 4px;">
                                            <?= $event['pending_count'] ?> pending
                                        </span>
                                    <?php endif; ?>
                                </a>
                                <button class="btn btn-info btn-sm" onclick="copyRegLink(<?= $event['id'] ?>, this)">
                                    📎 Copy Link Daftar
                                </button>
                                
                                <!-- Reports -->
                                <a href="report.php?event_id=<?= $event['id'] ?>" class="btn btn-primary btn-sm">
                                    📊 Laporan
                                </a>
                                
                                <!-- Danger Zone -->
                                <a href="?delete_event=<?= $event['id'] ?>" 
                                   class="btn btn-danger btn-sm" 
                                   onclick="return confirm('Yakin hapus acara ini?')">
                                    🗑️ Hapus
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px; color: var(--text-gray);">
                        <div style="font-size: 3em; margin-bottom: 15px;">📭</div>
                        <p>Belum ada acara. Buat acara pertama Anda!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        function copyRegLink(eventId, btnElement) {
            const url = window.location.origin + window.location.pathname.replace('events.php', 'guest_dashboard.php') + '?event_id=' + eventId + '&mode=register';
            
            navigator.clipboard.writeText(url).then(() => {
                // Show success notification
                const originalText = btnElement.innerHTML;
                btnElement.innerHTML = '✅ Tersalin!';
                btnElement.style.background = '#10b981';
                
                setTimeout(() => {
                    btnElement.innerHTML = originalText;
                    btnElement.style.background = '';
                }, 2000);
            }).catch(err => {
                alert('Gagal menyalin link: ' + err);
            });
        }
        
    </script>
</body>
</html>

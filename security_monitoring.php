<?php
session_start();
require_once 'config.php';
require_once 'SecurityManager.php';

// Check authentication
checkAdminLogin();

$security = new SecurityManager();
global $pdo;

// Handle blacklist actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_blacklist'])) {
        $type = $_POST['blacklist_type'];
        $value = $_POST['blacklist_value'];
        $reason = $_POST['blacklist_reason'];
        
        $stmt = $pdo->prepare("INSERT INTO security_blacklist (blacklist_type, value, reason, blocked_by) VALUES (?, ?, ?, ?)");
        $stmt->execute([$type, $value, $reason, $_SESSION['admin_id']]);
        $success = "Item berhasil ditambahkan ke blacklist!";
    } elseif (isset($_POST['remove_blacklist'])) {
        $id = intval($_POST['blacklist_id']);
        $stmt = $pdo->prepare("UPDATE security_blacklist SET is_active = FALSE WHERE id = ?");
        $stmt->execute([$id]);
        $success = "Item berhasil dihapus dari blacklist!";
    } elseif (isset($_POST['resolve_activity'])) {
        $id = intval($_POST['activity_id']);
        $stmt = $pdo->prepare("UPDATE suspicious_activities SET resolved = TRUE, resolved_at = NOW(), resolved_by = ? WHERE id = ?");
        $stmt->execute([$_SESSION['admin_id'], $id]);
        $success = "Aktivitas mencurigakan telah ditandai sebagai resolved!";
    }
}

// Get filter
$event_filter = $_GET['event_id'] ?? 'all';
$time_filter = $_GET['time'] ?? '7d';

// Build time condition
$time_conditions = [
    '1h' => 'DATE_SUB(NOW(), INTERVAL 1 HOUR)',
    '24h' => 'DATE_SUB(NOW(), INTERVAL 24 HOUR)',
    '7d' => 'DATE_SUB(NOW(), INTERVAL 7 DAY)',
    '30d' => 'DATE_SUB(NOW(), INTERVAL 30 DAY)',
    'all' => "'1970-01-01'"
];
$time_condition = $time_conditions[$time_filter] ?? $time_conditions['7d'];

// Get statistics
$stats_query = "SELECT 
    COUNT(*) as total_scans,
    COUNT(CASE WHEN scan_status = 'success' THEN 1 END) as successful_scans,
    COUNT(CASE WHEN scan_status = 'duplicate' THEN 1 END) as duplicate_attempts,
    COUNT(CASE WHEN scan_status = 'suspicious' THEN 1 END) as suspicious_scans,
    COUNT(CASE WHEN scan_status = 'blocked' THEN 1 END) as blocked_scans,
    COUNT(DISTINCT ip_address) as unique_ips,
    COUNT(DISTINCT device_fingerprint) as unique_devices
FROM scan_logs
WHERE scan_time >= $time_condition";

if ($event_filter !== 'all') {
    $stats_query .= " AND event_id = " . intval($event_filter);
}

$stats = $pdo->query($stats_query)->fetch(PDO::FETCH_ASSOC);

// Get suspicious activities
$suspicious_query = "SELECT s.*, e.event_name, i.guest_name, i.invitation_code
FROM suspicious_activities s
LEFT JOIN events e ON s.event_id = e.id
LEFT JOIN invitations i ON s.invitation_id = i.id
WHERE s.detected_at >= $time_condition";

if ($event_filter !== 'all') {
    $suspicious_query .= " AND s.event_id = " . intval($event_filter);
}

$suspicious_query .= " ORDER BY s.detected_at DESC LIMIT 50";
$suspicious_activities = $pdo->query($suspicious_query)->fetchAll(PDO::FETCH_ASSOC);

// Get blacklist
$blacklist = $pdo->query("SELECT * FROM security_blacklist WHERE is_active = TRUE ORDER BY blocked_at DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);

// Get events for filter
$events = $pdo->query("SELECT id, event_name FROM events ORDER BY event_date DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Security Monitoring - E-Invite</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .security-dashboard {
            padding: 30px;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .stat-card.success { border-left: 4px solid #10b981; }
        .stat-card.warning { border-left: 4px solid #f59e0b; }
        .stat-card.danger { border-left: 4px solid #ef4444; }
        .stat-card.info { border-left: 4px solid #3b82f6; }
        
        .stat-value {
            font-size: 2em;
            font-weight: bold;
            margin: 10px 0;
        }
        
        .stat-label {
            color: #64748b;
            font-size: 0.9em;
        }
        
        .security-table {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .table-header {
            background: linear-gradient(135deg, #3b82f6, #60a5fa);
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .severity-badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 0.85em;
            font-weight: 600;
        }
        
        .severity-low { background: #dbeafe; color: #1e40af; }
        .severity-medium { background: #fef3c7; color: #92400e; }
        .severity-high { background: #fee2e2; color: #991b1b; }
        .severity-critical { background: #1e293b; color: white; }
        
        .filter-bar {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .btn-resolve {
            background: #10b981;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.85em;
        }
        
        .btn-remove {
            background: #ef4444;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.85em;
        }
    </style>
</head>
<body>
    <!-- Simple Header Navigation -->
    <div style="background: linear-gradient(135deg, #1e293b 0%, #334155 100%); color: white; padding: 15px 30px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); position: sticky; top: 0; z-index: 100;">
        <div style="max-width: 1400px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center;">
            <div style="display: flex; align-items: center; gap: 15px;">
                <a href="menu.php" style="color: white; text-decoration: none; font-size: 1.2em; font-weight: 600;">
                    🎫 E-Invite System
                </a>
                <span style="color: #94a3b8;">|</span>
                <span style="font-size: 0.95em; color: #cbd5e1;">🛡️ Security Monitoring</span>
            </div>
            <div style="display: flex; align-items: center; gap: 15px;">
                <span style="color: #cbd5e1; font-size: 0.9em;">👤 <?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?></span>
                <a href="menu.php" style="background: rgba(255,255,255,0.1); color: white; padding: 8px 16px; border-radius: 8px; text-decoration: none; font-size: 0.9em; transition: background 0.3s;" onmouseover="this.style.background='rgba(255,255,255,0.2)'" onmouseout="this.style.background='rgba(255,255,255,0.1)'">
                    🏠 Menu
                </a>
                <a href="logout.php" style="background: rgba(239,68,68,0.2); color: #fecaca; padding: 8px 16px; border-radius: 8px; text-decoration: none; font-size: 0.9em; transition: background 0.3s;" onmouseover="this.style.background='rgba(239,68,68,0.3)'" onmouseout="this.style.background='rgba(239,68,68,0.2)'">
                    🚪 Logout
                </a>
            </div>
        </div>
    </div>
    
    <div class="security-dashboard">
        <h1 style="margin-bottom: 10px;">🛡️ Security Monitoring</h1>
        <p style="color: #64748b; margin-bottom: 30px;">Monitor dan kelola keamanan sistem absensi</p>
        
        <?php if (isset($success)): ?>
            <div style="background: #d1fae5; color: #065f46; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                ✅ <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>
        
        <!-- Filter Bar -->
        <div class="filter-bar">
            <select onchange="window.location.href='?event_id='+this.value+'&time=<?= htmlspecialchars($time_filter) ?>'" style="padding: 8px 15px; border-radius: 8px; border: 1px solid #e2e8f0;">
                <option value="all" <?= $event_filter === 'all' ? 'selected' : '' ?>>Semua Acara</option>
                <?php foreach ($events as $event): ?>
                    <option value="<?= $event['id'] ?>" <?= $event_filter == $event['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($event['event_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <select onchange="window.location.href='?event_id=<?= htmlspecialchars($event_filter) ?>&time='+this.value" style="padding: 8px 15px; border-radius: 8px; border: 1px solid #e2e8f0;">
                <option value="1h" <?= $time_filter === '1h' ? 'selected' : '' ?>>1 Jam Terakhir</option>
                <option value="24h" <?= $time_filter === '24h' ? 'selected' : '' ?>>24 Jam Terakhir</option>
                <option value="7d" <?= $time_filter === '7d' ? 'selected' : '' ?>>7 Hari Terakhir</option>
                <option value="30d" <?= $time_filter === '30d' ? 'selected' : '' ?>>30 Hari Terakhir</option>
                <option value="all" <?= $time_filter === 'all' ? 'selected' : '' ?>>Semua Waktu</option>
            </select>
            
            <button onclick="location.reload()" class="btn" style="margin-left: auto;">🔄 Refresh</button>
        </div>
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card success">
                <div class="stat-label">✅ Scan Berhasil</div>
                <div class="stat-value"><?= number_format($stats['successful_scans']) ?></div>
                <div class="stat-label"><?= $stats['total_scans'] > 0 ? round(($stats['successful_scans'] / $stats['total_scans']) * 100, 1) : 0 ?>% dari total</div>
            </div>
            
            <div class="stat-card warning">
                <div class="stat-label">⚠️ Duplikat</div>
                <div class="stat-value"><?= number_format($stats['duplicate_attempts']) ?></div>
                <div class="stat-label">Percobaan scan ulang</div>
            </div>
            
            <div class="stat-card danger">
                <div class="stat-label">🚨 Mencurigakan</div>
                <div class="stat-value"><?= number_format($stats['suspicious_scans']) ?></div>
                <div class="stat-label">Aktivitas terdeteksi</div>
            </div>
            
            <div class="stat-card danger">
                <div class="stat-label">🛑 Diblokir</div>
                <div class="stat-value"><?= number_format($stats['blocked_scans']) ?></div>
                <div class="stat-label">Scan dicegah</div>
            </div>
            
            <div class="stat-card info">
                <div class="stat-label">🌐 IP Unik</div>
                <div class="stat-value"><?= number_format($stats['unique_ips']) ?></div>
                <div class="stat-label">Alamat IP berbeda</div>
            </div>
            
            <div class="stat-card info">
                <div class="stat-label">📱 Device Unik</div>
                <div class="stat-value"><?= number_format($stats['unique_devices']) ?></div>
                <div class="stat-label">Perangkat berbeda</div>
            </div>
        </div>
        
        <!-- Suspicious Activities -->
        <div class="security-table">
            <div class="table-header">
                <h2 style="margin: 0;">🚨 Aktivitas Mencurigakan</h2>
                <span><?= count($suspicious_activities) ?> records</span>
            </div>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead style="background: #f8fafc;">
                        <tr>
                            <th style="padding: 15px; text-align: left;">Waktu</th>
                            <th style="padding: 15px; text-align: left;">Tipe</th>
                            <th style="padding: 15px; text-align: left;">Severity</th>
                            <th style="padding: 15px; text-align: left;">Acara</th>
                            <th style="padding: 15px; text-align: left;">Tamu</th>
                            <th style="padding: 15px; text-align: left;">IP Address</th>
                            <th style="padding: 15px; text-align: left;">Deskripsi</th>
                            <th style="padding: 15px; text-align: left;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($suspicious_activities)): ?>
                            <tr>
                                <td colspan="8" style="padding: 30px; text-align: center; color: #64748b;">
                                    ✅ Tidak ada aktivitas mencurigakan
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($suspicious_activities as $activity): ?>
                                <tr style="border-bottom: 1px solid #e2e8f0; <?= $activity['resolved'] ? 'opacity: 0.5;' : '' ?>">
                                    <td style="padding: 15px;">
                                        <?= date('d/m/Y H:i', strtotime($activity['detected_at'])) ?>
                                    </td>
                                    <td style="padding: 15px;">
                                        <?= htmlspecialchars($activity['activity_type']) ?>
                                    </td>
                                    <td style="padding: 15px;">
                                        <span class="severity-badge severity-<?= htmlspecialchars($activity['severity']) ?>">
                                            <?= strtoupper($activity['severity']) ?>
                                        </span>
                                    </td>
                                    <td style="padding: 15px;">
                                        <?= htmlspecialchars($activity['event_name'] ?? '-') ?>
                                    </td>
                                    <td style="padding: 15px;">
                                        <?= htmlspecialchars($activity['guest_name'] ?? '-') ?><br>
                                        <small style="color: #64748b;"><?= htmlspecialchars($activity['invitation_code'] ?? '') ?></small>
                                    </td>
                                    <td style="padding: 15px; font-family: monospace; font-size: 0.85em;">
                                        <?= htmlspecialchars($activity['ip_address']) ?>
                                    </td>
                                    <td style="padding: 15px; font-size: 0.9em;">
                                        <?= htmlspecialchars($activity['description']) ?>
                                    </td>
                                    <td style="padding: 15px;">
                                        <?php if (!$activity['resolved']): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="activity_id" value="<?= $activity['id'] ?>">
                                                <button type="submit" name="resolve_activity" class="btn-resolve">
                                                    ✓ Resolve
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span style="color: #10b981; font-size: 0.85em;">✓ Resolved</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Blacklist Management -->
        <div class="security-table">
            <div class="table-header">
                <h2 style="margin: 0;">🛑 Blacklist</h2>
                <button onclick="document.getElementById('addBlacklistForm').style.display='block'" class="btn" style="background: white; color: #3b82f6;">
                    ➕ Tambah
                </button>
            </div>
            
            <!-- Add Blacklist Form -->
            <div id="addBlacklistForm" style="display: none; padding: 20px; border-bottom: 1px solid #e2e8f0;">
                <form method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; align-items: end;">
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600;">Tipe</label>
                        <select name="blacklist_type" class="form-control" required>
                            <option value="ip">IP Address</option>
                            <option value="device">Device Fingerprint</option>
                            <option value="email">Email</option>
                        </select>
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600;">Value</label>
                        <input type="text" name="blacklist_value" class="form-control" required>
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600;">Alasan</label>
                        <input type="text" name="blacklist_reason" class="form-control" required>
                    </div>
                    <div style="display: flex; gap: 10px;">
                        <button type="submit" name="add_blacklist" class="btn btn-success">Tambah</button>
                        <button type="button" onclick="document.getElementById('addBlacklistForm').style.display='none'" class="btn">Batal</button>
                    </div>
                </form>
            </div>
            
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead style="background: #f8fafc;">
                        <tr>
                            <th style="padding: 15px; text-align: left;">Tipe</th>
                            <th style="padding: 15px; text-align: left;">Value</th>
                            <th style="padding: 15px; text-align: left;">Alasan</th>
                            <th style="padding: 15px; text-align: left;">Diblokir</th>
                            <th style="padding: 15px; text-align: left;">Kadaluarsa</th>
                            <th style="padding: 15px; text-align: left;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($blacklist)): ?>
                            <tr>
                                <td colspan="6" style="padding: 30px; text-align: center; color: #64748b;">
                                    Tidak ada item di blacklist
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($blacklist as $item): ?>
                                <tr style="border-bottom: 1px solid #e2e8f0;">
                                    <td style="padding: 15px;">
                                        <span style="background: #f1f5f9; padding: 4px 8px; border-radius: 4px; font-size: 0.85em;">
                                            <?= htmlspecialchars($item['blacklist_type']) ?>
                                        </span>
                                    </td>
                                    <td style="padding: 15px; font-family: monospace; font-size: 0.85em;">
                                        <?= htmlspecialchars($item['value']) ?>
                                    </td>
                                    <td style="padding: 15px;">
                                        <?= htmlspecialchars($item['reason']) ?>
                                    </td>
                                    <td style="padding: 15px;">
                                        <?= date('d/m/Y H:i', strtotime($item['blocked_at'])) ?>
                                    </td>
                                    <td style="padding: 15px;">
                                        <?= $item['expires_at'] ? date('d/m/Y H:i', strtotime($item['expires_at'])) : 'Permanen' ?>
                                    </td>
                                    <td style="padding: 15px;">
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="blacklist_id" value="<?= $item['id'] ?>">
                                            <button type="submit" name="remove_blacklist" class="btn-remove" onclick="return confirm('Hapus dari blacklist?')">
                                                🗑️ Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div style="text-align: center; margin-top: 30px;">
            <a href="menu.php" class="btn">← Kembali ke Menu</a>
        </div>
    </div>
</body>
</html>

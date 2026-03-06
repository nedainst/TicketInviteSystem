<?php
session_start();
require_once 'config.php';

// Proteksi halaman - hanya untuk admin dan super_admin
checkAdminLogin();
if (!checkPermission('admin')) {
    die('Akses ditolak! Anda tidak memiliki permission untuk halaman ini.');
}

// Filter
$filter_admin = $_GET['admin_id'] ?? '';
$filter_action = $_GET['action'] ?? '';
$filter_date = $_GET['date'] ?? '';
$page = $_GET['page'] ?? 1;
$limit = 50;
$offset = ($page - 1) * $limit;

// Build query
$where = [];
$params = [];

if (!empty($filter_admin)) {
    $where[] = "al.admin_id = ?";
    $params[] = $filter_admin;
}

if (!empty($filter_action)) {
    $where[] = "al.action = ?";
    $params[] = $filter_action;
}

if (!empty($filter_date)) {
    $where[] = "DATE(al.created_at) = ?";
    $params[] = $filter_date;
}

$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

try {
    // Get total records
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total 
        FROM activity_logs al 
        $whereClause
    ");
    $stmt->execute($params);
    $total = $stmt->fetch()['total'];
    $totalPages = ceil($total / $limit);
    
    // Get logs
    $stmt = $pdo->prepare("
        SELECT 
            al.*,
            au.username,
            au.full_name,
            au.role
        FROM activity_logs al
        LEFT JOIN admin_users au ON al.admin_id = au.id
        $whereClause
        ORDER BY al.created_at DESC
        LIMIT $limit OFFSET $offset
    ");
    $stmt->execute($params);
    $logs = $stmt->fetchAll();
    
    // Get list admin for filter
    $admins = $pdo->query("SELECT id, username, full_name FROM admin_users ORDER BY full_name")->fetchAll();
    
    // Get unique actions
    $actions = $pdo->query("SELECT DISTINCT action FROM activity_logs ORDER BY action")->fetchAll();
    
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Aktivitas - Sistem Absensi Acara</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            margin-bottom: 20px;
        }

        h1 {
            color: #333;
            margin-bottom: 10px;
        }

        .back-link {
            color: #3b82f6;
            text-decoration: none;
            font-size: 14px;
            display: inline-block;
            margin-bottom: 20px;
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
        }

        .filter-form select,
        .filter-form input {
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 14px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-primary {
            background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 14px;
        }

        table th {
            background: #3b82f6;
            color: white;
            padding: 12px;
            text-align: left;
            position: sticky;
            top: 0;
        }

        table td {
            padding: 10px 12px;
            border-bottom: 1px solid #e0e0e0;
        }

        table tr:hover {
            background: #f8f9fa;
        }

        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }

        .badge-login { background: #51cf66; color: white; }
        .badge-logout { background: #6c757d; color: white; }
        .badge-create { background: #4dabf7; color: white; }
        .badge-update { background: #fab005; color: white; }
        .badge-delete { background: #ff6b6b; color: white; }
        .badge-export { background: #20c997; color: white; }
        .badge-import { background: #845ef7; color: white; }
        .badge-other { background: #adb5bd; color: white; }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }

        .pagination a,
        .pagination span {
            padding: 8px 15px;
            border-radius: 6px;
            text-decoration: none;
            color: #333;
            background: #f8f9fa;
        }

        .pagination a:hover {
            background: #3b82f6;
            color: white;
        }

        .pagination .active {
            background: #3b82f6;
            color: white;
        }

        .stats-bar {
            display: flex;
            gap: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .stat-item {
            flex: 1;
            text-align: center;
        }

        .stat-item .number {
            font-size: 24px;
            font-weight: bold;
            color: #3b82f6;
        }

        .stat-item .label {
            font-size: 12px;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <a href="dashboard.php" class="back-link">← Kembali ke Dashboard</a>
            
            <h1>📝 Log Aktivitas Admin</h1>
            <p style="color: #666; margin-bottom: 20px;">
                Pantau semua aktivitas admin untuk audit dan keamanan sistem
            </p>

            <div class="stats-bar">
                <div class="stat-item">
                    <div class="number"><?= number_format($total) ?></div>
                    <div class="label">Total Log</div>
                </div>
                <div class="stat-item">
                    <div class="number"><?= $totalPages ?></div>
                    <div class="label">Total Halaman</div>
                </div>
                <div class="stat-item">
                    <div class="number"><?= count($logs) ?></div>
                    <div class="label">Tampil di Halaman Ini</div>
                </div>
            </div>

            <!-- Filter Form -->
            <form method="GET" class="filter-form">
                <div>
                    <label style="font-size: 12px; color: #666; display: block; margin-bottom: 5px;">Admin</label>
                    <select name="admin_id">
                        <option value="">Semua Admin</option>
                        <?php foreach ($admins as $admin): ?>
                            <option value="<?= $admin['id'] ?>" <?= $filter_admin == $admin['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($admin['full_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label style="font-size: 12px; color: #666; display: block; margin-bottom: 5px;">Aksi</label>
                    <select name="action">
                        <option value="">Semua Aksi</option>
                        <?php foreach ($actions as $action): ?>
                            <option value="<?= $action['action'] ?>" <?= $filter_action == $action['action'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($action['action']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label style="font-size: 12px; color: #666; display: block; margin-bottom: 5px;">Tanggal</label>
                    <input type="date" name="date" value="<?= htmlspecialchars($filter_date) ?>">
                </div>
                
                <div style="display: flex; align-items: flex-end; gap: 10px;">
                    <button type="submit" class="btn btn-primary">🔍 Filter</button>
                    <a href="activity_log.php" class="btn" style="background: #6c757d; color: white; text-decoration: none;">Reset</a>
                </div>
            </form>

            <!-- Log Table -->
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Admin</th>
                            <th>Role</th>
                            <th>Aksi</th>
                            <th>Deskripsi</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                        <tr>
                            <td style="white-space: nowrap;">
                                <?= date('d/m/Y H:i:s', strtotime($log['created_at'])) ?>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($log['full_name'] ?? 'Unknown') ?></strong><br>
                                <small style="color: #999;"><?= htmlspecialchars($log['username'] ?? '-') ?></small>
                            </td>
                            <td>
                                <span class="badge badge-other">
                                    <?= strtoupper($log['role'] ?? '-') ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                $badgeClass = 'badge-other';
                                if (strpos($log['action'], 'login') !== false) $badgeClass = 'badge-login';
                                elseif (strpos($log['action'], 'logout') !== false) $badgeClass = 'badge-logout';
                                elseif (strpos($log['action'], 'create') !== false) $badgeClass = 'badge-create';
                                elseif (strpos($log['action'], 'update') !== false) $badgeClass = 'badge-update';
                                elseif (strpos($log['action'], 'delete') !== false) $badgeClass = 'badge-delete';
                                elseif (strpos($log['action'], 'export') !== false) $badgeClass = 'badge-export';
                                elseif (strpos($log['action'], 'import') !== false) $badgeClass = 'badge-import';
                                ?>
                                <span class="badge <?= $badgeClass ?>">
                                    <?= htmlspecialchars($log['action']) ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($log['description']) ?></td>
                            <td><?= htmlspecialchars($log['ip_address']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 30px; color: #999;">
                                Tidak ada log yang ditemukan
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?>&admin_id=<?= $filter_admin ?>&action=<?= $filter_action ?>&date=<?= $filter_date ?>">
                        ← Prev
                    </a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="active"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?page=<?= $i ?>&admin_id=<?= $filter_admin ?>&action=<?= $filter_action ?>&date=<?= $filter_date ?>">
                            <?= $i ?>
                        </a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?= $page + 1 ?>&admin_id=<?= $filter_admin ?>&action=<?= $filter_action ?>&date=<?= $filter_date ?>">
                        Next →
                    </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

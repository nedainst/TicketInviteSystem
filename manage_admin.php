<?php
session_start();
require_once 'config.php';

// Proteksi halaman - hanya untuk admin dan super_admin
checkAdminLogin();
if (!checkPermission('admin')) {
    die('Akses ditolak! Anda tidak memiliki permission untuk halaman ini.');
}

$message = '';
$error = '';

// Handle create/update admin
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = $_POST['role'] ?? 'operator';
        
        if (empty($username) || empty($password) || empty($full_name)) {
            $error = 'Username, password, dan nama lengkap wajib diisi!';
        } else {
            try {
                // Cek username sudah ada
                $stmt = $pdo->prepare("SELECT id FROM admin_users WHERE username = ?");
                $stmt->execute([$username]);
                
                if ($stmt->fetch()) {
                    $error = 'Username sudah digunakan!';
                } else {
                    // Insert admin baru
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("
                        INSERT INTO admin_users (username, password, full_name, email, role) 
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    
                    if ($stmt->execute([$username, $hashedPassword, $full_name, $email, $role])) {
                        $message = 'Admin berhasil ditambahkan!';
                        logActivity($pdo, $_SESSION['admin_id'], 'create_admin', "Menambahkan admin baru: $username");
                    } else {
                        $error = 'Gagal menambahkan admin!';
                    }
                }
            } catch (PDOException $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'delete') {
        $admin_id = $_POST['admin_id'] ?? '';
        
        if ($admin_id == $_SESSION['admin_id']) {
            $error = 'Tidak bisa menghapus akun sendiri!';
        } else {
            try {
                $stmt = $pdo->prepare("DELETE FROM admin_users WHERE id = ?");
                if ($stmt->execute([$admin_id])) {
                    $message = 'Admin berhasil dihapus!';
                    logActivity($pdo, $_SESSION['admin_id'], 'delete_admin', "Menghapus admin ID: $admin_id");
                }
            } catch (PDOException $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'toggle_status') {
        $admin_id = $_POST['admin_id'] ?? '';
        $is_active = $_POST['is_active'] ?? 1;
        
        try {
            $stmt = $pdo->prepare("UPDATE admin_users SET is_active = ? WHERE id = ?");
            if ($stmt->execute([$is_active, $admin_id])) {
                $message = 'Status admin berhasil diupdate!';
                logActivity($pdo, $_SESSION['admin_id'], 'update_admin', "Update status admin ID: $admin_id");
            }
        } catch (PDOException $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

// Ambil daftar admin
try {
    $stmt = $pdo->query("
        SELECT id, username, full_name, email, role, is_active, created_at, last_login 
        FROM admin_users 
        ORDER BY created_at DESC
    ");
    $admins = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Admin - Sistem Absensi Acara</title>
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
            max-width: 1200px;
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

        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            color: #333;
            font-weight: 600;
            margin-bottom: 8px;
        }

        input, select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-primary {
            background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
            color: white;
        }

        .btn-danger {
            background: #dc3545;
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
        }

        table th {
            background: #3b82f6;
            color: white;
            padding: 12px;
            text-align: left;
        }

        table td {
            padding: 12px;
            border-bottom: 1px solid #e0e0e0;
        }

        table tr:hover {
            background: #f8f9fa;
        }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-super {
            background: #ff6b6b;
            color: white;
        }

        .badge-admin {
            background: #3b82f6;
            color: white;
        }

        .badge-operator {
            background: #51cf66;
            color: white;
        }

        .badge-active {
            background: #28a745;
            color: white;
        }

        .badge-inactive {
            background: #6c757d;
            color: white;
        }

        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <a href="dashboard.php" class="back-link">← Kembali ke Dashboard</a>
            
            <h1>👥 Kelola Admin</h1>
            <p style="color: #666; margin-bottom: 20px;">
                Tambah, edit, dan kelola akun admin sistem
            </p>

            <?php if ($message): ?>
                <div class="message success"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="message error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <!-- Form Tambah Admin -->
            <form method="POST">
                <input type="hidden" name="action" value="create">
                
                <h2 style="color: #333; margin-bottom: 15px;">Tambah Admin Baru</h2>
                
                <div class="grid-2">
                    <div class="form-group">
                        <label>Username *</label>
                        <input type="text" name="username" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Password *</label>
                        <input type="password" name="password" required>
                    </div>
                </div>
                
                <div class="grid-2">
                    <div class="form-group">
                        <label>Nama Lengkap *</label>
                        <input type="text" name="full_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Role *</label>
                    <select name="role" required>
                        <option value="operator">Operator - Akses terbatas</option>
                        <option value="admin">Admin - Akses penuh</option>
                        <?php if ($_SESSION['admin_role'] === 'super_admin'): ?>
                        <option value="super_admin">Super Admin - Full control</option>
                        <?php endif; ?>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary">➕ Tambah Admin</button>
            </form>
        </div>

        <div class="card">
            <h2 style="color: #333; margin-bottom: 15px;">Daftar Admin</h2>
            
            <table>
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Nama Lengkap</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Login Terakhir</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($admins as $admin): ?>
                    <tr>
                        <td><?= htmlspecialchars($admin['username']) ?></td>
                        <td><?= htmlspecialchars($admin['full_name']) ?></td>
                        <td><?= htmlspecialchars($admin['email'] ?? '-') ?></td>
                        <td>
                            <?php
                            $roleBadge = 'badge-operator';
                            if ($admin['role'] === 'super_admin') $roleBadge = 'badge-super';
                            elseif ($admin['role'] === 'admin') $roleBadge = 'badge-admin';
                            ?>
                            <span class="badge <?= $roleBadge ?>">
                                <?= strtoupper($admin['role']) ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?= $admin['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
                                <?= $admin['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td>
                            <?= $admin['last_login'] ? date('d/m/Y H:i', strtotime($admin['last_login'])) : '-' ?>
                        </td>
                        <td>
                            <?php if ($admin['id'] != $_SESSION['admin_id']): ?>
                                <form method="POST" style="display: inline-block;" 
                                      onsubmit="return confirm('Yakin ingin menghapus admin ini?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="admin_id" value="<?= $admin['id'] ?>">
                                    <button type="submit" class="btn btn-danger" style="padding: 6px 12px; font-size: 12px;">
                                        Hapus
                                    </button>
                                </form>
                            <?php else: ?>
                                <span style="color: #999; font-size: 12px;">(Anda)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>

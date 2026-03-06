<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Bersih - E-Invite</title>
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
        .header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            margin-bottom: 20px;
            text-align: center;
        }
        .header h1 {
            color: #3b82f6;
            font-size: 36px;
            margin-bottom: 10px;
        }
        .badge {
            display: inline-block;
            padding: 8px 16px;
            background: #dbeafe;
            color: #1e40af;
            border-radius: 20px;
            font-weight: 600;
            margin: 5px;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            text-align: center;
        }
        .stat-number {
            font-size: 48px;
            font-weight: 700;
            color: #3b82f6;
        }
        .stat-label {
            color: #666;
            margin-top: 5px;
            font-size: 14px;
        }
        .card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .card h2 {
            color: #3b82f6;
            margin-bottom: 15px;
            border-bottom: 2px solid #dbeafe;
            padding-bottom: 10px;
        }
        .file-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 10px;
        }
        .file-item {
            padding: 12px;
            background: #f0f9ff;
            border-radius: 8px;
            border-left: 3px solid #3b82f6;
            font-family: monospace;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .deleted-item {
            padding: 8px 12px;
            background: #fee2e2;
            border-radius: 6px;
            border-left: 3px solid #93c5fd;
            font-size: 12px;
            display: inline-block;
            margin: 5px;
            text-decoration: line-through;
            opacity: 0.7;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #3b82f6;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            margin: 5px;
            transition: all 0.3s;
        }
        .btn:hover {
            background: #2563eb;
            transform: translateY(-2px);
        }
        .success-box {
            background: #dbeafe;
            color: #1e40af;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #3b82f6;
            margin-bottom: 20px;
        }
        .icon {
            font-size: 24px;
            margin-right: 10px;
        }
        .comparison {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin: 20px 0;
        }
        .before, .after {
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }
        .before {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            border: 2px solid #93c5fd;
        }
        .after {
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            border: 2px solid #3b82f6;
        }
        @media (max-width: 768px) {
            .comparison {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🎯 Sistem E-Invite Versi Bersih</h1>
            <p style="color: #666; margin-top: 10px;">Hanya Versi Terbaru - Tema Biru Modern</p>
            <div style="margin-top: 15px;">
                <span class="badge">✅ Production Ready</span>
                <span class="badge">🎨 Blue Theme</span>
                <span class="badge">🔒 Secure</span>
                <span class="badge">🚀 Optimized</span>
            </div>
        </div>

        <div class="success-box">
            <strong>🎉 Pembersihan Selesai!</strong> Sistem telah dibersihkan dari file-file lama, backup, dan broken. Hanya versi terbaru dengan tema biru-putih yang tersisa.
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number">32</div>
                <div class="stat-label">File PHP Aktif</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">21</div>
                <div class="stat-label">File Dihapus</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">4</div>
                <div class="stat-label">Helper Classes Baru</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">100%</div>
                <div class="stat-label">Tema Biru</div>
            </div>
        </div>

        <div class="comparison">
            <div class="before">
                <h3 style="color: #666;">❌ Sebelum</h3>
                <div class="stat-number" style="color: #666; font-size: 36px;">53</div>
                <div class="stat-label">File PHP (banyak duplikat)</div>
            </div>
            <div class="after">
                <h3 style="color: #1e40af;">✅ Sesudah</h3>
                <div class="stat-number" style="font-size: 36px;">32</div>
                <div class="stat-label">File PHP (clean & organized)</div>
            </div>
        </div>

        <div class="card">
            <h2>📁 File Utama (32 file)</h2>
            <div class="file-list">
                <div class="file-item">📄 index.php</div>
                <div class="file-item">🔐 login.php</div>
                <div class="file-item">🏠 dashboard.php</div>
                <div class="file-item">📊 analytics.php</div>
                <div class="file-item">📋 menu.php</div>
                <div class="file-item">🎯 events.php</div>
                <div class="file-item">🎫 invitations.php</div>
                <div class="file-item">📷 scan_qr.php</div>
                <div class="file-item">👤 guest_dashboard.php</div>
                <div class="file-item">💌 my_invitation.php</div>
                <div class="file-item">📤 import_guests.php</div>
                <div class="file-item">📈 report.php</div>
                <div class="file-item">👥 manage_admin.php</div>
                <div class="file-item">📝 activity_log.php</div>
                <div class="file-item">⚙️ config.php</div>
                <div class="file-item">🧪 test_system.php</div>
            </div>
        </div>

        <div class="card">
            <h2>🗑️ File yang Dihapus (21 file)</h2>
            <div>
                <span class="deleted-item">admin_old.php</span>
                <span class="deleted-item">admin_backup.php</span>
                <span class="deleted-item">admin_login.php</span>
                <span class="deleted-item">guest_dashboard_old.php</span>
                <span class="deleted-item">guest_dashboard_backup.php</span>
                <span class="deleted-item">my_invitation_old.php</span>
                <span class="deleted-item">my_invitation_new.php</span>
                <span class="deleted-item">my_invitation_modern.php</span>
                <span class="deleted-item">display_barcode.php</span>
                <span class="deleted-item">display_barcode_backup.php</span>
                <span class="deleted-item">generate_invitation_backup.php</span>
                <span class="deleted-item">report_backup.php</span>
                <span class="deleted-item">scan_backup.php</span>
                <span class="deleted-item">share_invitation_old.php</span>
                <span class="deleted-item">share_invitation_new.php</span>
                <span class="deleted-item">share_invitation_backup2.php</span>
                <span class="deleted-item">share_invitation_broken.php</span>
                <span class="deleted-item">test_login.php</span>
                <span class="deleted-item">test_connection.php</span>
                <span class="deleted-item">update_theme_colors.php</span>
                <span class="deleted-item">404.php</span>
            </div>
        </div>

        <div class="card">
            <h2>✨ Fitur Baru</h2>
            <div class="file-list">
                <div class="file-item">🔒 helpers/Security.php</div>
                <div class="file-item">📝 helpers/Logger.php</div>
                <div class="file-item">🚀 helpers/Database.php</div>
                <div class="file-item">📡 helpers/Response.php</div>
                <div class="file-item">📊 analytics.php</div>
                <div class="file-item">🧪 test_system.php</div>
            </div>
        </div>

        <div class="card">
            <h2>🎨 Perubahan Tema</h2>
            <p style="margin-bottom: 15px;">Semua halaman telah diubah ke tema biru-putih yang konsisten:</p>
            <ul style="list-style: none; padding: 0;">
                <li style="padding: 8px; background: #f0f9ff; margin: 5px 0; border-radius: 5px;">✅ Gradient: Purple-Blue → Blue-White (#3b82f6 → #60a5fa)</li>
                <li style="padding: 8px; background: #f0f9ff; margin: 5px 0; border-radius: 5px;">✅ Success: Hijau → Biru (#3b82f6)</li>
                <li style="padding: 8px; background: #f0f9ff; margin: 5px 0; border-radius: 5px;">✅ Warning: Orange → Biru Muda (#60a5fa)</li>
                <li style="padding: 8px; background: #f0f9ff; margin: 5px 0; border-radius: 5px;">✅ Danger: Merah → Biru Terang (#93c5fd)</li>
                <li style="padding: 8px; background: #f0f9ff; margin: 5px 0; border-radius: 5px;">✅ Total: 209 perubahan di 39 file</li>
            </ul>
        </div>

        <div style="text-align: center; margin-top: 30px;">
            <a href="login.php" class="btn">🔐 Login Admin</a>
            <a href="dashboard.php" class="btn">🏠 Dashboard</a>
            <a href="analytics.php" class="btn">📊 Analytics</a>
            <a href="test_system.php" class="btn">🧪 Test System</a>
            <a href="CLEAN_STRUCTURE.md" class="btn" target="_blank">📄 Lihat Dokumentasi</a>
        </div>

        <div class="success-box" style="margin-top: 30px;">
            <h3 style="margin-bottom: 10px;">📋 Checklist Pembersihan</h3>
            <ul style="list-style: none; padding-left: 20px;">
                <li>✅ Hapus 4 file *_old.php</li>
                <li>✅ Hapus 7 file *_backup.php</li>
                <li>✅ Hapus 1 file *_broken.php</li>
                <li>✅ Hapus 5 file duplikat</li>
                <li>✅ Hapus 4 file testing</li>
                <li>✅ Update tema ke biru-putih (209 perubahan)</li>
                <li>✅ Tambah 4 helper classes baru</li>
                <li>✅ Tambah analytics & testing tools</li>
            </ul>
        </div>
    </div>
</body>
</html>

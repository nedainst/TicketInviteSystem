<?php
session_start();
require_once 'config.php';

// Proteksi halaman admin
checkAdminLogin();

$message = '';
$error = '';

// Handle upload Excel
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['excel_file'])) {
    $event_id = $_POST['event_id'] ?? '';
    
    if (empty($event_id)) {
        $error = 'Silakan pilih acara terlebih dahulu!';
    } else {
        $file = $_FILES['excel_file'];
        
        if ($file['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            if (in_array($ext, ['csv', 'xls', 'xlsx'])) {
                // Proses file
                $result = processImportFile($file['tmp_name'], $event_id, $ext);
                
                if ($result['success']) {
                    $message = "Berhasil import {$result['count']} tamu!";
                    logActivity($pdo, $_SESSION['admin_id'], 'import', "Import {$result['count']} tamu untuk event ID $event_id");
                } else {
                    $error = $result['message'];
                }
            } else {
                $error = 'Format file tidak didukung! Gunakan CSV, XLS, atau XLSX.';
            }
        } else {
            $error = 'Gagal upload file!';
        }
    }
}

// Ambil daftar acara
try {
    $stmt = $pdo->query("SELECT id, event_name, event_date FROM events ORDER BY event_date DESC");
    $events = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

/**
 * Proses file import
 */
function processImportFile($filepath, $event_id, $ext) {
    global $pdo;
    
    $imported = 0;
    $errors = [];
    
    try {
        if ($ext === 'csv') {
            // Proses CSV
            $handle = fopen($filepath, 'r');
            
            // Skip header
            fgetcsv($handle);
            
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) < 2) continue;
                
                $name = trim($row[0] ?? '');
                $email = trim($row[1] ?? '');
                $phone = trim($row[2] ?? '');
                
                if (empty($name)) continue;
                
                // Generate kode undangan
                $code = generateUniqueCode();
                
                // Insert ke database
                $stmt = $pdo->prepare("
                    INSERT INTO invitations (event_id, invitation_code, guest_name, guest_email, guest_phone) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                
                if ($stmt->execute([$event_id, $code, $name, $email, $phone])) {
                    $imported++;
                } else {
                    $errors[] = "Gagal import: $name";
                }
            }
            
            fclose($handle);
        } else {
            // Untuk XLS/XLSX, gunakan library PHPSpreadsheet
            // Ini memerlukan composer require phpoffice/phpspreadsheet
            // Untuk sementara, berikan pesan untuk konversi ke CSV
            return [
                'success' => false,
                'message' => 'Untuk file Excel, silakan konversi ke CSV terlebih dahulu.'
            ];
        }
        
        if ($imported > 0) {
            return ['success' => true, 'count' => $imported];
        } else {
            return ['success' => false, 'message' => 'Tidak ada data yang berhasil diimport.'];
        }
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Tamu - Sistem Absensi Acara</title>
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
            max-width: 800px;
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

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            color: #333;
            font-weight: 600;
            margin-bottom: 8px;
        }

        select, input[type="file"] {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
        }

        .btn {
            padding: 12px 30px;
            background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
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

        .template-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }

        .template-info h3 {
            color: #333;
            margin-bottom: 15px;
        }

        .template-info code {
            background: #e9ecef;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: monospace;
        }

        .template-info ul {
            margin: 10px 0;
            padding-left: 20px;
        }

        .template-info li {
            margin: 5px 0;
            color: #666;
        }

        .download-template {
            display: inline-block;
            margin-top: 10px;
            padding: 8px 15px;
            background: #28a745;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <a href="dashboard.php" class="back-link">← Kembali ke Dashboard</a>
            
            <h1>📥 Import Tamu dari Excel/CSV</h1>
            <p style="color: #666; margin-bottom: 20px;">
                Upload file Excel atau CSV untuk menambahkan banyak tamu sekaligus
            </p>

            <?php if ($message): ?>
                <div class="message success"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="message error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="event_id">Pilih Acara *</label>
                    <select name="event_id" id="event_id" required>
                        <option value="">-- Pilih Acara --</option>
                        <?php foreach ($events as $event): ?>
                            <option value="<?= $event['id'] ?>">
                                <?= htmlspecialchars($event['event_name']) ?> 
                                (<?= formatTanggalIndo($event['event_date']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="excel_file">Upload File (CSV, XLS, XLSX) *</label>
                    <input type="file" name="excel_file" id="excel_file" accept=".csv,.xls,.xlsx" required>
                </div>

                <button type="submit" class="btn">📥 Import Data</button>
            </form>

            <div class="template-info">
                <h3>📋 Format File Import:</h3>
                <p><strong>File harus berisi kolom-kolom berikut (sesuai urutan):</strong></p>
                <ul>
                    <li><code>Nama Tamu</code> - Wajib diisi</li>
                    <li><code>Email</code> - Opsional</li>
                    <li><code>Telepon</code> - Opsional</li>
                    <li><code>Kategori</code> - Opsional (harus sesuai dengan kategori yang sudah ada di sistem)</li>
                </ul>
                
                <p><strong>Contoh isi file CSV:</strong></p>
                <pre style="background: #e9ecef; padding: 10px; border-radius: 5px; overflow-x: auto;">
Nama,Email,Telepon,Kategori
John Doe,john@example.com,08123456789,Kelas 10A
Jane Smith,jane@example.com,08198765432,Kelas 10B
Ahmad Ibrahim,ahmad@example.com,08111222333
                </pre>

                <p style="margin-top: 15px;">
                    <strong>Tips:</strong> Untuk file Excel (.xls/.xlsx), silakan save as atau export ke format CSV terlebih dahulu.
                </p>
            </div>
        </div>
    </div>
</body>
</html>

<?php
// Sistem Pendaftaran Mandiri Simple & Reliable
require_once 'config.php';

$event_id = filter_input(INPUT_GET, 'event_id', FILTER_VALIDATE_INT);
$success = false;
$error = '';
$event = null;

// Validasi event_id
if (!$event_id) {
    die('Event tidak valid!');
}

// Get event details
$conn = getConnection();
$stmt = $conn->prepare("SELECT * FROM events WHERE id = ?");
$stmt->bind_param("i", $event_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die('Event tidak ditemukan!');
}

$event = $result->fetch_assoc();
$stmt->close();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    
    // Validasi
    if (empty($name)) {
        $error = 'Nama harus diisi!';
    } elseif (empty($email)) {
        $error = 'Email harus diisi!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid!';
    } else {
        // Cek apakah email sudah terdaftar untuk event ini
        $check_stmt = $conn->prepare("SELECT id, status, qr_code FROM registrations WHERE email = ? AND event_id = ?");
        $check_stmt->bind_param("si", $email, $event_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $existing = $check_result->fetch_assoc();
            
            if ($existing['status'] === 'pending') {
                $error = 'Email Anda sudah terdaftar dan menunggu persetujuan admin.';
            } elseif ($existing['status'] === 'approved') {
                // Redirect ke undangan
                header('Location: my_invitation.php?code=' . urlencode($existing['qr_code']));
                exit;
            } else {
                $error = 'Pendaftaran dengan email ini pernah ditolak. Hubungi admin untuk info lebih lanjut.';
            }
        } else {
            // Generate QR code yang unik
            $qr_code = 'REG-' . $event_id . '-' . strtoupper(substr(md5($email . time()), 0, 8));
            
            // Insert pendaftaran baru
            $insert_stmt = $conn->prepare("INSERT INTO registrations (event_id, name, email, phone, address, notes, status, qr_code, registered_at) VALUES (?, ?, ?, ?, ?, ?, 'pending', ?, NOW())");
            $insert_stmt->bind_param("issssss", $event_id, $name, $email, $phone, $address, $notes, $qr_code);
            
            if ($insert_stmt->execute()) {
                $success = true;
                
                // Log activity
                if (function_exists('logActivity')) {
                    global $pdo;
                    logActivity($pdo, null, 'guest_registration', "New registration: $name ($email) for event $event_id");
                }
            } else {
                $error = 'Gagal menyimpan pendaftaran. Silakan coba lagi.';
            }
            
            $insert_stmt->close();
        }
        
        $check_stmt->close();
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - <?= e($event['event_name']) ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
        }

        .card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            margin-bottom: 20px;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header h1 {
            color: #333;
            font-size: 32px;
            margin-bottom: 10px;
        }

        .header p {
            color: #666;
            font-size: 16px;
        }

        .event-info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 25px;
            border-radius: 15px;
            color: white;
            margin-bottom: 30px;
        }

        .event-info h2 {
            font-size: 24px;
            margin-bottom: 15px;
        }

        .event-info p {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
            font-size: 14px;
        }

        .event-info p:last-child {
            margin-bottom: 0;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border-left: 4px solid #10b981;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border-left: 4px solid #ef4444;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            color: #374151;
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-group label .required {
            color: #ef4444;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 15px;
            font-family: inherit;
            transition: all 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }

        .btn {
            width: 100%;
            padding: 15px 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }

        .btn:disabled {
            background: #9ca3af;
            cursor: not-allowed;
            transform: none;
        }

        .success-card {
            text-align: center;
        }

        .success-card .icon {
            font-size: 80px;
            margin-bottom: 20px;
        }

        .success-card h2 {
            color: #10b981;
            font-size: 28px;
            margin-bottom: 15px;
        }

        .success-card p {
            color: #6b7280;
            font-size: 16px;
            line-height: 1.6;
            margin-bottom: 10px;
        }

        .success-card .highlight {
            background: #fef3c7;
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
            font-weight: 600;
            color: #92400e;
        }

        .btn-secondary {
            background: #6b7280;
            margin-top: 15px;
        }

        .btn-secondary:hover {
            background: #4b5563;
            box-shadow: 0 10px 25px rgba(107, 114, 128, 0.4);
        }

        @media (max-width: 768px) {
            body {
                padding: 10px;
            }

            .card {
                padding: 25px;
            }

            .header h1 {
                font-size: 24px;
            }

            .event-info h2 {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if ($success): ?>
            <!-- Success Message -->
            <div class="card success-card">
                <div class="icon">✅</div>
                <h2>Pendaftaran Berhasil!</h2>
                <p>Terima kasih telah mendaftar untuk acara:</p>
                <p style="font-size: 20px; font-weight: 600; color: #667eea; margin: 15px 0;">
                    <?= e($event['event_name']) ?>
                </p>
                <div class="highlight">
                    ⏳ Pendaftaran Anda sedang menunggu persetujuan admin
                </div>
                <p>Anda akan menerima email konfirmasi setelah pendaftaran Anda disetujui.</p>
                <p>Email akan berisi QR code untuk check-in di acara.</p>
                <a href="events.php" class="btn btn-secondary" style="display: inline-block; text-decoration: none; width: auto; padding: 12px 30px;">
                    ⬅️ Kembali ke Daftar Acara
                </a>
            </div>
        <?php else: ?>
            <!-- Registration Form -->
            <div class="card">
                <div class="header">
                    <h1>📝 Pendaftaran Acara</h1>
                    <p>Isi formulir di bawah untuk mendaftar</p>
                </div>

                <div class="event-info">
                    <h2><?= e($event['event_name']) ?></h2>
                    <p>📅 <?= formatTanggalIndo($event['event_date']) ?></p>
                    <p>🕐 <?= date('H:i', strtotime($event['event_time'])) ?> WIB</p>
                    <p>📍 <?= e($event['event_location']) ?></p>
                    <?php if (!empty($event['category'])): ?>
                    <p>🏷️ <span style="background: linear-gradient(135deg, #e9d5ff, #ddd6fe); color: #6b21a8; padding: 6px 14px; border-radius: 12px; font-weight: 600; display: inline-block;"><?= e($event['category']) ?></span></p>
                    <?php endif; ?>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-error">❌ <?= e($error) ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <label>Nama Lengkap <span class="required">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="Masukkan nama lengkap Anda" required value="<?= isset($_POST['name']) ? e($_POST['name']) : '' ?>">
                    </div>

                    <div class="form-group">
                        <label>Email <span class="required">*</span></label>
                        <input type="email" name="email" class="form-control" placeholder="email@example.com" required value="<?= isset($_POST['email']) ? e($_POST['email']) : '' ?>">
                    </div>

                    <div class="form-group">
                        <label>No. Telepon</label>
                        <input type="tel" name="phone" class="form-control" placeholder="08xx-xxxx-xxxx" value="<?= isset($_POST['phone']) ? e($_POST['phone']) : '' ?>">
                    </div>

                    <div class="form-group">
                        <label>Alamat</label>
                        <input type="text" name="address" class="form-control" placeholder="Alamat lengkap" value="<?= isset($_POST['address']) ? e($_POST['address']) : '' ?>">
                    </div>

                    <div class="form-group">
                        <label>Catatan (Opsional)</label>
                        <textarea name="notes" class="form-control" placeholder="Pertanyaan atau catatan tambahan"><?= isset($_POST['notes']) ? e($_POST['notes']) : '' ?></textarea>
                    </div>

                    <button type="submit" class="btn">✅ Daftar Sekarang</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>

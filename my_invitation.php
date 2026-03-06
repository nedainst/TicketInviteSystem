<?php
require_once 'config.php';

// Cek apakah ada kode undangan
$invitation_code = '';
if (isset($_GET['code'])) {
    $invitation_code = $_GET['code'];
} elseif (isset($_SESSION['invitation_code'])) {
    $invitation_code = $_SESSION['invitation_code'];
}

$guest_data = null;
$error = '';

// Ambil data undangan
if (!empty($invitation_code)) {
    $conn = getConnection();
    
    $code_normalized = strtoupper(trim($invitation_code));
    $code_escaped = $conn->real_escape_string($code_normalized);
    
    $query = "SELECT i.*, e.event_name, e.event_date, e.event_time, e.event_location, e.event_description,
                     MAX(a.scan_time) as scan_time, COUNT(a.id) as has_attended
              FROM invitations i
              JOIN events e ON i.event_id = e.id
              LEFT JOIN attendance a ON i.id = a.invitation_id
              WHERE UPPER(i.invitation_code) = '$code_escaped'
              GROUP BY i.id, i.event_id, i.invitation_code, i.guest_name, i.guest_email, i.guest_phone, i.created_at,
                       e.event_name, e.event_date, e.event_time, e.event_location, e.event_description";
    
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        $guest_data = $result->fetch_assoc();
        $_SESSION['invitation_code'] = $code_normalized;
    } else {
        $error = 'Kode undangan tidak ditemukan!';
    }
    
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $guest_data ? 'Undangan - ' . e($guest_data['event_name']) : 'Undangan Saya' ?></title>
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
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
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
            margin-bottom: 20px;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header h1 {
            color: #3b82f6;
            font-size: 32px;
            margin-bottom: 10px;
        }

        .header p {
            color: #666;
            font-size: 16px;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border-left: 4px solid #93c5fd;
        }

        .search-box {
            margin-bottom: 30px;
        }

        .search-form {
            display: flex;
            gap: 10px;
        }

        .form-control {
            flex: 1;
            padding: 15px 20px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 16px;
            font-family: inherit;
            transition: all 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .btn {
            padding: 15px 30px;
            background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        .event-info {
            background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }

        .event-info h2 {
            font-size: 28px;
            margin-bottom: 20px;
        }

        .event-details {
            display: grid;
            gap: 15px;
        }

        .event-detail-item {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 16px;
        }

        .event-detail-item span:first-child {
            font-size: 20px;
        }

        .guest-info {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 30px;
        }

        .guest-info h3 {
            color: #333;
            margin-bottom: 15px;
            font-size: 20px;
        }

        .guest-detail {
            display: grid;
            grid-template-columns: 140px 1fr;
            gap: 12px;
            margin-bottom: 12px;
        }

        .guest-detail strong {
            color: #666;
        }

        .guest-detail span {
            color: #333;
        }

        .qr-section {
            text-align: center;
            padding: 30px;
            background: #f8f9fa;
            border-radius: 12px;
            margin-bottom: 30px;
        }

        .qr-section h3 {
            color: #333;
            margin-bottom: 20px;
            font-size: 20px;
        }

        .qr-code-container {
            display: flex;
            justify-content: center;
            margin: 20px 0;
            padding: 20px;
            background: white;
            border-radius: 10px;
            display: inline-block;
        }

        .invitation-code {
            font-size: 24px;
            font-weight: bold;
            color: #3b82f6;
            letter-spacing: 2px;
            margin-top: 15px;
        }

        .status-badge {
            display: inline-block;
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: 600;
            font-size: 16px;
            margin-top: 20px;
        }

        .status-badge.attended {
            background: #d1fae5;
            color: #065f46;
        }

        .status-badge.not-attended {
            background: #fef3c7;
            color: #92400e;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 30px;
        }

        .btn-secondary {
            background: #6b7280;
        }

        .btn-success {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
        }

        .description-box {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
        }

        .description-box h4 {
            color: #333;
            margin-bottom: 10px;
        }

        .description-box p {
            color: #666;
            line-height: 1.6;
        }

        @media (max-width: 768px) {
            body {
                padding: 10px;
            }

            .card {
                padding: 20px;
            }

            .header h1 {
                font-size: 24px;
            }

            .event-info {
                padding: 20px;
            }

            .event-info h2 {
                font-size: 22px;
            }

            .guest-detail {
                grid-template-columns: 1fr;
                gap: 5px;
            }

            .action-buttons {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                text-align: center;
            }
        }

        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            body {
                background: white !important;
                padding: 0;
                margin: 0;
            }

            .container {
                max-width: 100%;
                margin: 0;
            }

            .action-buttons,
            .search-box,
            .header p {
                display: none !important;
            }

            .card {
                box-shadow: none;
                border: 2px solid #3b82f6;
                padding: 40px;
                page-break-inside: avoid;
            }

            .header {
                text-align: center;
                margin-bottom: 30px;
                padding-bottom: 20px;
                border-bottom: 3px solid #3b82f6;
            }

            .header h1 {
                color: #3b82f6 !important;
                font-size: 36px;
                margin-bottom: 10px;
            }

            .event-info {
                background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%) !important;
                color: white !important;
                padding: 30px;
                border-radius: 10px;
                margin-bottom: 30px;
                page-break-inside: avoid;
            }

            .event-info h2 {
                color: white !important;
                font-size: 28px;
                margin-bottom: 20px;
                text-align: center;
            }

            .event-details {
                background: rgba(255, 255, 255, 0.15);
                padding: 20px;
                border-radius: 8px;
            }

            .event-detail-item {
                color: white !important;
                font-size: 16px;
                margin-bottom: 12px;
            }

            .description-box {
                background: rgba(255, 255, 255, 0.95) !important;
                padding: 20px;
                border-radius: 8px;
                margin-top: 20px;
                color: #333 !important;
            }

            .guest-info {
                background: #f8f9fa !important;
                padding: 30px;
                border-radius: 10px;
                margin-bottom: 30px;
                border: 2px solid #e2e8f0;
                page-break-inside: avoid;
            }

            .guest-info h3 {
                color: #333 !important;
                font-size: 22px;
                margin-bottom: 20px;
                text-align: center;
                text-transform: uppercase;
            }

            .guest-detail {
                display: grid;
                grid-template-columns: 180px 1fr;
                gap: 15px;
                margin-bottom: 15px;
                padding: 10px;
                background: white;
                border-radius: 5px;
            }

            .guest-detail strong {
                color: #3b82f6 !important;
                font-size: 16px;
            }

            .guest-detail span {
                color: #333 !important;
                font-size: 16px;
                font-weight: 600;
            }

            .qr-section {
                text-align: center;
                padding: 40px;
                background: #f8f9fa !important;
                border-radius: 10px;
                border: 3px dashed #3b82f6;
                page-break-inside: avoid;
            }

            .qr-section h3 {
                color: #3b82f6 !important;
                font-size: 24px;
                margin-bottom: 20px;
                text-transform: uppercase;
                font-weight: bold;
            }

            .qr-section p {
                color: #333 !important;
                font-size: 16px;
                font-weight: 600;
                margin-bottom: 20px;
            }

            .qr-code-container {
                padding: 20px;
                background: white !important;
                border: 3px solid #3b82f6;
                border-radius: 10px;
                display: inline-block;
                box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            }

            .invitation-code {
                font-size: 32px !important;
                color: #3b82f6 !important;
                letter-spacing: 4px;
                margin-top: 20px;
                font-weight: bold;
                padding: 15px;
                background: white;
                border-radius: 8px;
                border: 2px solid #3b82f6;
            }

            .status-badge {
                display: inline-block;
                padding: 15px 30px;
                border-radius: 25px;
                font-weight: bold;
                font-size: 18px;
                margin-top: 25px;
                border: 2px solid;
            }

            .status-badge.attended {
                background: #d1fae5 !important;
                color: #065f46 !important;
                border-color: #3b82f6;
            }

            .status-badge.not-attended {
                background: #fef3c7 !important;
                color: #92400e !important;
                border-color: #60a5fa;
            }

            /* Print footer */
            .card::after {
                content: "Tunjukkan QR Code ini saat check-in acara. Simpan undangan ini sebagai bukti.";
                display: block;
                text-align: center;
                margin-top: 40px;
                padding-top: 20px;
                border-top: 2px dashed #ccc;
                color: #666;
                font-size: 14px;
                font-style: italic;
            }

            /* Page break control */
            .event-info, .guest-info, .qr-section {
                page-break-after: avoid;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if (!$guest_data): ?>
            <!-- Search Form -->
            <div class="card">
                <div class="header">
                    <h1>🎫 E-Invitation</h1>
                    <p>Masukkan kode undangan Anda</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-error">❌ <?= e($error) ?></div>
                <?php endif; ?>

                <div class="search-box">
                    <form method="GET" action="" class="search-form">
                        <input 
                            type="text" 
                            name="code" 
                            class="form-control" 
                            placeholder="Masukkan kode undangan..."
                            value="<?= e($invitation_code) ?>"
                            required
                            autofocus>
                        <button type="submit" class="btn">🔍 Cari</button>
                    </form>
                </div>

                <div style="text-align: center; color: #666; margin-top: 20px;">
                    <p>Kode undangan dapat ditemukan di email atau pesan yang Anda terima</p>
                </div>
            </div>
        <?php else: ?>
            <!-- Invitation Details -->
            <div class="card">
                <div class="header">
                    <h1>🎫 Undangan Digital</h1>
                    <p>Simpan halaman ini sebagai bukti undangan</p>
                </div>

                <!-- Event Info -->
                <div class="event-info">
                    <h2>📋 <?= e($guest_data['event_name']) ?></h2>
                    <div class="event-details">
                        <div class="event-detail-item">
                            <span>📅</span>
                            <strong><?= formatTanggalIndo($guest_data['event_date']) ?></strong>
                        </div>
                        <div class="event-detail-item">
                            <span>🕐</span>
                            <strong><?= date('H:i', strtotime($guest_data['event_time'])) ?> WIB</strong>
                        </div>
                        <div class="event-detail-item">
                            <span>📍</span>
                            <strong><?= e($guest_data['event_location']) ?></strong>
                        </div>
                    </div>

                    <?php if (!empty($guest_data['event_description'])): ?>
                        <div class="description-box">
                            <h4>Deskripsi Acara:</h4>
                            <p><?= nl2br(e($guest_data['event_description'])) ?></p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Guest Info -->
                <div class="guest-info">
                    <h3>👤 Informasi Tamu</h3>
                    <div class="guest-detail">
                        <strong>Nama:</strong>
                        <span><?= e($guest_data['guest_name']) ?></span>
                    </div>
                    <?php if (!empty($guest_data['guest_email'])): ?>
                        <div class="guest-detail">
                            <strong>Email:</strong>
                            <span><?= e($guest_data['guest_email']) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($guest_data['guest_phone'])): ?>
                        <div class="guest-detail">
                            <strong>Telepon:</strong>
                            <span><?= e($guest_data['guest_phone']) ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- QR Code Section -->
                <div class="qr-section">
                    <h3>🎟️ QR Code Undangan</h3>
                    <p style="color: #666; margin-bottom: 15px;">Tunjukkan QR code ini saat check-in</p>
                    
                    <div style="display: flex; justify-content: center;">
                        <div class="qr-code-container" id="qrcode"></div>
                    </div>
                    
                    <div class="invitation-code"><?= e($guest_data['invitation_code']) ?></div>

                    <?php if ($guest_data['has_attended']): ?>
                        <div class="status-badge attended">
                            ✅ Sudah Check-in<br>
                            <small style="font-weight: normal;"><?= date('d M Y, H:i', strtotime($guest_data['scan_time'])) ?></small>
                        </div>
                    <?php else: ?>
                        <div class="status-badge not-attended">
                            ⏳ Belum Check-in
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Action Buttons -->
                <div class="action-buttons">
                    <button onclick="window.print()" class="btn">
                        🖨️ Cetak Undangan
                    </button>
                    <a href="share_invitation.php?code=<?= e($guest_data['invitation_code']) ?>" class="btn btn-success">
                        📤 Share Undangan
                    </a>
                    <a href="?code=" class="btn btn-secondary">
                        🔍 Cari Undangan Lain
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <script>
        <?php if ($guest_data): ?>
        // Generate QR Code
        new QRCode(document.getElementById('qrcode'), {
            text: '<?= e($guest_data['invitation_code']) ?>',
            width: 256,
            height: 256,
            colorDark: '#000000',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.H
        });
        <?php endif; ?>
    </script>
</body>
</html>

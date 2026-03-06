<?php
require_once 'config.php';

// Cek apakah ada kode undangan
if (!isset($_GET['code'])) {
    header('Location: admin.php');
    exit;
}

$code = $_GET['code'];
$conn = getConnection();

// Ambil data undangan (case-insensitive search)
$code_normalized = strtoupper(trim($code));
$code_escaped = $conn->real_escape_string($code_normalized);
$query = "SELECT i.*, e.event_name, e.event_date, e.event_time, e.event_location, e.event_description
          FROM invitations i
          JOIN events e ON i.event_id = e.id
          WHERE UPPER(i.invitation_code) = '$code_escaped'";

$result = $conn->query($query);

if ($result->num_rows == 0) {
    die("Undangan tidak ditemukan!");
}

$invitation = $result->fetch_assoc();

// Cek status kehadiran
$attendance_check = $conn->query("SELECT * FROM attendance WHERE invitation_id = {$invitation['id']}");
$has_attended = $attendance_check->num_rows > 0;
if ($has_attended) {
    $attendance_data = $attendance_check->fetch_assoc();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Undangan - <?php echo e($invitation['event_name']); ?></title>
    <style>
        /* ========== GLOBAL RESET ========== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
        }

        html, body {
            width: 100%;
            height: 100%;
        }

        /* ========== CSS VARIABLES ========== */
        :root {
            --primary: #0ea5e9;
            --primary-dark: #0284c7;
            --primary-light: #e0f2fe;
            --success: #3b82f6;
            --warning: #60a5fa;
            --danger: #93c5fd;
            --text-dark: #1e293b;
            --text-main: #334155;
            --text-light: #64748b;
            --bg-light: #f8fafc;
            --bg-white: #ffffff;
            --border-radius: 12px;
            --transition: all 0.3s ease;
        }

        /* ========== BODY & BASE STYLES ========== */
        body {
            font-family: 'Segoe UI', 'Roboto', 'Oxygen', sans-serif;
            background: linear-gradient(135deg, var(--primary) 0%, #3b82f6 100%);
            min-height: 100vh;
            padding: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-main);
            line-height: 1.6;
        }

        /* ========== CONTAINER ========== */
        .invitation-container {
            width: 100%;
            max-width: 640px;
            margin: 0 auto;
        }

        /* ========== CARD STYLING ========== */
        .invitation-card {
            background: var(--bg-white);
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
            overflow: hidden;
            animation: slideInUp 0.5s ease;
            border-top: 6px solid var(--primary);
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* ========== HEADER SECTION ========== */
        .invitation-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 32px 24px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .invitation-header::before {
            content: '🎉';
            font-size: 3.5rem;
            display: block;
            margin-bottom: 12px;
            animation: bounce 2s infinite;
            position: relative;
            z-index: 1;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0) scale(1); }
            50% { transform: translateY(-12px) scale(1.05); }
        }

        .invitation-header h1 {
            font-size: clamp(1.6rem, 5vw, 2.2rem);
            margin-bottom: 8px;
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        .invitation-header p {
            font-size: 1.05rem;
            opacity: 0.95;
            font-weight: 500;
        }

        /* ========== BODY SECTION ========== */
        .invitation-body {
            padding: 28px 20px;
        }

        /* ========== GUEST NAME ========== */
        .guest-name {
            text-align: center;
            margin-bottom: 28px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--primary-light);
        }

        .guest-name-label {
            color: var(--text-light);
            font-size: 0.95rem;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }

        .guest-name-value {
            color: var(--primary);
            font-size: clamp(1.8rem, 6vw, 2.4rem);
            font-weight: 700;
            line-height: 1.2;
        }

        /* ========== STATUS BADGE ========== */
        .attendance-status {
            padding: 16px 20px;
            border-radius: var(--border-radius);
            text-align: center;
            font-weight: 600;
            margin-bottom: 24px;
            animation: slideDown 0.4s ease;
            border-left: 5px solid transparent;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-15px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .attendance-status.attended {
            background: rgba(34, 197, 94, 0.12);
            color: #15803d;
            border-left-color: var(--success);
        }

        .attendance-status.pending {
            background: rgba(245, 158, 11, 0.12);
            color: #92400e;
            border-left-color: var(--warning);
        }

        .attendance-status-icon {
            font-size: 1.3rem;
            margin-right: 8px;
        }

        .attendance-status-text {
            display: block;
            font-size: 1rem;
        }

        .attendance-status-subtext {
            display: block;
            font-size: 0.85rem;
            opacity: 0.8;
            margin-top: 4px;
        }

        /* ========== EVENT DETAILS ========== */
        .event-details {
            background: var(--primary-light);
            border-radius: var(--border-radius);
            padding: 20px;
            margin-bottom: 24px;
            border-left: 5px solid var(--primary);
        }

        .detail-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 18px;
            padding-bottom: 18px;
            border-bottom: 1px solid rgba(14, 165, 233, 0.2);
            gap: 14px;
        }

        .detail-item:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }

        .detail-icon {
            font-size: 1.6rem;
            flex-shrink: 0;
            line-height: 1.4;
        }

        .detail-content h3 {
            color: var(--primary-dark);
            font-size: 0.8rem;
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            font-weight: 700;
        }

        .detail-content p {
            color: var(--text-dark);
            font-size: 1.05rem;
            font-weight: 600;
            line-height: 1.4;
            word-break: break-word;
        }

        /* ========== QR CODE SECTION ========== */
        .qr-container {
            background: linear-gradient(135deg, var(--primary-light) 0%, rgba(14, 165, 233, 0.08) 100%);
            border-radius: var(--border-radius);
            padding: 24px;
            text-align: center;
            margin-bottom: 24px;
            border: 2px solid var(--primary);
            position: relative;
        }

        .qr-container h3 {
            color: var(--primary);
            margin-bottom: 18px;
            font-size: 1.2rem;
            font-weight: 600;
        }

        #qrcode {
            display: inline-block;
            padding: 16px;
            background: var(--bg-white);
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(14, 165, 233, 0.2);
        }

        #qrcode img {
            display: block;
            max-width: 100%;
            height: auto;
        }

        .qr-code-text {
            margin-top: 18px;
            padding: 14px;
            background: var(--bg-white);
            border-radius: 10px;
            border: 2px dashed var(--primary);
        }

        .qr-code-text p {
            color: var(--text-light);
            font-size: 0.85rem;
            margin-bottom: 6px;
        }

        .qr-code-text code {
            display: block;
            color: var(--primary);
            font-size: 1.1rem;
            font-weight: 700;
            letter-spacing: 1.5px;
            word-break: break-all;
            font-family: 'Courier New', monospace;
        }

        /* ========== INSTRUCTIONS ========== */
        .instructions {
            background: linear-gradient(135deg, rgba(14, 165, 233, 0.08) 0%, rgba(14, 165, 233, 0.04) 100%);
            padding: 20px;
            border-radius: var(--border-radius);
            border-left: 5px solid var(--primary);
            margin-bottom: 20px;
        }

        .instructions h4 {
            color: var(--primary-dark);
            margin-bottom: 14px;
            font-size: 1.05rem;
            font-weight: 700;
        }

        .instructions ol {
            margin-left: 18px;
            color: var(--text-dark);
        }

        .instructions li {
            margin-bottom: 10px;
            line-height: 1.6;
            font-size: 0.95rem;
        }

        .dashboard-link-box {
            margin-top: 16px;
            padding: 14px;
            background: rgba(59, 130, 246, 0.08);
            border-radius: 8px;
            border-left: 4px solid #3b82f6;
        }

        .dashboard-link-box strong {
            color: #1e40af;
            font-weight: 700;
        }

        .dashboard-link-box a {
            color: #1e40af;
            text-decoration: underline;
            font-weight: 700;
            transition: var(--transition);
        }

        .dashboard-link-box a:active {
            opacity: 0.7;
        }

        .dashboard-link-box p {
            color: #1e40af;
            margin-top: 8px;
            font-size: 0.95rem;
            line-height: 1.5;
        }

        /* ========== FOOTER ========== */
        .footer {
            text-align: center;
            padding: 16px 20px;
            color: var(--text-light);
            font-size: 0.85rem;
            border-top: 1px solid var(--primary-light);
            line-height: 1.5;
        }

        /* ========== PRINT STYLES ========== */
        @media print {
            body {
                background: white;
                padding: 0;
            }

            .invitation-card {
                box-shadow: none;
                border-top: none;
                max-width: 100%;
            }

            .instructions {
                display: none;
            }

            .footer {
                border-top: 1px solid #e2e8f0;
            }
        }

        /* ========== RESPONSIVE: TABLET (768px) ========== */
        @media (max-width: 768px) {
            body {
                padding: 14px;
            }

            .invitation-card {
                border-radius: 14px;
            }

            .invitation-header {
                padding: 28px 20px;
            }

            .invitation-header::before {
                font-size: 3rem;
                margin-bottom: 10px;
            }

            .invitation-header h1 {
                font-size: 1.8rem;
            }

            .invitation-header p {
                font-size: 1rem;
            }

            .invitation-body {
                padding: 24px 18px;
            }

            .guest-name {
                margin-bottom: 24px;
                padding-bottom: 16px;
            }

            .guest-name-value {
                font-size: 2.2rem;
            }

            .event-details {
                padding: 18px;
            }

            .detail-item {
                margin-bottom: 16px;
                padding-bottom: 16px;
                gap: 12px;
            }

            .detail-icon {
                font-size: 1.4rem;
            }

            .qr-container {
                padding: 20px;
            }

            #qrcode {
                padding: 14px;
            }

            .instructions {
                padding: 18px;
            }

            .instructions ol {
                margin-left: 16px;
            }
        }

        /* ========== RESPONSIVE: MOBILE (480px) ========== */
        @media (max-width: 480px) {
            :root {
                --border-radius: 10px;
            }

            body {
                padding: 12px;
                align-items: flex-start;
                justify-content: flex-start;
                padding-top: 20px;
            }

            .invitation-card {
                border-radius: 12px;
                border-top: 5px solid var(--primary);
            }

            .invitation-header {
                padding: 24px 16px;
            }

            .invitation-header::before {
                font-size: 2.5rem;
                margin-bottom: 8px;
            }

            .invitation-header h1 {
                font-size: 1.5rem;
                margin-bottom: 6px;
            }

            .invitation-header p {
                font-size: 0.95rem;
            }

            .invitation-body {
                padding: 20px 16px;
            }

            .guest-name {
                margin-bottom: 20px;
                padding-bottom: 14px;
            }

            .guest-name-label {
                font-size: 0.85rem;
                letter-spacing: 0.8px;
            }

            .guest-name-value {
                font-size: 1.8rem;
            }

            .attendance-status {
                padding: 14px 16px;
                font-size: 0.95rem;
                margin-bottom: 20px;
            }

            .attendance-status-icon {
                font-size: 1.1rem;
                margin-right: 6px;
            }

            .attendance-status-text {
                font-size: 0.95rem;
            }

            .event-details {
                padding: 16px;
                margin-bottom: 20px;
            }

            .detail-item {
                margin-bottom: 14px;
                padding-bottom: 14px;
                gap: 10px;
            }

            .detail-icon {
                font-size: 1.3rem;
                min-width: 24px;
            }

            .detail-content h3 {
                font-size: 0.75rem;
                letter-spacing: 0.5px;
            }

            .detail-content p {
                font-size: 0.95rem;
            }

            .qr-container {
                padding: 18px;
                margin-bottom: 20px;
            }

            .qr-container h3 {
                font-size: 1.05rem;
                margin-bottom: 14px;
            }

            #qrcode {
                padding: 12px;
            }

            .qr-code-text {
                margin-top: 14px;
                padding: 12px;
            }

            .qr-code-text p {
                font-size: 0.8rem;
                margin-bottom: 4px;
            }

            .qr-code-text code {
                font-size: 0.95rem;
                letter-spacing: 1px;
            }

            .instructions {
                padding: 16px;
                margin-bottom: 16px;
            }

            .instructions h4 {
                font-size: 0.95rem;
                margin-bottom: 10px;
            }

            .instructions ol {
                margin-left: 14px;
            }

            .instructions li {
                margin-bottom: 8px;
                font-size: 0.9rem;
            }

            .dashboard-link-box {
                margin-top: 12px;
                padding: 12px;
            }

            .dashboard-link-box p {
                font-size: 0.9rem;
            }

            .footer {
                padding: 14px 16px;
                font-size: 0.8rem;
            }
        }

        /* ========== SMALL MOBILE (<480px) ========== */
        @media (max-width: 360px) {
            .invitation-header h1 {
                font-size: 1.3rem;
            }

            .guest-name-value {
                font-size: 1.5rem;
            }

            .detail-content p {
                font-size: 0.9rem;
            }

            .qr-code-text code {
                font-size: 0.85rem;
                letter-spacing: 0.8px;
            }
        }

        /* ========== ACCESSIBILITY ========== */
        @media (prefers-reduced-motion: reduce) {
            * {
                animation: none !important;
                transition: none !important;
            }
        }

        /* ========== FOCUS STATES ========== */
        a:focus, button:focus {
            outline: 2px solid var(--primary);
            outline-offset: 2px;
        }
    </style>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
</head>
<body>
    <div class="invitation-container">
        <div class="invitation-card">
            <div class="invitation-header">
                <h1>Undangan Resmi</h1>
                <p>Anda Diundang Untuk Hadir</p>
            </div>

            <div class="invitation-body">
                <div class="guest-name">
                    <p class="guest-name-label">Kepada Yth.</p>
                    <h2 class="guest-name-value"><?php echo e($invitation['guest_name']); ?></h2>
                </div>

                <?php if ($has_attended): ?>
                    <div class="attendance-status attended">
                        <span class="attendance-status-icon">✅</span>
                        <span class="attendance-status-text">Anda telah melakukan check-in</span>
                        <small class="attendance-status-subtext">Pada: <?php echo date('d/m/Y H:i:s', strtotime($attendance_data['scan_time'])); ?></small>
                    </div>
                <?php else: ?>
                    <div class="attendance-status pending">
                        <span class="attendance-status-icon">⏳</span>
                        <span class="attendance-status-text">Silakan scan QR code di bawah saat tiba di lokasi acara</span>
                    </div>
                <?php endif; ?>

                <div class="event-details">
                    <div class="detail-item">
                        <div class="detail-icon">📋</div>
                        <div class="detail-content">
                            <h3>Nama Acara</h3>
                            <p><?php echo e($invitation['event_name']); ?></p>
                        </div>
                    </div>

                    <div class="detail-item">
                        <div class="detail-icon">📅</div>
                        <div class="detail-content">
                            <h3>Tanggal</h3>
                            <p><?php echo formatTanggalIndo($invitation['event_date']); ?></p>
                        </div>
                    </div>

                    <div class="detail-item">
                        <div class="detail-icon">🕐</div>
                        <div class="detail-content">
                            <h3>Waktu</h3>
                            <p><?php echo date('H:i', strtotime($invitation['event_time'])); ?> WIB</p>
                        </div>
                    </div>

                    <div class="detail-item">
                        <div class="detail-icon">📍</div>
                        <div class="detail-content">
                            <h3>Lokasi</h3>
                            <p><?php echo e($invitation['event_location']); ?></p>
                        </div>
                    </div>

                    <?php if ($invitation['event_description']): ?>
                        <div class="detail-item">
                            <div class="detail-icon">📝</div>
                            <div class="detail-content">
                                <h3>Deskripsi</h3>
                                <p><?php echo e($invitation['event_description']); ?></p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="qr-container">
                    <h3>🎫 QR Code Undangan Anda</h3>
                    <div id="qrcode"></div>
                    <div class="qr-code-text">
                        <p>Kode Undangan:</p>
                        <code><?php echo e($invitation['invitation_code']); ?></code>
                    </div>
                </div>

                <div class="instructions">
                    <h4>📌 Petunjuk Check-in:</h4>
                    <ol>
                        <li>Simpan undangan ini di smartphone Anda</li>
                        <li>Datang ke lokasi acara sesuai waktu yang tertera</li>
                        <li>Tunjukkan QR code ini kepada petugas di meja registrasi</li>
                        <li>Petugas akan melakukan scan untuk validasi kehadiran Anda</li>
                        <li>Setelah scan berhasil, Anda dapat memasuki area acara</li>
                    </ol>

                    <div class="dashboard-link-box">
                        <strong>💡 Atau gunakan Dashboard:</strong>
                        <p>
                            Akses <a href="guest_dashboard.php?code=<?php echo urlencode($invitation['invitation_code']); ?>">Dashboard Tamu</a>
                            untuk melihat detail acara dan melakukan check-in online.
                        </p>
                    </div>
                </div>
            </div>

            <div class="footer">
                Undangan ini bersifat personal dan tidak dapat dialihkan<br>
                Harap tunjukkan undangan asli saat check-in
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Generate QR Code
            const qrcode = new QRCode(document.getElementById("qrcode"), {
                text: "<?php echo $invitation['invitation_code']; ?>",
                width: 240,
                height: 240,
                colorDark: "#0284c7",
                colorLight: "#ffffff",
                correctLevel: QRCode.CorrectLevel.H
            });
        });
    </script>
</body>
</html>
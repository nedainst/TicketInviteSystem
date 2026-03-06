<?php
require_once 'config.php';

// Cek apakah ada kode undangan
$invitation_code = '';
if (isset($_GET['code'])) {
    $invitation_code = $_GET['code'];
}

$guest_data = null;
$error = '';

// Ambil data undangan - support invitations dan registrations
if (!empty($invitation_code)) {
    $conn = getConnection();
    
    $code_normalized = strtoupper(trim($invitation_code));
    $code_escaped = $conn->real_escape_string($code_normalized);
    
    // Try invitations first
    $query = "SELECT i.invitation_code, i.guest_name, i.guest_email, i.guest_phone,
                     e.event_name, e.event_date, e.event_time, e.event_location, e.event_description,
                     'invitation' as source
              FROM invitations i
              JOIN events e ON i.event_id = e.id
              WHERE UPPER(i.invitation_code) = '$code_escaped'";
    
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        $guest_data = $result->fetch_assoc();
    } else {
        // Try registrations (approved)
        $query = "SELECT r.qr_code as invitation_code, r.name as guest_name, r.email as guest_email, r.phone as guest_phone,
                         e.event_name, e.event_date, e.event_time, e.event_location, e.event_description,
                         'registration' as source
                  FROM registrations r
                  JOIN events e ON r.event_id = e.id
                  WHERE UPPER(r.qr_code) = '$code_escaped' AND r.status = 'approved'";
        
        $result = $conn->query($query);
        
        if ($result && $result->num_rows > 0) {
            $guest_data = $result->fetch_assoc();
        } else {
            $error = 'Kode undangan tidak ditemukan!';
        }
    }
    
    $conn->close();
}

// Generate links untuk sharing
if ($guest_data) {
    // UPDATE: Gunakan guest_dashboard.php yang baru
    $invitation_link = getBaseUrl() . "guest_dashboard.php?code=" . urlencode($guest_data['invitation_code']);
    
    // WhatsApp message
    $wa_message = "🎫 *Undangan Digital*\n\n";
    $wa_message .= "Halo *" . $guest_data['guest_name'] . "*,\n\n";
    $wa_message .= "Anda diundang untuk menghadiri:\n\n";
    $wa_message .= "📋 *" . $guest_data['event_name'] . "*\n";
    $wa_message .= "📅 " . formatTanggalIndo($guest_data['event_date']) . "\n";
    $wa_message .= "🕐 " . date('H:i', strtotime($guest_data['event_time'])) . " WIB\n";
    $wa_message .= "📍 " . $guest_data['event_location'] . "\n\n";
    $wa_message .= "Lihat detail undangan:\n" . $invitation_link;
    
    $whatsapp_link = "https://wa.me/?text=" . urlencode($wa_message);
    
    // UPDATE: Gunakan QR Server API langsung
    $qr_image_url = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($guest_data['invitation_code']);
    
    // Email (Plain Text) - Format yang lebih rapi
    $email_subject = "Undangan: " . $guest_data['event_name'];
    $email_body = "═══════════════════════════════════════\n";
    $email_body .= "         🎫 UNDANGAN DIGITAL\n";
    $email_body .= "═══════════════════════════════════════\n\n";
    $email_body .= "Kepada Yth.\n";
    $email_body .= $guest_data['guest_name'] . "\n\n";
    $email_body .= "Anda diundang untuk menghadiri:\n\n";
    $email_body .= "┌─────────────────────────────────────┐\n";
    $email_body .= "│  📋 ACARA:\n";
    $email_body .= "│  " . $guest_data['event_name'] . "\n";
    $email_body .= "│\n";
    $email_body .= "│  📅 TANGGAL:\n";
    $email_body .= "│  " . formatTanggalIndo($guest_data['event_date']) . "\n";
    $email_body .= "│\n";
    $email_body .= "│  🕐 WAKTU:\n";
    $email_body .= "│  " . date('H:i', strtotime($guest_data['event_time'])) . " WIB\n";
    $email_body .= "│\n";
    $email_body .= "│  📍 LOKASI:\n";
    $email_body .= "│  " . $guest_data['event_location'] . "\n";
    $email_body .= "│\n";
    $email_body .= "│  🎫 KODE UNDANGAN:\n";
    $email_body .= "│  " . $guest_data['invitation_code'] . "\n";
    $email_body .= "└─────────────────────────────────────┘\n\n";
    $email_body .= "🔗 DETAIL LENGKAP:\n";
    $email_body .= $invitation_link . "\n\n";
    $email_body .= "📷 QR CODE:\n";
    $email_body .= $qr_image_url . "\n\n";
    $email_body .= "───────────────────────────────────────\n";
    $email_body .= "💡 Buka link di atas untuk melihat undangan\n";
    $email_body .= "   dan QR code check-in.\n\n";
    $email_body .= "Terima kasih!\n";
    $email_body .= "═══════════════════════════════════════";
    
    $mailto_link = "mailto:?subject=" . urlencode($email_subject) . "&body=" . urlencode($email_body);
    
    // Gmail dengan format plain text yang lebih rapi
    $gmail_body = "═══════════════════════════════════════\n";
    $gmail_body .= "         🎫 UNDANGAN DIGITAL\n";
    $gmail_body .= "═══════════════════════════════════════\n\n";
    $gmail_body .= "Kepada Yth.\n";
    $gmail_body .= $guest_data['guest_name'] . "\n\n";
    $gmail_body .= "Anda diundang untuk menghadiri:\n\n";
    $gmail_body .= "┌─────────────────────────────────────┐\n";
    $gmail_body .= "│  📋 ACARA:\n";
    $gmail_body .= "│  " . $guest_data['event_name'] . "\n";
    $gmail_body .= "│\n";
    $gmail_body .= "│  📅 TANGGAL:\n";
    $gmail_body .= "│  " . formatTanggalIndo($guest_data['event_date']) . "\n";
    $gmail_body .= "│\n";
    $gmail_body .= "│  🕐 WAKTU:\n";
    $gmail_body .= "│  " . date('H:i', strtotime($guest_data['event_time'])) . " WIB\n";
    $gmail_body .= "│\n";
    $gmail_body .= "│  📍 LOKASI:\n";
    $gmail_body .= "│  " . $guest_data['event_location'] . "\n";
    $gmail_body .= "│\n";
    $gmail_body .= "│  🎫 KODE UNDANGAN:\n";
    $gmail_body .= "│  " . $guest_data['invitation_code'] . "\n";
    $gmail_body .= "└─────────────────────────────────────┘\n\n";
    $gmail_body .= "🔗 DETAIL LENGKAP:\n";
    $gmail_body .= $invitation_link . "\n\n";
    $gmail_body .= "📷 QR CODE CHECK-IN:\n";
    $gmail_body .= $qr_image_url . "\n\n";
    $gmail_body .= "───────────────────────────────────────\n";
    $gmail_body .= "💡 PETUNJUK:\n";
    $gmail_body .= "• Buka link detail di atas untuk melihat undangan\n";
    $gmail_body .= "• Simpan atau screenshot QR code\n";
    $gmail_body .= "• Tunjukkan QR code saat check-in di lokasi\n\n";
    $gmail_body .= "Kami tunggu kehadiran Anda!\n";
    $gmail_body .= "═══════════════════════════════════════";
    
    $gmail_link = "https://mail.google.com/mail/?view=cm&fs=1&to=&su=" . urlencode($email_subject) . "&body=" . urlencode($gmail_body);
    
    // Social media
    $fb_link = "https://www.facebook.com/sharer/sharer.php?u=" . urlencode($invitation_link);
    $twitter_link = "https://twitter.com/intent/tweet?url=" . urlencode($invitation_link) . "&text=" . urlencode("Undangan: " . $guest_data['event_name']);
    $telegram_link = "https://t.me/share/url?url=" . urlencode($invitation_link) . "&text=" . urlencode("Undangan: " . $guest_data['event_name']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= $guest_data ? 'Share Undangan - ' . e($guest_data['event_name']) : 'Share Undangan' ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
        }

        body {
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .loading-screen {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            opacity: 1;
            transition: opacity 0.5s ease-out;
        }
        
        .loading-screen.hidden {
            opacity: 0;
            pointer-events: none;
        }
        
        .spinner {
            width: 50px;
            height: 50px;
            border: 4px solid rgba(255,255,255,0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .loading-text {
            color: white;
            margin-top: 20px;
            font-size: 14px;
            font-weight: 500;
        }

        .container {
            max-width: 700px;
            margin: 0 auto;
            opacity: 0;
            animation: fadeInUp 0.6s ease-out 0.3s forwards;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .card {
            background: white;
            border-radius: 20px;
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

        .event-preview {
            background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
            color: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 30px;
        }

        .event-preview h2 {
            font-size: 24px;
            margin-bottom: 15px;
        }

        .event-detail {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
            font-size: 15px;
        }

        .share-section {
            margin-bottom: 30px;
        }

        .share-section h3 {
            color: #333;
            font-size: 20px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .share-buttons {
            display: grid;
            gap: 12px;
        }

        .share-btn {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 20px;
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            text-decoration: none;
            color: #333;
            font-weight: 600;
            transition: all 0.3s;
            cursor: pointer;
        }

        .share-btn:hover {
            transform: translateX(5px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .share-btn .icon {
            font-size: 28px;
            width: 45px;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            flex-shrink: 0;
        }

        .share-btn .label {
            flex: 1;
        }

        .share-btn .label small {
            display: block;
            font-weight: normal;
            color: #666;
            font-size: 13px;
            margin-top: 3px;
        }

        .share-btn.whatsapp .icon {
            background: #25D366;
            color: white;
        }

        .share-btn.whatsapp:hover {
            border-color: #25D366;
        }

        .share-btn.email .icon {
            background: #EA4335;
            color: white;
        }

        .share-btn.email:hover {
            border-color: #EA4335;
        }

        .share-btn.gmail .icon {
            background: #D44638;
            color: white;
        }

        .share-btn.gmail:hover {
            border-color: #D44638;
        }

        .share-btn.email-pdf .icon {
            background: #7c3aed;
            color: white;
        }

        .share-btn.email-pdf:hover {
            border-color: #7c3aed;
        }

        .share-btn.facebook .icon {
            background: #1877F2;
            color: white;
        }

        .share-btn.facebook:hover {
            border-color: #1877F2;
        }

        .share-btn.twitter .icon {
            background: #1DA1F2;
            color: white;
        }

        .share-btn.twitter:hover {
            border-color: #1DA1F2;
        }

        .share-btn.telegram .icon {
            background: #0088cc;
            color: white;
        }

        .share-btn.telegram:hover {
            border-color: #0088cc;
        }

        .share-btn.copy .icon {
            background: #6b7280;
            color: white;
        }

        .share-btn.copy:hover {
            border-color: #6b7280;
        }

        .qr-preview-box {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            padding: 25px;
            border-radius: 12px;
            text-align: center;
            margin-bottom: 25px;
            border: 2px solid #bae6fd;
        }

        .qr-preview-box h3 {
            color: #0284c7;
            font-size: 18px;
            margin-bottom: 15px;
        }

        .qr-preview-box img {
            max-width: 280px;
            width: 100%;
            height: auto;
            border-radius: 8px;
            background: white;
            padding: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .qr-preview-box p {
            color: #64748b;
            font-size: 14px;
            margin-top: 12px;
        }

        .link-box {
            margin-top: 20px;
        }

        .link-box label {
            display: block;
            color: #333;
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .link-input-group {
            display: flex;
            gap: 10px;
        }

        .link-input {
            flex: 1;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            font-family: monospace;
            background: #f8f9fa;
        }

        .btn-copy {
            padding: 12px 20px;
            background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-copy:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        .btn-back {
            display: block;
            text-align: center;
            padding: 12px 20px;
            background: #6b7280;
            color: white;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            margin-top: 20px;
        }

        .btn-back:hover {
            background: #4b5563;
        }

        .copy-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #3b82f6;
            color: white;
            padding: 15px 25px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            transform: translateX(400px);
            transition: transform 0.3s;
            z-index: 1000;
        }

        .copy-notification.show {
            transform: translateX(0);
        }

        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 2000;
        }

        .modal-overlay.active {
            display: flex;
        }

        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
        }

        .modal-header {
            margin-bottom: 20px;
        }

        .modal-header h3 {
            color: #3b82f6;
            font-size: 22px;
            margin-bottom: 8px;
        }

        .modal-header p {
            color: #666;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            color: #333;
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
        }

        .form-group input:focus {
            outline: none;
            border-color: #3b82f6;
        }

        .modal-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .btn-modal {
            flex: 1;
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }

        .btn-modal-primary {
            background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
            color: white;
        }

        .btn-modal-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        .btn-modal-secondary {
            background: #e2e8f0;
            color: #333;
        }

        .btn-modal-secondary:hover {
            background: #cbd5e1;
        }

        .loading {
            display: none;
            text-align: center;
            color: #3b82f6;
            margin-top: 10px;
        }

        .loading.show {
            display: block;
        }

        @media (max-width: 768px) {
            body {
                padding: 10px;
            }

            .card {
                padding: 20px;
                border-radius: 16px;
            }

            .header h1 {
                font-size: 24px;
            }

            .share-btn {
                padding: 12px 15px;
            }

            .share-btn .icon {
                font-size: 24px;
                width: 40px;
                height: 40px;
            }

            .link-input-group {
                flex-direction: column;
            }

            .btn-copy {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <!-- Loading Screen -->
    <div class="loading-screen" id="loadingScreen">
        <div class="spinner"></div>
        <div class="loading-text">Memuat halaman share...</div>
    </div>

    <div class="container">
        <?php if (!$guest_data): ?>
            <div class="card">
                <div class="header">
                    <h1>📤 Share Undangan</h1>
                    <p>Kode undangan tidak ditemukan</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-error">❌ <?= e($error) ?></div>
                <?php endif; ?>

                <a href="index.php" class="btn-back">⬅️ Kembali ke Beranda</a>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="header">
                    <h1>📤 Share Undangan</h1>
                    <p>Bagikan undangan Anda dengan mudah</p>
                </div>

                <!-- Event Preview -->
                <div class="event-preview">
                    <h2>📋 <?= e($guest_data['event_name']) ?></h2>
                    <div class="event-detail">
                        <span>👤</span>
                        <strong><?= e($guest_data['guest_name']) ?></strong>
                    </div>
                    <div class="event-detail">
                        <span>📅</span>
                        <span><?= formatTanggalIndo($guest_data['event_date']) ?></span>
                    </div>
                    <div class="event-detail">
                        <span>🕐</span>
                        <span><?= date('H:i', strtotime($guest_data['event_time'])) ?> WIB</span>
                    </div>
                    <div class="event-detail">
                        <span>📍</span>
                        <span><?= e($guest_data['event_location']) ?></span>
                    </div>
                </div>

                <!-- Share Buttons -->
                <div class="share-section">
                    <h3>📱 Bagikan Via</h3>
                    <div class="share-buttons">
                        <a href="<?= $whatsapp_link ?>" target="_blank" class="share-btn whatsapp">
                            <div class="icon">💬</div>
                            <div class="label">
                                WhatsApp
                                <small>Bagikan via WhatsApp</small>
                            </div>
                        </a>

                        <a href="<?= $mailto_link ?>" class="share-btn email">
                            <div class="icon">📧</div>
                            <div class="label">
                                Email
                                <small>Kirim via email default</small>
                            </div>
                        </a>

                        <a href="<?= $gmail_link ?>" target="_blank" class="share-btn gmail">
                            <div class="icon">📬</div>
                            <div class="label">
                                Gmail
                                <small>Kirim via Gmail</small>
                            </div>
                        </a>

                        <button onclick="openEmailModal()" class="share-btn email-pdf">
                            <div class="icon">📤</div>
                            <div class="label">
                                Kirim via Gmail
                                <small>Print PDF & kirim email</small>
                            </div>
                        </button>

                        <a href="<?= $fb_link ?>" target="_blank" class="share-btn facebook">
                            <div class="icon">📘</div>
                            <div class="label">
                                Facebook
                                <small>Bagikan ke Facebook</small>
                            </div>
                        </a>

                        <a href="<?= $twitter_link ?>" target="_blank" class="share-btn twitter">
                            <div class="icon">🐦</div>
                            <div class="label">
                                Twitter
                                <small>Tweet undangan ini</small>
                            </div>
                        </a>

                        <a href="<?= $telegram_link ?>" target="_blank" class="share-btn telegram">
                            <div class="icon">✈️</div>
                            <div class="label">
                                Telegram
                                <small>Bagikan via Telegram</small>
                            </div>
                        </a>

                        <button onclick="copyLink()" class="share-btn copy">
                            <div class="icon">🔗</div>
                            <div class="label">
                                Copy Link
                                <small>Salin link undangan</small>
                            </div>
                        </button>
                    </div>
                </div>

                <!-- QR Code Preview -->
                <div class="qr-preview-box">
                    <h3>📷 QR Code Undangan</h3>
                    <img src="<?= $qr_image_url ?>" alt="QR Code <?= e($guest_data['invitation_code']) ?>" loading="lazy">
                    <p>💡 QR Code ini akan disertakan dalam email Gmail</p>
                </div>

                <!-- Link Box -->
                <div class="link-box">
                    <label>🔗 Link Undangan:</label>
                    <div class="link-input-group">
                        <input type="text" id="invitationLink" class="link-input" value="<?= e($invitation_link) ?>" readonly>
                        <button onclick="copyLink()" class="btn-copy">📋 Copy</button>
                    </div>
                </div>

                <!-- UPDATE: Link kembali ke guest_dashboard.php -->
                <a href="guest_dashboard.php?code=<?= e($guest_data['invitation_code']) ?>" class="btn-back">⬅️ Kembali ke Undangan</a>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Footer -->
    <div style="text-align: center; padding: 20px; color: white; font-size: 13px; opacity: 0.9;">
        <p>Powered by <a href="index.php" style="color: white; text-decoration: none; font-weight: 600;">E-Invitation System</a></p>
        <p style="margin-top: 5px; font-size: 12px;">© <?= date('Y') ?> All rights reserved</p>
    </div>

    <!-- Copy Notification -->
    <div id="copyNotification" class="copy-notification">
        ✅ Link berhasil disalin!
    </div>

    <!-- Email Modal -->
    <div id="emailModal" class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h3>📧 Kirim Undangan via Gmail</h3>
                <p>PDF akan dibuka untuk di-print, lalu Gmail compose akan terbuka</p>
            </div>
            <form id="emailForm" onsubmit="sendEmail(event)">
                <div class="form-group">
                    <label>Email Penerima *</label>
                    <input type="email" id="recipientEmail" required placeholder="contoh@email.com">
                </div>
                <div class="form-group">
                    <label>Nama Penerima (Opsional)</label>
                    <input type="text" id="recipientName" placeholder="Nama penerima">
                </div>
                <div class="loading" id="emailLoading">
                    ⏳ Mengirim email...
                </div>
                <div class="modal-buttons">
                    <button type="button" onclick="closeEmailModal()" class="btn-modal btn-modal-secondary">❌ Batal</button>
                    <button type="submit" class="btn-modal btn-modal-primary">🚀 Kirim Email</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Hide loading screen when page is loaded
        window.addEventListener('load', function() {
            setTimeout(function() {
                document.getElementById('loadingScreen').classList.add('hidden');
            }, 500);
        });

        function copyLink() {
            const linkInput = document.getElementById('invitationLink');
            linkInput.select();
            linkInput.setSelectionRange(0, 99999); // For mobile
            
            navigator.clipboard.writeText(linkInput.value).then(() => {
                showNotification();
            }).catch(err => {
                // Fallback for older browsers
                document.execCommand('copy');
                showNotification();
            });
        }

        function showNotification() {
            const notification = document.getElementById('copyNotification');
            notification.classList.add('show');
            
            setTimeout(() => {
                notification.classList.remove('show');
            }, 3000);
        }

        // Allow copying by clicking the input
        document.getElementById('invitationLink')?.addEventListener('click', function() {
            this.select();
        });

        // Email Modal Functions
        function openEmailModal() {
            document.getElementById('emailModal').classList.add('active');
            document.getElementById('recipientEmail').focus();
        }

        function closeEmailModal() {
            document.getElementById('emailModal').classList.remove('active');
            document.getElementById('emailForm').reset();
        }

        // Close modal when clicking overlay
        document.getElementById('emailModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeEmailModal();
            }
        });

        // Send Email Function
        async function sendEmail(event) {
            event.preventDefault();
            
            const email = document.getElementById('recipientEmail').value;
            const name = document.getElementById('recipientName').value;
            const code = '<?= e($guest_data['invitation_code'] ?? '') ?>';
            
            // Show loading
            document.getElementById('emailLoading').classList.add('show');
            
            try {
                const formData = new FormData();
                formData.append('code', code);
                formData.append('email', email);
                formData.append('name', name);
                
                const response = await fetch('send_invitation_email.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                // Hide loading
                document.getElementById('emailLoading').classList.remove('show');
                
                if (result.success) {
                    closeEmailModal();
                    
                    // Download PDF jika ada
                    if (result.data && result.data.pdf_url && result.data.download_pdf) {
                        // Buka PDF di tab baru untuk di-print/download
                        const pdfWindow = window.open(result.data.pdf_url, '_blank');
                        
                        // Tunggu sebentar lalu buka Gmail
                        setTimeout(() => {
                            if (result.data.gmail_url) {
                                window.open(result.data.gmail_url, '_blank');
                                
                                // Tampilkan instruksi
                                alert('✅ Gmail compose dibuka!\n\n📋 Instruksi:\n1. Tab pertama: PDF undangan (tekan Ctrl+P → Save as PDF)\n2. Tab kedua: Gmail compose\n3. Attach PDF yang sudah di-save\n4. Kirim email');
                            }
                        }, 1000);
                    } else if (result.data && result.data.gmail_url) {
                        // Jika tidak perlu download, langsung buka Gmail
                        window.open(result.data.gmail_url, '_blank');
                        alert('✅ ' + result.message);
                    } else {
                        alert('✅ ' + result.message);
                    }
                } else {
                    alert('❌ ' + result.message);
                }
            } catch (error) {
                document.getElementById('emailLoading').classList.remove('show');
                alert('❌ Gagal mengirim email: ' + error.message);
            }
        }
        
        // Prevent zoom on double tap (iOS)
        let lastTouchEnd = 0;
        document.addEventListener('touchend', function(event) {
            const now = (new Date()).getTime();
            if (now - lastTouchEnd <= 300) {
                event.preventDefault();
            }
            lastTouchEnd = now;
        }, false);
    </script>
</body>
</html>


<?php
/**
 * Generate Ticket PDF
 * Menggunakan TCPDF untuk generate PDF ticket
 */

require_once 'config.php';

// Cek parameter
if (!isset($_GET['code'])) {
    die('Missing invitation code');
}

$invitation_code = $_GET['code'];

// Ambil data ticket
$conn = getConnection();
$code_normalized = strtoupper(trim($invitation_code));
$code_escaped = $conn->real_escape_string($code_normalized);

$query = "SELECT i.*, e.event_name, e.event_date, e.event_time, e.event_location, e.event_description,
          a.scan_time
          FROM invitations i
          JOIN events e ON i.event_id = e.id
          LEFT JOIN attendance a ON i.id = a.invitation_id
          WHERE UPPER(i.invitation_code) = '$code_escaped'";

$result = $conn->query($query);

if (!$result || $result->num_rows === 0) {
    die('Invitation not found');
}

$data = $result->fetch_assoc();
$conn->close();

// Generate QR Code URL
$qr_image_url = BASE_URL . "generate_qr_image.php?code=" . urlencode($data['invitation_code']);

// Download QR code image dan convert ke base64 untuk embed
$qr_image_data = @file_get_contents($qr_image_url);
if ($qr_image_data !== false) {
    $qr_base64 = 'data:image/png;base64,' . base64_encode($qr_image_data);
} else {
    // Fallback: gunakan QR Server API langsung
    $qr_base64 = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($data['invitation_code']);
}

// Check if TCPDF is available, otherwise use simple HTML to PDF
if (!class_exists('TCPDF')) {
    // Fallback: Generate simple HTML that can be printed to PDF
    generateHTMLPDF($data, $qr_base64);
} else {
    // Use TCPDF for better PDF generation
    generateTCPDF($data, $qr_base64);
}

function generateHTMLPDF($data, $qr_image_url) {
    // Set headers for PDF download
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: inline; filename="Ticket_' . $data['invitation_code'] . '.html"');
    
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Ticket - <?= e($data['guest_name']) ?></title>
        <style>
            @page {
                size: A4;
                margin: 15mm;
            }
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            body {
                font-family: 'Arial', sans-serif;
                line-height: 1.6;
                color: #333;
                background: white;
            }
            .container {
                max-width: 800px;
                margin: 0 auto;
                padding: 20px;
            }
            .header {
                text-align: center;
                padding: 30px 20px;
                background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
                color: white;
                border-radius: 10px;
                margin-bottom: 30px;
            }
            .header h1 {
                font-size: 32px;
                margin-bottom: 10px;
            }
            .header p {
                font-size: 18px;
            }
            .section {
                background: #f8f9fa;
                padding: 20px;
                border-radius: 10px;
                margin-bottom: 20px;
                border-left: 4px solid #3b82f6;
            }
            .section h2 {
                color: #3b82f6;
                font-size: 20px;
                margin-bottom: 15px;
            }
            .detail-row {
                display: flex;
                padding: 10px 0;
                border-bottom: 1px solid #e0e0e0;
            }
            .detail-row:last-child {
                border-bottom: none;
            }
            .detail-label {
                font-weight: bold;
                width: 150px;
                color: #555;
            }
            .detail-value {
                flex: 1;
                color: #333;
            }
            .qr-section {
                text-align: center;
                padding: 30px;
                background: #f0f9ff;
                border-radius: 10px;
                margin-bottom: 20px;
            }
            .qr-section img {
                max-width: 250px;
                border: 3px solid #3b82f6;
                border-radius: 10px;
                padding: 10px;
                background: white;
            }
            .qr-code {
                font-family: 'Courier New', monospace;
                font-size: 18px;
                font-weight: bold;
                color: #3b82f6;
                margin-top: 15px;
                padding: 10px;
                background: white;
                border-radius: 5px;
                display: inline-block;
            }
            .status-badge {
                display: inline-block;
                padding: 8px 16px;
                border-radius: 20px;
                font-size: 14px;
                font-weight: bold;
            }
            .status-attended {
                background: #d1fae5;
                color: #065f46;
            }
            .status-not-attended {
                background: #fef3c7;
                color: #92400e;
            }
            .footer {
                text-align: center;
                padding: 20px;
                color: #666;
                font-size: 12px;
                border-top: 2px solid #e0e0e0;
                margin-top: 30px;
            }
            .instructions {
                background: #fffbeb;
                border-left: 4px solid #60a5fa;
                padding: 15px 20px;
                border-radius: 5px;
                margin-top: 20px;
            }
            .instructions h3 {
                color: #60a5fa;
                margin-bottom: 10px;
            }
            .instructions ol {
                margin-left: 20px;
            }
            .instructions li {
                margin-bottom: 5px;
            }
        </style>
    </head>
    <body>
        <div class="container">
                <div class="header">
                <h1>🎫 E-Ticket</h1>
                <p>Ticket Digital</p>
            </div>

            <div class="section">
                <h2>📋 Informasi Acara</h2>
                <div class="detail-row">
                    <div class="detail-label">Nama Acara:</div>
                    <div class="detail-value"><strong><?= e($data['event_name']) ?></strong></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Tanggal:</div>
                    <div class="detail-value"><?= formatTanggalIndo($data['event_date']) ?></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Waktu:</div>
                    <div class="detail-value"><?= date('H:i', strtotime($data['event_time'])) ?> WIB</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Lokasi:</div>
                    <div class="detail-value"><?= e($data['event_location']) ?></div>
                </div>
                <?php if (!empty($data['event_description'])): ?>
                <div class="detail-row">
                    <div class="detail-label">Deskripsi:</div>
                    <div class="detail-value"><?= nl2br(e($data['event_description'])) ?></div>
                </div>
                <?php endif; ?>
            </div>

            <div class="section">
                <h2>👤 Informasi Tamu</h2>
                <div class="detail-row">
                    <div class="detail-label">Nama Tamu:</div>
                    <div class="detail-value"><strong><?= e($data['guest_name']) ?></strong></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Email:</div>
                    <div class="detail-value"><?= e($data['guest_email']) ?></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">No. HP:</div>
                    <div class="detail-value"><?= e($data['guest_phone']) ?></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Kode Ticket:</div>
                    <div class="detail-value"><code><?= e($data['invitation_code']) ?></code></div>
                </div>
            </div>

            <div class="qr-section">
                <h2 style="color: #3b82f6; margin-bottom: 20px;">📷 QR Code Check-in</h2>
                <img src="<?= $qr_image_url ?>" alt="QR Code">
                <div class="qr-code"><?= e($data['invitation_code']) ?></div>
                <p style="margin-top: 15px; color: #666;">Scan QR Code ini saat check-in acara</p>
            </div>

            <div class="section">
                <h2>📊 Status Kehadiran</h2>
                <div class="detail-row">
                    <div class="detail-label">Status:</div>
                    <div class="detail-value">
                        <?php if (!empty($data['scan_time'])): ?>
                            <span class="status-badge status-attended">✅ Sudah Check-in</span>
                        <?php else: ?>
                            <span class="status-badge status-not-attended">⏳ Belum Check-in</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if (!empty($data['scan_time'])): ?>
                <div class="detail-row">
                    <div class="detail-label">Waktu Check-in:</div>
                    <div class="detail-value"><?= date('d/m/Y H:i:s', strtotime($data['scan_time'])) ?></div>
                </div>
                <?php endif; ?>
            </div>

            <div class="instructions">
                <h3>📌 Petunjuk Check-in:</h3>
                <ol>
                    <li>Simpan atau print ticket ini</li>
                    <li>Datang ke lokasi acara sesuai waktu yang tertera</li>
                    <li>Tunjukkan QR code kepada petugas di meja registrasi</li>
                    <li>Petugas akan melakukan scan untuk validasi kehadiran</li>
                    <li>Setelah scan berhasil, Anda dapat memasuki area acara</li>
                </ol>
            </div>

            <div class="footer">
                <p>Ticket ini bersifat personal dan tidak dapat dialihkan.</p>
                <p>Harap tunjukkan ticket asli saat check-in.</p>
                <p style="margin-top: 10px;">Generated: <?= date('d/m/Y H:i') ?> WIB</p>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

function generateTCPDF($data, $qr_image_url) {
    // Implementation with TCPDF if available
    // For now, fallback to HTML
    generateHTMLPDF($data, $qr_image_url);
}
?>
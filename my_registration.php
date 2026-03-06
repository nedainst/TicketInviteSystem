<?php
/**
 * Halaman Ticket Peserta - My Registration
 * Menampilkan ticket untuk peserta yang sudah approved
 */

require_once 'config.php';

$qr_code = $_GET['code'] ?? '';
$registration = null;
$error = '';

if (empty($qr_code)) {
    $error = 'Kode ticket tidak valid.';
} else {
    // Get registration by QR code
    $stmt = $conn->prepare("SELECT r.*, e.event_name as event_name, e.event_date as event_date, 
                            e.event_time as event_time, e.event_location as event_location, 
                            e.event_description as event_description
                            FROM registrations r
                            JOIN events e ON r.event_id = e.id
                            WHERE r.qr_code = ?");
    $stmt->bind_param("s", $qr_code);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $registration = $result->fetch_assoc();
        
        // Redirect ke registration_status.php jika bukan approved
        if ($registration['status'] !== 'approved') {
            header('Location: registration_status.php?code=' . urlencode($qr_code));
            exit();
        }
    } else {
        $error = 'Ticket tidak ditemukan.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket Acara</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" integrity="sha512-CNgIRecGo7nphbeZ04Sc13ka07paqdeTu0WR1IM4kNcpmBAUSHSQX0FslNhTDadL4O5SAGapGt4FodqL8My0mA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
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
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            animation: slideUp 0.5s ease-out;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .card-header {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            padding: 40px 30px;
            text-align: center;
            color: white;
        }
        
        .card-header h1 {
            font-size: clamp(24px, 5vw, 32px);
            margin-bottom: 10px;
        }
        
        .card-header .icon {
            font-size: 64px;
            margin-bottom: 20px;
        }
        
        .card-body {
            padding: 40px 30px;
        }
        
        .info-section {
            margin-bottom: 30px;
        }
        
        .info-row {
            display: flex;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #f3f4f6;
        }
        
        .info-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .info-icon {
            font-size: 32px;
            width: 50px;
            flex-shrink: 0;
        }
        
        .info-content {
            flex: 1;
        }
        
        .info-label {
            font-size: 12px;
            color: #6b7280;
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .info-value {
            font-size: 16px;
            color: #1f2937;
            font-weight: 600;
        }
        
        .qr-section {
            text-align: center;
            padding: 30px;
            background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
            border-radius: 15px;
            margin: 30px 0;
        }
        
        .qr-section h3 {
            color: #374151;
            margin-bottom: 20px;
        }
        
        #qrcode {
            display: inline-block;
            padding: 20px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .qr-code-text {
            margin-top: 15px;
            font-family: 'Courier New', monospace;
            font-size: 14px;
            color: #6b7280;
            font-weight: bold;
        }
        
        .actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 30px;
        }
        
        .btn {
            padding: 15px 20px;
            border: none;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: all 0.3s;
            display: inline-block;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(59, 130, 246, 0.5);
        }
        
        .btn-secondary {
            background: white;
            color: #3b82f6;
            border: 2px solid #3b82f6;
        }
        
        .btn-secondary:hover {
            background: #f0f9ff;
        }
        
        .btn-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }
        
        .alert {
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            margin: 20px 0;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 2px solid #ef4444;
        }
        
        .alert-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }
        
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .back-link a {
            color: white;
            text-decoration: none;
            font-weight: 600;
            padding: 10px 20px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            display: inline-block;
            transition: all 0.3s;
        }
        
        .back-link a:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        
        .note {
            background: #fef3c7;
            padding: 20px;
            border-radius: 12px;
            border-left: 4px solid #f59e0b;
            margin-top: 30px;
        }
        
        .note-title {
            color: #92400e;
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .note-text {
            color: #78350f;
            font-size: 14px;
            line-height: 1.6;
        }
        
        @media (max-width: 640px) {
            body {
                padding: 10px;
            }
            
            .card-body {
                padding: 25px 20px;
            }
            
            .actions {
                grid-template-columns: 1fr;
            }
        }
        
        /* Share Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal.show {
            display: flex;
        }
        
        .modal-content {
            background: white;
            border-radius: 15px;
            padding: 30px;
            max-width: 400px;
            width: 90%;
        }
        
        .share-options {
            display: grid;
            gap: 10px;
            margin-top: 20px;
        }
        
        .share-btn {
            padding: 15px;
            border-radius: 10px;
            text-align: left;
            display: flex;
            align-items: center;
            gap: 15px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .share-btn:hover {
            transform: translateX(5px);
        }
        
        .share-whatsapp {
            background: #25D366;
            color: white;
        }
        
        .share-email {
            background: #EA4335;
            color: white;
        }
        
        .share-copy {
            background: #6b7280;
            color: white;
        }
        
        .share-icon {
            font-size: 24px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <?php if ($error): ?>
                <div class="card-header">
                    <div class="icon">❌</div>
                    <h1>Error</h1>
                </div>
                <div class="card-body">
                    <div class="alert alert-error">
                        <div class="alert-icon">⚠️</div>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    </div>
                </div>
            <?php else: ?>
                <div class="card-header">
                    <div class="icon">🎉</div>
                    <h1>Ticket Acara</h1>
                    <p style="opacity: 0.95; margin-top: 10px;">Anda diundang untuk hadir</p>
                </div>
                
                <div class="card-body">
                    <div class="info-section">
                        <div class="info-row">
                            <div class="info-icon">👤</div>
                            <div class="info-content">
                                <div class="info-label">Nama Peserta</div>
                                <div class="info-value"><?php echo htmlspecialchars($registration['name']); ?></div>
                            </div>
                        </div>
                        
                        <div class="info-row">
                            <div class="info-icon">🎪</div>
                            <div class="info-content">
                                <div class="info-label">Nama Acara</div>
                                <div class="info-value"><?php echo htmlspecialchars($registration['event_name']); ?></div>
                            </div>
                        </div>
                        
                        <div class="info-row">
                            <div class="info-icon">📅</div>
                            <div class="info-content">
                                <div class="info-label">Tanggal</div>
                                <div class="info-value">
                                    <?php echo date('l, d F Y', strtotime($registration['event_date'])); ?>
                                </div>
                            </div>
                        </div>
                        
                        <?php if (!empty($registration['event_time'])): ?>
                        <div class="info-row">
                            <div class="info-icon">🕐</div>
                            <div class="info-content">
                                <div class="info-label">Waktu</div>
                                <div class="info-value"><?php echo date('H:i', strtotime($registration['event_time'])); ?> WIB</div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="info-row">
                            <div class="info-icon">📍</div>
                            <div class="info-content">
                                <div class="info-label">Lokasi</div>
                                <div class="info-value"><?php echo htmlspecialchars($registration['event_location']); ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="qr-section">
                        <h3>Kode QR Check-In</h3>
                        <div id="qrcode"></div>
                        <div class="qr-code-text"><?php echo htmlspecialchars($qr_code); ?></div>
                    </div>
                    
                    <div class="note">
                        <div class="note-title">📌 Penting!</div>
                        <div class="note-text">
                            • Tunjukkan kode QR ini saat check-in di lokasi acara<br>
                            • Simpan halaman ini atau ambil screenshot untuk referensi<br>
                            • Datang tepat waktu untuk pengalaman terbaik
                        </div>
                    </div>
                    
                    <div class="actions">
                        <button class="btn btn-primary" onclick="showShareModal()">
                            📤 Bagikan
                        </button>
                        <button class="btn btn-success" onclick="downloadQR()">
                            💾 Simpan QR
                        </button>
                        <button class="btn btn-secondary" onclick="window.print()">
                            🖨️ Cetak
                        </button>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="back-link">
            <a href="index.php">← Kembali ke Beranda</a>
        </div>
    </div>
    
    <!-- Share Modal -->
    <div id="shareModal" class="modal">
        <div class="modal-content">
            <h2 style="margin-bottom: 20px; color: #1e40af;">Bagikan Ticket</h2>
            <div class="share-options">
                <button class="share-btn share-whatsapp" onclick="shareWhatsApp()">
                    <span class="share-icon">📱</span>
                    <div>
                        <strong>WhatsApp</strong><br>
                        <small>Bagikan via WhatsApp</small>
                    </div>
                </button>
                
                <button class="share-btn share-email" onclick="shareEmail()">
                    <span class="share-icon">📧</span>
                    <div>
                        <strong>Email</strong><br>
                        <small>Bagikan via Email</small>
                    </div>
                </button>
                
                <button class="share-btn share-copy" onclick="copyLink()">
                    <span class="share-icon">🔗</span>
                    <div>
                        <strong>Copy Link</strong><br>
                        <small>Salin link ticket</small>
                    </div>
                </button>
            </div>
            <button class="btn btn-secondary" style="width: 100%; margin-top: 20px;" onclick="closeShareModal()">
                Tutup
            </button>
        </div>
    </div>
    
    <script>
        // Generate QR Code
        <?php if ($registration): ?>
        document.addEventListener('DOMContentLoaded', function() {
            try {
                const qrContainer = document.getElementById("qrcode");
                if (qrContainer && typeof QRCode !== 'undefined') {
                    // Clear any existing content
                    qrContainer.innerHTML = '';
                    
                    const qrCode = new QRCode(qrContainer, {
                        text: "<?php echo $qr_code; ?>",
                        width: 200,
                        height: 200,
                        colorDark: "#1e40af",
                        colorLight: "#ffffff",
                        correctLevel: QRCode.CorrectLevel.H
                    });
                } else {
                    console.error('QRCode library not loaded or container not found');
                    qrContainer.innerHTML = '<p style="color: red;">Error loading QR code</p>';
                }
            } catch (error) {
                console.error('Error generating QR code:', error);
            }
        });
        
        function showShareModal() {
            document.getElementById('shareModal').classList.add('show');
        }
        
        function closeShareModal() {
            document.getElementById('shareModal').classList.remove('show');
        }
        
        function shareWhatsApp() {
            const url = window.location.href;
            const text = "Saya diundang ke acara <?php echo addslashes($registration['event_name']); ?>! Lihat ticket saya:";
            window.open(`https://wa.me/?text=${encodeURIComponent(text + ' ' + url)}`, '_blank');
        }
        
        function shareEmail() {
            const url = window.location.href;
            const subject = "Ticket Acara: <?php echo addslashes($registration['event_name']); ?>";
            const body = `Saya diundang ke acara ini. Lihat ticket saya di: ${url}`;
            window.location.href = `mailto:?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(body)}`;
        }
        
        function copyLink() {
            const url = window.location.href;
            navigator.clipboard.writeText(url).then(() => {
                alert('✅ Link berhasil disalin!');
                closeShareModal();
            });
        }
        
        function downloadQR() {
            const canvas = document.querySelector('#qrcode canvas');
            if (canvas) {
                const url = canvas.toDataURL('image/png');
                const link = document.createElement('a');
                link.download = 'invitation-qr-<?php echo $qr_code; ?>.png';
                link.href = url;
                link.click();
            }
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('show');
            }
        }
        <?php endif; ?>
    </script>
</body>
</html>

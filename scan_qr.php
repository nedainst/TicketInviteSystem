<?php
session_start();
require_once 'config.php';

// Check authentication
checkAdminLogin();

// Get admin info
$admin_name = $_SESSION['admin_name'] ?? 'Admin';

// Generate CSRF token - with fallback
$csrf_token = '';
if (class_exists('Security')) {
    $csrf_token = Security::generateCSRFToken();
} else {
    $csrf_token = bin2hex(random_bytes(32));
}

// Log activity - with fallback
if (class_exists('Logger')) {
    Logger::activity('Accessed QR Scanner');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Scan QR Code - E-Invite</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🎫</text></svg>">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
        }

        :root {
            --gradient-start: #3b82f6;
            --gradient-end: #60a5fa;
            --primary: #3b82f6;
            --text-dark: #1e293b;
            --text-gray: #64748b;
            --bg-light: #f8fafc;
            --border: #e2e8f0;
        }

        body {
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, var(--gradient-start) 0%, var(--gradient-end) 100%);
            min-height: 100vh;
            padding: 15px;
            line-height: 1.6;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            opacity: 0;
            animation: fadeInUp 0.8s cubic-bezier(0.4, 0, 0.2, 1) 0.1s forwards;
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

        .header {
            background: white;
            padding: 24px;
            border-radius: 24px;
            box-shadow: 0 4px 24px rgba(59, 130, 246, 0.12), 0 2px 8px rgba(0,0,0,0.04);
            margin-bottom: 20px;
            position: relative;
            overflow: hidden;
        }

        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: linear-gradient(90deg, var(--gradient-start), var(--gradient-end));
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
        }

        .header h1 {
            color: var(--text-dark);
            font-size: 28px;
            font-weight: 800;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
            color: var(--text-gray);
            font-weight: 600;
            font-size: 14px;
        }

        .card {
            background: white;
            border-radius: 24px;
            padding: 28px 24px;
            box-shadow: 0 4px 24px rgba(59, 130, 246, 0.12), 0 2px 8px rgba(0,0,0,0.04);
            margin-bottom: 20px;
        }

        .tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 24px;
            border-bottom: 2px solid var(--border);
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .tabs::-webkit-scrollbar {
            height: 4px;
        }

        .tabs::-webkit-scrollbar-thumb {
            background: var(--primary);
            border-radius: 2px;
        }

        .tab-btn {
            padding: 14px 24px;
            background: none;
            border: none;
            border-bottom: 3px solid transparent;
            color: var(--text-gray);
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            margin-bottom: -2px;
            white-space: nowrap;
            letter-spacing: -0.2px;
        }

        .tab-btn:hover {
            color: #3b82f6;
        }

        .tab-btn.active {
            color: #3b82f6;
            border-bottom-color: #3b82f6;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .scanner-container {
            position: relative;
            width: 100%;
            max-width: 550px;
            margin: 0 auto 20px;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 8px 32px rgba(59, 130, 246, 0.15);
        }

        #video {
            width: 100%;
            border-radius: 20px;
            display: none;
            background: #000;
        }

        #video.active {
            display: block;
        }

        .scanner-overlay {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 280px;
            height: 280px;
            border: 4px dashed rgba(59, 130, 246, 0.8);
            border-radius: 20px;
            pointer-events: none;
            box-shadow: 0 0 0 9999px rgba(0,0,0,0.6);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% {
                opacity: 1;
                transform: translate(-50%, -50%) scale(1);
            }
            50% {
                opacity: 0.8;
                transform: translate(-50%, -50%) scale(1.02);
            }
        }

        .scanner-overlay::before,
        .scanner-overlay::after {
            content: '';
            position: absolute;
            width: 30px;
            height: 30px;
            border: 4px solid #3b82f6;
        }

        .scanner-overlay::before {
            top: -4px;
            left: -4px;
            border-right: none;
            border-bottom: none;
        }

        .scanner-overlay::after {
            bottom: -4px;
            right: -4px;
            border-left: none;
            border-top: none;
        }

        .btn {
            width: 100%;
            padding: 16px 32px;
            background: linear-gradient(135deg, var(--gradient-start) 0%, var(--gradient-end) 100%);
            color: white;
            border: none;
            border-radius: 16px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            margin-top: 15px;
            box-shadow: 0 4px 16px rgba(59, 130, 246, 0.3);
            letter-spacing: -0.3px;
            font-family: 'Poppins', sans-serif;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(59, 130, 246, 0.4);
        }

        .btn:active {
            transform: translateY(0);
        }

        .btn:disabled {
            background: linear-gradient(135deg, #94a3b8 0%, #cbd5e1 100%);
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            color: var(--text-dark);
            font-weight: 700;
            margin-bottom: 10px;
            font-size: 15px;
            letter-spacing: -0.2px;
        }

        .form-group input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid var(--border);
            border-radius: 14px;
            font-size: 15px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-family: 'Poppins', sans-serif;
            background: var(--bg-light);
        }

        .form-group input:focus {
            outline: none;
            border-color: var(--primary);
            background: white;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .result-card {
            display: none;
            padding: 28px;
            border-radius: 20px;
            margin-top: 24px;
            animation: slideIn 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .result-card.show {
            display: block;
        }

        .result-success {
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            border-left: 6px solid var(--primary);
            box-shadow: 0 4px 16px rgba(59, 130, 246, 0.15);
        }

        .result-error {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            border-left: 6px solid #ef4444;
            box-shadow: 0 4px 16px rgba(239, 68, 68, 0.15);
        }

        .result-warning {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border-left: 6px solid #f59e0b;
            box-shadow: 0 4px 16px rgba(245, 158, 11, 0.15);
        }

        .result-icon {
            font-size: 48px;
            text-align: center;
            margin-bottom: 15px;
        }

        .result-title {
            font-size: 24px;
            font-weight: 700;
            text-align: center;
            margin-bottom: 10px;
            color: #333;
        }

        .result-info {
            text-align: center;
            margin-top: 15px;
        }

        .result-info div {
            padding: 8px 0;
            border-bottom: 1px solid rgba(0,0,0,0.1);
        }

        .result-info div:last-child {
            border-bottom: none;
        }

        .result-info strong {
            color: #333;
        }

        .status-message {
            text-align: center;
            padding: 16px;
            margin-top: 16px;
            border-radius: 14px;
            font-size: 14px;
            font-weight: 600;
            letter-spacing: -0.2px;
        }

        .btn-back {
            display: inline-block;
            padding: 12px 24px;
            background: white;
            color: var(--primary);
            text-decoration: none;
            border-radius: 14px;
            font-weight: 700;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            margin-top: 10px;
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.15);
            font-size: 14px;
            letter-spacing: -0.2px;
        }

        .btn-back:hover {
            background: var(--bg-light);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.2);
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-top: 20px;
        }

        .stat-card {
            background: white;
            padding: 24px 20px;
            border-radius: 20px;
            text-align: center;
            border-left: 5px solid var(--primary);
            box-shadow: 0 4px 16px rgba(59, 130, 246, 0.1);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.05), rgba(96, 165, 250, 0.1));
            border-radius: 50%;
            transform: translate(30%, -30%);
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 24px rgba(59, 130, 246, 0.2);
        }

        .stat-number {
            font-size: 36px;
            font-weight: 800;
            color: var(--primary);
            margin-bottom: 8px;
            line-height: 1;
            position: relative;
            z-index: 1;
        }

        .stat-label {
            color: var(--text-gray);
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        @media (max-width: 768px) {
            body {
                padding: 10px;
            }

            .header {
                padding: 20px 16px;
                border-radius: 20px;
            }

            .header h1 {
                font-size: 22px;
                width: 100%;
            }

            .header-content {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }

            .user-info {
                width: 100%;
                justify-content: space-between;
            }

            .card {
                padding: 20px 16px;
                border-radius: 20px;
            }

            .scanner-container {
                max-width: 100%;
            }

            .scanner-overlay {
                width: 220px;
                height: 220px;
            }

            .tabs {
                gap: 6px;
            }

            .tab-btn {
                padding: 12px 16px;
                font-size: 13px;
            }

            .stats {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .stat-card {
                padding: 20px 16px;
            }

            .stat-number {
                font-size: 32px;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 8px;
            }

            .header {
                padding: 18px 14px;
            }

            .header h1 {
                font-size: 20px;
            }

            .card {
                padding: 18px 14px;
            }

            .scanner-overlay {
                width: 180px;
                height: 180px;
            }

            .btn {
                padding: 14px 24px;
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="header-content">
                <h1>📷 Scan QR Code</h1>
                <div class="user-info">
                    <span>👤 <?= e($admin_name) ?></span>
                    <a href="logout.php" class="btn-back" style="margin: 0;">🚪 Logout</a>
                </div>
            </div>
        </div>

        <!-- Main Card -->
        <div class="card">
            <!-- Tabs -->
            <div class="tabs">
                <button class="tab-btn active" data-tab="scanner" onclick="switchTab('scanner')">📷 Scan QR</button>
                <button class="tab-btn" data-tab="manual" onclick="switchTab('manual')">⌨️ Input Manual</button>
            </div>

            <!-- Tab 1: Scanner -->
            <div id="scanner" class="tab-content active">
                <!-- Browser Warning -->
                <div id="browserWarning" style="display: none; background: #fff3cd; color: #856404; padding: 15px; border-radius: 8px; margin-bottom: 15px; border-left: 4px solid #ffc107;">
                    <strong>⚠️ Perhatian:</strong>
                    <p style="margin: 5px 0 0 0; font-size: 14px;">Akses kamera memerlukan HTTPS atau localhost. Jika kamera tidak berfungsi, gunakan <strong>Input Manual</strong>.</p>
                </div>

                <div class="scanner-container">
                    <video id="video" autoplay playsinline></video>
                    <div id="overlay" class="scanner-overlay" style="display: none;"></div>
                </div>
                
                <button id="scanBtn" class="btn" onclick="toggleScanner()">
                    📷 Buka Kamera
                </button>

                <div id="scanStatus" class="status-message"></div>
            </div>

            <!-- Tab 2: Manual Input -->
            <div id="manual" class="tab-content">
                <form onsubmit="submitManualCode(event)">
                    <div class="form-group">
                        <label>🎫 Masukkan Kode Undangan:</label>
                        <input 
                            type="text" 
                            id="manualCode" 
                            placeholder="Contoh: 8OG4DGSZ5GX51770171666"
                            required
                            style="text-transform: uppercase;">
                    </div>
                    <button type="submit" class="btn">✅ Check-in Sekarang</button>
                </form>
            </div>

            <!-- Result Card -->
            <div id="resultCard" class="result-card"></div>
        </div>

        <!-- Stats Card -->
        <div class="card">
            <h2 style="color: #3b82f6; margin-bottom: 15px;">📊 Statistik Hari Ini</h2>
            <div class="stats">
                <div class="stat-card">
                    <div class="stat-number" id="todayCount">0</div>
                    <div class="stat-label">Check-in Hari Ini</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" id="totalCount">0</div>
                    <div class="stat-label">Total Check-in</div>
                </div>
            </div>
        </div>

        <!-- Back Button -->
        <a href="dashboard.php" class="btn-back">⬅️ Kembali ke Dashboard</a>
    </div>

    <script>
        let video = document.getElementById('video');
        let canvas = document.createElement('canvas');
        let ctx = canvas.getContext('2d');
        let stream = null;
        let scanning = false;
        let scanInterval = null;

        // Check browser and HTTPS on page load
        window.addEventListener('DOMContentLoaded', function() {
            const isSecure = window.location.protocol === 'https:' || 
                           window.location.hostname === 'localhost' || 
                           window.location.hostname === '127.0.0.1';
            
            const hasCamera = !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia);
            
            if (!isSecure || !hasCamera) {
                document.getElementById('browserWarning').style.display = 'block';
            }

            // Load stats
            loadStats();
        });

        // Toggle Scanner
        function toggleScanner() {
            if (scanning) {
                stopScanner();
            } else {
                startScanner();
            }
        }

        // Start Scanner
        async function startScanner() {
            const btn = document.getElementById('scanBtn');
            const status = document.getElementById('scanStatus');
            const overlay = document.getElementById('overlay');

            // Check browser compatibility
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                status.style.background = '#fee2e2';
                status.style.color = '#991b1b';
                status.textContent = '❌ Browser Anda tidak mendukung akses kamera. Gunakan Chrome/Firefox versi terbaru atau gunakan input manual.';
                
                // Auto switch to manual input
                setTimeout(() => {
                    const manualTab = document.querySelector('[data-tab="manual"]');
                    if (manualTab) manualTab.click();
                }, 2000);
                return;
            }

            try {
                btn.disabled = true;
                btn.textContent = '⏳ Membuka kamera...';
                
                // Request camera access with constraints
                const constraints = {
                    video: { 
                        facingMode: { ideal: 'environment' },
                        width: { ideal: 1280 },
                        height: { ideal: 720 }
                    }
                };

                stream = await navigator.mediaDevices.getUserMedia(constraints);

                video.srcObject = stream;
                video.classList.add('active');
                overlay.style.display = 'block';
                scanning = true;

                btn.textContent = '⏸️ Stop Scanning';
                btn.disabled = false;
                btn.style.background = '#93c5fd';
                status.textContent = '';

                // Start scanning
                video.addEventListener('loadedmetadata', () => {
                    canvas.width = video.videoWidth;
                    canvas.height = video.videoHeight;
                    scanQRCode();
                });

            } catch (error) {
                console.error('Camera error:', error);
                btn.disabled = false;
                btn.textContent = '📷 Buka Kamera';
                
                let errorMsg = '❌ ';
                if (error.name === 'NotAllowedError' || error.name === 'PermissionDeniedError') {
                    errorMsg += 'Akses kamera ditolak. Izinkan akses kamera di pengaturan browser dan refresh halaman.';
                } else if (error.name === 'NotFoundError' || error.name === 'DevicesNotFoundError') {
                    errorMsg += 'Kamera tidak ditemukan. Gunakan input manual.';
                } else if (error.name === 'NotReadableError' || error.name === 'TrackStartError') {
                    errorMsg += 'Kamera sedang digunakan aplikasi lain. Tutup aplikasi tersebut dan coba lagi.';
                } else if (error.name === 'OverconstrainedError') {
                    errorMsg += 'Kamera tidak mendukung resolusi yang diminta. Coba gunakan input manual.';
                } else if (error.name === 'TypeError') {
                    errorMsg += 'Browser tidak mendukung akses kamera. Gunakan Chrome/Firefox terbaru atau input manual.';
                } else {
                    errorMsg += 'Gagal membuka kamera: ' + error.message + '. Gunakan input manual.';
                }
                
                status.style.background = '#fee2e2';
                status.style.color = '#991b1b';
                status.textContent = errorMsg;
                
                // Auto switch to manual input after error
                setTimeout(() => {
                    const manualTab = document.querySelector('[data-tab="manual"]');
                    if (manualTab) manualTab.click();
                }, 3000);
            }
        }

        // Stop Scanner
        function stopScanner() {
            scanning = false;
            
            if (scanInterval) {
                clearTimeout(scanInterval);
            }

            if (stream) {
                stream.getTracks().forEach(track => track.stop());
                stream = null;
            }

            video.srcObject = null;
            video.classList.remove('active');
            document.getElementById('overlay').style.display = 'none';

            const btn = document.getElementById('scanBtn');
            btn.textContent = '📷 Buka Kamera';
            btn.style.background = 'linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%)';
        }

        // Scan QR Code
        function scanQRCode() {
            if (!scanning) return;

            if (video.readyState === video.HAVE_ENOUGH_DATA) {
                ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);

                if (typeof jsQR !== 'undefined') {
                    const code = jsQR(imageData.data, imageData.width, imageData.height);

                    if (code && code.data) {
                        console.log('QR Code detected:', code.data);
                        stopScanner();
                        submitCode(code.data);
                        return;
                    }
                }
            }

            scanInterval = setTimeout(scanQRCode, 100);
        }

        // Submit Manual Code
        function submitManualCode(e) {
            e.preventDefault();
            const code = document.getElementById('manualCode').value.trim().toUpperCase();
            if (code) {
                submitCode(code);
            }
        }

        // Submit Code
        function submitCode(code, retryCount = 0) {
            const resultCard = document.getElementById('resultCard');
            
            // Show loading
            resultCard.className = 'result-card show';
            resultCard.innerHTML = `
                <div class="result-icon">⏳</div>
                <div class="result-title">Memproses...</div>
                ${retryCount > 0 ? `<p style="font-size: 12px; color: #666; margin-top: 10px;">Mencoba ulang (${retryCount}/3)...</p>` : ''}
            `;

            // Send to API
            fetch('validate_guest_checkin_v2.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'code=' + encodeURIComponent(code)
            })
            .then(response => {
                console.log('Response status:', response.status);
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                return response.text();
            })
            .then(text => {
                console.log('Response text:', text);
                console.log('Response length:', text.length);
                console.log('First 200 chars:', text.substring(0, 200));
                try {
                    return JSON.parse(text);
                } catch (e) {
                    console.error('JSON parse error:', e);
                    console.error('Raw response:', text);
                    throw new Error('Server mengembalikan respons yang tidak valid. Mungkin ada error di server.');
                }
            })
            .then(data => {
                console.log('Parsed data:', data);
                console.log('Full JSON:', JSON.stringify(data, null, 2));
                
                if (data.success) {
                    // Success - Check-in berhasil
                    resultCard.className = 'result-card show result-success';
                    resultCard.innerHTML = `
                        <div class="result-icon">✅</div>
                        <div class="result-title">Check-in Berhasil!</div>
                        <div class="result-info">
                            <div><strong>Nama:</strong> ${escapeHtml(data.guest_name)}</div>
                            <div><strong>Acara:</strong> ${escapeHtml(data.event_name)}</div>
                            <div><strong>Tanggal:</strong> ${escapeHtml(data.event_date)}</div>
                            <div><strong>Waktu:</strong> ${escapeHtml(data.event_time)}</div>
                            <div><strong>Lokasi:</strong> ${escapeHtml(data.event_location)}</div>
                            <div><strong>Waktu Check-in:</strong> ${escapeHtml(data.check_in_time)}</div>
                        </div>
                    `;
                    
                    // Play success sound
                    playSound('success');
                    
                    // Update stats
                    loadStats();
                    
                    // Auto hide after 5 seconds
                    setTimeout(() => {
                        resultCard.classList.remove('show');
                        const manualCodeInput = document.getElementById('manualCode');
                        if (manualCodeInput) manualCodeInput.value = '';
                    }, 5000);
                    
                } else if (data.already_checked) {
                    // Already checked in
                    resultCard.className = 'result-card show result-warning';
                    resultCard.innerHTML = `
                        <div class="result-icon">⚠️</div>
                        <div class="result-title">Sudah Check-in</div>
                        <div class="result-info">
                            <div><strong>Nama:</strong> ${escapeHtml(data.guest_name)}</div>
                            <div><strong>Check-in sebelumnya:</strong> ${escapeHtml(data.scan_time)}</div>
                        </div>
                        <p style="margin-top: 15px; color: #92400e;">Tamu ini sudah melakukan check-in sebelumnya.</p>
                    `;
                    
                    playSound('warning');
                    
                } else {
                    // Error
                    resultCard.className = 'result-card show result-error';
                    resultCard.innerHTML = `
                        <div class="result-icon">❌</div>
                        <div class="result-title">Gagal</div>
                        <p style="margin-top: 15px; color: #991b1b;">${escapeHtml(data.message || 'Terjadi kesalahan')}</p>
                    `;
                    
                    playSound('error');
                }
            })
            .catch(error => {
                console.error('Fetch error:', error);
                console.error('Error details:', {
                    message: error.message,
                    stack: error.stack,
                    name: error.name
                });
                
                // Retry logic (max 3 attempts)
                if (retryCount < 3) {
                    console.log(`Retrying... attempt ${retryCount + 1}`);
                    setTimeout(() => {
                        submitCode(code, retryCount + 1);
                    }, 1000);
                    return;
                }
                
                // Show detailed error
                resultCard.className = 'result-card show result-error';
                resultCard.innerHTML = `
                    <div class="result-icon">❌</div>
                    <div class="result-title">Error Koneksi</div>
                    <p style="margin-top: 15px; color: #991b1b;">
                        ${error.message || 'Terjadi kesalahan koneksi'}
                    </p>
                    <div style="margin-top: 15px; padding: 10px; background: #fee2e2; border-radius: 6px; font-size: 12px; color: #991b1b;">
                        <strong>Debug Info:</strong><br>
                        • Pastikan server berjalan<br>
                        • Cek koneksi internet/jaringan<br>
                        • Periksa file validate_guest_checkin.php<br>
                        • Lihat console untuk detail error
                    </div>
                    <button onclick="submitCode('${escapeHtml(code)}')" style="margin-top: 15px; padding: 10px 20px; background: #3b82f6; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600;">
                        🔄 Coba Lagi
                    </button>
                `;
                
                playSound('error');
            });
        }
        
        // Escape HTML untuk keamanan
        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Switch Tab
        function switchTab(tab) {
            document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));

            document.getElementById(tab).classList.add('active');
            event.target.classList.add('active');

            // Stop scanner when switching tabs
            if (tab !== 'scanner' && scanning) {
                stopScanner();
            }

            // Hide result when switching
            document.getElementById('resultCard').classList.remove('show');
        }

        // Play Sound (optional)
        // Play Sound Function
        function playSound(type) {
            try {
                // Create audio context
                const AudioContext = window.AudioContext || window.webkitAudioContext;
                if (!AudioContext) return;
                
                const audioContext = new AudioContext();
                const oscillator = audioContext.createOscillator();
                const gainNode = audioContext.createGain();
                
                oscillator.connect(gainNode);
                gainNode.connect(audioContext.destination);
                
                // Set sound based on type
                if (type === 'success') {
                    // Success sound: cheerful beep
                    oscillator.frequency.value = 800;
                    gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
                    oscillator.start(audioContext.currentTime);
                    oscillator.stop(audioContext.currentTime + 0.1);
                    
                    // Second beep
                    setTimeout(() => {
                        const osc2 = audioContext.createOscillator();
                        const gain2 = audioContext.createGain();
                        osc2.connect(gain2);
                        gain2.connect(audioContext.destination);
                        osc2.frequency.value = 1000;
                        gain2.gain.setValueAtTime(0.3, audioContext.currentTime);
                        osc2.start(audioContext.currentTime);
                        osc2.stop(audioContext.currentTime + 0.1);
                    }, 100);
                    
                } else if (type === 'warning') {
                    // Warning sound: medium tone
                    oscillator.frequency.value = 600;
                    gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
                    oscillator.start(audioContext.currentTime);
                    oscillator.stop(audioContext.currentTime + 0.2);
                    
                } else if (type === 'error') {
                    // Error sound: lower tone
                    oscillator.frequency.value = 300;
                    gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
                    oscillator.start(audioContext.currentTime);
                    oscillator.stop(audioContext.currentTime + 0.3);
                }
                
            } catch (error) {
                // Silently fail if audio not supported
                console.log('Audio not supported:', error);
            }
        }

        // Load Statistics
        function loadStats() {
            fetch('api/get_scan_stats.php')
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data && typeof data.today !== 'undefined') {
                        document.getElementById('todayCount').textContent = data.today || 0;
                        document.getElementById('totalCount').textContent = data.total || 0;
                    }
                })
                .catch(error => {
                    console.error('Stats error:', error);
                    // Set default values on error
                    document.getElementById('todayCount').textContent = '-';
                    document.getElementById('totalCount').textContent = '-';
                });
        }

        // Load stats on page load
        loadStats();

        // Suppress favicon 404 errors
        window.addEventListener('error', function(e) {
            if (e.target.tagName === 'IMG' && e.target.src.includes('favicon')) {
                e.preventDefault();
                return false;
            }
        }, true);

        // Cleanup on page unload
        window.addEventListener('beforeunload', () => {
            if (scanning) {
                stopScanner();
            }
        });
    </script>
</body>
</html>
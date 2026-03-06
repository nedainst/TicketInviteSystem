<?php
session_start();
require_once 'config.php';

// Check authentication
checkAdminLogin();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan QR Code - E-Invite</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- QR Code Scanner Library -->
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
    <style>
        /* ========== CSS VARIABLES ========== */
        :root {
            --primary: #0ea5e9;
            --primary-dark: #0284c7;
            --primary-light: #e0f2fe;
            --primary-gradient: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
            --success: #3b82f6;
            --success-light: #dcfce7;
            --warning: #60a5fa;
            --warning-light: #fef3c7;
            --danger: #93c5fd;
            --danger-light: #fee2e2;
            --text-dark: #0f172a;
            --text-main: #334155;
            --text-light: #64748b;
            --bg-page: #f1f5f9;
            --bg-light: #f8fafc;
            --bg-white: #ffffff;
            --border-color: #e2e8f0;
            --border-light: #f1f5f9;
            --shadow-sm: 0 2px 4px rgba(0, 0, 0, 0.04);
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
            --shadow-md: 0 6px 12px rgba(0, 0, 0, 0.08);
            --shadow-lg: 0 10px 20px rgba(0, 0, 0, 0.1);
            --shadow-xl: 0 20px 40px rgba(0, 0, 0, 0.12);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 20px;
        }

        /* ========== GLOBAL RESET ========== */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            background: var(--bg-page);
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            color: var(--text-main);
            line-height: 1.6;
        }

        /* ========== PAGE LAYOUT ========== */
        .page-wrapper {
            margin-top: 70px;
            padding: 30px 20px;
            min-height: calc(100vh - 70px);
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
        }

        /* ========== HERO SECTION ========== */
        .hero-section {
            background: var(--primary-gradient);
            color: white;
            padding: clamp(2.5rem, 8vw, 4rem) 2rem;
            text-align: center;
            margin-bottom: 2.5rem;
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-lg);
            position: relative;
            overflow: hidden;
            animation: slideInDown 0.5s ease;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at top right, rgba(255, 255, 255, 0.1), transparent 50%);
            pointer-events: none;
        }

        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .hero-section h1 {
            font-size: clamp(1.8rem, 6vw, 2.5rem);
            font-weight: 800;
            margin: 0 0 0.8rem 0;
            letter-spacing: -0.5px;
            position: relative;
            z-index: 1;
        }

        .hero-section p {
            font-size: clamp(1rem, 3.5vw, 1.1rem);
            opacity: 0.95;
            font-weight: 500;
            margin: 0;
            position: relative;
            z-index: 1;
        }

        /* ========== TAB SYSTEM ========== */
        .tab-buttons {
            display: flex;
            gap: 8px;
            margin-bottom: 2rem;
            background: white;
            padding: 8px;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
        }

        .tab-btn {
            flex: 1;
            padding: 12px 20px;
            background: transparent;
            border: none;
            border-radius: var(--radius-md);
            font-weight: 700;
            color: var(--text-light);
            cursor: pointer;
            transition: var(--transition);
            font-size: 0.95rem;
            min-height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .tab-btn.active {
            background: var(--primary-gradient);
            color: white;
            box-shadow: var(--shadow-sm);
        }

        .tab-btn:hover:not(.active) {
            background: var(--bg-light);
            color: var(--text-main);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        /* ========== SCANNER CARD ========== */
        .scanner-card {
            background: white;
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-lg);
            padding: clamp(2rem, 6vw, 3rem);
            border: 1px solid var(--border-color);
            animation: slideInUp 0.5s ease;
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .scanner-title {
            font-size: clamp(1.3rem, 4vw, 1.7rem);
            font-weight: 800;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .scanner-subtitle {
            color: var(--text-light);
            margin-bottom: 2rem;
            font-size: 1rem;
            line-height: 1.7;
            font-weight: 500;
        }

        /* ========== QR READER AREA ========== */
        #qr-reader {
            width: 100%;
            max-width: 500px;
            margin: 0 auto 2rem;
            border-radius: var(--radius-lg);
            overflow: hidden;
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            min-height: 400px;
            box-shadow: var(--shadow-xl);
            border: 3px solid var(--border-light);
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        #qr-reader::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: var(--radius-lg);
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            opacity: 0.1;
            pointer-events: none;
        }
        
        /* Scanner Target Overlay */
        .scanner-overlay {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 250px;
            height: 250px;
            border: 3px solid rgba(14, 165, 233, 0.5);
            border-radius: var(--radius-md);
            pointer-events: none;
            z-index: 10;
            display: none;
        }
        
        .scanner-overlay.active {
            display: block;
            animation: scannerPulse 2s infinite;
        }
        
        @keyframes scannerPulse {
            0%, 100% {
                border-color: rgba(14, 165, 233, 0.5);
                box-shadow: 0 0 0 0 rgba(14, 165, 233, 0.4);
            }
            50% {
                border-color: rgba(14, 165, 233, 0.8);
                box-shadow: 0 0 0 10px rgba(14, 165, 233, 0);
            }
        }
        
        .scanner-overlay::before,
        .scanner-overlay::after,
        .scanner-corner-tl::before,
        .scanner-corner-tr::before,
        .scanner-corner-bl::before,
        .scanner-corner-br::before {
            content: '';
            position: absolute;
            width: 20px;
            height: 20px;
            border: 3px solid var(--primary);
        }
        
        .scanner-overlay::before {
            top: -3px;
            left: -3px;
            border-right: none;
            border-bottom: none;
        }
        
        .scanner-overlay::after {
            top: -3px;
            right: -3px;
            border-left: none;
            border-bottom: none;
        }

        /* ========== SCANNER CONTROLS ========== */
        .scanner-controls {
            text-align: center;
        }

        #qr-video {
            width: 100%;
            max-width: 500px;
            border-radius: var(--radius-md);
            background: #000;
            display: none;
        }

        #qr-canvas {
            display: none;
        }

        .scan-button {
            width: 100%;
            max-width: 500px;
            padding: 16px 24px;
            background: var(--primary-gradient);
            color: white;
            border: none;
            border-radius: var(--radius-md);
            font-weight: 700;
            cursor: pointer;
            font-size: 1.05rem;
            min-height: 50px;
            transition: var(--transition);
            box-shadow: var(--shadow);
            letter-spacing: 0.3px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .scan-button:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .scan-button:active {
            transform: translateY(0);
        }

        .scan-button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .scan-status {
            margin-top: 1.2rem;
            color: var(--text-light);
            font-size: 0.95rem;
            font-weight: 500;
            min-height: 24px;
        }

        /* ========== SCANNER INFO BOX ========== */
        .scanner-info {
            background: linear-gradient(135deg, var(--primary-light) 0%, rgba(224, 242, 254, 0.4) 100%);
            border-left: 4px solid var(--primary);
            padding: 1.2rem 1.5rem;
            border-radius: var(--radius-md);
            color: var(--primary-dark);
            font-size: 0.95rem;
            line-height: 1.7;
            border: 1px solid rgba(14, 165, 233, 0.2);
            font-weight: 600;
        }

        /* ========== MANUAL INPUT SECTION ========== */
        .manual-input-section {
            background: white;
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-lg);
            padding: clamp(2rem, 6vw, 3rem);
            border: 1px solid var(--border-color);
            animation: slideInUp 0.5s ease;
        }

        .form-group {
            margin-bottom: 2rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.8rem;
            font-weight: 700;
            color: var(--text-dark);
            font-size: 1rem;
            letter-spacing: 0.3px;
        }

        .form-control {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid var(--border-color);
            border-radius: var(--radius-md);
            font-size: 1.05rem;
            transition: var(--transition);
            font-family: inherit;
            background: var(--bg-light);
            color: var(--text-dark);
            font-weight: 600;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.1);
            background: white;
        }

        .form-control::placeholder {
            color: var(--text-light);
            font-weight: 500;
        }

        .btn-submit {
            width: 100%;
            padding: 14px 20px;
            background: var(--primary-gradient);
            color: white;
            border: none;
            border-radius: var(--radius-md);
            font-weight: 700;
            cursor: pointer;
            transition: var(--transition);
            font-size: 1rem;
            min-height: 50px;
            box-shadow: var(--shadow);
            letter-spacing: 0.3px;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        /* ========== RESULT CARD ========== */
        .result-card {
            background: white;
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-xl);
            padding: clamp(2rem, 6vw, 3rem);
            margin-top: 2rem;
            display: none;
            border: 1px solid var(--border-color);
        }

        .result-card.show {
            display: block;
            animation: resultSlideUp 0.4s ease;
        }

        @keyframes resultSlideUp {
            from {
                opacity: 0;
                transform: translateY(30px) scale(0.98);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .result-header {
            text-align: center;
            margin-bottom: 2rem;
            padding-bottom: 2rem;
            border-bottom: 2px solid var(--border-light);
        }

        .result-icon {
            font-size: clamp(3rem, 10vw, 4.5rem);
            margin-bottom: 1.2rem;
            animation: iconPop 0.4s ease;
        }

        @keyframes iconPop {
            0% {
                transform: scale(0);
                opacity: 0;
            }
            50% {
                transform: scale(1.2);
            }
            100% {
                transform: scale(1);
                opacity: 1;
            }
        }

        .result-title {
            font-size: clamp(1.4rem, 5vw, 1.8rem);
            font-weight: 800;
            margin-bottom: 0.8rem;
            letter-spacing: -0.3px;
        }

        .result-success {
            color: var(--success);
        }

        .result-error {
            color: var(--danger);
        }

        .result-details {
            display: grid;
            gap: 1.2rem;
            margin-bottom: 2rem;
        }

        .result-item {
            padding: 1.2rem 1.5rem;
            background: linear-gradient(135deg, var(--bg-light) 0%, white 100%);
            border-radius: var(--radius-md);
            border-left: 4px solid var(--primary);
            border: 1px solid var(--border-color);
            transition: var(--transition);
        }

        .result-item:hover {
            box-shadow: var(--shadow-sm);
            transform: translateX(2px);
        }

        .result-item-label {
            font-weight: 700;
            color: var(--text-light);
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 0.5rem;
        }

        .result-item-value {
            color: var(--text-dark);
            font-size: 1.1rem;
            font-weight: 700;
            letter-spacing: 0.3px;
        }

        /* ========== BUTTON GROUP ========== */
        .button-group {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn {
            padding: 13px 28px;
            border: none;
            border-radius: var(--radius-md);
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 48px;
            font-size: 0.95rem;
            letter-spacing: 0.3px;
        }

        .btn-primary {
            background: var(--primary-gradient);
            color: white;
            box-shadow: var(--shadow);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn-primary:active {
            transform: translateY(0);
        }

        .btn-secondary {
            background: white;
            color: var(--text-dark);
            border: 2px solid var(--border-color);
        }

        .btn-secondary:hover {
            background: var(--bg-light);
            border-color: var(--primary);
            color: var(--primary);
        }

        /* ========== RESPONSIVE: TABLET (768px) ========== */
        @media (max-width: 768px) {
            .page-wrapper {
                padding: 20px 16px;
            }

            .hero-section {
                padding: 2rem 1.5rem;
                margin-bottom: 2rem;
            }

            .tab-buttons {
                gap: 6px;
                padding: 6px;
            }

            .tab-btn {
                padding: 10px 16px;
                font-size: 0.85rem;
            }

            .scanner-card,
            .manual-input-section {
                padding: 1.8rem;
            }

            #qr-reader {
                max-width: 100%;
                min-height: 350px;
            }

            .result-card {
                padding: 1.8rem;
            }
        }

        /* ========== RESPONSIVE: MOBILE (480px) ========== */
        @media (max-width: 480px) {
            .page-wrapper {
                padding: 16px 12px;
            }

            .hero-section {
                padding: 1.5rem 1rem;
                margin-bottom: 1.5rem;
            }

            .tab-buttons {
                padding: 4px;
                gap: 4px;
            }

            .tab-btn {
                padding: 8px 12px;
                font-size: 0.8rem;
            }

            .scanner-card,
            .manual-input-section {
                padding: 1.2rem;
            }

            #qr-reader {
                min-height: 300px;
            }

            .result-card {
                padding: 1.2rem;
            }

            .button-group {
                flex-direction: column;
                gap: 8px;
            }

            .btn {
                width: 100%;
            }
        }

        /* ========== ACCESSIBILITY ========== */
        @media (prefers-reduced-motion: reduce) {
            * {
                animation: none !important;
                transition: none !important;
            }
        }

        a:focus, 
        button:focus,
        input:focus {
            outline: 3px solid var(--primary);
            outline-offset: 2px;
        }
    </style>
</head>
<body>
    <!-- ========== NAVBAR ========== -->
    <nav class="navbar">
        <a href="index.php" class="navbar-brand">
            <span class="icon">🎉</span>
            <span class="text">E-Invite</span>
        </a>
        <div class="navbar-menu">
            <a href="index.php" class="navbar-link">Home</a>
            <a href="guest_dashboard.php" class="navbar-link">Check-in</a>
            <a href="admin.php" class="navbar-link">Admin</a>
            <a href="scan.php" class="navbar-link active">Scan QR</a>
        </div>
    </nav>

    <!-- ========== PAGE CONTENT ========== -->
    <div class="page-wrapper">
        <div class="hero-section">
            <h1>📱 Scan QR Code Undangan</h1>
            <p>Validasi kehadiran peserta acara dengan cepat dan akurat</p>
        </div>

        <div class="container">
            <!-- Tab Buttons -->
            <div class="tab-buttons">
                <button class="tab-btn active" onclick="switchTab('scanner')">📷 Scanner Kamera</button>
                <button class="tab-btn" onclick="switchTab('manual')">⌨️ Input Manual</button>
            </div>

            <!-- Scanner Tab -->
            <div id="scanner" class="tab-content active">
                <div class="scanner-card">
                    <h2 class="scanner-title">📷 Gunakan Kamera untuk Scan</h2>
                    <p class="scanner-subtitle">Arahkan kamera ke QR code undangan untuk memvalidasi peserta</p>
                    
                    <div id="qr-reader">
                        <div class="scanner-controls">
                            <video id="qr-video" playsinline autoplay muted></video>
                            <canvas id="qr-canvas"></canvas>
                            <div class="scanner-overlay" id="scanner-overlay"></div>
                            <button id="start-scan-btn" class="scan-button" type="button">
                                📷 Buka Kamera & Mulai Scan
                            </button>
                            <div id="scan-status" class="scan-status"></div>
                        </div>
                    </div>
                    
                    <div class="scanner-info">
                        💡 <strong>Tips:</strong> Pastikan pencahayaan cukup dan QR code berada di dalam frame kamera untuk hasil optimal.
                    </div>
                </div>
            </div>

            <!-- Manual Input Tab -->
            <div id="manual" class="tab-content">
                <div class="manual-input-section">
                    <h2 class="scanner-title">⌨️ Input Kode Undangan</h2>
                    <p class="scanner-subtitle">Masukkan kode undangan secara manual jika scanning tidak tersedia</p>
                    
                    <form id="manualForm" onsubmit="submitManualCode(event)">
                        <div class="form-group">
                            <label class="form-label">Kode Undangan</label>
                            <input type="text" id="codeInput" class="form-control" placeholder="Contoh: INV-2024-001" required>
                        </div>
                        <button type="submit" class="btn-submit">✓ Validasi Undangan</button>
                    </form>
                </div>
            </div>

            <!-- Result Card -->
            <div id="resultCard" class="result-card">
                <div class="result-header">
                    <div class="result-icon" id="resultIcon">✓</div>
                    <div class="result-title" id="resultTitle">Undangan Ditemukan</div>
                    <p id="resultMessage" style="color: var(--text-light); margin: 0;"></p>
                </div>

                <div id="resultDetails" class="result-details"></div>

                <div class="button-group">
                    <button class="btn btn-primary" onclick="resetScanner()">🔄 Scan Lagi</button>
                    <a href="admin.php" class="btn btn-secondary">📊 Lihat Laporan</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        let videoStream = null;
        let isScanning = false;
        let animationId = null;

        // Initialize scanner on page load
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Page loaded, scanner ready');
            setupScanner();
        });

        function setupScanner() {
            const video = document.getElementById('qr-video');
            const canvas = document.getElementById('qr-canvas');
            const button = document.getElementById('start-scan-btn');
            const status = document.getElementById('scan-status');
            const overlay = document.getElementById('scanner-overlay');

            // Button click handler
            button.addEventListener('click', async function(e) {
                e.preventDefault();
                console.log('Button clicked, isScanning:', isScanning);
                
                if (!isScanning) {
                    await startScanning();
                } else {
                    stopScanning();
                }
            });

            // Start scanning function
            async function startScanning() {
                try {
                    console.log('Starting camera...');
                    button.disabled = true;
                    button.textContent = '⏳ Membuka kamera...';
                    button.style.background = '#64748b';
                    status.innerHTML = '<div style="color: var(--primary); font-weight: 600;">🔄 Mohon izinkan akses kamera...</div>';

                    // Check browser support
                    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                        throw new Error('Browser tidak mendukung akses kamera');
                    }

                    // Request camera access
                    console.log('Requesting camera permission...');
                    const stream = await navigator.mediaDevices.getUserMedia({
                        video: { 
                            facingMode: { ideal: 'environment' },
                            width: { ideal: 1280 },
                            height: { ideal: 720 }
                        },
                        audio: false
                    });

                    console.log('Camera stream obtained');
                    videoStream = stream;
                    video.srcObject = stream;
                    
                    // Wait for video to be ready
                    await new Promise((resolve, reject) => {
                        video.onloadedmetadata = () => {
                            console.log('Video metadata loaded');
                            video.play()
                                .then(() => {
                                    console.log('Video playing');
                                    resolve();
                                })
                                .catch(err => {
                                    console.error('Video play error:', err);
                                    reject(err);
                                });
                        };
                        
                        video.onerror = (err) => {
                            console.error('Video error:', err);
                            reject(err);
                        };
                        
                        setTimeout(() => reject(new Error('Timeout')), 5000);
                    });

                    // Show video and update UI
                    video.style.display = 'block';
                    if (overlay) overlay.classList.add('active');
                    button.textContent = '⏹ Hentikan Scanning';
                    button.style.background = 'linear-gradient(135deg, #93c5fd, #60a5fa)';
                    button.disabled = false;
                    isScanning = true;
                    status.innerHTML = '<div style="color: var(--success); font-weight: 600;">✓ Kamera aktif! Arahkan ke QR Code...</div>';

                    console.log('Starting QR scan loop...');
                    scanQRCode();

                } catch (error) {
                    console.error('Camera error:', error);
                    handleCameraError(error);
                }
            }

            // Scan QR code from video
            function scanQRCode() {
                if (!isScanning) {
                    console.log('Scanning stopped');
                    return;
                }

                const ctx = canvas.getContext('2d');
                
                if (video.readyState === video.HAVE_ENOUGH_DATA) {
                    if (canvas.width !== video.videoWidth) {
                        canvas.width = video.videoWidth;
                        canvas.height = video.videoHeight;
                        console.log('Canvas size:', canvas.width, 'x', canvas.height);
                    }
                    
                    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                    const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                    
                    if (typeof jsQR !== 'undefined') {
                        const code = jsQR(imageData.data, imageData.width, imageData.height, {
                            inversionAttempts: "attemptBoth",
                        });

                        if (code && code.data) {
                            console.log('QR Code detected:', code.data);
                            
                            // Visual feedback
                            if (overlay) {
                                overlay.style.borderColor = '#3b82f6';
                                overlay.style.boxShadow = '0 0 20px rgba(34, 197, 94, 0.5)';
                            }
                            
                            status.innerHTML = '<div style="color: var(--success); font-weight: 700; font-size: 1.1rem;">✓ QR Code Terdeteksi!</div>';
                            stopScanning();
                            submitCode(code.data.trim());
                            return;
                        }
                    } else {
                        console.warn('jsQR library not loaded');
                    }
                }

                animationId = requestAnimationFrame(scanQRCode);
            }

            // Stop scanning
            function stopScanning() {
                console.log('Stopping scanner...');
                isScanning = false;
                
                if (animationId) {
                    cancelAnimationFrame(animationId);
                    animationId = null;
                }

                if (videoStream) {
                    videoStream.getTracks().forEach(track => {
                        track.stop();
                        console.log('Track stopped:', track.kind);
                    });
                    videoStream = null;
                }

                video.srcObject = null;
                video.style.display = 'none';
                if (overlay) overlay.classList.remove('active');
                button.textContent = '📷 Buka Kamera & Mulai Scan';
                button.style.background = 'var(--primary-gradient)';
                button.disabled = false;
                status.textContent = '';
                
                console.log('Scanner stopped');
            }

            // Handle camera errors
            function handleCameraError(error) {
                button.disabled = false;
                button.textContent = '❌ Gagal Membuka Kamera';
                button.style.background = '#94a3b8';
                
                let errorMsg = '<div style="color: var(--danger); background: var(--danger-light); padding: 1.2rem; border-radius: var(--radius-md); margin-top: 1rem; border-left: 4px solid var(--danger);">';
                errorMsg += '<div style="font-weight: 700; margin-bottom: 0.5rem;">❌ Tidak dapat mengakses kamera</div>';
                
                if (error.name === 'NotAllowedError' || error.name === 'PermissionDeniedError') {
                    errorMsg += '<p style="margin: 0.5rem 0;">Akses kamera <strong>ditolak</strong>.</p>';
                    errorMsg += '<p style="margin: 0.5rem 0; font-size: 0.9rem;">Silakan:</p>';
                    errorMsg += '<ul style="text-align: left; margin: 0.5rem 0; padding-left: 1.5rem; font-size: 0.9rem;">';
                    errorMsg += '<li>Izinkan akses kamera di browser</li>';
                    errorMsg += '<li>Klik icon kamera/gembok di address bar</li>';
                    errorMsg += '<li>Refresh halaman dan coba lagi</li>';
                    errorMsg += '</ul>';
                } else if (error.name === 'NotFoundError' || error.name === 'DevicesNotFoundError') {
                    errorMsg += '<p style="margin: 0.5rem 0;">Kamera <strong>tidak ditemukan</strong>.</p>';
                    errorMsg += '<p style="margin: 0.5rem 0; font-size: 0.9rem;">Pastikan perangkat memiliki kamera yang berfungsi.</p>';
                } else if (error.name === 'NotReadableError' || error.name === 'TrackStartError') {
                    errorMsg += '<p style="margin: 0.5rem 0;">Kamera <strong>sedang digunakan</strong> aplikasi lain.</p>';
                    errorMsg += '<p style="margin: 0.5rem 0; font-size: 0.9rem;">Tutup aplikasi lain dan coba lagi.</p>';
                } else {
                    errorMsg += '<p style="margin: 0.5rem 0;">' + error.message + '</p>';
                }
                
                errorMsg += '<p style="margin: 1rem 0 0 0; padding-top: 1rem; border-top: 1px solid rgba(239,68,68,0.3); font-size: 0.9rem;">Atau gunakan tab <strong>Input Manual</strong>.</p>';
                errorMsg += '</div>';
                
                status.innerHTML = errorMsg;
                
                if (videoStream) {
                    videoStream.getTracks().forEach(track => track.stop());
                    videoStream = null;
                }
            }
        }

        // Tab switching
        function switchTab(tab) {
            document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));

            const selectedTab = document.getElementById(tab);
            if (selectedTab) {
                selectedTab.classList.add('active');
            }

            if (event && event.target) {
                event.target.classList.add('active');
            }
        }

        // Manual code submission
        function submitManualCode(e) {
            e.preventDefault();
            const code = document.getElementById('codeInput').value.trim();
            if (code) {
                submitCode(code);
            }
        }

        // Submit code for validation
        function submitCode(code) {
            if (!code) return;

            console.log('Submitting code:', code);
            
            // Show loading state
            const resultCard = document.getElementById('resultCard');
            resultCard.classList.add('show');
            resultCard.innerHTML = `
                <div style="text-align: center; padding: 2rem;">
                    <div style="font-size: 3rem; margin-bottom: 1rem;">⏳</div>
                    <div style="color: var(--primary); font-weight: 700; font-size: 1.2rem;">Memproses...</div>
                </div>
            `;

            fetch('validate_guest_checkin.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'code=' + encodeURIComponent(code)
            })
            .then(response => {
                console.log('Response status:', response.status);
                console.log('Response headers:', response.headers);
                
                if (!response.ok) {
                    throw new Error('HTTP error! status: ' + response.status);
                }
                
                return response.text();
            })
            .then(text => {
                console.log('Raw response:', text);
                
                try {
                    const data = JSON.parse(text);
                    console.log('Parsed data:', data);
                    showResult(data);
                } catch (e) {
                    console.error('JSON parse error:', e);
                    console.error('Response text:', text);
                    showError('Format response tidak valid. Response: ' + text.substring(0, 100));
                }
            })
            .catch(error => {
                console.error('Fetch error:', error);
                showError('Terjadi kesalahan: ' + error.message + '. Pastikan server berjalan.');
            });
        }

        // Display result
        function showResult(data) {
            const resultCard = document.getElementById('resultCard');
            const resultIcon = document.getElementById('resultIcon');
            const resultTitle = document.getElementById('resultTitle');
            const resultMessage = document.getElementById('resultMessage');
            const resultDetails = document.getElementById('resultDetails');

            // Reset card HTML structure
            resultCard.innerHTML = `
                <div class="result-header">
                    <div class="result-icon" id="resultIcon">✓</div>
                    <div class="result-title" id="resultTitle">Undangan Ditemukan</div>
                    <p id="resultMessage" style="color: var(--text-light); margin: 0;"></p>
                </div>
                <div id="resultDetails" class="result-details"></div>
                <div class="button-group">
                    <button class="btn btn-primary" onclick="resetScanner()">🔄 Scan Lagi</button>
                    <a href="admin.php" class="btn btn-secondary">📊 Lihat Laporan</a>
                </div>
            `;

            // Re-select elements after innerHTML reset
            const newResultIcon = document.getElementById('resultIcon');
            const newResultTitle = document.getElementById('resultTitle');
            const newResultMessage = document.getElementById('resultMessage');
            const newResultDetails = document.getElementById('resultDetails');

            if (data.success) {
                newResultIcon.className = 'result-icon result-success';
                newResultIcon.textContent = '✓';
                newResultTitle.className = 'result-title result-success';
                newResultTitle.textContent = 'Undangan Tervalidasi!';
                newResultMessage.textContent = data.message || 'Peserta berhasil di-check-in';

                let detailsHTML = '';
                if (data.guest_name) {
                    detailsHTML += `<div class="result-item"><div class="result-item-label">Nama Peserta</div><div class="result-item-value">${escapeHtml(data.guest_name)}</div></div>`;
                }
                if (data.event_name) {
                    detailsHTML += `<div class="result-item"><div class="result-item-label">Acara</div><div class="result-item-value">${escapeHtml(data.event_name)}</div></div>`;
                }
                if (data.check_in_time) {
                    detailsHTML += `<div class="result-item"><div class="result-item-label">Waktu Check-in</div><div class="result-item-value">${data.check_in_time}</div></div>`;
                }
                if (data.event_date) {
                    detailsHTML += `<div class="result-item"><div class="result-item-label">Tanggal Acara</div><div class="result-item-value">${data.event_date}</div></div>`;
                }
                if (data.event_time) {
                    detailsHTML += `<div class="result-item"><div class="result-item-label">Waktu Acara</div><div class="result-item-value">${data.event_time}</div></div>`;
                }
                if (data.event_location) {
                    detailsHTML += `<div class="result-item"><div class="result-item-label">Lokasi</div><div class="result-item-value">${escapeHtml(data.event_location)}</div></div>`;
                }

                newResultDetails.innerHTML = detailsHTML;
            } else {
                newResultIcon.className = 'result-icon result-error';
                newResultIcon.textContent = '✗';
                newResultTitle.className = 'result-title result-error';
                
                if (data.already_checked) {
                    newResultTitle.textContent = 'Sudah Check-in';
                    newResultMessage.textContent = `${data.guest_name || 'Peserta'} sudah check-in pada ${data.scan_time || 'waktu sebelumnya'}`;
                } else {
                    newResultTitle.textContent = 'Undangan Tidak Valid';
                    newResultMessage.textContent = data.message || 'Undangan tidak ditemukan atau sudah digunakan';
                }
                
                newResultDetails.innerHTML = '';
            }

            resultCard.classList.add('show');
            document.getElementById('codeInput').value = '';

            setTimeout(() => {
                resultCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }, 100);
        }

        // Show error message
        function showError(message) {
            const resultCard = document.getElementById('resultCard');
            
            // Reset card structure
            resultCard.innerHTML = `
                <div class="result-header">
                    <div class="result-icon result-error">⚠️</div>
                    <div class="result-title result-error">Kesalahan</div>
                    <p id="resultMessage" style="color: var(--text-light); margin: 0;"></p>
                </div>
                <div id="resultDetails" class="result-details"></div>
                <div class="button-group">
                    <button class="btn btn-primary" onclick="resetScanner()">🔄 Coba Lagi</button>
                    <a href="admin.php" class="btn btn-secondary">📊 Lihat Laporan</a>
                </div>
            `;
            
            const newResultMessage = document.getElementById('resultMessage');
            if (newResultMessage) {
                newResultMessage.textContent = message;
            }

            resultCard.classList.add('show');

            setTimeout(() => {
                resultCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }, 100);
        }

        // Reset scanner
        function resetScanner() {
            document.getElementById('resultCard').classList.remove('show');
            document.getElementById('codeInput').value = '';
            switchTab('scanner');
        }

        // Escape HTML for security
        function escapeHtml(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return text.replace(/[&<>"']/g, m => map[m]);
        }

        // Cleanup on page unload
        window.addEventListener('beforeunload', function() {
            if (videoStream) {
                videoStream.getTracks().forEach(track => track.stop());
            }
        });
    </script>
</body>
</html>

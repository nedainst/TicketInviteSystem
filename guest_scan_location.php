<?php
require_once 'config.php';
require_once 'SecurityManager.php';

// Check-in guest berdasarkan invitation code
if ($_POST['code'] ?? '') {
    $conn = getConnection();
    $security = new SecurityManager();
    $code_normalized = strtoupper(trim($_POST['code']));
    $code_escaped = $conn->real_escape_string($code_normalized);
    
    $query = "SELECT i.*, e.event_name, e.event_date, e.event_time, e.event_location,
                     a.scan_time
              FROM invitations i
              JOIN events e ON i.event_id = e.id
              LEFT JOIN attendance a ON i.id = a.invitation_id
              WHERE UPPER(i.invitation_code) = '$code_escaped'";
    
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        $guest_data = $result->fetch_assoc();
        
        if (is_null($guest_data['scan_time'])) {
            // Validate security before check-in
            $security_check = $security->validateScan($guest_data['id'], $guest_data['event_id'], 'invitation');
            
            if (!$security_check['allowed']) {
                $check_in_success = false;
                $security_blocked = true;
                $security_message = $security_check['message'];
            } else {
                // Belum check-in, lakukan check-in
                $invitation_id = $guest_data['id'];
                $scan_time = date('Y-m-d H:i:s');
                
                // Get device info
                $device_info = [
                    'ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                    'fingerprint' => hash('sha256', ($_SERVER['HTTP_USER_AGENT'] ?? '') . ($_POST['screen_resolution'] ?? '')),
                    'latitude' => $_POST['latitude'] ?? null,
                    'longitude' => $_POST['longitude'] ?? null
                ];
                
                // Insert with security data
                $stmt = $conn->prepare(
                    "INSERT INTO attendance (invitation_id, event_id, scan_time, scan_status, ip_address, device_fingerprint, location_lat, location_lng, scan_source) 
                     VALUES (?, ?, ?, 'hadir', ?, ?, ?, ?, 'web')"
                );
                $stmt->bind_param(
                    "iisssdd",
                    $invitation_id,
                    $guest_data['event_id'],
                    $scan_time,
                    $device_info['ip'],
                    $device_info['fingerprint'],
                    $device_info['latitude'],
                    $device_info['longitude']
                );
                
                if ($stmt->execute()) {
                    $guest_data['scan_time'] = $scan_time;
                    $check_in_success = true;
                } else {
                    $check_in_success = false;
                }
                $stmt->close();
            }
        } else {
            $check_in_success = false;
            $already_checked = true;
        }
    }
    
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan Check-in - Absensi Acara</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        :root {
            --primary: #0ea5e9;
            --primary-dark: #0284c7;
            --primary-light: #e0f2fe;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            min-height: 100vh;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 30px 20px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .header h1 {
            font-size: 2.5em;
            color: var(--primary);
            margin-bottom: 15px;
            font-weight: 700;
        }
        
        .header p {
            font-size: 1.15em;
            color: #475569;
            margin-bottom: 10px;
        }
        
        .header .subtitle {
            font-size: 0.95em;
            color: #64748b;
        }
        
        .card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(14, 165, 233, 0.15);
            padding: 40px;
            margin-bottom: 30px;
            border-top: 5px solid var(--primary);
        }
        
        .scanner-section {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }
        
        .scanner-container {
            position: relative;
            width: 100%;
            max-width: 500px;
            margin: 0 auto;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.2);
        }
        
        #scanner-reader {
            width: 100%;
            height: auto;
        }
        
        .scanner-overlay {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 250px;
            height: 250px;
            border: 3px solid var(--primary);
            border-radius: 15px;
            box-shadow: 0 0 0 9999px rgba(0, 0, 0, 0.4);
            pointer-events: none;
        }
        
        .scanner-corners {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 250px;
            height: 250px;
            pointer-events: none;
        }
        
        .corner {
            position: absolute;
            width: 30px;
            height: 30px;
            border: 4px solid var(--primary);
        }
        
        .corner.top-left {
            top: -2px;
            left: -2px;
            border-right: none;
            border-bottom: none;
            border-top-left-radius: 15px;
        }
        
        .corner.top-right {
            top: -2px;
            right: -2px;
            border-left: none;
            border-bottom: none;
            border-top-right-radius: 15px;
        }
        
        .corner.bottom-left {
            bottom: -2px;
            left: -2px;
            border-right: none;
            border-top: none;
            border-bottom-left-radius: 15px;
        }
        
        .corner.bottom-right {
            bottom: -2px;
            right: -2px;
            border-left: none;
            border-top: none;
            border-bottom-right-radius: 15px;
        }
        
        .scanner-status {
            text-align: center;
            padding: 16px;
            background: #e0f2fe;
            border-radius: 10px;
            color: #0369a1;
            font-weight: 600;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.8; }
        }
        
        .manual-input {
            margin-top: 25px;
            padding: 20px;
            background: #f0f9ff;
            border-radius: 12px;
            border: 2px dashed var(--primary);
        }
        
        .manual-input h3 {
            color: var(--primary);
            margin-bottom: 15px;
            font-size: 1.05em;
            font-weight: 600;
        }
        
        .input-group {
            display: flex;
            gap: 10px;
        }
        
        .input-group input {
            flex: 1;
            padding: 12px 15px;
            border: 2px solid var(--primary-light);
            border-radius: 8px;
            font-size: 1em;
            background: white;
            transition: all 0.3s;
        }
        
        .input-group input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.1);
        }
        
        .input-group button {
            padding: 12px 25px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            white-space: nowrap;
        }
        
        .input-group button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(14, 165, 233, 0.3);
        }
        
        .result-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
            display: none;
            border-top: 5px solid;
        }
        
        .result-card.show {
            display: block;
            animation: slideIn 0.5s ease;
        }
        
        .result-card.success {
            border-top-color: #3b82f6;
        }
        
        .result-card.error {
            border-top-color: #93c5fd;
        }
        
        .result-card.warning {
            border-top-color: #60a5fa;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .result-title {
            font-size: 1.8em;
            font-weight: 700;
            margin-bottom: 20px;
        }
        
        .result-title.success {
            color: #2563eb;
        }
        
        .result-title.error {
            color: #60a5fa;
        }
        
        .result-title.warning {
            color: #d97706;
        }
        
        .result-info {
            margin: 15px 0;
            padding: 15px;
            background: #f8fafc;
            border-radius: 10px;
            border-left: 4px solid var(--primary);
        }
        
        .result-info strong {
            display: block;
            color: var(--primary-dark);
            margin-bottom: 5px;
            font-weight: 600;
        }
        
        .result-info span {
            color: #475569;
            font-size: 1.05em;
        }
        
        .alert {
            padding: 16px;
            border-radius: 10px;
            margin-top: 15px;
            border-left: 4px solid;
        }
        
        .alert.success {
            background: #d1fae5;
            color: #065f46;
            border-left-color: #3b82f6;
        }
        
        .alert.error {
            background: #fee2e2;
            color: #991b1b;
            border-left-color: #93c5fd;
        }
        
        .alert.warning {
            background: #fef3c7;
            color: #92400e;
            border-left-color: #60a5fa;
        }
        
        .button-group {
            display: flex;
            gap: 12px;
            margin-top: 20px;
        }
        
        .btn {
            flex: 1;
            padding: 13px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 0.95em;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(14, 165, 233, 0.4);
        }
        
        .btn-secondary {
            background: #e2e8f0;
            color: #1e293b;
        }
        
        .btn-secondary:hover {
            background: #cbd5e1;
            transform: translateY(-2px);
        }
        
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .back-link a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .back-link a:hover {
            color: var(--primary-dark);
            transform: translateX(-5px);
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 20px 15px;
            }
            
            .header h1 {
                font-size: 1.8em;
            }
            
            .header p {
                font-size: 1em;
            }
            
            .card {
                padding: 25px;
                margin-bottom: 20px;
            }
            
            .scanner-container {
                max-width: 100%;
            }
            
            .scanner-overlay,
            .scanner-corners {
                width: 200px;
                height: 200px;
            }
            
            .corner {
                width: 25px;
                height: 25px;
                border-width: 3px;
            }
            
            .input-group {
                flex-direction: column;
                gap: 8px;
            }
            
            .input-group input,
            .input-group button {
                width: 100%;
                padding: 11px;
            }
            
            .button-group {
                flex-direction: column;
            }
            
            .result-card {
                padding: 20px;
            }
            
            .result-title {
                font-size: 1.4em;
            }
            
            .result-info {
                padding: 12px;
                font-size: 0.95em;
            }
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 16px 12px;
            }
            
            .header h1 {
                font-size: 1.5em;
            }
            
            .header p {
                font-size: 0.95em;
            }
            
            .card {
                padding: 18px;
            }
            
            .manual-input {
                padding: 15px;
            }
            
            .scanner-overlay,
            .scanner-corners {
                width: 180px;
                height: 180px;
            }
        }
    </style>
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📱 Scan Check-in</h1>
            <p>Arahkan kamera ke QR Code atau Barcode undangan Anda</p>
            <p class="subtitle">untuk melakukan check-in di lokasi acara</p>
        </div>
        
        <div class="card">
            <div style="display: flex; gap: 10px; margin-bottom: 20px; border-bottom: 2px solid #e0f2fe; padding-bottom: 15px;">
                <button onclick="switchScanMode('qr')" id="qr-tab" class="tab-btn active" style="flex: 1; padding: 12px; background: #e0f2fe; color: #0369a1; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s;">📱 QR Code</button>
                <button onclick="switchScanMode('barcode')" id="barcode-tab" class="tab-btn" style="flex: 1; padding: 12px; background: transparent; color: #64748b; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s;">📊 Barcode</button>
            </div>
            
            <div class="scanner-section">
                <div id="qr-mode">
                    <div class="scanner-container">
                        <div id="scanner-reader"></div>
                        <div class="scanner-overlay"></div>
                        <div class="scanner-corners">
                            <div class="corner top-left"></div>
                            <div class="corner top-right"></div>
                            <div class="corner bottom-left"></div>
                            <div class="corner bottom-right"></div>
                        </div>
                    </div>
                    
                    <div id="scanner-status" class="scanner-status">
                        🔍 Mencari QR Code undangan...
                    </div>
                </div>
                
                <div id="barcode-mode" style="display: none;">
                    <div class="scanner-container">
                        <div id="barcode-reader"></div>
                        <div class="scanner-overlay"></div>
                        <div class="scanner-corners">
                            <div class="corner top-left"></div>
                            <div class="corner top-right"></div>
                            <div class="corner bottom-left"></div>
                            <div class="corner bottom-right"></div>
                        </div>
                    </div>
                    
                    <div id="barcode-status" class="scanner-status">
                        🔍 Mencari Barcode undangan...
                    </div>
                </div>
                
                <div class="manual-input">
                    <h3>📝 Input Manual Kode Undangan</h3>
                    <div class="input-group">
                        <input type="text" id="manual-code" placeholder="Masukkan kode undangan Anda" style="text-transform: uppercase;">
                        <button onclick="validateManualCode()">✓ Validasi</button>
                    </div>
                </div>
            </div>
        </div>
        
        <div id="result-card" class="result-card">
            <div id="result-title" class="result-title"></div>
            <div id="result-content"></div>
            <div class="button-group">
                <button class="btn btn-primary" onclick="scanAgain()">🔄 Scan Ulang</button>
                <button class="btn btn-secondary" onclick="goToHome()">🏠 Beranda</button>
            </div>
        </div>
        
        <div class="back-link">
            <a href="guest_dashboard.php">← Kembali ke Dashboard</a>
        </div>
    </div>
    
    <script>
        let html5QrCode;
        let barcodeScanner;
        let isScanning = true;
        let currentMode = 'qr'; // 'qr' atau 'barcode'
        
        function switchScanMode(mode) {
            currentMode = mode;
            isScanning = true;
            
            // Update tab buttons
            document.getElementById('qr-tab').classList.remove('active');
            document.getElementById('barcode-tab').classList.remove('active');
            document.getElementById(mode + '-tab').classList.add('active');
            
            // Update tab buttons background
            if (mode === 'qr') {
                document.getElementById('qr-tab').style.background = '#e0f2fe';
                document.getElementById('qr-tab').style.color = '#0369a1';
                document.getElementById('barcode-tab').style.background = 'transparent';
                document.getElementById('barcode-tab').style.color = '#64748b';
            } else {
                document.getElementById('qr-tab').style.background = 'transparent';
                document.getElementById('qr-tab').style.color = '#64748b';
                document.getElementById('barcode-tab').style.background = '#e0f2fe';
                document.getElementById('barcode-tab').style.color = '#0369a1';
            }
            
            // Show/hide mode containers
            document.getElementById('qr-mode').style.display = mode === 'qr' ? 'block' : 'none';
            document.getElementById('barcode-mode').style.display = mode === 'barcode' ? 'block' : 'none';
            
            // Stop previous scanner and start new one
            if (html5QrCode) {
                html5QrCode.stop();
            }
            if (barcodeScanner) {
                barcodeScanner.stop();
            }
            
            if (mode === 'qr') {
                document.getElementById('scanner-status').innerHTML = '🔍 Mencari QR Code undangan...';
                document.getElementById('scanner-status').className = 'scanner-status';
                startQrScanner();
            } else {
                document.getElementById('barcode-status').innerHTML = '🔍 Mencari Barcode undangan...';
                document.getElementById('barcode-status').className = 'scanner-status';
                startBarcodeScanner();
            }
        }
        
        function startQrScanner() {
            const config = {
                fps: 10,
                qrbox: { width: 250, height: 250 },
                aspectRatio: 1.0
            };
            
            html5QrCode = new Html5Qrcode("scanner-reader");
            
            html5QrCode.start(
                { facingMode: "environment" },
                config,
                (decodedText) => {
                    if (isScanning && currentMode === 'qr') {
                        isScanning = false;
                        onScanSuccess(decodedText);
                    }
                },
                (errorMessage) => {
                    // Ignore scan errors
                }
            ).catch(err => {
                console.error("Camera error:", err);
                document.getElementById('scanner-status').innerHTML = 
                    '❌ Gagal mengakses kamera. Gunakan input manual di bawah.';
                document.getElementById('scanner-status').style.animation = 'none';
                document.getElementById('scanner-status').style.background = '#fee2e2';
                document.getElementById('scanner-status').style.color = '#991b1b';
            });
        }
        
        function startBarcodeScanner() {
            const config = {
                fps: 10,
                qrbox: { width: 300, height: 80 },
                aspectRatio: 3.0
            };
            
            barcodeScanner = new Html5Qrcode("barcode-reader");
            
            barcodeScanner.start(
                { facingMode: "environment" },
                config,
                (decodedText) => {
                    if (isScanning && currentMode === 'barcode') {
                        isScanning = false;
                        onScanSuccess(decodedText);
                    }
                },
                (errorMessage) => {
                    // Ignore scan errors
                }
            ).catch(err => {
                console.error("Camera error:", err);
                document.getElementById('barcode-status').innerHTML = 
                    '❌ Gagal mengakses kamera. Gunakan input manual di bawah.';
                document.getElementById('barcode-status').style.animation = 'none';
                document.getElementById('barcode-status').style.background = '#fee2e2';
                document.getElementById('barcode-status').style.color = '#991b1b';
            });
        }
        
        function onScanSuccess(decodedText) {
            document.getElementById('scanner-status').innerHTML = '✓ QR Code terdeteksi! Memvalidasi...';
            document.getElementById('scanner-status').style.animation = 'none';
            document.getElementById('scanner-status').style.background = '#d1fae5';
            document.getElementById('scanner-status').style.color = '#065f46';
            
            if (html5QrCode) {
                html5QrCode.stop();
            }
            
            validateCode(decodedText);
        }
        
        function validateCode(code) {
            let extractedCode = code;
            
            // Extract dari URL jika diperlukan
            if (code.includes('http://') || code.includes('https://') || code.includes('guest_dashboard.php')) {
                try {
                    const url = new URL(code);
                    extractedCode = url.searchParams.get('code');
                    
                    if (!extractedCode) {
                        const match = code.match(/code=([^&]+)/);
                        if (match && match[1]) {
                            extractedCode = decodeURIComponent(match[1]);
                        } else {
                            extractedCode = code;
                        }
                    }
                } catch (e) {
                    extractedCode = code;
                }
            }
            
            extractedCode = extractedCode.trim().toUpperCase();
            
            // Kirim ke server untuk validasi
            fetch('validate_guest_checkin.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'code=' + encodeURIComponent(extractedCode)
            })
            .then(response => response.json())
            .then(data => {
                showResult(data);
            })
            .catch(error => {
                console.error('Error:', error);
                showResult({
                    success: false,
                    message: 'Terjadi kesalahan saat validasi'
                });
            });
        }
        
        function validateManualCode() {
            const code = document.getElementById('manual-code').value.trim();
            if (!code) {
                alert('Masukkan kode undangan terlebih dahulu!');
                return;
            }
            
            if (html5QrCode && isScanning) {
                html5QrCode.stop();
                isScanning = false;
            }
            
            validateCode(code);
        }
        
        function showResult(data) {
            const resultCard = document.getElementById('result-card');
            const resultTitle = document.getElementById('result-title');
            const resultContent = document.getElementById('result-content');
            
            resultCard.classList.remove('success', 'error', 'warning');
            
            if (data.success) {
                resultCard.classList.add('success');
                resultTitle.className = 'result-title success';
                resultTitle.innerHTML = '✅ Check-in Berhasil!';
                
                let html = '<div class="result-info">';
                html += '<strong>👤 Nama Tamu:</strong>';
                html += '<span>' + data.guest_name + '</span>';
                html += '</div>';
                
                html += '<div class="result-info">';
                html += '<strong>📋 Acara:</strong>';
                html += '<span>' + data.event_name + '</span>';
                html += '</div>';
                
                html += '<div class="result-info">';
                html += '<strong>📅 Tanggal:</strong>';
                html += '<span>' + data.event_date + '</span>';
                html += '</div>';
                
                html += '<div class="result-info">';
                html += '<strong>📍 Lokasi:</strong>';
                html += '<span>' + data.event_location + '</span>';
                html += '</div>';
                
                if (data.check_in_time) {
                    html += '<div class="alert success">';
                    html += '<strong>✓ Waktu Check-in:</strong><br>';
                    html += data.check_in_time;
                    html += '</div>';
                }
                
                resultContent.innerHTML = html;
                playSound('success');
                
            } else if (data.already_checked) {
                resultCard.classList.add('warning');
                resultTitle.className = 'result-title warning';
                resultTitle.innerHTML = '⚠️ Sudah Check-in';
                
                let html = '<div class="result-info">';
                html += '<strong>👤 Nama Tamu:</strong>';
                html += '<span>' + data.guest_name + '</span>';
                html += '</div>';
                
                html += '<div class="alert warning">';
                html += '<strong>⚠️ Perhatian:</strong><br>';
                html += 'Anda sudah melakukan check-in pada:<br>';
                html += '<strong style="font-size: 1.1em;">' + data.scan_time + '</strong>';
                html += '</div>';
                
                resultContent.innerHTML = html;
                playSound('error');
                
            } else {
                resultCard.classList.add('error');
                resultTitle.className = 'result-title error';
                resultTitle.innerHTML = '❌ Check-in Gagal';
                
                let html = '<div class="alert error">';
                html += '<strong>❌ ' + data.message + '</strong>';
                html += '</div>';
                
                resultContent.innerHTML = html;
                playSound('error');
            }
            
            resultCard.classList.add('show');
        }
        
        function scanAgain() {
            document.getElementById('result-card').classList.remove('show');
            document.getElementById('manual-code').value = '';
            isScanning = true;
            
            if (currentMode === 'qr') {
                document.getElementById('scanner-status').innerHTML = '🔍 Mencari QR Code undangan...';
                document.getElementById('scanner-status').style.animation = 'pulse 2s infinite';
                document.getElementById('scanner-status').style.background = '#e0f2fe';
                document.getElementById('scanner-status').style.color = '#0369a1';
                startQrScanner();
            } else {
                document.getElementById('barcode-status').innerHTML = '🔍 Mencari Barcode undangan...';
                document.getElementById('barcode-status').style.animation = 'pulse 2s infinite';
                document.getElementById('barcode-status').style.background = '#e0f2fe';
                document.getElementById('barcode-status').style.color = '#0369a1';
                startBarcodeScanner();
            }
        }
        
        function goToHome() {
            window.location.href = 'index.php';
        }
        
        function playSound(type) {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            if (type === 'success') {
                oscillator.frequency.value = 800;
                gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
                gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.5);
            } else {
                oscillator.frequency.value = 300;
                gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
                gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.3);
            }
            
            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.5);
        }
        
        // Start scanner on page load
        window.addEventListener('load', function() {
            startQrScanner();
        });
    </script>
</body>
</html>

<?php
require_once 'config.php';

// Get all upcoming events
$events_list = [];
$events_query = "SELECT id, event_name, event_date, event_time, event_location, event_description, category 
                 FROM events 
                 WHERE event_date >= CURDATE()
                 ORDER BY event_date ASC, event_time ASC";
$events_result = $conn->query($events_query);
if ($events_result) {
    while ($row = $events_result->fetch_assoc()) {
        $events_list[] = $row;
    }
}

// Get past events
$past_events = [];
$past_query = "SELECT id, event_name, event_date, event_time, event_location, category 
               FROM events 
               WHERE event_date < CURDATE()
               ORDER BY event_date DESC 
               LIMIT 5";
$past_result = $conn->query($past_query);
if ($past_result) {
    while ($row = $past_result->fetch_assoc()) {
        $past_events[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Daftar Acara | E-Invite</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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
        
        html, body {
            height: 100%;
            overflow-x: hidden;
        }
        
        body {
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, var(--gradient-start) 0%, var(--gradient-end) 100%);
            color: var(--text-dark);
            line-height: 1.6;
        }
        
        /* LOADING SCREEN */
        .loading-screen {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, var(--gradient-start) 0%, var(--gradient-end) 100%);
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
        
        /* CONTAINER */
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px 15px;
            opacity: 0;
            animation: fadeInUp 0.8s cubic-bezier(0.4, 0, 0.2, 1) 0.2s forwards;
            min-height: 100vh;
            padding-bottom: 80px;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* HEADER */
        .page-header {
            background: white;
            border-radius: 24px;
            padding: 32px 24px;
            margin-bottom: 24px;
            box-shadow: 0 4px 24px rgba(59, 130, 246, 0.12), 0 2px 8px rgba(0,0,0,0.04);
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: linear-gradient(90deg, var(--gradient-start), var(--gradient-end));
        }
        
        .page-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            margin: 0 auto 16px;
            box-shadow: 0 8px 32px rgba(59, 130, 246, 0.25);
        }
        
        .page-title {
            font-size: 28px;
            font-weight: 800;
            color: var(--text-dark);
            margin-bottom: 8px;
            letter-spacing: -0.5px;
        }
        
        .page-subtitle {
            color: var(--text-gray);
            font-size: 15px;
            line-height: 1.6;
        }
        
        /* BACK BUTTON */
        .back-button {
            position: fixed;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 100;
            display: flex;
            align-items: center;
            gap: 10px;
            background: white;
            color: var(--primary);
            padding: 14px 28px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 700;
            font-size: 15px;
            box-shadow: 0 8px 32px rgba(59, 130, 246, 0.25), 0 4px 12px rgba(0,0,0,0.1);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .back-button:active {
            transform: translateX(-50%) translateY(2px);
            box-shadow: 0 4px 16px rgba(59, 130, 246, 0.2);
        }
        
        /* SECTION TITLE */
        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: white;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 0 4px;
        }
        
        /* EVENT GRID */
        .events-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 32px;
        }
        
        .event-card {
            background: white;
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 4px 24px rgba(59, 130, 246, 0.12), 0 2px 8px rgba(0,0,0,0.04);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            flex-direction: column;
        }
        
        .event-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 32px rgba(59, 130, 246, 0.2), 0 4px 12px rgba(0,0,0,0.08);
        }
        
        .event-date-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: linear-gradient(135deg, #eff6ff, #dbeafe);
            color: var(--primary);
            padding: 8px 16px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 16px;
            align-self: flex-start;
        }
        
        .event-name {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 16px;
            line-height: 1.4;
            letter-spacing: -0.3px;
            flex-grow: 1;
        }
        
        .event-info-item {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--text-gray);
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .event-info-item:last-child {
            margin-bottom: 0;
        }
        
        .event-info-icon {
            width: 36px;
            height: 36px;
            background: linear-gradient(135deg, #eff6ff, #dbeafe);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
        }
        
        .event-description {
            background: var(--bg-light);
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 13px;
            color: var(--text-gray);
            line-height: 1.6;
            margin: 16px 0;
        }
        
        .event-actions {
            display: flex;
            gap: 10px;
            margin-top: 16px;
        }
        
        .btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 14px 20px;
            border: none;
            border-radius: 14px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            font-family: 'Poppins', sans-serif;
            flex: 1;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            color: white;
            box-shadow: 0 4px 16px rgba(59, 130, 246, 0.3);
        }
        
        .btn-primary:active {
            transform: translateY(1px);
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3);
        }
        
        .btn-secondary {
            background: #f8fafc;
            color: var(--primary);
            border: 2px solid #e0f2fe;
        }
        
        .btn-secondary:active {
            background: #f1f5f9;
        }
        
        /* EMPTY STATE */
        .empty-state {
            background: white;
            border-radius: 20px;
            padding: 48px 24px;
            text-align: center;
            box-shadow: 0 4px 24px rgba(59, 130, 246, 0.12), 0 2px 8px rgba(0,0,0,0.04);
        }
        
        .empty-icon {
            font-size: 80px;
            margin-bottom: 16px;
            opacity: 0.5;
        }
        
        .empty-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 8px;
        }
        
        .empty-text {
            color: var(--text-gray);
            font-size: 14px;
        }
        
        /* PAST EVENTS */
        .past-events-section {
            margin-top: 32px;
        }
        
        .past-event-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 12px;
            box-shadow: 0 2px 12px rgba(59, 130, 246, 0.08);
            display: flex;
            align-items: center;
            gap: 16px;
            opacity: 0.85;
        }
        
        .past-event-date {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #f1f5f9, #e2e8f0);
            border-radius: 12px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        
        .past-event-day {
            font-size: 24px;
            font-weight: 800;
            color: var(--text-dark);
            line-height: 1;
        }
        
        .past-event-month {
            font-size: 11px;
            font-weight: 700;
            color: var(--text-gray);
            text-transform: uppercase;
            margin-top: 2px;
        }
        
        .past-event-details {
            flex: 1;
        }
        
        .past-event-name {
            font-size: 16px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 4px;
        }
        
        .past-event-info {
            font-size: 13px;
            color: var(--text-gray);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        /* RESPONSIVE */
        @media (max-width: 768px) {
            .events-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 15px 12px;
            }
            
            .page-header {
                padding: 24px 20px;
                border-radius: 20px;
            }
            
            .page-icon {
                width: 70px;
                height: 70px;
                font-size: 36px;
            }
            
            .page-title {
                font-size: 24px;
            }
            
            .page-subtitle {
                font-size: 14px;
            }
            
            .event-card {
                padding: 20px;
                border-radius: 16px;
            }
            
            .back-button {
                bottom: 16px;
                padding: 12px 24px;
                font-size: 14px;
            }
        }
        
        /* ANIMATIONS */
        .fade-in {
            animation: fadeIn 0.5s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .slide-up {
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
    </style>
</head>
<body>
    <!-- Loading Screen -->
    <div class="loading-screen" id="loadingScreen">
        <div class="spinner"></div>
        <div class="loading-text">Memuat daftar acara...</div>
    </div>

    <div class="container">
        <!-- Page Header -->
        <div class="page-header slide-up">
            <div class="page-icon">🎉</div>
            <div class="page-title">Daftar Event</div>
            <div class="page-subtitle">Pilih event yang ingin Anda kunjungi</div>
        </div>

        <!-- Upcoming Events -->
        <?php if (!empty($events_list)): ?>
            <div class="section-title fade-in">
                <span>📅</span>
                <span>List event</span>
            </div>
            
            <div class="events-grid fade-in">
                <?php foreach ($events_list as $event): ?>
                    <div class="event-card slide-up">
                        <div class="event-date-badge">
                            <span>📅</span>
                            <span><?= date('d M Y', strtotime($event['event_date'])) ?></span>
                        </div>
                        
                        <div class="event-name"><?= e($event['event_name']) ?></div>
                        
                        <?php if (!empty($event['category'])): ?>
                        <div class="event-info-item" style="background: linear-gradient(135deg, #e9d5ff, #ddd6fe); border-radius: 12px; padding: 8px 12px; margin-bottom: 8px;">
                            <div class="event-info-icon">🏷️</div>
                            <span style="color: #6b21a8; font-weight: 600;"><?= e($event['category']) ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <div class="event-info-item">
                            <div class="event-info-icon">🕐</div>
                            <span><?= date('H:i', strtotime($event['event_time'])) ?> WIB</span>
                        </div>
                        
                        <div class="event-info-item">
                            <div class="event-info-icon">📍</div>
                            <span><?= e($event['event_location']) ?></span>
                        </div>
                        
                        <?php if (!empty($event['event_description'])): ?>
                            <div class="event-description">
                                <?= nl2br(e(mb_substr($event['event_description'], 0, 100))) ?><?= mb_strlen($event['event_description']) > 100 ? '...' : '' ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="event-actions">
                            <a href="guest_dashboard.php?event_id=<?= $event['id'] ?>&mode=register" class="btn btn-primary">
                                <span>📝</span>
                                <span>Daftar</span>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state slide-up">
                <div class="empty-icon">📭</div>
                <div class="empty-title">Belum Ada Acara</div>
                <div class="empty-text">Tidak ada acara yang tersedia saat ini. Silakan cek kembali nanti.</div>
            </div>
        <?php endif; ?>

        <!-- Past Events -->
        <?php if (!empty($past_events)): ?>
            <div class="past-events-section fade-in">
                <div class="section-title">
                    <span>🕐</span>
                    <span>Acara Sebelumnya</span>
                </div>
                
                <?php foreach ($past_events as $past): ?>
                    <div class="past-event-card slide-up">
                        <div class="past-event-date">
                            <div class="past-event-day"><?= date('d', strtotime($past['event_date'])) ?></div>
                            <div class="past-event-month"><?= date('M', strtotime($past['event_date'])) ?></div>
                        </div>
                        <div class="past-event-details">
                            <div class="past-event-name"><?= e($past['event_name']) ?></div>
                            <div class="past-event-info">
                                <span>🕐 <?= date('H:i', strtotime($past['event_time'])) ?></span>
                                <span>•</span>
                                <span>📍 <?= e($past['event_location']) ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Back Button -->
    <a href="guest_dashboard.php" class="back-button">
        <span>←</span>
        <span>Kembali</span>
    </a>

    <script>
        // Hide loading screen
        window.addEventListener('load', function() {
            setTimeout(function() {
                document.getElementById('loadingScreen').classList.add('hidden');
            }, 500);
        });
        
        // Prevent zoom on double tap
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

<?php
/**
 * Analytics Dashboard
 * Real-time statistics and charts
 */
session_start();
require_once 'config.php';

// Check authentication
checkAdminLogin();

$admin_name = $_SESSION['admin_name'] ?? 'Admin';
$conn = getConnection();
$db = Database::getInstance();

// Get statistics
$stats = [
    'total_events' => 0,
    'active_events' => 0,
    'total_invitations' => 0,
    'total_checkins' => 0,
    'checkin_rate' => 0,
    'today_checkins' => 0,
    'recent_activities' => []
];

try {
    // Total events
    $result = $conn->query("SELECT COUNT(*) as count FROM events");
    $stats['total_events'] = $result->fetch_assoc()['count'];
    
    // Active events (upcoming or today)
    $result = $conn->query("SELECT COUNT(*) as count FROM events WHERE event_date >= CURDATE()");
    $stats['active_events'] = $result->fetch_assoc()['count'];
    
    // Total invitations
    $result = $conn->query("SELECT COUNT(*) as count FROM invitations");
    $stats['total_invitations'] = $result->fetch_assoc()['count'];
    
    // Total check-ins
    $result = $conn->query("SELECT COUNT(*) as count FROM attendance");
    $stats['total_checkins'] = $result->fetch_assoc()['count'];
    
    // Check-in rate
    if ($stats['total_invitations'] > 0) {
        $stats['checkin_rate'] = round(($stats['total_checkins'] / $stats['total_invitations']) * 100, 2);
    }
    
    // Today's check-ins
    $result = $conn->query("SELECT COUNT(*) as count FROM attendance WHERE DATE(scan_time) = CURDATE()");
    $stats['today_checkins'] = $result->fetch_assoc()['count'];
    
    // Check-ins per event
    $result = $conn->query("
        SELECT e.event_name, COUNT(a.id) as checkins, 
               (SELECT COUNT(*) FROM invitations WHERE event_id = e.id) as total_invitations
        FROM events e
        LEFT JOIN invitations i ON e.id = i.event_id
        LEFT JOIN attendance a ON i.id = a.invitation_id
        GROUP BY e.id, e.event_name
        ORDER BY e.event_date DESC
        LIMIT 10
    ");
    $eventStats = [];
    while ($row = $result->fetch_assoc()) {
        $eventStats[] = $row;
    }
    
    // Check-ins per hour (today)
    $result = $conn->query("
        SELECT HOUR(scan_time) as hour, COUNT(*) as count
        FROM attendance
        WHERE DATE(scan_time) = CURDATE()
        GROUP BY HOUR(scan_time)
        ORDER BY hour
    ");
    $hourlyStats = array_fill(0, 24, 0);
    while ($row = $result->fetch_assoc()) {
        $hourlyStats[$row['hour']] = $row['count'];
    }
    
    // Recent activities from logs
    $stats['recent_activities'] = Logger::getLogs(date('Y-m-d'), 'activity', 20);
    
} catch (Exception $e) {
    Logger::error('Analytics error', ['error' => $e->getMessage()]);
}

Logger::activity('Viewed analytics dashboard');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics Dashboard - E-Invite</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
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
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            color: #3b82f6;
            font-size: 28px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .stat-card h3 {
            color: #666;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 10px;
        }

        .stat-value {
            font-size: 36px;
            font-weight: 700;
            color: #3b82f6;
        }

        .stat-label {
            color: #999;
            font-size: 12px;
            margin-top: 5px;
        }

        .chart-container {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .chart-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin-bottom: 20px;
        }

        .btn-back {
            background: #3b82f6;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-block;
        }

        .activity-log {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            max-height: 400px;
            overflow-y: auto;
        }

        .activity-item {
            padding: 10px;
            border-bottom: 1px solid #eee;
            font-size: 13px;
            color: #666;
        }

        .grid-2col {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
        }

        @media (max-width: 768px) {
            .grid-2col {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📊 Analytics Dashboard</h1>
            <div>
                <span>👤 <?= e($admin_name) ?></span>
                <a href="dashboard.php" class="btn-back" style="margin-left: 15px;">⬅️ Dashboard</a>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Acara</h3>
                <div class="stat-value"><?= $stats['total_events'] ?></div>
                <div class="stat-label"><?= $stats['active_events'] ?> acara aktif</div>
            </div>
            <div class="stat-card">
                <h3>Total Undangan</h3>
                <div class="stat-value"><?= $stats['total_invitations'] ?></div>
                <div class="stat-label">Semua undangan yang dibuat</div>
            </div>
            <div class="stat-card">
                <h3>Total Check-in</h3>
                <div class="stat-value"><?= $stats['total_checkins'] ?></div>
                <div class="stat-label"><?= $stats['today_checkins'] ?> check-in hari ini</div>
            </div>
            <div class="stat-card">
                <h3>Check-in Rate</h3>
                <div class="stat-value"><?= $stats['checkin_rate'] ?>%</div>
                <div class="stat-label">Persentase kehadiran</div>
            </div>
        </div>

        <div class="grid-2col">
            <!-- Chart: Check-ins per Hour -->
            <div class="chart-container">
                <div class="chart-title">Check-in Per Jam (Hari Ini)</div>
                <canvas id="hourlyChart"></canvas>
            </div>

            <!-- Activity Log -->
            <div class="activity-log">
                <div class="chart-title">Log Aktivitas Terbaru</div>
                <?php foreach ($stats['recent_activities'] as $activity): ?>
                    <div class="activity-item"><?= e($activity) ?></div>
                <?php endforeach; ?>
                <?php if (empty($stats['recent_activities'])): ?>
                    <div class="activity-item">Belum ada aktivitas hari ini</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Chart: Check-ins per Event -->
        <div class="chart-container">
            <div class="chart-title">Check-in Per Acara</div>
            <canvas id="eventChart"></canvas>
        </div>
    </div>

    <script>
        // Hourly Chart
        const hourlyCtx = document.getElementById('hourlyChart').getContext('2d');
        new Chart(hourlyCtx, {
            type: 'line',
            data: {
                labels: Array.from({length: 24}, (_, i) => i + ':00'),
                datasets: [{
                    label: 'Check-ins',
                    data: <?= json_encode(array_values($hourlyStats)) ?>,
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });

        // Event Chart
        const eventCtx = document.getElementById('eventChart').getContext('2d');
        new Chart(eventCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_column($eventStats, 'event_name')) ?>,
                datasets: [
                    {
                        label: 'Check-in',
                        data: <?= json_encode(array_column($eventStats, 'checkins')) ?>,
                        backgroundColor: '#3b82f6'
                    },
                    {
                        label: 'Total Undangan',
                        data: <?= json_encode(array_column($eventStats, 'total_invitations')) ?>,
                        backgroundColor: '#e0e7ff'
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>

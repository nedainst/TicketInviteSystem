<?php
session_start();
require_once 'config.php';

// Proteksi halaman admin
checkAdminLogin();

// Ambil parameter
$event_id = $_GET['event_id'] ?? '';
$format = $_GET['format'] ?? 'excel'; // excel atau csv

if (empty($event_id)) {
    die('Event ID tidak ditemukan');
}

try {
    // Ambil data acara
    $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
    $stmt->execute([$event_id]);
    $event = $stmt->fetch();
    
    if (!$event) {
        die('Acara tidak ditemukan');
    }
    
    // Ambah data undangan dan kehadiran dengan info security
    $stmt = $pdo->prepare("
        SELECT 
            i.invitation_code,
            i.guest_name,
            i.guest_email,
            i.guest_phone,
            i.created_at as invitation_date,
            CASE WHEN a.id IS NOT NULL THEN 'Hadir' ELSE 'Belum Hadir' END as status,
            a.scan_time as checkin_time,
            a.ip_address,
            a.device_fingerprint,
            a.scan_source,
            CASE 
                WHEN a.location_lat IS NOT NULL AND a.location_lng IS NOT NULL 
                THEN CONCAT(a.location_lat, ',', a.location_lng)
                ELSE NULL
            END as location
        FROM invitations i
        LEFT JOIN attendance a ON i.id = a.invitation_id
        WHERE i.event_id = ?
        ORDER BY i.guest_name ASC
    ");
    $stmt->execute([$event_id]);
    $data = $stmt->fetchAll();
    
    // Log activity
    logActivity($pdo, $_SESSION['admin_id'], 'export', "Export data acara: {$event['event_name']} ($format)");
    
    if ($format === 'csv') {
        exportCSV($event, $data);
    } else {
        exportExcel($event, $data);
    }
    
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

/**
 * Export data ke format CSV
 */
function exportCSV($event, $data) {
    $filename = 'Laporan_' . preg_replace('/[^a-zA-Z0-9]/', '_', $event['event_name']) . '_' . date('YmdHis') . '.csv';
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // BOM untuk UTF-8 di Excel
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Header informasi acara
    fputcsv($output, ['LAPORAN KEHADIRAN ACARA']);
    fputcsv($output, ['Nama Acara', $event['event_name']]);
    fputcsv($output, ['Tanggal', formatTanggalIndo($event['event_date'])]);
    fputcsv($output, ['Waktu', date('H:i', strtotime($event['event_time'])) . ' WIB']);
    fputcsv($output, ['Lokasi', $event['event_location']]);
    fputcsv($output, ['Dicetak', date('d/m/Y H:i:s')]);
    fputcsv($output, []);
    
    // Header tabel
    fputcsv($output, ['No', 'Kode Undangan', 'Nama Tamu', 'Email', 'Telepon', 'Status', 'Waktu Check-in']);
    
    // Data
    $no = 1;
    foreach ($data as $row) {
        fputcsv($output, [
            $no++,
            $row['invitation_code'],
            $row['guest_name'],
            $row['guest_email'] ?? '-',
            $row['guest_phone'] ?? '-',
            $row['status'],
            $row['checkin_time'] ? date('d/m/Y H:i:s', strtotime($row['checkin_time'])) : '-'
        ]);
    }
    
    fclose($output);
    exit;
}

/**
 * Export data ke format Excel (HTML Table yang bisa dibuka di Excel)
 */
function exportExcel($event, $data) {
    $filename = 'Laporan_' . preg_replace('/[^a-zA-Z0-9]/', '_', $event['event_name']) . '_' . date('YmdHis') . '.xls';
    
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Hitung statistik
    $total_invited = count($data);
    $total_attended = count(array_filter($data, fn($d) => $d['status'] === 'Hadir'));
    $percentage = $total_invited > 0 ? round(($total_attended / $total_invited) * 100, 2) : 0;
    
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <style>
            body { font-family: Arial, sans-serif; }
            .header { margin-bottom: 20px; }
            .header h2 { color: #333; margin-bottom: 10px; }
            .info-table { margin-bottom: 20px; border-collapse: collapse; }
            .info-table td { padding: 5px 10px; }
            .info-table td:first-child { font-weight: bold; width: 150px; }
            .data-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            .data-table th { background-color: #3b82f6; color: white; padding: 10px; border: 1px solid #ddd; }
            .data-table td { padding: 8px; border: 1px solid #ddd; }
            .data-table tr:nth-child(even) { background-color: #f8f9fa; }
            .stats { margin-top: 20px; padding: 15px; background-color: #f0f8ff; border-left: 4px solid #3b82f6; }
            .hadir { color: green; font-weight: bold; }
            .belum { color: red; }
        </style>
    </head>
    <body>
        <div class="header">
            <h2>LAPORAN KEHADIRAN ACARA</h2>
        </div>
        
        <table class="info-table">
            <tr>
                <td>Nama Acara</td>
                <td>: <?= htmlspecialchars($event['event_name']) ?></td>
            </tr>
            <tr>
                <td>Tanggal</td>
                <td>: <?= formatTanggalIndo($event['event_date']) ?></td>
            </tr>
            <tr>
                <td>Waktu</td>
                <td>: <?= date('H:i', strtotime($event['event_time'])) ?> WIB</td>
            </tr>
            <tr>
                <td>Lokasi</td>
                <td>: <?= htmlspecialchars($event['event_location']) ?></td>
            </tr>
            <tr>
                <td>Dicetak</td>
                <td>: <?= date('d/m/Y H:i:s') ?></td>
            </tr>
        </table>
        
        <div class="stats">
            <strong>Statistik Kehadiran:</strong><br>
            Total Diundang: <?= $total_invited ?> | 
            Total Hadir: <?= $total_attended ?> | 
            Persentase: <?= $percentage ?>%
        </div>
        
        <table class="data-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode Undangan</th>
                    <th>Nama Tamu</th>
                    <th>Email</th>
                    <th>Telepon</th>
                    <th>Status</th>
                    <th>Waktu Check-in</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no = 1;
                foreach ($data as $row): 
                    $statusClass = $row['status'] === 'Hadir' ? 'hadir' : 'belum';
                ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars($row['invitation_code']) ?></td>
                    <td><?= htmlspecialchars($row['guest_name']) ?></td>
                    <td><?= htmlspecialchars($row['guest_email'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['guest_phone'] ?? '-') ?></td>
                    <td class="<?= $statusClass ?>"><?= $row['status'] ?></td>
                    <td>
                        <?= $row['checkin_time'] ? date('d/m/Y H:i:s', strtotime($row['checkin_time'])) : '-' ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div style="margin-top: 30px; font-size: 11px; color: #666;">
            <p>Laporan ini dibuat secara otomatis oleh Sistem Absensi Acara</p>
        </div>
    </body>
    </html>
    <?php
    exit;
}

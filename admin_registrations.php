<?php
/**
 * Halaman Admin - Kelola Pendaftaran Peserta
 * Approve/Reject pendaftaran peserta acara
 */

session_start();
require_once 'config.php';

// Cek login admin
checkAdminLogin();

$admin_id = $_SESSION['admin_id'];
$admin_name = $_SESSION['admin_name'] ?? 'Admin';

// Get filter status
$filter_status = $_GET['status'] ?? 'all';
$filter_event = $_GET['event'] ?? 'all';

// Build query
$where_clauses = [];
$params = [];
$types = '';

if ($filter_status !== 'all') {
    $where_clauses[] = "r.status = ?";
    $params[] = $filter_status;
    $types .= 's';
}

if ($filter_event !== 'all') {
    $where_clauses[] = "r.event_id = ?";
    $params[] = $filter_event;
    $types .= 'i';
}

$where_sql = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

// Get registrations with event info and attendance status
$query = "SELECT r.*, e.event_name as event_name, e.event_date as event_date, e.event_location as event_location,
          a.scan_time as check_in_time,
          CASE WHEN a.id IS NOT NULL THEN 1 ELSE 0 END as has_attended
          FROM registrations r
          JOIN events e ON r.event_id = e.id
          LEFT JOIN attendance a ON r.id = a.invitation_id AND a.source = 'registration'
          $where_sql
          ORDER BY r.registered_at DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$registrations = $stmt->get_result();

// Get statistics
$stats_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
    SUM(CASE WHEN status = 'approved' AND EXISTS(SELECT 1 FROM attendance a WHERE a.invitation_id = registrations.id AND a.source = 'registration') THEN 1 ELSE 0 END) as attended
    FROM registrations";
$stats = $conn->query($stats_query)->fetch_assoc();

// Get events for filter
$events = $conn->query("SELECT id, event_name, event_date FROM events ORDER BY event_date DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pendaftaran Peserta</title>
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
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .header {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .header h1 {
            color: #1e40af;
            font-size: 28px;
        }
        
        .btn {
            padding: 10px 20px;
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-block;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .stat-card h3 {
            color: #6b7280;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .stat-card .number {
            font-size: 36px;
            font-weight: 700;
            color: #1e40af;
        }
        
        .stat-card.pending .number { color: #f59e0b; }
        .stat-card.approved .number { color: #10b981; }
        .stat-card.rejected .number { color: #ef4444; }
        
        .filters {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .filters select {
            padding: 10px 15px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 14px;
        }
        
        .table-container {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #f3f4f6;
        }
        
        th {
            background: #f9fafb;
            font-weight: 600;
            color: #374151;
            position: sticky;
            top: 0;
        }
        
        tr:hover {
            background: #f9fafb;
        }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }
        
        .status-approved {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-rejected {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .actions {
            display: flex;
            gap: 8px;
        }
        
        .btn-small {
            padding: 6px 12px;
            font-size: 12px;
            border-radius: 6px;
        }
        
        .btn-approve {
            background: #10b981;
        }
        
        .btn-approve:hover {
            background: #059669;
        }
        
        .btn-reject {
            background: #ef4444;
        }
        
        .btn-reject:hover {
            background: #dc2626;
        }
        
        .btn-view {
            background: #3b82f6;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6b7280;
        }
        
        .empty-state-icon {
            font-size: 64px;
            margin-bottom: 20px;
        }
        
        /* Modal */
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
            max-width: 500px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .modal-header {
            margin-bottom: 20px;
        }
        
        .modal-header h2 {
            color: #1e40af;
        }
        
        .modal-body {
            margin-bottom: 20px;
        }
        
        .detail-row {
            margin-bottom: 15px;
        }
        
        .detail-row label {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 5px;
        }
        
        .detail-row .value {
            color: #6b7280;
        }
        
        textarea {
            width: 100%;
            padding: 10px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-family: inherit;
            resize: vertical;
        }
        
        .modal-footer {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
        
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                align-items: stretch;
            }
            
            .table-container {
                padding: 10px;
            }
            
            table {
                font-size: 14px;
            }
            
            th, td {
                padding: 8px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div>
                <h1>📋 Kelola Pendaftaran</h1>
                <p style="color: #6b7280; margin-top: 5px;">Setujui atau tolak pendaftaran peserta</p>
            </div>
            <div>
                <a href="menu.php" class="btn btn-secondary">← Kembali ke Menu</a>
            </div>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Pendaftaran</h3>
                <div class="number"><?php echo $stats['total']; ?></div>
            </div>
            <div class="stat-card pending">
                <h3>Menunggu Persetujuan</h3>
                <div class="number"><?php echo $stats['pending']; ?></div>
            </div>
            <div class="stat-card approved">
                <h3>Disetujui</h3>
                <div class="number"><?php echo $stats['approved']; ?></div>
            </div>
            <div class="stat-card" style="border-left: 4px solid #3b82f6;">
                <h3>Sudah Hadir</h3>
                <div class="number" style="color: #3b82f6;"><?php echo $stats['attended']; ?></div>
            </div>
            <div class="stat-card rejected">
                <h3>Ditolak</h3>
                <div class="number"><?php echo $stats['rejected']; ?></div>
            </div>
        </div>
        
        <div class="filters">
            <strong>Filter:</strong>
            <select id="statusFilter" onchange="applyFilters()">
                <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>>Semua Status</option>
                <option value="pending" <?php echo $filter_status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="approved" <?php echo $filter_status === 'approved' ? 'selected' : ''; ?>>Disetujui</option>
                <option value="rejected" <?php echo $filter_status === 'rejected' ? 'selected' : ''; ?>>Ditolak</option>
            </select>
            
            <select id="eventFilter" onchange="applyFilters()">
                <option value="all" <?php echo $filter_event === 'all' ? 'selected' : ''; ?>>Semua Acara</option>
                <?php 
                $events->data_seek(0);
                while ($event = $events->fetch_assoc()): 
                ?>
                    <option value="<?php echo $event['id']; ?>" <?php echo $filter_event == $event['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($event['event_name']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        
        <div class="table-container">
            <?php if ($registrations->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal Daftar</th>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Acara</th>
                            <th>Status</th>
                            <th>Kehadiran</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($reg = $registrations->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('d/m/Y H:i', strtotime($reg['registered_at'])); ?></td>
                                <td><strong><?php echo htmlspecialchars($reg['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($reg['email']); ?></td>
                                <td>
                                    <?php echo htmlspecialchars($reg['event_name']); ?>
                                    <br>
                                    <small style="color: #6b7280;">
                                        <?php echo date('d M Y', strtotime($reg['event_date'])); ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $reg['status']; ?>">
                                        <?php 
                                        echo $reg['status'] === 'pending' ? '⏳ Pending' : 
                                            ($reg['status'] === 'approved' ? '✅ Disetujui' : '❌ Ditolak'); 
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($reg['status'] === 'approved'): ?>
                                        <?php if ($reg['has_attended']): ?>
                                            <span class="status-badge" style="background: #d1fae5; color: #047857;">
                                                ✓ Hadir
                                            </span>
                                            <br>
                                            <small style="color: #6b7280; font-size: 11px;">
                                                <?php echo date('d/m/Y H:i', strtotime($reg['check_in_time'])); ?>
                                            </small>
                                        <?php else: ?>
                                            <span class="status-badge" style="background: #fee2e2; color: #dc2626;">
                                                ○ Belum Hadir
                                            </span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color: #9ca3af;">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="actions">
                                        <button class="btn btn-small btn-view" onclick="viewDetail(<?php echo $reg['id']; ?>)">
                                            👁️ Detail
                                        </button>
                                        <?php if ($reg['status'] === 'pending'): ?>
                                            <button class="btn btn-small btn-approve" onclick="approveRegistration(<?php echo $reg['id']; ?>)">
                                                ✅ Setujui
                                            </button>
                                            <button class="btn btn-small btn-reject" onclick="showRejectModal(<?php echo $reg['id']; ?>)">
                                                ❌ Tolak
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📭</div>
                    <h3>Tidak Ada Pendaftaran</h3>
                    <p>Belum ada pendaftaran peserta untuk filter yang dipilih.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Modal Detail -->
    <div id="detailModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Detail Pendaftaran</h2>
            </div>
            <div class="modal-body" id="detailContent">
                <!-- Content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal('detailModal')">Tutup</button>
            </div>
        </div>
    </div>
    
    <!-- Modal Reject -->
    <div id="rejectModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Tolak Pendaftaran</h2>
            </div>
            <div class="modal-body">
                <label>Alasan Penolakan:</label>
                <textarea id="rejectionReason" rows="4" placeholder="Masukkan alasan penolakan..."></textarea>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal('rejectModal')">Batal</button>
                <button class="btn btn-reject" onclick="confirmReject()">Tolak Pendaftaran</button>
            </div>
        </div>
    </div>
    
    <script>
        let selectedRegistrationId = null;
        
        function applyFilters() {
            const status = document.getElementById('statusFilter').value;
            const event = document.getElementById('eventFilter').value;
            window.location.href = `admin_registrations.php?status=${status}&event=${event}`;
        }
        
        function viewDetail(id) {
            fetch(`get_registration_detail.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const reg = data.registration;
                        document.getElementById('detailContent').innerHTML = `
                            <div class="detail-row">
                                <label>Nama:</label>
                                <div class="value">${reg.name}</div>
                            </div>
                            <div class="detail-row">
                                <label>Email:</label>
                                <div class="value">${reg.email}</div>
                            </div>
                            <div class="detail-row">
                                <label>Telepon:</label>
                                <div class="value">${reg.phone || '-'}</div>
                            </div>
                            <div class="detail-row">
                                <label>Alamat:</label>
                                <div class="value">${reg.address || '-'}</div>
                            </div>
                            <div class="detail-row">
                                <label>Acara:</label>
                                <div class="value">${reg.event_name}</div>
                            </div>
                            <div class="detail-row">
                                <label>Tanggal Acara:</label>
                                <div class="value">${reg.event_date}</div>
                            </div>
                            <div class="detail-row">
                                <label>Lokasi:</label>
                                <div class="value">${reg.event_location}</div>
                            </div>
                            <div class="detail-row">
                                <label>Catatan:</label>
                                <div class="value">${reg.notes || '-'}</div>
                            </div>
                            <div class="detail-row">
                                <label>Status:</label>
                                <div class="value">
                                    <span class="status-badge status-${reg.status}">
                                        ${reg.status === 'pending' ? '⏳ Pending' : 
                                          (reg.status === 'approved' ? '✅ Disetujui' : '❌ Ditolak')}
                                    </span>
                                </div>
                            </div>
                            ${reg.rejection_reason ? `
                                <div class="detail-row">
                                    <label>Alasan Penolakan:</label>
                                    <div class="value">${reg.rejection_reason}</div>
                                </div>
                            ` : ''}
                        `;
                        showModal('detailModal');
                    }
                });
        }
        
        function approveRegistration(id) {
            if (confirm('Setujui pendaftaran ini? Ticket akan dikirim ke email peserta.')) {
                fetch('approve_registration.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({action: 'approve', id: id})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Pendaftaran disetujui! Ticket telah dikirim.');
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
            }
        }
        
        function showRejectModal(id) {
            selectedRegistrationId = id;
            document.getElementById('rejectionReason').value = '';
            showModal('rejectModal');
        }
        
        function confirmReject() {
            const reason = document.getElementById('rejectionReason').value.trim();
            if (!reason) {
                alert('Mohon masukkan alasan penolakan!');
                return;
            }
            
            fetch('approve_registration.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    action: 'reject', 
                    id: selectedRegistrationId,
                    reason: reason
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Pendaftaran ditolak.');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            });
        }
        
        function showModal(id) {
            document.getElementById(id).classList.add('show');
        }
        
        function closeModal(id) {
            document.getElementById(id).classList.remove('show');
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('show');
            }
        }
    </script>
</body>
</html>

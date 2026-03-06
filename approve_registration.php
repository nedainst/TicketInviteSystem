<?php
/**
 * API untuk Approve/Reject Pendaftaran
 * Mengirim email undangan setelah approve
 */

// Disable error display
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Start output buffering to catch any errors
ob_start();

// Start session first
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config.php';
require_once 'EmailService.php';

// Clear any output and set JSON header
ob_end_clean();
header('Content-Type: application/json; charset=utf-8');

// Cek login admin
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$admin_id = $_SESSION['admin_id'];

// Get JSON input
$raw_input = file_get_contents('php://input');
$input = json_decode($raw_input, true);

// Fallback to POST if JSON decode fails
if ($input === null) {
    $input = $_POST;
}

$action = $input['action'] ?? '';
$id = filter_var($input['id'] ?? 0, FILTER_VALIDATE_INT);

if (!$id || !in_array($action, ['approve', 'reject'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

try {
    // Get registration details
    $stmt = $conn->prepare("SELECT r.*, e.event_name as event_name, e.event_date as event_date, 
                            e.event_location as event_location, e.event_description as event_description
                            FROM registrations r
                            JOIN events e ON r.event_id = e.id
                            WHERE r.id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Registration not found']);
        exit();
    }
    
    $registration = $result->fetch_assoc();
    
    if ($action === 'approve') {
        // Gunakan QR code yang sudah ada atau generate baru jika tidak ada
        $qr_code = !empty($registration['qr_code']) ? $registration['qr_code'] : 'REG-' . $id . '-' . time();
        
        // Update status to approved
        $update_stmt = $conn->prepare("UPDATE registrations 
                                       SET status = 'approved', 
                                           approved_at = NOW(), 
                                           approved_by = ?,
                                           qr_code = ?,
                                           invitation_sent = 1
                                       WHERE id = ?");
        $update_stmt->bind_param("isi", $admin_id, $qr_code, $id);
        $update_stmt->execute();
        
        // Generate QR Code Image
        $qr_image_path = '';
        if (file_exists('generate_qr_image.php')) {
            require_once 'generate_qr_image.php';
            try {
                $qr_image_path = generateQRCode($qr_code);
            } catch (Exception $e) {
                // QR generation failed, continue without it
            }
        }
        
        // Send invitation email
        try {
            $emailService = new EmailService();
        
        $subject = "Undangan Acara: " . $registration['event_name'];
        
        $invitation_link = "http://" . $_SERVER['HTTP_HOST'] . "/e_invite/registration_status.php?code=" . urlencode($qr_code);
        
        $body = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
            <div style='background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%); padding: 30px; text-align: center; color: white;'>
                <h1 style='margin: 0;'>🎉 Pendaftaran Anda Disetujui!</h1>
            </div>
            
            <div style='padding: 30px; background: #f9fafb;'>
                <p style='font-size: 16px; color: #374151;'>Halo <strong>{$registration['name']}</strong>,</p>
                
                <p style='color: #6b7280;'>
                    Selamat! Pendaftaran Anda untuk mengikuti acara berikut telah disetujui:
                </p>
                
                <div style='background: white; padding: 20px; border-radius: 10px; margin: 20px 0; border-left: 4px solid #3b82f6;'>
                    <h2 style='color: #1e40af; margin-top: 0;'>{$registration['event_name']}</h2>
                    <p style='margin: 10px 0; color: #6b7280;'>
                        <strong>📅 Tanggal:</strong> " . date('d F Y', strtotime($registration['event_date'])) . "<br>
                        <strong>📍 Lokasi:</strong> {$registration['event_location']}<br>
                    </p>
                </div>
                
                <div style='text-align: center; margin: 30px 0;'>
                    <p style='color: #6b7280; margin-bottom: 15px;'>Kode QR Undangan Anda:</p>
                    <div style='background: white; padding: 20px; display: inline-block; border-radius: 10px;'>
                        <img src='cid:qr_code' alt='QR Code' style='width: 200px; height: 200px;'>
                    </div>
                    <p style='color: #6b7280; font-size: 14px; margin-top: 10px;'>
                        <strong>Kode:</strong> {$qr_code}
                    </p>
                </div>
                
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='{$invitation_link}' 
                       style='background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); 
                              color: white; 
                              padding: 15px 30px; 
                              text-decoration: none; 
                              border-radius: 10px; 
                              display: inline-block;
                              font-weight: bold;'>
                        📱 Lihat Undangan Online
                    </a>
                </div>
                
                <div style='background: #fef3c7; padding: 15px; border-radius: 8px; border-left: 4px solid #f59e0b;'>
                    <p style='margin: 0; color: #92400e;'>
                        <strong>ℹ️ Penting:</strong> Tunjukkan kode QR ini saat check-in di acara.
                    </p>
                </div>
            </div>
            
            <div style='background: #374151; padding: 20px; text-align: center; color: white; font-size: 12px;'>
                <p style='margin: 0;'>Terima kasih atas partisipasi Anda!</p>
            </div>
        </div>
        ";
        
        $attachments = [];
        if (!empty($qr_image_path) && file_exists($qr_image_path)) {
            $attachments = [
                [
                    'path' => $qr_image_path,
                    'name' => 'invitation-qr.png',
                    'cid' => 'qr_code'
                ]
            ];
        }
        
        if ($emailService->send($registration['email'], $subject, $body, $attachments)) {
            // Log activity
            if (class_exists('Logger')) {
                Logger::activity("Admin {$admin_id} approved registration {$id} and sent invitation to {$registration['email']}");
            }
            
            echo json_encode([
                'success' => true, 
                'message' => 'Pendaftaran disetujui dan email undangan terkirim'
            ]);
        } else {
            // Email failed but registration approved
            echo json_encode([
                'success' => true, 
                'message' => 'Pendaftaran disetujui, namun email gagal dikirim'
            ]);
        }
        
        } catch (Exception $email_error) {
            // Email service failed, but registration is approved
            echo json_encode([
                'success' => true,
                'message' => 'Pendaftaran disetujui, namun terjadi error saat mengirim email: ' . $email_error->getMessage()
            ]);
        }
        
    } elseif ($action === 'reject') {
        $reason = $input['reason'] ?? 'Tidak ada alasan yang diberikan';
        
        // Update status to rejected
        $update_stmt = $conn->prepare("UPDATE registrations 
                                       SET status = 'rejected', 
                                           rejection_reason = ?,
                                           approved_by = ?
                                       WHERE id = ?");
        $update_stmt->bind_param("sii", $reason, $admin_id, $id);
        $update_stmt->execute();
        
        // Send rejection email
        $emailService = new EmailService();
        
        $subject = "Pemberitahuan Pendaftaran Acara: " . $registration['event_name'];
        
        $body = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
            <div style='background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); padding: 30px; text-align: center; color: white;'>
                <h1 style='margin: 0;'>📋 Pemberitahuan Pendaftaran</h1>
            </div>
            
            <div style='padding: 30px; background: #f9fafb;'>
                <p style='font-size: 16px; color: #374151;'>Halo <strong>{$registration['name']}</strong>,</p>
                
                <p style='color: #6b7280;'>
                    Terima kasih atas minat Anda untuk mengikuti acara <strong>{$registration['event_name']}</strong>.
                </p>
                
                <p style='color: #6b7280;'>
                    Mohon maaf, saat ini kami tidak dapat menyetujui pendaftaran Anda karena:
                </p>
                
                <div style='background: #fee2e2; padding: 20px; border-radius: 10px; margin: 20px 0; border-left: 4px solid #ef4444;'>
                    <p style='color: #991b1b; margin: 0;'>{$reason}</p>
                </div>
                
                <p style='color: #6b7280;'>
                    Jika Anda memiliki pertanyaan, silakan hubungi kami.
                </p>
            </div>
            
            <div style='background: #374151; padding: 20px; text-align: center; color: white; font-size: 12px;'>
                <p style='margin: 0;'>Terima kasih atas pengertian Anda.</p>
            </div>
        </div>
        ";
        
        $emailService->send($registration['email'], $subject, $body);
        
        // Log activity
        if (class_exists('Logger')) {
            Logger::activity("Admin {$admin_id} rejected registration {$id}");
        }
        
        echo json_encode(['success' => true, 'message' => 'Pendaftaran ditolak']);
    }
    
} catch (Exception $e) {
    error_log("Approve/Reject Registration Error: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'System error occurred',
        'debug' => $e->getMessage()
    ]);
}
?>

<?php
/**
 * Send Invitation via Email with PDF Attachment
 */

require_once 'config.php';

// Response handler
function sendResponse($success, $message, $data = []) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

// Cek method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Invalid request method');
}

// Ambil data dari POST
$invitation_code = $_POST['code'] ?? '';
$recipient_email = $_POST['email'] ?? '';
$recipient_name = $_POST['name'] ?? '';

// Validasi input
if (empty($invitation_code)) {
    sendResponse(false, 'Kode undangan tidak boleh kosong');
}

if (empty($recipient_email)) {
    sendResponse(false, 'Email penerima tidak boleh kosong');
}

if (!filter_var($recipient_email, FILTER_VALIDATE_EMAIL)) {
    sendResponse(false, 'Format email tidak valid');
}

// Ambil data undangan
$conn = getConnection();
$code_normalized = strtoupper(trim($invitation_code));
$code_escaped = $conn->real_escape_string($code_normalized);

$query = "SELECT i.*, e.event_name, e.event_date, e.event_time, e.event_location, e.event_description
          FROM invitations i
          JOIN events e ON i.event_id = e.id
          WHERE UPPER(i.invitation_code) = '$code_escaped'";

$result = $conn->query($query);

if (!$result || $result->num_rows === 0) {
    $conn->close();
    sendResponse(false, 'Undangan tidak ditemukan');
}

$data = $result->fetch_assoc();
$conn->close();

// Generate PDF menggunakan browser print (simpan HTML yang bisa di-print)
$pdf_filename = 'undangan_' . $data['invitation_code'] . '.pdf';
$pdf_url = BASE_URL . "generate_invitation_pdf.php?code=" . urlencode($data['invitation_code']);
$qr_image_url = BASE_URL . "generate_qr_image.php?code=" . urlencode($data['invitation_code']);

// Karena PHPMailer belum terinstall, gunakan Gmail compose dengan download PDF
$gmail_subject = "Undangan: " . $data['event_name'];

// Buat body email yang informatif
$gmail_body = "Halo " . ($recipient_name ?: $data['guest_name']) . ",\n\n";
$gmail_body .= "Anda diundang untuk menghadiri:\n\n";
$gmail_body .= "📋 Acara: " . $data['event_name'] . "\n";
$gmail_body .= "👤 Nama: " . $data['guest_name'] . "\n";
$gmail_body .= "📅 Tanggal: " . formatTanggalIndo($data['event_date']) . "\n";
$gmail_body .= "🕐 Waktu: " . date('H:i', strtotime($data['event_time'])) . " WIB\n";
$gmail_body .= "📍 Lokasi: " . $data['event_location'] . "\n";
$gmail_body .= "🎫 Kode: " . $data['invitation_code'] . "\n\n";
$gmail_body .= "Detail lengkap undangan:\n" . BASE_URL . "my_invitation.php?code=" . urlencode($data['invitation_code']) . "\n\n";
$gmail_body .= "QR Code untuk check-in:\n" . $qr_image_url . "\n\n";
$gmail_body .= "Harap tunjukkan QR code saat check-in di acara.";

$gmail_link = "https://mail.google.com/mail/?view=cm&fs=1&to=" . urlencode($recipient_email) . "&su=" . urlencode($gmail_subject) . "&body=" . urlencode($gmail_body);

sendResponse(true, 'Gmail compose akan terbuka. PDF undangan tersedia untuk di-download.', [
    'action' => 'open_gmail',
    'gmail_url' => $gmail_link,
    'pdf_url' => $pdf_url,
    'qr_url' => $qr_image_url,
    'download_pdf' => true
]);

// Implementasi dengan PHPMailer (jika tersedia)
try {
    require_once __DIR__ . '/phpmailer/PHPMailer.php';
    require_once __DIR__ . '/phpmailer/SMTP.php';
    require_once __DIR__ . '/phpmailer/Exception.php';
    
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    
    // Server settings
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com'; // Sesuaikan dengan SMTP server
    $mail->SMTPAuth = true;
    $mail->Username = 'your-email@gmail.com'; // Sesuaikan
    $mail->Password = 'your-app-password'; // Sesuaikan
    $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    $mail->CharSet = 'UTF-8';
    
    // Recipients
    $mail->setFrom('noreply@yourdomain.com', 'E-Invitation System');
    $mail->addAddress($recipient_email, $recipient_name ?: $data['guest_name']);
    
    // Content
    $mail->isHTML(true);
    $mail->Subject = 'Undangan: ' . $data['event_name'];
    
    $body = "<html><body style='font-family: Arial, sans-serif;'>";
    $body .= "<h2 style='color: #3b82f6;'>Undangan Digital</h2>";
    $body .= "<p>Halo <strong>" . e($data['guest_name']) . "</strong>,</p>";
    $body .= "<p>Anda diundang untuk menghadiri:</p>";
    $body .= "<div style='background: #f8f9fa; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
    $body .= "<h3 style='color: #333; margin-top: 0;'>" . e($data['event_name']) . "</h3>";
    $body .= "<p><strong>📅 Tanggal:</strong> " . formatTanggalIndo($data['event_date']) . "</p>";
    $body .= "<p><strong>🕐 Waktu:</strong> " . date('H:i', strtotime($data['event_time'])) . " WIB</p>";
    $body .= "<p><strong>📍 Lokasi:</strong> " . e($data['event_location']) . "</p>";
    $body .= "<p><strong>🎫 Kode:</strong> <code style='background: #fff; padding: 5px 10px; border-radius: 5px;'>" . e($data['invitation_code']) . "</code></p>";
    $body .= "</div>";
    $body .= "<p>Undangan lengkap terlampir dalam file PDF.</p>";
    $body .= "<p><strong>QR Code Check-in:</strong></p>";
    $body .= "<img src='" . $qr_image_url . "' alt='QR Code' style='max-width: 250px; border: 2px solid #3b82f6; border-radius: 10px; padding: 10px;'>";
    $body .= "<p style='color: #666; font-size: 12px; margin-top: 30px; border-top: 1px solid #e0e0e0; padding-top: 20px;'>";
    $body .= "Undangan ini bersifat personal dan tidak dapat dialihkan.<br>";
    $body .= "Harap tunjukkan undangan atau QR code saat check-in.";
    $body .= "</p>";
    $body .= "</body></html>";
    
    $mail->Body = $body;
    $mail->AltBody = strip_tags($body);
    
    // Generate PDF content (simplified HTML version)
    $pdf_content = generatePDFContent($data, $qr_image_url);
    $temp_file = sys_get_temp_dir() . '/' . $pdf_filename;
    file_put_contents($temp_file, $pdf_content);
    
    // Attach PDF
    $mail->addAttachment($temp_file, $pdf_filename, 'base64', 'application/pdf');
    
    // Send email
    $mail->send();
    
    // Delete temp file
    unlink($temp_file);
    
    sendResponse(true, 'Email berhasil dikirim ke ' . $recipient_email, [
        'recipient' => $recipient_email
    ]);
    
} catch (Exception $e) {
    sendResponse(false, 'Gagal mengirim email: ' . $mail->ErrorInfo);
}

function generatePDFContent($data, $qr_url) {
    ob_start();
    include 'generate_invitation_pdf.php';
    return ob_get_clean();
}
?>
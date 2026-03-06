<?php
/**
 * Generate QR Code Image untuk Email
 * Menggunakan Google Charts API untuk generate QR code
 */

require_once 'config.php';

// Cek parameter code
if (!isset($_GET['code'])) {
    die('Missing code parameter');
}

$invitation_code = $_GET['code'];
$filename = 'qr_' . preg_replace('/[^a-zA-Z0-9]/', '_', $invitation_code) . '.png';
$filepath = QR_CODE_DIR . $filename;

// Cek apakah file sudah ada
if (file_exists($filepath)) {
    // Kirim file yang sudah ada
    header('Content-Type: image/png');
    readfile($filepath);
    exit;
}

// Generate QR code menggunakan QR Server API (gratis dan aktif)
$qr_url = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($invitation_code);

// Download QR code image
$qr_image_data = @file_get_contents($qr_url);

if ($qr_image_data === false) {
    // Fallback kedua: coba goqr.me API
    $qr_url_fallback = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&format=png&data=' . urlencode($invitation_code);
    $qr_image_data = @file_get_contents($qr_url_fallback);
    
    if ($qr_image_data === false) {
        // Jika masih gagal, buat placeholder image
        header('Content-Type: image/png');
        
        // Create simple placeholder image
        $img = imagecreate(300, 300);
        $bg = imagecolorallocate($img, 255, 255, 255);
        $text_color = imagecolorallocate($img, 0, 0, 0);
        imagestring($img, 5, 50, 140, 'QR Code: ' . $invitation_code, $text_color);
        imagepng($img);
        imagedestroy($img);
        exit;
    }
}

// Simpan ke file
file_put_contents($filepath, $qr_image_data);

// Kirim image
header('Content-Type: image/png');
echo $qr_image_data;
?>
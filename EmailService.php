<?php
/**
 * Email Service - Simplified Version
 * Menggunakan PHP mail() function
 * Tidak memerlukan PHPMailer
 */

class EmailService {
    private $config;
    private $logFile = 'logs/email_log.txt';
    
    public function __construct() {
        $this->config = $this->getEmailConfig();
        
        // Create logs directory if not exists
        if (!file_exists('logs')) {
            mkdir('logs', 0755, true);
        }
    }
    
    /**
     * Konfigurasi email
     */
    private function getEmailConfig() {
        return [
            'from_email' => 'noreply@einvite.com',
            'from_name' => 'Sistem Ticket Digital',
            'reply_to' => 'admin@einvite.com'
        ];
    }
    
    /**
     * Kirim email undangan
     */
    public function sendInvitationEmail($guestEmail, $guestName, $eventData, $invitationCode) {
        try {
            require_once 'config.php';
            
            $subject = '🎉 Ticket: ' . $eventData['event_name'];
            $invitationUrl = getBaseUrl() . 'guest_dashboard.php?code=' . $invitationCode;
            
            // Plain text version
            $message = $this->getInvitationTextVersion($guestName, $eventData, $invitationUrl, $invitationCode);
            
            // Email headers
            $headers = $this->getHeaders();
            
            // Send email
            $sent = mail($guestEmail, $subject, $message, $headers);
            
            // Log result
            $this->logEmail($guestEmail, $subject, $sent ? 'Success' : 'Failed');
            
            return $sent;
            
        } catch (Exception $e) {
            $this->logEmail($guestEmail, 'Invitation', 'Error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Kirim reminder H-3
     */
    public function sendReminderH3($guestEmail, $guestName, $eventData, $invitationCode) {
        try {
            require_once 'config.php';
            
            $subject = '⏰ Pengingat: ' . $eventData['event_name'] . ' - 3 Hari Lagi!';
            $invitationUrl = getBaseUrl() . 'guest_dashboard.php?code=' . $invitationCode;
            
            $message = $this->getReminderTextVersion($guestName, $eventData, $invitationUrl, 3);
            $headers = $this->getHeaders();
            
            $sent = mail($guestEmail, $subject, $message, $headers);
            $this->logEmail($guestEmail, $subject, $sent ? 'Success' : 'Failed');
            
            return $sent;
            
        } catch (Exception $e) {
            $this->logEmail($guestEmail, 'Reminder H-3', 'Error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Kirim reminder H-1
     */
    public function sendReminderH1($guestEmail, $guestName, $eventData, $invitationCode) {
        try {
            require_once 'config.php';
            
            $subject = '🔔 Besok: ' . $eventData['event_name'];
            $invitationUrl = getBaseUrl() . 'guest_dashboard.php?code=' . $invitationCode;
            
            $message = $this->getReminderTextVersion($guestName, $eventData, $invitationUrl, 1);
            $headers = $this->getHeaders();
            
            $sent = mail($guestEmail, $subject, $message, $headers);
            $this->logEmail($guestEmail, $subject, $sent ? 'Success' : 'Failed');
            
            return $sent;
            
        } catch (Exception $e) {
            $this->logEmail($guestEmail, 'Reminder H-1', 'Error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get email headers
     */
    private function getHeaders() {
        $headers = [];
        $headers[] = 'From: ' . $this->config['from_name'] . ' <' . $this->config['from_email'] . '>';
        $headers[] = 'Reply-To: ' . $this->config['reply_to'];
        $headers[] = 'X-Mailer: PHP/' . phpversion();
        $headers[] = 'MIME-Version: 1.0';
        $headers[] = 'Content-Type: text/plain; charset=UTF-8';
        
        return implode("\r\n", $headers);
    }
    
    /**
    * Template text untuk undangan
     */
    private function getInvitationTextVersion($guestName, $eventData, $invitationUrl, $invitationCode) {
        require_once 'config.php';
        
        $eventDate = formatTanggalIndo($eventData['event_date']);
        $eventTime = date('H:i', strtotime($eventData['event_time'])) . ' WIB';
        
        return "
╔══════════════════════════════════════════════════════════════════╗
║                       🎉 TICKET ACARA 🎉                        ║
╚══════════════════════════════════════════════════════════════════╝

Kepada Yth.
{$guestName}

Dengan hormat,
Kami mengundang Anda untuk hadir dalam acara:

╔══════════════════════════════════════════════════════════════════╗
║  ACARA    : {$eventData['event_name']}
║  TANGGAL  : {$eventDate}
║  WAKTU    : {$eventTime}
║  LOKASI   : {$eventData['event_location']}
╚══════════════════════════════════════════════════════════════════╝

🎫 KODE TICKET: {$invitationCode}

📱 AKSES TICKET DIGITAL:
{$invitationUrl}

✅ Fitur Ticket Digital:
    • Lihat detail acara lengkap
    • QR Code untuk check-in
    • Share ke teman/keluarga
    • Update acara real-time

💡 CARA CHECK-IN DI ACARA:
1. Buka link undangan di atas
2. Tunjukkan QR Code ke scanner
3. Atau input kode secara manual
4. Check-in selesai!

════════════════════════════════════════════════════════════════════

Kehadiran Anda sangat berarti bagi kami.
Terima kasih.

Salam hangat,
Tim Penyelenggara

════════════════════════════════════════════════════════════════════
Email ini dikirim otomatis oleh Sistem Ticket Digital
Untuk pertanyaan, hubungi: {$this->config['reply_to']}
";
    }
    
    /**
     * Template text untuk reminder
     */
    private function getReminderTextVersion($guestName, $eventData, $invitationUrl, $days) {
        require_once 'config.php';
        
        $eventDate = formatTanggalIndo($eventData['event_date']);
        $eventTime = date('H:i', strtotime($eventData['event_time'])) . ' WIB';
        $daysText = $days == 3 ? '3 HARI LAGI' : 'BESOK';
        $emoji = $days == 3 ? '⏰' : '🔔';
        
          return "
╔══════════════════════════════════════════════════════════════════╗
║              {$emoji} PENGINGAT - {$daysText} {$emoji}                    ║
╚══════════════════════════════════════════════════════════════════╝

Halo {$guestName},

Ini adalah pengingat bahwa acara berikut akan segera berlangsung:

╔══════════════════════════════════════════════════════════════════╗
║  ACARA    : {$eventData['event_name']}
║  TANGGAL  : {$eventDate}
║  WAKTU    : {$eventTime}
║  LOKASI   : {$eventData['event_location']}
║  HITUNGAN : {$daysText}!
╚══════════════════════════════════════════════════════════════════╝

📱 AKSES TICKET:
{$invitationUrl}

✅ PERSIAPAN SEBELUM ACARA:
    • Simpan QR Code ticket Anda
    • Catat alamat lokasi acara
    • Siapkan keperluan yang dibutuhkan
    • Datang 15 menit lebih awal

💡 TIPS CHECK-IN CEPAT:
    • Screenshot QR Code untuk offline akses
    • Pastikan HP terisi penuh
    • Siapkan kode ticket jika perlu

════════════════════════════════════════════════════════════════====

Kami menunggu kehadiran Anda!

Salam,
Tim Penyelenggara

════════════════════════════════════════════════════════════════====
Email pengingat otomatis - {$days} hari sebelum acara
Pertanyaan? Email: {$this->config['reply_to']}
";
    }
    
    /**
     * Log email activity
     */
    private function logEmail($recipient, $subject, $status) {
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[$timestamp] To: $recipient | Subject: $subject | Status: $status\n";
        
        @file_put_contents($this->logFile, $logEntry, FILE_APPEND);
    }
    
    /**
     * Test email configuration
     */
    public function testEmail($testEmail) {
        $subject = 'Test Email - Sistem Undangan Digital';
        $message = "
╔══════════════════════════════════════════════════════════════════╗
║                      TEST EMAIL SUCCESS                          ║
╚══════════════════════════════════════════════════════════════════╝

Selamat!
Email sistem bekerja dengan baik.

Timestamp: " . date('Y-m-d H:i:s') . "
Server: " . ($_SERVER['SERVER_NAME'] ?? 'localhost') . "

Sistem siap mengirim undangan dan reminder.
";
        
        $headers = $this->getHeaders();
        $sent = mail($testEmail, $subject, $message, $headers);
        
        $this->logEmail($testEmail, $subject, $sent ? 'Test Success' : 'Test Failed');
        
        return $sent;
    }
}
?>

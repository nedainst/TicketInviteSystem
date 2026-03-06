<?php
/**
 * Konfigurasi Database untuk Sistem Absensi Acara
 * Sesuaikan dengan pengaturan database Anda
 */

// Session Configuration
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0); // Set to 1 in production with HTTPS
    ini_set('session.cookie_samesite', 'Strict');
    session_start();
}

// Autoload Helper Classes
spl_autoload_register(function ($class) {
    $file = __DIR__ . '/helpers/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// Konfigurasi Database
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'event_attendance');

// Membuat koneksi ke database (MySQLi)
function getConnection() {
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        // Cek koneksi
        if ($conn->connect_error) {
            throw new Exception("Koneksi database gagal: " . $conn->connect_error);
        }
        
        // Set charset ke utf8mb4
        $conn->set_charset("utf8mb4");
        
        return $conn;
    } catch (Exception $e) {
        die("Error: " . $e->getMessage());
    }
}

// Buat koneksi MySQLi global untuk kompatibilitas
$conn = getConnection();

// Koneksi PDO untuk fitur modern
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Error koneksi PDO: " . $e->getMessage());
}

// Base URL otomatis - menyesuaikan dengan domain/IP yang diakses
function getBaseUrl() {
    // Check if running from CLI
    if (php_sapi_name() === 'cli') {
        // Default URL untuk CLI/cron jobs
        return 'http://localhost/e_invite/';
    }
    
    // Deteksi protokol (HTTP atau HTTPS)
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || ($_SERVER['SERVER_PORT'] ?? 80) == 443) ? 'https' : 'http';
    
    // Ambil host (domain atau IP)
    $host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
    
    // Ambil path folder dari SCRIPT_NAME
    $scriptPath = $_SERVER['SCRIPT_NAME'] ?? '';
    $path = dirname($scriptPath);
    
    // Normalisasi path
    $path = str_replace('\\', '/', $path);
    $path = rtrim($path, '/') . '/';
    
    // Jika di root, set ke /
    if ($path === '//') {
        $path = '/';
    }
    
    return $protocol . '://' . $host . $path;
}

define('BASE_URL', getBaseUrl());

// Folder untuk menyimpan QR Code
define('QR_CODE_DIR', __DIR__ . '/qrcodes/');
define('QR_CODE_URL', BASE_URL . 'qrcodes/');

// Buat folder qrcodes jika belum ada
if (!file_exists(QR_CODE_DIR)) {
    mkdir(QR_CODE_DIR, 0755, true);
}

// Fungsi untuk generate kode unik
function generateUniqueCode($length = 12) {
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $code = '';
    $max = strlen($characters) - 1;
    
    for ($i = 0; $i < $length; $i++) {
        $code .= $characters[rand(0, $max)];
    }
    
    return $code . time();
}

// Fungsi untuk format tanggal Indonesia
function formatTanggalIndo($date) {
    $bulan = array(
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    );
    
    $split = explode('-', $date);
    return $split[2] . ' ' . $bulan[(int)$split[1]] . ' ' . $split[0];
}

// Fungsi untuk escape HTML
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// Fungsi untuk cek login admin
function checkAdminLogin() {
    if (!isset($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
}

// Fungsi untuk cek permission berdasarkan role
function checkPermission($requiredRole = 'operator') {
    if (!isset($_SESSION['admin_role'])) {
        return false;
    }
    
    $roles = ['operator' => 1, 'admin' => 2, 'super_admin' => 3];
    $userLevel = $roles[$_SESSION['admin_role']] ?? 0;
    $requiredLevel = $roles[$requiredRole] ?? 0;
    
    return $userLevel >= $requiredLevel;
}

// Fungsi untuk log aktivitas admin
function logActivity($pdo, $admin_id, $action, $description, $ip_address = null) {
    try {
        if ($ip_address === null) {
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (admin_id, action, description, ip_address) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$admin_id, $action, $description, $ip_address]);
    } catch (PDOException $e) {
        // Silent fail untuk log
        error_log("Log activity failed: " . $e->getMessage());
    }
}

// Fungsi untuk kirim email
function sendEmail($to, $subject, $body, $altBody = '') {
    // Ini akan diimplementasikan dengan PHPMailer
    // Untuk sementara return true
    return true;
}

// Set timezone
date_default_timezone_set('Asia/Jakarta');
?>

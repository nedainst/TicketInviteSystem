<?php
// Script untuk install tabel registrations
$host = 'localhost';
$user = 'root';
$pass = '';
$db = 'event_attendance';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $sql = file_get_contents('REGISTRATION_UPDATE.sql');
    $pdo->exec($sql);
    echo "✅ Tabel registrations berhasil dibuat!\n";
} catch(Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>

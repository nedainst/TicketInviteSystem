<?php
require_once 'config.php';

$conn = getConnection();
$result = $conn->query("DESCRIBE attendance");

echo "Struktur tabel attendance:\n";
echo str_repeat("-", 50) . "\n";
while ($row = $result->fetch_assoc()) {
    echo $row['Field'] . " - " . $row['Type'] . "\n";
}

// Cek apakah kolom source ada
$check_source = $conn->query("SHOW COLUMNS FROM attendance LIKE 'source'");
if ($check_source->num_rows == 0) {
    echo "\n\nKolom 'source' TIDAK ADA. Menambahkan kolom...\n";
    $conn->query("ALTER TABLE attendance ADD COLUMN source ENUM('invitation', 'registration') DEFAULT 'invitation' AFTER scan_time");
    echo "Kolom 'source' berhasil ditambahkan!\n";
} else {
    echo "\n\nKolom 'source' sudah ada.\n";
}

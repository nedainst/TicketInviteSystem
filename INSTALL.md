# 🚀 PETUNJUK INSTALASI CEPAT

## Langkah 1: Setup Database

1. Buka **phpMyAdmin** atau MySQL client Anda
2. Buat database baru dengan nama: `event_attendance`
3. Pilih database tersebut
4. Klik tab **Import** atau **SQL**
5. Copy semua isi dari file `database.sql` dan jalankan
6. Pastikan 3 tabel berhasil dibuat:
   - events
   - invitations
   - attendance

## Langkah 2: Konfigurasi Koneksi

1. Buka file **config.php**
2. Edit bagian konfigurasi database sesuai dengan setting Anda:

```php
define('DB_HOST', 'localhost');      // Biasanya localhost
define('DB_USER', 'root');           // Username database Anda
define('DB_PASS', '');               // Password database Anda
define('DB_NAME', 'event_attendance'); // Nama database
```

3. Edit BASE_URL sesuai dengan URL aplikasi Anda:

```php
// Jika menggunakan Laragon
define('BASE_URL', 'http://localhost/e_invite/');

// Jika menggunakan XAMPP
define('BASE_URL', 'http://localhost/e_invite/');

// Jika di server online
define('BASE_URL', 'https://domain-anda.com/e_invite/');
```

4. **Simpan** file config.php

## Langkah 3: Test Instalasi

1. Buka browser dan akses:
   ```
   http://localhost/e_invite/
   ```

2. Anda akan melihat halaman landing yang menarik

3. Klik **"Mulai Kelola Acara"** untuk masuk ke admin panel

## Langkah 4: Mulai Menggunakan

### Buat Acara Pertama Anda:

1. Di halaman **admin.php**, isi form:
   - Nama Acara: "Seminar Test"
   - Tanggal: Pilih tanggal
   - Waktu: Pilih waktu
   - Lokasi: "Ruang Meeting"
   - Deskripsi: "Acara test pertama"

2. Klik **"Buat Acara"**

### Generate Undangan:

1. Klik tombol **"Buat Undangan"** di acara yang baru dibuat
2. Isi data tamu:
   - Nama: "John Doe"
   - Email: john@example.com
   - Phone: 08123456789

3. Klik **"Generate Undangan"**
4. Klik **"Lihat"** untuk melihat undangan dengan QR Code

### Test Scan QR Code:

1. Buka **scan.php** di browser
2. Izinkan akses kamera
3. Arahkan ke QR Code yang ada di undangan
4. Atau gunakan input manual dengan memasukkan kode undangan

### Lihat Laporan:

1. Buka **report.php**
2. Pilih acara dari dropdown
3. Lihat statistik dan detail kehadiran

## 🎉 Selesai!

Sistem siap digunakan untuk acara Anda!

## ⚠️ Tips Penting

1. **Untuk Scan QR Code via HP:**
   - Pastikan aplikasi berjalan di HTTPS atau localhost
   - Atau gunakan input manual sebagai alternatif

2. **Backup Database:**
   - Selalu backup database secara berkala
   - Export dari phpMyAdmin

3. **Sharing Undangan:**
   - Copy link undangan: `http://localhost/e_invite/invitation.php?code=KODEUNDANGAN`
   - Kirim via WhatsApp atau Email
   - Atau screenshot QR Code dan kirim gambarnya

4. **Multi Device:**
   - Admin panel bisa dibuka di laptop
   - Scanner bisa dibuka di tablet/HP terpisah
   - Semua real-time tersinkronisasi

## 📞 Troubleshooting Cepat

❌ **Error: Connection failed**
→ Cek config.php, pastikan user/password database benar

❌ **Kamera tidak muncul**
→ Gunakan input manual atau cek permission browser

❌ **QR Code tidak muncul**
→ Cek koneksi internet (butuh CDN untuk library QR Code)

❌ **Folder qrcodes tidak bisa ditulis**
→ Buat folder manual dan set permission 755

## 🌟 Fitur Unggulan

✅ Tanpa framework - Pure PHP
✅ Responsive - Mobile friendly
✅ Real-time validation
✅ Cegah double scan
✅ Laporan lengkap
✅ Tema biru putih yang elegan
✅ Tanpa login (bisa ditambahkan)

---

**Selamat menggunakan Sistem Absensi Acara!** 🎉

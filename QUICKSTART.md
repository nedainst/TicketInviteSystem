# ⚡ QUICK START GUIDE

## 🎯 Mulai Dalam 5 Menit!

### Step 1️⃣: Import Database (2 menit)
```
1. Buka phpMyAdmin → http://localhost/phpmyadmin
2. Klik "New" atau "Baru" untuk buat database baru
3. Nama database: event_attendance
4. Klik tab "SQL"
5. Copy paste semua isi file database.sql
6. Klik "Go" atau "Kirim"
7. ✅ Done!
```

### Step 2️⃣: Edit Konfigurasi (1 menit)
```
1. Buka file config.php
2. Cari baris ini:
   define('DB_PASS', '');
   
3. Jika database Anda pakai password, ubah jadi:
   define('DB_PASS', 'password_anda');
   
4. Simpan file
5. ✅ Done!
```

### Step 3️⃣: Test Instalasi (1 menit)
```
1. Buka browser
2. Ketik: http://localhost/e_invite/test_connection.php
3. Pastikan semua test ✅ hijau
4. Klik "Lanjutkan ke Aplikasi"
5. ✅ Done!
```

### Step 4️⃣: Coba Sistem (1 menit)
```
1. Klik "Mulai Kelola Acara"
2. Buat acara pertama Anda
3. Klik "Buat Undangan" → isi nama tamu
4. Klik "Lihat" untuk lihat QR Code
5. ✅ Done! Sistem siap dipakai!
```

---

## 🎮 Cara Pakai Sistem

### 👨‍💼 Untuk Admin:

**1. Buat Acara**
- Buka: `admin.php`
- Isi form acara
- Klik "Buat Acara"

**2. Buat Undangan**
- Klik "Buat Undangan" di acara yang ingin dibuat
- Isi nama tamu
- Klik "Generate Undangan"

**3. Bagikan Undangan**
- Klik "Lihat" pada undangan
- Copy URL dari browser → Kirim ke tamu
- Format link: `http://localhost/e_invite/guest_dashboard.php?code=KODEUNDANGAN`
- Atau share link: `http://localhost/e_invite/invitation.php?code=KODEUNDANGAN`

**4. Lihat Laporan**
- Buka: `report.php`
- Pilih acara
- Lihat statistik lengkap

### 📱 Untuk Tamu:

**1. Buka Link Dashboard**
- Tamu menerima link dari admin
- Klik link → Akan membuka dashboard tamu
- Lihat detail acara

**2. Pilih Cara Check-in:**
   - **Cara 1: Input Manual**
     - Tab "Input Manual"
     - Masukkan kode undangan
     - Klik "Cari Undangan"
   
   - **Cara 2: Scan QR Code**
     - Tab "Scan QR Code"
     - Izinkan akses kamera
     - Arahkan ke QR Code undangan
     - Sistem otomatis validasi

**3. Lihat Status Kehadiran**
- Jika belum check-in: Tampil tombol untuk check-in
- Jika sudah check-in: Tampil konfirmasi sukses dengan waktu check-in

### 🎯 Untuk Petugas Scanner (di Lokasi Acara):

**1. Buka Halaman Scan**
- Buka: `scan.php`
- Izinkan akses kamera

**2. Scan QR Code Tamu**
- Arahkan kamera ke QR Code undangan tamu
- Sistem otomatis validasi
- Tampilkan nama tamu & status kehadiran

---

## 📱 Tips Penggunaan

### ✅ DO's (Lakukan):
- ✅ Gunakan di localhost untuk testing
- ✅ Backup database secara berkala
- ✅ Test scanner sebelum acara dimulai
- ✅ Siapkan input manual sebagai backup
- ✅ Cetak beberapa undangan sebagai cadangan

### ❌ DON'Ts (Jangan):
- ❌ Jangan share file config.php
- ❌ Jangan hapus database tanpa backup
- ❌ Jangan pakai di HP untuk admin (kurang optimal)
- ❌ Jangan biarkan test_connection.php di production
- ❌ Jangan edit database langsung (gunakan admin panel)

---

## 🚨 Troubleshooting Cepat

### ❌ Masalah: "Connection failed"
**Solusi:**
```
1. Cek MySQL service (harus running)
2. Buka config.php
3. Pastikan DB_USER dan DB_PASS benar
4. Test di phpMyAdmin pakai user/pass yang sama
```

### ❌ Masalah: Kamera tidak muncul
**Solusi:**
```
1. Cek permission browser (allow camera)
2. Gunakan Chrome atau Firefox terbaru
3. Atau gunakan input manual
```

### ❌ Masalah: QR Code tidak muncul
**Solusi:**
```
1. Cek koneksi internet (butuh CDN)
2. Clear cache browser (Ctrl + F5)
3. Coba browser lain
```

### ❌ Masalah: Tabel tidak ada
**Solusi:**
```
1. Import ulang database.sql
2. Jalankan query manual satu per satu
3. Cek apakah database event_attendance sudah dibuat
```

---

## 🎯 URL Penting

```
Landing Page:   http://localhost/e_invite/
Admin Panel:    http://localhost/e_invite/admin.php
Scanner:        http://localhost/e_invite/scan.php
Laporan:        http://localhost/e_invite/report.php
Test Koneksi:   http://localhost/e_invite/test_connection.php
```

---

## 📞 Butuh Bantuan?

1. ✅ Baca **INSTALL.md** untuk panduan detail
2. ✅ Baca **README.md** untuk dokumentasi lengkap
3. ✅ Lihat **CHANGELOG.md** untuk fitur-fitur
4. ✅ Cek komentar di code untuk penjelasan

---

## 🎉 Happy Event Management!

Sistem ini gratis, mudah, dan powerful.
Sempurna untuk:
- 📚 Seminar & Workshop
- 🎓 Acara Kampus
- 💼 Meeting & Conference
- 🎊 Event & Festival
- 👔 Corporate Events
- Dan acara apapun!

**Selamat menggunakan! 🚀**

---

**Version**: 1.0.0  
**Last Updated**: 3 Feb 2026  
**Status**: Production Ready ✅

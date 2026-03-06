# 🎓 Panduan Lengkap Admin - Sistem Absensi Acara Enhanced

## 📚 Daftar Isi
1. [Login ke Sistem](#login)
2. [Dashboard](#dashboard)
3. [Kelola Acara](#kelola-acara)
4. [Generate Undangan](#generate-undangan)
5. [Import Tamu Bulk](#import-tamu)
6. [Scan QR Code](#scan-qr)
7. [Laporan Kehadiran](#laporan)
8. [Export Data](#export-data)
9. [Kelola Admin](#kelola-admin)
10. [Activity Log](#activity-log)
11. [Email & Reminder](#email-reminder)

---

## 🔐 1. Login ke Sistem {#login}

1. Buka browser dan akses: `http://your-domain.com/login.php`
2. Masukkan username dan password
3. Klik tombol "Login"

**Default Account:**
- Username: `admin`
- Password: `admin123`

⚠️ **Ganti password setelah login pertama!**

---

## 📊 2. Dashboard {#dashboard}

Setelah login, Anda akan melihat dashboard dengan:

### Statistik Real-time:
- Total Acara
- Total Undangan
- Total Check-in
- Acara Hari Ini

### Grafik Interaktif:
- **Kehadiran per Acara**: Bar chart perbandingan diundang vs hadir
- **Check-in 7 Hari Terakhir**: Line chart trend check-in

### Fitur Dashboard:
- ✅ Auto refresh setiap 30 detik
- ✅ Visual yang menarik dengan Chart.js
- ✅ Quick access ke semua menu

---

## 📋 3. Kelola Acara {#kelola-acara}

### Membuat Acara Baru:
1. Klik menu **"Kelola Acara"** atau buka `admin.php`
2. Isi form:
   - Nama Acara
   - Tanggal Acara
   - Waktu Acara
   - Lokasi
   - Deskripsi (optional)
3. Klik **"Buat Acara"**

### Edit Acara:
1. Cari acara di daftar
2. Klik tombol **"Edit"**
3. Ubah data yang diperlukan
4. Klik **"Update"**

### Hapus Acara:
1. Klik tombol **"Hapus"** pada acara
2. Konfirmasi penghapusan
3. ⚠️ Semua undangan dan data kehadiran ikut terhapus!

---

## 🎫 4. Generate Undangan {#generate-undangan}

### Cara Manual (Satu per Satu):
1. Klik menu **"Buat Undangan"** atau buka `generate_invitation.php`
2. Pilih acara
3. Isi data tamu:
   - Nama Tamu **(wajib)**
   - Email (optional, untuk notifikasi otomatis)
   - Telepon (optional)
4. Klik **"Generate Undangan"**

### Hasil:
- Kode undangan unik ter-generate
- QR Code otomatis dibuat
- Email undangan terkirim otomatis (jika email diisi)
- Link undangan siap dishare

---

## 📥 5. Import Tamu Bulk {#import-tamu}

Untuk menambahkan banyak tamu sekaligus:

### Langkah-langkah:
1. Buka menu **"Import Tamu"** atau `import_guests.php`
2. Pilih acara
3. Siapkan file CSV dengan format:
   ```
   Nama,Email,Telepon
   John Doe,john@example.com,08123456789
   Jane Smith,jane@example.com,08198765432
   ```
4. Upload file
5. Klik **"Import Data"**

### Tips:
- ✅ File Excel (.xlsx) harus dikonversi ke CSV dulu
- ✅ Kolom Nama wajib diisi
- ✅ Email dan Telepon optional
- ✅ Bisa import ratusan tamu sekaligus

---

## 📷 6. Scan QR Code {#scan-qr}

### Untuk Check-in Tamu:
1. Buka `scan.php`
2. Pilih **Tab "Scan QR Code"**
3. Izinkan akses kamera
4. Arahkan kamera ke QR Code tamu
5. Sistem otomatis scan dan validasi

### Alternatif - Input Manual:
1. Pilih **Tab "Input Manual"**
2. Ketik kode undangan
3. Klik **"Validasi"**

### Feedback:
- ✅ **Hijau** - Check-in berhasil
- ❌ **Merah** - Kode invalid atau sudah check-in

---

## 📈 7. Laporan Kehadiran {#laporan}

### Melihat Laporan:
1. Buka `report.php`
2. Pilih acara
3. Lihat statistik:
   - Total diundang
   - Total hadir
   - Persentase kehadiran
   - Daftar detail tamu

### Fitur Laporan:
- ✅ Grafik persentase kehadiran
- ✅ Daftar lengkap tamu (hadir & belum)
- ✅ Filter dan search
- ✅ Print ready

---

## 📤 8. Export Data {#export-data}

### Export ke Excel:
1. Di halaman laporan, klik **"Export Excel"**
2. File `.xls` otomatis terdownload
3. Bisa dibuka di Microsoft Excel/LibreOffice

### Export ke CSV:
1. Klik **"Export CSV"**
2. File `.csv` terdownload
3. Bisa diimport ke aplikasi lain

### Isi Export:
- Info acara lengkap
- Statistik kehadiran
- Daftar tamu dengan status
- Waktu check-in

---

## 👥 9. Kelola Admin {#kelola-admin}

**🔒 Hanya untuk Admin & Super Admin**

### Menambah Admin Baru:
1. Buka `manage_admin.php`
2. Isi form:
   - Username
   - Password
   - Nama Lengkap
   - Email (optional)
   - Role:
     - **Operator**: Akses terbatas (scan & view)
     - **Admin**: Akses penuh kelola acara
     - **Super Admin**: Full control sistem
3. Klik **"Tambah Admin"**

### Menghapus Admin:
1. Cari admin di daftar
2. Klik tombol **"Hapus"**
3. Konfirmasi penghapusan
4. ⚠️ Tidak bisa menghapus akun sendiri

### Role Permission:
| Fitur | Operator | Admin | Super Admin |
|-------|----------|-------|-------------|
| Dashboard | ✅ | ✅ | ✅ |
| Kelola Acara | ❌ | ✅ | ✅ |
| Generate Undangan | ❌ | ✅ | ✅ |
| Scan QR | ✅ | ✅ | ✅ |
| Laporan | ✅ | ✅ | ✅ |
| Export Data | ❌ | ✅ | ✅ |
| Kelola Admin | ❌ | ✅ | ✅ |
| Activity Log | ❌ | ✅ | ✅ |
| Create Super Admin | ❌ | ❌ | ✅ |

---

## 📝 10. Activity Log {#activity-log}

**🔒 Hanya untuk Admin & Super Admin**

### Fitur Log:
1. Buka `activity_log.php`
2. Lihat semua aktivitas admin:
   - Login/Logout
   - Create/Update/Delete acara
   - Export data
   - Import tamu
   - Dan lainnya

### Filter Log:
- **By Admin**: Pilih admin tertentu
- **By Action**: Pilih jenis aksi
- **By Date**: Pilih tanggal tertentu

### Info yang Dicatat:
- Waktu aktivitas
- Admin yang melakukan
- Jenis aksi
- Deskripsi detail
- IP Address

---

## 📧 11. Email & Reminder {#email-reminder}

### Email Undangan Otomatis:

**Kapan Terkirim:**
- Saat generate undangan (jika email tamu diisi)

**Isi Email:**
- Sapaan personal
- Detail acara lengkap
- Kode undangan
- Link ke dashboard tamu
- Template HTML profesional

### Reminder Otomatis:

**Reminder H-3** (3 hari sebelum acara):
- Terkirim otomatis via cron job
- Pengingat pertama untuk tamu

**Reminder H-1** (1 hari sebelum acara):
- Terkirim otomatis sehari sebelum
- Pengingat final

### Setup Cron Job:
```bash
# Edit crontab
crontab -e

# Tambahkan baris ini (jalankan setiap hari jam 8 pagi)
0 8 * * * php /path/to/send_reminders.php
```

### Konfigurasi Email:
Edit `EmailService.php`:
```php
'smtp_host' => 'smtp.gmail.com',
'smtp_port' => 587,
'smtp_username' => 'your-email@gmail.com',
'smtp_password' => 'your-app-password',
```

**Untuk Gmail:**
1. Aktifkan 2-Factor Authentication
2. Buat App Password
3. Gunakan App Password di config

---

## 🎯 Tips & Best Practices

### Security:
✅ Ganti password default setelah instalasi  
✅ Gunakan password yang kuat  
✅ Logout setelah selesai  
✅ Jangan share API key  
✅ Review activity log secara berkala  

### Operasional:
✅ Buat acara jauh-jauh hari  
✅ Import tamu bulk untuk efisiensi  
✅ Test QR scanner sebelum acara  
✅ Backup database secara berkala  
✅ Export laporan untuk arsip  

### Performance:
✅ Hapus acara lama yang tidak dipakai  
✅ Clear activity log lama (manual di database)  
✅ Optimize QR code folder size  

---

## ❓ Troubleshooting

### Login Gagal:
- Pastikan username/password benar
- Check caps lock
- Clear browser cache
- Coba browser lain

### Email Tidak Terkirim:
- Check konfigurasi SMTP di `EmailService.php`
- Pastikan internet connection aktif
- Verify Gmail App Password
- Check spam folder penerima

### QR Scanner Tidak Bekerja:
- Allow camera permission di browser
- Gunakan HTTPS (required untuk camera access)
- Test dengan browser lain
- Pastikan lighting cukup

### Import CSV Gagal:
- Check format file (lihat template)
- Pastikan encoding UTF-8
- Kolom nama wajib diisi
- Remove special characters

---

## 📞 Support

Jika mengalami kesulitan:
1. Baca dokumentasi lengkap
2. Check error message
3. Review activity log
4. Contact system administrator

---

**Happy Managing Events! 🎉**

---

**Last Updated**: February 4, 2026  
**Version**: 2.0 Enhanced

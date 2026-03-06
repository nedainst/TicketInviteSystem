# 🎉 Sistem Absensi Acara dengan QR Code - Enhanced Version

Sistem manajemen absensi acara modern yang menggunakan teknologi QR Code untuk validasi kehadiran peserta. Dibangun dengan PHP, MySQL, dan teknologi web modern.

**Version:** 2.0 Enhanced  
**Status:** ✅ Production Ready  
**Level:** Enterprise  

---

## ✨ Fitur Utama

### 1. 📋 Kelola Acara
- Buat acara baru dengan detail lengkap
- Edit dan hapus acara
- Lihat daftar semua acara
- Organisir acara berdasarkan tanggal

### 2. 🎫 Generate Undangan
- Buat undangan digital dengan QR Code unik
- Setiap undangan memiliki kode unik yang tidak dapat diduplikasi
- Tampilan undangan yang elegant dan professional
- QR Code dapat disimpan dan dibagikan
- **🆕 Email undangan otomatis ke tamu**

### 3. 📷 Scan & Validasi
- Scan QR Code menggunakan kamera smartphone atau laptop
- Validasi keaslian undangan secara real-time
- Deteksi otomatis double-scan (mencegah scan berulang)
- Input manual kode undangan sebagai alternatif
- Feedback visual dan audio saat scan berhasil/gagal

### 4. 📊 Laporan Kehadiran
- Statistik kehadiran lengkap per acara
- Grafik persentase kehadiran
- Daftar detail peserta yang hadir dan belum hadir
- **🆕 Export ke Excel dan CSV**
- Filter berdasarkan acara

### 5. 🎫 Dashboard Tamu
- Tamu dapat input kode undangan atau scan QR Code
- Lihat detail acara lengkap
- Tampil QR Code undangan untuk ditunjukkan ke petugas
- Status check-in real-time
- Interface yang user-friendly

---

## 🆕 Fitur Enhanced (Versi 2.0)

### 6. 🔐 **Sistem Login Admin**
- Login aman dengan session management
- Password terenkripsi (bcrypt)
- Auto logout untuk keamanan
- Protection untuk semua admin pages

### 7. 📊 **Dashboard Real-time**
- Statistik live (total acara, undangan, check-in)
- Grafik interaktif dengan Chart.js
- Trend check-in 7 hari terakhir
- Auto refresh setiap 30 detik

### 8. 📧 **Email Notification Otomatis**
- Email undangan saat generate
- Template HTML profesional
- Support SMTP dan mail()
- Personal greeting untuk tamu

### 9. ⏰ **Reminder Otomatis**
- Reminder H-3 (3 hari sebelum acara)
- Reminder H-1 (1 hari sebelum acara)
- Cron job automation
- Email reminder otomatis

### 10. 📥 **Import Tamu Bulk**
- Upload CSV/Excel
- Import ratusan tamu sekaligus
- Template format yang mudah
- Validasi data otomatis

### 11. 📤 **Export Data**
- Export laporan ke Excel (.xls)
- Export laporan ke CSV (.csv)
- Statistik terintegrasi
- Print-ready format

### 12. 👥 **Multi-Admin dengan Role**
- 3 level role: Super Admin, Admin, Operator
- Permission-based access control
- Kelola admin dengan mudah
- Activity tracking per admin

### 13. 📝 **Activity Log & Audit Trail**
- Log semua aktivitas admin
- Filter by admin, action, date
- IP address tracking
- Pagination support

### 14. 📱 **RESTful API**
- API untuk integrasi mobile (Android/iOS)
- 6 endpoint lengkap
- API key authentication
- JSON response format
- CORS enabled
- Dokumentasi lengkap

---

## 🎨 Tema & Desain

- **Warna Utama**: Biru dan Putih
- **Desain**: Modern, clean, dan responsive
- **Animasi**: Smooth transitions dan interactive elements
- **Mobile-Friendly**: Tampil sempurna di semua perangkat

---

## 🛠️ Teknologi

### Backend
- **PHP**: 7.4+ (PDO & MySQLi)
- **Database**: MySQL 5.7+
- **Authentication**: Session + bcrypt
- **API**: RESTful architecture

### Frontend
- **HTML5**, **CSS3**, **JavaScript ES6+**
- **Chart.js**: 4.4.0 (untuk grafik)
- **QRCode.js**: QR Code generator
- **HTML5-QRCode**: QR Code scanner
- **Icons**: Unicode Emoji

### Email
- **PHPMailer**: Email service (optional)
- **SMTP**: Support untuk Gmail, etc
- **Templates**: HTML email templates

---

## 📦 Instalasi

### Persyaratan Sistem
- PHP 7.4 atau lebih tinggi
- MySQL 5.7 atau lebih tinggi
- Web Server (Apache/Nginx)
- Browser modern dengan dukungan camera API

### Langkah Instalasi

1. **Clone atau Extract File**
   ```bash
   # Extract ke folder web server Anda
   # Contoh: C:\laragon\www\e_invite
   ```

2. **Buat Database**
   ```sql
   # Buka phpMyAdmin atau MySQL client
   # Import file database.sql
   ```

3. **Konfigurasi Database**
   ```php
   # Edit file config.php
   # Sesuaikan pengaturan database:
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'event_attendance');
   ```

4. **Konfigurasi Email (Optional)**
   ```php
   # Edit EmailService.php
   'smtp_username' => 'your-email@gmail.com',
   'smtp_password' => 'your-app-password',
   ```

5. **Konfigurasi API Key**
   ```php
   # Edit api/v1/index.php
   define('API_KEY', 'YOUR_SECRET_API_KEY');
   ```

6. **Set Permissions**
   ```bash
   # Pastikan folder qrcodes dapat ditulis
   chmod 755 qrcodes/
   ```

7. **Akses Aplikasi**
   ```
   http://localhost/e_invite/
   ```

8. **Login Admin**
   ```
   Username: admin
   Password: admin123
   ```
   ⚠️ **Ganti password setelah login pertama!**

---

## 🚀 Panduan Cepat

### Untuk Admin:
1. Login → `login.php`
2. Dashboard → `dashboard.php`
3. Buat Acara → `admin.php`
4. Import Tamu Bulk → `import_guests.php`
5. Generate Undangan (email otomatis terkirim!)
6. Monitor Check-in Real-time
7. Export Laporan → `export_data.php`

### Untuk Tamu:
1. Terima email undangan 📧
2. Klik link → Dashboard Tamu
3. Lihat detail acara & QR Code
4. Tunjukkan QR ke petugas saat acara
5. Check-in berhasil ✅

### Setup Reminder Otomatis:
```bash
# Tambahkan ke crontab (jalankan setiap hari jam 8 pagi)
0 8 * * * php /path/to/send_reminders.php
```

---

## 📱 Mobile API

API tersedia untuk integrasi aplikasi mobile:

**Base URL:** `http://your-domain.com/api/v1/`

**Endpoints:**
- `GET /events` - Daftar acara
- `GET /invitations?code={code}` - Detail undangan
- `POST /checkin` - Check-in tamu
- `POST /validate` - Validasi kode
- `GET /stats` - Statistik

**Dokumentasi:** `API_DOCUMENTATION.md`

---

## 🎯 Role & Permission

| Fitur | Operator | Admin | Super Admin |
|-------|----------|-------|-------------|
| Dashboard | ✅ | ✅ | ✅ |
| Kelola Acara | ❌ | ✅ | ✅ |
| Generate Undangan | ❌ | ✅ | ✅ |
| Scan QR | ✅ | ✅ | ✅ |
| Laporan | ✅ | ✅ | ✅ |
| Export Data | ❌ | ✅ | ✅ |
| Import Tamu | ❌ | ✅ | ✅ |
| Kelola Admin | ❌ | ✅ | ✅ |
| Activity Log | ❌ | ✅ | ✅ |

---

## 📚 Dokumentasi Lengkap

- **README.md** - Overview sistem (file ini)
- **FEATURE_LIST.md** - Daftar lengkap fitur enhanced
- **ADMIN_MANUAL.md** - Panduan lengkap untuk admin
- **API_DOCUMENTATION.md** - Dokumentasi API untuk developer
- **INSTALL.md** - Panduan instalasi detail
- **WORKFLOW.md** - Alur sistem lengkap
- **DATABASE_UPDATE.sql** - Script update database
- **UPGRADE_SUMMARY.md** - Ringkasan upgrade

---

## 🔒 Security Features

✅ Password hashing (bcrypt)  
✅ SQL Injection prevention (PDO)  
✅ XSS protection  
✅ Session security  
✅ CSRF protection ready  
✅ Role-based access  
✅ Activity logging  
✅ API key authentication  
✅ IP tracking  

---

## 📊 Database Schema

### Tabel Utama:
- **events** - Data acara
- **invitations** - Data undangan
- **attendance** - Data kehadiran
- **admin_users** - Data admin (dengan role)
- **activity_logs** - Log aktivitas admin 🆕
- **reminder_logs** - Log reminder terkirim 🆕

Schema lengkap: `database.sql`

---

## 🎓 Support & Tutorial

### Video Tutorial (Coming Soon):
- Setup & Instalasi
- Kelola Acara & Undangan
- Import Tamu Bulk
- Setup Email & Reminder
- Menggunakan API

### Dokumentasi:
Semua ada di folder project Anda!

---

## 💡 Tips & Best Practices

### Security:
✅ Ganti password default  
✅ Gunakan HTTPS di production  
✅ Backup database berkala  
✅ Review activity log  

### Performance:
✅ Hapus acara lama  
✅ Optimize database  
✅ Clear old logs  
✅ Use CDN untuk assets  

### Operasional:
✅ Buat acara jauh hari  
✅ Import bulk untuk efisiensi  
✅ Test scanner sebelum acara  
✅ Export laporan untuk arsip  

---

## 📈 Statistik Enhanced Version

| Metric | Before | After |
|--------|--------|-------|
| Total Features | 5 | 14 |
| Security Level | Basic | Enterprise |
| Admin Types | 1 | 3 (Multi-role) |
| Automation | Manual | Email + Reminder |
| API Endpoints | 0 | 6 |
| Documentation Files | 5 | 9 |

---

## 🌟 Demo & Screenshots

### Dashboard Real-time
![Dashboard with interactive charts]

### Email Undangan
![Professional HTML email template]

### Activity Log
![Complete audit trail]

### Mobile API
![RESTful API responses]

---

## 🔄 Update & Maintenance

### Update dari Versi Lama:
1. Backup database Anda
2. Import `DATABASE_UPDATE.sql`
3. Copy file-file baru
4. Update config.php
5. Done!

### Maintenance:
- Regular database backup
- Clear old activity logs
- Update dependencies
- Monitor disk space (qrcodes folder)

---

## 📞 Contact & Support

Untuk bantuan lebih lanjut:
1. Baca dokumentasi lengkap
2. Check `ADMIN_MANUAL.md`
3. Review `API_DOCUMENTATION.md`
4. Contact system administrator

---

## 🎉 Credits

**Developed with:** ❤️ & ☕

**Technologies:**
- PHP, MySQL
- JavaScript, Chart.js
- HTML5, CSS3
- QRCode.js, HTML5-QRCode
- PHPMailer

---

## 📄 License

Open Source - Free to use

---

**Sistem Absensi Acara - Enhanced Version 2.0**  
**Status:** ✅ Production Ready  
**Quality:** Enterprise Level  

**Selamat menggunakan! 🚀**
   ```
   http://localhost/e_invite/
   ```

## 📖 Cara Penggunaan

### A. Membuat Acara

1. Buka `admin.php`
2. Isi form "Buat Acara Baru"
   - Nama Acara
   - Tanggal Acara
   - Waktu Acara
   - Lokasi Acara
   - Deskripsi (opsional)
3. Klik "Buat Acara"

### B. Generate Undangan

1. Di halaman admin, klik "Buat Undangan" pada acara yang diinginkan
2. Isi data tamu:
   - Nama Tamu (wajib)
   - Email (opsional)
   - No. Telepon (opsional)
3. Klik "Generate Undangan"
4. Klik "Lihat" untuk melihat undangan dengan QR Code
5. Bagikan link undangan kepada tamu

### C. Scan QR Code (Saat Acara)

1. Buka `scan.php` di perangkat yang akan digunakan untuk scan
2. Izinkan akses kamera saat diminta
3. Arahkan kamera ke QR Code undangan tamu
4. Sistem akan otomatis:
   - Validasi kode undangan
   - Mencatat kehadiran
   - Menampilkan info tamu dan status
5. Alternatif: Gunakan input manual jika kamera tidak tersedia

### D. Lihat Laporan

1. Buka `report.php`
2. Pilih acara dari dropdown
3. Lihat statistik dan detail kehadiran
4. Klik "Cetak Laporan" untuk print

## 📁 Struktur File

```
e_invite/
├── index.php              # Halaman landing
├── config.php             # Konfigurasi database & helper functions
├── database.sql           # Schema database
├── admin.php              # Kelola acara
├── generate_invitation.php # Generate undangan
├── invitation.php         # Tampilan undangan dengan QR Code
├── guest_dashboard.php    # Dashboard untuk tamu
├── scan.php               # Scan QR Code
├── validate.php           # API validasi undangan
├── report.php             # Laporan kehadiran
├── test_connection.php    # Test koneksi database
├── 404.php                # Error page
├── .htaccess              # Security & optimization
├── .gitignore             # Git configuration
├── qrcodes/               # Folder penyimpanan QR Code (auto-created)
├── README.md              # Dokumentasi lengkap
├── INSTALL.md             # Panduan instalasi
├── QUICKSTART.md          # Quick start guide
└── CHANGELOG.md           # Changelog
```

## 🔐 Keamanan

- ✅ SQL Injection prevention dengan prepared statements
- ✅ XSS protection dengan htmlspecialchars
- ✅ Kode undangan unik dan random
- ✅ Validasi double-scan prevention
- ✅ CSRF protection (dapat ditambahkan)

## 🎯 Alur Kerja Sistem

```
1. Admin membuat acara
   ↓
2. Admin generate undangan untuk setiap tamu
   ↓
3. Sistem generate QR Code unik untuk setiap undangan
   ↓
4. Undangan dibagikan ke tamu (link/email/WhatsApp)
   ↓
5. Tamu datang ke acara dan menunjukkan QR Code
   ↓
6. Petugas scan QR Code
   ↓
7. Sistem validasi dan catat kehadiran
   ↓
8. Admin dapat melihat laporan real-time
```

## 🐛 Troubleshooting

### Kamera tidak muncul
- Pastikan browser mendukung getUserMedia API
- Gunakan HTTPS atau localhost
- Izinkan akses kamera di browser
- Gunakan input manual sebagai alternatif

### Database connection error
- Cek kredensial database di config.php
- Pastikan MySQL service running
- Pastikan database sudah dibuat

### QR Code tidak ter-generate
- Pastikan koneksi internet (untuk CDN library)
- Cek browser console untuk error
- Clear cache browser

### Permission denied pada folder qrcodes
```bash
chmod 755 qrcodes/
```

## 🚀 Pengembangan Lebih Lanjut

Fitur yang dapat ditambahkan:
- [ ] Multi-user admin dengan login system
- [ ] Export laporan ke Excel/PDF
- [ ] Kirim undangan via email otomatis
- [ ] WhatsApp integration
- [ ] Dashboard analytics dengan chart
- [ ] Check-out system (waktu keluar)
- [ ] Multi-language support
- [ ] API untuk mobile app
- [ ] Notifikasi push
- [ ] Template undangan custom

## 📝 Lisensi

Bebas digunakan untuk keperluan pribadi dan komersial.

## 👨‍💻 Developer

Sistem ini dibuat dengan ❤️ menggunakan PHP murni tanpa framework.

## 📞 Support

Jika mengalami kendala atau butuh bantuan:
1. Cek dokumentasi di atas
2. Cek section Troubleshooting
3. Review kode di setiap file (ada komentar penjelasan)

## 🎉 Selamat Menggunakan!

Semoga sistem ini membantu memudahkan manajemen acara Anda!

# 🔗 API Documentation & File Reference

## 📝 File Reference Guide

### **1. Core System Files**

#### `config.php`
- **Fungsi**: Konfigurasi database & helper functions
- **Digunakan oleh**: Semua file PHP
- **Penting**: Edit database credentials di file ini
- **Helper Functions**:
  - `getConnection()` - Buat koneksi database
  - `generateUniqueCode()` - Generate kode unik
  - `formatTanggalIndo()` - Format tanggal ke Indonesia
  - `e()` - Escape HTML untuk keamanan

#### `database.sql`
- **Fungsi**: Schema database lengkap
- **Tabel**: events, invitations, attendance
- **Jalankan**: Import di phpMyAdmin saat setup
- **Isi Demo**: 2 acara contoh

---

### **2. Admin Panel Files**

#### `admin.php`
- **URL**: `/admin.php`
- **Fungsi**: Panel admin untuk kelola acara
- **Features**:
  - Buat acara baru
  - Lihat daftar acara
  - Hapus acara
  - Link ke generate undangan
- **POST Params**:
  - `create_event` - Untuk submit form buat acara
  - `delete_event` - URL param untuk hapus

#### `generate_invitation.php`
- **URL**: `/generate_invitation.php?event_id=1`
- **Fungsi**: Generate undangan untuk acara tertentu
- **Features**:
  - Input data tamu
  - Generate kode unik
  - Lihat daftar undangan
  - Hapus undangan
- **POST Params**:
  - `create_invitation` - Submit form buat undangan
  - `delete_invitation` - URL param untuk hapus

---

### **3. Guest Features Files**

#### `guest_dashboard.php` ⭐
- **URL**: `/guest_dashboard.php?code=KODEUNDANGAN`
- **Fungsi**: Dashboard interaktif untuk tamu
- **Features**:
  - Input manual kode undangan
  - Scan QR Code dengan kamera
  - Lihat detail acara
  - Lihat QR Code undangan
  - Status check-in real-time
  - Tab untuk switch input/scan
- **GET Params**:
  - `code` - Kode undangan (optional)
- **UI**: 2 Tab utama
  - Tab 1: Input Manual
  - Tab 2: Scan QR Code

#### `invitation.php`
- **URL**: `/invitation.php?code=KODEUNDANGAN`
- **Fungsi**: Tampilan undangan digital formal
- **Features**:
  - Detail acara lengkap
  - QR Code besar
  - Kode undangan display
  - Petunjuk check-in
  - Link ke dashboard tamu
  - Status check-in jika sudah scan

---

### **4. Scanning & Validation Files**

#### `scan.php`
- **URL**: `/scan.php`
- **Fungsi**: Halaman scan QR Code utama (untuk petugas)
- **Features**:
  - Scan via kamera real-time
  - Input manual kode sebagai backup
  - Visual feedback (success/error)
  - Audio feedback
  - Tampil info tamu
- **Library**: html5-qrcode.js
- **AJAX Endpoint**: `validate.php`

#### `validate.php` (API Endpoint)
- **URL**: `/validate.php`
- **Method**: POST
- **Fungsi**: API untuk validasi kode undangan
- **INPUT**:
  ```
  code: KODE_UNDANGAN
  ```
- **OUTPUT (JSON)**:
  ```json
  {
    "success": true,
    "guest_name": "John Doe",
    "event_name": "Seminar Teknologi",
    "event_date": "15 Maret 2026",
    "event_time": "09:00 WIB",
    "event_location": "Gedung Serbaguna",
    "scan_time": "03/02/2026 14:30:45",
    "already_attended": false
  }
  ```
- **Error Response**:
  ```json
  {
    "success": false,
    "message": "Kode undangan tidak ditemukan"
  }
  ```

---

### **5. Reporting Files**

#### `report.php`
- **URL**: `/report.php`
- **Fungsi**: Laporan kehadiran per acara
- **Features**:
  - Dropdown untuk pilih acara
  - Statistik kehadiran (4 cards)
  - Detail tabel per tamu
  - Print functionality
- **GET Params**:
  - `event_id` - ID acara (optional)
- **Display**: Statistik + Tabel detail

---

### **6. Utility Files**

#### `index.php`
- **URL**: `/` (home)
- **Fungsi**: Landing page
- **Features**:
  - Hero section
  - Feature showcase
  - Call-to-action buttons
  - Tech stack display

#### `test_connection.php`
- **URL**: `/test_connection.php`
- **Fungsi**: Test database connection & system
- **Tests**:
  1. Database connection
  2. events table
  3. invitations table
  4. attendance table
  5. qrcodes folder
  6. PHP version
- **Action**: Hapus setelah instalasi selesai!

#### `404.php`
- **Fungsi**: Error page (not found)
- **Trigger**: Akses file yang tidak ada

#### `.htaccess`
- **Fungsi**: Apache configuration
- **Features**:
  - Security headers
  - Directory protection
  - GZIP compression
  - Browser caching
  - UTF-8 encoding

---

## 🔄 Flow Diagram

```
┌─────────────────────────────────────────────────────────┐
│ USER FLOWS                                              │
└─────────────────────────────────────────────────────────┘

ADMIN FLOW:
index.php → admin.php → generate_invitation.php → report.php

TAMU FLOW:
Klik Link → guest_dashboard.php → Lihat Detail → Check-in Status

PETUGAS FLOW:
scan.php → Scan QR/Input Manual → validate.php (API) → Success/Error
```

---

## 🌐 URL Map

```
Landing:
  GET /                              → index.php
  GET /index.php                     → index.php

Admin:
  GET /admin.php                     → admin.php
  POST /admin.php                    → create_event
  GET /admin.php?delete_event=ID     → delete_event

Undangan:
  GET /generate_invitation.php?event_id=1      → generate_invitation.php
  POST /generate_invitation.php?event_id=1     → create_invitation
  GET /generate_invitation.php?event_id=1&delete_invitation=ID → delete_invitation

Undangan Digital:
  GET /invitation.php?code=KODE      → invitation.php
  GET /guest_dashboard.php?code=KODE → guest_dashboard.php

Scan & Validasi:
  GET /scan.php                      → scan.php
  POST /validate.php                 → validate.php (API)

Laporan:
  GET /report.php                    → report.php
  GET /report.php?event_id=1         → report.php (filtered)

Utility:
  GET /test_connection.php           → test_connection.php
  GET /404.php                       → 404.php
```

---

## 📊 Database Schema

### **events table**
```sql
id              INT PRIMARY KEY
event_name      VARCHAR(255)
event_date      DATE
event_time      TIME
event_location  VARCHAR(255)
event_description TEXT
created_at      TIMESTAMP
```

### **invitations table**
```sql
id              INT PRIMARY KEY
event_id        INT FOREIGN KEY
invitation_code VARCHAR(100) UNIQUE
guest_name      VARCHAR(255)
guest_email     VARCHAR(255)
guest_phone     VARCHAR(20)
qr_code_path    VARCHAR(255)
created_at      TIMESTAMP
```

### **attendance table**
```sql
id              INT PRIMARY KEY
invitation_id   INT FOREIGN KEY
event_id        INT FOREIGN KEY
scan_time       TIMESTAMP
scan_status     ENUM('hadir', 'sudah_scan')
UNIQUE(invitation_id, event_id)
```

---

## 🔐 Security Features

### Input Validation:
- SQL Injection prevention: `mysqli_real_escape_string()`
- XSS prevention: `htmlspecialchars()` untuk output

### Code Uniqueness:
- `generateUniqueCode()` membuat kode random + timestamp
- `UNIQUE KEY` di database untuk mencegah duplikasi

### Double-Scan Prevention:
- Check `attendance` table sebelum insert
- Cegah insert duplikat dengan `UNIQUE KEY`

### Session Management:
- Optional: Bisa ditambahkan `$_SESSION` untuk guest tracking

---

## 📱 API Response Examples

### Success Scan:
```json
{
  "success": true,
  "guest_name": "Budi Santoso",
  "event_name": "Seminar AI 2026",
  "event_date": "15 Februari 2026",
  "event_time": "09:00 WIB",
  "event_location": "Gedung A Lantai 3",
  "scan_time": "03/02/2026 14:30:45",
  "already_attended": false
}
```

### Already Attended:
```json
{
  "success": true,
  "guest_name": "Budi Santoso",
  "event_name": "Seminar AI 2026",
  "event_date": "15 Februari 2026",
  "event_time": "09:00 WIB",
  "event_location": "Gedung A Lantai 3",
  "scan_time": "03/02/2026 14:30:45",
  "already_attended": true
}
```

### Invalid Code:
```json
{
  "success": false,
  "message": "Kode undangan tidak ditemukan atau tidak valid"
}
```

---

## 🚀 Performance Tips

1. **Database Indexing**: 
   - `idx_event_date` pada events
   - `idx_invitation_code` pada invitations
   - `idx_event_attendance` pada attendance

2. **Caching**:
   - Browser caching di `.htaccess`
   - GZIP compression enabled

3. **Query Optimization**:
   - Join queries untuk mengurangi queries
   - WHERE clause untuk filter data

---

## 📞 Debugging

### Check PHP Errors:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

### Check Database:
```sql
-- Lihat data events
SELECT * FROM events;

-- Lihat data invitations
SELECT * FROM invitations;

-- Lihat attendance
SELECT * FROM attendance;

-- Count attendance per event
SELECT event_id, COUNT(*) as total_attended
FROM attendance
GROUP BY event_id;
```

### Check Connection:
- Buka: `/test_connection.php`
- Verifikasi semua test ✅ hijau

---

**Happy Coding!** 🎉

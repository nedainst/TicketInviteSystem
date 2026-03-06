# Admin Setup & Login Guide

## 🚀 Setup Database & Admin Account

### Langkah 1: Jalankan Setup
1. Buka browser dan akses: `http://localhost/e_invite/setup_admin.php`
2. Script akan otomatis membuat:
   - Tabel `admin_users`
   - Akun admin default

### Langkah 2: Login Admin
1. Akses halaman login: `http://localhost/e_invite/admin_login.php`
2. Gunakan kredensial berikut:
   - **Username:** `admin`
   - **Password:** `admin123`

---

## 📋 Fitur Admin Dashboard

### 1. Statistik Real-time
- Total acara
- Total undangan
- Total kehadiran
- Acara mendatang

### 2. Layout 2 Kolom
**Kolom Kiri:** Form Buat Acara Baru
- Input nama acara
- Tanggal & waktu
- Lokasi
- Deskripsi

**Kolom Kanan:** Daftar Acara
- List semua acara
- Statistik per acara (undangan & kehadiran)
- Quick actions:
  - Generate undangan
  - Lihat laporan
  - Scan kehadiran
  - Hapus acara

### 3. Fitur Security
- Session-based authentication
- Password hashing (bcrypt)
- Auto redirect jika belum login
- Logout functionality

---

## 🔐 Menambah Admin Baru

Untuk menambah admin baru, jalankan query SQL berikut:

```sql
-- Generate password hash terlebih dahulu menggunakan PHP
-- password_hash('password_anda', PASSWORD_DEFAULT)

INSERT INTO admin_users (username, password, full_name, email) 
VALUES ('username_baru', '$2y$10$...', 'Nama Lengkap', 'email@example.com');
```

Atau buat file PHP untuk generate password:

```php
<?php
echo password_hash('password_anda', PASSWORD_DEFAULT);
?>
```

---

## 📱 Responsive Design

Dashboard admin sudah responsive untuk:
- Desktop (1024px+): Layout 2 kolom penuh
- Tablet (768px-1023px): Layout 2 kolom compact
- Mobile (<768px): Layout 1 kolom stack

---

## 🎨 Fitur Tampilan

### Statistik Cards
- 4 card statistik dengan icon colorful
- Real-time data dari database
- Gradient background

### Form Create Event
- Field validation
- Date & time picker
- Textarea untuk deskripsi
- Button dengan gradient & shadow effect

### Event List
- Card-based layout
- Hover effect yang smooth
- Statistics badge (undangan & kehadiran)
- Action buttons dengan color coding

---

## 🔄 Alur Kerja Admin

1. **Login** → admin_login.php
2. **Dashboard** → admin.php
3. **Buat Acara** → Form di kolom kiri
4. **Generate Undangan** → generate_invitation.php
5. **Lihat Laporan** → report.php
6. **Scan Kehadiran** → scan.php
7. **Logout** → Kembali ke login

---

## ⚙️ File Structure

```
e_invite/
├── admin_login.php      # Halaman login admin
├── admin.php            # Dashboard admin (protected)
├── setup_admin.php      # Setup database & admin account
└── database.sql         # SQL schema (updated dengan admin_users)
```

---

## 💡 Tips

1. **Ganti password default** setelah pertama kali login
2. **Backup database** secara berkala
3. **Hapus setup_admin.php** setelah setup selesai
4. **Gunakan HTTPS** di production environment

---

## 🐛 Troubleshooting

### Tidak bisa login?
- Pastikan tabel `admin_users` sudah dibuat
- Jalankan `setup_admin.php` lagi
- Cek koneksi database di `config.php`

### Session tidak tersimpan?
- Pastikan `session_start()` sudah dipanggil
- Cek konfigurasi PHP session

### Layout tidak responsive?
- Clear browser cache
- Pastikan viewport meta tag ada
- Gunakan browser modern

---

Selamat menggunakan! 🎉

# TicketInviteSystem (Laravel + React)

Sistem manajemen undangan digital, pendaftaran peserta online, pengiriman email tiket QR, dan presensi acara berbasis **Laravel 13 + Inertia.js + React + Tailwind CSS v4**.

> Kode PHP prosedural versi sebelumnya diarsipkan pada folder `legacy/` sebagai referensi.

---

## Fitur Utama

### Portal Publik & Tamu
- **Katalog Acara:** Menampilkan daftar acara aktif, kuota kursi tersedia, dan arsip acara yang telah selesai.
- **Pendaftaran Online:** Formulir pendaftaran peserta langsung dari halaman detail acara.
- **Cek Status Pendaftaran:** Peserta dapat memantau status persetujuan (`pending`, `approved`, `rejected`) menggunakan alamat email.
- **Tiket Digital & QR Pass:** Kartu tiket digital dengan QR Code SVG (`qrcode.react`), tombol salin tautan, cetak/simpan PDF, serta konfirmasi kehadiran (**RSVP**) langsung.

### Panel Admin & Operasional (RBAC 3 Peran)
- **Ringkasan Dashboard:** Metrik tingkat kehadiran, total tiket terbit, grafik tren check-in 7 hari, perbandingan kehadiran per acara (`recharts`), antrean persetujuan cepat, dan feed check-in terbaru.
- **Manajemen Acara:** CRUD acara lengkap dengan kategori, jadwal, kuota, dan kontrol buka/tutup pendaftaran.
- **Undangan Tamu & Impor CSV:** Pembuatan undangan satuan, impor tamu massal via CSV (beserta template CSV), dan penyalinan tautan tiket.
- **Pusat Pengiriman Email:**
  - Kirim email undangan otomatis saat membuat undangan atau kirim ulang per tamu.
  - Kirim email undangan massal per acara (`unsent` atau `all`).
  - Kirim pengingat acara **H-3** dan **H-1** dengan proteksi anti-duplikasi harian (`reminder_logs`), baik lewat UI maupun CLI (`php artisan events:send-reminders`).
  - Otomatis mengirim email tiket QR saat pendaftaran online disetujui panitia.
  - Fitur **Uji Konfigurasi Email** langsung dari modal admin.
- **Verifikasi Pendaftaran Online:** Setujui (otomatis menerbitkan kode QR unik) atau tolak pendaftaran beserta alasan.
- **Scanner QR Check-In:** Pemindaian via kamera perangkat (`html5-qrcode`) maupun input manual / barcode scanner USB dengan pengunci acara aktif dan pencegahan check-in ganda.
- **Laporan Kehadiran & Ekspor CSV:** Filter berdasarkan acara, sumber (`invitation` / `registration`), dan ekspor ke CSV (UTF-8 BOM).
- **Manajemen Multi-Admin & Log Aktivitas:** Pengelolaan akun (`super_admin`, `admin`, `operator`) serta audit trail setiap aksi penting.
- **REST API v1:** Endpoint JSON di `/api/v1/health`, `/api/v1/events`, `/api/v1/events/{event}/stats`, `/api/v1/ticket/{code}`, dan `/api/v1/checkin`.

---

## Teknologi

- **Backend:** PHP 8.5, Laravel 13, Inertia.js Laravel, SQLite / MySQL
- **Frontend:** React 19, Inertia.js React, Tailwind CSS v4, Phosphor Icons, Recharts, `qrcode.react`, `html5-qrcode`
- **Build Tool:** Vite 8

---

## Instalasi Lokal

1. **Install dependensi PHP & Node.js:**
   ```bash
   composer install
   npm install
   ```

2. **Siapkan environment & key:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Migrasi & seeder database (SQLite default):**
   ```bash
   php artisan migrate --seed
   ```

4. **Build aset frontend & jalankan server:**
   ```bash
   npm run build
   php artisan serve
   ```
   Untuk mode development dengan hot-reload:
   ```bash
   npm run dev
   ```

---

## Konfigurasi Email (SMTP Gmail)

Secara default `.env` menggunakan `MAIL_MAILER=log`. Untuk mengirim ke inbox asli (misalnya Gmail App Password tanpa spasi):

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=emailanda@gmail.com
MAIL_PASSWORD=apppassword16karakter
MAIL_SCHEME=smtp
MAIL_FROM_ADDRESS=emailanda@gmail.com
MAIL_FROM_NAME="TicketInvite"
```

Setelah mengubah `.env`, bersihkan cache konfigurasi:
```bash
php artisan config:clear
```

---

## Akun Bawaan Seeder

Password untuk seluruh akun bawaan adalah `admin123`:

| Peran | Username | Email | Hak Akses |
| :--- | :--- | :--- | :--- |
| Super Admin | `admin` | `admin@ticketinvite.local` | Akses penuh sistem & kelola admin |
| Admin Acara | `panitia` | `nadia@ticketinvite.local` | Kelola acara, undangan, pendaftaran, laporan, scanner |
| Operator Scan | `scanner` | `raka@ticketinvite.local` | Dashboard, scanner QR, dan laporan |

---

## Pengujian

```bash
php artisan test
```

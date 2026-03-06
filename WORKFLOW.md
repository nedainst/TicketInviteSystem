# 🔄 Alur Lengkap Sistem Absensi dengan Guest Dashboard

## 📱 Skenario Lengkap Penggunaan

### **Fase 1: Setup oleh Admin** 🏢

```
1. Admin → admin.php → Buat Acara
   └─ Isi detail acara (nama, tanggal, waktu, lokasi)
   └─ Klik "Buat Acara"

2. Admin → Halaman admin → Klik "Buat Undangan"
   └─ Isi data tamu (nama, email, telepon)
   └─ Klik "Generate Undangan"
   └─ Sistem generate kode unik untuk setiap tamu

3. Admin → Dapat 2 Pilihan Link Undangan:
   ├─ Link Undangan: guest_dashboard.php?code=XXX
   │  └─ Tamu bisa input kode atau scan langsung dari dashboard
   └─ Link Invitation: invitation.php?code=XXX
      └─ Tamu langsung lihat undangan dengan QR Code
```

### **Fase 2: Tamu Menerima Undangan** 📨

#### **Opsi A: Via Link Dashboard**
```
Tamu menerima link dari Admin:
http://localhost/e_invite/guest_dashboard.php?code=A1B2C3D4E5F6

Saat Tamu Klik Link:
├─ Membuka halaman guest_dashboard.php
├─ Jika belum input kode:
│  ├─ Tab 1: Input Manual - Tamu ketik kode undangan
│  └─ Tab 2: Scan QR - Tamu scan QR dari undangan fisik/digital
└─ Jika sudah input kode:
   └─ Tampil dashboard dengan detail acara
```

#### **Opsi B: Via Link Undangan**
```
Tamu menerima link dari Admin:
http://localhost/e_invite/invitation.php?code=A1B2C3D4E5F6

Saat Tamu Klik Link:
├─ Membuka halaman undangan digital
├─ Tampil detail acara lengkap
├─ Tampil QR Code undangan
├─ Tamu bisa klik link ke "Dashboard Tamu"
└─ Buka halaman guest_dashboard.php
```

### **Fase 3: Tamu Check-in** ✅

#### **Skenario 1: Check-in via Dashboard**
```
Tamu sudah di halaman guest_dashboard.php dengan kode undangan:

Step 1: Lihat Detail Acara
├─ Tanggal acara
├─ Waktu acara
├─ Lokasi acara
└─ Deskripsi acara

Step 2: Pilih Cara Check-in
├─ Opsi 1: Tunjukkan QR Code ke Petugas
│  ├─ Petugas buka scan.php
│  ├─ Petugas arahkan kamera ke QR di dashboard tamu
│  ├─ Sistem otomatis scan & catat kehadiran
│  └─ Tamu lihat status berubah menjadi "Sudah Check-in" ✅
│
└─ Opsi 2: Input Manual ke Petugas
   ├─ Tamu baca kode undangan ke petugas
   ├─ Petugas buka scan.php → Tab "Input Manual"
   ├─ Petugas ketik kode undangan
   ├─ Sistem validasi & catat kehadiran
   └─ Tamu lihat status berubah menjadi "Sudah Check-in" ✅
```

#### **Skenario 2: Check-in via Halaman Scan (Offline)**
```
Petugas di lokasi membawa:
- Laptop/Tablet dengan halaman scan.php
- Atau smartphone dengan scan.php di browser

Alur:
1. Petugas buka scan.php (sudah ada di device)
2. Tamu tunjukkan QR Code (dari screenshot/digital)
3. Petugas arahkan kamera ke QR Code tamu
4. Sistem scan & validasi otomatis
5. Tampil nama tamu + status "Berhasil Check-in"
6. Tamu bisa masuk ke acara
```

### **Fase 4: Admin Monitoring** 📊

```
Admin → report.php:
├─ Pilih acara
├─ Lihat statistik:
│  ├─ Total undangan terkirim
│  ├─ Total tamu sudah hadir
│  ├─ Total tamu belum hadir
│  └─ Persentase kehadiran
└─ Lihat detail per tamu:
   ├─ Nama tamu
   ├─ Status (hadir/belum hadir)
   └─ Waktu check-in
```

---

## 🔗 URL Penting untuk Sharing

### Admin Sharing ke Tamu:

**Option 1: Share Dashboard Link (Recommended)**
```
http://localhost/e_invite/guest_dashboard.php?code=A1B2C3D4E5F6

Keuntungan:
- Tamu langsung bisa check-in di dashboard
- Bisa input kode atau scan QR
- User-friendly
- Real-time status update
```

**Option 2: Share Undangan Link**
```
http://localhost/e_invite/invitation.php?code=A1B2C3D4E5F6

Keuntungan:
- Tampil undangan yang formal
- QR Code langsung terlihat
- Ada link ke dashboard juga
```

**Option 3: Share Kode Saja**
```
Kode: A1B2C3D4E5F6

Tamu buka: guest_dashboard.php
Kemudian input kode di sana
```

---

## 📊 Alur Data Lengkap

```
┌─────────────────────────────────────────────────────┐
│ ADMIN MEMBUAT UNDANGAN                              │
└─────────────────────────────────────────────────────┘
                        ↓
┌─────────────────────────────────────────────────────┐
│ SISTEM GENERATE KODE UNIK & QR CODE                 │
│ - invitation_code: A1B2C3D4E5F6                      │
│ - invitation.php?code=A1B2C3D4E5F6                   │
│ - guest_dashboard.php?code=A1B2C3D4E5F6              │
└─────────────────────────────────────────────────────┘
                        ↓
┌─────────────────────────────────────────────────────┐
│ ADMIN SHARE LINK KE TAMU                            │
│ Via WhatsApp/Email/Telegram                         │
└─────────────────────────────────────────────────────┘
                        ↓
┌─────────────────────────────────────────────────────┐
│ TAMU KLIK LINK / INPUT KODE                         │
│ GUEST_DASHBOARD.PHP                                 │
└─────────────────────────────────────────────────────┘
                        ↓
┌─────────────────────────────────────────────────────┐
│ TAMU LIHAT DETAIL ACARA                             │
│ - Nama Acara                                        │
│ - Tanggal & Waktu                                   │
│ - Lokasi                                            │
│ - QR Code Undangan                                  │
└─────────────────────────────────────────────────────┘
                        ↓
┌─────────────────────────────────────────────────────┐
│ TAMU CHECK-IN OPTION 1: SCAN QR                     │
│ Via Petugas di Lokasi                               │
│ Petugas: scan.php → Arahkan ke QR                   │
└─────────────────────────────────────────────────────┘
              ATAU
┌─────────────────────────────────────────────────────┐
│ TAMU CHECK-IN OPTION 2: INPUT MANUAL                │
│ Via Petugas di Lokasi                               │
│ Petugas: scan.php → Input Manual → Ketik Kode       │
└─────────────────────────────────────────────────────┘
                        ↓
┌─────────────────────────────────────────────────────┐
│ VALIDASI & CATAT KEHADIRAN                          │
│ INSERT INTO attendance:                             │
│ - invitation_id: XXX                                │
│ - event_id: XXX                                     │
│ - scan_time: 2026-02-03 14:30:00                    │
│ - scan_status: 'hadir'                              │
└─────────────────────────────────────────────────────┘
                        ↓
┌─────────────────────────────────────────────────────┐
│ TAMU LIHAT KONFIRMASI CHECK-IN                      │
│ Dashboard Update: Status = "✅ Sudah Check-in"       │
│ Tampil waktu check-in                               │
└─────────────────────────────────────────────────────┘
                        ↓
┌─────────────────────────────────────────────────────┐
│ ADMIN LIHAT LAPORAN REAL-TIME                       │
│ report.php → Select Acara → Lihat Statistik         │
│ - Total Hadir vs Belum Hadir                        │
│ - Persentase Kehadiran                              │
│ - Detail per Tamu & Waktu Check-in                  │
└─────────────────────────────────────────────────────┘
```

---

## 💡 Tips Penggunaan

### ✅ Yang Direkomendasikan:

1. **Share Guest Dashboard Link**
   - Paling interaktif untuk tamu
   - Tamu bisa check-in mandiri
   - Real-time status update

2. **Siapkan 2 Device**
   - Device 1: Admin untuk membuat acara & lihat laporan
   - Device 2: Untuk scanning (scan.php) di lokasi acara

3. **Test Sebelum Acara**
   - Test link dashboard
   - Test scanner dengan berbagai device
   - Test input manual sebagai backup

4. **Backup Koneksi**
   - Siapkan input manual jika camera bermasalah
   - Print beberapa kode backup
   - Catat nama tamu sebagai fallback

### ❌ Jangan Lakukan:

- Jangan share config.php atau database credentials
- Jangan hapus database tanpa backup
- Jangan biarkan test_connection.php di production
- Jangan ubah database langsung, gunakan admin panel
- Jangan share link scannya ke tamu (hanya untuk petugas)

---

## 🎯 Troubleshooting

### **Tamu: "Kode tidak ditemukan"**
→ Cek apakah admin sudah generate undangan
→ Cek apakah kode diketik benar (case sensitive)
→ Cek apakah undangan sudah dibuat untuk acara tersebut

### **Petugas: "Kamera tidak jalan"**
→ Izinkan akses kamera di browser settings
→ Gunakan HTTPS atau localhost
→ Gunakan input manual sebagai alternatif

### **Admin: "Laporan tidak update"**
→ Refresh halaman (F5)
→ Cek apakah ada yang sudah check-in
→ Cek database connection

### **Tamu: "QR Code tidak muncul"**
→ Clear browser cache
→ Cek koneksi internet (butuh CDN untuk library)
→ Coba browser lain

---

## 📞 Support

Jika ada pertanyaan atau kendala:
1. Baca dokumentasi di README.md
2. Lihat QUICKSTART.md untuk guide cepat
3. Baca INSTALL.md untuk setup
4. Cek troubleshooting section ini

**Selamat menggunakan Sistem Absensi Acara!** 🎉

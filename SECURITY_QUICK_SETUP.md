# 🚀 Quick Setup: Sistem Keamanan Anti-Kecurangan

## ⚡ 3 Langkah Setup (5 Menit)

### ✅ Step 1: Setup Database (2 menit)
```bash
1. Buka phpMyAdmin → http://localhost/phpmyadmin
2. Pilih database: event_attendance
3. Klik tab "SQL"
4. Copy paste isi file: setup_security.sql
5. Klik "Go"
6. Tunggu sampai muncul: ✅ Tabel keamanan berhasil dibuat!
```

### ✅ Step 2: Verify Files (1 menit)
File sudah tersedia, cek:
```
✓ SecurityManager.php - Class keamanan
✓ validate.php (updated) - Validasi dengan security
✓ security_monitoring.php - Dashboard monitoring
✓ setup_security.sql - SQL script
```

### ✅ Step 3: Test System (2 menit)
```bash
1. Login ke admin panel
2. Klik menu "🛡️ Security Monitoring"
3. Seharusnya muncul dashboard (statistics = 0)
4. Coba scan QR code untuk test
5. Refresh security monitoring → data muncul
```

---

## 🎯 Fitur yang Langsung Aktif

### ✅ Otomatis Berjalan:
1. **Duplicate Prevention** - Cegah scan ganda
2. **Rate Limiting** - Max 5 scan/menit, 20 scan/jam
3. **Device Tracking** - Log device fingerprint
4. **IP Tracking** - Log IP address
5. **Suspicious Detection** - Auto detect anomali
6. **Comprehensive Logging** - Semua scan tercatat

### ⚙️ Perlu Konfigurasi (Optional):
1. **Time Window** - Set di edit event
2. **GPS Location** - Set di edit event
3. **Blacklist** - Manual add via monitoring page

---

## 🔧 Konfigurasi Event Security

### Default Settings (Sudah Aktif):
```
✅ Security Enabled: ON
✅ Duplicate Prevention: ON
✅ Max Scan Per Device: 1
✅ Time Window Before: 60 menit
✅ Time Window After: 180 menit
❌ GPS Location Required: OFF (default)
```

### Cara Ubah Settings:
1. Buka events.php
2. Edit event yang ingin dikonfigurasi
3. Scroll ke "Security Settings" (jika ada form)
4. Atau edit manual via SQL:
```sql
UPDATE events 
SET security_enabled = TRUE,
    scan_time_window_before = 30,    -- 30 menit sebelum
    scan_time_window_after = 120,    -- 2 jam setelah
    require_location = TRUE,          -- Wajib GPS
    location_radius = 100            -- Radius 100 meter
WHERE id = 1;  -- ID event
```

---

## 📊 Monitoring Dashboard

### Akses:
```
URL: http://localhost/e_invite/security_monitoring.php
Menu: 🛡️ Security Monitoring
```

### Fitur:
- **Statistics**: Real-time metrics
- **Suspicious Activities**: Log aktivitas mencurigakan
- **Blacklist Management**: Block IP/device
- **Filter**: By event & time range
- **Actions**: Resolve activities, manage blacklist

---

## 🚨 Testing Scenarios

### Test 1: Duplicate Scan
```
1. Scan QR code pertama kali → Success
2. Scan QR code yang sama lagi → Blocked
3. Message: "Anda sudah melakukan check-in pada [waktu]"
```

### Test 2: Rate Limiting
```
1. Scan 6 kali dalam 1 menit → 6th scan blocked
2. Message: "Terlalu banyak percobaan scan"
3. IP auto-blacklist temporary (1 jam)
```

### Test 3: Time Window (Perlu config dulu)
```
1. Set event: Time Window Before = 10 menit
2. Scan 15 menit sebelum acara → Blocked
3. Message: "Check-in belum dibuka"
```

### Test 4: GPS Location (Perlu config + GPS)
```
1. Set event: Require Location = TRUE, Radius = 50m
2. Scan dari jarak > 50m → Blocked
3. Message: "Anda berada X meter dari lokasi acara"
```

---

## ⚙️ Advanced Configuration

### 1. Ubah Rate Limit Threshold
Edit `SecurityManager.php`:
```php
const MAX_SCANS_PER_MINUTE = 10;  // Default: 5
const MAX_SCANS_PER_HOUR = 50;    // Default: 20
const SUSPICIOUS_SCAN_INTERVAL = 5; // Default: 3 (seconds)
```

### 2. Disable Security untuk Event Tertentu
```sql
UPDATE events SET security_enabled = FALSE WHERE id = ?;
```

### 3. Manual Blacklist IP
Via dashboard atau SQL:
```sql
INSERT INTO security_blacklist 
(blacklist_type, value, reason, blocked_by) 
VALUES ('ip', '192.168.1.100', 'Suspicious activity', 1);
```

### 4. Cleanup Old Logs (Maintenance)
```sql
-- Hapus logs > 6 bulan
DELETE FROM scan_logs WHERE scan_time < DATE_SUB(NOW(), INTERVAL 6 MONTH);

-- Hapus activities > 3 bulan yang sudah resolved
DELETE FROM suspicious_activities 
WHERE resolved = TRUE 
AND resolved_at < DATE_SUB(NOW(), INTERVAL 3 MONTH);
```

---

## 📱 Frontend GPS Integration (Optional)

Tambahkan ke scan_qr.php atau scan.php:

```javascript
// Request GPS permission
if (navigator.geolocation) {
    navigator.geolocation.getCurrentPosition(
        function(position) {
            // Kirim GPS saat scan
            const formData = new FormData();
            formData.append('code', qrCode);
            formData.append('latitude', position.coords.latitude);
            formData.append('longitude', position.coords.longitude);
            
            fetch('validate.php', {
                method: 'POST',
                body: formData
            });
        },
        function(error) {
            console.error('GPS Error:', error);
            // Scan tetap bisa jalan jika require_location = FALSE
        }
    );
}
```

---

## 🎯 Best Practices

### ✅ DO:
1. Monitor security dashboard daily
2. Resolve suspicious activities promptly
3. Test settings sebelum event besar
4. Backup database termasuk security tables
5. Clean old logs secara berkala
6. Review blacklist entries

### ❌ DON'T:
1. Disable security tanpa alasan kuat
2. Set rate limit terlalu ketat (user frustasi)
3. Set location radius terlalu kecil
4. Ignore suspicious activities
5. Blacklist tanpa investigasi

---

## 🐛 Troubleshooting

### Issue: "Class 'SecurityManager' not found"
```bash
Solution: Pastikan file SecurityManager.php ada di root folder
Location: c:\laragon\www\e_invite\SecurityManager.php
```

### Issue: "Table 'scan_logs' doesn't exist"
```bash
Solution: Jalankan setup_security.sql
Check: SHOW TABLES LIKE '%scan%';
```

### Issue: Semua scan diblokir
```bash
1. Cek security_monitoring.php
2. Lihat blacklist → Hapus IP/device
3. Atau disable security temporary:
   UPDATE events SET security_enabled = FALSE WHERE id = ?;
```

### Issue: GPS tidak terdeteksi
```bash
1. Pastikan browser support Geolocation API
2. Check HTTPS (GPS butuh HTTPS di production)
3. User harus allow location permission
4. Fallback: Set require_location = FALSE
```

---

## 📈 Success Metrics

Setelah 1 minggu, cek metrics:
```
✅ Success Rate > 95%
✅ Duplicate Rate < 5%
✅ Suspicious Rate < 2%
✅ Block Rate < 1%
```

Jika metrics bagus = Security working well! 🎉

---

## 🔄 Rollback (Jika Ada Masalah)

### Rollback Database:
```sql
-- Backup dulu sebelum rollback!
DROP TABLE IF EXISTS scan_logs;
DROP TABLE IF EXISTS suspicious_activities;
DROP TABLE IF EXISTS security_blacklist;
DROP TABLE IF EXISTS scan_rate_limit;
DROP TABLE IF EXISTS qr_tokens;

ALTER TABLE attendance DROP COLUMN IF EXISTS ip_address;
ALTER TABLE attendance DROP COLUMN IF EXISTS device_fingerprint;
ALTER TABLE attendance DROP COLUMN IF EXISTS location_lat;
ALTER TABLE attendance DROP COLUMN IF EXISTS location_lng;
ALTER TABLE attendance DROP COLUMN IF EXISTS scan_source;

ALTER TABLE events DROP COLUMN IF EXISTS security_enabled;
-- ... (drop all security columns)
```

### Rollback Code:
```bash
# Revert validate.php ke versi lama
git checkout HEAD^ validate.php

# Atau manual: Hapus baris SecurityManager
```

---

## 📞 Need Help?

1. Read documentation: SECURITY_SYSTEM_GUIDE.md
2. Check logs: security_monitoring.php
3. Test SQL: Run queries manually in phpMyAdmin
4. Debug: Add error_log() in SecurityManager.php
5. Contact developer

---

**✨ Setup Complete! Sistem keamanan siap melindungi absensi Anda! ✨**

**Next Steps:**
1. ✅ Test scan dengan QR code
2. ✅ Monitor dashboard
3. ✅ Konfigurasi event settings
4. ✅ Enable GPS (optional)
5. ✅ Enjoy secure attendance! 🎉

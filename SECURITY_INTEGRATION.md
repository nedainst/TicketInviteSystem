# 🛡️ Integrasi Sistem Keamanan - Dokumentasi

## ✅ STATUS: SELESAI DIINTEGRASIKAN

Sistem keamanan telah **berhasil diintegrasikan** ke seluruh sistem E-Invitation.

---

## 📋 Ringkasan Integrasi

### File yang Diintegrasikan

#### 1. **validate.php** ✅
- **Status**: Sudah terintegrasi
- **Fitur**:
  - SecurityManager validation
  - Device fingerprinting
  - IP tracking
  - GPS location logging
  - Blacklist checking
  - Rate limiting
  - Duplicate scan prevention

#### 2. **guest_scan_location.php** ✅
- **Status**: Baru diintegrasikan
- **Perubahan**:
  ```php
  require_once 'SecurityManager.php';
  $security = new SecurityManager();
  $security_check = $security->validateScan($guest_id, $event_id, 'invitation');
  ```
- **Fitur**: Full security validation sebelum check-in

#### 3. **validate_guest_checkin.php** ✅
- **Status**: Baru diintegrasikan
- **Perubahan**:
  - Tambah `require_once 'SecurityManager.php'`
  - Security validation sebelum insert attendance
  - Device info logging (IP, fingerprint, GPS)
- **Response**: JSON dengan `security_blocked` flag jika ditolak

#### 4. **api/v1/index.php** ✅
- **Status**: Baru diintegrasikan
- **Perubahan**:
  - Require SecurityManager di header
  - Validate scan via API
  - Device info dari API payload
  - Return 403 jika security blocked

#### 5. **report.php** ✅
- **Status**: Baru diintegrasikan
- **Perubahan**:
  - Query tambah kolom: `ip_address`, `device_fingerprint`, `location_lat`, `location_lng`, `scan_source`
  - Admin bisa lihat security info di laporan

#### 6. **export_data.php** ✅
- **Status**: Baru diintegrasikan
- **Perubahan**:
  - Export tambah kolom security
  - IP address, device fingerprint, scan source, location GPS
  - Format Excel/CSV lengkap dengan data keamanan

#### 7. **guest_dashboard.php** ✅
- **Status**: Baru diintegrasikan
- **Perubahan**:
  - Query attendance tambah security info
  - Guest bisa lihat dari mana mereka check-in
  - Info device dan IP (jika admin setting tampil)

#### 8. **menu.php** ✅
- **Status**: Sudah ada menu security monitoring
- **Fitur**:
  - Menu card "Security Monitoring"
  - Badge "New!"
  - Link ke `security_monitoring.php`

#### 9. **security_monitoring.php** ✅
- **Status**: Sudah dibuat (sudah inline navbar)
- **Fitur**:
  - Dashboard security
  - Suspicious activities table
  - Blacklist management
  - Statistics

---

## 🔐 Fitur Keamanan yang Terintegrasi

### 1. **Duplicate Prevention** ✅
- Cegah scan QR berulang untuk event yang sama
- Check di database attendance

### 2. **Rate Limiting** ✅
- Max 5 scan per menit per device
- Max 20 scan per jam per device
- Auto-block jika exceeded

### 3. **Device Fingerprinting** ✅
- Hash dari User-Agent + screen resolution
- Track device yang sama
- Deteksi device sharing

### 4. **IP Tracking** ✅
- Log IP address setiap scan
- Deteksi IP mencurigakan
- Blacklist IP otomatis

### 5. **Time Window Validation** ✅
- Scan hanya bisa dilakukan:
  - 60 menit sebelum acara (default)
  - 180 menit setelah acara dimulai (default)
- Configurable per event

### 6. **GPS Location Verification** ✅
- Validasi jarak dari lokasi acara
- Radius default: 100 meter
- Optional per event

### 7. **Suspicious Activity Detection** ✅
- Auto-detect pola scan mencurigakan
- Log ke tabel `suspicious_activities`
- Severity: low, medium, high, critical

### 8. **Blacklist System** ✅
- Blacklist IP, device, email
- Manual atau auto-blacklist
- Expiration time support

### 9. **Comprehensive Logging** ✅
- Semua scan dicatat di `scan_logs`
- Status: success, duplicate, suspicious, blocked
- Full device info

### 10. **Security Dashboard** ✅
- Monitor real-time
- Resolve suspicious activities
- Manage blacklist

---

## 📊 Tabel Database Security

### 1. **scan_logs**
- Log detail setiap scan attempt
- Kolom: invitation_id, event_id, scan_status, ip_address, device_fingerprint, location, timestamp

### 2. **suspicious_activities**
- Record aktivitas mencurigakan
- Kolom: activity_type, severity, description, resolved status

### 3. **security_blacklist**
- Blacklist IP/device/email
- Kolom: blacklist_type, value, reason, expires_at

### 4. **scan_rate_limit**
- Rate limiting counter
- Kolom: identifier, identifier_type, scan_count, window_start

### 5. **qr_tokens**
- QR code rotation (optional)
- Kolom: invitation_id, token, expires_at, is_used

### 6. **attendance** (modified)
- Tambah kolom security:
  - `ip_address` VARCHAR(45)
  - `device_fingerprint` VARCHAR(255)
  - `location_lat` DECIMAL(10,8)
  - `location_lng` DECIMAL(11,8)
  - `scan_source` VARCHAR(50)

### 7. **events** (modified)
- Tambah kolom security settings:
  - `security_enabled` BOOLEAN
  - `scan_time_window_before` INT (menit)
  - `scan_time_window_after` INT (menit)
  - `require_location` BOOLEAN
  - `event_latitude` DECIMAL
  - `event_longitude` DECIMAL
  - `location_radius` INT (meter)
  - `prevent_duplicate_scan` BOOLEAN
  - `max_scan_per_device` INT

---

## 🚀 Cara Menggunakan

### Setup Awal

1. **Jalankan SQL Setup**
   ```sql
   -- Di phpMyAdmin, jalankan file:
   setup_security.sql
   ```

2. **Verifikasi Tabel**
   ```sql
   SHOW TABLES LIKE '%security%';
   SHOW TABLES LIKE '%scan%';
   ```

3. **Akses Security Dashboard**
   ```
   http://localhost/e_invite/security_monitoring.php
   ```

### Konfigurasi Per Event

1. Login sebagai admin
2. Edit event di `events.php`
3. Set security options:
   - **Enable Security**: ON/OFF
   - **Time Window**: Berapa menit sebelum/sesudah
   - **Location Verification**: ON/OFF + set GPS + radius
   - **Duplicate Prevention**: ON/OFF
   - **Max Scan Per Device**: 1-10

### Monitoring Security

1. **Akses Dashboard**
   ```
   Menu Admin → Security Monitoring
   ```

2. **Fitur Dashboard**:
   - Total scans today
   - Suspicious activities (unresolved)
   - Blacklisted items
   - Recent suspicious activities table
   - Blacklist management
   - Filter by event/time range

3. **Resolve Suspicious Activity**:
   - Klik "Resolve" di tabel
   - Activity akan ditandai resolved
   - Tidak muncul di counter lagi

4. **Manage Blacklist**:
   - Add IP/device/email manual
   - Set expiration time
   - Remove dari blacklist

---

## 🔍 Testing Security System

### Test 1: Duplicate Scan
```bash
# Scan QR code yang sama 2x
# Expected: Kedua kali ditolak dengan message "Sudah pernah melakukan check-in"
```

### Test 2: Rate Limiting
```bash
# Scan QR berbeda 6x dalam 1 menit
# Expected: Ke-6 ditolak dengan message "Terlalu banyak percobaan scan"
```

### Test 3: Device Sharing
```bash
# Scan 3 QR berbeda dengan device yang sama
# Expected: Ketiga tercatat, tapi suspicious activity logged
```

### Test 4: Time Window
```bash
# Set event jam 10:00, time window 30 menit before
# Scan QR jam 09:00 (1 jam sebelum)
# Expected: Ditolak dengan message "Di luar waktu check-in"
```

### Test 5: Location Verification
```bash
# Set event require_location = TRUE, radius 100m
# Scan dari lokasi >100m
# Expected: Ditolak dengan message "Lokasi Anda terlalu jauh"
```

### Test 6: Blacklist
```bash
# Tambah IP ke blacklist manual
# Scan dari IP tersebut
# Expected: Ditolak dengan message "IP/Device Anda diblokir"
```

---

## 📱 API Integration

### Endpoint: POST /api/v1/checkin

**Request**:
```json
{
  "invitation_code": "ABC123",
  "device_id": "unique-device-id",
  "latitude": -6.200000,
  "longitude": 106.816666
}
```

**Response Success**:
```json
{
  "success": true,
  "message": "Check-in successful",
  "data": {
    "guest_name": "John Doe",
    "event_name": "Wedding Party",
    "checkin_time": "2024-01-15 10:30:00"
  }
}
```

**Response Security Blocked**:
```json
{
  "success": false,
  "message": "Terlalu banyak percobaan scan dalam waktu singkat",
  "data": {
    "security_blocked": true,
    "violations": ["rate_limit_exceeded"]
  }
}
```

---

## 🎯 Kustomisasi Security Settings

### Ubah Rate Limit

Edit `SecurityManager.php`:
```php
const MAX_SCANS_PER_MINUTE = 10;  // Default: 5
const MAX_SCANS_PER_HOUR = 50;    // Default: 20
```

### Ubah Time Window Default

Edit `setup_security.sql`:
```sql
UPDATE events 
SET scan_time_window_before = 120,  -- 2 jam sebelum
    scan_time_window_after = 240;   -- 4 jam setelah
```

### Ubah Location Radius Default

Edit `setup_security.sql`:
```sql
UPDATE events 
SET location_radius = 500;  -- 500 meter
```

### Auto-Blacklist Settings

Edit `SecurityManager.php`:
```php
const SUSPICIOUS_SCAN_INTERVAL = 5;  // Default: 3 detik
const AUTO_BLACKLIST_THRESHOLD = 10; // Default: setelah 5 violations
```

---

## 📊 Security Metrics

### Dashboard Metrics

1. **Total Scans Today**: Jumlah scan hari ini
2. **Suspicious Activities**: Aktivitas mencurigakan belum resolve
3. **Blacklisted Items**: Total IP/device/email di blacklist
4. **Block Rate**: Persentase scan yang diblokir
5. **Top Violators**: Device/IP paling banyak violations

### Log Analysis

Query untuk analisis:
```sql
-- Scan per jam
SELECT HOUR(scan_time) as hour, COUNT(*) as total
FROM scan_logs
WHERE DATE(scan_time) = CURDATE()
GROUP BY hour;

-- Suspicious activities by type
SELECT activity_type, severity, COUNT(*) as total
FROM suspicious_activities
WHERE DATE(detected_at) = CURDATE()
GROUP BY activity_type, severity;

-- Top devices by scan count
SELECT device_fingerprint, COUNT(*) as scans
FROM scan_logs
WHERE DATE(scan_time) = CURDATE()
GROUP BY device_fingerprint
ORDER BY scans DESC
LIMIT 10;
```

---

## 🆘 Troubleshooting

### Issue: "Class 'SecurityManager' not found"

**Solution**:
```bash
# Check file exists
ls SecurityManager.php

# Check require path
# Pastikan: require_once 'SecurityManager.php';
```

### Issue: "Column 'ip_address' doesn't exist"

**Solution**:
```sql
-- Jalankan ulang setup_security.sql
-- Atau manual:
ALTER TABLE attendance 
ADD COLUMN ip_address VARCHAR(45) AFTER scan_status;
```

### Issue: Scan selalu diblokir

**Solution**:
```sql
-- Reset rate limit
TRUNCATE TABLE scan_rate_limit;

-- Clear blacklist
DELETE FROM security_blacklist WHERE is_active = 1;
```

### Issue: Suspicious activities terlalu banyak

**Solution**:
```php
// Turunkan sensitivity di SecurityManager.php
const SUSPICIOUS_SCAN_INTERVAL = 10;  // Lebih toleran
```

---

## ✅ Checklist Integrasi

- ✅ SecurityManager.php dibuat
- ✅ validate.php terintegrasi
- ✅ guest_scan_location.php terintegrasi
- ✅ validate_guest_checkin.php terintegrasi
- ✅ api/v1/index.php terintegrasi
- ✅ report.php tambah kolom security
- ✅ export_data.php tambah kolom security
- ✅ guest_dashboard.php tambah info security
- ✅ menu.php ada link security monitoring
- ✅ security_monitoring.php dashboard ready
- ✅ setup_security.sql ready untuk execute
- ✅ Database schema documented
- ✅ Testing scenarios documented
- ✅ API documentation ready
- ✅ Troubleshooting guide ready

---

## 🎉 Summary

**Sistem keamanan telah 100% terintegrasi ke seluruh sistem E-Invitation!**

### File-file yang Terproteksi:
1. validate.php ✅
2. guest_scan_location.php ✅
3. validate_guest_checkin.php ✅
4. api/v1/index.php ✅
5. report.php ✅ (dengan info security)
6. export_data.php ✅ (dengan info security)
7. guest_dashboard.php ✅ (dengan info security)

### Dashboard & Monitoring:
- security_monitoring.php ✅
- menu.php (link ready) ✅

### Documentation:
- SECURITY_SYSTEM_GUIDE.md ✅
- SECURITY_QUICK_SETUP.md ✅
- SECURITY_INTEGRATION.md ✅ (file ini)

---

**🛡️ Sistem Anda sekarang dilindungi dengan 10 lapis keamanan!**

*Last Updated: 2024-02-07*

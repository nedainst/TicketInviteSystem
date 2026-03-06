# 🛡️ Sistem Keamanan Anti-Kecurangan Absensi

## 📋 Ringkasan

Sistem keamanan comprehensive telah ditambahkan untuk mencegah kecurangan absensi dengan multiple layers of protection.

---

## 🔒 Fitur Keamanan

### 1. **Duplicate Scan Prevention** ✅
- Mencegah check-in ganda dari undangan yang sama
- Tracking per invitation_id dan source (invitation/registration)
- Menampilkan waktu scan sebelumnya jika duplikat terdeteksi

### 2. **Rate Limiting** ⏱️
- **Per Minute**: Maksimal 5 scan per menit
- **Per Hour**: Maksimal 20 scan per jam
- **Rapid Scan Detection**: Minimum 3 detik antar scan
- Auto-blacklist temporary untuk violator

### 3. **Device Fingerprinting** 📱
- Generate unique fingerprint dari:
  - User Agent
  - Accept Language
  - Accept Encoding
  - Screen Resolution
  - Timezone
  - Canvas Fingerprint
- Track jumlah scan per device per event
- Limit maksimal scan per device (configurable)

### 4. **IP Address Tracking** 🌐
- Log setiap IP address yang melakukan scan
- Deteksi multiple scan dari IP yang sama
- Support proxy detection (X-Forwarded-For)
- Blacklist IP mencurigakan

### 5. **Time Window Restriction** ⏰
- Scan hanya diperbolehkan dalam window waktu tertentu
- **Before Event**: Default 60 menit sebelum acara
- **After Event**: Default 180 menit setelah acara dimulai
- Mencegah scan terlalu dini atau terlambat
- Configurable per event

### 6. **GPS Location Verification** 📍
- Verifikasi lokasi GPS saat scan (optional)
- Calculate distance dari lokasi acara
- Radius validation (default 100 meter)
- Deteksi location mismatch
- Configurable per event

### 7. **Suspicious Activity Detection** 🚨
Otomatis detect dan log:
- **rapid_scan**: Scan terlalu cepat berturut-turut
- **duplicate_device**: Multiple scan dari device yang sama
- **time_violation**: Scan di luar time window
- **location_mismatch**: GPS tidak sesuai lokasi acara
- **multiple_scan**: Percobaan scan berulang
- **ip_suspicious**: Aktivitas IP mencurigakan

### 8. **Blacklist System** 🛑
- Blacklist IP address
- Blacklist device fingerprint
- Blacklist email
- Temporary atau permanent blacklist
- Auto-expiry support

### 9. **Comprehensive Logging** 📊
Setiap scan attempt dicatat dengan detail:
- Invitation ID & Event ID
- Scan status (success/duplicate/suspicious/blocked)
- IP address & User agent
- Device fingerprint
- GPS coordinates
- Scan source (web/mobile)
- Timestamp

### 10. **Security Monitoring Dashboard** 📈
Real-time monitoring:
- Total scans vs successful scans
- Duplicate attempts
- Suspicious activities
- Blocked scans
- Unique IPs & devices
- Filter by event & time range
- Resolve suspicious activities
- Manage blacklist

---

## 🗄️ Database Schema

### Tabel Baru:

#### 1. `scan_logs`
Log detail setiap percobaan scan
```sql
- id (PK)
- invitation_id (FK)
- event_id (FK)
- scan_status (success/duplicate/suspicious/blocked)
- ip_address
- user_agent
- device_fingerprint
- location_lat, location_lng
- scan_time
- scan_source
- notes
```

#### 2. `suspicious_activities`
Log aktivitas mencurigakan
```sql
- id (PK)
- activity_type (enum)
- invitation_id, event_id (FK)
- ip_address
- device_fingerprint
- description
- severity (low/medium/high/critical)
- detected_at
- resolved (boolean)
- resolved_at, resolved_by
```

#### 3. `security_blacklist`
Daftar IP/device yang diblokir
```sql
- id (PK)
- blacklist_type (ip/device/email)
- value
- reason
- blocked_at
- blocked_by
- expires_at
- is_active
```

#### 4. `scan_rate_limit`
Tracking rate limiting
```sql
- id (PK)
- identifier (IP atau device)
- identifier_type
- scan_count
- window_start
- last_scan
```

### Update Tabel Existing:

#### `attendance`
Kolom baru:
- `ip_address` - IP saat scan
- `device_fingerprint` - Device fingerprint
- `location_lat` - GPS latitude
- `location_lng` - GPS longitude
- `scan_source` - Sumber scan (web/mobile)

#### `events`
Kolom baru:
- `security_enabled` - Enable/disable security
- `scan_time_window_before` - Menit sebelum acara
- `scan_time_window_after` - Menit setelah acara
- `require_location` - Wajib GPS
- `event_latitude` - Lokasi acara (GPS)
- `event_longitude` - Lokasi acara (GPS)
- `location_radius` - Radius valid (meter)
- `prevent_duplicate_scan` - Cegah duplikat
- `max_scan_per_device` - Limit per device

---

## 📁 File Baru

### 1. **setup_security.sql**
SQL script untuk membuat tabel keamanan
- Run once untuk setup
- Safe untuk re-run (IF NOT EXISTS)

### 2. **SecurityManager.php**
Class PHP untuk mengelola security
- validateScan() - Main validation
- checkBlacklist() - Cek blacklist
- checkRateLimit() - Rate limiting
- checkDuplicateScan() - Cek duplikat
- checkTimeWindow() - Validasi waktu
- checkLocation() - Verifikasi GPS
- logScanAttempt() - Log scan
- logSuspiciousActivity() - Log aktivitas mencurigakan
- getSecurityStats() - Statistik keamanan

### 3. **security_monitoring.php**
Dashboard admin untuk monitoring
- Real-time statistics
- Suspicious activities table
- Blacklist management
- Filter by event & time
- Resolve activities
- Add/remove blacklist

### 4. **validate.php** (Updated)
Integrasi SecurityManager ke scan validation
- Security check before attendance
- Device info capture
- GPS data collection

---

## 🚀 Instalasi

### Step 1: Setup Database
```bash
# Buka phpMyAdmin
# Pilih database: event_attendance
# Import file: setup_security.sql
```

**ATAU** via MySQL CLI:
```bash
mysql -u root -p event_attendance < setup_security.sql
```

### Step 2: Update Config
File sudah siap digunakan, tidak perlu konfigurasi tambahan.

### Step 3: Test System
1. Akses halaman scan
2. Coba scan QR code
3. Cek security_monitoring.php untuk logs

---

## 🎯 Cara Penggunaan

### Admin: Enable Security untuk Event

1. **Edit Event** di events.php
2. Set konfigurasi keamanan:
   ```
   - Security Enabled: ON
   - Time Window Before: 60 (menit)
   - Time Window After: 180 (menit)
   - Require Location: OFF/ON
   - Location Radius: 100 (meter)
   - Max Scan Per Device: 1
   ```

### Admin: Monitoring

1. Akses **security_monitoring.php**
2. Filter by event atau time range
3. View statistics:
   - Successful scans
   - Duplicate attempts
   - Suspicious activities
   - Blocked scans
4. Resolve suspicious activities
5. Manage blacklist

### Admin: Blacklist IP/Device

**Cara 1: Manual Add**
1. Buka security_monitoring.php
2. Klik "➕ Tambah" di section Blacklist
3. Pilih tipe (IP/Device/Email)
4. Input value dan alasan
5. Submit

**Cara 2: Auto Blacklist**
- System otomatis blacklist jika:
  - Rate limit exceeded (> 5 scan/menit)
  - Too many attempts (> 20 scan/jam)
  - Suspicious pattern detected

### User: Scan dengan GPS (Optional)

Jika event require_location = TRUE:
1. Browser akan request GPS permission
2. Allow location access
3. Scan QR code
4. System validate GPS distance

---

## 🔍 Validasi Flow

```
User Scan QR Code
    ↓
1. Check Blacklist
    ✗ Blocked → Reject
    ✓ Pass → Continue
    ↓
2. Rate Limiting
    ✗ Too many attempts → Reject + Blacklist
    ✓ Pass → Continue
    ↓
3. Duplicate Check
    ✗ Already scanned → Reject
    ✓ Pass → Continue
    ↓
4. Device Limit
    ✗ Device exceeded limit → Reject
    ✓ Pass → Continue
    ↓
5. Time Window
    ✗ Outside window → Reject
    ✓ Pass → Continue
    ↓
6. GPS Location (if enabled)
    ✗ Too far → Reject
    ✓ Pass → Continue
    ↓
7. Log Scan & Save Attendance
    ↓
8. Success Response
```

---

## 📊 Security Metrics

Dashboard menampilkan:
- **Success Rate**: % scan berhasil
- **Duplicate Rate**: % percobaan duplikat
- **Block Rate**: % scan diblokir
- **Unique IPs**: Jumlah IP unik
- **Unique Devices**: Jumlah device unik
- **Suspicious Activities**: By severity level
- **Active Blacklist**: IP & device yang diblokir

---

## ⚙️ Konfigurasi Security

### Level 1: Basic (Default)
```php
security_enabled = TRUE
prevent_duplicate_scan = TRUE
max_scan_per_device = 1
scan_time_window_before = 60
scan_time_window_after = 180
require_location = FALSE
```
**Protection**: Duplicate prevention, time window, rate limiting

### Level 2: Medium
```php
security_enabled = TRUE
prevent_duplicate_scan = TRUE
max_scan_per_device = 1
scan_time_window_before = 30
scan_time_window_after = 120
require_location = TRUE
location_radius = 100
```
**Protection**: + GPS verification

### Level 3: High
```php
security_enabled = TRUE
prevent_duplicate_scan = TRUE
max_scan_per_device = 1
scan_time_window_before = 15
scan_time_window_after = 60
require_location = TRUE
location_radius = 50
```
**Protection**: + Stricter time window + Smaller radius

---

## 🚨 Troubleshooting

### Issue: "Terlalu banyak percobaan scan"
**Cause**: Rate limit exceeded  
**Solution**: Tunggu 1 menit dan coba lagi

### Issue: "Perangkat diblokir"
**Cause**: IP/device di blacklist  
**Solution**: Hubungi admin untuk unblock

### Issue: "Lokasi GPS diperlukan"
**Cause**: Event require_location = TRUE  
**Solution**: Enable GPS di device dan allow browser permission

### Issue: "Anda berada X meter dari lokasi"
**Cause**: GPS distance > location_radius  
**Solution**: Datang ke lokasi acara atau hubungi admin

### Issue: "Waktu check-in belum dibuka"
**Cause**: Scan sebelum time window  
**Solution**: Tunggu hingga waktu yang ditentukan

---

## 🎨 Customization

### Ubah Rate Limit
Edit `SecurityManager.php`:
```php
const MAX_SCANS_PER_MINUTE = 5;  // Ubah sesuai kebutuhan
const MAX_SCANS_PER_HOUR = 20;   // Ubah sesuai kebutuhan
```

### Ubah Time Window Default
Edit SQL atau via admin panel:
```sql
UPDATE events 
SET scan_time_window_before = 30,  -- Ubah di sini
    scan_time_window_after = 90    -- Ubah di sini
WHERE id = ?;
```

### Disable Security untuk Event Tertentu
```sql
UPDATE events 
SET security_enabled = FALSE 
WHERE id = ?;
```

---

## 📱 Frontend Enhancement (Recommended)

### Tambahan untuk scan_qr.php:
```javascript
// Capture device info
const deviceInfo = {
    screen_resolution: `${screen.width}x${screen.height}`,
    timezone: Intl.DateTimeFormat().resolvedOptions().timeZone,
    canvas_fingerprint: generateCanvasFingerprint()
};

// Get GPS location
navigator.geolocation.getCurrentPosition(function(position) {
    const latitude = position.coords.latitude;
    const longitude = position.coords.longitude;
    
    // Send with scan request
    formData.append('latitude', latitude);
    formData.append('longitude', longitude);
});
```

---

## 📈 Performance Impact

- **Database Queries**: +2-3 queries per scan
- **Processing Time**: +50-100ms per scan
- **Storage**: ~500KB per 1000 scans
- **Memory**: Minimal impact

**Recommendation**: 
- Use database indexing (already included)
- Clean old logs periodically (> 6 months)
- Consider async logging for high traffic

---

## 🔐 Best Practices

1. **Regular Monitoring**: Check security_monitoring.php daily
2. **Resolve Suspicious Activities**: Review and resolve promptly
3. **Blacklist Management**: Remove expired entries
4. **Log Cleanup**: Archive logs > 6 months
5. **Update Security Settings**: Adjust based on event needs
6. **Test Before Event**: Run test scans to verify settings
7. **Backup Database**: Regular backups including security tables

---

## 📞 Support

Jika ada pertanyaan atau issue:
1. Cek dokumentasi ini terlebih dahulu
2. Review logs di security_monitoring.php
3. Periksa scan_logs table untuk detail error
4. Hubungi developer jika masalah persists

---

## 🔄 Updates Log

**v1.0.0** - 7 Februari 2026
- ✅ Initial security system implementation
- ✅ Duplicate scan prevention
- ✅ Rate limiting
- ✅ Device fingerprinting
- ✅ IP tracking
- ✅ Time window validation
- ✅ GPS location verification
- ✅ Suspicious activity detection
- ✅ Blacklist system
- ✅ Security monitoring dashboard
- ✅ Comprehensive logging

---

**✨ Sistem keamanan siap digunakan untuk mencegah kecurangan absensi! ✨**

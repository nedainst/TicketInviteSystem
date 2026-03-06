# 📋 Quick Reference Card - Admin Cheat Sheet

## 🔐 Login Credentials

**Default Account:**
```
URL: /login.php
Username: admin
Password: admin123
Role: Super Admin
```
⚠️ **GANTI PASSWORD SETELAH LOGIN PERTAMA!**

---

## 🎯 Quick Access URLs

| Fitur | URL | Role |
|-------|-----|------|
| Login | `/login.php` | Public |
| Dashboard | `/dashboard.php` | All |
| Kelola Acara | `/admin.php` | Admin+ |
| Generate Undangan | `/generate_invitation.php` | Admin+ |
| Import Tamu | `/import_guests.php` | Admin+ |
| Scan QR | `/scan.php` | All |
| Laporan | `/report.php` | All |
| Export Data | `/export_data.php` | Admin+ |
| Kelola Admin | `/manage_admin.php` | Admin+ |
| Activity Log | `/activity_log.php` | Admin+ |
| Logout | `/logout.php` | All |

---

## 👥 Role Permissions

### Super Admin (Full Access)
✅ Semua fitur  
✅ Create Super Admin  
✅ Delete any admin  
✅ Full system control  

### Admin
✅ Dashboard, CRUD Events  
✅ Generate/Import/Export  
✅ Manage other admins  
❌ Create Super Admin  

### Operator (Limited)
✅ Dashboard (view only)  
✅ Scan QR Code  
✅ View reports  
❌ Create/Edit/Delete  

---

## 📧 Email Configuration

### File: `EmailService.php`

```php
// SMTP Settings (Gmail Example)
'smtp_host' => 'smtp.gmail.com',
'smtp_port' => 587,
'smtp_username' => 'your-email@gmail.com',
'smtp_password' => 'your-app-password',
'from_email' => 'your-email@gmail.com',
'from_name' => 'Sistem Absensi Acara',
'use_smtp' => true
```

### Gmail Setup:
1. Enable 2FA di Google Account
2. Generate App Password
3. Gunakan App Password (bukan password akun)

---

## 📥 Import CSV Format

**File harus berisi header:**
```csv
Nama,Email,Telepon
John Doe,john@example.com,08123456789
Jane Smith,jane@example.com,08198765432
```

**Rules:**
- ✅ Kolom **Nama** wajib diisi
- ✅ Email & Telepon optional
- ✅ Encoding: UTF-8
- ✅ Format: CSV (Excel harus dikonversi dulu)

---

## ⏰ Cron Job Setup

### File: `send_reminders.php`

**Schedule (jalankan jam 8 pagi setiap hari):**

#### Linux/Mac:
```bash
crontab -e
# Add this line:
0 8 * * * php /full/path/to/send_reminders.php
```

#### Windows Task Scheduler:
```
Action: Start a Program
Program: C:\php\php.exe
Arguments: C:\laragon\www\e_invite\send_reminders.php
Trigger: Daily at 8:00 AM
```

---

## 📱 API Quick Reference

### Base URL
```
http://your-domain.com/api/v1/
```

### Authentication
```
Header: X-API-Key: YOUR_SECRET_API_KEY_HERE
```

### Key Endpoints

**Get Events:**
```bash
GET /events
GET /events/1
GET /events?upcoming=true
```

**Get Invitations:**
```bash
GET /invitations?event_id=1
GET /invitations?code=ABC123
```

**Check-in:**
```bash
POST /checkin
Body: {"invitation_code": "ABC123"}
```

**Validate:**
```bash
POST /validate
Body: {"invitation_code": "ABC123"}
```

**Stats:**
```bash
GET /stats
GET /stats/1
```

---

## 🔧 Database Quick Commands

### Backup Database:
```bash
mysqldump -u root -p event_attendance > backup_$(date +%Y%m%d).sql
```

### Restore Database:
```bash
mysql -u root -p event_attendance < backup_20260204.sql
```

### Update from Old Version:
```sql
-- Run DATABASE_UPDATE.sql
source /path/to/DATABASE_UPDATE.sql
```

---

## 🐛 Troubleshooting Quick Fixes

### Login Gagal
```
1. Check username/password
2. Clear browser cache
3. Check database connection
4. Verify session.save_path writable
```

### Email Tidak Terkirim
```
1. Check EmailService.php config
2. Verify SMTP credentials
3. Check internet connection
4. Test with mail() function first
5. Check spam folder
```

### QR Scanner Tidak Jalan
```
1. Allow camera permission
2. Use HTTPS (not HTTP)
3. Check browser compatibility
4. Test with different browser
5. Ensure good lighting
```

### Import CSV Gagal
```
1. Check file format (CSV, not XLSX)
2. Ensure UTF-8 encoding
3. Verify column headers match
4. Remove special characters
5. Check nama column not empty
```

### Dashboard Tidak Muncul
```
1. Check login session
2. Verify database connection
3. Check Chart.js CDN loaded
4. Clear browser cache
5. Check JavaScript console errors
```

---

## 📊 Database Table Reference

### events
```sql
id, event_name, event_date, event_time, 
event_location, event_description, created_at
```

### invitations
```sql
id, event_id, invitation_code, guest_name, 
guest_email, guest_phone, qr_code_path, created_at
```

### attendance
```sql
id, invitation_id, event_id, scan_time, scan_status
```

### admin_users ⭐
```sql
id, username, password, full_name, email, 
role, is_active, created_at, last_login
```

### activity_logs ⭐
```sql
id, admin_id, action, description, 
ip_address, created_at
```

### reminder_logs ⭐
```sql
id, event_id, invitation_id, reminder_type, 
sent_date, created_at
```

---

## 🎨 Common Tasks

### Buat Acara Baru
```
1. Login → Dashboard
2. Click "Kelola Acara"
3. Fill form → Click "Buat Acara"
```

### Import Tamu Bulk
```
1. Prepare CSV file
2. Click "Import Tamu"
3. Select event
4. Upload file → Import
```

### Generate Undangan
```
1. Click "Buat Undangan"
2. Select event
3. Fill guest data
4. Generate → Email auto sent!
```

### Export Laporan
```
1. Open "Laporan"
2. Select event
3. Click "Export Excel" or "Export CSV"
```

### Tambah Admin Baru
```
1. Click "Kelola Admin"
2. Fill form (username, password, role)
3. Click "Tambah Admin"
```

---

## 🔒 Security Checklist

Daily:
- [ ] Check activity logs
- [ ] Monitor failed login attempts
- [ ] Review new admin accounts

Weekly:
- [ ] Backup database
- [ ] Clear old logs (if needed)
- [ ] Update passwords (recommended)

Monthly:
- [ ] Review all admin accounts
- [ ] Delete unused admin
- [ ] Check disk space (qrcodes folder)
- [ ] Update system if available

---

## 📞 Emergency Contacts

**System Issues:**
1. Check documentation first
2. Review error messages
3. Check activity log
4. Contact system admin

**Database Issues:**
```sql
-- Check connection
SELECT 1;

-- Check tables
SHOW TABLES;

-- Count records
SELECT COUNT(*) FROM events;
```

---

## 💡 Pro Tips

✨ **Import Efficiency**: Gunakan bulk import untuk 50+ tamu  
✨ **Email Test**: Test email ke diri sendiri dulu  
✨ **Backup Regular**: Set auto backup daily  
✨ **Activity Review**: Check log setiap hari  
✨ **Role Management**: Gunakan role sesuai kebutuhan  
✨ **Mobile API**: Integrate dengan mobile app untuk fleksibilitas  

---

## 📚 Documentation Files

| File | Purpose |
|------|---------|
| `README.md` | Main documentation |
| `FEATURE_LIST.md` | All features list |
| `ADMIN_MANUAL.md` | Complete admin guide |
| `API_DOCUMENTATION.md` | API reference |
| `ARCHITECTURE.md` | System architecture |
| `UPGRADE_SUMMARY.md` | Upgrade info |
| `WORKFLOW.md` | System workflows |

---

## 🎯 Keyboard Shortcuts

| Action | Shortcut |
|--------|----------|
| Logout | `Ctrl + Shift + L` (manual via menu) |
| Refresh Dashboard | `F5` or `Ctrl + R` |
| Search | `Ctrl + F` |
| Print Report | `Ctrl + P` |

---

## ⚡ Quick Commands

### Clear All Sessions (Emergency):
```php
// Add to any admin page temporarily
session_start();
session_destroy();
echo "All sessions cleared";
```

### Reset Admin Password:
```sql
UPDATE admin_users 
SET password = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' 
WHERE username = 'admin';
-- New password: admin123
```

### Clear Activity Logs (Old):
```sql
DELETE FROM activity_logs 
WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY);
```

---

**Print this and keep near your workstation! 📋**

**Last Updated:** February 4, 2026  
**Version:** 2.0 Enhanced

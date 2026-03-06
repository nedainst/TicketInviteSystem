# 📋 Fitur Pendaftaran Peserta Acara

## Overview
Sistem pendaftaran online yang memungkinkan peserta mendaftar ke acara, dengan approval dari admin, dan otomatis mengirimkan undangan via email.

## ✨ Fitur Utama

### 1. Form Pendaftaran Publik (register.php)
- **Mobile-Friendly Design**: Responsive untuk semua perangkat
- **Validasi Form**: Email, nomor telepon, required fields
- **Cek Duplikat**: Mencegah pendaftaran ganda dengan email yang sama
- **Status Tracking**: Notifikasi jika sudah terdaftar/pending/approved/rejected
- **Tema Konsisten**: Menggunakan blue-white gradient (#3b82f6 → #60a5fa)

### 2. Admin Management (admin_registrations.php)
- **Dashboard Statistik**: Total, pending, approved, rejected
- **Filter Data**: Filter by status dan event
- **View Detail**: Modal untuk lihat semua informasi peserta
- **Approve/Reject**: Tombol aksi dengan konfirmasi
- **Responsive Table**: Mobile-friendly data table

### 3. Approval System (approve_registration.php)
**Approve:**
- Generate QR Code unik (format: REG-{id}-{timestamp})
- Update status ke 'approved'
- Buat gambar QR Code via generate_qr_image.php
- Kirim email undangan dengan QR Code embedded
- Email berisi link ke halaman undangan online
- Log aktivitas approval

**Reject:**
- Update status ke 'rejected'
- Simpan alasan penolakan
- Kirim email pemberitahuan penolakan
- Log aktivitas rejection

### 4. Email Invitation (approve_registration.php)
**Template Email Approval:**
- HTML responsive dengan gradient header
- Informasi acara lengkap (nama, tanggal, lokasi)
- QR Code embedded sebagai inline image
- Link ke undangan online (my_registration.php)
- Reminder untuk tunjukkan QR saat check-in

**Template Email Rejection:**
- Pemberitahuan penolakan yang sopan
- Alasan penolakan yang jelas
- Informasi kontak untuk pertanyaan

### 5. My Registration Page (my_registration.php)
**Fitur:**
- Tampilan undangan yang elegan dan modern
- QR Code interaktif (dapat di-download)
- Informasi lengkap acara
- Share ke WhatsApp, Email, Copy Link
- Tombol Print untuk cetak undangan
- Responsive mobile design
- Validasi status (hanya approved yang bisa akses)

**Share Options:**
- WhatsApp: Pre-filled message dengan link
- Email: Subject & body otomatis terisi
- Copy Link: One-click copy dengan notifikasi

## 🗄️ Database Schema

### Tabel: `registrations`
```sql
id                  INT (Primary Key, Auto Increment)
event_id            INT (Foreign Key → events.id)
name                VARCHAR(255) - Nama peserta
email               VARCHAR(255) - Email peserta
phone               VARCHAR(20) - Nomor telepon
address             TEXT - Alamat lengkap
status              ENUM('pending','approved','rejected')
registered_at       TIMESTAMP - Waktu pendaftaran
approved_at         TIMESTAMP - Waktu approval
approved_by         INT - Admin yang approve
rejection_reason    TEXT - Alasan jika ditolak
notes               TEXT - Catatan tambahan dari peserta
qr_code             VARCHAR(255) - Kode QR unik
invitation_sent     TINYINT(1) - Flag email terkirim
```

**Indexes:**
- PRIMARY: id
- INDEX: event_id, status, email
- COMPOSITE: (status, event_id), (email, event_id)

## 🔄 User Flow

### Peserta Flow:
1. **Akses Form**: Buka register.php dari homepage atau direct link
2. **Isi Form**: Pilih event, isi nama, email, telepon, alamat
3. **Submit**: System cek duplikasi dan validasi
4. **Konfirmasi**: Tampil pesan sukses "Menunggu persetujuan admin"
5. **Menunggu**: Status = 'pending' di database
6. **Email Approval**: Terima email undangan jika disetujui
7. **Akses Undangan**: Klik link atau scan QR dari email
8. **View & Share**: Lihat undangan, download QR, atau share

### Admin Flow:
1. **Access Dashboard**: Login → Menu → Kelola Pendaftaran
2. **View List**: Lihat semua pendaftaran dengan filter
3. **Check Statistik**: Pending, Approved, Rejected counts
4. **View Detail**: Klik tombol "Detail" untuk info lengkap
5. **Decision**:
   - **Approve**: Klik "✅ Setujui" → Konfirmasi → System kirim email otomatis
   - **Reject**: Klik "❌ Tolak" → Isi alasan → Konfirmasi → System kirim email
6. **Verification**: Status updated, email sent automatically

## 📧 Email Templates

### Approval Email
- **Subject**: "Undangan Acara: {Event Name}"
- **Content**: 
  - Welcome message dengan nama peserta
  - Detail acara (nama, tanggal, lokasi)
  - QR Code embedded (200x200px)
  - Kode text untuk referensi
  - CTA button ke halaman undangan online
  - Important note untuk tunjukkan QR saat check-in
- **Attachment**: QR Code PNG (inline dengan CID)

### Rejection Email
- **Subject**: "Pemberitahuan Pendaftaran Acara: {Event Name}"
- **Content**:
  - Greeting dengan nama peserta
  - Informasi penolakan yang sopan
  - Alasan penolakan (dari admin)
  - Contact info untuk pertanyaan

## 🎨 Design System

### Color Scheme (Blue-White Theme)
- **Primary**: #3b82f6 (Blue 500)
- **Primary Dark**: #2563eb (Blue 600)
- **Primary Light**: #60a5fa (Blue 400)
- **Success**: #10b981 (Green)
- **Warning**: #f59e0b (Amber)
- **Danger**: #ef4444 (Red)
- **Gradients**: `linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%)`

### Typography
- **Font**: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto
- **Heading**: 700 weight, clamp responsive sizes
- **Body**: 400-600 weight, 14-16px

### Components
- **Cards**: 20px border-radius, white background, shadow
- **Buttons**: 12px border-radius, gradient backgrounds, hover effects
- **Forms**: 10px border-radius, 2px borders, focus states
- **Modals**: Centered overlay, backdrop blur, slide-up animation

## 🔒 Security Features

### Input Validation
- Email format validation (FILTER_VALIDATE_EMAIL)
- SQL Injection prevention (prepared statements)
- XSS prevention (htmlspecialchars on output)
- Required field validation

### Access Control
- Admin pages: Session check + redirect
- Public pages: No authentication required
- API endpoints: JSON input, session validation
- QR Code validation: Database lookup + status check

### Rate Limiting
- Prevent spam registrations (via email check)
- Duplicate detection per event
- Activity logging for security audit

## 📱 Mobile Optimization

### Responsive Breakpoints
- Desktop: > 640px
- Mobile: ≤ 640px

### Mobile Features
- Touch-friendly buttons (min 44px height)
- Font size 16px (prevent iOS zoom)
- Single column layouts
- Swipe-friendly modals
- Fast tap responses (no hover delays)
- Optimized form inputs
- Auto-focus prevention on mobile

## 🔗 Integration Points

### Files Created
1. **REGISTRATION_UPDATE.sql** - Database schema
2. **install_registration.php** - DB installation script
3. **register.php** - Public registration form
4. **admin_registrations.php** - Admin management page
5. **get_registration_detail.php** - API for registration details
6. **approve_registration.php** - API for approve/reject
7. **my_registration.php** - Invitation display page

### Files Modified
1. **menu.php** - Added "Kelola Pendaftaran" menu item
2. **index.php** - Added "Daftar Sebagai Peserta" CTA button

### Dependencies
- **config.php** - Database connection
- **EmailService.php** - Email sending
- **generate_qr_image.php** - QR code generation
- **Logger.php** (optional) - Activity logging

## 🚀 Deployment Checklist

- [x] Create database table (registrations)
- [x] Upload PHP files to server
- [x] Configure EmailService.php for SMTP
- [x] Test form submission
- [x] Test approval workflow
- [x] Test rejection workflow
- [x] Test email delivery
- [x] Test QR code generation
- [x] Test my_registration.php access
- [x] Test share functionality
- [x] Verify mobile responsiveness
- [x] Check security validations
- [x] Add menu integration
- [x] Update homepage CTA

## 📊 Usage Statistics (Track These)

### Key Metrics
- Total registrations
- Approval rate (approved / total)
- Rejection rate (rejected / total)
- Average approval time
- Email delivery success rate
- QR code scans at event
- Share link clicks

### Admin Actions Log
- Registration approvals with admin ID
- Registration rejections with reasons
- Email send status
- Access to invitation pages

## 🎯 Future Enhancements

### Potential Features
1. **Email Verification**: Verify email before showing in admin
2. **Bulk Approval**: Select multiple and approve at once
3. **Auto-Approval Rules**: Auto-approve based on criteria
4. **Payment Integration**: Optional payment for paid events
5. **Waiting List**: Auto-approve from waiting list when slots available
6. **SMS Notifications**: Send SMS in addition to email
7. **Calendar Integration**: Add to Google Calendar / iCal
8. **Social Login**: Register via Google/Facebook
9. **Custom Fields**: Dynamic fields per event
10. **Registration Deadline**: Auto-close registration before event

## 📞 Support & Maintenance

### Common Issues

**Issue**: Email tidak terkirim
**Solution**: 
- Check EmailService.php configuration
- Verify SMTP credentials
- Check spam folder
- Enable less secure apps (Gmail)

**Issue**: QR Code tidak generate
**Solution**:
- Check generate_qr_image.php file exists
- Verify qrcodes/ folder writable (777 permission)
- Check GD library installed in PHP

**Issue**: Pendaftaran duplikat
**Solution**:
- Database check on email + event_id works
- Clear browser cache
- Check database indexes

**Issue**: Mobile display broken
**Solution**:
- Viewport meta tag present
- CSS media queries active
- Test in multiple devices/browsers

### Maintenance Tasks
- Clear old logs monthly
- Backup registrations table weekly
- Monitor email delivery rate
- Review rejected registrations for patterns
- Update email templates seasonally

---

## 📄 License & Credits

**Version**: 1.0.0  
**Created**: February 2026  
**Theme**: Blue-White Modern  
**Framework**: Pure PHP + MySQL  
**Dependencies**: EmailService, QRCode Library  

---

**Note**: System fully integrated dengan existing e_invite system dan menggunakan tema biru-putih yang konsisten.

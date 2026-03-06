# 🏗️ Arsitektur Sistem - Enhanced Version

```
┌─────────────────────────────────────────────────────────────────────┐
│                     SISTEM ABSENSI ACARA v2.0                        │
│                         Enhanced Version                              │
└─────────────────────────────────────────────────────────────────────┘

┌────────────────────────────────────────────────────────────────────┐
│                          PRESENTATION LAYER                         │
├────────────────────────────────────────────────────────────────────┤
│                                                                     │
│  PUBLIC ACCESS              ADMIN ACCESS          MOBILE ACCESS     │
│  ┌──────────────┐          ┌──────────────┐     ┌──────────────┐  │
│  │ index.php    │          │ login.php ⭐ │     │ RESTful API ⭐│  │
│  │ invitation.  │          │ dashboard.php⭐│     │              │  │
│  │   php        │          │ admin.php    │     │ 6 Endpoints  │  │
│  │ guest_       │          │ generate_    │     │ JSON Response│  │
│  │   dashboard. │          │   invitation │     │ CORS Enabled │  │
│  │   php        │          │ scan.php     │     └──────────────┘  │
│  │ validate.php │          │ report.php   │                        │
│  └──────────────┘          │ export_data⭐│                        │
│                            │ import_      │                        │
│                            │   guests⭐   │                        │
│                            │ manage_admin⭐│                        │
│                            │ activity_log⭐│                        │
│                            └──────────────┘                        │
└────────────────────────────────────────────────────────────────────┘

┌────────────────────────────────────────────────────────────────────┐
│                        BUSINESS LOGIC LAYER                         │
├────────────────────────────────────────────────────────────────────┤
│                                                                     │
│  ┌─────────────────────────────────────────────────────────────┐  │
│  │ config.php - Core Functions & Database Connection          │  │
│  │ ├─ getConnection() - MySQLi                                │  │
│  │ ├─ $pdo - PDO Connection ⭐                                │  │
│  │ ├─ checkAdminLogin() ⭐                                    │  │
│  │ ├─ checkPermission() ⭐                                    │  │
│  │ ├─ logActivity() ⭐                                        │  │
│  │ └─ Helper Functions                                        │  │
│  └─────────────────────────────────────────────────────────────┘  │
│                                                                     │
│  ┌─────────────────────────────────────────────────────────────┐  │
│  │ EmailService.php ⭐ - Email Notification System            │  │
│  │ ├─ sendInvitationEmail()                                   │  │
│  │ ├─ sendReminderH3()                                        │  │
│  │ ├─ sendReminderH1()                                        │  │
│  │ └─ PHPMailer Integration                                   │  │
│  └─────────────────────────────────────────────────────────────┘  │
│                                                                     │
│  ┌─────────────────────────────────────────────────────────────┐  │
│  │ send_reminders.php ⭐ - Cron Job Automation                │  │
│  │ └─ Auto send H-3 & H-1 reminders                          │  │
│  └─────────────────────────────────────────────────────────────┘  │
│                                                                     │
└────────────────────────────────────────────────────────────────────┘

┌────────────────────────────────────────────────────────────────────┐
│                          DATA ACCESS LAYER                          │
├────────────────────────────────────────────────────────────────────┤
│                                                                     │
│  DATABASE: event_attendance                                         │
│                                                                     │
│  EXISTING TABLES:                                                   │
│  ┌──────────────────────────────────────────────────────────────┐ │
│  │ events            - Data acara                               │ │
│  │ invitations       - Data undangan & QR codes                 │ │
│  │ attendance        - Data kehadiran/check-in                  │ │
│  │ admin_users       - Data admin (updated with role ⭐)       │ │
│  └──────────────────────────────────────────────────────────────┘ │
│                                                                     │
│  NEW TABLES: ⭐                                                    │
│  ┌──────────────────────────────────────────────────────────────┐ │
│  │ activity_logs     - Log aktivitas admin                      │ │
│  │ reminder_logs     - Log reminder terkirim                    │ │
│  └──────────────────────────────────────────────────────────────┘ │
│                                                                     │
└────────────────────────────────────────────────────────────────────┘

┌────────────────────────────────────────────────────────────────────┐
│                        EXTERNAL SERVICES                            │
├────────────────────────────────────────────────────────────────────┤
│                                                                     │
│  ┌─────────────┐  ┌──────────────┐  ┌─────────────┐              │
│  │ SMTP Server │  │ Chart.js CDN │  │ QRCode.js   │              │
│  │ (Gmail etc) │  │ (Graphs)     │  │ HTML5-QRCode│              │
│  └─────────────┘  └──────────────┘  └─────────────┘              │
│                                                                     │
└────────────────────────────────────────────────────────────────────┘

┌────────────────────────────────────────────────────────────────────┐
│                         SECURITY FEATURES                           │
├────────────────────────────────────────────────────────────────────┤
│                                                                     │
│  ✅ Session Management (login.php, logout.php)                     │
│  ✅ Password Hashing (bcrypt)                                      │
│  ✅ Role-Based Access Control (3 levels)                           │
│  ✅ SQL Injection Prevention (PDO prepared statements)             │
│  ✅ XSS Protection (htmlspecialchars)                              │
│  ✅ API Key Authentication                                         │
│  ✅ Activity Logging & Audit Trail                                 │
│  ✅ IP Address Tracking                                            │
│                                                                     │
└────────────────────────────────────────────────────────────────────┘

┌────────────────────────────────────────────────────────────────────┐
│                       AUTOMATION FEATURES                           │
├────────────────────────────────────────────────────────────────────┤
│                                                                     │
│  🤖 Auto Email Undangan saat generate                              │
│  🤖 Auto Reminder H-3 (cron job)                                   │
│  🤖 Auto Reminder H-1 (cron job)                                   │
│  🤖 Auto Dashboard Refresh (30s)                                   │
│  🤖 Auto QR Code Generation                                        │
│                                                                     │
└────────────────────────────────────────────────────────────────────┘

┌────────────────────────────────────────────────────────────────────┐
│                          USER WORKFLOWS                             │
├────────────────────────────────────────────────────────────────────┤
│                                                                     │
│  ADMIN WORKFLOW:                                                    │
│  Login → Dashboard → Create Event → Import Guests (Bulk) →         │
│  Generate Invitations → Email Auto Sent → Monitor Real-time →      │
│  Export Reports                                                     │
│                                                                     │
│  GUEST WORKFLOW:                                                    │
│  Receive Email → Click Link → View Dashboard → Show QR Code →      │
│  Get Scanned → Checked In ✅                                       │
│                                                                     │
│  AUTOMATION:                                                        │
│  H-3 → Auto Email Reminder → H-1 → Auto Email Reminder →           │
│  Event Day → Check-in → Auto Update Dashboard                      │
│                                                                     │
└────────────────────────────────────────────────────────────────────┘

┌────────────────────────────────────────────────────────────────────┐
│                       INTEGRATION POINTS                            │
├────────────────────────────────────────────────────────────────────┤
│                                                                     │
│  📱 MOBILE APPS (via RESTful API)                                  │
│     ├─ Android App (Java/Kotlin)                                   │
│     ├─ iOS App (Swift)                                             │
│     ├─ React Native                                                │
│     ├─ Flutter                                                     │
│     └─ Ionic                                                       │
│                                                                     │
│  🌐 WEB SERVICES                                                   │
│     ├─ SMTP/Email Services                                         │
│     ├─ CDN Services (Chart.js)                                     │
│     └─ External APIs (future)                                      │
│                                                                     │
│  🖥️ DESKTOP                                                        │
│     └─ Browser-based access                                        │
│                                                                     │
└────────────────────────────────────────────────────────────────────┘

┌────────────────────────────────────────────────────────────────────┐
│                         FILE STRUCTURE                              │
├────────────────────────────────────────────────────────────────────┤
│                                                                     │
│  e_invite/                                                          │
│  ├── config.php                  (Core configuration)              │
│  ├── database.sql                (Database schema)                 │
│  ├── login.php ⭐                (Admin login)                     │
│  ├── logout.php ⭐               (Logout handler)                  │
│  ├── dashboard.php ⭐            (Real-time dashboard)             │
│  ├── EmailService.php ⭐         (Email service)                   │
│  ├── send_reminders.php ⭐       (Cron job)                        │
│  ├── import_guests.php ⭐        (Bulk import)                     │
│  ├── export_data.php ⭐          (Export reports)                  │
│  ├── manage_admin.php ⭐         (Admin management)                │
│  ├── activity_log.php ⭐         (Activity logs)                   │
│  ├── admin.php                   (Event management)                │
│  ├── generate_invitation.php     (Generate invites)                │
│  ├── scan.php                    (QR scanner)                      │
│  ├── report.php                  (Reports)                         │
│  ├── guest_dashboard.php         (Guest interface)                 │
│  ├── invitation.php              (Invitation view)                 │
│  ├── validate.php                (API validation)                  │
│  ├── api/                                                           │
│  │   └── v1/                                                        │
│  │       ├── index.php ⭐        (RESTful API)                     │
│  │       └── .htaccess ⭐        (API security)                    │
│  ├── qrcodes/                    (QR code storage)                 │
│  ├── assets/                                                        │
│  │   └── css/                                                       │
│  │       └── style.css           (Stylesheets)                     │
│  └── docs/                                                          │
│      ├── README.md               (Main documentation)              │
│      ├── FEATURE_LIST.md ⭐      (Feature list)                    │
│      ├── ADMIN_MANUAL.md ⭐      (Admin guide)                     │
│      ├── API_DOCUMENTATION.md ⭐ (API docs)                        │
│      └── UPGRADE_SUMMARY.md ⭐   (Upgrade summary)                 │
│                                                                     │
└────────────────────────────────────────────────────────────────────┘

Legend:
⭐ = New/Enhanced in Version 2.0
✅ = Implemented & Tested
🤖 = Automated Process
📱 = Mobile Support
🌐 = Web Service
🔒 = Security Feature

```

## Tech Stack Summary

### Backend
- **PHP 7.4+**: Core language
- **MySQL 5.7+**: Database
- **PDO & MySQLi**: Database connections
- **Session Management**: Authentication
- **bcrypt**: Password hashing

### Frontend
- **HTML5**: Markup
- **CSS3**: Styling with gradients
- **JavaScript ES6+**: Interactivity
- **Chart.js 4.4.0**: Data visualization

### Libraries
- **QRCode.js**: QR generation
- **HTML5-QRCode**: QR scanning
- **PHPMailer**: Email service (optional)

### API
- **RESTful**: Architecture
- **JSON**: Response format
- **API Key**: Authentication

---

**System Type:** Enterprise-level Event Management  
**Architecture:** Three-tier (Presentation, Business, Data)  
**Scalability:** High (with proper optimization)  
**Security Level:** ⭐⭐⭐⭐⭐ (5/5)

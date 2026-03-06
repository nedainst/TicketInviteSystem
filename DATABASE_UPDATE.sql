# 📝 Panduan Setup Database Baru

Jika Anda sudah memiliki database lama, jalankan script SQL ini untuk menambahkan tabel dan kolom baru:

```sql
-- 1. Tambah kolom role dan is_active ke tabel admin_users
ALTER TABLE admin_users 
ADD COLUMN role ENUM('super_admin', 'admin', 'operator') DEFAULT 'operator' AFTER email,
ADD COLUMN is_active TINYINT(1) DEFAULT 1 AFTER role,
ADD INDEX idx_role (role);

-- Update admin yang sudah ada menjadi super_admin
UPDATE admin_users SET role = 'super_admin' WHERE username = 'admin';

-- 2. Buat tabel activity_logs
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admin_users(id) ON DELETE CASCADE,
    INDEX idx_admin_id (admin_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Buat tabel reminder_logs
CREATE TABLE IF NOT EXISTS reminder_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_id INT NOT NULL,
    invitation_id INT NOT NULL,
    reminder_type ENUM('H-3', 'H-1') NOT NULL,
    sent_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    FOREIGN KEY (invitation_id) REFERENCES invitations(id) ON DELETE CASCADE,
    UNIQUE KEY unique_reminder (event_id, invitation_id, reminder_type, sent_date),
    INDEX idx_event_id (event_id),
    INDEX idx_sent_date (sent_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

**Selesai!** Database Anda sudah siap dengan fitur-fitur baru.

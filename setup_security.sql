-- =============================================
-- SQL Script untuk Sistem Keamanan Absensi
-- =============================================
-- Menambahkan tabel dan kolom untuk tracking keamanan
-- =============================================

-- Tabel untuk tracking scan logs (detail lengkap setiap scan)
CREATE TABLE IF NOT EXISTS scan_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invitation_id INT NOT NULL,
    event_id INT NOT NULL,
    scan_status ENUM('success', 'duplicate', 'suspicious', 'blocked') DEFAULT 'success',
    ip_address VARCHAR(45),
    user_agent TEXT,
    device_fingerprint VARCHAR(255),
    location_lat DECIMAL(10, 8) NULL,
    location_lng DECIMAL(11, 8) NULL,
    scan_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    scan_source VARCHAR(50) DEFAULT 'web',
    notes TEXT,
    INDEX idx_invitation (invitation_id),
    INDEX idx_event (event_id),
    INDEX idx_scan_time (scan_time),
    INDEX idx_ip (ip_address),
    FOREIGN KEY (invitation_id) REFERENCES invitations(id) ON DELETE CASCADE,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel untuk suspicious activities
CREATE TABLE IF NOT EXISTS suspicious_activities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    activity_type ENUM('multiple_scan', 'rapid_scan', 'duplicate_device', 'location_mismatch', 'time_violation', 'ip_suspicious') NOT NULL,
    invitation_id INT NULL,
    event_id INT NULL,
    ip_address VARCHAR(45),
    device_fingerprint VARCHAR(255),
    description TEXT,
    severity ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    detected_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    resolved BOOLEAN DEFAULT FALSE,
    resolved_at TIMESTAMP NULL,
    resolved_by INT NULL,
    INDEX idx_detected (detected_at),
    INDEX idx_severity (severity),
    INDEX idx_resolved (resolved),
    FOREIGN KEY (invitation_id) REFERENCES invitations(id) ON DELETE SET NULL,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel untuk blacklist IP dan device
CREATE TABLE IF NOT EXISTS security_blacklist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    blacklist_type ENUM('ip', 'device', 'email') NOT NULL,
    value VARCHAR(255) NOT NULL,
    reason TEXT,
    blocked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    blocked_by INT NULL,
    expires_at TIMESTAMP NULL,
    is_active BOOLEAN DEFAULT TRUE,
    UNIQUE KEY unique_blacklist (blacklist_type, value),
    INDEX idx_active (is_active),
    INDEX idx_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Update tabel attendance untuk menambahkan kolom keamanan
-- Check dan tambah kolom ip_address
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'attendance' AND COLUMN_NAME = 'ip_address');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE attendance ADD COLUMN ip_address VARCHAR(45) AFTER scan_status', 
    'SELECT "Column ip_address already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check dan tambah kolom device_fingerprint
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'attendance' AND COLUMN_NAME = 'device_fingerprint');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE attendance ADD COLUMN device_fingerprint VARCHAR(255) AFTER ip_address', 
    'SELECT "Column device_fingerprint already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check dan tambah kolom location_lat
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'attendance' AND COLUMN_NAME = 'location_lat');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE attendance ADD COLUMN location_lat DECIMAL(10, 8) NULL AFTER device_fingerprint', 
    'SELECT "Column location_lat already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check dan tambah kolom location_lng
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'attendance' AND COLUMN_NAME = 'location_lng');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE attendance ADD COLUMN location_lng DECIMAL(11, 8) NULL AFTER location_lat', 
    'SELECT "Column location_lng already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check dan tambah kolom scan_source
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'attendance' AND COLUMN_NAME = 'scan_source');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE attendance ADD COLUMN scan_source VARCHAR(50) DEFAULT "web" AFTER location_lng', 
    'SELECT "Column scan_source already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Tambah index ip_address
SET @index_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'attendance' AND INDEX_NAME = 'idx_ip');
SET @sql = IF(@index_exists = 0, 
    'ALTER TABLE attendance ADD INDEX idx_ip (ip_address)', 
    'SELECT "Index idx_ip already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Tambah index device_fingerprint
SET @index_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'attendance' AND INDEX_NAME = 'idx_device');
SET @sql = IF(@index_exists = 0, 
    'ALTER TABLE attendance ADD INDEX idx_device (device_fingerprint)', 
    'SELECT "Index idx_device already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Update tabel events untuk menambahkan pengaturan keamanan
-- Check dan tambah kolom security_enabled
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'events' AND COLUMN_NAME = 'security_enabled');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE events ADD COLUMN security_enabled BOOLEAN DEFAULT TRUE AFTER event_description', 
    'SELECT "Column security_enabled already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check dan tambah kolom scan_time_window_before
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'events' AND COLUMN_NAME = 'scan_time_window_before');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE events ADD COLUMN scan_time_window_before INT DEFAULT 60 AFTER security_enabled', 
    'SELECT "Column scan_time_window_before already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check dan tambah kolom scan_time_window_after
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'events' AND COLUMN_NAME = 'scan_time_window_after');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE events ADD COLUMN scan_time_window_after INT DEFAULT 180 AFTER scan_time_window_before', 
    'SELECT "Column scan_time_window_after already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check dan tambah kolom require_location
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'events' AND COLUMN_NAME = 'require_location');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE events ADD COLUMN require_location BOOLEAN DEFAULT FALSE AFTER scan_time_window_after', 
    'SELECT "Column require_location already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check dan tambah kolom event_latitude
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'events' AND COLUMN_NAME = 'event_latitude');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE events ADD COLUMN event_latitude DECIMAL(10, 8) NULL AFTER require_location', 
    'SELECT "Column event_latitude already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check dan tambah kolom event_longitude
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'events' AND COLUMN_NAME = 'event_longitude');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE events ADD COLUMN event_longitude DECIMAL(11, 8) NULL AFTER event_latitude', 
    'SELECT "Column event_longitude already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check dan tambah kolom location_radius
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'events' AND COLUMN_NAME = 'location_radius');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE events ADD COLUMN location_radius INT DEFAULT 100 AFTER event_longitude', 
    'SELECT "Column location_radius already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check dan tambah kolom prevent_duplicate_scan
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'events' AND COLUMN_NAME = 'prevent_duplicate_scan');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE events ADD COLUMN prevent_duplicate_scan BOOLEAN DEFAULT TRUE AFTER location_radius', 
    'SELECT "Column prevent_duplicate_scan already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check dan tambah kolom max_scan_per_device
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'events' AND COLUMN_NAME = 'max_scan_per_device');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE events ADD COLUMN max_scan_per_device INT DEFAULT 1 AFTER prevent_duplicate_scan', 
    'SELECT "Column max_scan_per_device already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Tabel untuk rate limiting
CREATE TABLE IF NOT EXISTS scan_rate_limit (
    id INT AUTO_INCREMENT PRIMARY KEY,
    identifier VARCHAR(255) NOT NULL COMMENT 'IP atau device fingerprint',
    identifier_type ENUM('ip', 'device') NOT NULL,
    scan_count INT DEFAULT 1,
    window_start TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_scan TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_identifier (identifier, identifier_type),
    INDEX idx_window (window_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel untuk QR code rotation (opsional - untuk extra security)
CREATE TABLE IF NOT EXISTS qr_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invitation_id INT NOT NULL,
    token VARCHAR(64) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    is_used BOOLEAN DEFAULT FALSE,
    used_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_token (token),
    INDEX idx_invitation (invitation_id),
    INDEX idx_expires (expires_at),
    FOREIGN KEY (invitation_id) REFERENCES invitations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default security settings untuk events yang sudah ada
UPDATE events 
SET security_enabled = TRUE,
    scan_time_window_before = 60,
    scan_time_window_after = 180,
    require_location = FALSE,
    prevent_duplicate_scan = TRUE,
    max_scan_per_device = 1
WHERE security_enabled IS NULL;

SELECT '✅ Tabel keamanan berhasil dibuat!' as status;

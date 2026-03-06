-- =============================================
-- SQL Script untuk Menghapus Fitur Kategori
-- =============================================
-- Script ini akan menghapus tabel categories dan 
-- kolom category_id dari invitations dan registrations
-- =============================================

-- Hapus foreign key dari tabel invitations
SET @constraint_name = (
    SELECT CONSTRAINT_NAME 
    FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'invitations' 
    AND COLUMN_NAME = 'category_id'
    AND CONSTRAINT_NAME != 'PRIMARY'
    LIMIT 1
);

SET @sql = IF(@constraint_name IS NOT NULL, 
    CONCAT('ALTER TABLE invitations DROP FOREIGN KEY ', @constraint_name), 
    'SELECT "No FK constraint found on invitations"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Hapus foreign key dari tabel registrations
SET @constraint_name = (
    SELECT CONSTRAINT_NAME 
    FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'registrations' 
    AND COLUMN_NAME = 'category_id'
    AND CONSTRAINT_NAME != 'PRIMARY'
    LIMIT 1
);

SET @sql = IF(@constraint_name IS NOT NULL, 
    CONCAT('ALTER TABLE registrations DROP FOREIGN KEY ', @constraint_name), 
    'SELECT "No FK constraint found on registrations"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Hapus index idx_category_id dari invitations jika ada
SET @index_exists = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.STATISTICS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'invitations' 
    AND INDEX_NAME = 'idx_category_id'
);

SET @sql = IF(@index_exists > 0, 
    'ALTER TABLE invitations DROP INDEX idx_category_id', 
    'SELECT "Index idx_category_id not found on invitations"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Hapus index idx_category_id dari registrations jika ada
SET @index_exists = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.STATISTICS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'registrations' 
    AND INDEX_NAME = 'idx_category_id'
);

SET @sql = IF(@index_exists > 0, 
    'ALTER TABLE registrations DROP INDEX idx_category_id', 
    'SELECT "Index idx_category_id not found on registrations"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Hapus kolom category_id dari invitations
SET @column_exists = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'invitations' 
    AND COLUMN_NAME = 'category_id'
);

SET @sql = IF(@column_exists > 0, 
    'ALTER TABLE invitations DROP COLUMN category_id', 
    'SELECT "Column category_id not found in invitations"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Hapus kolom category_id dari registrations
SET @column_exists = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'registrations' 
    AND COLUMN_NAME = 'category_id'
);

SET @sql = IF(@column_exists > 0, 
    'ALTER TABLE registrations DROP COLUMN category_id', 
    'SELECT "Column category_id not found in registrations"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Hapus tabel categories
DROP TABLE IF EXISTS categories;

-- Hapus tabel event_categories jika ada (tidak pernah digunakan)
DROP TABLE IF EXISTS event_categories;

SELECT '✅ Semua fitur kategori berhasil dihapus dari database' as status;

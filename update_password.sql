-- Update password untuk admin
UPDATE admin_users 
SET password = '$2y$10$9C9QppbAnt9zlE2Am/8XTuBzxXVfCT5UPlpqrdkGcKhDpeMIcgrwC' 
WHERE username = 'admin';

-- Verify update
SELECT username, full_name, role, LEFT(password, 30) as password_check 
FROM admin_users 
WHERE username = 'admin';

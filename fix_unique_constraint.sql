-- Fix unique constraint untuk attendance table
-- Drop constraint lama yang tidak include source
ALTER TABLE attendance DROP INDEX unique_attendance;

-- Buat constraint baru yang include source field
ALTER TABLE attendance ADD UNIQUE KEY unique_attendance (invitation_id, event_id, source);

-- Cek dan hapus data duplicate jika ada
-- Ini akan menampilkan duplicate entries
SELECT invitation_id, event_id, source, COUNT(*) as count
FROM attendance
GROUP BY invitation_id, event_id, source
HAVING count > 1;

-- Jika ada duplicate, akan perlu manual cleanup atau bisa pakai query ini:
-- DELETE a1 FROM attendance a1
-- INNER JOIN attendance a2 
-- WHERE a1.id > a2.id 
-- AND a1.invitation_id = a2.invitation_id 
-- AND a1.event_id = a2.event_id
-- AND a1.source = a2.source;

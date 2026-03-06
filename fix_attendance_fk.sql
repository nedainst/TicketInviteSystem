-- Fix attendance table to support both invitations and registrations
-- Drop foreign key constraint
ALTER TABLE `attendance` DROP FOREIGN KEY `attendance_ibfk_1`;

-- Rename invitation_id to guest_id for clarity (optional but recommended)
-- ALTER TABLE `attendance` CHANGE `invitation_id` `guest_id` INT(11) NOT NULL;

-- Keep invitation_id but without FK constraint since we use 'source' field
-- The source field (invitation/registration) tells us which table the ID refers to
-- This is more flexible and allows both invitation and registration IDs

-- Add index for better performance
ALTER TABLE `attendance` ADD INDEX `idx_guest_source` (`invitation_id`, `source`);

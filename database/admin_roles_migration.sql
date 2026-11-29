-- Run this once in phpMyAdmin's SQL tab (same way as the guest accounts migration).
--
-- What it does:
--   - Adds an is_super_admin flag to the admins table
--   - Marks your EARLIEST admin account (the one made via setup.php) as the
--     super admin — this is the only account that will be able to create or
--     delete other admin accounts going forward
--   - Every other existing admin account becomes a regular (non-super) admin
--   - New admin accounts created from now on are always regular admins,
--     so a regular admin can never delete the super admin, or any other
--     admin account at all — only the super admin can manage accounts.

ALTER TABLE `admins`
  ADD `is_super_admin` TINYINT(1) NOT NULL DEFAULT 0 AFTER `full_name`;

UPDATE `admins`
  SET `is_super_admin` = 1
  ORDER BY `admin_id` ASC
  LIMIT 1;

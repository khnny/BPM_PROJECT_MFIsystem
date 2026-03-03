-- Add activation status column to clients (for "Not activated" / "Activated" in staff portal).
-- Run this in phpMyAdmin if you get: Unknown column 'must_change_password' in 'field list'
-- Use database: mfi_system

USE mfi_system;

ALTER TABLE clients ADD COLUMN must_change_password TINYINT(1) DEFAULT 0;

-- Optional: mark existing clients as already activated (so they don't have to re-activate)
-- UPDATE clients SET must_change_password = 0 WHERE must_change_password IS NULL;

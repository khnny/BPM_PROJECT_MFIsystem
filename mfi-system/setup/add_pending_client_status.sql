-- Add 'pending' status for client self-registrations (portal sign-up).
-- Run in phpMyAdmin or MySQL: source add_pending_client_status.sql

ALTER TABLE clients
  MODIFY COLUMN status ENUM('active','inactive','blocked','pending') DEFAULT 'active';

-- Add ID/photo attachment path for client registration (admin and client portal).
-- Run in phpMyAdmin or: mysql -u root your_db < setup/add_id_attachment_to_clients.sql

ALTER TABLE clients
  ADD COLUMN id_attachment_path VARCHAR(255) DEFAULT NULL COMMENT 'Path to uploaded ID document (e.g. uploads/client_ids/xxx.jpg)' AFTER photo_path;

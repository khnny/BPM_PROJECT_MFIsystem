-- Run this in phpMyAdmin to enable client login for the customer portal.
-- Adds a password column to the clients table.

USE mfi_system;

-- If column already exists, skip or run: ALTER TABLE clients DROP COLUMN password; first
ALTER TABLE clients
ADD COLUMN password VARCHAR(255) NULL DEFAULT NULL;

-- Optional: set a test client password (e.g. for client_code 'CLI-001', password 'client123')
-- First generate hash: php -r "echo password_hash('client123', PASSWORD_BCRYPT);"
-- Then: UPDATE clients SET password = '$2y$10$...' WHERE client_code = 'CLI-001';

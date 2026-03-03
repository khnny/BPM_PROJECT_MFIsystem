-- Add loan_officer role (run once in phpMyAdmin).
-- To create Manager and Loan Officer accounts with correct password hashes,
-- run: php setup/seed_manager_and_officer.php
-- Or open in browser: http://localhost/mfi-system/setup/seed_manager_and_officer.php
-- Default logins: manager / manager123  and  officer / officer123

USE mfi_system;

ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'manager', 'loan_officer', 'clerk') DEFAULT 'loan_officer';

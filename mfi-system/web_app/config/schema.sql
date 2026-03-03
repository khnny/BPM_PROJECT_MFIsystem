-- MFI System Database Schema
-- Run this SQL in phpMyAdmin to create the database

CREATE DATABASE IF NOT EXISTS mfi_system;
USE mfi_system;

CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    role ENUM('admin', 'manager', 'clerk') DEFAULT 'clerk',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS clients (
    id INT PRIMARY KEY AUTO_INCREMENT,
    client_code VARCHAR(20) UNIQUE NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20) NOT NULL,
    address TEXT,
    date_of_birth DATE,
    gender ENUM('male', 'female', 'other'),
    occupation VARCHAR(100),
    employer VARCHAR(100),
    monthly_income DECIMAL(15,2),
    id_type ENUM('passport', 'drivers_license', 'national_id', 'voters_id'),
    id_number VARCHAR(50),
    status ENUM('active', 'inactive', 'blocked') DEFAULT 'active',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS loans (
    id INT PRIMARY KEY AUTO_INCREMENT,
    loan_number VARCHAR(20) UNIQUE NOT NULL,
    client_id INT NOT NULL,
    principal_amount DECIMAL(15,2) NOT NULL,
    interest_rate DECIMAL(5,2) NOT NULL,
    term_months INT NOT NULL,
    total_amount DECIMAL(15,2) NOT NULL,
    monthly_payment DECIMAL(15,2) NOT NULL,
    purpose TEXT,
    status ENUM('pending', 'approved', 'rejected', 'disbursed', 'completed', 'defaulted') DEFAULT 'pending',
    application_date DATE NOT NULL,
    approval_date DATE,
    disbursement_date DATE,
    maturity_date DATE,
    approved_by INT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS payments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    payment_number VARCHAR(20) UNIQUE NOT NULL,
    receipt_number VARCHAR(20),
    idempotency_key VARCHAR(64),
    loan_id INT NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    principal_portion DECIMAL(15,2) DEFAULT 0,
    interest_portion DECIMAL(15,2) DEFAULT 0,
    penalty_amount DECIMAL(15,2) DEFAULT 0,
    payment_date DATE NOT NULL,
    payment_method ENUM('cash', 'check', 'bank_transfer', 'mobile_money') DEFAULT 'cash',
    reference_number VARCHAR(50),
    status ENUM('pending', 'completed', 'failed') DEFAULT 'completed',
    received_by INT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_payment_idempotency (idempotency_key),
    UNIQUE KEY uniq_payment_loan_reference (loan_id, reference_number),
    FOREIGN KEY (loan_id) REFERENCES loans(id) ON DELETE CASCADE,
    FOREIGN KEY (received_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS loan_schedules (
    id INT PRIMARY KEY AUTO_INCREMENT,
    loan_id INT NOT NULL,
    installment_number INT NOT NULL,
    due_date DATE NOT NULL,
    principal_due DECIMAL(15,2) NOT NULL,
    interest_due DECIMAL(15,2) NOT NULL,
    total_due DECIMAL(15,2) NOT NULL,
    balance DECIMAL(15,2) NOT NULL,
    status ENUM('pending', 'paid', 'partial', 'overdue') DEFAULT 'pending',
    paid_amount DECIMAL(15,2) DEFAULT 0,
    paid_date DATE,
    FOREIGN KEY (loan_id) REFERENCES loans(id) ON DELETE CASCADE
);

-- Default admin user (password: admin123)
-- Note: Hash must be bcrypt of "admin123". The previous hash was for "password" and caused login failures.
INSERT INTO users (username, password, full_name, email, role, status) 
VALUES ('admin', '$2y$10$zWuffDSHovszshJd3DxHu.XtfrL1vNBJIigh2lVSOTGhk3HuwkD7a', 'Administrator', 'admin@mfi.com', 'admin', 'active');

-- Existing database migration helpers (run in phpMyAdmin if your DB already exists):
-- ALTER TABLE payments ADD COLUMN idempotency_key VARCHAR(64) NULL;
-- ALTER TABLE payments ADD UNIQUE KEY uniq_payment_idempotency (idempotency_key);
-- ALTER TABLE payments ADD UNIQUE KEY uniq_payment_loan_reference (loan_id, reference_number);

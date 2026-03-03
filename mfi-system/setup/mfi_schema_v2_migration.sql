-- MFI Schema v2: Foundational & BPM features
-- Run this in phpMyAdmin AFTER the main schema. Adds: groups, loan products, collateral, audit, client fields, etc.

USE mfi_system;

-- 1. Groups (Solidarity Circles) for joint liability
CREATE TABLE IF NOT EXISTS groups (
    id INT PRIMARY KEY AUTO_INCREMENT,
    group_code VARCHAR(20) UNIQUE NOT NULL,
    group_name VARCHAR(100) NOT NULL,
    description TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Loan product catalog
CREATE TABLE IF NOT EXISTS loan_products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_code VARCHAR(20) UNIQUE NOT NULL,
    product_name VARCHAR(100) NOT NULL,
    product_type ENUM('individual', 'group', 'emergency', 'sme', 'other') DEFAULT 'individual',
    interest_rate DECIMAL(5,2) NOT NULL,
    min_amount DECIMAL(15,2) NOT NULL DEFAULT 1000,
    max_amount DECIMAL(15,2) NOT NULL DEFAULT 1000000,
    default_term_months INT NOT NULL DEFAULT 12,
    schedule_type ENUM('weekly', 'monthly') DEFAULT 'monthly',
    processing_fee DECIMAL(15,2) DEFAULT 0,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Collateral (assets held against loans)
CREATE TABLE IF NOT EXISTS collateral (
    id INT PRIMARY KEY AUTO_INCREMENT,
    loan_id INT NOT NULL,
    description VARCHAR(255) NOT NULL,
    collateral_type VARCHAR(50),
    estimated_value DECIMAL(15,2),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (loan_id) REFERENCES loans(id) ON DELETE CASCADE
);

-- 4. Audit trail (immutable log for compliance)
CREATE TABLE IF NOT EXISTS audit_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    username VARCHAR(50),
    action VARCHAR(50) NOT NULL,
    entity_type VARCHAR(50),
    entity_id INT,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- 5. Client documents (ID, proof of address, etc.)
CREATE TABLE IF NOT EXISTS client_documents (
    id INT PRIMARY KEY AUTO_INCREMENT,
    client_id INT NOT NULL,
    document_type ENUM('id', 'proof_of_address', 'photo', 'other') DEFAULT 'other',
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    expiry_date DATE,
    notes TEXT,
    uploaded_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Add new columns to clients. If you get "duplicate column", that column already exists - skip that line.
ALTER TABLE clients ADD COLUMN group_id INT NULL;
ALTER TABLE clients ADD COLUMN emergency_contact_name VARCHAR(100) NULL;
ALTER TABLE clients ADD COLUMN emergency_contact_phone VARCHAR(20) NULL;
ALTER TABLE clients ADD COLUMN dependents_count INT DEFAULT 0;
ALTER TABLE clients ADD COLUMN photo_path VARCHAR(500) NULL;
ALTER TABLE clients ADD COLUMN must_change_password TINYINT(1) DEFAULT 0;
ALTER TABLE clients ADD CONSTRAINT fk_client_group FOREIGN KEY (group_id) REFERENCES groups(id) ON DELETE SET NULL;

-- Add product_id to loans (nullable for existing loans). Skip if column exists.
ALTER TABLE loans ADD COLUMN product_id INT NULL;
ALTER TABLE loans ADD CONSTRAINT fk_loan_product FOREIGN KEY (product_id) REFERENCES loan_products(id) ON DELETE SET NULL;

-- Extend loan status enum (draft, under_review). Run once.
ALTER TABLE loans MODIFY COLUMN status ENUM('draft', 'under_review', 'pending', 'approved', 'rejected', 'disbursed', 'completed', 'defaulted') DEFAULT 'pending';

-- Insert default loan products
INSERT IGNORE INTO loan_products (product_code, product_name, product_type, interest_rate, min_amount, max_amount, default_term_months, schedule_type) VALUES
('IND-001', 'Individual Loan', 'individual', 10.00, 1000, 500000, 12, 'monthly'),
('GRP-001', 'Group Loan', 'group', 8.00, 5000, 200000, 12, 'monthly'),
('EMG-001', 'Emergency Loan', 'emergency', 15.00, 1000, 50000, 6, 'monthly'),
('SME-001', 'SME Loan', 'sme', 12.00, 50000, 1000000, 24, 'monthly');

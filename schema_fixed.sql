-- Welfare Management System Database Schema (Fixed Version)
-- Compatible with MySQL 5.7+ and MariaDB 10.2+

-- Drop tables if they exist to avoid conflicts
SET FOREIGN_KEY_CHECKS = 0;

-- Drop tables in reverse dependency order
DROP TABLE IF EXISTS activity_logs;
DROP TABLE IF EXISTS equipment_allocations;
DROP TABLE IF EXISTS equipment_movements;
DROP TABLE IF EXISTS maintenance_records;
DROP TABLE IF EXISTS equipment_register;
DROP TABLE IF EXISTS volunteer_registrations;
DROP TABLE IF EXISTS volunteer_opportunities;
DROP TABLE IF EXISTS event_resources;
DROP TABLE IF EXISTS event_planning;
DROP TABLE IF EXISTS communication_templates;
DROP TABLE IF EXISTS personal_messages;
DROP TABLE IF EXISTS announcements;
DROP TABLE IF EXISTS bulk_message_recipients;
DROP TABLE IF EXISTS bulk_messages;
DROP TABLE IF EXISTS budget_categories;
DROP TABLE IF EXISTS budgets;
DROP TABLE IF EXISTS service_attendance;
DROP TABLE IF EXISTS financial_transactions;
DROP TABLE IF EXISTS attendance;
DROP TABLE IF EXISTS welfare_cases;
DROP TABLE IF EXISTS events;
DROP TABLE IF EXISTS members;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- Create users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uuid VARCHAR(36) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    role ENUM('admin', 'storekeeper', 'accountant', 'user') NOT NULL DEFAULT 'user',
    status ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create members table
CREATE TABLE members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uuid VARCHAR(36) NOT NULL,
    member_number VARCHAR(20) NOT NULL UNIQUE,
    first_name VARCHAR(50) NOT NULL,
    middle_name VARCHAR(50),
    last_name VARCHAR(50) NOT NULL,
    gender ENUM('male', 'female', 'other') NOT NULL,
    date_of_birth DATE,
    email VARCHAR(100),
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(50),
    state VARCHAR(50),
    postal_code VARCHAR(20),
    country VARCHAR(50) DEFAULT 'Nigeria',
    occupation VARCHAR(100),
    employer VARCHAR(100),
    membership_status ENUM('active', 'inactive', 'suspended', 'terminated') NOT NULL DEFAULT 'active',
    membership_type ENUM('regular', 'premium', 'lifetime', 'honorary') NOT NULL DEFAULT 'regular',
    join_date DATE NOT NULL,
    emergency_contact_name VARCHAR(100),
    emergency_contact_phone VARCHAR(20),
    emergency_contact_relationship VARCHAR(50),
    emergency_contact_address TEXT,
    emergency_contact_email VARCHAR(100),
    emergency_contact_notes TEXT,
    benefits_claimed TEXT,
    notes TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_member_number (member_number),
    INDEX idx_membership_status (membership_status),
    INDEX idx_membership_type (membership_type),
    INDEX idx_join_date (join_date),
    INDEX idx_created_by (created_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create welfare_cases table
CREATE TABLE welfare_cases (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uuid VARCHAR(36) NOT NULL,
    case_number VARCHAR(20) NOT NULL UNIQUE,
    member_id INT NOT NULL,
    case_type ENUM('medical', 'financial', 'educational', 'emergency', 'other') NOT NULL,
    title VARCHAR(100) NOT NULL,
    description TEXT,
    priority ENUM('low', 'medium', 'high', 'urgent') NOT NULL DEFAULT 'medium',
    amount_requested DECIMAL(12, 2) DEFAULT 0.00,
    amount_approved DECIMAL(12, 2) DEFAULT 0.00,
    amount_disbursed DECIMAL(12, 2) DEFAULT 0.00,
    status ENUM('pending', 'approved', 'rejected', 'disbursed', 'closed') NOT NULL DEFAULT 'pending',
    notes TEXT,
    approval_notes TEXT,
    approved_by INT,
    approved_at TIMESTAMP NULL,
    disbursed_by INT,
    disbursed_at TIMESTAMP NULL,
    created_by INT NOT NULL,
    date_submitted DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (disbursed_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_case_number (case_number),
    INDEX idx_member_id (member_id),
    INDEX idx_case_type (case_type),
    INDEX idx_status (status),
    INDEX idx_priority (priority),
    INDEX idx_date_submitted (date_submitted)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create financial_transactions table
CREATE TABLE financial_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uuid VARCHAR(36) NOT NULL,
    transaction_type ENUM('income', 'expense') NOT NULL,
    category VARCHAR(100) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    description TEXT,
    transaction_date DATE NOT NULL,
    reference_number VARCHAR(50),
    payment_method ENUM('cash', 'bank_transfer', 'cheque', 'mobile_money', 'card', 'other') NOT NULL DEFAULT 'cash',
    member_id INT,
    status ENUM('pending', 'completed', 'cancelled') NOT NULL DEFAULT 'completed',
    receipt_number VARCHAR(50),
    notes TEXT,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_transaction_type (transaction_type),
    INDEX idx_category (category),
    INDEX idx_transaction_date (transaction_date),
    INDEX idx_member_id (member_id),
    INDEX idx_status (status),
    INDEX idx_reference_number (reference_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create activity_logs table (Fixed - removed JSON validation)
CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uuid VARCHAR(36) NOT NULL,
    user_id INT DEFAULT NULL,
    action VARCHAR(100) NOT NULL,
    table_name VARCHAR(100) DEFAULT NULL,
    record_id INT DEFAULT NULL,
    old_values LONGTEXT DEFAULT NULL,
    new_values LONGTEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent TEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_table_name (table_name),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default admin user (password: admin123)
INSERT INTO users (uuid, username, password, email, first_name, last_name, role, status)
VALUES (
    UUID(), 
    'admin', 
    '$2y$10$8zf0bvFUxHqJfmGpQxRV8uEH/Xw8/l.ZvQZ1XE/JZxxo/QSIJoTqi', 
    'admin@welfare.local', 
    'System', 
    'Administrator', 
    'admin', 
    'active'
);

-- Insert sample members with benefits
INSERT INTO members (uuid, member_number, first_name, last_name, gender, date_of_birth, email, phone, membership_status, membership_type, join_date, benefits_claimed, created_by)
VALUES
(UUID(), 'WEL001', 'John', 'Doe', 'male', '1985-05-15', 'john.doe@example.com', '08012345678', 'active', 'regular', '2022-01-15', 'Medical Benefits,Educational Support', 1),
(UUID(), 'WEL002', 'Jane', 'Smith', 'female', '1990-08-22', 'jane.smith@example.com', '08023456789', 'active', 'premium', '2022-02-20', 'Maternity Benefits,Housing Assistance', 1),
(UUID(), 'WEL003', 'Michael', 'Johnson', 'male', '1978-11-30', 'michael.j@example.com', '08034567890', 'active', 'regular', '2022-03-10', 'Emergency Fund,Loan Assistance', 1);

-- Insert sample welfare cases
INSERT INTO welfare_cases (uuid, case_number, member_id, case_type, title, description, priority, amount_requested, status, notes, created_by, date_submitted)
VALUES
(UUID(), 'WC20240001', 1, 'medical', 'Hospital Bill Assistance', 'Needs help with hospital bills after surgery', 'high', 150000.00, 'pending', 'Urgent medical assistance needed', 1, '2024-01-15'),
(UUID(), 'WC20240002', 2, 'educational', 'School Fees Support', 'Requesting support for children school fees', 'medium', 75000.00, 'approved', 'Children in secondary school', 1, '2024-02-20'),
(UUID(), 'WC20240003', 3, 'financial', 'Business Recovery Support', 'Needs financial assistance after shop fire', 'urgent', 250000.00, 'pending', 'Lost inventory in market fire', 1, '2024-03-05');

-- Insert sample financial transactions
INSERT INTO financial_transactions (uuid, transaction_type, category, amount, description, transaction_date, reference_number, payment_method, member_id, status, created_by)
VALUES
(UUID(), 'income', 'Membership Fees', 5000.00, 'Monthly membership fee payment', '2024-08-01', 'REF001', 'bank_transfer', 1, 'completed', 1),
(UUID(), 'income', 'Donations', 25000.00, 'Donation for welfare fund', '2024-08-05', 'REF002', 'cash', NULL, 'completed', 1),
(UUID(), 'expense', 'Medical Assistance', 75000.00, 'Payment for member medical bills', '2024-08-10', 'REF003', 'bank_transfer', 2, 'completed', 1);

-- Create indexes for better performance
CREATE INDEX idx_members_full_name ON members(first_name, last_name);
CREATE INDEX idx_welfare_cases_date_status ON welfare_cases(date_submitted, status);
CREATE INDEX idx_financial_date_type ON financial_transactions(transaction_date, transaction_type);

-- Update approved cases with approval information
UPDATE welfare_cases SET
    approved_by = 1,
    approved_at = NOW(),
    amount_approved = amount_requested,
    approval_notes = 'Approved after verification of documents'
WHERE status = 'approved';
-- FILE: /database.sql
-- SplashSignAI Multi-Tenant E-Signature Platform
-- Database Schema with Seed Data

SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS activity_logs;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS invoices;
DROP TABLE IF EXISTS tenant_usage;
DROP TABLE IF EXISTS tenant_subscriptions;
DROP TABLE IF EXISTS plans;
DROP TABLE IF EXISTS webhook_events;
DROP TABLE IF EXISTS webhooks;
DROP TABLE IF EXISTS workflow_step_logs;
DROP TABLE IF EXISTS approvals;
DROP TABLE IF EXISTS envelope_workflows;
DROP TABLE IF EXISTS workflow_steps;
DROP TABLE IF EXISTS workflows;
DROP TABLE IF EXISTS envelope_field_values;
DROP TABLE IF EXISTS envelope_documents;
DROP TABLE IF EXISTS envelope_signers;
DROP TABLE IF EXISTS envelopes;
DROP TABLE IF EXISTS template_roles;
DROP TABLE IF EXISTS template_fields;
DROP TABLE IF EXISTS document_templates;
DROP TABLE IF EXISTS tenant_api_keys;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS tenants;
SET FOREIGN_KEY_CHECKS=1;

-- Tenants Table
CREATE TABLE tenants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    code VARCHAR(20) UNIQUE NOT NULL,
    logo_path VARCHAR(255),
    primary_contact_name VARCHAR(255),
    primary_contact_email VARCHAR(255),
    phone VARCHAR(50),
    address TEXT,
    default_timezone VARCHAR(50) DEFAULT 'UTC',
    default_language VARCHAR(10) DEFAULT 'en',
    default_currency VARCHAR(10) DEFAULT 'USD',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_code (code),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Users Table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('platform_admin', 'tenant_admin', 'document_manager', 'standard_user', 'signer_only', 'viewer') DEFAULT 'standard_user',
    status ENUM('active', 'inactive') DEFAULT 'active',
    avatar_path VARCHAR(255),
    last_login_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    UNIQUE KEY unique_email_per_tenant (tenant_id, email),
    INDEX idx_email (email),
    INDEX idx_tenant (tenant_id),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Plans Table
CREATE TABLE plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    billing_cycle ENUM('monthly', 'yearly') DEFAULT 'monthly',
    max_users INT DEFAULT 5,
    max_templates INT DEFAULT 10,
    max_envelopes_per_month INT DEFAULT 100,
    max_storage_bytes BIGINT DEFAULT 1073741824,
    max_api_calls_per_month INT DEFAULT 1000,
    max_ai_pages_per_month INT DEFAULT 100,
    features_json JSON,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tenant Subscriptions Table
CREATE TABLE tenant_subscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    plan_id INT NOT NULL,
    status ENUM('trialing', 'active', 'past_due', 'canceled') DEFAULT 'active',
    start_date DATETIME NOT NULL,
    end_date DATETIME,
    renewal_date DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES plans(id),
    INDEX idx_tenant (tenant_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tenant Usage Table
CREATE TABLE tenant_usage (
    tenant_id INT PRIMARY KEY,
    envelopes_sent_this_month INT DEFAULT 0,
    api_calls_this_month INT DEFAULT 0,
    ai_pages_processed_this_month INT DEFAULT 0,
    storage_bytes_used BIGINT DEFAULT 0,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Invoices Table
CREATE TABLE invoices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    currency VARCHAR(10) DEFAULT 'USD',
    due_date DATE,
    status ENUM('unpaid', 'paid', 'overdue') DEFAULT 'unpaid',
    description TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    INDEX idx_tenant (tenant_id),
    INDEX idx_status (status),
    INDEX idx_due_date (due_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Payments Table
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    invoice_id INT,
    amount DECIMAL(10, 2) NOT NULL,
    paid_at DATETIME NOT NULL,
    method VARCHAR(50),
    transaction_reference VARCHAR(255),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE SET NULL,
    INDEX idx_tenant (tenant_id),
    INDEX idx_invoice (invoice_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- API Keys Table
CREATE TABLE tenant_api_keys (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    api_key VARCHAR(100) UNIQUE NOT NULL,
    label VARCHAR(100),
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    INDEX idx_api_key (api_key),
    INDEX idx_tenant (tenant_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Document Templates Table
CREATE TABLE document_templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    category VARCHAR(100),
    version_number INT DEFAULT 1,
    base_file_path VARCHAR(500),
    thumbnail_path VARCHAR(500),
    is_active TINYINT(1) DEFAULT 1,
    created_by_user_id INT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by_user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_tenant (tenant_id),
    INDEX idx_category (category),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Template Fields Table
CREATE TABLE template_fields (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    template_id INT NOT NULL,
    field_name VARCHAR(100),
    field_key VARCHAR(100),
    field_type ENUM('text', 'textarea', 'checkbox', 'date', 'number', 'dropdown', 'signature', 'initial', 'email') DEFAULT 'text',
    page_number INT DEFAULT 1,
    position_x INT,
    position_y INT,
    width INT,
    height INT,
    required TINYINT(1) DEFAULT 0,
    assigned_role VARCHAR(100),
    options_json JSON,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (template_id) REFERENCES document_templates(id) ON DELETE CASCADE,
    INDEX idx_template (template_id),
    INDEX idx_role (assigned_role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Template Roles Table
CREATE TABLE template_roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    template_id INT NOT NULL,
    role_name VARCHAR(100) NOT NULL,
    signing_order INT DEFAULT 1,
    is_internal TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (template_id) REFERENCES document_templates(id) ON DELETE CASCADE,
    INDEX idx_template (template_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Envelopes Table
CREATE TABLE envelopes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    envelope_number VARCHAR(50) UNIQUE NOT NULL,
    template_id INT,
    subject VARCHAR(255) NOT NULL,
    message TEXT,
    status ENUM('draft', 'sent', 'in_progress', 'completed', 'canceled', 'expired') DEFAULT 'draft',
    created_by_user_id INT,
    expires_at DATETIME,
    completed_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (template_id) REFERENCES document_templates(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by_user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_tenant (tenant_id),
    INDEX idx_envelope_number (envelope_number),
    INDEX idx_status (status),
    INDEX idx_created_by (created_by_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Envelope Signers Table
CREATE TABLE envelope_signers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    envelope_id INT NOT NULL,
    role_name VARCHAR(100),
    signer_name VARCHAR(255) NOT NULL,
    signer_email VARCHAR(255) NOT NULL,
    signer_phone VARCHAR(50),
    signing_order INT DEFAULT 1,
    auth_method ENUM('email_link', 'sms_code', 'access_code') DEFAULT 'email_link',
    access_code VARCHAR(20),
    status ENUM('pending', 'viewed', 'signed', 'declined') DEFAULT 'pending',
    signed_at DATETIME,
    declined_reason TEXT,
    signing_url_token VARCHAR(100) UNIQUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (envelope_id) REFERENCES envelopes(id) ON DELETE CASCADE,
    INDEX idx_envelope (envelope_id),
    INDEX idx_token (signing_url_token),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Envelope Documents Table
CREATE TABLE envelope_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    envelope_id INT NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    original_file_path VARCHAR(500),
    version_number INT DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (envelope_id) REFERENCES envelopes(id) ON DELETE CASCADE,
    INDEX idx_envelope (envelope_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Envelope Field Values Table
CREATE TABLE envelope_field_values (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    envelope_id INT NOT NULL,
    signer_id INT,
    field_id INT,
    field_key VARCHAR(100),
    value_text TEXT,
    captured_at DATETIME,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (envelope_id) REFERENCES envelopes(id) ON DELETE CASCADE,
    FOREIGN KEY (signer_id) REFERENCES envelope_signers(id) ON DELETE SET NULL,
    FOREIGN KEY (field_id) REFERENCES template_fields(id) ON DELETE SET NULL,
    INDEX idx_envelope (envelope_id),
    INDEX idx_signer (signer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Workflows Table
CREATE TABLE workflows (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    is_active TINYINT(1) DEFAULT 1,
    created_by_user_id INT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by_user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_tenant (tenant_id),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Workflow Steps Table
CREATE TABLE workflow_steps (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    workflow_id INT NOT NULL,
    step_order INT NOT NULL,
    step_type ENUM('approval', 'signer', 'internal_check', 'webhook_call') DEFAULT 'signer',
    name VARCHAR(255) NOT NULL,
    role_name VARCHAR(100),
    required_approver_role VARCHAR(100),
    config_json JSON,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (workflow_id) REFERENCES workflows(id) ON DELETE CASCADE,
    INDEX idx_workflow (workflow_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Envelope Workflows Table
CREATE TABLE envelope_workflows (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    envelope_id INT NOT NULL,
    workflow_id INT NOT NULL,
    current_step_order INT DEFAULT 1,
    status ENUM('running', 'completed', 'canceled') DEFAULT 'running',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (envelope_id) REFERENCES envelopes(id) ON DELETE CASCADE,
    FOREIGN KEY (workflow_id) REFERENCES workflows(id) ON DELETE CASCADE,
    INDEX idx_envelope (envelope_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Workflow Step Logs Table
CREATE TABLE workflow_step_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    envelope_id INT NOT NULL,
    workflow_id INT NOT NULL,
    step_id INT NOT NULL,
    status ENUM('pending', 'completed', 'skipped') DEFAULT 'pending',
    performed_by_user_id INT,
    performed_at DATETIME,
    comment TEXT,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (envelope_id) REFERENCES envelopes(id) ON DELETE CASCADE,
    FOREIGN KEY (workflow_id) REFERENCES workflows(id) ON DELETE CASCADE,
    FOREIGN KEY (step_id) REFERENCES workflow_steps(id) ON DELETE CASCADE,
    FOREIGN KEY (performed_by_user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_envelope (envelope_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Approvals Table
CREATE TABLE approvals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    envelope_id INT NOT NULL,
    approver_user_id INT NOT NULL,
    step_id INT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    decision_comment TEXT,
    decided_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (envelope_id) REFERENCES envelopes(id) ON DELETE CASCADE,
    FOREIGN KEY (approver_user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (step_id) REFERENCES workflow_steps(id) ON DELETE SET NULL,
    INDEX idx_envelope (envelope_id),
    INDEX idx_approver (approver_user_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Webhooks Table
CREATE TABLE webhooks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    target_url VARCHAR(500) NOT NULL,
    secret_token VARCHAR(100),
    events_json JSON,
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    INDEX idx_tenant (tenant_id),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Webhook Events Table
CREATE TABLE webhook_events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    webhook_id INT NOT NULL,
    event_type VARCHAR(100) NOT NULL,
    payload_json JSON,
    status ENUM('pending', 'sent', 'retrying', 'failed') DEFAULT 'pending',
    last_attempt_at DATETIME,
    attempts_count INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (webhook_id) REFERENCES webhooks(id) ON DELETE CASCADE,
    INDEX idx_webhook (webhook_id),
    INDEX idx_status (status),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Activity Logs Table
CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT,
    user_id INT,
    entity_type VARCHAR(50) NOT NULL,
    entity_id INT NOT NULL,
    action VARCHAR(50) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_tenant (tenant_id),
    INDEX idx_entity (entity_type, entity_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- SEED DATA
-- ================================================================

-- Insert Plans
INSERT INTO plans (name, description, price, billing_cycle, max_users, max_templates, max_envelopes_per_month, max_storage_bytes, max_api_calls_per_month, max_ai_pages_per_month, features_json) VALUES
('Starter', 'Perfect for small teams getting started', 29.00, 'monthly', 5, 10, 100, 1073741824, 1000, 100, '["basic_templates", "email_support"]'),
('Professional', 'For growing teams with advanced needs', 79.00, 'monthly', 20, 50, 500, 10737418240, 5000, 500, '["advanced_workflows", "bulk_sending", "api_access", "webhooks", "brand_customization", "ai_extraction", "priority_support"]'),
('Enterprise', 'Unlimited power for large organizations', 199.00, 'monthly', -1, -1, -1, -1, -1, -1, '["advanced_workflows", "bulk_sending", "api_access", "webhooks", "brand_customization", "ai_extraction", "dedicated_support", "sso", "custom_integrations"]');

-- Insert Platform Admin User (password: admin123)
INSERT INTO tenants (name, code, primary_contact_name, primary_contact_email, status) VALUES
('Platform', 'PLATFORM001', 'Platform Admin', 'admin@splashsignai.com', 'active');

INSERT INTO users (tenant_id, name, email, password_hash, role, status) VALUES
(1, 'Platform Admin', 'admin@splashsignai.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'platform_admin', 'active');

-- Insert Demo Tenant 1 (Law Firm)
INSERT INTO tenants (name, code, primary_contact_name, primary_contact_email, phone, address, status) VALUES
('Acme Legal Partners', 'ACME001', 'John Smith', 'john@acmelegal.com', '+1-555-0100', '100 Legal Ave, New York, NY 10001', 'active');

INSERT INTO users (tenant_id, name, email, password_hash, role, status) VALUES
(2, 'John Smith', 'john@acmelegal.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'tenant_admin', 'active'),
(2, 'Sarah Johnson', 'sarah@acmelegal.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'document_manager', 'active'),
(2, 'Mike Davis', 'mike@acmelegal.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'standard_user', 'active');

-- Insert Demo Tenant 2 (Real Estate)
INSERT INTO tenants (name, code, primary_contact_name, primary_contact_email, phone, address, status) VALUES
('Skyline Realty Group', 'SKYLINE001', 'Emily Chen', 'emily@skylinerealty.com', '+1-555-0200', '200 Property Blvd, Los Angeles, CA 90001', 'active');

INSERT INTO users (tenant_id, name, email, password_hash, role, status) VALUES
(3, 'Emily Chen', 'emily@skylinerealty.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'tenant_admin', 'active'),
(3, 'Robert Wilson', 'robert@skylinerealty.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'standard_user', 'active');

-- Insert Subscriptions
INSERT INTO tenant_subscriptions (tenant_id, plan_id, status, start_date, renewal_date) VALUES
(2, 2, 'active', NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY)),
(3, 1, 'active', NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY));

-- Insert Usage Records
INSERT INTO tenant_usage (tenant_id, envelopes_sent_this_month, api_calls_this_month, ai_pages_processed_this_month, storage_bytes_used) VALUES
(2, 15, 250, 45, 52428800),
(3, 8, 120, 20, 31457280);

-- Insert API Keys
INSERT INTO tenant_api_keys (tenant_id, api_key, label, is_active) VALUES
(2, 'sk_live_acme_d41d8cd98f00b204e9800998ecf8427e1234567890abcdef', 'Production API Key', 1),
(3, 'sk_live_skyline_7c4a8d09ca3762af61e59520943dc26494f8941b', 'Production API Key', 1);

-- Insert Document Templates
INSERT INTO document_templates (tenant_id, name, description, category, version_number, base_file_path, is_active, created_by_user_id) VALUES
(2, 'Non-Disclosure Agreement', 'Standard NDA for client engagements', 'Legal', 1, '/storage/uploads/templates/nda_template.pdf', 1, 2),
(2, 'Service Agreement', 'Legal services contract template', 'Legal', 1, '/storage/uploads/templates/service_agreement.pdf', 1, 2),
(3, 'Residential Lease Agreement', 'Standard residential property lease', 'Real Estate', 1, '/storage/uploads/templates/residential_lease.pdf', 1, 6),
(3, 'Purchase Agreement', 'Property purchase contract', 'Real Estate', 1, '/storage/uploads/templates/purchase_agreement.pdf', 1, 6);

-- Insert Template Roles
INSERT INTO template_roles (tenant_id, template_id, role_name, signing_order, is_internal) VALUES
(2, 1, 'Client', 1, 0),
(2, 1, 'Attorney', 2, 1),
(2, 2, 'Client', 1, 0),
(2, 2, 'Managing Partner', 2, 1),
(3, 3, 'Tenant', 1, 0),
(3, 3, 'Landlord', 2, 1),
(3, 4, 'Buyer', 1, 0),
(3, 4, 'Seller', 2, 0);

-- Insert Template Fields
INSERT INTO template_fields (tenant_id, template_id, field_name, field_key, field_type, page_number, position_x, position_y, width, height, required, assigned_role) VALUES
(2, 1, 'Client Name', 'client_name', 'text', 1, 100, 200, 200, 30, 1, 'Client'),
(2, 1, 'Client Email', 'client_email', 'email', 1, 100, 250, 200, 30, 1, 'Client'),
(2, 1, 'Effective Date', 'effective_date', 'date', 1, 100, 300, 150, 30, 1, 'Client'),
(2, 1, 'Client Signature', 'client_signature', 'signature', 2, 100, 600, 200, 80, 1, 'Client'),
(2, 1, 'Attorney Signature', 'attorney_signature', 'signature', 2, 350, 600, 200, 80, 1, 'Attorney'),
(3, 3, 'Tenant Name', 'tenant_name', 'text', 1, 100, 200, 200, 30, 1, 'Tenant'),
(3, 3, 'Property Address', 'property_address', 'textarea', 1, 100, 250, 300, 60, 1, 'Landlord'),
(3, 3, 'Monthly Rent', 'monthly_rent', 'number', 1, 100, 330, 150, 30, 1, 'Landlord'),
(3, 3, 'Lease Start Date', 'lease_start_date', 'date', 1, 100, 380, 150, 30, 1, 'Landlord'),
(3, 3, 'Tenant Signature', 'tenant_signature', 'signature', 3, 100, 700, 200, 80, 1, 'Tenant');

-- Insert Sample Envelopes
INSERT INTO envelopes (tenant_id, envelope_number, template_id, subject, message, status, created_by_user_id, created_at) VALUES
(2, 'ENV-2025-000001', 1, 'NDA for Project Phoenix', 'Please review and sign this NDA for our upcoming project.', 'completed', 2, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(2, 'ENV-2025-000002', 2, 'Service Agreement - ABC Corp', 'Service agreement for legal consultation services.', 'in_progress', 2, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, 'ENV-2025-000003', 1, 'NDA - Merger Discussion', 'Confidentiality agreement for merger talks.', 'draft', 3, NOW()),
(3, 'ENV-2025-000004', 3, 'Lease Agreement - 123 Main St', 'Residential lease for property at 123 Main St.', 'sent', 6, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(3, 'ENV-2025-000005', 4, 'Purchase Agreement - 456 Oak Ave', 'Property purchase contract.', 'completed', 6, DATE_SUB(NOW(), INTERVAL 10 DAY));

-- Insert Envelope Signers
INSERT INTO envelope_signers (tenant_id, envelope_id, role_name, signer_name, signer_email, signing_order, status, signing_url_token, signed_at) VALUES
(2, 1, 'Client', 'Alice Thompson', 'alice@example.com', 1, 'signed', 'token_alice_env1_abc123def456', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(2, 1, 'Attorney', 'John Smith', 'john@acmelegal.com', 2, 'signed', 'token_john_env1_ghi789jkl012', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(2, 2, 'Client', 'Bob Williams', 'bob@abccorp.com', 1, 'signed', 'token_bob_env2_mno345pqr678', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(2, 2, 'Managing Partner', 'John Smith', 'john@acmelegal.com', 2, 'pending', 'token_john_env2_stu901vwx234', NULL),
(3, 4, 'Tenant', 'Carol Martinez', 'carol@example.com', 1, 'viewed', 'token_carol_env4_yza567bcd890', NULL),
(3, 4, 'Landlord', 'Emily Chen', 'emily@skylinerealty.com', 2, 'pending', 'token_emily_env4_efg123hij456', NULL),
(3, 5, 'Buyer', 'David Lee', 'david@example.com', 1, 'signed', 'token_david_env5_klm789nop012', DATE_SUB(NOW(), INTERVAL 9 DAY)),
(3, 5, 'Seller', 'Frank Brown', 'frank@example.com', 2, 'signed', 'token_frank_env5_qrs345tuv678', DATE_SUB(NOW(), INTERVAL 9 DAY));

-- Insert Envelope Documents
INSERT INTO envelope_documents (tenant_id, envelope_id, file_path, original_file_path, version_number) VALUES
(2, 1, '/storage/uploads/envelopes/final_envelope_1.pdf', '/storage/uploads/templates/nda_template.pdf', 1),
(2, 2, '/storage/uploads/envelopes/envelope_2_v1.pdf', '/storage/uploads/templates/service_agreement.pdf', 1),
(3, 4, '/storage/uploads/envelopes/envelope_4_v1.pdf', '/storage/uploads/templates/residential_lease.pdf', 1),
(3, 5, '/storage/uploads/envelopes/final_envelope_5.pdf', '/storage/uploads/templates/purchase_agreement.pdf', 1);

-- Insert Webhooks
INSERT INTO webhooks (tenant_id, name, target_url, secret_token, events_json, is_active) VALUES
(2, 'Envelope Completion Webhook', 'https://acmelegal.com/webhooks/envelope-completed', 'whsec_acme_1234567890abcdefghijklmnopqrstuvwxyz', '["envelope.completed", "signer.signed"]', 1),
(3, 'All Events Webhook', 'https://skylinerealty.com/api/webhooks', 'whsec_skyline_abcdefghijklmnopqrstuvwxyz1234567890', '["envelope.created", "envelope.sent", "envelope.completed", "signer.signed"]', 1);

-- Insert Sample Webhook Events
INSERT INTO webhook_events (tenant_id, webhook_id, event_type, payload_json, status, last_attempt_at, attempts_count, created_at) VALUES
(2, 1, 'envelope.completed', '{"envelope_id": 1, "envelope_number": "ENV-2025-000001", "status": "completed"}', 'sent', DATE_SUB(NOW(), INTERVAL 4 DAY), 1, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(3, 2, 'envelope.sent', '{"envelope_id": 4, "envelope_number": "ENV-2025-000004", "status": "sent"}', 'sent', DATE_SUB(NOW(), INTERVAL 1 DAY), 1, DATE_SUB(NOW(), INTERVAL 1 DAY));

-- Insert Sample Invoices
INSERT INTO invoices (tenant_id, amount, currency, due_date, status, description) VALUES
(2, 79.00, 'USD', DATE_ADD(NOW(), INTERVAL 15 DAY), 'unpaid', 'Professional Plan - Monthly Subscription'),
(3, 29.00, 'USD', DATE_ADD(NOW(), INTERVAL 20 DAY), 'unpaid', 'Starter Plan - Monthly Subscription');

-- Insert Activity Logs
INSERT INTO activity_logs (tenant_id, user_id, entity_type, entity_id, action, description, ip_address, created_at) VALUES
(2, 2, 'envelope', 1, 'created', 'Created envelope ENV-2025-000001', '192.168.1.100', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(2, 2, 'envelope', 1, 'sent', 'Sent envelope to signers', '192.168.1.100', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(2, NULL, 'envelope', 1, 'signed', 'Alice Thompson signed the document', '203.0.113.45', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(2, NULL, 'envelope', 1, 'completed', 'All signers have signed', '203.0.113.45', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(3, 6, 'template', 3, 'created', 'Created template: Residential Lease Agreement', '192.168.1.200', DATE_SUB(NOW(), INTERVAL 15 DAY)),
(3, 6, 'envelope', 4, 'created', 'Created envelope ENV-2025-000004', '192.168.1.200', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(3, 6, 'envelope', 4, 'sent', 'Sent envelope to signers', '192.168.1.200', DATE_SUB(NOW(), INTERVAL 1 DAY));

-- ================================================================
-- DEFAULT LOGIN CREDENTIALS
-- ================================================================
-- Platform Admin:
--   Email: admin@splashsignai.com
--   Password: admin123
--
-- Demo Tenant 1 (Acme Legal):
--   Email: john@acmelegal.com
--   Password: admin123
--
-- Demo Tenant 2 (Skyline Realty):
--   Email: emily@skylinerealty.com
--   Password: admin123
-- ================================================================

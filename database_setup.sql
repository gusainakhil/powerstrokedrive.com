-- PowerStroke Drive Database Schema
-- This script creates the database, user, and tables needed for the PowerStroke Drive website

-- Create leads table to store form submissions
CREATE TABLE IF NOT EXISTS leads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    part_type VARCHAR(50) NOT NULL,
    make VARCHAR(100) NOT NULL,
    model VARCHAR(100) NOT NULL,
    year VARCHAR(4) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100),
    message TEXT,
    source_page VARCHAR(255),
    created_at DATETIME NOT NULL,
    status VARCHAR(50) DEFAULT 'new' COMMENT 'new, contacted, quoted, converted, closed',
    notes TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create index for faster searches
CREATE INDEX idx_lead_created ON leads(created_at);
CREATE INDEX idx_lead_status ON leads(status);

-- Create a table to log email notifications
CREATE TABLE IF NOT EXISTS email_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lead_id INT,
    recipient VARCHAR(255) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    sent_at DATETIME NOT NULL,
    status VARCHAR(50) NOT NULL COMMENT 'success, failed',
    error_message TEXT,
    FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add some sample lead statuses for future use (optional)
CREATE TABLE IF NOT EXISTS status_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    status_name VARCHAR(50) NOT NULL,
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default status types
INSERT INTO status_types (status_name, description) VALUES
    ('new', 'A new lead that has not been contacted yet'),
    ('contacted', 'Lead has been contacted but no quote given yet'),
    ('quoted', 'A quote has been provided to this lead'),
    ('converted', 'Lead has made a purchase'),
    ('closed', 'Lead is no longer active or was not qualified');

-- Success message
SELECT 'PowerStroke Drive database setup completed successfully!' AS 'Setup Status';

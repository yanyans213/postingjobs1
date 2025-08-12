CREATE DATABASE IF NOT EXISTS job_posting_db;

USE job_posting_db;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user'
);

CREATE TABLE IF NOT EXISTS jobs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    job_date DATE NOT NULL,
    color VARCHAR(50) NOT NULL,
    port VARCHAR(255) NOT NULL,
    status VARCHAR(50) NOT NULL,
    section VARCHAR(255) NOT NULL,
    entry_no VARCHAR(255) NOT NULL,
    container_no VARCHAR(255) NOT NULL,
    container_size VARCHAR(255),
    remarks TEXT,
    private_remarks TEXT,
    private_remarks_passcode VARCHAR(255),
    pdf_file_path VARCHAR(255),
    created_by INT,
    edited_by INT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (edited_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Add indexes for performance optimization
ALTER TABLE jobs ADD INDEX idx_job_date (job_date);
ALTER TABLE jobs ADD INDEX idx_color (color);
ALTER TABLE jobs ADD INDEX idx_port (port);
ALTER TABLE jobs ADD INDEX idx_status (status);
ALTER TABLE jobs ADD INDEX idx_section (section);
ALTER TABLE jobs ADD INDEX idx_entry_no (entry_no);
ALTER TABLE jobs ADD INDEX idx_container_size (container_size);
ALTER TABLE jobs ADD INDEX idx_created_at (created_at);

-- Add role column to existing users table if it doesn't exist
ALTER TABLE users ADD COLUMN IF NOT EXISTS role ENUM('admin', 'user') DEFAULT 'user';

-- Add audit columns to existing jobs table if they don't exist
ALTER TABLE jobs ADD COLUMN IF NOT EXISTS created_by INT;
ALTER TABLE jobs ADD COLUMN IF NOT EXISTS edited_by INT;
ALTER TABLE jobs ADD CONSTRAINT fk_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL;
ALTER TABLE jobs ADD CONSTRAINT fk_edited_by FOREIGN KEY (edited_by) REFERENCES users(id) ON DELETE SET NULL;

-- Insert a default admin user with admin role (password: admin123)
-- Only run this if the user table is empty to avoid duplicate entries
INSERT INTO users (username, password, role) VALUES ('admin', 'admin123', 'admin') ON DUPLICATE KEY UPDATE role='admin';

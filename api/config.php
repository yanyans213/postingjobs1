<?php
// Database connection details
define('DB_HOST', 'localhost');
define('DB_NAME', 'job_posting_db');
define('DB_USER', 'root'); // Replace with your MySQL username
define('DB_PASS', '');     // Replace with your MySQL password

function getDbConnection() {
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
        if ($conn->connect_error) {
            throw new Exception("MySQL connection failed: " . $conn->connect_error);
        }
        
        $createDbQuery = "CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
        if (!$conn->query($createDbQuery)) {
            throw new Exception("Failed to create database: " . $conn->error);
        }
        
        if (!$conn->select_db(DB_NAME)) {
            throw new Exception("Failed to select database: " . $conn->error);
        }
        
        initializeDatabase($conn);
        
        return $conn;
    } catch (Exception $e) {
        error_log("Database connection error: " . $e->getMessage());
        throw $e;
    }
}

function initializeDatabase($conn) {
    try {
        $createUsersTable = "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('admin', 'user') DEFAULT 'user',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        if (!$conn->query($createUsersTable)) {
            throw new Exception("Failed to create users table: " . $conn->error);
        }
        
        $createJobsTable = "CREATE TABLE IF NOT EXISTS jobs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            job_date DATE NOT NULL,
            color VARCHAR(20) NOT NULL,
            port VARCHAR(100) NOT NULL,
            status VARCHAR(20) NOT NULL,
            section VARCHAR(10) NOT NULL,
            entry_no VARCHAR(50) NOT NULL,
            container_no VARCHAR(50) NOT NULL,
            container_size VARCHAR(20),
            remarks TEXT,
            private_remarks TEXT,
            private_remarks_passcode VARCHAR(100),
            pdf_file_path VARCHAR(255),
            created_by INT,
            edited_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
            FOREIGN KEY (edited_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        if (!$conn->query($createJobsTable)) {
            throw new Exception("Failed to create jobs table: " . $conn->error);
        }
        
        $userCount = $conn->query("SELECT COUNT(*) as count FROM users");
        if ($userCount && $userCount->fetch_assoc()['count'] == 0) {
            $defaultPassword = password_hash('admin123', PASSWORD_DEFAULT);
            $insertAdmin = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'admin')");
            $insertAdmin->bind_param("ss", $adminUsername = 'admin', $defaultPassword);
            
            if (!$insertAdmin->execute()) {
                throw new Exception("Failed to create default admin user: " . $insertAdmin->error);
            }
            $insertAdmin->close();
        }
        
    } catch (Exception $e) {
        error_log("Database initialization error: " . $e->getMessage());
        throw $e;
    }
}
?>

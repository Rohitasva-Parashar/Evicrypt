CREATE DATABASE IF NOT EXISTS evicrypt CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS forensics CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE evicrypt;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    department VARCHAR(120) NOT NULL,
    id_proof VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    otp_code VARCHAR(10) NULL,
    otp_expiry DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

USE forensics;

CREATE TABLE IF NOT EXISTS evidence (
    id INT AUTO_INCREMENT PRIMARY KEY,
    filename VARCHAR(255) NOT NULL,
    original_filename VARCHAR(255) NULL,
    filepath VARCHAR(500) NOT NULL,
    hash CHAR(128) NOT NULL,
    file_size BIGINT NULL,
    mime_type VARCHAR(120) NULL,
    case_id VARCHAR(120) NULL,
    custodian VARCHAR(190) NULL,
    description TEXT NULL,
    uploaded_by VARCHAR(190) NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_evidence_hash (hash)
);

CREATE TABLE IF NOT EXISTS evidence_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    evidence_id INT NULL,
    user_id VARCHAR(190) NULL,
    action VARCHAR(80) NOT NULL,
    details TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

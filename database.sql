-- ============================================================
-- Bug Bounty Board — Database Setup
-- Run this on your RDS MySQL instance ONCE to initialize.
-- ============================================================

CREATE DATABASE IF NOT EXISTS bugbounty CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bugbounty;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(100)  NOT NULL UNIQUE,
    name          VARCHAR(150)  NOT NULL,
    nim           VARCHAR(20)   NOT NULL DEFAULT '',
    password_hash VARCHAR(255)  NOT NULL,
    created_at    TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
);

-- Bugs table
CREATE TABLE IF NOT EXISTS bugs (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(150)  NOT NULL,
    description TEXT,
    severity    ENUM('Low', 'Medium', 'High', 'Critical') NOT NULL DEFAULT 'Medium',
    status      ENUM('Open', 'In Progress', 'Resolved')  NOT NULL DEFAULT 'Open',
    reported_by INT NOT NULL,
    assigned_to INT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (reported_by) REFERENCES users(id),
    FOREIGN KEY (assigned_to) REFERENCES users(id)
);

-- Sessions table for stateless load balancing
CREATE TABLE IF NOT EXISTS php_sessions (
    id      VARCHAR(128) NOT NULL,
    data    TEXT NOT NULL,
    access  INT(10) UNSIGNED NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample bugs for demonstration
INSERT INTO bugs (title, description, severity, status, reported_by, assigned_to) VALUES
('Login page returns 500 on wrong password', 'When entering incorrect credentials, a 500 error page appears instead of a validation message.', 'Critical', 'Open', 1, 2),
('Bug board filters persist after navigation', 'Filters persist after navigating away and returning to the bug board.', 'Medium', 'In Progress', 2, 3),
('Footer copyright year hardcoded', 'The footer shows a static year instead of the current year.', 'Low', 'Resolved', 3, NULL),
('Status badge colors missing on mobile Safari', 'Status badges appear without background color on iOS Safari.', 'High', 'Open', 4, 1);
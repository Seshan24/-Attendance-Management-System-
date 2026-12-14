-- ==========================================================
-- EMPLOYEE ATTENDANCE MANAGEMENT SYSTEM DATABASE
-- Import this file using phpMyAdmin.
-- ==========================================================

-- Create the project database.
CREATE DATABASE IF NOT EXISTS attendance_system
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Select the project database.
USE attendance_system;

-- Store admin login details.
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL
);

-- Store department details.
CREATE TABLE IF NOT EXISTS departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) UNIQUE NOT NULL
);

-- Store employee details.
CREATE TABLE IF NOT EXISTS employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    department_id INT NOT NULL,
    FOREIGN KEY (department_id) REFERENCES departments(id)
);

-- Store daily attendance details.
CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    date DATE NOT NULL,
    status ENUM('Present', 'Absent', 'Late') NOT NULL,
    UNIQUE KEY one_attendance_per_day (employee_id, date),
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
);

-- Add sample departments.
INSERT IGNORE INTO departments (name)
VALUES ('IT'), ('HR'), ('Finance');

-- Create the default admin account.
-- Username: admin
-- Password: admin123
-- For this beginner project, the demo password is stored as plain text.
-- Username: admin | Password: admin123
INSERT IGNORE INTO users (username, password)
VALUES ('admin', 'admin123');

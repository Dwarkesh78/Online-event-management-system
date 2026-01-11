-- Event Management System Database Schema

CREATE DATABASE event_management_system;
USE event_management_system;

-- Users table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('organizer', 'audience') NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(15),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Events table
CREATE TABLE events (
    id INT PRIMARY KEY AUTO_INCREMENT,
    organizer_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    event_date DATE NOT NULL,
    event_time TIME NOT NULL,
    venue VARCHAR(200) NOT NULL,
    capacity INT NOT NULL,
    category VARCHAR(50) NOT NULL,
    status ENUM('active', 'cancelled', 'completed') DEFAULT 'active',
    image VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (organizer_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Registrations table
CREATE TABLE registrations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    event_id INT NOT NULL,
    user_id INT NOT NULL,
    registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('confirmed', 'cancelled') DEFAULT 'confirmed',
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_registration (event_id, user_id)
);

-- Insert sample admin user (password: admin123)
INSERT INTO users (username, email, password, role, full_name, phone) 
VALUES ('admin', 'admin@events.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'organizer', 'System Administrator', '1234567890');

-- Insert sample organizer (password: organizer123)
INSERT INTO users (username, email, password, role, full_name, phone) 
VALUES ('organizer1', 'organizer@events.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'organizer', 'John Organizer', '9876543210');

-- Insert sample audience user (password: audience123)
INSERT INTO users (username, email, password, role, full_name, phone) 
VALUES ('audience1', 'audience@events.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'audience', 'Jane Audience', '5555555555');

-- Insert sample events
INSERT INTO events (organizer_id, title, description, event_date, event_time, venue, capacity, category) VALUES
(2, 'Tech Conference 2025', 'Annual technology conference featuring latest innovations', '2025-10-15', '09:00:00', 'Convention Center Hall A', 500, 'Technology'),
(2, 'Music Festival', 'Live music performances by various artists', '2025-11-20', '18:00:00', 'City Park Amphitheater', 1000, 'Music'),
(2, 'Business Workshop', 'Professional development workshop for entrepreneurs', '2025-10-30', '14:00:00', 'Business Center Room 201', 50, 'Business');
-- Event Management Database Setup
-- Run this file in phpMyAdmin or MySQL CLI: mysql -u root -p < database.sql

CREATE DATABASE IF NOT EXISTS event_management;
USE event_management;

-- Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','user') DEFAULT 'user',
    theme VARCHAR(20) DEFAULT 'light',
    language VARCHAR(10) DEFAULT 'en',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Events Table
CREATE TABLE IF NOT EXISTS events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    category VARCHAR(100),
    event_date DATE NOT NULL,
    event_time TIME NOT NULL,
    location VARCHAR(200),
    capacity INT DEFAULT 100,
    price DECIMAL(10,2) DEFAULT 0.00,
    image VARCHAR(255),
    status ENUM('upcoming','ongoing','completed','cancelled') DEFAULT 'upcoming',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Registrations Table
CREATE TABLE IF NOT EXISTS registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    event_id INT NOT NULL,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('confirmed','cancelled') DEFAULT 'confirmed',
    UNIQUE KEY unique_registration (user_id, event_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
);

-- Insert default admin user (password: Admin@123)
INSERT IGNORE INTO users (full_name, email, password, role) VALUES
('Admin User', 'admin@events.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Insert sample events
INSERT IGNORE INTO events (title, description, category, event_date, event_time, location, capacity, price, status, created_by) VALUES
('Tech Summit 2025', 'Annual technology conference featuring the latest innovations in AI, cloud, and cybersecurity.', 'Technology', '2025-06-15', '09:00:00', 'Convention Center, Hall A', 500, 50.00, 'upcoming', 1),
('Music Festival Night', 'An unforgettable evening of live music across multiple genres with top artists.', 'Entertainment', '2025-05-20', '18:00:00', 'City Park Amphitheater', 2000, 25.00, 'upcoming', 1),
('Startup Networking', 'Connect with entrepreneurs, investors, and innovators. Pitch your ideas!', 'Business', '2025-04-10', '14:00:00', 'Business Hub, Floor 3', 150, 0.00, 'upcoming', 1),
('Web Dev Workshop', 'Hands-on workshop covering modern web development with PHP, MySQL & JavaScript.', 'Education', '2025-04-25', '10:00:00', 'Tech Campus Lab 2', 50, 15.00, 'upcoming', 1);

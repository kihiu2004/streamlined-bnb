-- B&B Management System Database Schema
-- Run this SQL to create the database

CREATE DATABASE IF NOT EXISTS bnb_management;
USE bnb_management;

-- Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'staff') DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Rooms Table
CREATE TABLE IF NOT EXISTS rooms (
    id INT PRIMARY KEY AUTO_INCREMENT,
    room_number VARCHAR(10) NOT NULL UNIQUE,
    room_type ENUM('standard', 'deluxe', 'suite') DEFAULT 'standard',
    capacity INT NOT NULL DEFAULT 2,
    price_per_night DECIMAL(10,2) NOT NULL,
    amenities TEXT,
    status ENUM('available', 'occupied', 'maintenance') DEFAULT 'available',
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Guests Table
CREATE TABLE IF NOT EXISTS guests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    address TEXT,
    id_type VARCHAR(50),
    id_number VARCHAR(50),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bookings Table
CREATE TABLE IF NOT EXISTS bookings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    guest_id INT NOT NULL,
    room_id INT NOT NULL,
    check_in DATE NOT NULL,
    check_out DATE NOT NULL,
    adults INT DEFAULT 1,
    children INT DEFAULT 0,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('confirmed', 'checked_in', 'checked_out', 'cancelled') DEFAULT 'confirmed',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (guest_id) REFERENCES guests(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
);

-- Payments Table
CREATE TABLE IF NOT EXISTS payments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    booking_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash', 'card', 'transfer', 'online') DEFAULT 'cash',
    payment_status ENUM('pending', 'paid', 'refunded', 'failed') DEFAULT 'pending',
    transaction_id VARCHAR(100),
    payment_date DATE DEFAULT (CURRENT_DATE),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
);

-- Insert default admin user (password: admin123)
INSERT INTO users (username, password, full_name, role) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin');

-- Insert sample rooms
INSERT INTO rooms (room_number, room_type, capacity, price_per_night, amenities, status) VALUES
('101', 'standard', 2, 75.00, 'WiFi, TV, Air Conditioning, Private Bathroom', 'available'),
('102', 'standard', 2, 75.00, 'WiFi, TV, Air Conditioning, Private Bathroom', 'available'),
('201', 'deluxe', 3, 120.00, 'WiFi, TV, Air Conditioning, Private Bathroom, Mini Bar, Balcony', 'available'),
('202', 'deluxe', 3, 120.00, 'WiFi, TV, Air Conditioning, Private Bathroom, Mini Bar, Balcony', 'available'),
('301', 'suite', 4, 200.00, 'WiFi, TV, Air Conditioning, Private Bathroom, Mini Bar, Balcony, Living Room, Kitchenette', 'available');

-- Insert sample guests
INSERT INTO guests (first_name, last_name, email, phone, address) VALUES
('John', 'Smith', 'john.smith@email.com', '555-0101', '123 Main St, New York, NY'),
('Sarah', 'Johnson', 'sarah.j@email.com', '555-0102', '456 Oak Ave, Los Angeles, CA'),
('Michael', 'Williams', 'm.williams@email.com', '555-0103', '789 Pine Rd, Chicago, IL'),
('Emily', 'Brown', 'emily.brown@email.com', '555-0104', '321 Elm St, Houston, TX'),
('David', 'Jones', 'd.jones@email.com', '555-0105', '654 Maple Dr, Phoenix, AZ');

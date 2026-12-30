-- =====================================================
-- HOTEL MANAGEMENT SYSTEM
-- Database: hotel_management_system
-- MySQL / InnoDB
-- =====================================================

CREATE DATABASE IF NOT EXISTS hotel_management_system
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE hotel_management_system;

-- 1. USERS
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    sex ENUM('Male', 'Female') NOT NULL,
    phone VARCHAR(20) NULL,
    email VARCHAR(100) NULL,
    profile_picture VARCHAR(255) NULL,
    role ENUM('Admin', 'Manager', 'Receptionist', 'Accountant') NOT NULL,
    status ENUM('Active', 'Inactive') DEFAULT 'Active'
) ENGINE=InnoDB;

-- 2. ROOMS
CREATE TABLE rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_number VARCHAR(20) UNIQUE NOT NULL,
    room_type VARCHAR(50) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    status ENUM('Available', 'Booked', 'Maintenance') DEFAULT 'Available'
) ENGINE=InnoDB;

-- 3. CUSTOMERS
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    sex ENUM('Male', 'Female') NOT NULL,
    phone VARCHAR(20) NULL,
    email VARCHAR(100) NULL,
    address VARCHAR(255) NULL
) ENGINE=InnoDB;

-- 4. STAFF
CREATE TABLE staff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    sex ENUM('Male', 'Female') NOT NULL,
    phone VARCHAR(20) NULL,
    email VARCHAR(100) NULL,
    position VARCHAR(50) NULL,
    salary DECIMAL(10,2) NULL,
    hire_date DATE NULL
) ENGINE=InnoDB;

-- 5. BOOKINGS
CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    room_id INT NOT NULL,
    check_in DATE NOT NULL,
    check_out DATE NOT NULL,
    total_price DECIMAL(10,2) NULL,
    status ENUM('Pending', 'Confirmed', 'Cancelled', 'Completed') DEFAULT 'Pending',
    CONSTRAINT fk_booking_customer
        FOREIGN KEY (customer_id) REFERENCES customers(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_booking_room
        FOREIGN KEY (room_id) REFERENCES rooms(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_booking_dates CHECK (check_out > check_in)
) ENGINE=InnoDB;

-- 6. PAYMENTS
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('Cash', 'Card', 'Mobile Money') NOT NULL,
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('Paid', 'Pending', 'Refunded') DEFAULT 'Pending',
    CONSTRAINT fk_payment_booking
        FOREIGN KEY (booking_id) REFERENCES bookings(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- End of database schema

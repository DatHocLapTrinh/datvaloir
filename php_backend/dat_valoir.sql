-- This file contains the entire MySQL Database structure for the Dat Valoir Hotels project
-- Please import this file into phpMyAdmin on XAMPP

SET FOREIGN_KEY_CHECKS = 0;
CREATE DATABASE IF NOT EXISTS `dat_valoir_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `dat_valoir_db`;

-- 1. Roles Table
CREATE TABLE IF NOT EXISTS `roles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL UNIQUE,
    `permissions` JSON NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Users Table
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role_id` INT NOT NULL,
    `status` ENUM('Active', 'Locked') DEFAULT 'Active',
    `last_login` DATETIME NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Guest Profiles Table (CRM)
CREATE TABLE IF NOT EXISTS `guest_profiles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NULL UNIQUE,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NULL,
    `phone` VARCHAR(20) NULL,
    `passport_number` VARCHAR(50) NULL UNIQUE,
    `loyalty_tier` ENUM('Member', 'Silver', 'Gold', 'Platinum') DEFAULT 'Member',
    `total_spent` DECIMAL(15, 2) DEFAULT 0.00,
    `preferences` JSON NULL,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Locations Table
CREATE TABLE IF NOT EXISTS `locations` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `address` TEXT NOT NULL,
    `hotline` VARCHAR(20) NOT NULL,
    `manager_id` INT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`manager_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Room Types Table
CREATE TABLE IF NOT EXISTS `room_types` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `location_id` INT NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `base_price` DECIMAL(12, 2) NOT NULL,
    `size_sqm` INT NOT NULL,
    `max_adults` INT NOT NULL DEFAULT 2,
    `max_children` INT NOT NULL DEFAULT 1,
    `description` TEXT NULL,
    `amenities` JSON NULL,
    FOREIGN KEY (`location_id`) REFERENCES `locations`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Rooms Table (Physical Rooms)
CREATE TABLE IF NOT EXISTS `rooms` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `room_type_id` INT NOT NULL,
    `room_number` VARCHAR(20) NOT NULL UNIQUE,
    `floor` VARCHAR(10) NOT NULL,
    `status` ENUM('Available', 'Occupied', 'Maintenance', 'Cleaning') DEFAULT 'Available',
    FOREIGN KEY (`room_type_id`) REFERENCES `room_types`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Experiences Table
CREATE TABLE IF NOT EXISTS `experiences` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `location_id` INT NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `price` DECIMAL(12, 2) NOT NULL,
    `duration_hours` DECIMAL(4, 1) NOT NULL,
    `max_participants` INT NOT NULL,
    `itinerary` JSON NULL,
    FOREIGN KEY (`location_id`) REFERENCES `locations`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Master Bookings Table
CREATE TABLE IF NOT EXISTS `bookings` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `guest_profile_id` INT NOT NULL,
    `status` ENUM('Pending', 'Confirmed', 'Checked-in', 'Checked-out', 'Cancelled') DEFAULT 'Pending',
    `total_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `booking_source` ENUM('Web', 'Web_Dynamic', 'OTA', 'Direct', 'AI_Chatbot') DEFAULT 'Web',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`guest_profile_id`) REFERENCES `guest_profiles`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. Booking Items Table (Details)
CREATE TABLE IF NOT EXISTS `booking_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `booking_id` INT NOT NULL,
    `item_type` ENUM('ROOM', 'EXPERIENCE') NOT NULL,
    `room_type_id` INT NULL,
    `experience_id` INT NULL,
    `check_in_date` DATETIME NOT NULL,
    `check_out_date` DATETIME NULL,
    `price_at_booking` DECIMAL(12, 2) NOT NULL,
    `special_requests` TEXT NULL,
    FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`room_type_id`) REFERENCES `room_types`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`experience_id`) REFERENCES `experiences`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed Data - Only seeds default roles and guest profile
-- Room, location, and experience data are seeded by seed_catalog.php
INSERT INTO `roles` (`name`, `permissions`) VALUES ('Admin', '{"all": true}'), ('Customer', '{"book": true}'), ('Staff', '{"manage_rooms": true}');
INSERT INTO `guest_profiles` (`full_name`, `phone`) VALUES ('Walk-in Guest', '0999999999');

-- 10. AI Usage Logs Table
CREATE TABLE IF NOT EXISTS `ai_usage_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `endpoint` VARCHAR(50) NOT NULL,
    `model` VARCHAR(50) NOT NULL,
    `status_code` INT NOT NULL,
    `requested_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 11. Service Requests Table
CREATE TABLE IF NOT EXISTS `service_requests` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `booking_id` INT NULL,
    `room_number` VARCHAR(20) NOT NULL,
    `service_type` VARCHAR(50) NOT NULL,
    `details` TEXT NULL,
    `status` ENUM('PENDING','IN_PROGRESS','COMPLETED','CANCELLED') DEFAULT 'PENDING',
    `requested_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 12. System Config Table
CREATE TABLE IF NOT EXISTS `system_config` (
    `config_key` VARCHAR(50) PRIMARY KEY,
    `config_value` TEXT NOT NULL,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed System Config Defaults
INSERT IGNORE INTO `system_config` (`config_key`, `config_value`) VALUES
('hotelName', 'Dat Valoir Hotels'),
('hotline', '+84 999 999 999'),
('email', 'concierge@datvaloir.com'),
('address', '123 Luxury Avenue, District 1, HCMC, Vietnam'),
('maxGuestsPerRoom', '4'),
('defaultServiceFee', '5'),
('maintenanceMode', 'false'),
('homepageNotification', 'Welcome to Dat Valoir - Experience Luxury Redefined'),
('enableBooking', 'true');

SET FOREIGN_KEY_CHECKS = 1;


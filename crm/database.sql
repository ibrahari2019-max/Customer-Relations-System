-- ========================================================
-- IAR/ABU TABLE WATER CRM AND CUSTOMER PORTAL
-- Institute for Agricultural Research, Ahmadu Bello University, Zaria
-- Database Schema: iar_abu_crm
-- Compatible with MySQL 5.7+ / MariaDB / XAMPP / phpMyAdmin
-- ========================================================

CREATE DATABASE IF NOT EXISTS `iar_abu_crm` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `iar_abu_crm`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `follow_ups`;
DROP TABLE IF EXISTS `complaints`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `messages`;
DROP TABLE IF EXISTS `conversations`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `customers`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `system_settings`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. USERS TABLE (Authentication & Roles: customer, staff, admin)
CREATE TABLE `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(120) NOT NULL UNIQUE,
  `phone` VARCHAR(30) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('customer', 'staff', 'admin') NOT NULL DEFAULT 'customer',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_users_email` (`email`),
  INDEX `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. CUSTOMERS TABLE (Profile details linked to customer users)
CREATE TABLE `customers` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL UNIQUE,
  `customer_code` VARCHAR(30) NOT NULL UNIQUE,
  `category` ENUM('individual', 'retailer', 'distributor', 'institution') NOT NULL DEFAULT 'individual',
  `business_name` VARCHAR(150) NULL,
  `delivery_address` TEXT NOT NULL,
  `city` VARCHAR(60) NOT NULL DEFAULT 'Zaria',
  `state` VARCHAR(60) NOT NULL DEFAULT 'Kaduna',
  `notes` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_customers_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  INDEX `idx_customer_code` (`customer_code`),
  INDEX `idx_customer_cat` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. PRODUCTS TABLE (Table water catalog)
CREATE TABLE `products` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(40) NOT NULL UNIQUE,
  `name` VARCHAR(150) NOT NULL,
  `unit_of_measure` VARCHAR(50) NOT NULL,
  `unit_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `stock_quantity` INT NOT NULL DEFAULT 0,
  `description` TEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_prod_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. CONVERSATIONS TABLE (Customer-initiated messaging threads)
CREATE TABLE `conversations` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `customer_user_id` INT UNSIGNED NOT NULL,
  `subject` VARCHAR(200) NOT NULL,
  `category` ENUM('order_enquiry', 'product_enquiry', 'delivery_enquiry', 'payment_enquiry', 'complaint', 'general_enquiry') NOT NULL DEFAULT 'general_enquiry',
  `status` ENUM('open', 'in_progress', 'waiting_for_customer', 'resolved', 'closed') NOT NULL DEFAULT 'open',
  `priority` ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'medium',
  `assigned_staff_id` INT UNSIGNED NULL,
  `linked_order_id` INT UNSIGNED NULL,
  `internal_notes` TEXT NULL,
  `last_message_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_conv_customer` FOREIGN KEY (`customer_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_conv_staff` FOREIGN KEY (`assigned_staff_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  INDEX `idx_conv_customer` (`customer_user_id`),
  INDEX `idx_conv_status` (`status`),
  INDEX `idx_conv_last_msg` (`last_message_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. MESSAGES TABLE (Individual messages within conversation)
CREATE TABLE `messages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `conversation_id` INT UNSIGNED NOT NULL,
  `sender_user_id` INT UNSIGNED NOT NULL,
  `sender_role` ENUM('customer', 'staff', 'admin') NOT NULL,
  `message_body` TEXT NOT NULL,
  `is_internal_note` TINYINT(1) NOT NULL DEFAULT 0,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `read_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_msg_conv` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_msg_sender` FOREIGN KEY (`sender_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  INDEX `idx_msg_conv` (`conversation_id`),
  INDEX `idx_msg_read` (`is_read`),
  INDEX `idx_msg_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. ORDERS TABLE
CREATE TABLE `orders` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `order_number` VARCHAR(40) NOT NULL UNIQUE,
  `customer_user_id` INT UNSIGNED NOT NULL,
  `subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `delivery_fee` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `amount_paid` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `balance_due` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `order_status` ENUM('pending_review', 'awaiting_confirmation', 'confirmed', 'processing', 'ready_for_collection', 'out_for_delivery', 'completed', 'cancelled') NOT NULL DEFAULT 'pending_review',
  `payment_status` ENUM('unpaid', 'partially_paid', 'paid', 'refunded') NOT NULL DEFAULT 'unpaid',
  `delivery_preference` ENUM('delivery', 'collection') NOT NULL DEFAULT 'delivery',
  `delivery_address` TEXT NOT NULL,
  `requested_date` DATE NOT NULL,
  `customer_notes` TEXT NULL,
  `staff_notes` TEXT NULL,
  `assigned_staff_id` INT UNSIGNED NULL,
  `linked_conversation_id` INT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_orders_customer` FOREIGN KEY (`customer_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_orders_staff` FOREIGN KEY (`assigned_staff_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  INDEX `idx_ord_num` (`order_number`),
  INDEX `idx_ord_customer` (`customer_user_id`),
  INDEX `idx_ord_status` (`order_status`),
  INDEX `idx_ord_pay_status` (`payment_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. ORDER_ITEMS TABLE
CREATE TABLE `order_items` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `unit_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `quantity` INT NOT NULL DEFAULT 1,
  `total_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  CONSTRAINT `fk_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
  INDEX `idx_items_order` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. PAYMENTS TABLE
CREATE TABLE `payments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `payment_reference` VARCHAR(50) NOT NULL UNIQUE,
  `order_id` INT UNSIGNED NOT NULL,
  `customer_user_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `payment_method` ENUM('cash', 'bank_transfer', 'pos', 'other') NOT NULL DEFAULT 'bank_transfer',
  `bank_reference` VARCHAR(100) NULL,
  `notes` TEXT NULL,
  `recorded_by_staff_id` INT UNSIGNED NOT NULL,
  `payment_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_pay_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_pay_customer` FOREIGN KEY (`customer_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_pay_staff` FOREIGN KEY (`recorded_by_staff_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  INDEX `idx_pay_ref` (`payment_reference`),
  INDEX `idx_pay_order` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. COMPLAINTS & FEEDBACK TABLE
CREATE TABLE `complaints` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `ticket_number` VARCHAR(40) NOT NULL UNIQUE,
  `customer_user_id` INT UNSIGNED NOT NULL,
  `category` VARCHAR(100) NOT NULL,
  `subject` VARCHAR(200) NOT NULL,
  `description` TEXT NOT NULL,
  `priority` ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'medium',
  `status` ENUM('pending', 'under_investigation', 'resolved', 'closed') NOT NULL DEFAULT 'pending',
  `assigned_staff_id` INT UNSIGNED NULL,
  `resolution_details` TEXT NULL,
  `resolved_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_cmp_customer` FOREIGN KEY (`customer_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cmp_staff` FOREIGN KEY (`assigned_staff_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  INDEX `idx_cmp_ticket` (`ticket_number`),
  INDEX `idx_cmp_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. FOLLOW_UPS TABLE
CREATE TABLE `follow_ups` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `customer_user_id` INT UNSIGNED NOT NULL,
  `assigned_staff_id` INT UNSIGNED NOT NULL,
  `type` ENUM('order_clarification', 'payment_reminder', 'complaint_followup', 'general_enquiry') NOT NULL,
  `notes` TEXT NOT NULL,
  `due_date` DATE NOT NULL,
  `is_completed` TINYINT(1) NOT NULL DEFAULT 0,
  `related_order_id` INT UNSIGNED NULL,
  `related_conversation_id` INT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_fol_customer` FOREIGN KEY (`customer_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fol_staff` FOREIGN KEY (`assigned_staff_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  INDEX `idx_fol_due` (`due_date`),
  INDEX `idx_fol_comp` (`is_completed`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. NOTIFICATIONS TABLE
CREATE TABLE `notifications` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `message` TEXT NOT NULL,
  `type` ENUM('chat', 'order', 'payment', 'complaint', 'system') NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `link_url` VARCHAR(255) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  INDEX `idx_notif_user_read` (`user_id`, `is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. AUDIT_LOGS TABLE
CREATE TABLE `audit_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `action` VARCHAR(80) NOT NULL,
  `entity_type` VARCHAR(50) NOT NULL,
  `entity_id` VARCHAR(50) NULL,
  `details` TEXT NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL DEFAULT '127.0.0.1',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  INDEX `idx_audit_action` (`action`),
  INDEX `idx_audit_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. SYSTEM_SETTINGS TABLE
CREATE TABLE `system_settings` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `setting_key` VARCHAR(80) NOT NULL UNIQUE,
  `setting_value` TEXT NOT NULL,
  `description` VARCHAR(255) NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================================
-- SEED DATA (Default password for all demo accounts: password123)
-- ========================================================

-- Products
INSERT INTO `products` (`id`, `code`, `name`, `unit_of_measure`, `unit_price`, `stock_quantity`, `description`) VALUES
(1, 'IAR-WTR-SACHET', '50cl Sachet Water (Bag of 20)', 'Bag (20 sachets)', 350.00, 2400, 'Ultra-filtered, UV & Ozone treated sachet table water in bundles of 20.'),
(2, 'IAR-WTR-BTL-75', '75cl Premium Bottled Water (Pack of 12)', 'Pack of 12', 1800.00, 850, 'Clean balanced mineral table water in premium 75cl shrink packs.'),
(3, 'IAR-WTR-BTL-50', '50cl Bottled Water (Pack of 12)', 'Pack of 12', 1500.00, 1100, 'Convenient 50cl packs ideal for seminars, conferences, and retail.'),
(4, 'IAR-WTR-DISP-REF', '19L Dispenser Refill', '19L Bottle Refill', 800.00, 350, 'Exchange refill for 19-Litre dispenser bottle with sanitary seal.'),
(5, 'IAR-WTR-DISP-NEW', '19L Dispenser Jar with Water', 'Complete Jar & Water', 4500.00, 95, 'Brand new polycarbonate 19-litre dispenser jar filled with water.');

-- Users (Password: password123)
INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password_hash`, `role`, `is_active`) VALUES
(1, 'Dr. K. A. Sani', 'admin@iar.abu.edu.ng', '08034567890', '$2y$10$wN9iL6q/OqYwL3t9yR3qyeaPzE6d3d9iHlM7gP5L9rM8h6X9bA8Ce', 'admin', 1),
(2, 'Ibrahim Musa', 'imusa@iar.abu.edu.ng', '08023456781', '$2y$10$wN9iL6q/OqYwL3t9yR3qyeaPzE6d3d9iHlM7gP5L9rM8h6X9bA8Ce', 'staff', 1),
(3, 'Fatima Umar', 'fumar@iar.abu.edu.ng', '08067891234', '$2y$10$wN9iL6q/OqYwL3t9yR3qyeaPzE6d3d9iHlM7gP5L9rM8h6X9bA8Ce', 'staff', 1),
(4, 'Amina Bello', 'amina.bello@samaru-store.com', '08139988776', '$2y$10$wN9iL6q/OqYwL3t9yR3qyeaPzE6d3d9iHlM7gP5L9rM8h6X9bA8Ce', 'customer', 1),
(5, 'Engr. Garba Lawal', 'glawal@abu.edu.ng', '08051234567', '$2y$10$wN9iL6q/OqYwL3t9yR3qyeaPzE6d3d9iHlM7gP5L9rM8h6X9bA8Ce', 'customer', 1),
(6, 'Sani Mohammed', 'sani.dist@gmail.com', '08098765432', '$2y$10$wN9iL6q/OqYwL3t9yR3qyeaPzE6d3d9iHlM7gP5L9rM8h6X9bA8Ce', 'customer', 1);

-- Customer Profiles
INSERT INTO `customers` (`user_id`, `customer_code`, `category`, `business_name`, `delivery_address`) VALUES
(4, 'IAR-CUST-2026-001', 'retailer', 'Samaru Supermarket', 'Shop 14, Main Gate Commercial Complex, Samaru, Zaria'),
(5, 'IAR-CUST-2026-002', 'institution', 'Faculty of Agriculture Deanery', 'Deanery Office, Faculty of Agriculture, ABU Main Campus, Samaru'),
(6, 'IAR-CUST-2026-003', 'distributor', 'Northern Beverage Depot', 'Warehouse 4, PZ Junction, Kaduna-Kano Expressway, Zaria');

-- Initial Settings
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `description`) VALUES
('enterprise_name', 'IAR/ABU Table Water Enterprise', 'Official commercial name'),
('affiliation', 'Institute for Agricultural Research, Ahmadu Bello University, Zaria', 'University institutional parent body'),
('bank_name', 'Zenith Bank Plc', 'Settlement bank name'),
('bank_account_name', 'IAR ABU COMMERCIAL VENTURES - TABLE WATER', 'Bank account beneficiary'),
('bank_account_number', '1012345678', 'Bank account number'),
('address', 'Water Processing Plant, IAR Research Complex, PMB 1044, Samaru, Zaria, Kaduna State', 'Physical premises'),
('phone', '+234 803 456 7890 / +234 802 345 6781', 'Customer care numbers');


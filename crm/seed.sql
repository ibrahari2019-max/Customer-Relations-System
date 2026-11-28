-- ========================================================
-- IAR/ABU TABLE WATER CRM - SEED DEMONSTRATION DATA
-- Password for all default accounts is: password123
-- Hash: $2y$10$wN9iL6q/OqYwL3t9yR3qyeaPzE6d3d9iHlM7gP5L9rM8h6X9bA8Ce
-- ========================================================

USE `iar_abu_crm`;

-- 1. Insert Products
INSERT INTO `products` (`id`, `code`, `name`, `unit_of_measure`, `unit_price`, `stock_quantity`, `description`) VALUES
(1, 'IAR-WTR-SACHET', '50cl Sachet Water (Bag of 20)', 'Bag (20 sachets)', 350.00, 2400, 'Ultra-filtered, UV & Ozone treated sachet table water in bundles of 20.'),
(2, 'IAR-WTR-BTL-75', '75cl Premium Bottled Water (Pack of 12)', 'Pack of 12', 1800.00, 850, 'Clean balanced mineral table water in premium 75cl shrink packs.'),
(3, 'IAR-WTR-BTL-50', '50cl Bottled Water (Pack of 12)', 'Pack of 12', 1500.00, 1100, 'Convenient 50cl packs ideal for seminars, conferences, and retail.'),
(4, 'IAR-WTR-DISP-REF', '19L Dispenser Refill', '19L Bottle Refill', 800.00, 350, 'Exchange refill for 19-Litre dispenser bottle with sanitary seal.'),
(5, 'IAR-WTR-DISP-NEW', '19L Dispenser Jar with Water', 'Complete Jar & Water', 4500.00, 95, 'Brand new polycarbonate 19-litre dispenser jar filled with water.');

-- 2. Insert Users (Password: password123)
INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password_hash`, `role`, `is_active`) VALUES
(1, 'Dr. K. A. Sani', 'admin@iar.abu.edu.ng', '08034567890', '$2y$10$wN9iL6q/OqYwL3t9yR3qyeaPzE6d3d9iHlM7gP5L9rM8h6X9bA8Ce', 'admin', 1),
(2, 'Ibrahim Musa', 'imusa@iar.abu.edu.ng', '08023456781', '$2y$10$wN9iL6q/OqYwL3t9yR3qyeaPzE6d3d9iHlM7gP5L9rM8h6X9bA8Ce', 'staff', 1),
(3, 'Fatima Umar', 'fumar@iar.abu.edu.ng', '08067891234', '$2y$10$wN9iL6q/OqYwL3t9yR3qyeaPzE6d3d9iHlM7gP5L9rM8h6X9bA8Ce', 'staff', 1),
(4, 'Amina Bello', 'amina.bello@samaru-store.com', '08139988776', '$2y$10$wN9iL6q/OqYwL3t9yR3qyeaPzE6d3d9iHlM7gP5L9rM8h6X9bA8Ce', 'customer', 1),
(5, 'Engr. Garba Lawal', 'glawal@abu.edu.ng', '08051234567', '$2y$10$wN9iL6q/OqYwL3t9yR3qyeaPzE6d3d9iHlM7gP5L9rM8h6X9bA8Ce', 'customer', 1),
(6, 'Sani Mohammed', 'sani.dist@gmail.com', '08098765432', '$2y$10$wN9iL6q/OqYwL3t9yR3qyeaPzE6d3d9iHlM7gP5L9rM8h6X9bA8Ce', 'customer', 1);

-- 3. Insert Customers Profiles
INSERT INTO `customers` (`user_id`, `customer_code`, `category`, `business_name`, `delivery_address`) VALUES
(4, 'IAR-CUST-2026-001', 'retailer', 'Samaru Supermarket', 'Shop 14, Main Gate Commercial Complex, Samaru, Zaria'),
(5, 'IAR-CUST-2026-002', 'institution', 'Faculty of Agriculture Deanery', 'Deanery Office, Faculty of Agriculture, ABU Main Campus, Samaru'),
(6, 'IAR-CUST-2026-003', 'distributor', 'Northern Beverage Depot', 'Warehouse 4, PZ Junction, Kaduna-Kano Expressway, Zaria');

-- 4. Insert Settings
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `description`) VALUES
('enterprise_name', 'IAR/ABU Table Water Enterprise', 'Official commercial name'),
('affiliation', 'Institute for Agricultural Research, Ahmadu Bello University, Zaria', 'University institutional parent body'),
('bank_name', 'Zenith Bank Plc', 'Settlement bank name'),
('bank_account_name', 'IAR ABU COMMERCIAL VENTURES - TABLE WATER', 'Bank account beneficiary'),
('bank_account_number', '1012345678', 'Bank account number'),
('address', 'Water Processing Plant, IAR Research Complex, PMB 1044, Samaru, Zaria, Kaduna State', 'Physical premises'),
('phone', '+234 803 456 7890 / +234 802 345 6781', 'Customer care numbers');

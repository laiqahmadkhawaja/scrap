-- ScrapBook SaaS - Multi-Tenant Scrap Business Management
-- Database: scrap_saas

CREATE DATABASE IF NOT EXISTS `scrap_saas` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `scrap_saas`;

-- 1. SaaS Companies (Tenants)
CREATE TABLE `companies` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `owner_name` VARCHAR(120) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `city` VARCHAR(80) DEFAULT 'Lahore',
    `plan` ENUM('trial', 'basic', 'pro') NOT NULL DEFAULT 'trial',
    `status` ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
    `expiry_date` DATE NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Users (Phone Number Login)
CREATE TABLE `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NULL COMMENT 'NULL for super_admin',
    `name` VARCHAR(120) NOT NULL,
    `phone` VARCHAR(20) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('super_admin', 'admin', 'staff') NOT NULL DEFAULT 'admin',
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. Parties (Dukandar = supplier, Godown/Market = buyer)
CREATE TABLE `parties` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(20) NULL,
    `type` ENUM('supplier', 'buyer') NOT NULL COMMENT 'supplier=Dukaan, buyer=Godown',
    `address` VARCHAR(255) NULL,
    `opening_balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Positive = receivable from buyer / payable to supplier',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_parties_company` (`company_id`, `type`),
    FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Trips / Loads (Gaadi ka Chakar)
CREATE TABLE `trips` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `trip_date` DATE NOT NULL,
    `vehicle_no` VARCHAR(40) NOT NULL,
    `driver_name` VARCHAR(100) NULL,
    `route_note` VARCHAR(200) NULL COMMENT 'e.g. Gali Mohalla -> Misri Shah',
    `status` ENUM('open', 'completed') NOT NULL DEFAULT 'open',
    `created_by` INT UNSIGNED NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_trips_company_date` (`company_id`, `trip_date`),
    FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Purchases (Dukano se uthaya gaya maal)
CREATE TABLE `purchases` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `trip_id` INT UNSIGNED NOT NULL,
    `party_id` INT UNSIGNED NOT NULL COMMENT 'Supplier Dukaan',
    `item_name` VARCHAR(100) NOT NULL COMMENT 'e.g. Loha, Plastic, Gatta, Tamba',
    `weight_kg` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `rate_per_kg` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `notes` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_purchases_trip` (`company_id`, `trip_id`),
    FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`trip_id`) REFERENCES `trips`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`party_id`) REFERENCES `parties`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 6. Sales (Godown/Misri Shah mein utara gaya maal + Kanda Parchi)
CREATE TABLE `sales` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `trip_id` INT UNSIGNED NOT NULL,
    `party_id` INT UNSIGNED NOT NULL COMMENT 'Buyer Godown',
    `kanda_parchi_no` VARCHAR(60) NULL,
    `item_name` VARCHAR(100) NOT NULL,
    `source_weight_kg` DECIMAL(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Piche se aaya wazan',
    `kanda_weight_kg` DECIMAL(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Kande par utra wazan',
    `rate_per_kg` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `notes` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_sales_trip` (`company_id`, `trip_id`),
    FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`trip_id`) REFERENCES `trips`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`party_id`) REFERENCES `parties`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 7. Expenses (Gaadi kiraya, Mazdoori, Fuel, etc.)
CREATE TABLE `expenses` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `trip_id` INT UNSIGNED NULL COMMENT 'Optional: link to trip or general daily expense',
    `expense_date` DATE NOT NULL,
    `category` VARCHAR(80) NOT NULL COMMENT 'Gaadi Kiraya, Labour/Mazdoori, Fuel, Khana, Other',
    `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `notes` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_expenses_company_date` (`company_id`, `expense_date`),
    FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`trip_id`) REFERENCES `trips`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 8. Payments (Lena / Dena with Dukans and Godowns)
CREATE TABLE `payments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL,
    `party_id` INT UNSIGNED NOT NULL,
    `payment_date` DATE NOT NULL,
    `direction` ENUM('paid', 'received') NOT NULL COMMENT 'paid=Dukan ko diye, received=Godown se liye',
    `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `method` ENUM('cash', 'jazzcash', 'easypaisa', 'bank') NOT NULL DEFAULT 'cash',
    `notes` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_payments_company_date` (`company_id`, `payment_date`),
    FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`party_id`) REFERENCES `parties`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA (Password for both accounts: 123456)
-- ============================================================
INSERT INTO `companies` (`id`, `name`, `owner_name`, `phone`, `city`, `plan`, `status`, `expiry_date`) VALUES
(1, 'Al-Madina Scrap Traders', 'Haji Aslam', '03001234567', 'Lahore', 'pro', 'active', '2027-12-31');

-- Password hash for '123456' using password_hash('123456', PASSWORD_DEFAULT)
INSERT INTO `users` (`company_id`, `name`, `phone`, `password`, `role`, `status`) VALUES
(NULL, 'SaaS Super Admin', '03000000000', '$2y$10$PIZW/NzilLAFlXNLGn7TXuHWK3qRBf0MBdrI4PDgl.NDmipPLbLMK', 'super_admin', 'active'),
(1, 'Haji Aslam (Owner)', '03001234567', '$2y$10$PIZW/NzilLAFlXNLGn7TXuHWK3qRBf0MBdrI4PDgl.NDmipPLbLMK', 'admin', 'active');

INSERT INTO `parties` (`company_id`, `name`, `phone`, `type`, `address`, `opening_balance`) VALUES
(1, 'Babar Kabaad Dukaan', '03011112222', 'supplier', 'Gali #4, Shadbagh', 0.00),
(1, 'Akram Scrap Shop', '03023334444', 'supplier', 'Chungi Amar Sidhu', 0.00),
(1, 'Bismillah Steel Godown', '03035556666', 'buyer', 'Misri Shah, Lahore', 0.00),
(1, 'Al-Noor Plastic & Gatta Godown', '03047778888', 'buyer', 'Badami Bagh, Lahore', 0.00);

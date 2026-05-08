-- =====================================================
-- Hospital Administration Dashboard - Database Schema
-- Database: hospital_admin
-- Charset: utf8mb4 (supports Thai characters)
-- =====================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Create database
CREATE DATABASE IF NOT EXISTS `hospital_admin` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `hospital_admin`;

-- =====================================================
-- 1. departments (แผนก)
-- =====================================================
CREATE TABLE `departments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `name_th` VARCHAR(100) NOT NULL,
    `head_doctor_id` INT UNSIGNED NULL,
    `floor` VARCHAR(10) DEFAULT NULL,
    `extension` VARCHAR(20) DEFAULT NULL,
    `capacity` INT UNSIGNED DEFAULT 0,
    `status` ENUM('active','inactive') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 2. users (ผู้ใช้งาน)
-- =====================================================
CREATE TABLE `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(150) NOT NULL,
    `role` ENUM('admin','doctor','nurse','staff','pharmacist') NOT NULL DEFAULT 'staff',
    `department_id` INT UNSIGNED NULL,
    `avatar` VARCHAR(255) DEFAULT NULL,
    `email` VARCHAR(150) DEFAULT NULL,
    `phone` VARCHAR(20) DEFAULT NULL,
    `status` ENUM('active','inactive','suspended') DEFAULT 'active',
    `last_login` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_role` (`role`),
    INDEX `idx_department` (`department_id`),
    INDEX `idx_status` (`status`),
    FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add FK for head_doctor_id after users table exists
ALTER TABLE `departments` ADD FOREIGN KEY (`head_doctor_id`) REFERENCES `users`(`id`) ON DELETE SET NULL;

-- =====================================================
-- 3. patients (ผู้ป่วย)
-- =====================================================
CREATE TABLE `patients` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `hn` VARCHAR(20) NOT NULL UNIQUE COMMENT 'Hospital Number',
    `prefix` VARCHAR(20) DEFAULT NULL,
    `first_name` VARCHAR(100) NOT NULL,
    `last_name` VARCHAR(100) NOT NULL,
    `id_card` VARCHAR(13) DEFAULT NULL UNIQUE COMMENT 'Thai National ID',
    `dob` DATE DEFAULT NULL,
    `gender` ENUM('male','female','other') DEFAULT NULL,
    `blood_type` ENUM('A','B','AB','O','unknown') DEFAULT 'unknown',
    `phone` VARCHAR(20) DEFAULT NULL,
    `address` TEXT DEFAULT NULL,
    `emergency_contact` VARCHAR(100) DEFAULT NULL,
    `emergency_phone` VARCHAR(20) DEFAULT NULL,
    `allergy` TEXT DEFAULT NULL,
    `status` ENUM('active','discharged','deceased') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_hn` (`hn`),
    INDEX `idx_name` (`first_name`, `last_name`),
    INDEX `idx_id_card` (`id_card`),
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 4. appointments (นัดหมาย)
-- =====================================================
CREATE TABLE `appointments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `patient_id` INT UNSIGNED NOT NULL,
    `doctor_id` INT UNSIGNED NOT NULL,
    `department_id` INT UNSIGNED NOT NULL,
    `appointment_date` DATE NOT NULL,
    `appointment_time` TIME NOT NULL,
    `type` ENUM('OPD','IPD','Emergency') DEFAULT 'OPD',
    `chief_complaint` TEXT DEFAULT NULL,
    `status` ENUM('scheduled','confirmed','arrived','in_progress','completed','cancelled','no_show') DEFAULT 'scheduled',
    `notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_patient` (`patient_id`),
    INDEX `idx_doctor` (`doctor_id`),
    INDEX `idx_department` (`department_id`),
    INDEX `idx_date` (`appointment_date`),
    INDEX `idx_status` (`status`),
    INDEX `idx_date_status` (`appointment_date`, `status`),
    FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`doctor_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 5. medical_records (เวชระเบียน)
-- =====================================================
CREATE TABLE `medical_records` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `patient_id` INT UNSIGNED NOT NULL,
    `doctor_id` INT UNSIGNED NOT NULL,
    `appointment_id` INT UNSIGNED DEFAULT NULL,
    `visit_date` DATE NOT NULL,
    `diagnosis_code` VARCHAR(20) DEFAULT NULL COMMENT 'ICD-10 code',
    `diagnosis_text` TEXT DEFAULT NULL,
    `symptoms` TEXT DEFAULT NULL,
    `physical_exam` TEXT DEFAULT NULL,
    `treatment_plan` TEXT DEFAULT NULL,
    `prescription_id` INT UNSIGNED DEFAULT NULL,
    `notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_patient` (`patient_id`),
    INDEX `idx_doctor` (`doctor_id`),
    INDEX `idx_visit_date` (`visit_date`),
    INDEX `idx_diagnosis` (`diagnosis_code`),
    FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`doctor_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`appointment_id`) REFERENCES `appointments`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 6. prescriptions (ใบสั่งยา)
-- =====================================================
CREATE TABLE `prescriptions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `record_id` INT UNSIGNED DEFAULT NULL,
    `patient_id` INT UNSIGNED NOT NULL,
    `doctor_id` INT UNSIGNED NOT NULL,
    `prescribed_date` DATE NOT NULL,
    `status` ENUM('pending','dispensed','cancelled') DEFAULT 'pending',
    `total_cost` DECIMAL(12,2) DEFAULT 0.00,
    `notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_patient` (`patient_id`),
    INDEX `idx_doctor` (`doctor_id`),
    INDEX `idx_status` (`status`),
    INDEX `idx_date` (`prescribed_date`),
    FOREIGN KEY (`record_id`) REFERENCES `medical_records`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`doctor_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Update medical_records FK
ALTER TABLE `medical_records` ADD FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions`(`id`) ON DELETE SET NULL;

-- =====================================================
-- 7. medicines (ยา)
-- =====================================================
CREATE TABLE `medicines` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(20) NOT NULL UNIQUE,
    `name` VARCHAR(200) NOT NULL,
    `name_generic` VARCHAR(200) DEFAULT NULL,
    `category` VARCHAR(100) DEFAULT NULL,
    `unit` VARCHAR(50) DEFAULT 'เม็ด',
    `unit_price` DECIMAL(10,2) DEFAULT 0.00,
    `stock_quantity` INT DEFAULT 0,
    `reorder_level` INT DEFAULT 10,
    `expiry_date` DATE DEFAULT NULL,
    `storage_condition` VARCHAR(100) DEFAULT NULL,
    `status` ENUM('active','inactive','discontinued') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_code` (`code`),
    INDEX `idx_name` (`name`),
    INDEX `idx_category` (`category`),
    INDEX `idx_stock` (`stock_quantity`, `reorder_level`),
    INDEX `idx_expiry` (`expiry_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 8. prescription_items (รายการยาในใบสั่ง)
-- =====================================================
CREATE TABLE `prescription_items` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `prescription_id` INT UNSIGNED NOT NULL,
    `medicine_id` INT UNSIGNED NOT NULL,
    `quantity` INT NOT NULL DEFAULT 1,
    `dosage` VARCHAR(100) DEFAULT NULL,
    `frequency` VARCHAR(100) DEFAULT NULL,
    `duration_days` INT DEFAULT NULL,
    `unit_price` DECIMAL(10,2) DEFAULT 0.00,
    `notes` TEXT DEFAULT NULL,
    INDEX `idx_prescription` (`prescription_id`),
    INDEX `idx_medicine` (`medicine_id`),
    FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`medicine_id`) REFERENCES `medicines`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 9. wards (หอผู้ป่วย)
-- =====================================================
CREATE TABLE `wards` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `name_th` VARCHAR(100) NOT NULL,
    `floor` VARCHAR(10) DEFAULT NULL,
    `nurse_station` VARCHAR(50) DEFAULT NULL,
    `capacity` INT UNSIGNED DEFAULT 0,
    `current_occupancy` INT UNSIGNED DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_floor` (`floor`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 10. beds (เตียง)
-- =====================================================
CREATE TABLE `beds` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `ward_id` INT UNSIGNED NOT NULL,
    `bed_number` VARCHAR(20) NOT NULL,
    `type` ENUM('general','icu','emergency','vip') DEFAULT 'general',
    `status` ENUM('available','occupied','maintenance','reserved') DEFAULT 'available',
    `patient_id` INT UNSIGNED DEFAULT NULL,
    `admitted_date` DATETIME DEFAULT NULL,
    `notes` TEXT DEFAULT NULL,
    INDEX `idx_ward` (`ward_id`),
    INDEX `idx_status` (`status`),
    INDEX `idx_patient` (`patient_id`),
    UNIQUE KEY `uk_ward_bed` (`ward_id`, `bed_number`),
    FOREIGN KEY (`ward_id`) REFERENCES `wards`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 11. billing (การเงิน)
-- =====================================================
CREATE TABLE `billing` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `patient_id` INT UNSIGNED NOT NULL,
    `appointment_id` INT UNSIGNED DEFAULT NULL,
    `invoice_number` VARCHAR(30) NOT NULL UNIQUE,
    `issue_date` DATE NOT NULL,
    `due_date` DATE DEFAULT NULL,
    `total_amount` DECIMAL(12,2) DEFAULT 0.00,
    `paid_amount` DECIMAL(12,2) DEFAULT 0.00,
    `payment_status` ENUM('unpaid','partial','paid','overdue') DEFAULT 'unpaid',
    `payment_method` VARCHAR(50) DEFAULT NULL,
    `notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_patient` (`patient_id`),
    INDEX `idx_invoice` (`invoice_number`),
    INDEX `idx_status` (`payment_status`),
    INDEX `idx_date` (`issue_date`),
    FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`appointment_id`) REFERENCES `appointments`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 12. inventory_transactions (รายการเคลื่อนไหวสต็อกยา)
-- =====================================================
CREATE TABLE `inventory_transactions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `medicine_id` INT UNSIGNED NOT NULL,
    `type` ENUM('in','out','adjust') NOT NULL,
    `quantity` INT NOT NULL,
    `reference_id` INT UNSIGNED DEFAULT NULL,
    `reference_type` VARCHAR(50) DEFAULT NULL COMMENT 'prescription, purchase, adjustment',
    `performed_by` INT UNSIGNED DEFAULT NULL,
    `transaction_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `notes` TEXT DEFAULT NULL,
    INDEX `idx_medicine` (`medicine_id`),
    INDEX `idx_type` (`type`),
    INDEX `idx_date` (`transaction_date`),
    FOREIGN KEY (`medicine_id`) REFERENCES `medicines`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`performed_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 13. activity_logs (บันทึกกิจกรรม - for audit trail)
-- =====================================================
CREATE TABLE `activity_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED DEFAULT NULL,
    `action` VARCHAR(100) NOT NULL,
    `module` VARCHAR(50) DEFAULT NULL,
    `description` TEXT DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_user` (`user_id`),
    INDEX `idx_action` (`action`),
    INDEX `idx_module` (`module`),
    INDEX `idx_date` (`created_at`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- SEED DATA (ข้อมูลตัวอย่าง)
-- =====================================================

-- Departments (5 แผนก)
INSERT INTO `departments` (`id`, `name`, `name_th`, `floor`, `extension`, `capacity`, `status`) VALUES
(1, 'Internal Medicine', 'อายุรกรรม', '2', '2100', 40, 'active'),
(2, 'Surgery', 'ศัลยกรรม', '3', '3100', 30, 'active'),
(3, 'Pediatrics', 'กุมารเวชกรรม', '4', '4100', 25, 'active'),
(4, 'Obstetrics & Gynecology', 'สูติ-นรีเวชกรรม', '5', '5100', 20, 'active'),
(5, 'Emergency', 'ฉุกเฉิน', '1', '1100', 15, 'active');

-- Users: 10 doctors + 5 nurses/staff (password: password123 -> bcrypt hash)
INSERT INTO `users` (`id`, `username`, `password_hash`, `full_name`, `role`, `department_id`, `email`, `status`) VALUES
(1,  'admin',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ผู้ดูแลระบบ', 'admin', NULL, 'admin@hospital.th', 'active'),
(2,  'dr.somchai', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'นพ.สมชาย วงศ์สุวรรณ', 'doctor', 1, 'somchai@hospital.th', 'active'),
(3,  'dr.suda',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'พญ.สุดา รักษาศิลป์', 'doctor', 1, 'suda@hospital.th', 'active'),
(4,  'dr.prawit', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'นพ.ประวิทย์ จันทร์เพ็ญ', 'doctor', 2, 'prawit@hospital.th', 'active'),
(5,  'dr.nattaya','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'พญ.ณัฐยา สิริโชค', 'doctor', 2, 'nattaya@hospital.th', 'active'),
(6,  'dr.kittisak','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'นพ.กิตติศักดิ์ พงษ์ไพบูลย์', 'doctor', 3, 'kittisak@hospital.th', 'active'),
(7,  'dr.pimnara','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'พญ.พิมพ์นารา ศรีสมบูรณ์', 'doctor', 3, 'pimnara@hospital.th', 'active'),
(8,  'dr.chalerm','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'นพ.เฉลิม อมรรัตน์', 'doctor', 4, 'chalerm@hospital.th', 'active'),
(9,  'dr.waraporn','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'พญ.วราภรณ์ ธนะสมบัติ', 'doctor', 4, 'waraporn@hospital.th', 'active'),
(10, 'dr.anon',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'นพ.อานนท์ เวชกิจ', 'doctor', 5, 'anon@hospital.th', 'active'),
(11, 'dr.rungnapa','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'พญ.รุ่งนภา สุขใจ', 'doctor', 5, 'rungnapa@hospital.th', 'active'),
(12, 'nurse.kannika','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'พว.กรรณิกา ใจดี', 'nurse', 1, 'kannika@hospital.th', 'active'),
(13, 'nurse.mali', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'พว.มะลิ ทองคำ', 'nurse', 2, 'mali@hospital.th', 'active'),
(14, 'nurse.somsri','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'พว.สมศรี บุญมาก', 'nurse', 5, 'somsri@hospital.th', 'active'),
(15, 'pharm.wichai','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ภก.วิชัย เภสัชกร', 'pharmacist', NULL, 'wichai@hospital.th', 'active'),
(16, 'staff.pranee','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'นางปราณี สำนักงาน', 'staff', NULL, 'pranee@hospital.th', 'active');

-- Update head doctors
UPDATE `departments` SET `head_doctor_id` = 2 WHERE `id` = 1;
UPDATE `departments` SET `head_doctor_id` = 4 WHERE `id` = 2;
UPDATE `departments` SET `head_doctor_id` = 6 WHERE `id` = 3;
UPDATE `departments` SET `head_doctor_id` = 8 WHERE `id` = 4;
UPDATE `departments` SET `head_doctor_id` = 10 WHERE `id` = 5;

-- Patients (50 ผู้ป่วย with Thai names)
INSERT INTO `patients` (`id`, `hn`, `prefix`, `first_name`, `last_name`, `id_card`, `dob`, `gender`, `blood_type`, `phone`, `address`, `emergency_contact`, `emergency_phone`, `allergy`, `status`) VALUES
(1,  'HN-000001', 'นาย', 'สมชาย', 'ใจดี', '1100100100011', '1985-03-15', 'male', 'A', '081-234-5678', '123 ถ.สุขุมวิท แขวงคลองตัน เขตคลองเตย กรุงเทพฯ 10110', 'นางสมหญิง ใจดี', '081-234-5679', NULL, 'active'),
(2,  'HN-000002', 'นาง', 'สมหญิง', 'รักสุข', '1100200200022', '1990-07-22', 'female', 'B', '082-345-6789', '456 ถ.พระราม 4 แขวงสีลม เขตบางรัก กรุงเทพฯ 10500', 'นายสมศักดิ์ รักสุข', '082-345-6780', 'แพ้ยาเพนิซิลลิน', 'active'),
(3,  'HN-000003', 'นาย', 'วิชัย', 'มั่นคง', '1100300300033', '1978-11-05', 'male', 'O', '083-456-7890', '789 ถ.เจริญกรุง แขวงบางรัก เขตบางรัก กรุงเทพฯ 10500', 'นางวิไล มั่นคง', '083-456-7891', NULL, 'active'),
(4,  'HN-000004', 'น.ส.', 'พรทิพย์', 'แสงทอง', '1100400400044', '1995-02-14', 'female', 'AB', '084-567-8901', '101 ถ.ลาดพร้าว แขวงจอมพล เขตจตุจักร กรุงเทพฯ 10900', 'นางสมศรี แสงทอง', '084-567-8902', 'แพ้อาหารทะเล', 'active'),
(5,  'HN-000005', 'นาย', 'ประเสริฐ', 'ทองดี', '1100500500055', '1970-08-30', 'male', 'A', '085-678-9012', '202 ถ.รัชดาภิเษก แขวงดินแดง เขตดินแดง กรุงเทพฯ 10400', 'นางประภา ทองดี', '085-678-9013', NULL, 'active'),
(6,  'HN-000006', 'นาง', 'สุภาพร', 'วงศ์ประเสริฐ', '1100600600066', '1988-12-01', 'female', 'B', '086-789-0123', '303 ถ.วิภาวดีรังสิต แขวงสามเสนใน เขตพญาไท กรุงเทพฯ 10400', 'นายสุรศักดิ์ วงศ์ประเสริฐ', '086-789-0124', NULL, 'active'),
(7,  'HN-000007', 'นาย', 'อนุชา', 'สมบูรณ์', '1100700700077', '1982-05-20', 'male', 'O', '087-890-1234', '404 ถ.พหลโยธิน แขวงสามเสนใน เขตพญาไท กรุงเทพฯ 10400', 'นางอนุสรา สมบูรณ์', '087-890-1235', 'แพ้ยาแอสไพริน', 'active'),
(8,  'HN-000008', 'น.ส.', 'กมลวรรณ', 'ศรีสุวรรณ', '1100800800088', '1993-09-10', 'female', 'A', '088-901-2345', '505 ถ.ประชาอุทิศ แขวงสามเสนนอก เขตห้วยขวาง กรุงเทพฯ 10310', 'นายกมล ศรีสุวรรณ', '088-901-2346', NULL, 'active'),
(9,  'HN-000009', 'นาย', 'ธนากร', 'เจริญสุข', '1100900900099', '1975-01-25', 'male', 'B', '089-012-3456', '606 ถ.เพชรบุรี แขวงทุ่งพญาไท เขตราชเทวี กรุงเทพฯ 10400', 'นางธนิดา เจริญสุข', '089-012-3457', NULL, 'active'),
(10, 'HN-000010', 'นาง', 'วรรณา', 'พึ่งพา', '1101000100100', '1980-06-18', 'female', 'AB', '090-123-4567', '707 ถ.ศรีนครินทร์ แขวงสวนหลวง เขตสวนหลวง กรุงเทพฯ 10250', 'นายวรชัย พึ่งพา', '090-123-4568', 'แพ้ยาซัลฟา', 'active'),
(11, 'HN-000011', 'นาย', 'เกียรติศักดิ์', 'บุญยัง', '1200100100011', '1987-04-12', 'male', 'O', '091-234-5678', '10 ถ.นิมมานเหมินท์ ต.สุเทพ อ.เมือง เชียงใหม่ 50200', 'นางเกศรา บุญยัง', '091-234-5679', NULL, 'active'),
(12, 'HN-000012', 'น.ส.', 'ปิยะดา', 'สุขสำราญ', '1200200200022', '1992-10-08', 'female', 'A', '092-345-6789', '20 ถ.ช้างคลาน ต.ช้างคลาน อ.เมือง เชียงใหม่ 50100', 'นายปิยะ สุขสำราญ', '092-345-6780', NULL, 'active'),
(13, 'HN-000013', 'นาย', 'ชัยวัฒน์', 'มีสุข', '1300100100011', '1968-07-03', 'male', 'B', '093-456-7890', '30 ถ.มิตรภาพ ต.ในเมือง อ.เมือง นครราชสีมา 30000', 'นางชัยยา มีสุข', '093-456-7891', 'แพ้ยาเตตราไซคลิน', 'active'),
(14, 'HN-000014', 'นาง', 'ลักษณา', 'ภูมิใจ', '1300200200022', '1985-11-27', 'female', 'O', '094-567-8901', '40 ถ.สุรนารี ต.ในเมือง อ.เมือง นครราชสีมา 30000', 'นายลักษณ์ ภูมิใจ', '094-567-8902', NULL, 'active'),
(15, 'HN-000015', 'นาย', 'พิชิต', 'แก้วมณี', '1400100100011', '1979-03-09', 'male', 'A', '095-678-9012', '50 ถ.เจริญเมือง ต.วัดเกตุ อ.เมือง เชียงใหม่ 50000', 'นางพิชญา แก้วมณี', '095-678-9013', NULL, 'active'),
(16, 'HN-000016', 'น.ส.', 'ดวงใจ', 'เพชรดี', '1400200200022', '1997-08-14', 'female', 'B', '096-789-0123', '60 ซ.สุขุมวิท 21 แขวงคลองเตยเหนือ เขตวัฒนา กรุงเทพฯ 10110', 'นายดำรง เพชรดี', '096-789-0124', NULL, 'active'),
(17, 'HN-000017', 'นาย', 'สุทธิ', 'ปราบปราม', '1500100100011', '1973-12-22', 'male', 'AB', '081-111-2222', '70 ถ.ราชดำเนิน ต.ในเมือง อ.เมือง ขอนแก่น 40000', 'นางสุทิน ปราบปราม', '081-111-2223', NULL, 'active'),
(18, 'HN-000018', 'นาง', 'จารุวรรณ', 'ดีเลิศ', '1500200200022', '1991-06-05', 'female', 'O', '082-222-3333', '80 ถ.กลางเมือง ต.ในเมือง อ.เมือง ขอนแก่น 40000', 'นายจารุ ดีเลิศ', '082-222-3334', 'แพ้ละอองเกสร', 'active'),
(19, 'HN-000019', 'นาย', 'ภาณุ', 'ธีรศิลป์', '1600100100011', '1984-09-16', 'male', 'A', '083-333-4444', '90 ถ.พัทยาสาย 2 ต.หนองปรือ อ.บางละมุง ชลบุรี 20150', 'นางภาวิณี ธีรศิลป์', '083-333-4445', NULL, 'active'),
(20, 'HN-000020', 'น.ส.', 'รัตนา', 'ชูชัย', '1600200200022', '1996-01-28', 'female', 'B', '084-444-5555', '100 ถ.สุขุมวิท ต.แสนสุข อ.เมือง ชลบุรี 20130', 'นายรัตน์ ชูชัย', '084-444-5556', NULL, 'active'),
(21, 'HN-000021', 'นาย', 'มนตรี', 'สง่างาม', '1700100100011', '1976-04-07', 'male', 'O', '085-555-6666', '11 ถ.บรมราชชนนี แขวงศาลาธรรมสพน์ เขตทวีวัฒนา กรุงเทพฯ 10170', 'นางมนัส สง่างาม', '085-555-6667', NULL, 'active'),
(22, 'HN-000022', 'นาง', 'ขนิษฐา', 'ร่มเย็น', '1700200200022', '1989-10-19', 'female', 'A', '086-666-7777', '22 ซ.จรัญสนิทวงศ์ 13 แขวงบ้านช่างหล่อ เขตบางกอกน้อย กรุงเทพฯ 10700', 'นายขจร ร่มเย็น', '086-666-7778', NULL, 'active'),
(23, 'HN-000023', 'นาย', 'อำนาจ', 'ศรีวิไล', '1800100100011', '1981-02-11', 'male', 'B', '087-777-8888', '33 ถ.เพชรเกษม แขวงบางแค เขตบางแค กรุงเทพฯ 10160', 'นางอำภา ศรีวิไล', '087-777-8889', 'แพ้สารไอโอดีน', 'active'),
(24, 'HN-000024', 'น.ส.', 'นภัสวรรณ', 'ถาวรสุข', '1800200200022', '1994-05-23', 'female', 'AB', '088-888-9999', '44 ถ.อิสรภาพ แขวงบ้านช่างหล่อ เขตบางกอกน้อย กรุงเทพฯ 10700', 'นายนภัส ถาวรสุข', '088-888-9990', NULL, 'active'),
(25, 'HN-000025', 'นาย', 'ศรัณย์', 'จิตประสงค์', '1900100100011', '1972-08-02', 'male', 'O', '089-999-0000', '55 ถ.งามวงศ์วาน แขวงลาดยาว เขตจตุจักร กรุงเทพฯ 10900', 'นางศรินทร์ จิตประสงค์', '089-999-0001', NULL, 'active'),
(26, 'HN-000026', 'นาง', 'อรุณี', 'แสงอรุณ', '1900200200022', '1986-11-15', 'female', 'A', '090-000-1111', '66 ถ.รามอินทรา แขวงอนุสาวรีย์ เขตบางเขน กรุงเทพฯ 10220', 'นายอรุณ แสงอรุณ', '090-000-1112', NULL, 'active'),
(27, 'HN-000027', 'นาย', 'วีระ', 'มานะ', '2000100100011', '1983-07-29', 'male', 'B', '091-111-2233', '77 ถ.นวมินทร์ แขวงคลองจั่น เขตบางกะปิ กรุงเทพฯ 10240', 'นางวีณา มานะ', '091-111-2234', NULL, 'active'),
(28, 'HN-000028', 'น.ส.', 'ศิริพร', 'สุวรรณภูมิ', '2000200200022', '1998-03-04', 'female', 'O', '092-222-3344', '88 ถ.แจ้งวัฒนะ แขวงทุ่งสองห้อง เขตหลักสี่ กรุงเทพฯ 10210', 'นายศิริชัย สุวรรณภูมิ', '092-222-3345', NULL, 'active'),
(29, 'HN-000029', 'นาย', 'ปรีชา', 'ยุทธนา', '2100100100011', '1977-12-08', 'male', 'A', '093-333-4455', '99 ถ.ติวานนท์ ต.ท่าทราย อ.เมือง นนทบุรี 11000', 'นางปรียา ยุทธนา', '093-333-4456', NULL, 'active'),
(30, 'HN-000030', 'นาง', 'กนกวรรณ', 'ธาราทิพย์', '2100200200022', '1990-06-21', 'female', 'B', '094-444-5566', '110 ถ.รัตนาธิเบศร์ ต.บางกระสอ อ.เมือง นนทบุรี 11000', 'นายกนก ธาราทิพย์', '094-444-5567', NULL, 'active'),
(31, 'HN-000031', 'นาย', 'จักรพงษ์', 'ดำรงค์', '2200100100011', '1969-10-13', 'male', 'AB', '095-555-6677', '121 ถ.พระรามที่ 2 แขวงท่าข้าม เขตบางขุนเทียน กรุงเทพฯ 10150', 'นางจักรา ดำรงค์', '095-555-6678', NULL, 'active'),
(32, 'HN-000032', 'น.ส.', 'ธิดารัตน์', 'ภิญโญ', '2200200200022', '1993-04-06', 'female', 'O', '096-666-7788', '132 ถ.สาทร แขวงยานนาวา เขตสาทร กรุงเทพฯ 10120', 'นายธิติ ภิญโญ', '096-666-7789', 'แพ้ถั่วลิสง', 'active'),
(33, 'HN-000033', 'นาย', 'วสันต์', 'บุญเรือง', '2300100100011', '1981-09-25', 'male', 'A', '081-777-8899', '143 ถ.สีลม แขวงสีลม เขตบางรัก กรุงเทพฯ 10500', 'นางวสุ บุญเรือง', '081-777-8890', NULL, 'active'),
(34, 'HN-000034', 'นาง', 'พัชรี', 'อุดมผล', '2300200200022', '1987-01-17', 'female', 'B', '082-888-9900', '154 ถ.พระรามที่ 3 แขวงบางโพงพาง เขตยานนาวา กรุงเทพฯ 10120', 'นายพัชร อุดมผล', '082-888-9901', NULL, 'active'),
(35, 'HN-000035', 'นาย', 'ณัฐพงศ์', 'ชัยชนะ', '2400100100011', '1974-06-09', 'male', 'O', '083-999-0011', '165 ถ.บางนา-ตราด แขวงบางนา เขตบางนา กรุงเทพฯ 10260', 'นางณัฐกา ชัยชนะ', '083-999-0012', NULL, 'active'),
(36, 'HN-000036', 'น.ส.', 'อัจฉรา', 'สกุลดี', '2400200200022', '1999-02-20', 'female', 'A', '084-000-1122', '176 ถ.อ่อนนุช แขวงอ่อนนุช เขตสวนหลวง กรุงเทพฯ 10250', 'นายอัจฉริยะ สกุลดี', '084-000-1123', NULL, 'active'),
(37, 'HN-000037', 'นาย', 'สิทธิชัย', 'กล้าหาญ', '2500100100011', '1980-11-03', 'male', 'B', '085-111-2233', '187 ถ.พัฒนาการ แขวงสวนหลวง เขตสวนหลวง กรุงเทพฯ 10250', 'นางสิริ กล้าหาญ', '085-111-2234', NULL, 'active'),
(38, 'HN-000038', 'นาง', 'บุษบา', 'ร่ำรวย', '2500200200022', '1992-07-26', 'female', 'AB', '086-222-3344', '198 ถ.ศรีนครินทร์ แขวงหนองบอน เขตประเวศ กรุงเทพฯ 10250', 'นายบุญชู ร่ำรวย', '086-222-3345', NULL, 'active'),
(39, 'HN-000039', 'นาย', 'พงศ์ธร', 'ประยุทธ์', '2600100100011', '1971-03-18', 'male', 'O', '087-333-4455', '209 ถ.เทพารักษ์ ต.บางเมืองใหม่ อ.เมือง สมุทรปราการ 10270', 'นางพงศ์ลดา ประยุทธ์', '087-333-4456', NULL, 'active'),
(40, 'HN-000040', 'น.ส.', 'วาสนา', 'ช่วยเหลือ', '2600200200022', '1995-08-07', 'female', 'A', '088-444-5566', '210 ถ.สุขุมวิท ต.ปากน้ำ อ.เมือง สมุทรปราการ 10270', 'นายวาสนะ ช่วยเหลือ', '088-444-5567', NULL, 'active'),
(41, 'HN-000041', 'นาย', 'ยุทธการ', 'พลังใจ', '2700100100011', '1983-12-30', 'male', 'B', '089-555-6677', '1 ถ.ปทุมธานี ต.บางปรอก อ.เมือง ปทุมธานี 12000', 'นางยุทธา พลังใจ', '089-555-6678', NULL, 'active'),
(42, 'HN-000042', 'นาง', 'ปวีณา', 'สุขสันต์', '2700200200022', '1988-05-11', 'female', 'O', '090-666-7788', '2 ถ.รังสิต-นครนายก ต.ประชาธิปัตย์ อ.ธัญบุรี ปทุมธานี 12130', 'นายปวีร์ สุขสันต์', '090-666-7789', NULL, 'active'),
(43, 'HN-000043', 'นาย', 'อภิชาติ', 'ศรีชาติ', '2800100100011', '1976-09-22', 'male', 'A', '091-777-8899', '3 ถ.พุทธมณฑลสาย 4 ต.ศาลายา อ.พุทธมณฑล นครปฐม 73170', 'นางอภิรดี ศรีชาติ', '091-777-8890', 'แพ้ยาอีริโทรมัยซิน', 'active'),
(44, 'HN-000044', 'น.ส.', 'ชนิดา', 'ภัทรกุล', '2800200200022', '1997-01-05', 'female', 'B', '092-888-9900', '4 ถ.เพชรเกษม ต.อ้อมใหญ่ อ.สามพราน นครปฐม 73160', 'นายชนิต ภัทรกุล', '092-888-9901', NULL, 'active'),
(45, 'HN-000045', 'นาย', 'ไกรสร', 'ตรีเพชร', '2900100100011', '1974-04-16', 'male', 'AB', '093-999-0011', '5 ถ.เอกชัย แขวงบางบอน เขตบางบอน กรุงเทพฯ 10150', 'นางไกรศรี ตรีเพชร', '093-999-0012', NULL, 'active'),
(46, 'HN-000046', 'นาง', 'เบญจมาศ', 'ผ่องแผ้ว', '2900200200022', '1991-10-28', 'female', 'O', '094-000-1122', '6 ซ.พหลโยธิน 8 แขวงสามเสนใน เขตพญาไท กรุงเทพฯ 10400', 'นายเบญจ ผ่องแผ้ว', '094-000-1123', NULL, 'active'),
(47, 'HN-000047', 'นาย', 'สุรเชษฐ์', 'จงรัก', '3000100100011', '1979-07-09', 'male', 'A', '095-111-2233', '7 ถ.ลาดพร้าว 71 แขวงสะพานสอง เขตวังทองหลาง กรุงเทพฯ 10310', 'นางสุรางค์ จงรัก', '095-111-2234', NULL, 'active'),
(48, 'HN-000048', 'น.ส.', 'กัลยา', 'ดอกไม้', '3000200200022', '1996-12-14', 'female', 'B', '096-222-3344', '8 ซ.รามคำแหง 24 แขวงหัวหมาก เขตบางกะปิ กรุงเทพฯ 10240', 'นายกัลย์ ดอกไม้', '096-222-3345', NULL, 'active'),
(49, 'HN-000049', 'นาย', 'ธวัชชัย', 'มิตรสหาย', '3100100100011', '1982-02-18', 'male', 'O', '081-333-4466', '9 ถ.ประดิษฐ์มนูธรรม แขวงลาดพร้าว เขตลาดพร้าว กรุงเทพฯ 10230', 'นางธวัลย์ มิตรสหาย', '081-333-4467', NULL, 'active'),
(50, 'HN-000050', 'นาง', 'อุบลรัตน์', 'เฉลิมพล', '3100200200022', '1986-06-30', 'female', 'A', '082-444-5577', '10 ถ.ประเสริฐมนูกิจ แขวงจรเข้บัว เขตลาดพร้าว กรุงเทพฯ 10230', 'นายอุบล เฉลิมพล', '082-444-5578', NULL, 'active');

-- Wards (4 หอผู้ป่วย)
INSERT INTO `wards` (`id`, `name`, `name_th`, `floor`, `nurse_station`, `capacity`, `current_occupancy`) VALUES
(1, 'General Ward A', 'หอผู้ป่วยสามัญ A', '2', 'NS-2A', 10, 6),
(2, 'General Ward B', 'หอผู้ป่วยสามัญ B', '3', 'NS-3B', 8, 4),
(3, 'ICU', 'หอผู้ป่วยวิกฤต', '2', 'NS-ICU', 6, 3),
(4, 'VIP Ward', 'หอผู้ป่วยพิเศษ', '5', 'NS-VIP', 6, 2);

-- Beds (20 เตียง across 4 wards)
INSERT INTO `beds` (`id`, `ward_id`, `bed_number`, `type`, `status`, `patient_id`, `admitted_date`) VALUES
(1,  1, 'A-101', 'general', 'occupied', 1, '2026-05-06 08:00:00'),
(2,  1, 'A-102', 'general', 'occupied', 3, '2026-05-05 10:30:00'),
(3,  1, 'A-103', 'general', 'available', NULL, NULL),
(4,  1, 'A-104', 'general', 'occupied', 5, '2026-05-07 14:00:00'),
(5,  1, 'A-105', 'general', 'maintenance', NULL, NULL),
(6,  1, 'A-106', 'general', 'occupied', 7, '2026-05-04 09:15:00'),
(7,  1, 'A-107', 'general', 'available', NULL, NULL),
(8,  1, 'A-108', 'general', 'occupied', 9, '2026-05-08 07:00:00'),
(9,  1, 'A-109', 'general', 'occupied', 11, '2026-05-03 11:00:00'),
(10, 1, 'A-110', 'general', 'available', NULL, NULL),
(11, 2, 'B-201', 'general', 'occupied', 13, '2026-05-06 13:00:00'),
(12, 2, 'B-202', 'general', 'available', NULL, NULL),
(13, 2, 'B-203', 'general', 'occupied', 15, '2026-05-07 08:30:00'),
(14, 2, 'B-204', 'general', 'occupied', 17, '2026-05-05 16:00:00'),
(15, 2, 'B-205', 'general', 'available', NULL, NULL),
(16, 2, 'B-206', 'general', 'occupied', 19, '2026-05-08 06:00:00'),
(17, 3, 'ICU-01', 'icu', 'occupied', 21, '2026-05-07 22:00:00'),
(18, 3, 'ICU-02', 'icu', 'occupied', 23, '2026-05-06 03:00:00'),
(19, 3, 'ICU-03', 'icu', 'available', NULL, NULL),
(20, 4, 'VIP-01', 'vip', 'occupied', 25, '2026-05-05 10:00:00');

-- Medicines (30 รายการยา)
INSERT INTO `medicines` (`id`, `code`, `name`, `name_generic`, `category`, `unit`, `unit_price`, `stock_quantity`, `reorder_level`, `expiry_date`, `storage_condition`, `status`) VALUES
(1,  'MED-001', 'พาราเซตามอล 500 มก.', 'Paracetamol 500mg', 'ยาแก้ปวด', 'เม็ด', 2.00, 5000, 500, '2027-12-31', 'เก็บที่อุณหภูมิห้อง', 'active'),
(2,  'MED-002', 'ไอบูโพรเฟน 400 มก.', 'Ibuprofen 400mg', 'ยาแก้ปวด', 'เม็ด', 5.00, 3000, 300, '2027-06-30', 'เก็บที่อุณหภูมิห้อง', 'active'),
(3,  'MED-003', 'อะม็อกซีซิลลิน 500 มก.', 'Amoxicillin 500mg', 'ยาปฏิชีวนะ', 'แคปซูล', 8.00, 2000, 200, '2027-03-31', 'เก็บที่อุณหภูมิห้อง', 'active'),
(4,  'MED-004', 'เมทฟอร์มิน 500 มก.', 'Metformin 500mg', 'ยาเบาหวาน', 'เม็ด', 3.00, 4000, 400, '2027-09-30', 'เก็บที่อุณหภูมิห้อง', 'active'),
(5,  'MED-005', 'อะทอร์วาสแตติน 20 มก.', 'Atorvastatin 20mg', 'ยาลดไขมัน', 'เม็ด', 15.00, 1500, 150, '2027-08-31', 'เก็บที่อุณหภูมิห้อง', 'active'),
(6,  'MED-006', 'แอมโลดิปีน 5 มก.', 'Amlodipine 5mg', 'ยาความดัน', 'เม็ด', 10.00, 2500, 250, '2027-11-30', 'เก็บที่อุณหภูมิห้อง', 'active'),
(7,  'MED-007', 'โอเมพราโซล 20 มก.', 'Omeprazole 20mg', 'ยาลดกรด', 'แคปซูล', 12.00, 1800, 180, '2027-05-31', 'เก็บที่อุณหภูมิห้อง', 'active'),
(8,  'MED-008', 'ลอราทาดีน 10 มก.', 'Loratadine 10mg', 'ยาแก้แพ้', 'เม็ด', 6.00, 2200, 220, '2027-07-31', 'เก็บที่อุณหภูมิห้อง', 'active'),
(9,  'MED-009', 'ซิโปรฟลอกซาซิน 500 มก.', 'Ciprofloxacin 500mg', 'ยาปฏิชีวนะ', 'เม็ด', 20.00, 800, 100, '2027-04-30', 'เก็บที่อุณหภูมิห้อง', 'active'),
(10, 'MED-010', 'ไดคลอฟีแนค 50 มก.', 'Diclofenac 50mg', 'ยาแก้ปวด', 'เม็ด', 4.00, 3500, 350, '2027-10-31', 'เก็บที่อุณหภูมิห้อง', 'active'),
(11, 'MED-011', 'เซฟไตรอะโซน 1 กรัม', 'Ceftriaxone 1g', 'ยาปฏิชีวนะ', 'ขวด', 150.00, 200, 50, '2027-02-28', 'เก็บในตู้เย็น 2-8°C', 'active'),
(12, 'MED-012', 'อินซูลิน NPH', 'Insulin NPH', 'ยาเบาหวาน', 'ขวด', 350.00, 80, 20, '2027-01-31', 'เก็บในตู้เย็น 2-8°C', 'active'),
(13, 'MED-013', 'น้ำเกลือ NSS 1000 มล.', 'Normal Saline 0.9% 1000ml', 'สารน้ำ', 'ถุง', 45.00, 500, 100, '2027-12-31', 'เก็บที่อุณหภูมิห้อง', 'active'),
(14, 'MED-014', 'วาร์ฟาริน 3 มก.', 'Warfarin 3mg', 'ยาต้านเลือดแข็ง', 'เม็ด', 8.00, 600, 60, '2027-06-30', 'เก็บที่อุณหภูมิห้อง', 'active'),
(15, 'MED-015', 'ซัลบูทามอล MDI', 'Salbutamol MDI', 'ยาขยายหลอดลม', 'กระป๋อง', 120.00, 150, 30, '2027-09-30', 'เก็บที่อุณหภูมิห้อง', 'active'),
(16, 'MED-016', 'โคลซิซิน 0.6 มก.', 'Colchicine 0.6mg', 'ยาเกาต์', 'เม็ด', 5.00, 1000, 100, '2027-08-31', 'เก็บที่อุณหภูมิห้อง', 'active'),
(17, 'MED-017', 'กาบาเพนติน 300 มก.', 'Gabapentin 300mg', 'ยาระงับปวดเส้นประสาท', 'แคปซูล', 18.00, 700, 70, '2027-07-31', 'เก็บที่อุณหภูมิห้อง', 'active'),
(18, 'MED-018', 'ไฮโดรคลอโรไทอาไซด์ 25 มก.', 'Hydrochlorothiazide 25mg', 'ยาขับปัสสาวะ', 'เม็ด', 3.00, 2000, 200, '2027-11-30', 'เก็บที่อุณหภูมิห้อง', 'active'),
(19, 'MED-019', 'เมโทโพรลอล 50 มก.', 'Metoprolol 50mg', 'ยาหัวใจ', 'เม็ด', 7.00, 1200, 120, '2027-05-31', 'เก็บที่อุณหภูมิห้อง', 'active'),
(20, 'MED-020', 'แคลเซียมคาร์บอเนต 500 มก.', 'Calcium Carbonate 500mg', 'วิตามิน', 'เม็ด', 2.50, 4000, 400, '2027-12-31', 'เก็บที่อุณหภูมิห้อง', 'active'),
(21, 'MED-021', 'โดมเพอริโดน 10 มก.', 'Domperidone 10mg', 'ยาระบบทางเดินอาหาร', 'เม็ด', 3.00, 1500, 150, '2027-10-31', 'เก็บที่อุณหภูมิห้อง', 'active'),
(22, 'MED-022', 'มอร์ฟีน 10 มก.', 'Morphine 10mg', 'ยาแก้ปวดกลุ่มโอปิออยด์', 'หลอด', 80.00, 50, 15, '2027-06-30', 'เก็บในตู้ยาเสพติด', 'active'),
(23, 'MED-023', 'ไดอะซีแพม 5 มก.', 'Diazepam 5mg', 'ยาคลายกังวล', 'เม็ด', 5.00, 300, 50, '2027-08-31', 'เก็บในตู้ยาควบคุม', 'active'),
(24, 'MED-024', 'เพร็ดนิโซโลน 5 มก.', 'Prednisolone 5mg', 'ยาสเตียรอยด์', 'เม็ด', 3.00, 2500, 250, '2027-09-30', 'เก็บที่อุณหภูมิห้อง', 'active'),
(25, 'MED-025', 'ยาหยอดตา Timolol 0.5%', 'Timolol 0.5% Eye Drops', 'ยาตา', 'ขวด', 85.00, 100, 20, '2027-03-31', 'เก็บในตู้เย็น 2-8°C', 'active'),
(26, 'MED-026', 'ลิโดเคน 2%', 'Lidocaine 2%', 'ยาชาเฉพาะที่', 'หลอด', 25.00, 400, 50, '2027-07-31', 'เก็บที่อุณหภูมิห้อง', 'active'),
(27, 'MED-027', 'อีพิเนฟริน 1 มก.', 'Epinephrine 1mg', 'ยาฉุกเฉิน', 'หลอด', 45.00, 100, 25, '2027-04-30', 'เก็บที่อุณหภูมิห้อง', 'active'),
(28, 'MED-028', 'คลอเฟนิรามีน 4 มก.', 'Chlorpheniramine 4mg', 'ยาแก้แพ้', 'เม็ด', 1.50, 8, 500, '2027-12-31', 'เก็บที่อุณหภูมิห้อง', 'active'),
(29, 'MED-029', 'วิตามินบีรวม', 'Vitamin B Complex', 'วิตามิน', 'เม็ด', 2.00, 5, 300, '2027-11-30', 'เก็บที่อุณหภูมิห้อง', 'active'),
(30, 'MED-030', 'แอสไพริน 81 มก.', 'Aspirin 81mg', 'ยาหัวใจ', 'เม็ด', 3.00, 3, 200, '2027-10-31', 'เก็บที่อุณหภูมิห้อง', 'active');

-- Appointments (100 นัดหมาย - past 30 days using relative dates)
-- We use DATE_SUB(CURDATE(), INTERVAL N DAY) for dynamic dates
INSERT INTO `appointments` (`patient_id`, `doctor_id`, `department_id`, `appointment_date`, `appointment_time`, `type`, `chief_complaint`, `status`, `notes`) VALUES
(1,  2, 1, CURDATE(), '09:00:00', 'OPD', 'ปวดศีรษะเรื้อรัง', 'scheduled', NULL),
(2,  3, 1, CURDATE(), '09:30:00', 'OPD', 'ตรวจเบาหวานประจำ', 'confirmed', NULL),
(3,  4, 2, CURDATE(), '10:00:00', 'OPD', 'ปวดหลังส่วนล่าง', 'arrived', NULL),
(4,  6, 3, CURDATE(), '10:30:00', 'OPD', 'ไข้สูงในเด็ก', 'in_progress', NULL),
(5,  8, 4, CURDATE(), '11:00:00', 'OPD', 'ตรวจครรภ์ประจำ', 'completed', NULL),
(6,  10, 5, CURDATE(), '08:00:00', 'Emergency', 'หายใจลำบาก', 'completed', 'ส่งต่อ ICU'),
(7,  2, 1, CURDATE(), '11:30:00', 'OPD', 'ความดันโลหิตสูง', 'scheduled', NULL),
(8,  3, 1, CURDATE(), '13:00:00', 'OPD', 'ปวดข้อเรื้อรัง', 'scheduled', NULL),
(9,  4, 2, CURDATE(), '13:30:00', 'OPD', 'นัดตรวจแผลหลังผ่าตัด', 'confirmed', NULL),
(10, 5, 2, CURDATE(), '14:00:00', 'OPD', 'ปรึกษาก่อนผ่าตัด', 'scheduled', NULL),
(11, 6, 3, CURDATE(), '14:30:00', 'OPD', 'ตรวจพัฒนาการเด็ก', 'scheduled', NULL),
(12, 7, 3, CURDATE(), '15:00:00', 'OPD', 'วัคซีนเด็ก', 'scheduled', NULL),
(13, 8, 4, CURDATE(), '09:00:00', 'OPD', 'ตรวจมะเร็งปากมดลูก', 'completed', NULL),
(14, 9, 4, CURDATE(), '10:00:00', 'OPD', 'ปรึกษาวางแผนครอบครัว', 'completed', NULL),
(15, 10, 5, CURDATE(), '15:30:00', 'Emergency', 'อุบัติเหตุรถยนต์', 'in_progress', NULL),
(16, 2, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '09:00:00', 'OPD', 'ตรวจสุขภาพประจำปี', 'completed', NULL),
(17, 3, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '09:30:00', 'OPD', 'ปวดท้อง', 'completed', NULL),
(18, 4, 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '10:00:00', 'OPD', 'ตรวจหลังผ่าตัดไส้ติ่ง', 'completed', NULL),
(19, 6, 3, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '10:30:00', 'OPD', 'เด็กท้องเสีย', 'completed', NULL),
(20, 8, 4, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '11:00:00', 'OPD', 'ตรวจครรภ์', 'completed', NULL),
(21, 10, 5, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '08:30:00', 'Emergency', 'แน่นหน้าอก', 'completed', NULL),
(22, 2, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '13:00:00', 'OPD', 'ไอเรื้อรัง', 'completed', NULL),
(23, 5, 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '13:30:00', 'OPD', 'ปรึกษาผ่าตัดเข่า', 'completed', NULL),
(24, 7, 3, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '14:00:00', 'OPD', 'ผื่นแพ้ในเด็ก', 'completed', NULL),
(25, 9, 4, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '14:30:00', 'OPD', 'ปวดท้องน้อย', 'no_show', NULL),
(26, 2, 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '09:00:00', 'OPD', 'ตรวจเลือดประจำ', 'completed', NULL),
(27, 3, 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '10:00:00', 'OPD', 'แน่นหน้าอก', 'completed', NULL),
(28, 4, 2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '11:00:00', 'OPD', 'ผ่าตัดนิ้วล็อค', 'completed', NULL),
(29, 6, 3, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '09:30:00', 'OPD', 'ตรวจหูคอจมูก', 'completed', NULL),
(30, 10, 5, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '07:00:00', 'Emergency', 'ชัก', 'completed', NULL),
(31, 2, 1, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '09:00:00', 'OPD', 'ปวดหัวไมเกรน', 'completed', NULL),
(32, 3, 1, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '10:00:00', 'OPD', 'เวียนศีรษะ', 'completed', NULL),
(33, 5, 2, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '11:00:00', 'OPD', 'ตรวจแผลเบาหวาน', 'completed', NULL),
(34, 7, 3, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '13:00:00', 'OPD', 'ตรวจพัฒนาการ 1 ขวบ', 'completed', NULL),
(35, 8, 4, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '14:00:00', 'OPD', 'ตรวจอัลตราซาวด์ครรภ์', 'completed', NULL),
(36, 2, 1, DATE_SUB(CURDATE(), INTERVAL 4 DAY), '09:00:00', 'OPD', 'ตรวจไทรอยด์', 'completed', NULL),
(37, 4, 2, DATE_SUB(CURDATE(), INTERVAL 4 DAY), '10:00:00', 'OPD', 'ปรึกษาผ่าตัดไส้เลื่อน', 'completed', NULL),
(38, 6, 3, DATE_SUB(CURDATE(), INTERVAL 4 DAY), '11:00:00', 'OPD', 'วัคซีนป้องกันไข้หวัดใหญ่', 'completed', NULL),
(39, 9, 4, DATE_SUB(CURDATE(), INTERVAL 4 DAY), '13:00:00', 'OPD', 'ตรวจภายใน', 'completed', NULL),
(40, 11, 5, DATE_SUB(CURDATE(), INTERVAL 4 DAY), '06:00:00', 'Emergency', 'ไข้สูง หอบ', 'completed', NULL),
(41, 2, 1, DATE_SUB(CURDATE(), INTERVAL 5 DAY), '09:00:00', 'OPD', 'ตรวจเบาหวาน', 'completed', NULL),
(42, 3, 1, DATE_SUB(CURDATE(), INTERVAL 5 DAY), '10:00:00', 'OPD', 'ตรวจความดัน', 'completed', NULL),
(43, 4, 2, DATE_SUB(CURDATE(), INTERVAL 5 DAY), '11:00:00', 'OPD', 'ถอดเฝือก', 'completed', NULL),
(44, 7, 3, DATE_SUB(CURDATE(), INTERVAL 5 DAY), '13:00:00', 'OPD', 'ไอหอบในเด็ก', 'completed', NULL),
(45, 8, 4, DATE_SUB(CURDATE(), INTERVAL 5 DAY), '14:00:00', 'OPD', 'ตรวจครรภ์ 3 เดือน', 'cancelled', 'ผู้ป่วยโทรยกเลิก'),
(46, 2, 1, DATE_SUB(CURDATE(), INTERVAL 6 DAY), '09:00:00', 'OPD', 'ตรวจโรคหัวใจ', 'completed', NULL),
(47, 5, 2, DATE_SUB(CURDATE(), INTERVAL 6 DAY), '10:00:00', 'OPD', 'ผ่าตัดไฝ', 'completed', NULL),
(48, 6, 3, DATE_SUB(CURDATE(), INTERVAL 6 DAY), '11:00:00', 'OPD', 'ตรวจสายตาเด็ก', 'completed', NULL),
(49, 9, 4, DATE_SUB(CURDATE(), INTERVAL 6 DAY), '13:00:00', 'OPD', 'ตรวจมะเร็งเต้านม', 'completed', NULL),
(50, 10, 5, DATE_SUB(CURDATE(), INTERVAL 6 DAY), '05:00:00', 'Emergency', 'กินยาเกินขนาด', 'completed', NULL),
(1,  2, 1, DATE_SUB(CURDATE(), INTERVAL 7 DAY), '09:00:00', 'OPD', 'ติดตามผลเลือด', 'completed', NULL),
(2,  3, 1, DATE_SUB(CURDATE(), INTERVAL 7 DAY), '10:00:00', 'OPD', 'ปรับยาเบาหวาน', 'completed', NULL),
(3,  4, 2, DATE_SUB(CURDATE(), INTERVAL 7 DAY), '11:00:00', 'OPD', 'ตรวจแผลหลังผ่าตัด', 'completed', NULL),
(4,  6, 3, DATE_SUB(CURDATE(), INTERVAL 8 DAY), '09:00:00', 'OPD', 'ตรวจสุขภาพเด็ก', 'completed', NULL),
(5,  8, 4, DATE_SUB(CURDATE(), INTERVAL 8 DAY), '10:00:00', 'OPD', 'ตรวจครรภ์ 6 เดือน', 'completed', NULL),
(6,  10, 5, DATE_SUB(CURDATE(), INTERVAL 8 DAY), '03:00:00', 'Emergency', 'หายใจลำบากเฉียบพลัน', 'completed', NULL),
(7,  2, 1, DATE_SUB(CURDATE(), INTERVAL 9 DAY), '09:00:00', 'OPD', 'ปวดข้อไหล่', 'completed', NULL),
(8,  3, 1, DATE_SUB(CURDATE(), INTERVAL 9 DAY), '10:00:00', 'OPD', 'ตรวจไต', 'completed', NULL),
(9,  5, 2, DATE_SUB(CURDATE(), INTERVAL 9 DAY), '11:00:00', 'OPD', 'ถอดไหม', 'completed', NULL),
(10, 7, 3, DATE_SUB(CURDATE(), INTERVAL 10 DAY), '09:00:00', 'OPD', 'ตรวจสุขภาพเด็ก', 'completed', NULL),
(11, 8, 4, DATE_SUB(CURDATE(), INTERVAL 10 DAY), '10:00:00', 'OPD', 'ปวดประจำเดือนรุนแรง', 'completed', NULL),
(12, 11, 5, DATE_SUB(CURDATE(), INTERVAL 10 DAY), '22:00:00', 'Emergency', 'หกล้ม ปวดสะโพก', 'completed', NULL),
(13, 2, 1, DATE_SUB(CURDATE(), INTERVAL 11 DAY), '09:00:00', 'OPD', 'ตรวจตับ', 'completed', NULL),
(14, 4, 2, DATE_SUB(CURDATE(), INTERVAL 11 DAY), '10:00:00', 'OPD', 'ผ่าตัดไส้เลื่อน', 'completed', NULL),
(15, 6, 3, DATE_SUB(CURDATE(), INTERVAL 12 DAY), '09:00:00', 'OPD', 'ฉีดวัคซีน', 'completed', NULL),
(16, 9, 4, DATE_SUB(CURDATE(), INTERVAL 12 DAY), '10:00:00', 'OPD', 'ตรวจภายใน', 'completed', NULL),
(17, 10, 5, DATE_SUB(CURDATE(), INTERVAL 12 DAY), '01:00:00', 'Emergency', 'เจ็บหน้าอก', 'completed', NULL),
(18, 2, 1, DATE_SUB(CURDATE(), INTERVAL 13 DAY), '09:00:00', 'OPD', 'ตรวจเลือด', 'completed', NULL),
(19, 3, 1, DATE_SUB(CURDATE(), INTERVAL 13 DAY), '10:00:00', 'OPD', 'ไข้หวัด', 'completed', NULL),
(20, 5, 2, DATE_SUB(CURDATE(), INTERVAL 14 DAY), '09:00:00', 'OPD', 'ตรวจกระดูก', 'completed', NULL),
(21, 7, 3, DATE_SUB(CURDATE(), INTERVAL 14 DAY), '10:00:00', 'OPD', 'เด็กอาเจียน', 'completed', NULL),
(22, 8, 4, DATE_SUB(CURDATE(), INTERVAL 15 DAY), '09:00:00', 'OPD', 'ตรวจครรภ์', 'completed', NULL),
(23, 10, 5, DATE_SUB(CURDATE(), INTERVAL 15 DAY), '04:00:00', 'Emergency', 'แพ้ยารุนแรง', 'completed', NULL),
(24, 2, 1, DATE_SUB(CURDATE(), INTERVAL 16 DAY), '09:00:00', 'OPD', 'ปวดหลัง', 'completed', NULL),
(25, 4, 2, DATE_SUB(CURDATE(), INTERVAL 16 DAY), '10:00:00', 'OPD', 'นัดผ่าตัด', 'completed', NULL),
(26, 6, 3, DATE_SUB(CURDATE(), INTERVAL 17 DAY), '09:00:00', 'OPD', 'ตรวจสุขภาพ', 'completed', NULL),
(27, 9, 4, DATE_SUB(CURDATE(), INTERVAL 17 DAY), '10:00:00', 'OPD', 'ตรวจเลือด', 'completed', NULL),
(28, 11, 5, DATE_SUB(CURDATE(), INTERVAL 18 DAY), '07:00:00', 'Emergency', 'อุบัติเหตุ', 'completed', NULL),
(29, 2, 1, DATE_SUB(CURDATE(), INTERVAL 18 DAY), '09:00:00', 'OPD', 'ปวดท้อง', 'completed', NULL),
(30, 3, 1, DATE_SUB(CURDATE(), INTERVAL 19 DAY), '09:00:00', 'OPD', 'ตรวจสุขภาพ', 'completed', NULL),
(31, 5, 2, DATE_SUB(CURDATE(), INTERVAL 19 DAY), '10:00:00', 'OPD', 'ตรวจแผล', 'completed', NULL),
(32, 7, 3, DATE_SUB(CURDATE(), INTERVAL 20 DAY), '09:00:00', 'OPD', 'เด็กมีไข้', 'completed', NULL),
(33, 8, 4, DATE_SUB(CURDATE(), INTERVAL 20 DAY), '10:00:00', 'OPD', 'ตรวจครรภ์', 'completed', NULL),
(34, 10, 5, DATE_SUB(CURDATE(), INTERVAL 21 DAY), '02:00:00', 'Emergency', 'หมดสติ', 'completed', NULL),
(35, 2, 1, DATE_SUB(CURDATE(), INTERVAL 21 DAY), '09:00:00', 'OPD', 'ไอเรื้อรัง', 'completed', NULL),
(36, 4, 2, DATE_SUB(CURDATE(), INTERVAL 22 DAY), '09:00:00', 'OPD', 'ตรวจเอ็กซเรย์', 'completed', NULL),
(37, 6, 3, DATE_SUB(CURDATE(), INTERVAL 22 DAY), '10:00:00', 'OPD', 'ฉีดวัคซีน', 'completed', NULL),
(38, 9, 4, DATE_SUB(CURDATE(), INTERVAL 23 DAY), '09:00:00', 'OPD', 'ตรวจภายใน', 'completed', NULL),
(39, 11, 5, DATE_SUB(CURDATE(), INTERVAL 23 DAY), '23:00:00', 'Emergency', 'ไข้สูง', 'completed', NULL),
(40, 2, 1, DATE_SUB(CURDATE(), INTERVAL 24 DAY), '09:00:00', 'OPD', 'ปวดข้อ', 'completed', NULL),
(41, 3, 1, DATE_SUB(CURDATE(), INTERVAL 24 DAY), '10:00:00', 'OPD', 'ตรวจเบาหวาน', 'completed', NULL),
(42, 5, 2, DATE_SUB(CURDATE(), INTERVAL 25 DAY), '09:00:00', 'OPD', 'ปรึกษาผ่าตัด', 'completed', NULL),
(43, 7, 3, DATE_SUB(CURDATE(), INTERVAL 25 DAY), '10:00:00', 'OPD', 'ตรวจสุขภาพเด็ก', 'completed', NULL),
(44, 8, 4, DATE_SUB(CURDATE(), INTERVAL 26 DAY), '09:00:00', 'OPD', 'ตรวจครรภ์', 'completed', NULL),
(45, 10, 5, DATE_SUB(CURDATE(), INTERVAL 26 DAY), '06:00:00', 'Emergency', 'เจ็บท้องรุนแรง', 'completed', NULL),
(46, 2, 1, DATE_SUB(CURDATE(), INTERVAL 27 DAY), '09:00:00', 'OPD', 'ตรวจสุขภาพ', 'completed', NULL),
(47, 4, 2, DATE_SUB(CURDATE(), INTERVAL 27 DAY), '10:00:00', 'OPD', 'ตรวจแผล', 'completed', NULL),
(48, 6, 3, DATE_SUB(CURDATE(), INTERVAL 28 DAY), '09:00:00', 'OPD', 'ตรวจสุขภาพเด็ก', 'completed', NULL),
(49, 9, 4, DATE_SUB(CURDATE(), INTERVAL 28 DAY), '10:00:00', 'OPD', 'ตรวจเลือด', 'completed', NULL),
(50, 11, 5, DATE_SUB(CURDATE(), INTERVAL 29 DAY), '08:00:00', 'Emergency', 'อุบัติเหตุ', 'completed', NULL);

-- Prescriptions (sample prescriptions)
INSERT INTO `prescriptions` (`id`, `record_id`, `patient_id`, `doctor_id`, `prescribed_date`, `status`, `total_cost`, `notes`) VALUES
(1, NULL, 1, 2, CURDATE(), 'pending', 150.00, NULL),
(2, NULL, 2, 3, CURDATE(), 'pending', 280.00, NULL),
(3, NULL, 3, 4, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'dispensed', 520.00, NULL),
(4, NULL, 5, 8, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'dispensed', 95.00, NULL),
(5, NULL, 7, 2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'dispensed', 340.00, NULL),
(6, NULL, 10, 3, CURDATE(), 'pending', 210.00, NULL),
(7, NULL, 15, 4, CURDATE(), 'pending', 175.00, NULL),
(8, NULL, 20, 6, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'dispensed', 430.00, NULL);

-- Prescription Items
INSERT INTO `prescription_items` (`prescription_id`, `medicine_id`, `quantity`, `dosage`, `frequency`, `duration_days`, `unit_price`) VALUES
(1, 1, 20, '500 มก.', 'วันละ 3 ครั้ง หลังอาหาร', 7, 2.00),
(1, 7, 14, '20 มก.', 'วันละ 1 ครั้ง ก่อนอาหาร', 14, 12.00),
(2, 4, 60, '500 มก.', 'วันละ 2 ครั้ง หลังอาหาร', 30, 3.00),
(2, 5, 30, '20 มก.', 'วันละ 1 ครั้ง ก่อนนอน', 30, 15.00),
(3, 3, 21, '500 มก.', 'วันละ 3 ครั้ง หลังอาหาร', 7, 8.00),
(3, 1, 14, '500 มก.', 'วันละ 2 ครั้ง เมื่อปวด', 7, 2.00),
(3, 7, 14, '20 มก.', 'วันละ 1 ครั้ง ก่อนอาหารเช้า', 14, 12.00),
(4, 1, 10, '500 มก.', 'วันละ 2 ครั้ง เมื่อปวด', 5, 2.00),
(4, 20, 30, '500 มก.', 'วันละ 1 ครั้ง หลังอาหาร', 30, 2.50),
(5, 6, 30, '5 มก.', 'วันละ 1 ครั้ง เช้า', 30, 10.00),
(5, 18, 30, '25 มก.', 'วันละ 1 ครั้ง เช้า', 30, 3.00),
(6, 8, 10, '10 มก.', 'วันละ 1 ครั้ง ก่อนนอน', 10, 6.00),
(6, 24, 21, '5 มก.', 'วันละ 3 ครั้ง หลังอาหาร', 7, 3.00),
(7, 2, 21, '400 มก.', 'วันละ 3 ครั้ง หลังอาหาร', 7, 5.00),
(7, 21, 20, '10 มก.', 'วันละ 2 ครั้ง ก่อนอาหาร', 10, 3.00),
(8, 9, 14, '500 มก.', 'วันละ 2 ครั้ง หลังอาหาร', 7, 20.00),
(8, 7, 14, '20 มก.', 'วันละ 1 ครั้ง ก่อนอาหารเช้า', 14, 12.00);

-- Billing
INSERT INTO `billing` (`patient_id`, `appointment_id`, `invoice_number`, `issue_date`, `due_date`, `total_amount`, `paid_amount`, `payment_status`, `payment_method`) VALUES
(1,  1,  'INV-202605-001', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 1500.00, 0.00, 'unpaid', NULL),
(2,  2,  'INV-202605-002', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 2800.00, 0.00, 'unpaid', NULL),
(5,  5,  'INV-202605-003', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 950.00, 950.00, 'paid', 'เงินสด'),
(16, 16, 'INV-202605-004', DATE_SUB(CURDATE(), INTERVAL 1 DAY), DATE_ADD(CURDATE(), INTERVAL 29 DAY), 1200.00, 1200.00, 'paid', 'บัตรเครดิต'),
(17, 17, 'INV-202605-005', DATE_SUB(CURDATE(), INTERVAL 1 DAY), DATE_ADD(CURDATE(), INTERVAL 29 DAY), 800.00, 400.00, 'partial', 'เงินสด'),
(26, 26, 'INV-202605-006', DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_ADD(CURDATE(), INTERVAL 28 DAY), 3500.00, 3500.00, 'paid', 'โอนเงิน'),
(31, 31, 'INV-202605-007', DATE_SUB(CURDATE(), INTERVAL 3 DAY), DATE_ADD(CURDATE(), INTERVAL 27 DAY), 2200.00, 0.00, 'overdue', NULL),
(36, 36, 'INV-202605-008', DATE_SUB(CURDATE(), INTERVAL 4 DAY), DATE_ADD(CURDATE(), INTERVAL 26 DAY), 1800.00, 1800.00, 'paid', 'ประกันสังคม'),
(41, 41, 'INV-202605-009', DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 25 DAY), 900.00, 900.00, 'paid', 'เงินสด'),
(46, 46, 'INV-202605-010', DATE_SUB(CURDATE(), INTERVAL 6 DAY), DATE_ADD(CURDATE(), INTERVAL 24 DAY), 4500.00, 4500.00, 'paid', 'ประกันเอกชน');

SET FOREIGN_KEY_CHECKS = 1;

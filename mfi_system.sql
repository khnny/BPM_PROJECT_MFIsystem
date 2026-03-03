-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 03, 2026 at 01:55 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `mfi_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `username` varchar(50) DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `entity_type` varchar(50) DEFAULT NULL,
  `entity_id` int(11) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `clients`
--

CREATE TABLE `clients` (
  `id` int(11) NOT NULL,
  `client_code` varchar(20) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) NOT NULL,
  `address` text DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` enum('male','female','other') DEFAULT NULL,
  `occupation` varchar(100) DEFAULT NULL,
  `employer` varchar(100) DEFAULT NULL,
  `monthly_income` decimal(15,2) DEFAULT NULL,
  `id_type` enum('passport','drivers_license','national_id','voters_id') DEFAULT NULL,
  `id_number` varchar(50) DEFAULT NULL,
  `status` enum('active','inactive','blocked') DEFAULT 'active',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `password` varchar(255) DEFAULT NULL,
  `group_id` int(11) DEFAULT NULL,
  `emergency_contact_name` varchar(100) DEFAULT NULL,
  `emergency_contact_phone` varchar(20) DEFAULT NULL,
  `dependents_count` int(11) DEFAULT 0,
  `photo_path` varchar(500) DEFAULT NULL,
  `must_change_password` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `clients`
--

INSERT INTO `clients` (`id`, `client_code`, `first_name`, `last_name`, `email`, `phone`, `address`, `date_of_birth`, `gender`, `occupation`, `employer`, `monthly_income`, `id_type`, `id_number`, `status`, `created_by`, `created_at`, `password`, `group_id`, `emergency_contact_name`, `emergency_contact_phone`, `dependents_count`, `photo_path`, `must_change_password`) VALUES
(3, 'CLI-003', 'Maria', 'Santos', 'maria@example.com', '09181234567', '', NULL, NULL, 'Farmer', NULL, NULL, NULL, NULL, 'active', 1, '2026-02-21 13:07:30', '$2y$10$z/gC3LIJU09sKusz48ZQEudSb6LbW9rvMwQZvUeOkqgfwOvKRvNla', 3, NULL, NULL, 0, NULL, 0),
(4, 'CLI-004', 'Pedro', 'Reyes', 'pedro@example.com', '09191234567', '', NULL, NULL, 'Driver', NULL, NULL, NULL, NULL, 'active', 1, '2026-02-21 13:07:30', '$2y$10$z/gC3LIJU09sKusz48ZQEudSb6LbW9rvMwQZvUeOkqgfwOvKRvNla', 1, NULL, NULL, 0, NULL, 0),
(5, 'CLI-005', 'Ana', 'Garcia', 'ana@example.com', '09201234567', '', NULL, NULL, 'Teacher', NULL, NULL, NULL, NULL, 'active', 1, '2026-02-21 13:07:30', '$2y$10$z/gC3LIJU09sKusz48ZQEudSb6LbW9rvMwQZvUeOkqgfwOvKRvNla', 1, NULL, NULL, 0, NULL, 0),
(7, 'CLI-007', 'ashley', 'sanchez', 'admin@mfi.com', '02131200994124', 'asdqwedqdasdasd', NULL, NULL, 'employee', 'jollibee', 20000.00, NULL, NULL, 'active', 1, '2026-02-21 14:07:20', '$2y$10$14j/YqDpxogarFCGQBXkSuc2kprbhE7dKY21Gm/zFoEt3jWAFRmf6', NULL, NULL, NULL, 0, NULL, 0),
(10, 'CLI-008', 'Khen', 'Ausan', 'khenausan3@gmail.com', '09271645804', 'wdqdasdasd', NULL, NULL, 'Employee', 'bank staff', 30000.00, NULL, NULL, 'active', 1, '2026-02-21 14:35:05', '$2y$10$j6zALDbGeXpnoFKciU1qQOeZDB6V3ROKAViRR4Q.n1Rm2Dm/Qz/Lm', NULL, 'amelia ausan', '09304035848', 1, NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `client_documents`
--

CREATE TABLE `client_documents` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `document_type` enum('id','proof_of_address','photo','other') DEFAULT 'other',
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `expiry_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `collateral`
--

CREATE TABLE `collateral` (
  `id` int(11) NOT NULL,
  `loan_id` int(11) NOT NULL,
  `description` varchar(255) NOT NULL,
  `collateral_type` varchar(50) DEFAULT NULL,
  `estimated_value` decimal(15,2) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `collateral`
--

INSERT INTO `collateral` (`id`, `loan_id`, `description`, `collateral_type`, `estimated_value`, `notes`, `created_at`) VALUES
(1, 50, 'pang siomai rice', 'food', 50000.00, NULL, '2026-02-21 14:11:47');

-- --------------------------------------------------------

--
-- Table structure for table `groups`
--

CREATE TABLE `groups` (
  `id` int(11) NOT NULL,
  `group_code` varchar(20) NOT NULL,
  `group_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `groups`
--

INSERT INTO `groups` (`id`, `group_code`, `group_name`, `description`, `status`, `created_at`) VALUES
(1, 'GRP-001', 'Barangay 1 Circle', 'Solidarity group for Barangay 1', 'active', '2026-02-21 13:07:30'),
(2, 'GRP-002', 'Market Vendors Group', 'Joint liability group for market vendors', 'active', '2026-02-21 13:07:30'),
(3, 'GRP-003', 'Farmers Cooperative', 'Agricultural lending circle', 'active', '2026-02-21 13:07:30');

-- --------------------------------------------------------

--
-- Table structure for table `loans`
--

CREATE TABLE `loans` (
  `id` int(11) NOT NULL,
  `loan_number` varchar(20) NOT NULL,
  `client_id` int(11) NOT NULL,
  `principal_amount` decimal(15,2) NOT NULL,
  `interest_rate` decimal(5,2) NOT NULL,
  `term_months` int(11) NOT NULL,
  `total_amount` decimal(15,2) NOT NULL,
  `monthly_payment` decimal(15,2) NOT NULL,
  `purpose` text DEFAULT NULL,
  `status` enum('draft','under_review','pending','approved','rejected','disbursed','completed','defaulted') DEFAULT 'pending',
  `application_date` date NOT NULL,
  `approval_date` date DEFAULT NULL,
  `disbursement_date` date DEFAULT NULL,
  `maturity_date` date DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `product_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `loans`
--

INSERT INTO `loans` (`id`, `loan_number`, `client_id`, `principal_amount`, `interest_rate`, `term_months`, `total_amount`, `monthly_payment`, `purpose`, `status`, `application_date`, `approval_date`, `disbursement_date`, `maturity_date`, `approved_by`, `notes`, `created_at`, `product_id`) VALUES
(50, 'LN-20260221-0223', 7, 100000.00, 12.00, 24, 124000.00, 5166.67, '', 'disbursed', '2026-02-21', '2026-02-21', '2026-02-21', '2028-02-21', 1, NULL, '2026-02-21 14:10:39', 4);

-- --------------------------------------------------------

--
-- Table structure for table `loan_products`
--

CREATE TABLE `loan_products` (
  `id` int(11) NOT NULL,
  `product_code` varchar(20) NOT NULL,
  `product_name` varchar(100) NOT NULL,
  `product_type` enum('individual','group','emergency','sme','other') DEFAULT 'individual',
  `interest_rate` decimal(5,2) NOT NULL,
  `min_amount` decimal(15,2) NOT NULL DEFAULT 1000.00,
  `max_amount` decimal(15,2) NOT NULL DEFAULT 1000000.00,
  `default_term_months` int(11) NOT NULL DEFAULT 12,
  `schedule_type` enum('weekly','monthly') DEFAULT 'monthly',
  `processing_fee` decimal(15,2) DEFAULT 0.00,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `loan_products`
--

INSERT INTO `loan_products` (`id`, `product_code`, `product_name`, `product_type`, `interest_rate`, `min_amount`, `max_amount`, `default_term_months`, `schedule_type`, `processing_fee`, `status`, `created_at`) VALUES
(1, 'IND-001', 'Individual Loan', 'individual', 10.00, 1000.00, 500000.00, 12, 'monthly', 0.00, 'active', '2026-02-21 13:02:07'),
(2, 'GRP-001', 'Group Loan', 'group', 8.00, 5000.00, 200000.00, 12, 'monthly', 0.00, 'active', '2026-02-21 13:02:07'),
(3, 'EMG-001', 'Emergency Loan', 'emergency', 15.00, 1000.00, 50000.00, 6, 'monthly', 0.00, 'active', '2026-02-21 13:02:07'),
(4, 'SME-001', 'SME Loan', 'sme', 12.00, 50000.00, 1000000.00, 24, 'monthly', 0.00, 'active', '2026-02-21 13:02:07');

-- --------------------------------------------------------

--
-- Table structure for table `loan_schedules`
--

CREATE TABLE `loan_schedules` (
  `id` int(11) NOT NULL,
  `loan_id` int(11) NOT NULL,
  `installment_number` int(11) NOT NULL,
  `due_date` date NOT NULL,
  `principal_due` decimal(15,2) NOT NULL,
  `interest_due` decimal(15,2) NOT NULL,
  `total_due` decimal(15,2) NOT NULL,
  `balance` decimal(15,2) NOT NULL,
  `status` enum('pending','paid','partial','overdue') DEFAULT 'pending',
  `paid_amount` decimal(15,2) DEFAULT 0.00,
  `paid_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `loan_schedules`
--

INSERT INTO `loan_schedules` (`id`, `loan_id`, `installment_number`, `due_date`, `principal_due`, `interest_due`, `total_due`, `balance`, `status`, `paid_amount`, `paid_date`) VALUES
(7, 50, 1, '2026-03-21', 4166.67, 1000.00, 5166.67, 118833.33, 'pending', 0.00, NULL),
(8, 50, 2, '2026-04-21', 4166.67, 1000.00, 5166.67, 113666.67, 'pending', 0.00, NULL),
(9, 50, 3, '2026-05-21', 4166.67, 1000.00, 5166.67, 108500.00, 'pending', 0.00, NULL),
(10, 50, 4, '2026-06-21', 4166.67, 1000.00, 5166.67, 103333.33, 'pending', 0.00, NULL),
(11, 50, 5, '2026-07-21', 4166.67, 1000.00, 5166.67, 98166.67, 'pending', 0.00, NULL),
(12, 50, 6, '2026-08-21', 4166.67, 1000.00, 5166.67, 93000.00, 'pending', 0.00, NULL),
(13, 50, 7, '2026-09-21', 4166.67, 1000.00, 5166.67, 87833.33, 'pending', 0.00, NULL),
(14, 50, 8, '2026-10-21', 4166.67, 1000.00, 5166.67, 82666.67, 'pending', 0.00, NULL),
(15, 50, 9, '2026-11-21', 4166.67, 1000.00, 5166.67, 77500.00, 'pending', 0.00, NULL),
(16, 50, 10, '2026-12-21', 4166.67, 1000.00, 5166.67, 72333.33, 'pending', 0.00, NULL),
(17, 50, 11, '2027-01-21', 4166.67, 1000.00, 5166.67, 67166.67, 'pending', 0.00, NULL),
(18, 50, 12, '2027-02-21', 4166.67, 1000.00, 5166.67, 62000.00, 'pending', 0.00, NULL),
(19, 50, 13, '2027-03-21', 4166.67, 1000.00, 5166.67, 56833.33, 'pending', 0.00, NULL),
(20, 50, 14, '2027-04-21', 4166.67, 1000.00, 5166.67, 51666.67, 'pending', 0.00, NULL),
(21, 50, 15, '2027-05-21', 4166.67, 1000.00, 5166.67, 46500.00, 'pending', 0.00, NULL),
(22, 50, 16, '2027-06-21', 4166.67, 1000.00, 5166.67, 41333.33, 'pending', 0.00, NULL),
(23, 50, 17, '2027-07-21', 4166.67, 1000.00, 5166.67, 36166.67, 'pending', 0.00, NULL),
(24, 50, 18, '2027-08-21', 4166.67, 1000.00, 5166.67, 31000.00, 'pending', 0.00, NULL),
(25, 50, 19, '2027-09-21', 4166.67, 1000.00, 5166.67, 25833.33, 'pending', 0.00, NULL),
(26, 50, 20, '2027-10-21', 4166.67, 1000.00, 5166.67, 20666.67, 'pending', 0.00, NULL),
(27, 50, 21, '2027-11-21', 4166.67, 1000.00, 5166.67, 15500.00, 'pending', 0.00, NULL),
(28, 50, 22, '2027-12-21', 4166.67, 1000.00, 5166.67, 10333.33, 'pending', 0.00, NULL),
(29, 50, 23, '2028-01-21', 4166.67, 1000.00, 5166.67, 5166.67, 'pending', 0.00, NULL),
(30, 50, 24, '2028-02-21', 4166.67, 1000.00, 5166.67, 0.00, 'pending', 0.00, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `payment_number` varchar(20) NOT NULL,
  `receipt_number` varchar(20) DEFAULT NULL,
  `loan_id` int(11) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `principal_portion` decimal(15,2) DEFAULT 0.00,
  `interest_portion` decimal(15,2) DEFAULT 0.00,
  `penalty_amount` decimal(15,2) DEFAULT 0.00,
  `payment_date` date NOT NULL,
  `payment_method` enum('cash','check','bank_transfer','mobile_money') DEFAULT 'cash',
  `reference_number` varchar(50) DEFAULT NULL,
  `status` enum('pending','completed','failed') DEFAULT 'completed',
  `received_by` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('admin','manager','clerk') DEFAULT 'clerk',
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `full_name`, `email`, `phone`, `role`, `status`, `created_at`) VALUES
(1, 'admin', '$2y$10$zWuffDSHovszshJd3DxHu.XtfrL1vNBJIigh2lVSOTGhk3HuwkD7a', 'Administrator', 'admin@mfi.com', NULL, 'admin', 'active', '2026-02-21 03:36:41'),
(7, 'admin2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator 2', 'admin2@mfi.com', NULL, 'admin', 'active', '2026-02-21 08:30:40'),
(8, 'manager', '$2y$10$JpipedSxVt1ggM2w2uZZb.Zs6lKuSAVXG73JGyUiAqPV/07OBs4t6', 'jujaja', 'juan@gmail.com', NULL, 'manager', 'active', '2026-02-21 16:45:18'),
(10, 'officer', '$2y$10$Y4Fc3wZtBqrRnLllKm5p5OfocEtf3ZegCmv9Cx4JVzjwvDbHxonqy', 'khen andrie ausan', 'khenausan3@gmail.com', NULL, '', 'active', '2026-02-21 17:26:10');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `clients`
--
ALTER TABLE `clients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `client_code` (`client_code`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `fk_client_group` (`group_id`);

--
-- Indexes for table `client_documents`
--
ALTER TABLE `client_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `uploaded_by` (`uploaded_by`);

--
-- Indexes for table `collateral`
--
ALTER TABLE `collateral`
  ADD PRIMARY KEY (`id`),
  ADD KEY `loan_id` (`loan_id`);

--
-- Indexes for table `groups`
--
ALTER TABLE `groups`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `group_code` (`group_code`);

--
-- Indexes for table `loans`
--
ALTER TABLE `loans`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `loan_number` (`loan_number`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `approved_by` (`approved_by`),
  ADD KEY `fk_loan_product` (`product_id`);

--
-- Indexes for table `loan_products`
--
ALTER TABLE `loan_products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `product_code` (`product_code`);

--
-- Indexes for table `loan_schedules`
--
ALTER TABLE `loan_schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `loan_id` (`loan_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `payment_number` (`payment_number`),
  ADD KEY `loan_id` (`loan_id`),
  ADD KEY `received_by` (`received_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `clients`
--
ALTER TABLE `clients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `client_documents`
--
ALTER TABLE `client_documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `collateral`
--
ALTER TABLE `collateral`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `groups`
--
ALTER TABLE `groups`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `loans`
--
ALTER TABLE `loans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=53;

--
-- AUTO_INCREMENT for table `loan_products`
--
ALTER TABLE `loan_products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `loan_schedules`
--
ALTER TABLE `loan_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=67;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD CONSTRAINT `audit_log_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `clients`
--
ALTER TABLE `clients`
  ADD CONSTRAINT `clients_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_client_group` FOREIGN KEY (`group_id`) REFERENCES `groups` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `client_documents`
--
ALTER TABLE `client_documents`
  ADD CONSTRAINT `client_documents_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `client_documents_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `collateral`
--
ALTER TABLE `collateral`
  ADD CONSTRAINT `collateral_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `loans`
--
ALTER TABLE `loans`
  ADD CONSTRAINT `fk_loan_product` FOREIGN KEY (`product_id`) REFERENCES `loan_products` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `loans_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `loans_ibfk_2` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `loan_schedules`
--
ALTER TABLE `loan_schedules`
  ADD CONSTRAINT `loan_schedules_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

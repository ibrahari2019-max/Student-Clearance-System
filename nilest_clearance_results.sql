-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 28, 2026 at 03:04 PM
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
-- Database: `nilest_clearance_results`
--

-- --------------------------------------------------------

--
-- Table structure for table `academic_levels`
--

CREATE TABLE `academic_levels` (
  `id` int(11) NOT NULL,
  `level_code` varchar(20) NOT NULL,
  `level_name` varchar(50) NOT NULL,
  `rank_order` int(11) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `academic_levels`
--

INSERT INTO `academic_levels` (`id`, `level_code`, `level_name`, `rank_order`) VALUES
(1, 'ND I', 'National Diploma I', 1),
(2, 'ND II', 'National Diploma II', 2),
(3, 'HND I', 'Higher National Diploma I', 3),
(4, 'HND II', 'Higher National Diploma II', 4);

-- --------------------------------------------------------

--
-- Table structure for table `academic_sessions`
--

CREATE TABLE `academic_sessions` (
  `id` int(11) NOT NULL,
  `session_name` varchar(30) NOT NULL,
  `is_current` tinyint(1) DEFAULT 0,
  `status` enum('active','closed') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `academic_sessions`
--

INSERT INTO `academic_sessions` (`id`, `session_name`, `is_current`, `status`, `created_at`) VALUES
(1, '2023/2024', 0, 'closed', '2026-11-22 21:17:55'),
(2, '2024/2025', 1, 'active', '2026-11-22 21:17:55'),
(3, '2025/2026', 0, 'active', '2026-11-22 21:17:55');

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(50) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `details`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 1, 'SYSTEM_INIT', 'Initial database schema and system configuration loaded successfully', '127.0.0.1', 'CLI Installer', '2026-11-15 21:18:00'),
(2, 1, 'USER_LOGIN', 'Administrator logged into system', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-11-16 21:18:00'),
(3, 11, 'CLEARANCE_SUBMISSION', 'Student Abubakar Yahaya (NIL/2023/ND/LT/001) submitted clearance application', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-11-15 21:18:00'),
(4, 4, 'CLEARANCE_APPROVED', 'Departmental Unit approved clearance for student NIL/2023/ND/LT/001', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-11-16 21:18:00'),
(5, 5, 'CLEARANCE_APPROVED', 'Library Unit approved clearance for student NIL/2023/ND/LT/001', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-11-17 21:18:00'),
(6, 6, 'CLEARANCE_APPROVED', 'Bursary Unit approved clearance for student NIL/2023/ND/LT/001', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-11-18 21:18:00'),
(7, 9, 'CLEARANCE_APPROVED', 'Central Science Laboratory approved clearance for student NIL/2023/ND/LT/001', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-11-20 21:18:00'),
(8, 2, 'RESULT_SUBMITTED', 'Dr. Ibrahim Musa submitted results for LTE 211', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-11-17 21:18:00'),
(9, 1, 'RESULT_APPROVED', 'Administrator approved submitted results for LTE 211', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-11-18 21:18:00'),
(10, NULL, 'LOGIN_FAILED', 'Failed login attempt for identifier: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 21:49:32'),
(11, NULL, 'LOGIN_FAILED', 'Failed login attempt for identifier: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 08:21:27'),
(12, NULL, 'LOGIN_FAILED', 'Failed login attempt for identifier: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 08:21:33'),
(13, 1, 'LOGIN_SUCCESS', 'Successful authentication as admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 08:21:39'),
(14, 1, 'USER_CREATED', 'Created officer account: addmin (staff@abu.edu.ng)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 08:25:23'),
(15, 1, 'USER_LOGOUT', 'User logged out of session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 08:25:30'),
(16, 14, 'LOGIN_SUCCESS', 'Successful authentication as officer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 08:25:38'),
(17, 14, 'USER_LOGOUT', 'User logged out of session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 08:26:02'),
(18, 14, 'LOGIN_SUCCESS', 'Successful authentication as officer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 08:29:01'),
(19, 14, 'USER_LOGOUT', 'User logged out of session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 08:35:09'),
(20, 1, 'LOGIN_SUCCESS', 'Successful authentication as admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 08:35:17'),
(21, 1, 'STUDENT_REGISTERED', 'Registered new student: 1111 (1111 1111)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 08:36:54'),
(22, 1, 'USER_LOGOUT', 'User logged out of session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 08:36:59'),
(23, 15, 'LOGIN_SUCCESS', 'Successful authentication as student', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 08:37:08'),
(24, 15, 'CLEARANCE_SUBMITTED', 'Student 1111 submitted clearance application #2', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 08:37:32'),
(25, 15, 'USER_LOGOUT', 'User logged out of session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 09:02:40'),
(26, 14, 'LOGIN_SUCCESS', 'Successful authentication as officer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 09:02:49'),
(27, 14, 'LOGIN_SUCCESS', 'Successful authentication as officer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 09:02:49'),
(28, 14, 'CLEARANCE_PROCESSED', 'Processed clearance #2 for unit #1: approved. Overall status: in_progress', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 09:03:05'),
(29, 14, 'USER_LOGOUT', 'User logged out of session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 09:03:11'),
(30, 15, 'LOGIN_SUCCESS', 'Successful authentication as student', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 09:03:20'),
(31, 15, 'USER_LOGOUT', 'User logged out of session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 13:39:57'),
(32, NULL, 'LOGIN_FAILED', 'Failed login attempt for identifier: addmin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 13:41:29'),
(33, 14, 'LOGIN_SUCCESS', 'Successful authentication as officer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 13:41:39'),
(34, 14, 'USER_LOGOUT', 'User logged out of session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 13:45:09'),
(35, 1, 'LOGIN_SUCCESS', 'Successful authentication as admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 13:45:14'),
(36, 1, 'STUDENT_DELETED', 'Deleted student NIL/2023/ND/CS/042', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 13:52:28'),
(37, 1, 'USER_LOGOUT', 'User logged out of session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 13:54:08'),
(38, 1, 'LOGIN_SUCCESS', 'Successful authentication as admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 13:54:16'),
(39, 1, 'RESULT_APPROVED', 'Administrator approved results batch #7 for course #7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 13:59:25'),
(40, 1, 'SETTINGS_UPDATED', 'Updated institution settings and grading configurations', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 14:03:02');

-- --------------------------------------------------------

--
-- Table structure for table `clearance_history`
--

CREATE TABLE `clearance_history` (
  `id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `unit_id` int(11) NOT NULL,
  `officer_id` int(11) DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `remarks` text DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `clearance_history`
--

INSERT INTO `clearance_history` (`id`, `request_id`, `unit_id`, `officer_id`, `status`, `remarks`, `processed_at`, `updated_at`) VALUES
(1, 1, 1, 1, 'approved', 'Departmental dues paid in full, project handbook submitted. Cleared.', '2026-11-16 22:18:00', '2026-11-22 21:18:00'),
(2, 1, 2, 2, 'approved', 'No outstanding books or library fines found on student record.', '2026-11-17 22:18:00', '2026-11-22 21:18:00'),
(3, 1, 3, 3, 'approved', 'Tuition receipts for 2023/2024 and 2024/2025 verified and confirmed.', '2026-11-18 22:18:00', '2026-11-22 21:18:00'),
(4, 1, 4, 4, 'pending', NULL, NULL, '2026-11-22 21:18:00'),
(5, 1, 5, 5, 'pending', NULL, NULL, '2026-11-22 21:18:00'),
(6, 1, 6, 6, 'approved', 'All laboratory glassware and apparatus returned intact in good condition.', '2026-11-20 22:18:00', '2026-11-22 21:18:00'),
(7, 1, 7, 7, 'pending', NULL, NULL, '2026-11-22 21:18:00'),
(8, 2, 1, 8, 'approved', '', '2026-11-28 10:03:05', '2026-11-28 09:03:05'),
(9, 2, 2, NULL, 'pending', NULL, NULL, '2026-11-28 08:37:31'),
(10, 2, 3, NULL, 'pending', NULL, NULL, '2026-11-28 08:37:31'),
(11, 2, 4, NULL, 'pending', NULL, NULL, '2026-11-28 08:37:32'),
(12, 2, 5, NULL, 'pending', NULL, NULL, '2026-11-28 08:37:32'),
(13, 2, 6, NULL, 'pending', NULL, NULL, '2026-11-28 08:37:32'),
(14, 2, 7, NULL, 'pending', NULL, NULL, '2026-11-28 08:37:32');

-- --------------------------------------------------------

--
-- Table structure for table `clearance_officers`
--

CREATE TABLE `clearance_officers` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `staff_no` varchar(50) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `phone` varchar(25) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `unit_id` int(11) NOT NULL,
  `designation` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `clearance_officers`
--

INSERT INTO `clearance_officers` (`id`, `user_id`, `staff_no`, `first_name`, `last_name`, `phone`, `email`, `unit_id`, `designation`, `status`, `created_at`) VALUES
(1, 4, 'STF/OFF/001', 'Dr. Sani', 'Abubakar', '+234 805 111 2233', 'dept.officer@nilest.edu.ng', 1, 'Head of Department (LTE)', 'active', '2026-11-22 21:17:58'),
(2, 5, 'STF/OFF/002', 'Mrs. Aisha', 'Danjuma', '+234 806 222 3344', 'library.officer@nilest.edu.ng', 2, 'Senior Institute Librarian', 'active', '2026-11-22 21:17:58'),
(3, 6, 'STF/OFF/003', 'Mal. Usman', 'Garba', '+234 807 333 4455', 'bursary.officer@nilest.edu.ng', 3, 'Principal Accountant (Bursary)', 'active', '2026-11-22 21:17:58'),
(4, 7, 'STF/OFF/004', 'Alh. Kabir', 'Ahmed', '+234 808 444 5566', 'affairs.officer@nilest.edu.ng', 4, 'Student Affairs Officer', 'active', '2026-11-22 21:17:58'),
(5, 8, 'STF/OFF/005', 'Mr. John', 'Okon', '+234 809 555 6677', 'records.officer@nilest.edu.ng', 5, 'Academic Records Officer', 'active', '2026-11-22 21:17:58'),
(6, 9, 'STF/OFF/006', 'Grace', 'Yakubu', '+234 810 666 7788', 'lab.officer@nilest.edu.ng', 6, 'Chief Technologist (Lab)', 'active', '2026-11-22 21:17:58'),
(7, 10, 'STF/OFF/007', 'Tukur', 'Mohammed', '+234 811 777 8899', 'ict.officer@nilest.edu.ng', 7, 'Network Systems Admin (ICT)', 'active', '2026-11-22 21:17:58'),
(8, 14, 'addmin', 'addmin', 'sddmin', '1111', 'staff@abu.edu.ng', 1, 'ii', 'active', '2026-11-28 08:25:23');

-- --------------------------------------------------------

--
-- Table structure for table `clearance_requests`
--

CREATE TABLE `clearance_requests` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `overall_status` enum('pending','in_progress','approved','rejected','completed') DEFAULT 'pending',
  `final_completion_date` datetime DEFAULT NULL,
  `student_note` text DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `clearance_requests`
--

INSERT INTO `clearance_requests` (`id`, `student_id`, `session_id`, `overall_status`, `final_completion_date`, `student_note`, `submitted_at`, `updated_at`) VALUES
(1, 1, 2, 'in_progress', NULL, 'Final year ND II graduation clearance application. All requirements submitted.', '2026-11-15 21:18:00', '2026-11-22 21:18:00'),
(2, 4, 2, 'in_progress', NULL, '', '2026-11-28 08:37:31', '2026-11-28 09:03:05');

-- --------------------------------------------------------

--
-- Table structure for table `clearance_units`
--

CREATE TABLE `clearance_units` (
  `id` int(11) NOT NULL,
  `unit_name` varchar(100) NOT NULL,
  `unit_code` varchar(30) NOT NULL,
  `description` text DEFAULT NULL,
  `requirement_details` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `display_order` int(11) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `clearance_units`
--

INSERT INTO `clearance_units` (`id`, `unit_name`, `unit_code`, `description`, `requirement_details`, `is_active`, `display_order`) VALUES
(1, 'Departmental Unit', 'DEP', 'Head of Academic Department clearance', 'Full settlement of departmental dues, return of departmental project materials, locker keys and workshop tools.', 1, 1),
(2, 'Institute Library', 'LIB', 'NILEST Central Library clearance', 'Surrender of student library borrower card, return of all borrowed books and journals, payment of any outstanding book damage or overdue fines.', 1, 2),
(3, 'Bursary Department', 'BUR', 'Finance and Accounts division', 'Verification of official receipts for school fees, acceptance fees, registration charges, and confirmation of zero financial liabilities.', 1, 3),
(4, 'Student Affairs Division', 'SAD', 'Dean of Student Affairs and welfare unit', 'Hostel accommodation clearance, return of room keys, disciplinary clearance, verification of student union registration and surrender of student ID card.', 1, 4),
(5, 'Examination and Records', 'EXR', 'Academic Office and Records division', 'Verification of admission credentials, O-Level/A-Level certificates, completed course registration forms, and academic file compilation.', 1, 5),
(6, 'Central Science Laboratory', 'LAB', 'Science laboratories and workshops division', 'Inspection of glassware, chemical inventory check, return of lab apparatus, and settlement of any breakage fees.', 1, 6),
(7, 'ICT Directorate', 'ICT', 'Information and Communication Technology Unit', 'Validation of portal account, surrender of any institute digital access cards or loan devices, and e-clearance sign-off.', 1, 7);

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `id` int(11) NOT NULL,
  `department_id` int(11) NOT NULL,
  `programme_id` int(11) NOT NULL,
  `level_id` int(11) NOT NULL,
  `semester_id` int(11) NOT NULL,
  `course_code` varchar(20) NOT NULL,
  `course_title` varchar(150) NOT NULL,
  `course_unit` int(11) NOT NULL DEFAULT 2,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `courses`
--

INSERT INTO `courses` (`id`, `department_id`, `programme_id`, `level_id`, `semester_id`, `course_code`, `course_title`, `course_unit`, `status`, `created_at`) VALUES
(1, 1, 1, 2, 1, 'LTE 211', 'Principles of Leather Tanning II', 3, 'active', '2026-11-22 21:17:59'),
(2, 1, 1, 2, 1, 'LTE 212', 'Leather Dyeing and Finishing', 3, 'active', '2026-11-22 21:17:59'),
(3, 1, 1, 2, 1, 'LTE 213', 'Leather Testing and Quality Control', 2, 'active', '2026-11-22 21:17:59'),
(4, 1, 1, 2, 1, 'GNS 201', 'Use of English and Communication', 2, 'active', '2026-11-22 21:17:59'),
(5, 1, 1, 2, 1, 'MTH 211', 'Applied Mathematics II', 2, 'active', '2026-11-22 21:17:59'),
(6, 3, 5, 2, 1, 'COM 211', 'Object-Oriented Programming (Java)', 3, 'active', '2026-11-22 21:17:59'),
(7, 3, 5, 2, 1, 'COM 212', 'Database Design and Management', 3, 'active', '2026-11-22 21:17:59'),
(8, 3, 5, 2, 1, 'COM 213', 'Operating Systems Fundamentals', 2, 'active', '2026-11-22 21:17:59'),
(9, 3, 5, 2, 1, 'GNS 201-C', 'Use of English & Technical Report', 2, 'active', '2026-11-22 21:17:59'),
(10, 2, 3, 1, 1, 'STC 111', 'General Laboratory Techniques', 3, 'active', '2026-11-22 21:17:59'),
(11, 2, 3, 1, 1, 'STC 112', 'Basic Chemistry & Solutions', 3, 'active', '2026-11-22 21:17:59'),
(12, 2, 3, 1, 1, 'STC 113', 'Physics for Lab Science', 2, 'active', '2026-11-22 21:17:59');

-- --------------------------------------------------------

--
-- Table structure for table `course_registrations`
--

CREATE TABLE `course_registrations` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `semester_id` int(11) NOT NULL,
  `registration_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('registered','dropped') DEFAULT 'registered'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `course_registrations`
--

INSERT INTO `course_registrations` (`id`, `student_id`, `course_id`, `session_id`, `semester_id`, `registration_date`, `status`) VALUES
(1, 1, 1, 2, 1, '2026-11-22 21:18:00', 'registered'),
(2, 1, 2, 2, 1, '2026-11-22 21:18:00', 'registered'),
(3, 1, 3, 2, 1, '2026-11-22 21:18:00', 'registered'),
(4, 1, 4, 2, 1, '2026-11-22 21:18:00', 'registered'),
(5, 1, 5, 2, 1, '2026-11-22 21:18:00', 'registered');

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(11) NOT NULL,
  `code` varchar(20) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `code`, `name`, `description`, `created_at`) VALUES
(1, 'LTE', 'Leather Technology', 'Department of Leather Technology, tanning, and leather finishing', '2026-11-22 21:17:55'),
(2, 'SLT', 'Science Laboratory Technology', 'Department of Science Laboratory Technology & applied sciences', '2026-11-22 21:17:55'),
(3, 'CPS', 'Computer Science', 'Department of Computer Science and Information Technology', '2026-11-22 21:17:55'),
(4, 'PTE', 'Polymer & Textile Technology', 'Department of Polymer, Synthetic and Textile Technology', '2026-11-22 21:17:55'),
(5, 'FWT', 'Footwear Technology', 'Department of Footwear Design, manufacturing and production', '2026-11-22 21:17:55');

-- --------------------------------------------------------

--
-- Table structure for table `grading_scales`
--

CREATE TABLE `grading_scales` (
  `id` int(11) NOT NULL,
  `grade_letter` varchar(5) NOT NULL,
  `min_score` decimal(5,2) NOT NULL,
  `max_score` decimal(5,2) NOT NULL,
  `grade_point` decimal(4,2) NOT NULL,
  `description` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `grading_scales`
--

INSERT INTO `grading_scales` (`id`, `grade_letter`, `min_score`, `max_score`, `grade_point`, `description`, `is_active`) VALUES
(1, 'A', 70.00, 100.00, 4.00, 'Distinction / Excellent', 1),
(2, 'B', 60.00, 69.99, 3.00, 'Upper Credit / Very Good', 1),
(3, 'C', 50.00, 59.99, 2.00, 'Lower Credit / Good', 1),
(4, 'D', 45.00, 49.99, 1.00, 'Pass / Fair', 1),
(5, 'E', 40.00, 44.99, 0.50, 'Weak Pass', 1),
(6, 'F', 0.00, 39.99, 0.00, 'Fail', 1);

-- --------------------------------------------------------

--
-- Table structure for table `lecturers`
--

CREATE TABLE `lecturers` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `staff_no` varchar(50) NOT NULL,
  `title` varchar(20) DEFAULT 'Mr.',
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `gender` enum('Male','Female') NOT NULL,
  `phone` varchar(25) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `department_id` int(11) NOT NULL,
  `qualification` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lecturers`
--

INSERT INTO `lecturers` (`id`, `user_id`, `staff_no`, `title`, `first_name`, `last_name`, `gender`, `phone`, `email`, `department_id`, `qualification`, `status`, `created_at`) VALUES
(1, 2, 'STF/LTE/014', 'Dr.', 'Ibrahim', 'Musa', 'Male', '+234 802 334 1122', 'ibrahim.musa@nilest.edu.ng', 1, 'Ph.D in Leather Chemistry', 'active', '2026-11-22 21:17:58'),
(2, 3, 'STF/CPS/028', 'Engr.', 'Fatima', 'Bello', 'Female', '+234 803 778 9900', 'fatima.bello@nilest.edu.ng', 3, 'M.Sc Computer Science', 'active', '2026-11-22 21:17:58');

-- --------------------------------------------------------

--
-- Table structure for table `lecturer_courses`
--

CREATE TABLE `lecturer_courses` (
  `id` int(11) NOT NULL,
  `lecturer_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `semester_id` int(11) NOT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lecturer_courses`
--

INSERT INTO `lecturer_courses` (`id`, `lecturer_id`, `course_id`, `session_id`, `semester_id`, `assigned_at`) VALUES
(1, 1, 1, 2, 1, '2026-11-22 21:18:00'),
(2, 1, 2, 2, 1, '2026-11-22 21:18:00'),
(3, 2, 6, 2, 1, '2026-11-22 21:18:00'),
(4, 2, 7, 2, 1, '2026-11-22 21:18:00');

-- --------------------------------------------------------

--
-- Table structure for table `programmes`
--

CREATE TABLE `programmes` (
  `id` int(11) NOT NULL,
  `department_id` int(11) NOT NULL,
  `code` varchar(20) NOT NULL,
  `name` varchar(150) NOT NULL,
  `degree_type` varchar(50) DEFAULT 'ND',
  `duration_years` int(11) DEFAULT 2,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `programmes`
--

INSERT INTO `programmes` (`id`, `department_id`, `code`, `name`, `degree_type`, `duration_years`, `created_at`) VALUES
(1, 1, 'NDLT', 'National Diploma in Leather Technology', 'ND', 2, '2026-11-22 21:17:57'),
(2, 1, 'HNDLT', 'Higher National Diploma in Leather Technology', 'HND', 2, '2026-11-22 21:17:57'),
(3, 2, 'NDSLT', 'National Diploma in Science Laboratory Technology', 'ND', 2, '2026-11-22 21:17:57'),
(4, 2, 'HNDSLT', 'Higher National Diploma in SLT (Chemistry Option)', 'HND', 2, '2026-11-22 21:17:57'),
(5, 3, 'NDCS', 'National Diploma in Computer Science', 'ND', 2, '2026-11-22 21:17:57'),
(6, 4, 'NDPT', 'National Diploma in Polymer Technology', 'ND', 2, '2026-11-22 21:17:57'),
(7, 5, 'NDFT', 'National Diploma in Footwear Technology', 'ND', 2, '2026-11-22 21:17:57');

-- --------------------------------------------------------

--
-- Table structure for table `results`
--

CREATE TABLE `results` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `semester_id` int(11) NOT NULL,
  `ca_score` decimal(5,2) DEFAULT 0.00,
  `exam_score` decimal(5,2) DEFAULT 0.00,
  `total_score` decimal(5,2) DEFAULT 0.00,
  `grade` varchar(5) DEFAULT NULL,
  `grade_point` decimal(4,2) DEFAULT 0.00,
  `quality_points` decimal(6,2) DEFAULT 0.00,
  `is_submitted` tinyint(1) DEFAULT 0,
  `is_approved` tinyint(1) DEFAULT 0,
  `lecturer_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `results`
--

INSERT INTO `results` (`id`, `student_id`, `course_id`, `session_id`, `semester_id`, `ca_score`, `exam_score`, `total_score`, `grade`, `grade_point`, `quality_points`, `is_submitted`, `is_approved`, `lecturer_id`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 2, 1, 32.00, 51.00, 83.00, 'A', 4.00, 12.00, 1, 1, 1, '2026-11-22 21:18:00', '2026-11-22 21:18:00'),
(2, 1, 2, 2, 1, 28.00, 46.00, 74.00, 'A', 4.00, 12.00, 1, 1, 1, '2026-11-22 21:18:00', '2026-11-22 21:18:00'),
(3, 1, 3, 2, 1, 24.00, 42.00, 66.00, 'B', 3.00, 6.00, 1, 1, 1, '2026-11-22 21:18:00', '2026-11-22 21:18:00'),
(4, 1, 4, 2, 1, 22.00, 41.00, 63.00, 'B', 3.00, 6.00, 1, 1, 1, '2026-11-22 21:18:00', '2026-11-22 21:18:00'),
(5, 1, 5, 2, 1, 20.00, 35.00, 55.00, 'C', 2.00, 4.00, 1, 1, 1, '2026-11-22 21:18:00', '2026-11-22 21:18:00');

-- --------------------------------------------------------

--
-- Table structure for table `result_approvals`
--

CREATE TABLE `result_approvals` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `semester_id` int(11) NOT NULL,
  `lecturer_id` int(11) NOT NULL,
  `total_students` int(11) DEFAULT 0,
  `approved_by` int(11) DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `rejection_reason` text DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `result_approvals`
--

INSERT INTO `result_approvals` (`id`, `course_id`, `session_id`, `semester_id`, `lecturer_id`, `total_students`, `approved_by`, `status`, `rejection_reason`, `submitted_at`, `reviewed_at`) VALUES
(1, 1, 2, 1, 1, 1, 1, 'approved', NULL, '2026-11-17 21:18:00', '2026-11-18 22:18:00'),
(2, 2, 2, 1, 1, 1, 1, 'approved', NULL, '2026-11-17 21:18:00', '2026-11-18 22:18:00'),
(3, 3, 2, 1, 1, 1, 1, 'approved', NULL, '2026-11-17 21:18:00', '2026-11-18 22:18:00'),
(4, 4, 2, 1, 1, 1, 1, 'approved', NULL, '2026-11-17 21:18:00', '2026-11-18 22:18:00'),
(5, 5, 2, 1, 1, 1, 1, 'approved', NULL, '2026-11-17 21:18:00', '2026-11-18 22:18:00'),
(6, 6, 2, 1, 2, 1, 1, 'approved', NULL, '2026-11-19 21:18:00', '2026-11-20 22:18:00'),
(7, 7, 2, 1, 2, 1, 1, 'approved', NULL, '2026-11-21 21:18:00', '2026-11-28 14:59:25');

-- --------------------------------------------------------

--
-- Table structure for table `semesters`
--

CREATE TABLE `semesters` (
  `id` int(11) NOT NULL,
  `semester_name` varchar(50) NOT NULL,
  `semester_code` varchar(10) NOT NULL,
  `is_current` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `semesters`
--

INSERT INTO `semesters` (`id`, `semester_name`, `semester_code`, `is_current`) VALUES
(1, 'First Semester', 'SEM1', 1),
(2, 'Second Semester', 'SEM2', 0);

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `matric_no` varchar(50) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `middle_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) NOT NULL,
  `gender` enum('Male','Female') NOT NULL,
  `dob` date DEFAULT NULL,
  `phone` varchar(25) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `address` text DEFAULT NULL,
  `department_id` int(11) NOT NULL,
  `programme_id` int(11) NOT NULL,
  `level_id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `admission_year` int(11) NOT NULL,
  `status` enum('active','graduated','suspended','withdrawn') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `user_id`, `matric_no`, `first_name`, `middle_name`, `last_name`, `gender`, `dob`, `phone`, `email`, `address`, `department_id`, `programme_id`, `level_id`, `session_id`, `admission_year`, `status`, `created_at`, `updated_at`) VALUES
(1, 11, 'NIL/2023/ND/LT/001', 'Abubakar', 'Aliyu', 'Yahaya', 'Male', '2002-05-14', '+234 803 987 6543', 'abubakar.yahaya@student.nilest.edu.ng', 'No. 12 Samaru Road, Zaria, Kaduna', 1, 1, 2, 2, 2023, 'active', '2026-11-22 21:17:58', '2026-11-22 21:17:58'),
(3, 13, 'NIL/2024/ND/SL/015', 'Muhammad', 'Kabir', 'Sadiq', 'Male', '2004-11-03', '+234 813 456 7890', 'sadiq.muhammad@student.nilest.edu.ng', 'No. 5 Basawa Layout, Zaria', 2, 3, 1, 2, 2024, 'active', '2026-11-22 21:17:58', '2026-11-22 21:17:58'),
(4, 15, '1111', '1111', '1111', '1111', 'Male', '1111-11-11', '1111', 'ibrahari2019@gmail.com', 'No 215 Quater 2 DAC/ABU Zaria', 5, 7, 2, 2, 2026, 'active', '2026-11-28 08:36:54', '2026-11-28 08:36:54');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `description`, `updated_at`) VALUES
(1, 'institution_name', 'Nigerian Institute of Leather and Science Technology (NILEST)', 'Official institution name', '2026-11-22 21:17:55'),
(2, 'institution_abbr', 'NILEST', 'Abbreviated name', '2026-11-22 21:17:55'),
(3, 'system_title', 'Student\'s Clearance Processing System', 'Web application title', '2026-11-28 14:03:02'),
(4, 'contact_email', 'clearance@nilest.edu.ng', 'Official support contact email', '2026-11-22 21:17:55'),
(5, 'contact_phone', '+234 803 123 4567', 'Official support phone line', '2026-11-22 21:17:55'),
(6, 'address', 'PMB 1052, Zaria, Kaduna State, Nigeria', 'Institution physical address', '2026-11-22 21:17:55'),
(7, 'current_session_id', '2', 'Current active academic session ID', '2026-11-22 21:17:55'),
(8, 'current_semester_id', '1', 'Current active semester ID', '2026-11-22 21:17:55'),
(9, 'max_ca_score', '40', 'Maximum continuous assessment score', '2026-11-22 21:17:55'),
(10, 'max_exam_score', '60', 'Maximum examination score', '2026-11-22 21:17:55'),
(11, 'clearance_enabled', '1', 'Clearance portal open (1: Yes, 0: No)', '2026-11-22 21:17:55');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `role` enum('admin','student','lecturer','officer') NOT NULL,
  `status` enum('active','inactive','suspended') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `email`, `role`, `status`, `created_at`, `updated_at`) VALUES
(1, 'admin', '$2y$10$fy15x8vovt1pPwTOkOVTWOljxQmOwtEl3CdBrG7n6CBgag5Q8RFAa', 'admin@nilest.edu.ng', 'admin', 'active', '2026-11-22 21:17:58', '2026-11-22 21:38:03'),
(2, 'lec.ibrahim', '$2y$10$fy15x8vovt1pPwTOkOVTWOljxQmOwtEl3CdBrG7n6CBgag5Q8RFAa', 'ibrahim.musa@nilest.edu.ng', 'lecturer', 'active', '2026-11-22 21:17:58', '2026-11-22 21:38:03'),
(3, 'lec.fatima', '$2y$10$fy15x8vovt1pPwTOkOVTWOljxQmOwtEl3CdBrG7n6CBgag5Q8RFAa', 'fatima.bello@nilest.edu.ng', 'lecturer', 'active', '2026-11-22 21:17:58', '2026-11-22 21:38:03'),
(4, 'off.dept', '$2y$10$fy15x8vovt1pPwTOkOVTWOljxQmOwtEl3CdBrG7n6CBgag5Q8RFAa', 'dept.officer@nilest.edu.ng', 'officer', 'active', '2026-11-22 21:17:58', '2026-11-22 21:38:03'),
(5, 'off.library', '$2y$10$fy15x8vovt1pPwTOkOVTWOljxQmOwtEl3CdBrG7n6CBgag5Q8RFAa', 'library.officer@nilest.edu.ng', 'officer', 'active', '2026-11-22 21:17:58', '2026-11-22 21:38:03'),
(6, 'off.bursary', '$2y$10$fy15x8vovt1pPwTOkOVTWOljxQmOwtEl3CdBrG7n6CBgag5Q8RFAa', 'bursary.officer@nilest.edu.ng', 'officer', 'active', '2026-11-22 21:17:58', '2026-11-22 21:38:03'),
(7, 'off.affairs', '$2y$10$fy15x8vovt1pPwTOkOVTWOljxQmOwtEl3CdBrG7n6CBgag5Q8RFAa', 'affairs.officer@nilest.edu.ng', 'officer', 'active', '2026-11-22 21:17:58', '2026-11-22 21:38:03'),
(8, 'off.records', '$2y$10$fy15x8vovt1pPwTOkOVTWOljxQmOwtEl3CdBrG7n6CBgag5Q8RFAa', 'records.officer@nilest.edu.ng', 'officer', 'active', '2026-11-22 21:17:58', '2026-11-22 21:38:03'),
(9, 'off.lab', '$2y$10$fy15x8vovt1pPwTOkOVTWOljxQmOwtEl3CdBrG7n6CBgag5Q8RFAa', 'lab.officer@nilest.edu.ng', 'officer', 'active', '2026-11-22 21:17:58', '2026-11-22 21:38:03'),
(10, 'off.ict', '$2y$10$fy15x8vovt1pPwTOkOVTWOljxQmOwtEl3CdBrG7n6CBgag5Q8RFAa', 'ict.officer@nilest.edu.ng', 'officer', 'active', '2026-11-22 21:17:58', '2026-11-22 21:38:03'),
(11, 'NIL/2023/ND/LT/001', '$2y$10$fy15x8vovt1pPwTOkOVTWOljxQmOwtEl3CdBrG7n6CBgag5Q8RFAa', 'abubakar.yahaya@student.nilest.edu.ng', 'student', 'active', '2026-11-22 21:17:58', '2026-11-22 21:38:03'),
(13, 'NIL/2024/ND/SL/015', '$2y$10$fy15x8vovt1pPwTOkOVTWOljxQmOwtEl3CdBrG7n6CBgag5Q8RFAa', 'sadiq.muhammad@student.nilest.edu.ng', 'student', 'active', '2026-11-22 21:17:58', '2026-11-22 21:38:03'),
(14, 'addmin', '$2y$10$0tJH/v5BhkDO/H.YI2IL7eVBMxur4JuLk/2Gg1ICwOHWhSMqvchKi', 'staff@abu.edu.ng', 'officer', 'active', '2026-11-28 08:25:23', '2026-11-28 08:25:23'),
(15, '1111', '$2y$10$/iIrsYtWau/qVm5swOVSBuUkeZ6g421BYcfe008Td15pmTOnxrHxe', 'ibrahari2019@gmail.com', 'student', 'active', '2026-11-28 08:36:53', '2026-11-28 08:36:53');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `academic_levels`
--
ALTER TABLE `academic_levels`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `level_code` (`level_code`);

--
-- Indexes for table `academic_sessions`
--
ALTER TABLE `academic_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `session_name` (`session_name`);

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_activity_user` (`user_id`),
  ADD KEY `idx_activity_created` (`created_at`);

--
-- Indexes for table `clearance_history`
--
ALTER TABLE `clearance_history`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_req_unit` (`request_id`,`unit_id`),
  ADD KEY `unit_id` (`unit_id`),
  ADD KEY `officer_id` (`officer_id`);

--
-- Indexes for table `clearance_officers`
--
ALTER TABLE `clearance_officers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `staff_no` (`staff_no`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `unit_id` (`unit_id`);

--
-- Indexes for table `clearance_requests`
--
ALTER TABLE `clearance_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `session_id` (`session_id`);

--
-- Indexes for table `clearance_units`
--
ALTER TABLE `clearance_units`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unit_name` (`unit_name`),
  ADD UNIQUE KEY `unit_code` (`unit_code`);

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `course_code` (`course_code`),
  ADD KEY `department_id` (`department_id`),
  ADD KEY `programme_id` (`programme_id`),
  ADD KEY `level_id` (`level_id`),
  ADD KEY `semester_id` (`semester_id`);

--
-- Indexes for table `course_registrations`
--
ALTER TABLE `course_registrations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_student_course_term` (`student_id`,`course_id`,`session_id`,`semester_id`),
  ADD KEY `course_id` (`course_id`),
  ADD KEY `session_id` (`session_id`),
  ADD KEY `semester_id` (`semester_id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `grading_scales`
--
ALTER TABLE `grading_scales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `grade_letter` (`grade_letter`);

--
-- Indexes for table `lecturers`
--
ALTER TABLE `lecturers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `staff_no` (`staff_no`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `department_id` (`department_id`);

--
-- Indexes for table `lecturer_courses`
--
ALTER TABLE `lecturer_courses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_lec_course_term` (`lecturer_id`,`course_id`,`session_id`,`semester_id`),
  ADD KEY `course_id` (`course_id`),
  ADD KEY `session_id` (`session_id`),
  ADD KEY `semester_id` (`semester_id`);

--
-- Indexes for table `programmes`
--
ALTER TABLE `programmes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `department_id` (`department_id`);

--
-- Indexes for table `results`
--
ALTER TABLE `results`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_student_course_exam` (`student_id`,`course_id`,`session_id`,`semester_id`),
  ADD KEY `course_id` (`course_id`),
  ADD KEY `session_id` (`session_id`),
  ADD KEY `semester_id` (`semester_id`),
  ADD KEY `lecturer_id` (`lecturer_id`);

--
-- Indexes for table `result_approvals`
--
ALTER TABLE `result_approvals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_course_approval` (`course_id`,`session_id`,`semester_id`),
  ADD KEY `session_id` (`session_id`),
  ADD KEY `semester_id` (`semester_id`),
  ADD KEY `lecturer_id` (`lecturer_id`),
  ADD KEY `approved_by` (`approved_by`);

--
-- Indexes for table `semesters`
--
ALTER TABLE `semesters`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `semester_code` (`semester_code`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `matric_no` (`matric_no`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `department_id` (`department_id`),
  ADD KEY `programme_id` (`programme_id`),
  ADD KEY `level_id` (`level_id`),
  ADD KEY `session_id` (`session_id`),
  ADD KEY `idx_students_matric` (`matric_no`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_users_role` (`role`),
  ADD KEY `idx_users_status` (`status`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `academic_levels`
--
ALTER TABLE `academic_levels`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `academic_sessions`
--
ALTER TABLE `academic_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `clearance_history`
--
ALTER TABLE `clearance_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `clearance_officers`
--
ALTER TABLE `clearance_officers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `clearance_requests`
--
ALTER TABLE `clearance_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `clearance_units`
--
ALTER TABLE `clearance_units`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `course_registrations`
--
ALTER TABLE `course_registrations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `grading_scales`
--
ALTER TABLE `grading_scales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `lecturers`
--
ALTER TABLE `lecturers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `lecturer_courses`
--
ALTER TABLE `lecturer_courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `programmes`
--
ALTER TABLE `programmes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `results`
--
ALTER TABLE `results`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `result_approvals`
--
ALTER TABLE `result_approvals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `semesters`
--
ALTER TABLE `semesters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `clearance_history`
--
ALTER TABLE `clearance_history`
  ADD CONSTRAINT `clearance_history_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `clearance_requests` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `clearance_history_ibfk_2` FOREIGN KEY (`unit_id`) REFERENCES `clearance_units` (`id`),
  ADD CONSTRAINT `clearance_history_ibfk_3` FOREIGN KEY (`officer_id`) REFERENCES `clearance_officers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `clearance_officers`
--
ALTER TABLE `clearance_officers`
  ADD CONSTRAINT `clearance_officers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `clearance_officers_ibfk_2` FOREIGN KEY (`unit_id`) REFERENCES `clearance_units` (`id`);

--
-- Constraints for table `clearance_requests`
--
ALTER TABLE `clearance_requests`
  ADD CONSTRAINT `clearance_requests_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `clearance_requests_ibfk_2` FOREIGN KEY (`session_id`) REFERENCES `academic_sessions` (`id`);

--
-- Constraints for table `courses`
--
ALTER TABLE `courses`
  ADD CONSTRAINT `courses_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`),
  ADD CONSTRAINT `courses_ibfk_2` FOREIGN KEY (`programme_id`) REFERENCES `programmes` (`id`),
  ADD CONSTRAINT `courses_ibfk_3` FOREIGN KEY (`level_id`) REFERENCES `academic_levels` (`id`),
  ADD CONSTRAINT `courses_ibfk_4` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`);

--
-- Constraints for table `course_registrations`
--
ALTER TABLE `course_registrations`
  ADD CONSTRAINT `course_registrations_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `course_registrations_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `course_registrations_ibfk_3` FOREIGN KEY (`session_id`) REFERENCES `academic_sessions` (`id`),
  ADD CONSTRAINT `course_registrations_ibfk_4` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`);

--
-- Constraints for table `lecturers`
--
ALTER TABLE `lecturers`
  ADD CONSTRAINT `lecturers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `lecturers_ibfk_2` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`);

--
-- Constraints for table `lecturer_courses`
--
ALTER TABLE `lecturer_courses`
  ADD CONSTRAINT `lecturer_courses_ibfk_1` FOREIGN KEY (`lecturer_id`) REFERENCES `lecturers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `lecturer_courses_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `lecturer_courses_ibfk_3` FOREIGN KEY (`session_id`) REFERENCES `academic_sessions` (`id`),
  ADD CONSTRAINT `lecturer_courses_ibfk_4` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`);

--
-- Constraints for table `programmes`
--
ALTER TABLE `programmes`
  ADD CONSTRAINT `programmes_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `results`
--
ALTER TABLE `results`
  ADD CONSTRAINT `results_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `results_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `results_ibfk_3` FOREIGN KEY (`session_id`) REFERENCES `academic_sessions` (`id`),
  ADD CONSTRAINT `results_ibfk_4` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`),
  ADD CONSTRAINT `results_ibfk_5` FOREIGN KEY (`lecturer_id`) REFERENCES `lecturers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `result_approvals`
--
ALTER TABLE `result_approvals`
  ADD CONSTRAINT `result_approvals_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `result_approvals_ibfk_2` FOREIGN KEY (`session_id`) REFERENCES `academic_sessions` (`id`),
  ADD CONSTRAINT `result_approvals_ibfk_3` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`),
  ADD CONSTRAINT `result_approvals_ibfk_4` FOREIGN KEY (`lecturer_id`) REFERENCES `lecturers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `result_approvals_ibfk_5` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `students_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `students_ibfk_2` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`),
  ADD CONSTRAINT `students_ibfk_3` FOREIGN KEY (`programme_id`) REFERENCES `programmes` (`id`),
  ADD CONSTRAINT `students_ibfk_4` FOREIGN KEY (`level_id`) REFERENCES `academic_levels` (`id`),
  ADD CONSTRAINT `students_ibfk_5` FOREIGN KEY (`session_id`) REFERENCES `academic_sessions` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

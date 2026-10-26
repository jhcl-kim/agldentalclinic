-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 26, 2026 at 09:44 AM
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
-- Database: `agl_dental`
--

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `id` int(10) UNSIGNED NOT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `service_id` int(10) UNSIGNED NOT NULL,
  `appointment_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL COMMENT 'calculated from service duration',
  `a_status` enum('pending','confirmed','cancel_requested','completed','cancelled') NOT NULL DEFAULT 'pending',
  `payment_method` enum('online','cash') NOT NULL,
  `cancelled_by` int(10) UNSIGNED DEFAULT NULL COMMENT 'user id who cancelled',
  `cancel_reason` text DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `dentist_notes` text DEFAULT NULL COMMENT 'prescription / clinical notes by dentist',
  `certificate_issued` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `appointments`
--

INSERT INTO `appointments` (`id`, `patient_id`, `service_id`, `appointment_date`, `start_time`, `end_time`, `a_status`, `payment_method`, `cancelled_by`, `cancel_reason`, `cancelled_at`, `dentist_notes`, `certificate_issued`, `created_at`, `updated_at`) VALUES
(19, 3, 37, '2026-03-31', '09:30:00', '10:10:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-03-29 07:04:52', '2026-04-27 00:16:03'),
(20, 3, 37, '2026-04-08', '09:30:00', '10:10:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-05 20:27:22', '2026-04-27 00:16:03'),
(1001, 1001, 35, '2026-04-28', '09:30:00', '09:50:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-20 08:20:00', '2026-04-27 00:16:03'),
(1002, 1002, 1, '2026-04-29', '10:00:00', '11:00:00', 'pending', 'cash', NULL, NULL, NULL, NULL, 0, '2026-04-20 08:21:00', '2026-04-20 08:21:00'),
(1003, 1003, 37, '2026-04-30', '11:00:00', '11:40:00', 'completed', 'online', NULL, NULL, NULL, 'Patient confirmed and paid online. Awaiting visit.', 1, '2026-04-20 08:22:00', '2026-05-20 09:56:59'),
(1004, 1004, 34, '2026-04-18', '09:00:00', '09:30:00', 'completed', 'online', NULL, NULL, NULL, 'Completed whitening session. Follow up in 6 months.', 1, '2026-04-20 08:23:00', '2026-04-20 08:23:00'),
(1005, 1005, 50, '2026-04-14', '13:00:00', '13:30:00', 'cancelled', 'cash', 1005, 'Patient requested cancellation before visit.', '2026-04-13 16:20:00', NULL, 0, '2026-04-20 08:24:00', '2026-04-20 08:24:00'),
(1006, 1006, 39, '2026-04-16', '14:00:00', '14:30:00', 'cancelled', 'online', 1006, 'Paid online and refunded after cancellation.', '2026-04-16 15:10:00', NULL, 0, '2026-04-20 08:25:00', '2026-04-20 08:25:00'),
(1007, 1007, 30, '2026-04-27', '15:00:00', '16:30:00', 'confirmed', 'cash', NULL, NULL, NULL, 'Cash payment will be collected at the clinic.', 0, '2026-04-20 08:26:00', '2026-04-20 08:26:00'),
(1008, 1008, 44, '2026-04-26', '09:15:00', '09:45:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-20 08:27:00', '2026-04-27 00:16:03'),
(1009, 1009, 35, '2026-04-12', '10:30:00', '10:50:00', 'completed', 'cash', NULL, NULL, NULL, 'Cash payment received at clinic. Treatment completed.', 1, '2026-04-20 08:28:00', '2026-04-20 08:28:00'),
(1010, 1010, 4, '2026-04-10', '11:30:00', '12:15:00', 'cancelled', 'cash', 1010, 'Patient cancelled due to schedule conflict.', '2026-04-09 12:00:00', NULL, 0, '2026-04-20 08:29:00', '2026-04-20 08:29:00'),
(1011, 1011, 37, '2026-04-29', '13:30:00', '14:10:00', 'completed', 'online', NULL, NULL, NULL, 'Paid online, appointment not completed yet.', 1, '2026-04-20 08:30:00', '2026-05-20 09:56:59'),
(1012, 1012, 39, '2026-04-15', '14:30:00', '15:00:00', 'completed', 'online', NULL, NULL, NULL, 'Completed consultation with notes.', 1, '2026-04-20 08:31:00', '2026-04-20 08:31:00'),
(1013, 1013, 1, '2026-04-24', '15:30:00', '16:30:00', 'pending', 'cash', NULL, NULL, NULL, NULL, 0, '2026-04-20 08:32:00', '2026-04-20 08:32:00'),
(1014, 1014, 34, '2026-04-28', '16:00:00', '16:30:00', 'completed', 'online', NULL, NULL, NULL, 'Paid online, waiting for scheduled visit.', 1, '2026-04-20 08:33:00', '2026-05-20 09:56:59'),
(1015, 1015, 35, '2026-04-17', '09:45:00', '10:05:00', 'completed', 'online', NULL, NULL, NULL, 'Completed and certificate issued.', 1, '2026-04-20 08:34:00', '2026-04-20 08:34:00'),
(1016, 1016, 37, '2026-04-13', '10:15:00', '10:55:00', 'cancelled', 'online', 1, 'Refund processed after cancellation.', '2026-04-13 11:40:00', NULL, 0, '2026-04-20 08:35:00', '2026-04-20 08:35:00'),
(1017, 1017, 50, '2026-04-25', '11:15:00', '11:45:00', 'confirmed', 'cash', NULL, NULL, NULL, 'Pay cash on clinic.', 0, '2026-04-20 08:36:00', '2026-04-20 08:36:00'),
(1018, 1018, 39, '2026-05-01', '12:00:00', '12:30:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-20 08:37:00', '2026-04-27 00:16:03'),
(1019, 1019, 34, '2026-04-11', '13:00:00', '13:30:00', 'completed', 'online', NULL, NULL, NULL, 'Completed successfully with online payment.', 1, '2026-04-20 08:38:00', '2026-04-20 08:38:00'),
(1020, 1020, 35, '2026-04-30', '14:00:00', '14:20:00', 'completed', 'online', NULL, NULL, NULL, 'Paid online but not completed yet.', 1, '2026-04-20 08:39:00', '2026-05-20 09:56:59'),
(1021, 1001, 37, '2026-04-23', '09:30:00', '10:10:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-21 08:00:00', '2026-04-27 00:16:03'),
(1022, 1002, 1, '2026-04-22', '10:00:00', '11:00:00', 'confirmed', 'cash', NULL, NULL, NULL, 'Cash appointment waiting at clinic.', 0, '2026-04-21 08:01:00', '2026-04-21 08:01:00'),
(1023, 1003, 34, '2026-04-20', '11:00:00', '11:30:00', 'completed', 'online', NULL, NULL, NULL, 'Completed online paid appointment.', 1, '2026-04-21 08:02:00', '2026-04-21 08:02:00'),
(1024, 1004, 50, '2026-04-19', '13:00:00', '13:30:00', 'cancelled', 'cash', 1004, 'Patient requested a new schedule.', '2026-04-18 16:00:00', NULL, 0, '2026-04-21 08:03:00', '2026-04-21 08:03:00'),
(1025, 1005, 39, '2026-04-24', '14:00:00', '14:30:00', 'completed', 'online', NULL, NULL, NULL, 'Paid online but not completed yet.', 1, '2026-04-21 08:04:00', '2026-04-24 22:11:59'),
(1026, 1006, 35, '2026-04-21', '15:00:00', '15:20:00', 'completed', 'cash', NULL, NULL, NULL, 'Pay cash on clinic and mark completed.', 1, '2026-04-21 08:05:00', '2026-04-21 08:05:00'),
(1027, 1007, 44, '2026-04-25', '09:45:00', '10:15:00', 'pending', 'cash', NULL, NULL, NULL, NULL, 0, '2026-04-21 08:06:00', '2026-04-21 08:06:00'),
(1028, 1008, 30, '2026-04-18', '10:30:00', '12:00:00', 'completed', 'online', NULL, NULL, NULL, 'Orthodontic treatment completed.', 1, '2026-04-21 08:07:00', '2026-04-21 08:07:00'),
(1029, 1009, 4, '2026-04-26', '11:30:00', '12:15:00', 'completed', 'online', NULL, NULL, NULL, 'Paid online, waiting for visit.', 1, '2026-04-21 08:08:00', '2026-04-26 12:26:59'),
(1030, 1010, 37, '2026-04-17', '13:30:00', '14:10:00', 'cancelled', 'online', 1010, 'Refund issued after cancellation.', '2026-04-17 14:30:00', NULL, 0, '2026-04-21 08:09:00', '2026-04-21 08:09:00'),
(1031, 1011, 1, '2026-04-27', '14:30:00', '15:30:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-21 08:10:00', '2026-04-27 00:16:03'),
(1032, 1012, 39, '2026-04-16', '15:30:00', '16:00:00', 'completed', 'cash', NULL, NULL, NULL, 'Completed after clinic payment.', 1, '2026-04-21 08:11:00', '2026-04-21 08:11:00'),
(1033, 1013, 35, '2026-04-28', '09:15:00', '09:35:00', 'confirmed', 'cash', NULL, NULL, NULL, 'To pay cash on clinic.', 0, '2026-04-21 08:12:00', '2026-04-21 08:12:00'),
(1034, 1014, 50, '2026-04-15', '10:15:00', '10:45:00', 'completed', 'online', NULL, NULL, NULL, 'Completed and certificate ready.', 1, '2026-04-21 08:13:00', '2026-04-21 08:13:00'),
(1035, 1015, 34, '2026-04-29', '11:15:00', '11:45:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-21 08:14:00', '2026-04-27 00:16:03'),
(1036, 1016, 37, '2026-04-14', '12:00:00', '12:40:00', 'cancelled', 'online', 1016, 'Patient cancelled before treatment.', '2026-04-13 17:15:00', NULL, 0, '2026-04-21 08:15:00', '2026-04-21 08:15:00'),
(1037, 1017, 39, '2026-04-30', '13:00:00', '13:30:00', 'completed', 'online', NULL, NULL, NULL, 'Paid online, not yet completed.', 1, '2026-04-21 08:16:00', '2026-05-20 09:56:59'),
(1038, 1018, 1, '2026-04-13', '14:00:00', '15:00:00', 'completed', 'cash', NULL, NULL, NULL, 'Cash payment received at clinic.', 1, '2026-04-21 08:17:00', '2026-04-21 08:17:00'),
(1039, 1019, 44, '2026-04-24', '15:00:00', '15:30:00', 'pending', 'cash', NULL, NULL, NULL, NULL, 0, '2026-04-21 08:18:00', '2026-04-21 08:18:00'),
(1040, 1020, 35, '2026-04-19', '16:00:00', '16:20:00', 'completed', 'online', NULL, NULL, NULL, 'Paid online and completed.', 1, '2026-04-21 08:19:00', '2026-04-21 08:19:00'),
(1041, 1001, 39, '2026-04-22', '09:30:00', '10:00:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-22 08:00:00', '2026-04-27 00:16:03'),
(1042, 1001, 37, '2026-04-10', '10:30:00', '11:10:00', 'cancel_requested', 'online', NULL, 'Patient requested cancellation after online payment.', '2026-04-21 12:00:00', NULL, 0, '2026-04-22 08:01:00', '2026-04-22 08:01:00'),
(1043, 1001, 34, '2026-04-01', '14:00:00', '14:30:00', 'completed', 'online', NULL, NULL, NULL, 'Completed online-paid treatment.', 1, '2026-04-22 08:02:00', '2026-04-22 08:02:00'),
(1044, 1002, 39, '2026-04-23', '09:30:00', '10:00:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-22 08:00:00', '2026-04-27 00:16:03'),
(1045, 1002, 37, '2026-04-11', '10:30:00', '11:10:00', 'completed', 'online', NULL, NULL, NULL, 'Paid online and waiting for visit.', 1, '2026-04-22 08:01:00', '2026-04-24 22:11:59'),
(1046, 1002, 39, '2026-04-02', '14:00:00', '14:30:00', 'completed', 'cash', NULL, NULL, NULL, 'Completed after cash payment at clinic.', 1, '2026-04-22 08:02:00', '2026-04-22 08:02:00'),
(1047, 1003, 39, '2026-04-24', '09:30:00', '10:00:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-22 08:00:00', '2026-04-27 00:16:03'),
(1048, 1003, 35, '2026-04-12', '10:30:00', '11:00:00', 'confirmed', 'cash', NULL, NULL, NULL, 'Cash payment will be collected at clinic.', 0, '2026-04-22 08:01:00', '2026-04-22 08:01:00'),
(1049, 1003, 34, '2026-04-03', '14:00:00', '14:30:00', 'completed', 'online', NULL, NULL, NULL, 'Completed online-paid treatment.', 1, '2026-04-22 08:02:00', '2026-04-22 08:02:00'),
(1050, 1004, 39, '2026-04-25', '09:30:00', '10:00:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-22 08:00:00', '2026-04-27 00:16:03'),
(1051, 1004, 37, '2026-04-13', '10:30:00', '11:10:00', 'completed', 'online', NULL, NULL, NULL, 'Paid online and waiting for visit.', 1, '2026-04-22 08:01:00', '2026-04-24 22:11:59'),
(1052, 1004, 39, '2026-04-04', '14:00:00', '14:30:00', 'completed', 'cash', NULL, NULL, NULL, 'Completed after cash payment at clinic.', 1, '2026-04-22 08:02:00', '2026-04-22 08:02:00'),
(1053, 1005, 39, '2026-04-26', '09:30:00', '10:00:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-22 08:00:00', '2026-04-27 00:16:03'),
(1054, 1005, 34, '2026-04-14', '10:30:00', '11:00:00', 'cancelled', 'online', 1005, 'Cancelled before treatment due to change of plan.', '2026-04-21 16:00:00', NULL, 0, '2026-04-22 08:01:00', '2026-04-22 08:01:00'),
(1055, 1005, 34, '2026-04-05', '14:00:00', '14:30:00', 'completed', 'online', NULL, NULL, NULL, 'Completed online-paid treatment.', 1, '2026-04-22 08:02:00', '2026-04-22 08:02:00'),
(1056, 1006, 39, '2026-04-27', '09:30:00', '10:00:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-22 08:00:00', '2026-04-27 00:16:03'),
(1057, 1006, 37, '2026-04-15', '10:30:00', '11:10:00', 'cancel_requested', 'online', NULL, 'Patient requested cancellation after online payment.', '2026-04-21 12:00:00', NULL, 0, '2026-04-22 08:01:00', '2026-04-22 08:01:00'),
(1058, 1006, 39, '2026-04-06', '14:00:00', '14:30:00', 'completed', 'cash', NULL, NULL, NULL, 'Completed after cash payment at clinic.', 1, '2026-04-22 08:02:00', '2026-04-22 08:02:00'),
(1059, 1007, 39, '2026-04-28', '09:30:00', '10:00:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-22 08:00:00', '2026-04-27 00:16:03'),
(1060, 1007, 35, '2026-04-16', '10:30:00', '11:00:00', 'confirmed', 'cash', NULL, NULL, NULL, 'Cash payment will be collected at clinic.', 0, '2026-04-22 08:01:00', '2026-04-22 08:01:00'),
(1061, 1007, 34, '2026-04-07', '14:00:00', '14:30:00', 'completed', 'online', NULL, NULL, NULL, 'Completed online-paid treatment.', 1, '2026-04-22 08:02:00', '2026-04-22 08:02:00'),
(1062, 1008, 39, '2026-04-29', '09:30:00', '10:00:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-22 08:00:00', '2026-04-27 00:16:03'),
(1063, 1008, 37, '2026-04-17', '10:30:00', '11:10:00', 'completed', 'online', NULL, NULL, NULL, 'Paid online and waiting for visit.', 1, '2026-04-22 08:01:00', '2026-04-24 22:11:59'),
(1064, 1008, 39, '2026-04-08', '14:00:00', '14:30:00', 'completed', 'cash', NULL, NULL, NULL, 'Completed after cash payment at clinic.', 1, '2026-04-22 08:02:00', '2026-04-22 08:02:00'),
(1065, 1009, 39, '2026-04-30', '09:30:00', '10:00:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-22 08:00:00', '2026-04-27 00:16:03'),
(1066, 1009, 34, '2026-04-18', '10:30:00', '11:00:00', 'cancelled', 'online', 1009, 'Cancelled before treatment due to change of plan.', '2026-04-21 16:00:00', NULL, 0, '2026-04-22 08:01:00', '2026-04-22 08:01:00'),
(1067, 1009, 34, '2026-04-09', '14:00:00', '14:30:00', 'completed', 'online', NULL, NULL, NULL, 'Completed online-paid treatment.', 1, '2026-04-22 08:02:00', '2026-04-22 08:02:00'),
(1068, 1010, 39, '2026-05-01', '09:30:00', '10:00:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-22 08:00:00', '2026-04-27 00:16:03'),
(1069, 1010, 37, '2026-04-19', '10:30:00', '11:10:00', 'completed', 'online', NULL, NULL, NULL, 'Paid online and waiting for visit.', 1, '2026-04-22 08:01:00', '2026-04-24 22:11:59'),
(1070, 1010, 39, '2026-04-20', '14:00:00', '14:30:00', 'completed', 'cash', NULL, NULL, NULL, 'Completed after cash payment at clinic.', 1, '2026-04-22 08:02:00', '2026-04-22 08:02:00'),
(1071, 1011, 39, '2026-04-22', '09:30:00', '10:00:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-22 08:00:00', '2026-04-27 00:16:03'),
(1072, 1011, 37, '2026-04-10', '10:30:00', '11:10:00', 'cancel_requested', 'online', NULL, 'Patient requested cancellation after online payment.', '2026-04-21 12:00:00', NULL, 0, '2026-04-22 08:01:00', '2026-04-22 08:01:00'),
(1073, 1011, 34, '2026-04-01', '14:00:00', '14:30:00', 'completed', 'online', NULL, NULL, NULL, 'Completed online-paid treatment.', 1, '2026-04-22 08:02:00', '2026-04-22 08:02:00'),
(1074, 1012, 39, '2026-04-23', '09:30:00', '10:00:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-22 08:00:00', '2026-04-27 00:16:03'),
(1075, 1012, 37, '2026-04-11', '10:30:00', '11:10:00', 'completed', 'online', NULL, NULL, NULL, 'Paid online and waiting for visit.', 1, '2026-04-22 08:01:00', '2026-04-24 22:11:59'),
(1076, 1012, 39, '2026-04-02', '14:00:00', '14:30:00', 'completed', 'cash', NULL, NULL, NULL, 'Completed after cash payment at clinic.', 1, '2026-04-22 08:02:00', '2026-04-22 08:02:00'),
(1077, 1013, 39, '2026-04-24', '09:30:00', '10:00:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-22 08:00:00', '2026-04-27 00:16:03'),
(1078, 1013, 34, '2026-04-12', '10:30:00', '11:00:00', 'cancelled', 'online', 1013, 'Cancelled before treatment due to change of plan.', '2026-04-21 16:00:00', NULL, 0, '2026-04-22 08:01:00', '2026-04-22 08:01:00'),
(1079, 1013, 34, '2026-04-03', '14:00:00', '14:30:00', 'completed', 'online', NULL, NULL, NULL, 'Completed online-paid treatment.', 1, '2026-04-22 08:02:00', '2026-04-22 08:02:00'),
(1080, 1014, 39, '2026-04-25', '09:30:00', '10:00:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-22 08:00:00', '2026-04-27 00:16:03'),
(1081, 1014, 37, '2026-04-13', '10:30:00', '11:10:00', 'completed', 'online', NULL, NULL, NULL, 'Paid online and waiting for visit.', 1, '2026-04-22 08:01:00', '2026-04-24 22:11:59'),
(1082, 1014, 39, '2026-04-04', '14:00:00', '14:30:00', 'completed', 'cash', NULL, NULL, NULL, 'Completed after cash payment at clinic.', 1, '2026-04-22 08:02:00', '2026-04-22 08:02:00'),
(1083, 1015, 39, '2026-04-26', '09:30:00', '10:00:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-22 08:00:00', '2026-04-27 00:16:03'),
(1084, 1015, 35, '2026-04-14', '10:30:00', '11:00:00', 'confirmed', 'cash', NULL, NULL, NULL, 'Cash payment will be collected at clinic.', 0, '2026-04-22 08:01:00', '2026-04-22 08:01:00'),
(1085, 1015, 34, '2026-04-05', '14:00:00', '14:30:00', 'completed', 'online', NULL, NULL, NULL, 'Completed online-paid treatment.', 1, '2026-04-22 08:02:00', '2026-04-22 08:02:00'),
(1086, 1016, 39, '2026-04-27', '09:30:00', '10:00:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-22 08:00:00', '2026-04-27 00:16:03'),
(1087, 1016, 37, '2026-04-15', '10:30:00', '11:10:00', 'cancel_requested', 'online', NULL, 'Patient requested cancellation after online payment.', '2026-04-21 12:00:00', NULL, 0, '2026-04-22 08:01:00', '2026-04-22 08:01:00'),
(1088, 1016, 39, '2026-04-06', '14:00:00', '14:30:00', 'completed', 'cash', NULL, NULL, NULL, 'Completed after cash payment at clinic.', 1, '2026-04-22 08:02:00', '2026-04-22 08:02:00'),
(1089, 1017, 39, '2026-04-28', '09:30:00', '10:00:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-22 08:00:00', '2026-04-27 00:16:03'),
(1090, 1017, 34, '2026-04-16', '10:30:00', '11:00:00', 'cancelled', 'online', 1017, 'Cancelled before treatment due to change of plan.', '2026-04-21 16:00:00', NULL, 0, '2026-04-22 08:01:00', '2026-04-22 08:01:00'),
(1091, 1017, 34, '2026-04-07', '14:00:00', '14:30:00', 'completed', 'online', NULL, NULL, NULL, 'Completed online-paid treatment.', 1, '2026-04-22 08:02:00', '2026-04-22 08:02:00'),
(1092, 1018, 39, '2026-04-29', '09:30:00', '10:00:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-22 08:00:00', '2026-04-27 00:16:03'),
(1093, 1018, 37, '2026-04-17', '10:30:00', '11:10:00', 'completed', 'online', NULL, NULL, NULL, 'Paid online and waiting for visit.', 1, '2026-04-22 08:01:00', '2026-04-24 22:11:59'),
(1094, 1018, 39, '2026-04-08', '14:00:00', '14:30:00', 'completed', 'cash', NULL, NULL, NULL, 'Completed after cash payment at clinic.', 1, '2026-04-22 08:02:00', '2026-04-22 08:02:00'),
(1095, 1019, 39, '2026-04-30', '09:30:00', '10:00:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-22 08:00:00', '2026-04-27 00:16:03'),
(1096, 1019, 35, '2026-04-18', '10:30:00', '11:00:00', 'confirmed', 'cash', NULL, NULL, NULL, 'Cash payment will be collected at clinic.', 0, '2026-04-22 08:01:00', '2026-04-22 08:01:00'),
(1097, 1019, 34, '2026-04-09', '14:00:00', '14:30:00', 'completed', 'online', NULL, NULL, NULL, 'Completed online-paid treatment.', 1, '2026-04-22 08:02:00', '2026-04-22 08:02:00'),
(1098, 1020, 39, '2026-05-01', '09:30:00', '10:00:00', 'completed', 'online', NULL, NULL, NULL, NULL, 1, '2026-04-22 08:00:00', '2026-05-20 09:56:59'),
(1099, 1020, 37, '2026-04-19', '10:30:00', '11:10:00', 'completed', 'online', NULL, NULL, NULL, 'Paid online and waiting for visit.', 1, '2026-04-22 08:01:00', '2026-04-24 22:11:59'),
(1100, 1020, 39, '2026-04-20', '14:00:00', '14:30:00', 'completed', 'cash', NULL, NULL, NULL, 'Completed after cash payment at clinic.', 1, '2026-04-22 08:02:00', '2026-04-22 08:02:00'),
(1101, 3, 37, '2026-04-27', '10:15:00', '10:55:00', 'completed', 'online', NULL, NULL, NULL, NULL, 1, '2026-04-24 22:09:55', '2026-04-27 10:56:59'),
(1102, 3, 37, '2026-04-27', '11:00:00', '11:40:00', 'completed', 'online', NULL, NULL, NULL, NULL, 1, '2026-04-25 11:01:45', '2026-04-27 12:56:24'),
(1103, 3, 37, '2026-04-27', '13:30:00', '14:10:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-25 11:11:12', '2026-04-27 00:16:03'),
(1104, 3, 49, '2026-05-04', '09:30:00', '09:45:00', 'pending', 'cash', NULL, NULL, NULL, NULL, 0, '2026-04-26 20:54:30', '2026-04-26 20:54:30'),
(1105, 3, 35, '2026-05-04', '10:15:00', '10:35:00', 'pending', 'cash', NULL, NULL, NULL, NULL, 0, '2026-04-26 20:56:28', '2026-04-26 20:56:28'),
(1106, 1022, 37, '2026-04-30', '14:30:00', '15:10:00', 'pending', 'cash', NULL, NULL, NULL, NULL, 0, '2026-04-27 14:40:43', '2026-04-27 14:40:43'),
(1107, 3, 36, '2026-04-28', '09:45:00', '11:15:00', 'cancelled', 'online', NULL, 'this schedule is not available anymore. Please book again', NULL, NULL, 0, '2026-04-27 14:47:28', '2026-04-27 14:49:32'),
(1108, 1021, 37, '2026-04-28', '09:45:00', '10:25:00', 'cancelled', 'online', NULL, 'this schedule is not available anymore. Please book again', NULL, NULL, 0, '2026-04-27 14:49:32', '2026-04-27 14:49:43'),
(1109, 3, 36, '2026-04-28', '10:15:00', '11:45:00', 'cancelled', 'online', NULL, 'Payment not completed within the time limit', NULL, NULL, 0, '2026-04-27 14:49:43', '2026-04-28 06:55:06'),
(1110, 1024, 37, '2026-04-29', '14:30:00', '15:10:00', 'pending', 'cash', NULL, NULL, NULL, NULL, 0, '2026-04-27 14:59:04', '2026-04-27 14:59:04'),
(1111, 1021, 36, '2026-04-29', '15:15:00', '16:45:00', 'cancel_requested', 'online', NULL, 'no money', NULL, NULL, 0, '2026-04-27 15:10:52', '2026-04-27 15:11:54'),
(1112, 1023, 36, '2026-04-30', '09:30:00', '11:00:00', 'pending', 'cash', NULL, NULL, NULL, NULL, 0, '2026-04-27 15:19:59', '2026-04-27 15:19:59'),
(1113, 1023, 36, '2026-04-30', '15:15:00', '16:45:00', 'cancelled', 'online', NULL, 'this schedule is not available anymore. Please book again', NULL, NULL, 0, '2026-04-27 15:20:54', '2026-04-27 15:21:53'),
(1114, 1021, 36, '2026-04-30', '15:15:00', '16:45:00', 'pending', 'cash', NULL, NULL, NULL, NULL, 0, '2026-04-27 15:21:53', '2026-04-27 15:21:53'),
(1115, 1023, 36, '2026-05-04', '13:30:00', '15:00:00', 'completed', 'online', NULL, NULL, NULL, NULL, 1, '2026-04-27 15:22:55', '2026-05-20 09:56:59'),
(1116, 1025, 36, '2026-05-05', '09:30:00', '11:00:00', 'cancel_requested', 'online', NULL, 'dfghjhyhrgdg', NULL, NULL, 0, '2026-04-28 10:55:43', '2026-04-28 11:00:20'),
(1117, 1027, 15, '2026-07-18', '11:15:00', '12:00:00', 'cancel_requested', 'online', NULL, 'Nabuslot akong bulsa', NULL, NULL, 0, '2026-05-20 10:03:27', '2026-05-20 10:06:56');

-- --------------------------------------------------------

--
-- Table structure for table `blocked_slots`
--

CREATE TABLE `blocked_slots` (
  `id` int(10) UNSIGNED NOT NULL,
  `blocked_date` date NOT NULL,
  `start_time` time DEFAULT NULL COMMENT 'NULL = whole day blocked',
  `end_time` time DEFAULT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `created_by` int(10) UNSIGNED NOT NULL COMMENT 'admin user id',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `blocked_slots`
--

INSERT INTO `blocked_slots` (`id`, `blocked_date`, `start_time`, `end_time`, `reason`, `created_by`, `created_at`) VALUES
(1, '2026-04-25', '09:00:00', '12:00:00', 'Dentist continuing education seminar', 1, '2026-04-20 08:00:00'),
(3, '2026-05-01', NULL, NULL, 'Clinic closed - Labor Day', 1, '2026-04-20 08:00:00'),
(4, '2026-04-28', '12:00:00', '13:00:00', 'Lunch break', 1, '2026-04-20 08:00:00'),
(5, '2026-04-29', '12:00:00', '13:00:00', 'Lunch break', 1, '2026-04-20 08:00:00'),
(6, '2026-04-25', '09:00:00', '12:00:00', 'Dentist continuing education seminar', 1, '2026-04-20 08:00:00'),
(8, '2026-05-01', NULL, NULL, 'Clinic closed - Labor Day', 1, '2026-04-20 08:00:00'),
(9, '2026-04-28', '12:00:00', '13:00:00', 'Lunch break', 1, '2026-04-20 08:00:00'),
(10, '2026-04-29', '12:00:00', '13:00:00', 'Lunch break', 1, '2026-04-20 08:00:00'),
(11, '2026-04-25', '09:00:00', '12:00:00', 'Dentist continuing education seminar', 1, '2026-04-20 08:00:00'),
(12, '2026-04-26', NULL, NULL, 'Clinic closed - Holy Week', 1, '2026-04-20 08:00:00'),
(13, '2026-05-01', NULL, NULL, 'Clinic closed - Labor Day', 1, '2026-04-20 08:00:00'),
(14, '2026-04-28', '12:00:00', '13:00:00', 'Lunch break', 1, '2026-04-20 08:00:00'),
(15, '2026-04-29', '12:00:00', '13:00:00', 'Lunch break', 1, '2026-04-20 08:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `csrf_tokens`
--

CREATE TABLE `csrf_tokens` (
  `id` int(10) UNSIGNED NOT NULL,
  `session_id` varchar(128) NOT NULL,
  `token` varchar(128) NOT NULL,
  `expires_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `email_verifications`
--

CREATE TABLE `email_verifications` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `token` varchar(128) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `faqs`
--

CREATE TABLE `faqs` (
  `id` int(10) UNSIGNED NOT NULL,
  `question` text NOT NULL,
  `answer` text NOT NULL,
  `sort_order` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `is_visible` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `faqs`
--

INSERT INTO `faqs` (`id`, `question`, `answer`, `sort_order`, `is_visible`, `created_at`) VALUES
(1, 'How do I book an appointment?', 'Register or log in to your account, go to Book Appointment, select your desired service, pick an available date and time, and choose your payment method.', 1, 1, '2026-03-20 15:50:42'),
(2, 'What payment methods are accepted?', 'We accept GCash and BDO Bank Transfer via online payment (full payment required in advance), or Cash upon your visit to the clinic.', 2, 1, '2026-03-20 15:50:42'),
(3, 'Can I cancel my appointment?', 'Yes. You may cancel a Pending appointment from your dashboard. Please provide a reason for cancellation. The time slot will automatically become available again.', 3, 1, '2026-03-20 15:50:42'),
(4, 'How will I receive my medical certificate?', 'Once your appointment is marked as Completed, a printable medical certificate will automatically appear in your dashboard.', 4, 1, '2026-03-20 15:50:42'),
(5, 'Is my personal and medical information secure?', 'Yes. All data is protected with industry-standard security practices including encrypted passwords and secure sessions.', 5, 1, '2026-03-20 15:50:42');

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(10) UNSIGNED NOT NULL,
  `email` varchar(180) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `attempted_at` datetime NOT NULL DEFAULT current_timestamp(),
  `success` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `login_attempts`
--

INSERT INTO `login_attempts` (`id`, `email`, `ip_address`, `attempted_at`, `success`) VALUES
(159, 'cjhocelkim@gmail.com', '2001:fd8:c340:2b00:9dce:81a9:7501:31f1', '2026-05-20 09:58:37', 1);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `type` varchar(60) NOT NULL COMMENT 'booking_confirmed, reminder_24h, cancellation, etc.',
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `email_sent` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `type`, `title`, `message`, `is_read`, `email_sent`, `created_at`) VALUES
(291, 3, 'reminder_24h', 'Appointment Reminder', 'Your appointment for Dental Veneers (Composite) is tomorrow at 9:30 AM. Please arrive 15 minutes early.', 1, 1, '2026-03-30 00:00:00'),
(292, 3, 'reminder_24h', 'Appointment Reminder', 'Your appointment for Dental Veneers (Composite) is tomorrow at 9:30 AM. Please arrive 15 minutes early.', 1, 1, '2026-04-07 00:00:00'),
(418, 1, 'new_booking', 'New Appointment', 'New booking from Anna Reyes: Teeth Whitening (Take-Home Kit) on April 28, 2026 at 9:30 AM.', 0, 0, '2026-04-20 08:20:00'),
(419, 1, 'new_booking', 'New Appointment', 'New booking from Anna Reyes: Dental Veneers (Composite) on April 23, 2026 at 9:30 AM.', 0, 0, '2026-04-21 08:00:00'),
(420, 1, 'new_booking', 'New Appointment', 'New booking from Anna Reyes: Smile Makeover Consultation on April 22, 2026 at 9:30 AM.', 0, 0, '2026-04-22 08:00:00'),
(421, 1, 'new_booking', 'New Appointment', 'New booking from Anna Reyes: Dental Veneers (Composite) on April 10, 2026 at 10:30 AM.', 0, 0, '2026-04-22 08:01:00'),
(422, 1, 'new_booking', 'New Appointment', 'New booking from Anna Reyes: Teeth Whitening (In-Office) on April 1, 2026 at 2:00 PM.', 0, 0, '2026-04-22 08:02:00'),
(423, 1, 'new_booking', 'New Appointment', 'New booking from Ben Cruz: Oral Prophylaxis (Regular Cleaning) on April 29, 2026 at 10:00 AM.', 0, 0, '2026-04-20 08:21:00'),
(424, 1, 'new_booking', 'New Appointment', 'New booking from Ben Cruz: Oral Prophylaxis (Regular Cleaning) on April 22, 2026 at 10:00 AM.', 0, 0, '2026-04-21 08:01:00'),
(425, 1, 'new_booking', 'New Appointment', 'New booking from Ben Cruz: Smile Makeover Consultation on April 23, 2026 at 9:30 AM.', 0, 0, '2026-04-22 08:00:00'),
(426, 1, 'new_booking', 'New Appointment', 'New booking from Ben Cruz: Dental Veneers (Composite) on April 11, 2026 at 10:30 AM.', 0, 0, '2026-04-22 08:01:00'),
(427, 1, 'new_booking', 'New Appointment', 'New booking from Ben Cruz: Smile Makeover Consultation on April 2, 2026 at 2:00 PM.', 0, 0, '2026-04-22 08:02:00'),
(428, 1, 'new_booking', 'New Appointment', 'New booking from Cara Santos: Dental Veneers (Composite) on April 30, 2026 at 11:00 AM.', 0, 0, '2026-04-20 08:22:00'),
(429, 1, 'new_booking', 'New Appointment', 'New booking from Cara Santos: Teeth Whitening (In-Office) on April 20, 2026 at 11:00 AM.', 0, 0, '2026-04-21 08:02:00'),
(430, 1, 'new_booking', 'New Appointment', 'New booking from Cara Santos: Smile Makeover Consultation on April 24, 2026 at 9:30 AM.', 0, 0, '2026-04-22 08:00:00'),
(431, 1, 'new_booking', 'New Appointment', 'New booking from Cara Santos: Teeth Whitening (Take-Home Kit) on April 12, 2026 at 10:30 AM.', 0, 0, '2026-04-22 08:01:00'),
(432, 1, 'new_booking', 'New Appointment', 'New booking from Cara Santos: Teeth Whitening (In-Office) on April 3, 2026 at 2:00 PM.', 0, 0, '2026-04-22 08:02:00'),
(433, 1, 'new_booking', 'New Appointment', 'New booking from Dylan Garcia: Teeth Whitening (In-Office) on April 18, 2026 at 9:00 AM.', 0, 0, '2026-04-20 08:23:00'),
(434, 1, 'new_booking', 'New Appointment', 'New booking from Dylan Garcia: Comprehensive Oral Examination on April 19, 2026 at 1:00 PM.', 0, 0, '2026-04-21 08:03:00'),
(435, 1, 'new_booking', 'New Appointment', 'New booking from Dylan Garcia: Smile Makeover Consultation on April 25, 2026 at 9:30 AM.', 0, 0, '2026-04-22 08:00:00'),
(436, 1, 'new_booking', 'New Appointment', 'New booking from Dylan Garcia: Dental Veneers (Composite) on April 13, 2026 at 10:30 AM.', 0, 0, '2026-04-22 08:01:00'),
(437, 1, 'new_booking', 'New Appointment', 'New booking from Dylan Garcia: Smile Makeover Consultation on April 4, 2026 at 2:00 PM.', 0, 0, '2026-04-22 08:02:00'),
(438, 1, 'new_booking', 'New Appointment', 'New booking from Ella Mendoza: Comprehensive Oral Examination on April 14, 2026 at 1:00 PM.', 0, 0, '2026-04-20 08:24:00'),
(439, 1, 'new_booking', 'New Appointment', 'New booking from Ella Mendoza: Smile Makeover Consultation on April 24, 2026 at 2:00 PM.', 0, 0, '2026-04-21 08:04:00'),
(440, 1, 'new_booking', 'New Appointment', 'New booking from Ella Mendoza: Smile Makeover Consultation on April 26, 2026 at 9:30 AM.', 0, 0, '2026-04-22 08:00:00'),
(441, 1, 'new_booking', 'New Appointment', 'New booking from Ella Mendoza: Teeth Whitening (In-Office) on April 14, 2026 at 10:30 AM.', 0, 0, '2026-04-22 08:01:00'),
(442, 1, 'new_booking', 'New Appointment', 'New booking from Ella Mendoza: Teeth Whitening (In-Office) on April 5, 2026 at 2:00 PM.', 0, 0, '2026-04-22 08:02:00'),
(443, 1, 'new_booking', 'New Appointment', 'New booking from Finn Lopez: Smile Makeover Consultation on April 16, 2026 at 2:00 PM.', 0, 0, '2026-04-20 08:25:00'),
(444, 1, 'new_booking', 'New Appointment', 'New booking from Finn Lopez: Teeth Whitening (Take-Home Kit) on April 21, 2026 at 3:00 PM.', 0, 0, '2026-04-21 08:05:00'),
(445, 1, 'new_booking', 'New Appointment', 'New booking from Finn Lopez: Smile Makeover Consultation on April 27, 2026 at 9:30 AM.', 0, 0, '2026-04-22 08:00:00'),
(446, 1, 'new_booking', 'New Appointment', 'New booking from Finn Lopez: Dental Veneers (Composite) on April 15, 2026 at 10:30 AM.', 0, 0, '2026-04-22 08:01:00'),
(447, 1, 'new_booking', 'New Appointment', 'New booking from Finn Lopez: Smile Makeover Consultation on April 6, 2026 at 2:00 PM.', 0, 0, '2026-04-22 08:02:00'),
(448, 1, 'new_booking', 'New Appointment', 'New booking from Grace Torres: Metal Braces (Full Arch) on April 27, 2026 at 3:00 PM.', 0, 0, '2026-04-20 08:26:00'),
(449, 1, 'new_booking', 'New Appointment', 'New booking from Grace Torres: Dental Implant Consultation on April 25, 2026 at 9:45 AM.', 0, 0, '2026-04-21 08:06:00'),
(450, 1, 'new_booking', 'New Appointment', 'New booking from Grace Torres: Smile Makeover Consultation on April 28, 2026 at 9:30 AM.', 0, 0, '2026-04-22 08:00:00'),
(451, 1, 'new_booking', 'New Appointment', 'New booking from Grace Torres: Teeth Whitening (Take-Home Kit) on April 16, 2026 at 10:30 AM.', 0, 0, '2026-04-22 08:01:00'),
(452, 1, 'new_booking', 'New Appointment', 'New booking from Grace Torres: Teeth Whitening (In-Office) on April 7, 2026 at 2:00 PM.', 0, 0, '2026-04-22 08:02:00'),
(453, 1, 'new_booking', 'New Appointment', 'New booking from Hugo Navarro: Dental Implant Consultation on April 26, 2026 at 9:15 AM.', 0, 0, '2026-04-20 08:27:00'),
(454, 1, 'new_booking', 'New Appointment', 'New booking from Hugo Navarro: Metal Braces (Full Arch) on April 18, 2026 at 10:30 AM.', 0, 0, '2026-04-21 08:07:00'),
(455, 1, 'new_booking', 'New Appointment', 'New booking from Hugo Navarro: Smile Makeover Consultation on April 29, 2026 at 9:30 AM.', 0, 0, '2026-04-22 08:00:00'),
(456, 1, 'new_booking', 'New Appointment', 'New booking from Hugo Navarro: Dental Veneers (Composite) on April 17, 2026 at 10:30 AM.', 0, 0, '2026-04-22 08:01:00'),
(457, 1, 'new_booking', 'New Appointment', 'New booking from Hugo Navarro: Smile Makeover Consultation on April 8, 2026 at 2:00 PM.', 0, 0, '2026-04-22 08:02:00'),
(458, 1, 'new_booking', 'New Appointment', 'New booking from Ivy Navarro: Teeth Whitening (Take-Home Kit) on April 12, 2026 at 10:30 AM.', 0, 0, '2026-04-20 08:28:00'),
(459, 1, 'new_booking', 'New Appointment', 'New booking from Ivy Navarro: Dental Sealants on April 26, 2026 at 11:30 AM.', 0, 0, '2026-04-21 08:08:00'),
(460, 1, 'new_booking', 'New Appointment', 'New booking from Ivy Navarro: Smile Makeover Consultation on April 30, 2026 at 9:30 AM.', 0, 0, '2026-04-22 08:00:00'),
(461, 1, 'new_booking', 'New Appointment', 'New booking from Ivy Navarro: Teeth Whitening (In-Office) on April 18, 2026 at 10:30 AM.', 0, 0, '2026-04-22 08:01:00'),
(462, 1, 'new_booking', 'New Appointment', 'New booking from Ivy Navarro: Teeth Whitening (In-Office) on April 9, 2026 at 2:00 PM.', 0, 0, '2026-04-22 08:02:00'),
(463, 1, 'new_booking', 'New Appointment', 'New booking from Jules Fernandez: Dental Sealants on April 10, 2026 at 11:30 AM.', 0, 0, '2026-04-20 08:29:00'),
(464, 1, 'new_booking', 'New Appointment', 'New booking from Jules Fernandez: Dental Veneers (Composite) on April 17, 2026 at 1:30 PM.', 0, 0, '2026-04-21 08:09:00'),
(465, 1, 'new_booking', 'New Appointment', 'New booking from Jules Fernandez: Smile Makeover Consultation on May 1, 2026 at 9:30 AM.', 0, 0, '2026-04-22 08:00:00'),
(466, 1, 'new_booking', 'New Appointment', 'New booking from Jules Fernandez: Dental Veneers (Composite) on April 19, 2026 at 10:30 AM.', 0, 0, '2026-04-22 08:01:00'),
(467, 1, 'new_booking', 'New Appointment', 'New booking from Jules Fernandez: Smile Makeover Consultation on April 20, 2026 at 2:00 PM.', 0, 0, '2026-04-22 08:02:00'),
(468, 1, 'new_booking', 'New Appointment', 'New booking from Kara Lim: Dental Veneers (Composite) on April 29, 2026 at 1:30 PM.', 0, 0, '2026-04-20 08:30:00'),
(469, 1, 'new_booking', 'New Appointment', 'New booking from Kara Lim: Oral Prophylaxis (Regular Cleaning) on April 27, 2026 at 2:30 PM.', 0, 0, '2026-04-21 08:10:00'),
(470, 1, 'new_booking', 'New Appointment', 'New booking from Kara Lim: Smile Makeover Consultation on April 22, 2026 at 9:30 AM.', 0, 0, '2026-04-22 08:00:00'),
(471, 1, 'new_booking', 'New Appointment', 'New booking from Kara Lim: Dental Veneers (Composite) on April 10, 2026 at 10:30 AM.', 0, 0, '2026-04-22 08:01:00'),
(472, 1, 'new_booking', 'New Appointment', 'New booking from Kara Lim: Teeth Whitening (In-Office) on April 1, 2026 at 2:00 PM.', 0, 0, '2026-04-22 08:02:00'),
(473, 1, 'new_booking', 'New Appointment', 'New booking from Leo Paz: Smile Makeover Consultation on April 15, 2026 at 2:30 PM.', 0, 0, '2026-04-20 08:31:00'),
(474, 1, 'new_booking', 'New Appointment', 'New booking from Leo Paz: Smile Makeover Consultation on April 16, 2026 at 3:30 PM.', 0, 0, '2026-04-21 08:11:00'),
(475, 1, 'new_booking', 'New Appointment', 'New booking from Leo Paz: Smile Makeover Consultation on April 23, 2026 at 9:30 AM.', 0, 0, '2026-04-22 08:00:00'),
(476, 1, 'new_booking', 'New Appointment', 'New booking from Leo Paz: Dental Veneers (Composite) on April 11, 2026 at 10:30 AM.', 0, 0, '2026-04-22 08:01:00'),
(477, 1, 'new_booking', 'New Appointment', 'New booking from Leo Paz: Smile Makeover Consultation on April 2, 2026 at 2:00 PM.', 0, 0, '2026-04-22 08:02:00'),
(478, 1, 'new_booking', 'New Appointment', 'New booking from Mia Dizon: Oral Prophylaxis (Regular Cleaning) on April 24, 2026 at 3:30 PM.', 0, 0, '2026-04-20 08:32:00'),
(479, 1, 'new_booking', 'New Appointment', 'New booking from Mia Dizon: Teeth Whitening (Take-Home Kit) on April 28, 2026 at 9:15 AM.', 0, 0, '2026-04-21 08:12:00'),
(480, 1, 'new_booking', 'New Appointment', 'New booking from Mia Dizon: Smile Makeover Consultation on April 24, 2026 at 9:30 AM.', 0, 0, '2026-04-22 08:00:00'),
(481, 1, 'new_booking', 'New Appointment', 'New booking from Mia Dizon: Teeth Whitening (In-Office) on April 12, 2026 at 10:30 AM.', 0, 0, '2026-04-22 08:01:00'),
(482, 1, 'new_booking', 'New Appointment', 'New booking from Mia Dizon: Teeth Whitening (In-Office) on April 3, 2026 at 2:00 PM.', 0, 0, '2026-04-22 08:02:00'),
(483, 1, 'new_booking', 'New Appointment', 'New booking from Noah Diaz: Teeth Whitening (In-Office) on April 28, 2026 at 4:00 PM.', 0, 0, '2026-04-20 08:33:00'),
(484, 1, 'new_booking', 'New Appointment', 'New booking from Noah Diaz: Comprehensive Oral Examination on April 15, 2026 at 10:15 AM.', 0, 0, '2026-04-21 08:13:00'),
(485, 1, 'new_booking', 'New Appointment', 'New booking from Noah Diaz: Smile Makeover Consultation on April 25, 2026 at 9:30 AM.', 0, 0, '2026-04-22 08:00:00'),
(486, 1, 'new_booking', 'New Appointment', 'New booking from Noah Diaz: Dental Veneers (Composite) on April 13, 2026 at 10:30 AM.', 0, 0, '2026-04-22 08:01:00'),
(487, 1, 'new_booking', 'New Appointment', 'New booking from Noah Diaz: Smile Makeover Consultation on April 4, 2026 at 2:00 PM.', 0, 0, '2026-04-22 08:02:00'),
(488, 1, 'new_booking', 'New Appointment', 'New booking from Owen Quinto: Teeth Whitening (Take-Home Kit) on April 17, 2026 at 9:45 AM.', 0, 0, '2026-04-20 08:34:00'),
(489, 1, 'new_booking', 'New Appointment', 'New booking from Owen Quinto: Teeth Whitening (In-Office) on April 29, 2026 at 11:15 AM.', 0, 0, '2026-04-21 08:14:00'),
(490, 1, 'new_booking', 'New Appointment', 'New booking from Owen Quinto: Smile Makeover Consultation on April 26, 2026 at 9:30 AM.', 0, 0, '2026-04-22 08:00:00'),
(491, 1, 'new_booking', 'New Appointment', 'New booking from Owen Quinto: Teeth Whitening (Take-Home Kit) on April 14, 2026 at 10:30 AM.', 0, 0, '2026-04-22 08:01:00'),
(492, 1, 'new_booking', 'New Appointment', 'New booking from Owen Quinto: Teeth Whitening (In-Office) on April 5, 2026 at 2:00 PM.', 0, 0, '2026-04-22 08:02:00'),
(493, 1, 'new_booking', 'New Appointment', 'New booking from Pia Rivera: Dental Veneers (Composite) on April 13, 2026 at 10:15 AM.', 0, 0, '2026-04-20 08:35:00'),
(494, 1, 'new_booking', 'New Appointment', 'New booking from Pia Rivera: Dental Veneers (Composite) on April 14, 2026 at 12:00 PM.', 0, 0, '2026-04-21 08:15:00'),
(495, 1, 'new_booking', 'New Appointment', 'New booking from Pia Rivera: Smile Makeover Consultation on April 27, 2026 at 9:30 AM.', 0, 0, '2026-04-22 08:00:00'),
(496, 1, 'new_booking', 'New Appointment', 'New booking from Pia Rivera: Dental Veneers (Composite) on April 15, 2026 at 10:30 AM.', 0, 0, '2026-04-22 08:01:00'),
(497, 1, 'new_booking', 'New Appointment', 'New booking from Pia Rivera: Smile Makeover Consultation on April 6, 2026 at 2:00 PM.', 0, 0, '2026-04-22 08:02:00'),
(498, 1, 'new_booking', 'New Appointment', 'New booking from Quin Salazar: Comprehensive Oral Examination on April 25, 2026 at 11:15 AM.', 0, 0, '2026-04-20 08:36:00'),
(499, 1, 'new_booking', 'New Appointment', 'New booking from Quin Salazar: Smile Makeover Consultation on April 30, 2026 at 1:00 PM.', 0, 0, '2026-04-21 08:16:00'),
(500, 1, 'new_booking', 'New Appointment', 'New booking from Quin Salazar: Smile Makeover Consultation on April 28, 2026 at 9:30 AM.', 0, 0, '2026-04-22 08:00:00'),
(501, 1, 'new_booking', 'New Appointment', 'New booking from Quin Salazar: Teeth Whitening (In-Office) on April 16, 2026 at 10:30 AM.', 0, 0, '2026-04-22 08:01:00'),
(502, 1, 'new_booking', 'New Appointment', 'New booking from Quin Salazar: Teeth Whitening (In-Office) on April 7, 2026 at 2:00 PM.', 0, 0, '2026-04-22 08:02:00'),
(503, 1, 'new_booking', 'New Appointment', 'New booking from Ria Vargas: Smile Makeover Consultation on May 1, 2026 at 12:00 PM.', 0, 0, '2026-04-20 08:37:00'),
(504, 1, 'new_booking', 'New Appointment', 'New booking from Ria Vargas: Oral Prophylaxis (Regular Cleaning) on April 13, 2026 at 2:00 PM.', 0, 0, '2026-04-21 08:17:00'),
(505, 1, 'new_booking', 'New Appointment', 'New booking from Ria Vargas: Smile Makeover Consultation on April 29, 2026 at 9:30 AM.', 0, 0, '2026-04-22 08:00:00'),
(506, 1, 'new_booking', 'New Appointment', 'New booking from Ria Vargas: Dental Veneers (Composite) on April 17, 2026 at 10:30 AM.', 0, 0, '2026-04-22 08:01:00'),
(507, 1, 'new_booking', 'New Appointment', 'New booking from Ria Vargas: Smile Makeover Consultation on April 8, 2026 at 2:00 PM.', 0, 0, '2026-04-22 08:02:00'),
(508, 1, 'new_booking', 'New Appointment', 'New booking from Sam Delos Reyes: Teeth Whitening (In-Office) on April 11, 2026 at 1:00 PM.', 0, 0, '2026-04-20 08:38:00'),
(509, 1, 'new_booking', 'New Appointment', 'New booking from Sam Delos Reyes: Dental Implant Consultation on April 24, 2026 at 3:00 PM.', 0, 0, '2026-04-21 08:18:00'),
(510, 1, 'new_booking', 'New Appointment', 'New booking from Sam Delos Reyes: Smile Makeover Consultation on April 30, 2026 at 9:30 AM.', 0, 0, '2026-04-22 08:00:00'),
(511, 1, 'new_booking', 'New Appointment', 'New booking from Sam Delos Reyes: Teeth Whitening (Take-Home Kit) on April 18, 2026 at 10:30 AM.', 0, 0, '2026-04-22 08:01:00'),
(512, 1, 'new_booking', 'New Appointment', 'New booking from Sam Delos Reyes: Teeth Whitening (In-Office) on April 9, 2026 at 2:00 PM.', 0, 0, '2026-04-22 08:02:00'),
(513, 1, 'new_booking', 'New Appointment', 'New booking from Tess Morales: Teeth Whitening (Take-Home Kit) on April 30, 2026 at 2:00 PM.', 0, 0, '2026-04-20 08:39:00'),
(514, 1, 'new_booking', 'New Appointment', 'New booking from Tess Morales: Teeth Whitening (Take-Home Kit) on April 19, 2026 at 4:00 PM.', 0, 0, '2026-04-21 08:19:00'),
(515, 1, 'new_booking', 'New Appointment', 'New booking from Tess Morales: Smile Makeover Consultation on May 1, 2026 at 9:30 AM.', 0, 0, '2026-04-22 08:00:00'),
(516, 1, 'new_booking', 'New Appointment', 'New booking from Tess Morales: Dental Veneers (Composite) on April 19, 2026 at 10:30 AM.', 0, 0, '2026-04-22 08:01:00'),
(517, 1, 'new_booking', 'New Appointment', 'New booking from Tess Morales: Smile Makeover Consultation on April 20, 2026 at 2:00 PM.', 0, 0, '2026-04-22 08:02:00'),
(545, 1, 'payment_refunded', 'Refund Processed', 'Refund of ₱2,000.00 for appointment #1054 (Teeth Whitening (In-Office)) has been processed.', 0, 0, '2026-04-21 16:10:00'),
(546, 1, 'payment_refunded', 'Refund Processed', 'Refund of ₱2,000.00 for appointment #1066 (Teeth Whitening (In-Office)) has been processed.', 0, 0, '2026-04-21 16:10:00'),
(547, 1, 'payment_refunded', 'Refund Processed', 'Refund of ₱2,000.00 for appointment #1078 (Teeth Whitening (In-Office)) has been processed.', 0, 0, '2026-04-21 16:10:00'),
(548, 1, 'payment_refunded', 'Refund Processed', 'Refund of ₱2,000.00 for appointment #1090 (Teeth Whitening (In-Office)) has been processed.', 0, 0, '2026-04-21 16:10:00'),
(549, 1, 'payment_refunded', 'Refund Processed', 'Refund of ₱1,500.00 for appointment #1016 (Dental Veneers (Composite)) has been processed.', 0, 0, '2026-04-13 11:40:00'),
(550, 1, 'payment_refunded', 'Refund Processed', 'Refund of ₱0.00 for appointment #1030 (Dental Veneers (Composite)) has been processed.', 0, 0, '2026-04-17 14:30:00'),
(551, 1, 'payment_refunded', 'Refund Processed', 'Refund of ₱1,500.00 for appointment #1036 (Dental Veneers (Composite)) has been processed.', 0, 0, '2026-04-14 12:15:00'),
(552, 1, 'payment_refunded', 'Refund Processed', 'Refund of ₱500.00 for appointment #1006 (Smile Makeover Consultation) has been processed.', 0, 0, '2026-04-16 15:30:00'),
(560, 2, 'payment_received', 'Payment Received', 'Payment of ₱0.00 for appointment #1038 (Oral Prophylaxis (Regular Cleaning)) has been received.', 0, 0, '2026-04-13 14:05:00'),
(561, 2, 'payment_received', 'Payment Received', 'Payment of ₱500.00 for appointment #1029 (Dental Sealants) has been received.', 0, 0, '2026-04-21 08:08:40'),
(562, 2, 'payment_received', 'Payment Received', 'Payment of ₱1,500.00 for appointment #1028 (Metal Braces (Full Arch)) has been received.', 0, 0, '2026-04-18 10:31:00'),
(563, 2, 'payment_received', 'Payment Received', 'Payment of ₱2,000.00 for appointment #1004 (Teeth Whitening (In-Office)) has been received.', 0, 0, '2026-04-18 09:05:00'),
(564, 2, 'payment_received', 'Payment Received', 'Payment of ₱2,000.00 for appointment #1014 (Teeth Whitening (In-Office)) has been received.', 0, 0, '2026-04-20 08:33:35'),
(565, 2, 'payment_received', 'Payment Received', 'Payment of ₱2,000.00 for appointment #1019 (Teeth Whitening (In-Office)) has been received.', 0, 0, '2026-04-11 13:01:00'),
(566, 2, 'payment_received', 'Payment Received', 'Payment of ₱2,000.00 for appointment #1023 (Teeth Whitening (In-Office)) has been received.', 0, 0, '2026-04-20 11:03:00'),
(567, 2, 'payment_received', 'Payment Received', 'Payment of ₱2,000.00 for appointment #1043 (Teeth Whitening (In-Office)) has been received.', 0, 0, '2026-04-20 14:35:00'),
(568, 2, 'payment_received', 'Payment Received', 'Payment of ₱2,000.00 for appointment #1049 (Teeth Whitening (In-Office)) has been received.', 0, 0, '2026-04-20 14:35:00'),
(569, 2, 'payment_received', 'Payment Received', 'Payment of ₱2,000.00 for appointment #1055 (Teeth Whitening (In-Office)) has been received.', 0, 0, '2026-04-20 14:35:00'),
(570, 2, 'payment_received', 'Payment Received', 'Payment of ₱2,000.00 for appointment #1061 (Teeth Whitening (In-Office)) has been received.', 0, 0, '2026-04-20 14:35:00'),
(571, 2, 'payment_received', 'Payment Received', 'Payment of ₱2,000.00 for appointment #1067 (Teeth Whitening (In-Office)) has been received.', 0, 0, '2026-04-20 14:35:00'),
(572, 2, 'payment_received', 'Payment Received', 'Payment of ₱2,000.00 for appointment #1073 (Teeth Whitening (In-Office)) has been received.', 0, 0, '2026-04-20 14:35:00'),
(573, 2, 'payment_received', 'Payment Received', 'Payment of ₱2,000.00 for appointment #1079 (Teeth Whitening (In-Office)) has been received.', 0, 0, '2026-04-20 14:35:00'),
(574, 2, 'payment_received', 'Payment Received', 'Payment of ₱2,000.00 for appointment #1085 (Teeth Whitening (In-Office)) has been received.', 0, 0, '2026-04-20 14:35:00'),
(575, 2, 'payment_received', 'Payment Received', 'Payment of ₱2,000.00 for appointment #1091 (Teeth Whitening (In-Office)) has been received.', 0, 0, '2026-04-20 14:35:00'),
(576, 2, 'payment_received', 'Payment Received', 'Payment of ₱2,000.00 for appointment #1097 (Teeth Whitening (In-Office)) has been received.', 0, 0, '2026-04-20 14:35:00'),
(577, 2, 'payment_received', 'Payment Received', 'Payment of ₱1,500.00 for appointment #1009 (Teeth Whitening (Take-Home Kit)) has been received.', 0, 0, '2026-04-12 10:20:00'),
(578, 2, 'payment_received', 'Payment Received', 'Payment of ₱1,500.00 for appointment #1015 (Teeth Whitening (Take-Home Kit)) has been received.', 0, 0, '2026-04-17 09:46:20'),
(579, 2, 'payment_received', 'Payment Received', 'Payment of ₱1,500.00 for appointment #1020 (Teeth Whitening (Take-Home Kit)) has been received.', 0, 0, '2026-04-20 08:39:20'),
(580, 2, 'payment_received', 'Payment Received', 'Payment of ₱1,500.00 for appointment #1026 (Teeth Whitening (Take-Home Kit)) has been received.', 0, 0, '2026-04-21 15:05:00'),
(581, 2, 'payment_received', 'Payment Received', 'Payment of ₱1,500.00 for appointment #1040 (Teeth Whitening (Take-Home Kit)) has been received.', 0, 0, '2026-04-19 16:01:00'),
(582, 2, 'payment_received', 'Payment Received', 'Payment of ₱1,500.00 for appointment #1003 (Dental Veneers (Composite)) has been received.', 0, 0, '2026-04-20 08:22:30'),
(583, 2, 'payment_received', 'Payment Received', 'Payment of ₱1,500.00 for appointment #1011 (Dental Veneers (Composite)) has been received.', 0, 0, '2026-04-20 08:30:40'),
(584, 2, 'payment_received', 'Payment Received', 'Payment of ₱1,500.00 for appointment #1042 (Dental Veneers (Composite)) has been received.', 0, 0, '2026-04-21 11:58:00'),
(585, 2, 'payment_received', 'Payment Received', 'Payment of ₱1,500.00 for appointment #1045 (Dental Veneers (Composite)) has been received.', 0, 0, '2026-04-21 10:30:00'),
(586, 2, 'payment_received', 'Payment Received', 'Payment of ₱1,500.00 for appointment #1051 (Dental Veneers (Composite)) has been received.', 0, 0, '2026-04-21 10:30:00'),
(587, 2, 'payment_received', 'Payment Received', 'Payment of ₱1,500.00 for appointment #1057 (Dental Veneers (Composite)) has been received.', 0, 0, '2026-04-21 11:58:00'),
(588, 2, 'payment_received', 'Payment Received', 'Payment of ₱1,500.00 for appointment #1063 (Dental Veneers (Composite)) has been received.', 0, 0, '2026-04-21 10:30:00'),
(589, 2, 'payment_received', 'Payment Received', 'Payment of ₱1,500.00 for appointment #1069 (Dental Veneers (Composite)) has been received.', 0, 0, '2026-04-21 10:30:00'),
(590, 2, 'payment_received', 'Payment Received', 'Payment of ₱1,500.00 for appointment #1072 (Dental Veneers (Composite)) has been received.', 0, 0, '2026-04-21 11:58:00'),
(591, 2, 'payment_received', 'Payment Received', 'Payment of ₱1,500.00 for appointment #1075 (Dental Veneers (Composite)) has been received.', 0, 0, '2026-04-21 10:30:00'),
(592, 2, 'payment_received', 'Payment Received', 'Payment of ₱1,500.00 for appointment #1081 (Dental Veneers (Composite)) has been received.', 0, 0, '2026-04-21 10:30:00'),
(593, 2, 'payment_received', 'Payment Received', 'Payment of ₱1,500.00 for appointment #1087 (Dental Veneers (Composite)) has been received.', 0, 0, '2026-04-21 11:58:00'),
(594, 2, 'payment_received', 'Payment Received', 'Payment of ₱1,500.00 for appointment #1093 (Dental Veneers (Composite)) has been received.', 0, 0, '2026-04-21 10:30:00'),
(595, 2, 'payment_received', 'Payment Received', 'Payment of ₱1,500.00 for appointment #1099 (Dental Veneers (Composite)) has been received.', 0, 0, '2026-04-21 10:30:00'),
(596, 2, 'payment_received', 'Payment Received', 'Payment of ₱500.00 for appointment #1012 (Smile Makeover Consultation) has been received.', 0, 0, '2026-04-15 14:32:00'),
(597, 2, 'payment_received', 'Payment Received', 'Payment of ₱500.00 for appointment #1025 (Smile Makeover Consultation) has been received.', 0, 0, '2026-04-21 08:04:30'),
(598, 2, 'payment_received', 'Payment Received', 'Payment of ₱500.00 for appointment #1032 (Smile Makeover Consultation) has been received.', 0, 0, '2026-04-16 15:32:00'),
(599, 2, 'payment_received', 'Payment Received', 'Payment of ₱500.00 for appointment #1037 (Smile Makeover Consultation) has been received.', 0, 0, '2026-04-21 08:16:30'),
(600, 2, 'payment_received', 'Payment Received', 'Payment of ₱500.00 for appointment #1046 (Smile Makeover Consultation) has been received.', 0, 0, '2026-04-20 14:30:00'),
(601, 2, 'payment_received', 'Payment Received', 'Payment of ₱500.00 for appointment #1052 (Smile Makeover Consultation) has been received.', 0, 0, '2026-04-20 14:30:00'),
(602, 2, 'payment_received', 'Payment Received', 'Payment of ₱500.00 for appointment #1058 (Smile Makeover Consultation) has been received.', 0, 0, '2026-04-20 14:30:00'),
(603, 2, 'payment_received', 'Payment Received', 'Payment of ₱500.00 for appointment #1064 (Smile Makeover Consultation) has been received.', 0, 0, '2026-04-20 14:30:00'),
(604, 2, 'payment_received', 'Payment Received', 'Payment of ₱500.00 for appointment #1070 (Smile Makeover Consultation) has been received.', 0, 0, '2026-04-20 14:30:00'),
(605, 2, 'payment_received', 'Payment Received', 'Payment of ₱500.00 for appointment #1076 (Smile Makeover Consultation) has been received.', 0, 0, '2026-04-20 14:30:00'),
(606, 2, 'payment_received', 'Payment Received', 'Payment of ₱500.00 for appointment #1082 (Smile Makeover Consultation) has been received.', 0, 0, '2026-04-20 14:30:00'),
(607, 2, 'payment_received', 'Payment Received', 'Payment of ₱500.00 for appointment #1088 (Smile Makeover Consultation) has been received.', 0, 0, '2026-04-20 14:30:00'),
(608, 2, 'payment_received', 'Payment Received', 'Payment of ₱500.00 for appointment #1094 (Smile Makeover Consultation) has been received.', 0, 0, '2026-04-20 14:30:00'),
(609, 2, 'payment_received', 'Payment Received', 'Payment of ₱500.00 for appointment #1100 (Smile Makeover Consultation) has been received.', 0, 0, '2026-04-20 14:30:00'),
(610, 2, 'payment_received', 'Payment Received', 'Payment of ₱2,000.00 for appointment #1034 (Comprehensive Oral Examination) has been received.', 0, 0, '2026-04-15 10:16:10'),
(623, 2, 'cancel_requested', 'Cancellation Request Received', 'Patient requested cancellation for appointment #1042 - Dental Veneers (Composite) on April 10, 2026 at 10:30 AM.', 0, 0, '2026-04-21 12:00:00'),
(624, 2, 'cancel_requested', 'Cancellation Request Received', 'Patient requested cancellation for appointment #1057 - Dental Veneers (Composite) on April 15, 2026 at 10:30 AM.', 0, 0, '2026-04-21 12:00:00'),
(625, 2, 'cancel_requested', 'Cancellation Request Received', 'Patient requested cancellation for appointment #1072 - Dental Veneers (Composite) on April 10, 2026 at 10:30 AM.', 0, 0, '2026-04-21 12:00:00'),
(626, 2, 'cancel_requested', 'Cancellation Request Received', 'Patient requested cancellation for appointment #1087 - Dental Veneers (Composite) on April 15, 2026 at 10:30 AM.', 0, 0, '2026-04-21 12:00:00'),
(630, 2, 'appointment_cancelled', 'Appointment Cancelled', 'Appointment #1005 for Comprehensive Oral Examination on April 14, 2026 at 1:00 PM was cancelled.', 0, 0, '2026-04-13 16:20:00'),
(631, 2, 'appointment_cancelled', 'Appointment Cancelled', 'Appointment #1006 for Smile Makeover Consultation on April 16, 2026 at 2:00 PM was cancelled.', 0, 0, '2026-04-16 15:10:00'),
(632, 2, 'appointment_cancelled', 'Appointment Cancelled', 'Appointment #1010 for Dental Sealants on April 10, 2026 at 11:30 AM was cancelled.', 0, 0, '2026-04-09 12:00:00'),
(633, 2, 'appointment_cancelled', 'Appointment Cancelled', 'Appointment #1016 for Dental Veneers (Composite) on April 13, 2026 at 10:15 AM was cancelled.', 0, 0, '2026-04-13 11:40:00'),
(634, 2, 'appointment_cancelled', 'Appointment Cancelled', 'Appointment #1024 for Comprehensive Oral Examination on April 19, 2026 at 1:00 PM was cancelled.', 0, 0, '2026-04-18 16:00:00'),
(635, 2, 'appointment_cancelled', 'Appointment Cancelled', 'Appointment #1030 for Dental Veneers (Composite) on April 17, 2026 at 1:30 PM was cancelled.', 0, 0, '2026-04-17 14:30:00'),
(636, 2, 'appointment_cancelled', 'Appointment Cancelled', 'Appointment #1036 for Dental Veneers (Composite) on April 14, 2026 at 12:00 PM was cancelled.', 0, 0, '2026-04-13 17:15:00'),
(637, 2, 'appointment_cancelled', 'Appointment Cancelled', 'Appointment #1054 for Teeth Whitening (In-Office) on April 14, 2026 at 10:30 AM was cancelled.', 0, 0, '2026-04-21 16:00:00'),
(638, 2, 'appointment_cancelled', 'Appointment Cancelled', 'Appointment #1066 for Teeth Whitening (In-Office) on April 18, 2026 at 10:30 AM was cancelled.', 0, 0, '2026-04-21 16:00:00'),
(639, 2, 'appointment_cancelled', 'Appointment Cancelled', 'Appointment #1078 for Teeth Whitening (In-Office) on April 12, 2026 at 10:30 AM was cancelled.', 0, 0, '2026-04-21 16:00:00'),
(640, 2, 'appointment_cancelled', 'Appointment Cancelled', 'Appointment #1090 for Teeth Whitening (In-Office) on April 16, 2026 at 10:30 AM was cancelled.', 0, 0, '2026-04-21 16:00:00'),
(645, 3, 'booking_confirmed', 'Appointment Booked', 'Your appointment for Dental Cleaning on April 28, 2026 at 09:30 AM has been received.', 1, 0, '2026-04-24 09:00:00'),
(646, 3, 'reminder_24h', 'Appointment Reminder', 'Reminder: Your appointment for Dental Cleaning is tomorrow at 09:30 AM.', 1, 1, '2026-04-27 09:30:00'),
(647, 3, 'cancel_request', 'Cancellation Request Sent', 'Your cancellation request for Dental Cleaning on April 28, 2026 at 09:30 AM was sent to the admin for approval.', 1, 1, '2026-04-24 09:30:00'),
(648, 3, 'cancellation', 'Appointment Cancelled', 'Your appointment for Dental Cleaning on April 28, 2026 at 09:30 AM was cancelled.', 1, 1, '2026-04-24 10:00:00'),
(649, 3, 'payment_confirmed', 'Payment Confirmed', 'Your cash payment for Dental Cleaning on April 28, 2026 has been confirmed. Your appointment is now confirmed.', 1, 1, '2026-04-24 10:15:00'),
(650, 3, 'refund_completed', 'Refund Completed', 'Your refund for Dental Cleaning on April 28, 2026 has been completed and the appointment is now cancelled.', 1, 1, '2026-04-24 10:20:00'),
(651, 3, 'security', 'Password Changed', 'Your account password was changed successfully.', 1, 0, '2026-04-24 08:00:00'),
(652, 1, 'new_booking', 'New Appointment', 'New booking from Jane Doe: Dental Cleaning on April 28, 2026 at 09:30 AM.', 0, 0, '2026-04-24 09:01:00'),
(653, 2, 'new_booking', 'New Appointment', 'New booking from Jane Doe: Dental Cleaning on April 28, 2026 at 09:30 AM.', 0, 0, '2026-04-24 09:01:00'),
(654, 3, 'booking_confirmed', 'Appointment Booked', 'Your appointment for Dental Veneers (Composite) on April 27, 2026 at 10:15 AM has been received.', 1, 0, '2026-04-24 22:09:55'),
(655, 2, 'new_booking', 'New Appointment', 'New booking from Patient Test: Dental Veneers (Composite) on April 27, 2026 at 10:15 AM.', 0, 0, '2026-04-24 22:10:02'),
(656, 1, 'new_booking', 'New Appointment', 'New booking from Patient Test: Dental Veneers (Composite) on April 27, 2026 at 10:15 AM.', 0, 0, '2026-04-24 22:10:08'),
(657, 3, 'booking_confirmed', 'Appointment Booked', 'Your appointment for Dental Veneers (Composite) on April 27, 2026 at 11:00 AM has been received.', 1, 0, '2026-04-25 11:01:45'),
(658, 2, 'new_booking', 'New Appointment', 'New booking from Patient Test: Dental Veneers (Composite) on April 27, 2026 at 11:00 AM.', 0, 0, '2026-04-25 11:01:55'),
(659, 1, 'new_booking', 'New Appointment', 'New booking from Patient Test: Dental Veneers (Composite) on April 27, 2026 at 11:00 AM.', 0, 0, '2026-04-25 11:02:01'),
(660, 3, 'booking_confirmed', 'Appointment Booked', 'Your appointment for Dental Veneers (Composite) on April 27, 2026 at 1:30 PM has been received.', 1, 0, '2026-04-25 11:11:12'),
(661, 2, 'new_booking', 'New Appointment', 'New booking from Patient Test: Dental Veneers (Composite) on April 27, 2026 at 1:30 PM.', 0, 0, '2026-04-25 11:11:19'),
(662, 1, 'new_booking', 'New Appointment', 'New booking from Patient Test: Dental Veneers (Composite) on April 27, 2026 at 1:30 PM.', 0, 0, '2026-04-25 11:11:25'),
(663, 3, 'booking_confirmed', 'Appointment Booked', 'Your appointment for Dental X-Ray (Bitewing) on May 4, 2026 at 9:30 AM has been received.', 1, 0, '2026-04-26 20:54:30'),
(664, 2, 'new_booking', 'New Appointment', 'New booking from Patient Test: Dental X-Ray (Bitewing) on May 4, 2026 at 9:30 AM.', 0, 0, '2026-04-26 20:54:39'),
(665, 1, 'new_booking', 'New Appointment', 'New booking from Patient Test: Dental X-Ray (Bitewing) on May 4, 2026 at 9:30 AM.', 0, 0, '2026-04-26 20:54:46'),
(666, 3, 'booking_confirmed', 'Appointment Booked', 'Your appointment for Teeth Whitening (Take-Home Kit) on May 4, 2026 at 10:15 AM has been received.', 1, 0, '2026-04-26 20:56:28'),
(667, 2, 'new_booking', 'New Appointment', 'New booking from Patient Test: Teeth Whitening (Take-Home Kit) on May 4, 2026 at 10:15 AM.', 0, 0, '2026-04-26 20:56:41'),
(668, 1, 'new_booking', 'New Appointment', 'New booking from Patient Test: Teeth Whitening (Take-Home Kit) on May 4, 2026 at 10:15 AM.', 0, 0, '2026-04-26 20:56:54'),
(669, 3, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Dental Veneers (Composite) on March 31, 2026 at 9:30 AM was cancelled because payment was not completed within the time limit.', 1, 0, '2026-04-27 00:16:03'),
(670, 3, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Dental Veneers (Composite) on April 8, 2026 at 9:30 AM was cancelled because payment was not completed within the time limit.', 1, 0, '2026-04-27 00:16:03'),
(671, 3, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Dental Veneers (Composite) on April 27, 2026 at 1:30 PM was cancelled because payment was not completed within the time limit.', 1, 0, '2026-04-27 00:16:03'),
(672, 1001, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Teeth Whitening (Take-Home Kit) on April 28, 2026 at 9:30 AM was cancelled because payment was not completed within the time limit.', 0, 0, '2026-04-27 00:16:03'),
(673, 1001, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Dental Veneers (Composite) on April 23, 2026 at 9:30 AM was cancelled because payment was not completed within the time limit.', 0, 0, '2026-04-27 00:16:03'),
(674, 1001, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Smile Makeover Consultation on April 22, 2026 at 9:30 AM was cancelled because payment was not completed within the time limit.', 0, 0, '2026-04-27 00:16:03'),
(675, 1002, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Smile Makeover Consultation on April 23, 2026 at 9:30 AM was cancelled because payment was not completed within the time limit.', 0, 0, '2026-04-27 00:16:03'),
(676, 1003, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Smile Makeover Consultation on April 24, 2026 at 9:30 AM was cancelled because payment was not completed within the time limit.', 0, 0, '2026-04-27 00:16:03'),
(677, 1004, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Smile Makeover Consultation on April 25, 2026 at 9:30 AM was cancelled because payment was not completed within the time limit.', 0, 0, '2026-04-27 00:16:03'),
(678, 1005, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Smile Makeover Consultation on April 26, 2026 at 9:30 AM was cancelled because payment was not completed within the time limit.', 0, 0, '2026-04-27 00:16:03'),
(679, 1006, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Smile Makeover Consultation on April 27, 2026 at 9:30 AM was cancelled because payment was not completed within the time limit.', 0, 0, '2026-04-27 00:16:03'),
(680, 1007, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Smile Makeover Consultation on April 28, 2026 at 9:30 AM was cancelled because payment was not completed within the time limit.', 0, 0, '2026-04-27 00:16:03'),
(681, 1008, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Dental Implant Consultation on April 26, 2026 at 9:15 AM was cancelled because payment was not completed within the time limit.', 0, 0, '2026-04-27 00:16:03'),
(682, 1008, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Smile Makeover Consultation on April 29, 2026 at 9:30 AM was cancelled because payment was not completed within the time limit.', 0, 0, '2026-04-27 00:16:03'),
(683, 1009, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Smile Makeover Consultation on April 30, 2026 at 9:30 AM was cancelled because payment was not completed within the time limit.', 0, 0, '2026-04-27 00:16:03'),
(684, 1010, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Smile Makeover Consultation on May 1, 2026 at 9:30 AM was cancelled because payment was not completed within the time limit.', 0, 0, '2026-04-27 00:16:03'),
(685, 1011, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Oral Prophylaxis (Regular Cleaning) on April 27, 2026 at 2:30 PM was cancelled because payment was not completed within the time limit.', 0, 0, '2026-04-27 00:16:03'),
(686, 1011, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Smile Makeover Consultation on April 22, 2026 at 9:30 AM was cancelled because payment was not completed within the time limit.', 0, 0, '2026-04-27 00:16:03'),
(687, 1012, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Smile Makeover Consultation on April 23, 2026 at 9:30 AM was cancelled because payment was not completed within the time limit.', 0, 0, '2026-04-27 00:16:03'),
(688, 1013, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Smile Makeover Consultation on April 24, 2026 at 9:30 AM was cancelled because payment was not completed within the time limit.', 0, 0, '2026-04-27 00:16:03'),
(689, 1014, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Smile Makeover Consultation on April 25, 2026 at 9:30 AM was cancelled because payment was not completed within the time limit.', 0, 0, '2026-04-27 00:16:03'),
(690, 1015, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Teeth Whitening (In-Office) on April 29, 2026 at 11:15 AM was cancelled because payment was not completed within the time limit.', 0, 0, '2026-04-27 00:16:03'),
(691, 1015, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Smile Makeover Consultation on April 26, 2026 at 9:30 AM was cancelled because payment was not completed within the time limit.', 0, 0, '2026-04-27 00:16:03'),
(692, 1016, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Smile Makeover Consultation on April 27, 2026 at 9:30 AM was cancelled because payment was not completed within the time limit.', 0, 0, '2026-04-27 00:16:03'),
(693, 1017, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Smile Makeover Consultation on April 28, 2026 at 9:30 AM was cancelled because payment was not completed within the time limit.', 0, 0, '2026-04-27 00:16:03'),
(694, 1018, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Smile Makeover Consultation on May 1, 2026 at 12:00 PM was cancelled because payment was not completed within the time limit.', 0, 0, '2026-04-27 00:16:03'),
(695, 1018, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Smile Makeover Consultation on April 29, 2026 at 9:30 AM was cancelled because payment was not completed within the time limit.', 0, 0, '2026-04-27 00:16:03'),
(696, 1019, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Smile Makeover Consultation on April 30, 2026 at 9:30 AM was cancelled because payment was not completed within the time limit.', 0, 0, '2026-04-27 00:16:03'),
(697, 1022, 'booking_confirmed', 'Appointment Booked', 'Your appointment for Dental Veneers (Composite) on April 30, 2026 at 2:30 PM has been received.', 0, 0, '2026-04-27 14:40:43'),
(698, 2, 'new_booking', 'New Appointment', 'New booking from Mark Anthony Salvador: Dental Veneers (Composite) on April 30, 2026 at 2:30 PM.', 0, 0, '2026-04-27 14:40:48'),
(699, 1, 'new_booking', 'New Appointment', 'New booking from Mark Anthony Salvador: Dental Veneers (Composite) on April 30, 2026 at 2:30 PM.', 0, 0, '2026-04-27 14:40:53'),
(700, 3, 'booking_confirmed', 'Appointment Booked', 'Your appointment for Dental Veneers (Porcelain) on April 28, 2026 at 9:45 AM has been received.', 0, 0, '2026-04-27 14:47:28'),
(701, 2, 'new_booking', 'New Appointment', 'New booking from Patient Test: Dental Veneers (Porcelain) on April 28, 2026 at 9:45 AM.', 0, 0, '2026-04-27 14:47:34'),
(702, 1, 'new_booking', 'New Appointment', 'New booking from Patient Test: Dental Veneers (Porcelain) on April 28, 2026 at 9:45 AM.', 0, 0, '2026-04-27 14:47:39'),
(703, 1023, 'security', 'Password Changed', 'Your account password was changed successfully.', 1, 0, '2026-04-27 14:47:47'),
(704, 3, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Dental Veneers (Porcelain) on April 28, 2026 at 9:45 AM was cancelled because this schedule is not available anymore. Please book again.', 0, 0, '2026-04-27 14:49:32'),
(705, 1021, 'booking_confirmed', 'Appointment Booked', 'Your appointment for Dental Veneers (Composite) on April 28, 2026 at 9:45 AM has been received.', 0, 0, '2026-04-27 14:49:32'),
(706, 2, 'new_booking', 'New Appointment', 'New booking from Jusenil Rosal: Dental Veneers (Composite) on April 28, 2026 at 9:45 AM.', 0, 0, '2026-04-27 14:49:37'),
(707, 1, 'new_booking', 'New Appointment', 'New booking from Jusenil Rosal: Dental Veneers (Composite) on April 28, 2026 at 9:45 AM.', 0, 0, '2026-04-27 14:49:42'),
(708, 1021, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Dental Veneers (Composite) on April 28, 2026 at 9:45 AM was cancelled because this schedule is not available anymore. Please book again.', 1, 0, '2026-04-27 14:49:43'),
(709, 3, 'booking_confirmed', 'Appointment Booked', 'Your appointment for Dental Veneers (Porcelain) on April 28, 2026 at 10:15 AM has been received.', 0, 0, '2026-04-27 14:49:44'),
(710, 2, 'new_booking', 'New Appointment', 'New booking from Patient Test: Dental Veneers (Porcelain) on April 28, 2026 at 10:15 AM.', 0, 0, '2026-04-27 14:49:49'),
(711, 1, 'new_booking', 'New Appointment', 'New booking from Patient Test: Dental Veneers (Porcelain) on April 28, 2026 at 10:15 AM.', 0, 0, '2026-04-27 14:49:53'),
(712, 1024, 'booking_confirmed', 'Appointment Booked', 'Your appointment for Dental Veneers (Composite) on April 29, 2026 at 2:30 PM has been received.', 0, 0, '2026-04-27 14:59:04'),
(713, 2, 'new_booking', 'New Appointment', 'New booking from Jeney Fer Vilar: Dental Veneers (Composite) on April 29, 2026 at 2:30 PM.', 0, 0, '2026-04-27 14:59:11'),
(714, 1, 'new_booking', 'New Appointment', 'New booking from Jeney Fer Vilar: Dental Veneers (Composite) on April 29, 2026 at 2:30 PM.', 0, 0, '2026-04-27 14:59:16'),
(715, 1021, 'booking_confirmed', 'Appointment Booked', 'Your appointment for Dental Veneers (Porcelain) on April 29, 2026 at 3:15 PM has been received.', 0, 0, '2026-04-27 15:10:52'),
(716, 2, 'new_booking', 'New Appointment', 'New booking from Jusenil Rosal: Dental Veneers (Porcelain) on April 29, 2026 at 3:15 PM.', 0, 0, '2026-04-27 15:10:58'),
(717, 1, 'new_booking', 'New Appointment', 'New booking from Jusenil Rosal: Dental Veneers (Porcelain) on April 29, 2026 at 3:15 PM.', 0, 0, '2026-04-27 15:11:03'),
(718, 1021, 'cancel_request', 'Cancellation Request Sent', 'Your cancellation request for Dental Veneers (Porcelain) on April 29, 2026 at 3:15 PM was sent to the admin for approval.', 0, 0, '2026-04-27 15:11:54'),
(719, 2, 'cancel_request', 'Cancellation Request', 'Jusenil Rosal requested cancellation for Dental Veneers (Porcelain) on April 29, 2026 at 3:15 PM. Appointment ID: 1111. Reason: no money', 0, 0, '2026-04-27 15:11:58'),
(720, 1, 'cancel_request', 'Cancellation Request', 'Jusenil Rosal requested cancellation for Dental Veneers (Porcelain) on April 29, 2026 at 3:15 PM. Appointment ID: 1111. Reason: no money', 0, 0, '2026-04-27 15:11:58'),
(721, 1023, 'booking_confirmed', 'Appointment Booked', 'Your appointment for Dental Veneers (Porcelain) on April 30, 2026 at 9:30 AM has been received.', 0, 0, '2026-04-27 15:19:59'),
(722, 2, 'new_booking', 'New Appointment', 'New booking from Hedgel Empas: Dental Veneers (Porcelain) on April 30, 2026 at 9:30 AM.', 0, 0, '2026-04-27 15:20:06'),
(723, 1, 'new_booking', 'New Appointment', 'New booking from Hedgel Empas: Dental Veneers (Porcelain) on April 30, 2026 at 9:30 AM.', 0, 0, '2026-04-27 15:20:11'),
(724, 1023, 'booking_confirmed', 'Appointment Booked', 'Your appointment for Dental Veneers (Porcelain) on April 30, 2026 at 3:15 PM has been received.', 0, 0, '2026-04-27 15:20:54'),
(725, 2, 'new_booking', 'New Appointment', 'New booking from Hedgel Empas: Dental Veneers (Porcelain) on April 30, 2026 at 3:15 PM.', 0, 0, '2026-04-27 15:21:00'),
(726, 1, 'new_booking', 'New Appointment', 'New booking from Hedgel Empas: Dental Veneers (Porcelain) on April 30, 2026 at 3:15 PM.', 0, 0, '2026-04-27 15:21:05'),
(727, 1023, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Dental Veneers (Porcelain) on April 30, 2026 at 3:15 PM was cancelled because this schedule is not available anymore. Please book again.', 0, 0, '2026-04-27 15:21:53'),
(728, 1021, 'booking_confirmed', 'Appointment Booked', 'Your appointment for Dental Veneers (Porcelain) on April 30, 2026 at 3:15 PM has been received.', 0, 0, '2026-04-27 15:21:53'),
(729, 2, 'new_booking', 'New Appointment', 'New booking from Jusenil Rosal: Dental Veneers (Porcelain) on April 30, 2026 at 3:15 PM.', 0, 0, '2026-04-27 15:21:57'),
(730, 1, 'new_booking', 'New Appointment', 'New booking from Jusenil Rosal: Dental Veneers (Porcelain) on April 30, 2026 at 3:15 PM.', 0, 0, '2026-04-27 15:22:03'),
(731, 1023, 'booking_confirmed', 'Appointment Booked', 'Your appointment for Dental Veneers (Porcelain) on May 4, 2026 at 1:30 PM has been received.', 0, 0, '2026-04-27 15:22:55'),
(732, 2, 'new_booking', 'New Appointment', 'New booking from Hedgel Empas: Dental Veneers (Porcelain) on May 4, 2026 at 1:30 PM.', 0, 0, '2026-04-27 15:23:00'),
(733, 1, 'new_booking', 'New Appointment', 'New booking from Hedgel Empas: Dental Veneers (Porcelain) on May 4, 2026 at 1:30 PM.', 0, 0, '2026-04-27 15:23:05'),
(734, 3, 'auto_cancelled', 'Appointment Cancelled', 'Your reservation for Dental Veneers (Porcelain) on April 28, 2026 at 10:15 AM was cancelled because payment was not completed within the time limit.', 0, 0, '2026-04-28 06:55:06'),
(735, 1025, 'booking_confirmed', 'Appointment Booked', 'Your appointment for Dental Veneers (Porcelain) on May 5, 2026 at 9:30 AM has been received.', 0, 0, '2026-04-28 10:55:43'),
(736, 2, 'new_booking', 'New Appointment', 'New booking from narcel montesioso: Dental Veneers (Porcelain) on May 5, 2026 at 9:30 AM.', 0, 0, '2026-04-28 10:56:01'),
(737, 1, 'new_booking', 'New Appointment', 'New booking from narcel montesioso: Dental Veneers (Porcelain) on May 5, 2026 at 9:30 AM.', 0, 0, '2026-04-28 10:56:10'),
(738, 1025, 'cancel_request', 'Cancellation Request Sent', 'Your cancellation request for Dental Veneers (Porcelain) on May 5, 2026 at 9:30 AM was sent to the admin for approval.', 0, 0, '2026-04-28 11:00:20'),
(739, 2, 'cancel_request', 'Cancellation Request', 'narcel montesioso requested cancellation for Dental Veneers (Porcelain) on May 5, 2026 at 9:30 AM. Appointment ID: 1116. Reason: dfghjhyhrgdg', 0, 0, '2026-04-28 11:00:28'),
(740, 1, 'cancel_request', 'Cancellation Request', 'narcel montesioso requested cancellation for Dental Veneers (Porcelain) on May 5, 2026 at 9:30 AM. Appointment ID: 1116. Reason: dfghjhyhrgdg', 0, 0, '2026-04-28 11:00:28'),
(741, 1027, 'security', 'Password Changed', 'Your account password was changed successfully.', 0, 0, '2026-05-20 10:01:37'),
(742, 1027, 'booking_confirmed', 'Appointment Booked', 'Your appointment for Pulpotomy on July 18, 2026 at 11:15 AM has been received.', 0, 0, '2026-05-20 10:03:27'),
(743, 2, 'new_booking', 'New Appointment', 'New booking from Jandaniel Javier: Pulpotomy on July 18, 2026 at 11:15 AM.', 0, 0, '2026-05-20 10:03:32'),
(744, 1, 'new_booking', 'New Appointment', 'New booking from Jandaniel Javier: Pulpotomy on July 18, 2026 at 11:15 AM.', 0, 0, '2026-05-20 10:03:36'),
(745, 1027, 'cancel_request', 'Cancellation Request Sent', 'Your cancellation request for Pulpotomy on July 18, 2026 at 11:15 AM was sent to the admin for approval.', 0, 0, '2026-05-20 10:06:56'),
(746, 2, 'cancel_request', 'Cancellation Request', 'Jandaniel Javier requested cancellation for Pulpotomy on July 18, 2026 at 11:15 AM. Appointment ID: 1117. Reason: Nabuslot akong bulsa', 0, 0, '2026-05-20 10:07:01'),
(747, 1, 'cancel_request', 'Cancellation Request', 'Jandaniel Javier requested cancellation for Pulpotomy on July 18, 2026 at 11:15 AM. Appointment ID: 1117. Reason: Nabuslot akong bulsa', 0, 0, '2026-05-20 10:07:01');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `token` varchar(128) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `appointment_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `method` enum('online','cash') NOT NULL,
  `p_status` enum('unpaid','paid','refunded') NOT NULL DEFAULT 'unpaid',
  `xendit_payment_id` varchar(128) DEFAULT NULL,
  `xendit_link_id` varchar(128) DEFAULT NULL,
  `xendit_source` varchar(50) DEFAULT NULL COMMENT 'xendit payment channel or source',
  `paid_at` datetime DEFAULT NULL,
  `marked_paid_by` int(10) UNSIGNED DEFAULT NULL COMMENT 'admin user id',
  `marked_paid_at` datetime DEFAULT NULL,
  `refund_reason` text DEFAULT NULL,
  `refunded_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `appointment_id`, `amount`, `method`, `p_status`, `xendit_payment_id`, `xendit_link_id`, `xendit_source`, `paid_at`, `marked_paid_by`, `marked_paid_at`, `refund_reason`, `refunded_at`, `created_at`, `updated_at`) VALUES
(19, 19, 1500.00, 'online', 'unpaid', NULL, 'link_Eio8C2s7quGDotLiuuzy5mzN', NULL, NULL, NULL, NULL, NULL, NULL, '2026-03-29 07:04:52', '2026-03-29 07:04:57'),
(20, 20, 1500.00, 'online', 'unpaid', NULL, 'link_ErDLsRAz2G88NCtTpdwWAeVW', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-05 20:27:23', '2026-04-05 20:27:27'),
(2001, 1001, 1500.00, 'online', 'unpaid', NULL, 'link_seed_1001', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-20 08:40:00', '2026-04-20 08:40:00'),
(2002, 1002, 0.00, 'cash', 'unpaid', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-20 08:41:00', '2026-04-20 08:41:00'),
(2003, 1003, 1500.00, 'online', 'paid', 'pi_seed_1003', 'link_seed_1003', 'gcash', '2026-04-20 08:22:30', NULL, NULL, NULL, NULL, '2026-04-20 08:42:00', '2026-04-20 08:42:00'),
(2004, 1004, 2000.00, 'online', 'paid', 'pi_seed_1004', 'link_seed_1004', 'bdo', '2026-04-18 09:05:00', NULL, NULL, NULL, NULL, '2026-04-20 08:43:00', '2026-04-20 08:43:00'),
(2005, 1005, 0.00, 'cash', 'unpaid', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-20 08:44:00', '2026-04-20 08:44:00'),
(2006, 1006, 500.00, 'online', 'refunded', 'pi_seed_1006', 'link_seed_1006', 'gcash', '2026-04-16 14:58:00', NULL, NULL, 'Cancelled and refunded.', '2026-04-16 15:30:00', '2026-04-20 08:45:00', '2026-04-20 08:45:00'),
(2007, 1007, 0.00, 'cash', 'unpaid', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-20 08:46:00', '2026-04-20 08:46:00'),
(2008, 1008, 0.00, 'online', 'unpaid', NULL, 'link_seed_1008', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-20 08:47:00', '2026-04-20 08:47:00'),
(2009, 1009, 1500.00, 'cash', 'paid', NULL, NULL, NULL, '2026-04-12 10:20:00', 1, '2026-04-12 10:25:00', NULL, NULL, '2026-04-20 08:48:00', '2026-04-20 08:48:00'),
(2010, 1010, 0.00, 'cash', 'unpaid', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-20 08:49:00', '2026-04-20 08:49:00'),
(2011, 1011, 1500.00, 'online', 'paid', 'pi_seed_1011', 'link_seed_1011', 'gcash', '2026-04-20 08:30:40', NULL, NULL, NULL, NULL, '2026-04-20 08:50:00', '2026-04-20 08:50:00'),
(2012, 1012, 500.00, 'online', 'paid', 'pi_seed_1012', 'link_seed_1012', 'bdo', '2026-04-15 14:32:00', NULL, NULL, NULL, NULL, '2026-04-20 08:51:00', '2026-04-20 08:51:00'),
(2013, 1013, 0.00, 'cash', 'unpaid', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-20 08:52:00', '2026-04-20 08:52:00'),
(2014, 1014, 2000.00, 'online', 'paid', 'pi_seed_1014', 'link_seed_1014', 'gcash', '2026-04-20 08:33:35', NULL, NULL, NULL, NULL, '2026-04-20 08:53:00', '2026-04-20 08:53:00'),
(2015, 1015, 1500.00, 'online', 'paid', 'pi_seed_1015', 'link_seed_1015', 'bdo', '2026-04-17 09:46:20', NULL, NULL, NULL, NULL, '2026-04-20 08:54:00', '2026-04-20 08:54:00'),
(2016, 1016, 1500.00, 'online', 'refunded', 'pi_seed_1016', 'link_seed_1016', 'gcash', '2026-04-13 10:50:00', NULL, NULL, 'Patient cancelled, refund returned.', '2026-04-13 11:40:00', '2026-04-20 08:55:00', '2026-04-20 08:55:00'),
(2017, 1017, 0.00, 'cash', 'unpaid', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-20 08:56:00', '2026-04-20 08:56:00'),
(2018, 1018, 500.00, 'online', 'unpaid', NULL, 'link_seed_1018', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-20 08:57:00', '2026-04-20 08:57:00'),
(2019, 1019, 2000.00, 'online', 'paid', 'pi_seed_1019', 'link_seed_1019', 'gcash', '2026-04-11 13:01:00', NULL, NULL, NULL, NULL, '2026-04-20 08:58:00', '2026-04-20 08:58:00'),
(2020, 1020, 1500.00, 'online', 'paid', 'pi_seed_1020', 'link_seed_1020', 'bdo', '2026-04-20 08:39:20', NULL, NULL, NULL, NULL, '2026-04-20 08:59:00', '2026-04-20 08:59:00'),
(2021, 1021, 1500.00, 'online', 'unpaid', NULL, 'link_seed_1021', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-21 08:20:00', '2026-04-21 08:20:00'),
(2022, 1022, 0.00, 'cash', 'unpaid', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-21 08:21:00', '2026-04-21 08:21:00'),
(2023, 1023, 2000.00, 'online', 'paid', 'pi_seed_1023', 'link_seed_1023', 'gcash', '2026-04-20 11:03:00', NULL, NULL, NULL, NULL, '2026-04-21 08:22:00', '2026-04-21 08:22:00'),
(2024, 1024, 0.00, 'cash', 'unpaid', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-21 08:23:00', '2026-04-21 08:23:00'),
(2025, 1025, 500.00, 'online', 'paid', 'pi_seed_1025', 'link_seed_1025', 'bdo', '2026-04-21 08:04:30', NULL, NULL, NULL, NULL, '2026-04-21 08:24:00', '2026-04-21 08:24:00'),
(2026, 1026, 1500.00, 'cash', 'paid', NULL, NULL, NULL, '2026-04-21 15:05:00', 1, '2026-04-21 15:10:00', NULL, NULL, '2026-04-21 08:25:00', '2026-04-21 08:25:00'),
(2027, 1027, 0.00, 'cash', 'unpaid', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-21 08:26:00', '2026-04-21 08:26:00'),
(2028, 1028, 1500.00, 'online', 'paid', 'pi_seed_1028', 'link_seed_1028', 'gcash', '2026-04-18 10:31:00', NULL, NULL, NULL, NULL, '2026-04-21 08:27:00', '2026-04-21 08:27:00'),
(2029, 1029, 500.00, 'online', 'paid', 'pi_seed_1029', 'link_seed_1029', 'bdo', '2026-04-21 08:08:40', NULL, NULL, NULL, NULL, '2026-04-21 08:28:00', '2026-04-21 08:28:00'),
(2030, 1030, 0.00, 'online', 'refunded', 'pi_seed_1030', 'link_seed_1030', 'gcash', '2026-04-17 13:31:00', NULL, NULL, 'Cancelled and refunded.', '2026-04-17 14:30:00', '2026-04-21 08:29:00', '2026-04-21 08:29:00'),
(2031, 1031, 0.00, 'online', 'unpaid', NULL, 'link_seed_1031', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-21 08:30:00', '2026-04-21 08:30:00'),
(2032, 1032, 500.00, 'cash', 'paid', NULL, NULL, NULL, '2026-04-16 15:32:00', 1, '2026-04-16 15:35:00', NULL, NULL, '2026-04-21 08:31:00', '2026-04-21 08:31:00'),
(2033, 1033, 1500.00, 'cash', 'unpaid', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-21 08:32:00', '2026-04-21 08:32:00'),
(2034, 1034, 2000.00, 'online', 'paid', 'pi_seed_1034', 'link_seed_1034', 'bdo', '2026-04-15 10:16:10', NULL, NULL, NULL, NULL, '2026-04-21 08:33:00', '2026-04-21 08:33:00'),
(2035, 1035, 1500.00, 'online', 'unpaid', NULL, 'link_seed_1035', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-21 08:34:00', '2026-04-21 08:34:00'),
(2036, 1036, 1500.00, 'online', 'refunded', 'pi_seed_1036', 'link_seed_1036', 'gcash', '2026-04-14 12:05:00', NULL, NULL, 'Patient cancelled before treatment.', '2026-04-14 12:15:00', '2026-04-21 08:35:00', '2026-04-21 08:35:00'),
(2037, 1037, 500.00, 'online', 'paid', 'pi_seed_1037', 'link_seed_1037', 'bdo', '2026-04-21 08:16:30', NULL, NULL, NULL, NULL, '2026-04-21 08:36:00', '2026-04-21 08:36:00'),
(2038, 1038, 0.00, 'cash', 'paid', NULL, NULL, NULL, '2026-04-13 14:05:00', 1, '2026-04-13 14:10:00', NULL, NULL, '2026-04-21 08:37:00', '2026-04-21 08:37:00'),
(2039, 1039, 0.00, 'cash', 'unpaid', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-21 08:38:00', '2026-04-21 08:38:00'),
(2040, 1040, 1500.00, 'online', 'paid', 'pi_seed_1040', 'link_seed_1040', 'gcash', '2026-04-19 16:01:00', NULL, NULL, NULL, NULL, '2026-04-21 08:39:00', '2026-04-21 08:39:00'),
(2041, 1041, 500.00, 'online', 'unpaid', NULL, 'link_seed_1041', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-22 08:00:10', '2026-04-22 08:00:10'),
(2042, 1042, 1500.00, 'online', 'paid', 'pi_seed_1042', 'link_seed_1042', 'gcash', '2026-04-21 11:58:00', NULL, NULL, NULL, NULL, '2026-04-22 08:01:10', '2026-04-22 08:01:10'),
(2043, 1043, 2000.00, 'online', 'paid', 'pi_seed_1043', 'link_seed_1043', 'gcash', '2026-04-20 14:35:00', NULL, NULL, NULL, NULL, '2026-04-22 08:02:10', '2026-04-22 08:02:10'),
(2044, 1044, 500.00, 'online', 'unpaid', NULL, 'link_seed_1044', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-22 08:00:10', '2026-04-22 08:00:10'),
(2045, 1045, 1500.00, 'online', 'paid', 'pi_seed_1045', 'link_seed_1045', 'gcash', '2026-04-21 10:30:00', NULL, NULL, NULL, NULL, '2026-04-22 08:01:10', '2026-04-22 08:01:10'),
(2046, 1046, 500.00, 'cash', 'paid', NULL, NULL, NULL, '2026-04-20 14:30:00', 1, '2026-04-20 14:35:00', NULL, NULL, '2026-04-22 08:02:10', '2026-04-22 08:02:10'),
(2047, 1047, 500.00, 'online', 'unpaid', NULL, 'link_seed_1047', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-22 08:00:10', '2026-04-22 08:00:10'),
(2048, 1048, 1500.00, 'cash', 'unpaid', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-22 08:01:10', '2026-04-22 08:01:10'),
(2049, 1049, 2000.00, 'online', 'paid', 'pi_seed_1049', 'link_seed_1049', 'gcash', '2026-04-20 14:35:00', NULL, NULL, NULL, NULL, '2026-04-22 08:02:10', '2026-04-22 08:02:10'),
(2050, 1050, 500.00, 'online', 'unpaid', NULL, 'link_seed_1050', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-22 08:00:10', '2026-04-22 08:00:10'),
(2051, 1051, 1500.00, 'online', 'paid', 'pi_seed_1051', 'link_seed_1051', 'gcash', '2026-04-21 10:30:00', NULL, NULL, NULL, NULL, '2026-04-22 08:01:10', '2026-04-22 08:01:10'),
(2052, 1052, 500.00, 'cash', 'paid', NULL, NULL, NULL, '2026-04-20 14:30:00', 1, '2026-04-20 14:35:00', NULL, NULL, '2026-04-22 08:02:10', '2026-04-22 08:02:10'),
(2053, 1053, 500.00, 'online', 'unpaid', NULL, 'link_seed_1053', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-22 08:00:10', '2026-04-22 08:00:10'),
(2054, 1054, 2000.00, 'online', 'refunded', 'pi_seed_1054', 'link_seed_1054', 'bdo', '2026-04-21 15:45:00', NULL, NULL, 'Refund processed after cancellation.', '2026-04-21 16:10:00', '2026-04-22 08:01:10', '2026-04-22 08:01:10'),
(2055, 1055, 2000.00, 'online', 'paid', 'pi_seed_1055', 'link_seed_1055', 'gcash', '2026-04-20 14:35:00', NULL, NULL, NULL, NULL, '2026-04-22 08:02:10', '2026-04-22 08:02:10'),
(2056, 1056, 500.00, 'online', 'unpaid', NULL, 'link_seed_1056', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-22 08:00:10', '2026-04-22 08:00:10'),
(2057, 1057, 1500.00, 'online', 'paid', 'pi_seed_1057', 'link_seed_1057', 'gcash', '2026-04-21 11:58:00', NULL, NULL, NULL, NULL, '2026-04-22 08:01:10', '2026-04-22 08:01:10'),
(2058, 1058, 500.00, 'cash', 'paid', NULL, NULL, NULL, '2026-04-20 14:30:00', 1, '2026-04-20 14:35:00', NULL, NULL, '2026-04-22 08:02:10', '2026-04-22 08:02:10'),
(2059, 1059, 500.00, 'online', 'unpaid', NULL, 'link_seed_1059', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-22 08:00:10', '2026-04-22 08:00:10'),
(2060, 1060, 1500.00, 'cash', 'unpaid', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-22 08:01:10', '2026-04-22 08:01:10'),
(2061, 1061, 2000.00, 'online', 'paid', 'pi_seed_1061', 'link_seed_1061', 'gcash', '2026-04-20 14:35:00', NULL, NULL, NULL, NULL, '2026-04-22 08:02:10', '2026-04-22 08:02:10'),
(2062, 1062, 500.00, 'online', 'unpaid', NULL, 'link_seed_1062', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-22 08:00:10', '2026-04-22 08:00:10'),
(2063, 1063, 1500.00, 'online', 'paid', 'pi_seed_1063', 'link_seed_1063', 'gcash', '2026-04-21 10:30:00', NULL, NULL, NULL, NULL, '2026-04-22 08:01:10', '2026-04-22 08:01:10'),
(2064, 1064, 500.00, 'cash', 'paid', NULL, NULL, NULL, '2026-04-20 14:30:00', 1, '2026-04-20 14:35:00', NULL, NULL, '2026-04-22 08:02:10', '2026-04-22 08:02:10'),
(2065, 1065, 500.00, 'online', 'unpaid', NULL, 'link_seed_1065', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-22 08:00:10', '2026-04-22 08:00:10'),
(2066, 1066, 2000.00, 'online', 'refunded', 'pi_seed_1066', 'link_seed_1066', 'bdo', '2026-04-21 15:45:00', NULL, NULL, 'Refund processed after cancellation.', '2026-04-21 16:10:00', '2026-04-22 08:01:10', '2026-04-22 08:01:10'),
(2067, 1067, 2000.00, 'online', 'paid', 'pi_seed_1067', 'link_seed_1067', 'gcash', '2026-04-20 14:35:00', NULL, NULL, NULL, NULL, '2026-04-22 08:02:10', '2026-04-22 08:02:10'),
(2068, 1068, 500.00, 'online', 'unpaid', NULL, 'link_seed_1068', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-22 08:00:10', '2026-04-22 08:00:10'),
(2069, 1069, 1500.00, 'online', 'paid', 'pi_seed_1069', 'link_seed_1069', 'gcash', '2026-04-21 10:30:00', NULL, NULL, NULL, NULL, '2026-04-22 08:01:10', '2026-04-22 08:01:10'),
(2070, 1070, 500.00, 'cash', 'paid', NULL, NULL, NULL, '2026-04-20 14:30:00', 1, '2026-04-20 14:35:00', NULL, NULL, '2026-04-22 08:02:10', '2026-04-22 08:02:10'),
(2071, 1071, 500.00, 'online', 'unpaid', NULL, 'link_seed_1071', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-22 08:00:10', '2026-04-22 08:00:10'),
(2072, 1072, 1500.00, 'online', 'paid', 'pi_seed_1072', 'link_seed_1072', 'gcash', '2026-04-21 11:58:00', NULL, NULL, NULL, NULL, '2026-04-22 08:01:10', '2026-04-22 08:01:10'),
(2073, 1073, 2000.00, 'online', 'paid', 'pi_seed_1073', 'link_seed_1073', 'gcash', '2026-04-20 14:35:00', NULL, NULL, NULL, NULL, '2026-04-22 08:02:10', '2026-04-22 08:02:10'),
(2074, 1074, 500.00, 'online', 'unpaid', NULL, 'link_seed_1074', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-22 08:00:10', '2026-04-22 08:00:10'),
(2075, 1075, 1500.00, 'online', 'paid', 'pi_seed_1075', 'link_seed_1075', 'gcash', '2026-04-21 10:30:00', NULL, NULL, NULL, NULL, '2026-04-22 08:01:10', '2026-04-22 08:01:10'),
(2076, 1076, 500.00, 'cash', 'paid', NULL, NULL, NULL, '2026-04-20 14:30:00', 1, '2026-04-20 14:35:00', NULL, NULL, '2026-04-22 08:02:10', '2026-04-22 08:02:10'),
(2077, 1077, 500.00, 'online', 'unpaid', NULL, 'link_seed_1077', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-22 08:00:10', '2026-04-22 08:00:10'),
(2078, 1078, 2000.00, 'online', 'refunded', 'pi_seed_1078', 'link_seed_1078', 'bdo', '2026-04-21 15:45:00', NULL, NULL, 'Refund processed after cancellation.', '2026-04-21 16:10:00', '2026-04-22 08:01:10', '2026-04-22 08:01:10'),
(2079, 1079, 2000.00, 'online', 'paid', 'pi_seed_1079', 'link_seed_1079', 'gcash', '2026-04-20 14:35:00', NULL, NULL, NULL, NULL, '2026-04-22 08:02:10', '2026-04-22 08:02:10'),
(2080, 1080, 500.00, 'online', 'unpaid', NULL, 'link_seed_1080', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-22 08:00:10', '2026-04-22 08:00:10'),
(2081, 1081, 1500.00, 'online', 'paid', 'pi_seed_1081', 'link_seed_1081', 'gcash', '2026-04-21 10:30:00', NULL, NULL, NULL, NULL, '2026-04-22 08:01:10', '2026-04-22 08:01:10'),
(2082, 1082, 500.00, 'cash', 'paid', NULL, NULL, NULL, '2026-04-20 14:30:00', 1, '2026-04-20 14:35:00', NULL, NULL, '2026-04-22 08:02:10', '2026-04-22 08:02:10'),
(2083, 1083, 500.00, 'online', 'unpaid', NULL, 'link_seed_1083', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-22 08:00:10', '2026-04-22 08:00:10'),
(2084, 1084, 1500.00, 'cash', 'unpaid', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-22 08:01:10', '2026-04-22 08:01:10'),
(2085, 1085, 2000.00, 'online', 'paid', 'pi_seed_1085', 'link_seed_1085', 'gcash', '2026-04-20 14:35:00', NULL, NULL, NULL, NULL, '2026-04-22 08:02:10', '2026-04-22 08:02:10'),
(2086, 1086, 500.00, 'online', 'unpaid', NULL, 'link_seed_1086', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-22 08:00:10', '2026-04-22 08:00:10'),
(2087, 1087, 1500.00, 'online', 'paid', 'pi_seed_1087', 'link_seed_1087', 'gcash', '2026-04-21 11:58:00', NULL, NULL, NULL, NULL, '2026-04-22 08:01:10', '2026-04-22 08:01:10'),
(2088, 1088, 500.00, 'cash', 'paid', NULL, NULL, NULL, '2026-04-20 14:30:00', 1, '2026-04-20 14:35:00', NULL, NULL, '2026-04-22 08:02:10', '2026-04-22 08:02:10'),
(2089, 1089, 500.00, 'online', 'unpaid', NULL, 'link_seed_1089', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-22 08:00:10', '2026-04-22 08:00:10'),
(2090, 1090, 2000.00, 'online', 'refunded', 'pi_seed_1090', 'link_seed_1090', 'bdo', '2026-04-21 15:45:00', NULL, NULL, 'Refund processed after cancellation.', '2026-04-21 16:10:00', '2026-04-22 08:01:10', '2026-04-22 08:01:10'),
(2091, 1091, 2000.00, 'online', 'paid', 'pi_seed_1091', 'link_seed_1091', 'gcash', '2026-04-20 14:35:00', NULL, NULL, NULL, NULL, '2026-04-22 08:02:10', '2026-04-22 08:02:10'),
(2092, 1092, 500.00, 'online', 'unpaid', NULL, 'link_seed_1092', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-22 08:00:10', '2026-04-22 08:00:10'),
(2093, 1093, 1500.00, 'online', 'paid', 'pi_seed_1093', 'link_seed_1093', 'gcash', '2026-04-21 10:30:00', NULL, NULL, NULL, NULL, '2026-04-22 08:01:10', '2026-04-22 08:01:10'),
(2094, 1094, 500.00, 'cash', 'paid', NULL, NULL, NULL, '2026-04-20 14:30:00', 1, '2026-04-20 14:35:00', NULL, NULL, '2026-04-22 08:02:10', '2026-04-22 08:02:10'),
(2095, 1095, 500.00, 'online', 'unpaid', NULL, 'link_seed_1095', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-22 08:00:10', '2026-04-22 08:00:10'),
(2096, 1096, 1500.00, 'cash', 'unpaid', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-22 08:01:10', '2026-04-22 08:01:10'),
(2097, 1097, 2000.00, 'online', 'paid', 'pi_seed_1097', 'link_seed_1097', 'gcash', '2026-04-20 14:35:00', NULL, NULL, NULL, NULL, '2026-04-22 08:02:10', '2026-04-22 08:02:10'),
(2098, 1098, 500.00, 'online', 'paid', 'ewc_3b5b5a8f-566a-4347-b98a-5b99096f8522', '69ecd584991c6b6d61d396a5', 'GCASH', '2026-04-25 22:54:13', NULL, NULL, NULL, NULL, '2026-04-22 08:00:10', '2026-04-25 22:54:13'),
(2099, 1099, 1500.00, 'online', 'paid', 'pi_seed_1099', 'link_seed_1099', 'gcash', '2026-04-21 10:30:00', NULL, NULL, NULL, NULL, '2026-04-22 08:01:10', '2026-04-22 08:01:10'),
(2100, 1100, 500.00, 'cash', 'paid', NULL, NULL, NULL, '2026-04-20 14:30:00', 1, '2026-04-20 14:35:00', NULL, NULL, '2026-04-22 08:02:10', '2026-04-22 08:02:10'),
(2101, 1101, 2000.00, 'online', 'paid', 'ewc_69fe6cd8-d6b3-4601-8ace-fa20f272611b', '69ecd362991c6b6d61d393e2', 'GCASH', '2026-04-25 22:45:21', NULL, NULL, NULL, NULL, '2026-04-24 22:09:55', '2026-04-25 22:45:21'),
(2102, 1102, 2000.00, 'online', 'paid', 'ewc_d3faa9fa-64e3-457a-9cf9-7f98d39815f7', '69ecd460991c6b6d61d39567', 'GCASH', '2026-04-25 22:49:23', NULL, NULL, NULL, NULL, '2026-04-25 11:01:45', '2026-04-25 22:49:23'),
(2103, 1103, 2000.00, 'online', 'unpaid', NULL, '69ec30e1991c6b6d61d2d1dc', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-25 11:11:12', '2026-04-25 11:11:32'),
(2104, 1104, 400.00, 'cash', 'unpaid', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-26 20:54:30', '2026-04-26 20:54:30'),
(2105, 1105, 1500.00, 'cash', 'unpaid', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-26 20:56:28', '2026-04-26 20:56:28'),
(2106, 1106, 2000.00, 'cash', 'unpaid', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-27 14:40:43', '2026-04-27 14:40:43'),
(2107, 1107, 8000.00, 'online', 'unpaid', NULL, '69ef06e48d80c53d02064655', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-27 14:47:28', '2026-04-27 14:49:08'),
(2108, 1108, 2000.00, 'online', 'paid', 'ewc_346c3fde-e4ae-4b92-bb7f-6afad1913a4d', '69ef070c8d80c53d0206467e', 'GCASH', '2026-04-27 14:50:19', NULL, NULL, NULL, NULL, '2026-04-27 14:49:32', '2026-04-27 14:50:19'),
(2109, 1109, 8000.00, 'online', 'unpaid', NULL, '69ef071773b99eb78a40f7c2', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-27 14:49:43', '2026-04-27 14:49:59'),
(2110, 1110, 2000.00, 'cash', 'unpaid', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-27 14:59:04', '2026-04-27 14:59:04'),
(2111, 1111, 8000.00, 'online', 'paid', 'ewc_2c071266-3afa-478a-92f3-8d68ca8da620', '69ef0c0dc0561af5db2dca83', 'GCASH', '2026-04-27 15:11:26', NULL, NULL, NULL, NULL, '2026-04-27 15:10:52', '2026-04-27 15:11:26'),
(2112, 1112, 8000.00, 'cash', 'unpaid', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-27 15:19:59', '2026-04-27 15:19:59'),
(2113, 1113, 8000.00, 'online', 'unpaid', NULL, '69ef0e6773b99eb78a40ff53', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-27 15:20:54', '2026-04-27 15:21:11'),
(2114, 1114, 8000.00, 'cash', 'unpaid', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-27 15:21:53', '2026-04-27 15:21:53'),
(2115, 1115, 8000.00, 'online', 'paid', 'ewc_77b759a0-c032-4dd8-8136-19d1432ffdd5', '69ef0ee073b99eb78a40ffee', 'GCASH', '2026-04-27 15:23:32', NULL, NULL, NULL, NULL, '2026-04-27 15:22:55', '2026-04-27 15:23:32'),
(2116, 1116, 8000.00, 'online', 'paid', 'ewc_233aa366-2bf4-430e-9ff0-db83ecc29594', '69f021d8c0561af5db2ec3c4', 'GCASH', '2026-04-28 10:58:18', NULL, NULL, NULL, NULL, '2026-04-28 10:55:43', '2026-04-28 10:58:18'),
(2117, 1117, 2500.00, 'online', 'paid', NULL, '6a0d167b0168694c2c375032', 'CREDIT_CARD', '2026-05-20 10:05:21', NULL, NULL, NULL, NULL, '2026-05-20 10:03:27', '2026-05-20 10:05:21');

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(10) UNSIGNED NOT NULL,
  `appointment_id` int(10) UNSIGNED NOT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL COMMENT '1–5 stars',
  `r_comment` text DEFAULT NULL,
  `is_visible` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `appointment_id`, `patient_id`, `rating`, `r_comment`, `is_visible`, `created_at`) VALUES
(3023, 1023, 1003, 5, 'Very smooth visit and friendly staff.', 1, '2026-04-21 09:00:00'),
(3026, 1026, 1006, 4, 'Good treatment and clear instructions.', 1, '2026-04-21 09:01:00'),
(3032, 1032, 1012, 5, 'Fast and professional service.', 1, '2026-04-21 09:02:00'),
(3038, 1038, 1018, 4, 'Nice experience overall, will come back again.', 1, '2026-04-21 09:03:00'),
(3040, 1040, 1020, 5, 'Excellent care and very accommodating.', 1, '2026-04-21 09:04:00'),
(3041, 1043, 1001, 4, 'Great care and very friendly staff.', 1, '2026-04-22 09:00:00'),
(3042, 1052, 1004, 5, 'Professional and comfortable experience.', 1, '2026-04-22 09:00:00'),
(3043, 1055, 1005, 4, 'Very satisfied with the treatment.', 1, '2026-04-22 09:00:00'),
(3044, 1061, 1007, 4, 'Fast, gentle, and efficient service.', 1, '2026-04-22 09:00:00'),
(3045, 1067, 1009, 4, 'Great care and very friendly staff.', 1, '2026-04-22 09:00:00'),
(3046, 1070, 1010, 5, 'Smooth visit and clear instructions.', 1, '2026-04-22 09:00:00'),
(3047, 1079, 1013, 4, 'Very satisfied with the treatment.', 1, '2026-04-22 09:00:00'),
(3048, 1088, 1016, 5, 'Helpful dentist and good follow-up advice.', 1, '2026-04-22 09:00:00'),
(3049, 1091, 1017, 4, 'Great care and very friendly staff.', 1, '2026-04-22 09:00:00'),
(3050, 1097, 1019, 4, 'Excellent service from start to finish.', 1, '2026-04-22 09:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `category` varchar(80) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `duration_minutes` smallint(5) UNSIGNED NOT NULL DEFAULT 30 COMMENT 'used to block time slots',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`id`, `name`, `category`, `description`, `price`, `duration_minutes`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Oral Prophylaxis (Regular Cleaning)', 'Preventive', 'Removal of plaque, tartar, and stains', 1000.00, 60, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(2, 'Oral Prophylaxis (Deep Cleaning)', 'Preventive', 'Deep scaling for heavy tartar buildup', 2000.00, 90, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(3, 'Fluoride Treatment', 'Preventive', 'Topical fluoride application for cavity prevention', 600.00, 30, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(4, 'Dental Sealants', 'Preventive', 'Protective coating applied to back teeth', 1000.00, 45, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(5, 'Pit and Fissure Sealant', 'Preventive', 'Sealing deep grooves to prevent decay', 700.00, 30, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(6, 'Tooth-Colored Filling (Composite)', 'Restorative', 'Composite resin filling for cavities', 2000.00, 45, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(7, 'Amalgam Filling', 'Restorative', 'Silver amalgam filling for back teeth', 1500.00, 45, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(8, 'Inlay / Onlay', 'Restorative', 'Custom-made filling fitted inside or over a tooth', 5000.00, 60, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(9, 'Dental Crown (Porcelain)', 'Restorative', 'Full coverage cap for damaged or weakened tooth', 10000.00, 90, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(10, 'Dental Crown (Metal)', 'Restorative', 'Metal alloy crown for strength', 5000.00, 90, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(11, 'Dental Bridge', 'Restorative', 'Fixed replacement for one or more missing teeth', 15000.00, 90, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(12, 'Root Canal Treatment (Anterior)', 'Endodontics', 'Root canal for front teeth', 3500.00, 60, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(13, 'Root Canal Treatment (Premolar)', 'Endodontics', 'Root canal for premolar teeth', 4500.00, 75, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(14, 'Root Canal Treatment (Molar)', 'Endodontics', 'Root canal for molar teeth', 5500.00, 90, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(15, 'Pulpotomy', 'Endodontics', 'Partial removal of dental pulp (primary teeth)', 2500.00, 45, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(16, 'Simple Tooth Extraction', 'Oral Surgery', 'Removal of erupted tooth', 1200.00, 30, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(17, 'Surgical Tooth Extraction', 'Oral Surgery', 'Removal of impacted or broken tooth', 3000.00, 60, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(18, 'Wisdom Tooth Extraction', 'Oral Surgery', 'Removal of third molar', 3500.00, 60, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(19, 'Alveoloplasty', 'Oral Surgery', 'Bone reshaping after extraction', 2000.00, 45, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(20, 'Scaling and Root Planing', 'Periodontics', 'Deep cleaning below the gum line', 2000.00, 60, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(21, 'Gum Treatment (Gingivectomy)', 'Periodontics', 'Removal of excess or diseased gum tissue', 3000.00, 60, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(22, 'Curettage', 'Periodontics', 'Removal of infected tissue from gum pockets', 1500.00, 45, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(23, 'Complete Denture (Upper or Lower)', 'Prosthodontics', 'Full removable denture for edentulous arch', 10000.00, 90, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(24, 'Partial Denture (Acrylic)', 'Prosthodontics', 'Removable partial acrylic denture', 7000.00, 75, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(25, 'Partial Denture (Flexible)', 'Prosthodontics', 'Flexible Valplast partial denture', 8500.00, 75, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(26, 'Immediate Denture', 'Prosthodontics', 'Denture placed immediately after extraction', 12000.00, 90, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(27, 'Denture Relining', 'Prosthodontics', 'Refitting of existing denture base', 2500.00, 60, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(28, 'Denture Repair', 'Prosthodontics', 'Repair of broken or cracked denture', 1000.00, 45, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(29, 'Orthodontic Consultation', 'Orthodontics', 'Assessment and treatment planning for braces', 600.00, 30, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(30, 'Metal Braces (Full Arch)', 'Orthodontics', 'Traditional metal bracket and wire braces', 100000.00, 90, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(31, 'Ceramic Braces (Full Arch)', 'Orthodontics', 'Tooth-colored ceramic bracket braces', 125000.00, 90, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(32, 'Retainer (Hawley)', 'Orthodontics', 'Removable Hawley retainer after braces', 4000.00, 30, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(33, 'Retainer (Fixed/Bonded)', 'Orthodontics', 'Bonded wire retainer behind teeth', 3000.00, 30, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(34, 'Teeth Whitening (In-Office)', 'Cosmetic', 'Professional bleaching for immediate results', 2000.00, 45, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(35, 'Teeth Whitening (Take-Home Kit)', 'Cosmetic', 'Custom tray whitening kit for home use', 1500.00, 20, 1, '2026-03-20 15:50:42', '2026-03-28 08:23:36'),
(36, 'Dental Veneers (Porcelain)', 'Cosmetic', 'Thin porcelain shells bonded to front teeth', 8000.00, 90, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(37, 'Dental Veneers (Composite)', 'Cosmetic', 'Composite resin veneers for smile enhancement', 2000.00, 40, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(38, 'Diastema Closure', 'Cosmetic', 'Closing gaps between teeth with composite', 3000.00, 60, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(39, 'Smile Makeover Consultation', 'Cosmetic', 'Comprehensive cosmetic treatment planning', 750.00, 30, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(40, 'Pediatric Dental Check-Up', 'Pediatric', 'Routine dental exam for children', 600.00, 30, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(41, 'Stainless Steel Crown (Pedia)', 'Pediatric', 'Prefabricated crown for primary teeth', 2000.00, 45, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(42, 'Space Maintainer', 'Pediatric', 'Appliance to hold space after early tooth loss', 1500.00, 45, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(43, 'Pit and Fissure Sealant (Pedia)', 'Pediatric', 'Sealant application for children', 600.00, 30, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(44, 'Dental Implant Consultation', 'Implants', 'Assessment and planning for implant placement', 750.00, 30, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(45, 'Single Tooth Implant', 'Implants', 'Titanium implant with crown for single missing tooth', 40000.00, 90, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(46, 'Implant-Supported Denture', 'Implants', 'Denture anchored on dental implants', 70000.00, 90, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(47, 'Dental X-Ray (Periapical)', 'Diagnostic', 'X-ray of individual tooth and root', 400.00, 15, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(48, 'Dental X-Ray (Panoramic)', 'Diagnostic', 'Full-mouth panoramic radiograph', 1000.00, 15, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(49, 'Dental X-Ray (Bitewing)', 'Diagnostic', 'X-ray to detect cavities between teeth', 400.00, 15, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(50, 'Comprehensive Oral Examination', 'Diagnostic', 'Full dental health assessment', 600.00, 30, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28'),
(51, 'Periodontal Charting', 'Diagnostic', 'Detailed measurement of gum pockets', 800.00, 30, 1, '2026-03-20 15:50:42', '2026-04-24 20:15:28');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(10) UNSIGNED NOT NULL,
  `setting_key` varchar(80) NOT NULL,
  `s_value` text DEFAULT NULL,
  `updated_by` int(10) UNSIGNED DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `setting_key`, `s_value`, `updated_by`, `updated_at`) VALUES
(1, 'announcement_banner', 'Announcements \"shows announcement when admin edits it at the settings\"', 1, '2026-04-23 11:03:24'),
(2, 'announcement_active', '1', 1, '2026-03-28 22:24:44'),
(3, 'clinic_open_time', '09:30', 1, '2026-03-25 17:04:38'),
(4, 'clinic_close_time', '17:00', 1, '2026-03-25 13:29:26'),
(5, 'slot_interval_minutes', '15', 1, '2026-03-25 17:04:38'),
(6, 'max_bookings_per_slot', '1', NULL, '2026-03-20 15:50:42'),
(7, 'clinic_name', 'AGL Dental Point Clinic', 1, '2026-03-25 13:29:25'),
(8, 'clinic_address', 'Beatriz D. Durano St, Danao, 6004 Cebu', 1, '2026-03-28 10:14:06'),
(9, 'clinic_phone', '+63 922 239 1201', 1, '2026-04-23 11:03:23'),
(10, 'clinic_email', 'toothpick713@gmail.com', 1, '2026-04-23 11:03:23'),
(11, 'google_maps_embed', 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d980.6803616498925!2d124.02599298990539!3d10.522591879392019!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x33a9b1742e9aea29%3A0xfae0b4fe304d5853!2sAGL%20Dental%20Point%20Clinic!5e0!3m2!1sen!2sph!4v1774663888694!5m2!1sen!2sph', 1, '2026-03-28 10:12:43'),
(112, 'lunch_break_enabled', '1', 1, '2026-03-28 22:23:39'),
(113, 'lunch_break_start', '12:00', 1, '2026-03-28 22:23:39'),
(114, 'lunch_break_end', '13:30', 1, '2026-03-28 22:23:39');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `role` enum('admin','dentist','patient') NOT NULL,
  `email` varchar(180) NOT NULL,
  `user_password` varchar(255) DEFAULT NULL COMMENT 'NULL for Google-only accounts',
  `remember_token` varchar(64) DEFAULT NULL,
  `google_id` varchar(128) DEFAULT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `first_name` varchar(80) DEFAULT NULL,
  `last_name` varchar(80) DEFAULT NULL,
  `gender` enum('male','female','prefer_not_to_say') DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `profile_photo` varchar(255) DEFAULT NULL COMMENT 'relative path to upload',
  `emergency_name` varchar(120) DEFAULT NULL,
  `emergency_phone` varchar(30) DEFAULT NULL,
  `emergency_relation` varchar(60) DEFAULT NULL,
  `blood_type` enum('A+','A-','B+','B-','AB+','AB-','O+','O-','Unknown') DEFAULT NULL,
  `allergies` text DEFAULT NULL COMMENT 'medications, anesthesia, etc.',
  `current_medications` text DEFAULT NULL,
  `medical_conditions` text DEFAULT NULL COMMENT 'diabetes, hypertension, heart condition, etc.',
  `last_dental_visit` date DEFAULT NULL,
  `failed_attempts` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `profile_completed` tinyint(1) NOT NULL DEFAULT 0,
  `bio` text DEFAULT NULL COMMENT 'Dentist biography for the about section',
  `specializations` text DEFAULT NULL COMMENT 'Comma-separated dentist specializations',
  `years_practice` int(3) DEFAULT NULL COMMENT 'Years of practice',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `role`, `email`, `user_password`, `remember_token`, `google_id`, `is_verified`, `is_active`, `first_name`, `last_name`, `gender`, `date_of_birth`, `phone`, `address`, `profile_photo`, `emergency_name`, `emergency_phone`, `emergency_relation`, `blood_type`, `allergies`, `current_medications`, `medical_conditions`, `last_dental_visit`, `failed_attempts`, `locked_until`, `profile_completed`, `bio`, `specializations`, `years_practice`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'cjhocelkim@gmail.com', '$2y$12$ycEUfySAChSYAAjijIEXc.Ui7jEIvzgDlSE6zQpQi3bPQ612QiQIW', '0a5c9bbef1d56c80b8401018a66c3e68fa788f940d38ebb1175e1119d12284bf', NULL, 1, 1, 'admin', 'test', 'prefer_not_to_say', '0000-00-00', '', '', 'admin_1_1774764340.png', '', '', '', NULL, NULL, NULL, NULL, NULL, 0, NULL, 1, NULL, NULL, NULL, '2026-03-20 15:50:42', '2026-05-20 09:58:37'),
(2, 'dentist', 'calezakim@gmail.com', '$2y$12$TkuAJko4LXNfQH0UAiqZYehxp5eS3uwLDNeHnn0p1NKNv9PbVGM4O', NULL, '115919158070074568164', 1, 1, 'Araceli', 'Lao', 'female', '1990-12-12', '', '', 'dentist_2_1774759523.jpg', '', '', '', NULL, NULL, NULL, NULL, NULL, 0, NULL, 1, 'AGL Dental Point Clinic is located at Beatriz D. Durano St, Danao City, 6004 Cebu, Philippines. The clinic specializes in various dental services, including dental fillings, dental implants, dental crowns, root canal treatment, dental braces, and dental consultations. They aim to provide affordable prices and exceptional care to help patients achieve their perfect smile.', 'General Dentistry, Orthodontics, Oral Surgery', 8, '2026-03-20 15:50:42', '2026-05-20 09:54:51'),
(3, 'patient', 'joworskie.baby@gmail.com', '$2y$12$RvaarThErHdZCbdMUT5F8em5UN8YKLntfSmPa09wnKZy7zcPwkHBm', NULL, NULL, 1, 1, 'Patient', 'Test', 'male', '2000-11-12', '09703069836', 'poblacion, carmen, cebu,', 'patient_3_1774161771.png', '', '', '', 'Unknown', '', '', '', '2026-03-01', 0, NULL, 1, NULL, NULL, NULL, '2026-03-22 14:40:50', '2026-04-28 10:49:03'),
(5, 'patient', 'yooton024@gmail.com', '$2y$12$Xq9jm.D5w4wBftP4s6zPg.4EoVPEO8P7HuiOQylaWCpMav6oJm/iW', NULL, NULL, 1, 1, 'thirdy', 'pogi', '', '0000-00-00', '', '', NULL, '', '', '', '', '', '', '', '0000-00-00', 0, NULL, 1, NULL, NULL, NULL, '2026-03-29 07:26:41', '2026-03-29 07:31:06'),
(1001, 'patient', 'seed01@example.com', '$2y$10$061Y8PI5WaMfb.nxIan7sudj30gWwQn4eTBeYBfsHK8nvnuPJiZkS', 'e9ca4c502794d28e5c3110b713c2fec9c506a6f272d5a97dee6ac05e8dfdb317', NULL, 1, 1, 'Anna', 'Reyes', 'female', '1998-02-14', '09170000001', 'Cebu City', NULL, NULL, NULL, NULL, 'O+', NULL, NULL, NULL, '2026-03-01', 0, NULL, 1, NULL, NULL, NULL, '2026-04-20 08:00:00', '2026-04-28 10:11:55'),
(1002, 'patient', 'seed02@example.com', '$2y$10$061Y8PI5WaMfb.nxIan7sudj30gWwQn4eTBeYBfsHK8nvnuPJiZkS', NULL, NULL, 1, 1, 'Ben', 'Cruz', 'male', '1997-07-09', '09170000002', 'Mandaue City', NULL, NULL, NULL, NULL, 'A+', NULL, NULL, NULL, '2026-03-10', 0, NULL, 1, NULL, NULL, NULL, '2026-04-20 08:01:00', '2026-04-20 08:01:00'),
(1003, 'patient', 'seed03@example.com', '$2y$10$061Y8PI5WaMfb.nxIan7sudj30gWwQn4eTBeYBfsHK8nvnuPJiZkS', NULL, NULL, 1, 1, 'Cara', 'Santos', 'female', '1999-11-22', '09170000003', 'Lapu-Lapu City', NULL, NULL, NULL, NULL, 'B+', NULL, NULL, NULL, '2026-03-15', 0, NULL, 1, NULL, NULL, NULL, '2026-04-20 08:02:00', '2026-04-20 08:02:00'),
(1004, 'patient', 'seed04@example.com', '$2y$10$061Y8PI5WaMfb.nxIan7sudj30gWwQn4eTBeYBfsHK8nvnuPJiZkS', NULL, NULL, 1, 1, 'Dylan', 'Garcia', 'male', '1996-05-30', '09170000004', 'Talisay City', NULL, NULL, NULL, NULL, 'AB+', NULL, NULL, NULL, '2026-03-08', 0, NULL, 1, NULL, NULL, NULL, '2026-04-20 08:03:00', '2026-04-20 08:03:00'),
(1005, 'patient', 'seed05@example.com', '$2y$10$061Y8PI5WaMfb.nxIan7sudj30gWwQn4eTBeYBfsHK8nvnuPJiZkS', NULL, NULL, 1, 1, 'Ella', 'Mendoza', 'female', '2000-01-18', '09170000005', 'Consolacion', NULL, NULL, NULL, NULL, 'Unknown', NULL, NULL, NULL, '2026-02-25', 0, NULL, 1, NULL, NULL, NULL, '2026-04-20 08:04:00', '2026-04-20 08:04:00'),
(1006, 'patient', 'seed06@example.com', '$2y$10$061Y8PI5WaMfb.nxIan7sudj30gWwQn4eTBeYBfsHK8nvnuPJiZkS', NULL, NULL, 1, 1, 'Finn', 'Lopez', 'male', '1995-09-03', '09170000006', 'Cebu City', NULL, NULL, NULL, NULL, 'O-', NULL, NULL, NULL, '2026-03-12', 0, NULL, 1, NULL, NULL, NULL, '2026-04-20 08:05:00', '2026-04-20 08:05:00'),
(1007, 'patient', 'seed07@example.com', '$2y$10$061Y8PI5WaMfb.nxIan7sudj30gWwQn4eTBeYBfsHK8nvnuPJiZkS', NULL, NULL, 1, 1, 'Grace', 'Torres', 'female', '1994-12-01', '09170000007', 'Naga City', NULL, NULL, NULL, NULL, 'A-', NULL, NULL, NULL, '2026-03-20', 0, NULL, 1, NULL, NULL, NULL, '2026-04-20 08:06:00', '2026-04-20 08:06:00'),
(1008, 'patient', 'seed08@example.com', '$2y$10$061Y8PI5WaMfb.nxIan7sudj30gWwQn4eTBeYBfsHK8nvnuPJiZkS', NULL, NULL, 1, 1, 'Hugo', 'Navarro', 'male', '1993-04-21', '09170000008', 'Minglanilla', NULL, NULL, NULL, NULL, 'B-', NULL, NULL, NULL, '2026-03-04', 0, NULL, 1, NULL, NULL, NULL, '2026-04-20 08:07:00', '2026-04-20 08:07:00'),
(1009, 'patient', 'seed09@example.com', '$2y$10$061Y8PI5WaMfb.nxIan7sudj30gWwQn4eTBeYBfsHK8nvnuPJiZkS', NULL, NULL, 1, 1, 'Ivy', 'Navarro', 'female', '1998-08-11', '09170000009', 'Mandaue City', NULL, NULL, NULL, NULL, 'O+', NULL, NULL, NULL, '2026-03-18', 0, NULL, 1, NULL, NULL, NULL, '2026-04-20 08:08:00', '2026-04-20 08:08:00'),
(1010, 'patient', 'seed10@example.com', '$2y$10$061Y8PI5WaMfb.nxIan7sudj30gWwQn4eTBeYBfsHK8nvnuPJiZkS', NULL, NULL, 1, 1, 'Jules', 'Fernandez', 'male', '1997-10-06', '09170000010', 'Talisay City', NULL, NULL, NULL, NULL, 'AB-', NULL, NULL, NULL, '2026-03-26', 0, NULL, 1, NULL, NULL, NULL, '2026-04-20 08:09:00', '2026-04-20 08:09:00'),
(1011, 'patient', 'seed11@example.com', '$2y$10$061Y8PI5WaMfb.nxIan7sudj30gWwQn4eTBeYBfsHK8nvnuPJiZkS', NULL, NULL, 1, 1, 'Kara', 'Lim', 'female', '2001-06-14', '09170000011', 'Liloan', NULL, NULL, NULL, NULL, 'Unknown', NULL, NULL, NULL, '2026-03-14', 0, NULL, 1, NULL, NULL, NULL, '2026-04-20 08:10:00', '2026-04-20 08:10:00'),
(1012, 'patient', 'seed12@example.com', '$2y$10$061Y8PI5WaMfb.nxIan7sudj30gWwQn4eTBeYBfsHK8nvnuPJiZkS', NULL, NULL, 1, 0, 'Leo', 'Paz', 'male', '1992-03-05', '09170000012', 'Cebu City', NULL, NULL, NULL, NULL, 'A+', NULL, NULL, NULL, '2026-02-28', 0, NULL, 1, NULL, NULL, NULL, '2026-04-20 08:11:00', '2026-04-26 08:11:57'),
(1013, 'patient', 'seed13@example.com', '$2y$10$061Y8PI5WaMfb.nxIan7sudj30gWwQn4eTBeYBfsHK8nvnuPJiZkS', NULL, NULL, 1, 1, 'Mia', 'Dizon', 'female', '1999-01-23', '09170000013', 'Cordova', NULL, NULL, NULL, NULL, 'B+', NULL, NULL, NULL, '2026-03-22', 0, NULL, 1, NULL, NULL, NULL, '2026-04-20 08:12:00', '2026-04-20 08:12:00'),
(1014, 'patient', 'seed14@example.com', '$2y$10$061Y8PI5WaMfb.nxIan7sudj30gWwQn4eTBeYBfsHK8nvnuPJiZkS', NULL, NULL, 1, 1, 'Noah', 'Diaz', 'male', '1996-11-09', '09170000014', 'Carcar City', NULL, NULL, NULL, NULL, 'O-', NULL, NULL, NULL, '2026-03-16', 0, NULL, 1, NULL, NULL, NULL, '2026-04-20 08:13:00', '2026-04-20 08:13:00'),
(1015, 'patient', 'seed15@example.com', '$2y$10$061Y8PI5WaMfb.nxIan7sudj30gWwQn4eTBeYBfsHK8nvnuPJiZkS', NULL, NULL, 1, 1, 'Owen', 'Quinto', 'male', '1995-02-27', '09170000015', 'Cebu City', NULL, NULL, NULL, NULL, 'AB+', NULL, NULL, NULL, '2026-03-06', 0, NULL, 1, NULL, NULL, NULL, '2026-04-20 08:14:00', '2026-04-20 08:14:00'),
(1016, 'patient', 'seed16@example.com', '$2y$10$061Y8PI5WaMfb.nxIan7sudj30gWwQn4eTBeYBfsHK8nvnuPJiZkS', NULL, NULL, 1, 0, 'Pia', 'Rivera', 'female', '2000-07-19', '09170000016', 'Minglanilla', NULL, NULL, NULL, NULL, 'A-', NULL, NULL, NULL, '2026-03-24', 0, NULL, 1, NULL, NULL, NULL, '2026-04-20 08:15:00', '2026-04-26 08:11:53'),
(1017, 'patient', 'seed17@example.com', '$2y$10$061Y8PI5WaMfb.nxIan7sudj30gWwQn4eTBeYBfsHK8nvnuPJiZkS', NULL, NULL, 1, 1, 'Quin', 'Salazar', 'male', '1998-05-08', '09170000017', 'Consolacion', NULL, NULL, NULL, NULL, 'B-', NULL, NULL, NULL, '2026-03-30', 0, NULL, 1, NULL, NULL, NULL, '2026-04-20 08:16:00', '2026-04-20 08:16:00'),
(1018, 'patient', 'seed18@example.com', '$2y$10$061Y8PI5WaMfb.nxIan7sudj30gWwQn4eTBeYBfsHK8nvnuPJiZkS', NULL, NULL, 1, 1, 'Ria', 'Vargas', 'female', '1997-12-17', '09170000018', 'Talisay City', NULL, NULL, NULL, NULL, 'O+', NULL, NULL, NULL, '2026-03-02', 0, NULL, 1, NULL, NULL, NULL, '2026-04-20 08:17:00', '2026-04-20 08:17:00'),
(1019, 'patient', 'seed19@example.com', '$2y$10$061Y8PI5WaMfb.nxIan7sudj30gWwQn4eTBeYBfsHK8nvnuPJiZkS', NULL, NULL, 1, 1, 'Sam', 'Delos Reyes', 'male', '1994-09-28', '09170000019', 'Lapu-Lapu City', NULL, NULL, NULL, NULL, 'Unknown', NULL, NULL, NULL, '2026-03-11', 0, NULL, 1, NULL, NULL, NULL, '2026-04-20 08:18:00', '2026-04-20 08:18:00'),
(1020, 'patient', 'seed20@example.com', '$2y$10$061Y8PI5WaMfb.nxIan7sudj30gWwQn4eTBeYBfsHK8nvnuPJiZkS', NULL, NULL, 1, 1, 'Tess', 'Morales', 'female', '1996-10-02', '09170000020', 'Cebu City', NULL, NULL, NULL, NULL, 'A+', NULL, NULL, NULL, '2026-03-21', 0, NULL, 1, NULL, NULL, NULL, '2026-04-20 08:19:00', '2026-04-25 22:53:35'),
(1021, 'patient', 'jusenil2021@gmail.com', '$2y$12$R3gW3Ee63QnIS1L/7p/qL.UGYDF9n7jztTQDxIlQ67en.rbg5NZ3S', 'a8c32f6dd7d9cd0433cc6991f54855634949fdc460c01b285423dff732d6118b', NULL, 1, 1, 'Jusenil', 'Rosal', '', '2005-09-11', '09120195077', 'Basak, Compostela, Cebu', 'patient_1021_1777271934.jpg', 'Jeney Vilar', '09564516903', 'Girlfriend', '', '', '', '', '0000-00-00', 0, NULL, 1, NULL, NULL, NULL, '2026-04-27 14:20:42', '2026-04-27 14:57:51'),
(1022, 'patient', 'salvadormarkanthony05@gmail.com', '$2y$12$rGWIYSRlQMSO6Fr7M5mqm.pz81wwLoRtD1cWhr/U72FmvtUAuJ3P.', '5a064cbae9a3c8404d4ed0154f19f473c2c487c2183c976207c6b0f9420462a5', NULL, 1, 1, 'Mark Anthony', 'Salvador', 'male', '2026-04-11', '09458915142', 'Cogon cruz danao city', NULL, '', '', '', '', '', '', '', '0000-00-00', 0, NULL, 1, NULL, NULL, NULL, '2026-04-27 14:36:47', '2026-04-27 14:49:45'),
(1023, 'patient', 'hedgelempas@gmail.com', '$2y$12$08IuhifXMspfwd7bAEfcZuvYzNM9Pf6ZQxol8KgfiDJeMXtLMmV7C', NULL, '116135210585133518618', 1, 1, 'Hedgel', 'Empas', 'male', '2003-11-13', '09380889917', 'jubay liloan cebu', 'patient_1023_1777272683.jpg', 'heide', '', 'mother', 'B+', 'none', 'none', 'none', '2026-04-27', 0, NULL, 1, NULL, NULL, NULL, '2026-04-27 14:45:31', '2026-04-27 14:51:23'),
(1024, 'patient', 'vilarjeneyfer4@gmail.com', NULL, NULL, '111418392812601252773', 1, 1, 'Jeney Fer', 'Vilar', 'female', '2007-12-03', '09564516903', 'TAG-UBE COMPOSTELA CEBU', 'patient_1024_1777273010.jpg', 'fren', '09564516903', 'sister', 'Unknown', '', '', '', '2026-04-26', 0, NULL, 1, NULL, NULL, NULL, '2026-04-27 14:47:27', '2026-04-27 14:56:50'),
(1025, 'patient', 'burikat535@gmail.com', '$2y$12$G7u3m/Phkg0RZwg2IumyPug/CCryAdUyZjCWQSLzWTOjEysqSPt/a', '707ddbb3089d63c9945918972bb689f6cbd8c4ec42d5c6afa2de595c07d0e34c', NULL, 1, 1, 'narcel', 'montesioso', '', '0000-00-00', '236569', '', NULL, '', '', '', '', '', '', '', '0000-00-00', 0, NULL, 1, NULL, NULL, NULL, '2026-04-28 10:51:39', '2026-04-28 10:54:39'),
(1026, 'patient', 'javierjandaniel@gmail.com', NULL, NULL, '104781859689651321281', 1, 1, 'Javier,', 'Jandaniel L.', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL, '2026-05-20 09:56:15', '2026-05-20 09:56:15'),
(1027, 'patient', 'natski45610@gmail.com', '$2y$12$R4VzQs8WqtDOjCIgJYHX5eN/hg0YjZLAFxIIHrLay277mU7CSaOkK', NULL, '102933828274340182253', 1, 1, 'Jandaniel', 'Javier', '', '2027-03-18', '+63123456789', 'aaaaaaaaaaaa, Danao City', NULL, 'Precolles, Jeff', '09123456789', 'Student', 'A+', '', '', '', '2027-04-30', 0, NULL, 1, NULL, NULL, NULL, '2026-05-20 09:57:07', '2026-05-20 10:01:36');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `service_id` (`service_id`),
  ADD KEY `cancelled_by` (`cancelled_by`),
  ADD KEY `idx_patient` (`patient_id`),
  ADD KEY `idx_date` (`appointment_date`),
  ADD KEY `idx_a_status` (`a_status`);

--
-- Indexes for table `blocked_slots`
--
ALTER TABLE `blocked_slots`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_date` (`blocked_date`);

--
-- Indexes for table `csrf_tokens`
--
ALTER TABLE `csrf_tokens`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_session` (`session_id`);

--
-- Indexes for table `email_verifications`
--
ALTER TABLE `email_verifications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `faqs`
--
ALTER TABLE `faqs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email_time` (`email`,`attempted_at`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_read` (`user_id`,`is_read`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `appointment_id` (`appointment_id`),
  ADD KEY `marked_paid_by` (`marked_paid_by`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `appointment_id` (`appointment_id`),
  ADD KEY `patient_id` (`patient_id`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`),
  ADD KEY `updated_by` (`updated_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `google_id` (`google_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1118;

--
-- AUTO_INCREMENT for table `blocked_slots`
--
ALTER TABLE `blocked_slots`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `csrf_tokens`
--
ALTER TABLE `csrf_tokens`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `email_verifications`
--
ALTER TABLE `email_verifications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `faqs`
--
ALTER TABLE `faqs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=160;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=748;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2118;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3077;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=154;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1028;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `appointments`
--
ALTER TABLE `appointments`
  ADD CONSTRAINT `appointments_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `appointments_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`),
  ADD CONSTRAINT `appointments_ibfk_3` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `blocked_slots`
--
ALTER TABLE `blocked_slots`
  ADD CONSTRAINT `blocked_slots_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `email_verifications`
--
ALTER TABLE `email_verifications`
  ADD CONSTRAINT `email_verifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD CONSTRAINT `password_resets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`marked_paid_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`patient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `settings`
--
ALTER TABLE `settings`
  ADD CONSTRAINT `settings_ibfk_1` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

DELIMITER $$
--
-- Events
--
CREATE DEFINER=`root`@`localhost` EVENT `auto_complete_appointments` ON SCHEDULE EVERY 15 MINUTE STARTS '2026-04-23 12:11:59' ON COMPLETION NOT PRESERVE ENABLE DO BEGIN
  UPDATE appointments a
  JOIN payments p ON p.appointment_id = a.id
  SET a.a_status = 'completed',
      a.certificate_issued = 1,
      a.updated_at = NOW()
  WHERE a.a_status = 'confirmed'
    AND p.p_status = 'paid'
    AND TIMESTAMP(a.appointment_date, a.end_time) <= NOW();
END$$

DELIMITER ;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

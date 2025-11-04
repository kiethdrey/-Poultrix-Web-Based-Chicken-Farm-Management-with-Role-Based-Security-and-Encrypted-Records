-- phpMyAdmin SQL Dump
-- version 4.9.5
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Nov 03, 2025 at 08:45 AM
-- Server version: 10.6.16-MariaDB-cll-lve
-- PHP Version: 7.4.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `xthmlwjf_poultrix_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `AUDIT_LOG`
--

CREATE TABLE `AUDIT_LOG` (
  `LogID` int(11) NOT NULL,
  `UserID` int(11) NOT NULL,
  `Action` varchar(255) NOT NULL,
  `Timestamp` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `AUDIT_LOG`
--

INSERT INTO `AUDIT_LOG` (`LogID`, `UserID`, `Action`, `Timestamp`) VALUES
(1, 1, 'Admin logged in', '2025-10-19 12:32:36'),
(2, 1, 'Created new farm: Sunrise Poultry Farm', '2025-10-19 12:32:36'),
(3, 1, 'Created new farm: Green Valley Farms', '2025-10-19 12:32:36'),
(4, 1, 'Added new flock to Sunrise Poultry', '2025-10-19 12:32:36'),
(5, 1, 'Updated inventory: Layer Feed', '2025-10-19 12:32:36'),
(6, 1, 'System check performed', '2025-10-19 12:32:36');

-- --------------------------------------------------------

--
-- Table structure for table `AUTOMATION_ACTIVITY_LOG`
--

CREATE TABLE `AUTOMATION_ACTIVITY_LOG` (
  `log_id` int(11) NOT NULL,
  `activity_type` varchar(255) NOT NULL,
  `details` text DEFAULT NULL,
  `status` varchar(50) NOT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `AUTOMATION_SETTINGS`
--

CREATE TABLE `AUTOMATION_SETTINGS` (
  `id` int(11) NOT NULL,
  `auto_archive_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `auto_archive_days` int(11) NOT NULL DEFAULT 90,
  `auto_delete_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `auto_delete_months` int(11) NOT NULL DEFAULT 6,
  `cleanup_time` time NOT NULL DEFAULT '02:00:00',
  `last_run_time` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `AUTOMATION_SETTINGS`
--

INSERT INTO `AUTOMATION_SETTINGS` (`id`, `auto_archive_enabled`, `auto_archive_days`, `auto_delete_enabled`, `auto_delete_months`, `cleanup_time`, `last_run_time`) VALUES
(1, 1, 90, 1, 6, '02:00:00', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `EXPENSE`
--

CREATE TABLE `EXPENSE` (
  `ExpenseID` int(11) NOT NULL,
  `Date` date NOT NULL,
  `Category` varchar(50) NOT NULL,
  `Amount` decimal(10,2) NOT NULL,
  `Description` text DEFAULT NULL,
  `Vendor` varchar(100) DEFAULT NULL,
  `FarmID` int(11) NOT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `UpdatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `IsDeleted` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `EXPENSE`
--

INSERT INTO `EXPENSE` (`ExpenseID`, `Date`, `Category`, `Amount`, `Description`, `Vendor`, `FarmID`, `CreatedAt`, `UpdatedAt`, `IsDeleted`) VALUES
(1, '2025-01-15', 'Feed', '4500.00', 'Purchase of 3 tons of layer feed', 'Springfield Feeds', 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(2, '2025-01-18', 'Utilities', '850.00', 'Electricity bill for January', 'State Electric Co.', 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(3, '2025-01-22', 'Medication', '350.00', 'Vaccination supplies', 'PharmaVet Inc.', 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(4, '2025-02-01', 'Labor', '3200.00', 'Worker salaries for January', NULL, 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(5, '2025-02-05', 'Feed', '3200.00', 'Purchase of broiler starter feed', 'Green Valley Grains', 2, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(6, '2025-02-10', 'Maintenance', '1200.00', 'Repair of ventilation system', 'Local Hardware', 2, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(7, '2025-02-15', 'Equipment', '2500.00', 'New automatic feeders', 'FarmTech Solutions', 3, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(8, '2025-02-20', 'Utilities', '720.00', 'Water and electricity', 'AquaPower', 3, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(9, '2025-03-01', 'Feed', '5200.00', 'Bulk feed purchase', 'Springfield Feeds', 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(10, '2025-03-05', 'Medication', '480.00', 'Antibiotics and supplements', 'PharmaVet Inc.', 2, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(11, '2025-03-12', 'Labor', '3500.00', 'Worker salaries for February', NULL, 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(12, '2025-03-18', 'Packaging', '350.00', 'Egg cartons - 500 dozen', 'Packaging Pros', 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(13, '2025-03-25', 'Equipment', '890.00', 'Replacement heat lamps', 'Local Hardware', 4, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(14, '2025-04-02', 'Utilities', '922.05', 'Monthly utilities', 'State Electric Co.', 1, '2025-10-19 12:32:36', '2025-11-03 12:33:47', 0);

-- --------------------------------------------------------

--
-- Table structure for table `FARM`
--

CREATE TABLE `FARM` (
  `FarmID` int(11) NOT NULL,
  `FarmName` varchar(100) NOT NULL,
  `Location` varchar(255) NOT NULL,
  `UserID` int(11) NOT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `UpdatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `IsDeleted` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `FARM`
--

INSERT INTO `FARM` (`FarmID`, `FarmName`, `Location`, `UserID`, `CreatedAt`, `UpdatedAt`, `IsDeleted`) VALUES
(1, 'Sunrise Poultry Farm', '123 Rural Road, Springfield County', 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(2, 'Green Valley Farms', '456 Green Valley Lane, Riverside County', 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(3, 'Golden Egg Ranch', '789 Ranch Drive, Mountain View County', 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(4, 'Hillside Poultry', '321 Hill Street, Lakeside County', 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0);

-- --------------------------------------------------------

--
-- Table structure for table `FLOCK`
--

CREATE TABLE `FLOCK` (
  `FlockID` int(11) NOT NULL,
  `FlockName` varchar(100) NOT NULL,
  `Breed` varchar(100) NOT NULL,
  `StartDate` date NOT NULL,
  `Quantity` int(11) NOT NULL,
  `FarmID` int(11) NOT NULL,
  `IsActive` tinyint(1) NOT NULL DEFAULT 1,
  `HealthStatus` varchar(50) NOT NULL DEFAULT 'Good',
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `UpdatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `IsDeleted` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `FLOCK`
--

INSERT INTO `FLOCK` (`FlockID`, `FlockName`, `Breed`, `StartDate`, `Quantity`, `FarmID`, `IsActive`, `HealthStatus`, `CreatedAt`, `UpdatedAt`, `IsDeleted`) VALUES
(1, 'Flock A - Layer Hens', 'Rhode Island Red', '2024-08-15', 500, 1, 1, 'Good', '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(2, 'Flock B - Young Layers', 'Leghorn', '2024-09-01', 450, 1, 1, 'Good', '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(3, 'Flock C - Broilers', 'Plymouth Rock', '2024-10-10', 380, 2, 1, 'Good', '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(4, 'Flock D - Free Range', 'Sussex', '2024-07-20', 420, 2, 1, 'Good', '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(5, 'Flock E - New Batch', 'Orpington', '2025-01-15', 300, 3, 1, 'Good', '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(6, 'Flock F - Mixed', 'Wyandotte', '2024-11-05', 350, 3, 1, 'Good', '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(7, 'Flock G - Organic', 'Australorp', '2024-06-01', 400, 4, 1, 'Good', '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(8, 'Flock H - Dark Eggs', 'Marans', '2024-12-20', 280, 1, 1, 'Good', '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0);

-- --------------------------------------------------------

--
-- Table structure for table `FLOCK_RECORD`
--

CREATE TABLE `FLOCK_RECORD` (
  `RecordID` int(11) NOT NULL,
  `Date` date NOT NULL,
  `RecordType` varchar(50) NOT NULL,
  `Quantity` int(11) DEFAULT NULL,
  `Cost` decimal(10,2) DEFAULT NULL,
  `Condition` varchar(100) DEFAULT NULL,
  `Medication` varchar(255) DEFAULT NULL,
  `Notes` text DEFAULT NULL,
  `FlockID` int(11) NOT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `UpdatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `IsDeleted` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `FLOCK_RECORD`
--

INSERT INTO `FLOCK_RECORD` (`RecordID`, `Date`, `RecordType`, `Quantity`, `Cost`, `Condition`, `Medication`, `Notes`, `FlockID`, `CreatedAt`, `UpdatedAt`, `IsDeleted`) VALUES
(1, '2024-08-15', 'Initial Stock', 500, '5000.00', 'Healthy', NULL, 'New batch of day-old chicks', 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(2, '2024-08-20', 'Vaccination', NULL, '250.00', 'Healthy', 'Newcastle Vaccine', 'First vaccination completed', 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(3, '2024-09-01', 'Health Check', NULL, NULL, 'Healthy', NULL, 'Regular health inspection - all birds healthy', 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(4, '2024-09-15', 'Mortality', 5, NULL, 'Normal', NULL, 'Natural mortality within expected range', 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(5, '2024-10-01', 'Medication', NULL, '180.00', 'Minor respiratory issues', 'Antibiotic Type A', 'Preventive treatment', 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(6, '2024-09-01', 'Initial Stock', 450, '4500.00', 'Healthy', NULL, 'Day-old chicks delivered', 2, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(7, '2024-09-07', 'Vaccination', NULL, '220.00', 'Healthy', 'Bronchitis Vaccine', 'Scheduled vaccination', 2, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(8, '2024-09-20', 'Mortality', 3, NULL, 'Normal', NULL, 'Expected early mortality', 2, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(9, '2024-10-15', 'Health Check', NULL, NULL, 'Excellent', NULL, 'Flock showing good growth', 2, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(10, '2024-10-10', 'Initial Stock', 380, '4180.00', 'Healthy', NULL, 'New flock established', 3, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(11, '2024-10-17', 'Vaccination', NULL, '200.00', 'Healthy', 'Newcastle Vaccine', 'First round vaccination', 3, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(12, '2024-11-01', 'Mortality', 4, NULL, 'Normal', NULL, 'Within acceptable range', 3, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(13, '2024-11-20', 'Medication', NULL, '150.00', 'Good', 'Vitamin Supplement', 'Nutritional boost', 3, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(14, '2024-07-20', 'Initial Stock', 420, '4620.00', 'Healthy', NULL, 'Summer batch started', 4, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(15, '2024-07-28', 'Vaccination', NULL, '220.00', 'Healthy', 'Combined Vaccine', 'Standard protocol', 4, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(16, '2024-08-15', 'Health Check', NULL, NULL, 'Good', NULL, 'Mid-growth inspection', 4, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(17, '2024-09-10', 'Mortality', 6, NULL, 'Normal', NULL, 'Expected mortality', 4, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0);

-- --------------------------------------------------------

--
-- Table structure for table `INVENTORY`
--

CREATE TABLE `INVENTORY` (
  `InventoryID` int(11) NOT NULL,
  `ItemName` varchar(100) NOT NULL,
  `Category` varchar(50) NOT NULL,
  `Supplier` varchar(255) DEFAULT NULL,
  `Quantity` decimal(10,2) NOT NULL DEFAULT 0.00,
  `Unit` varchar(20) NOT NULL,
  `MinStock` decimal(10,2) NOT NULL,
  `MaxStock` decimal(10,2) NOT NULL,
  `Status` varchar(50) NOT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `UpdatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `IsDeleted` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `INVENTORY`
--

INSERT INTO `INVENTORY` (`InventoryID`, `ItemName`, `Category`, `Supplier`, `Quantity`, `Unit`, `MinStock`, `MaxStock`, `Status`, `CreatedAt`, `UpdatedAt`, `IsDeleted`) VALUES
(1, 'Layer Feed - Protein 16%', 'Feed', 'Farm Supply Co.', '520.00', 'kg', '200.00', '1000.00', 'Good', '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(2, 'Broiler Starter Feed', 'Feed', 'Feed Masters Inc.', '150.00', 'kg', '200.00', '800.00', 'Low', '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(3, 'Antibiotics - Amoxicillin', 'Medicine', 'Vet Supplies Ltd.', '120.00', 'units', '50.00', '200.00', 'Good', '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(4, 'Layer Feed - Premium', 'Feed', 'Springfield Feeds', '2500.00', 'kg', '500.00', '3000.00', 'In Stock', '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(5, 'Broiler Starter Feed', 'Feed', 'Green Valley Grains', '1800.00', 'kg', '400.00', '2500.00', 'In Stock', '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(6, 'Grower Feed', 'Feed', 'Green Valley Grains', '1200.00', 'kg', '300.00', '2000.00', 'Low Stock', '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(7, 'Calcium Supplement', 'Supplements', 'NutriFarm', '300.00', 'kg', '50.00', '500.00', 'In Stock', '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(8, 'Multivitamin Mix', 'Supplements', 'NutriFarm', '150.00', 'kg', '25.00', '200.00', 'In Stock', '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(9, 'Antibiotic - Type A', 'Medication', 'PharmaVet Inc.', '50.00', 'bottles', '10.00', '100.00', 'In Stock', '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(10, 'Antibiotic - Type B', 'Medication', 'PharmaVet Inc.', '75.00', 'bottles', '15.00', '100.00', 'In Stock', '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(11, 'Vaccine - Newcastle', 'Medication', 'PharmaVet Inc.', '200.00', 'doses', '50.00', '500.00', 'In Stock', '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(12, 'Vaccine - Bronchitis', 'Medication', 'PharmaVet Inc.', '180.00', 'doses', '50.00', '500.00', 'In Stock', '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(13, 'Disinfectant Solution', 'Cleaning', 'CleanFarm', '500.00', 'liters', '100.00', '1000.00', 'In Stock', '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(14, 'Egg Cartons - Dozen', 'Packaging', 'Packaging Pros', '5000.00', 'units', '1000.00', '10000.00', 'In Stock', '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(15, 'Egg Cartons - Half Dozen', 'Packaging', 'Packaging Pros', '3000.00', 'units', '500.00', '5000.00', 'In Stock', '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(16, 'Feeders - Large', 'Equipment', 'FarmTech Solutions', '25.00', 'units', '10.00', '50.00', 'In Stock', '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(17, 'Waterers - Automatic', 'Equipment', 'FarmTech Solutions', '30.00', 'units', '10.00', '60.00', 'In Stock', '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(18, 'Heat Lamps', 'Equipment', 'Local Hardware', '15.00', 'units', '5.00', '30.00', 'Low Stock', '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0);

-- --------------------------------------------------------

--
-- Table structure for table `INVENTORY_TRANSACTIONS`
--

CREATE TABLE `INVENTORY_TRANSACTIONS` (
  `transaction_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `transaction_type` enum('in','out') NOT NULL,
  `quantity` decimal(10,2) NOT NULL,
  `notes` text DEFAULT NULL,
  `transaction_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `PRODUCTION_RECORD`
--

CREATE TABLE `PRODUCTION_RECORD` (
  `ProductionID` int(11) NOT NULL,
  `Date` date NOT NULL,
  `EggCount` int(11) NOT NULL DEFAULT 0,
  `MortalityCount` int(11) NOT NULL DEFAULT 0,
  `FlockID` int(11) NOT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `UpdatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `IsDeleted` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `PRODUCTION_RECORD`
--

INSERT INTO `PRODUCTION_RECORD` (`ProductionID`, `Date`, `EggCount`, `MortalityCount`, `FlockID`, `CreatedAt`, `UpdatedAt`, `IsDeleted`) VALUES
(1, '2025-10-06', 425, 0, 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(2, '2025-10-06', 401, 0, 2, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(3, '2025-10-06', 378, 0, 4, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(4, '2025-10-06', 293, 0, 6, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(5, '2025-10-06', 352, 1, 7, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(6, '2025-10-07', 428, 1, 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(7, '2025-10-07', 399, 0, 2, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(8, '2025-10-07', 381, 0, 4, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(9, '2025-10-07', 290, 0, 6, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(10, '2025-10-07', 355, 0, 7, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(11, '2025-10-08', 430, 0, 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(12, '2025-10-08', 405, 1, 2, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(13, '2025-10-08', 375, 0, 4, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(14, '2025-10-08', 295, 1, 6, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(15, '2025-10-08', 350, 0, 7, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(16, '2025-10-09', 422, 0, 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(17, '2025-10-09', 402, 0, 2, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(18, '2025-10-09', 380, 0, 4, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(19, '2025-10-09', 288, 0, 6, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(20, '2025-10-09', 358, 0, 7, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(21, '2025-10-10', 435, 0, 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(22, '2025-10-10', 398, 0, 2, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(23, '2025-10-10', 382, 1, 4, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(24, '2025-10-10', 291, 0, 6, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(25, '2025-10-10', 360, 0, 7, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(26, '2025-10-11', 431, 1, 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(27, '2025-10-11', 403, 0, 2, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(28, '2025-10-11', 379, 0, 4, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(29, '2025-10-11', 294, 0, 6, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(30, '2025-10-11', 354, 1, 7, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(31, '2025-10-12', 429, 0, 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(32, '2025-10-12', 408, 0, 2, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(33, '2025-10-12', 383, 0, 4, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(34, '2025-10-12', 289, 0, 6, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(35, '2025-10-12', 359, 0, 7, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(36, '2025-10-13', 433, 0, 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(37, '2025-10-13', 410, 1, 2, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(38, '2025-10-13', 385, 0, 4, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(39, '2025-10-13', 296, 0, 6, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(40, '2025-10-13', 361, 0, 7, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(41, '2025-10-14', 428, 0, 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(42, '2025-10-14', 407, 0, 2, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(43, '2025-10-14', 381, 0, 4, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(44, '2025-10-14', 292, 1, 6, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(45, '2025-10-14', 357, 0, 7, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(46, '2025-10-15', 436, 1, 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(47, '2025-10-15', 412, 0, 2, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(48, '2025-10-15', 388, 0, 4, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(49, '2025-10-15', 298, 0, 6, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(50, '2025-10-15', 363, 1, 7, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(51, '2025-10-16', 432, 0, 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(52, '2025-10-16', 415, 0, 2, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(53, '2025-10-16', 384, 1, 4, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(54, '2025-10-16', 295, 0, 6, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(55, '2025-10-16', 360, 0, 7, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(56, '2025-10-17', 438, 0, 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(57, '2025-10-17', 411, 0, 2, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(58, '2025-10-17', 390, 0, 4, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(59, '2025-10-17', 300, 0, 6, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(60, '2025-10-17', 365, 0, 7, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(61, '2025-10-18', 434, 0, 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(62, '2025-10-18', 414, 1, 2, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(63, '2025-10-18', 387, 0, 4, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(64, '2025-10-18', 297, 0, 6, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(65, '2025-10-18', 362, 0, 7, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(66, '2025-10-19', 440, 0, 1, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(67, '2025-10-19', 418, 0, 2, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(68, '2025-10-19', 392, 0, 4, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(69, '2025-10-19', 301, 1, 6, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0),
(70, '2025-10-19', 368, 0, 7, '2025-10-19 12:32:36', '2025-10-19 12:32:36', 0);

-- --------------------------------------------------------

--
-- Table structure for table `ROLE`
--

CREATE TABLE `ROLE` (
  `RoleID` int(11) NOT NULL,
  `RoleName` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ROLE`
--

INSERT INTO `ROLE` (`RoleID`, `RoleName`) VALUES
(1, 'Admin'),
(2, 'Farm Manager'),
(4, 'Viewer'),
(3, 'Worker');

-- --------------------------------------------------------

--
-- Table structure for table `SALES`
--

CREATE TABLE `SALES` (
  `SaleID` int(11) NOT NULL,
  `CustomerName` varchar(100) DEFAULT NULL,
  `ProductType` varchar(100) NOT NULL,
  `Quantity` varchar(50) NOT NULL,
  `Amount` decimal(10,2) NOT NULL,
  `PaymentMethod` varchar(50) DEFAULT NULL,
  `SaleDate` timestamp NOT NULL DEFAULT current_timestamp(),
  `FarmID` int(11) NOT NULL,
  `IsDeleted` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `SALES`
--

INSERT INTO `SALES` (`SaleID`, `CustomerName`, `ProductType`, `Quantity`, `Amount`, `PaymentMethod`, `SaleDate`, `FarmID`, `IsDeleted`) VALUES
(1, 'Local Market', 'Eggs', '100 dozen', '3500.00', 'Cash', '2025-10-15 02:30:00', 1, 0),
(2, 'Restaurant Chain', 'Broiler Chicken', '50 kg', '7500.00', 'Bank Transfer', '2025-10-15 06:00:00', 2, 0),
(3, 'Individual Customer', 'Eggs', '5 dozen', '200.00', 'Cash', '2025-10-16 01:00:00', 1, 0),
(4, 'Local Bakery', 'Eggs', '20 dozen', '700.00', 'Check', '2025-10-17 03:00:00', 3, 0),
(5, 'Supermarket', 'Layer Hens', '20', '4000.00', 'Bank Transfer', '2025-10-18 08:00:00', 4, 0),
(6, 'Catering Service', 'Broiler Chicken', '30 kg', '4500.00', 'Cash', '2025-10-19 04:30:00', 2, 0),
(7, 'John', 'Eggs', '500', '555.56', 'Cash', '2025-10-19 12:52:57', 1, 0),
(8, 'Marie', 'Broiler Chicken', '3', '231.00', 'Cash', '2025-10-19 13:06:37', 1, 0),
(9, 'Marie', 'Eggs', '35', '23.25', 'Cash', '2025-10-19 13:11:25', 1, 0),
(10, 'Marie', 'Layer Hens', '5', '231.55', 'Cash', '2025-10-19 13:08:55', 1, 0),
(11, 'Manny', 'Eggs', '22', '33.53', 'Cash', '0000-00-00 00:00:00', 1, 0),
(12, 'Manny', 'Broiler Chicken', '5', '223.66', '0', '2025-10-18 16:00:00', 1, 0),
(13, 'Manny', 'Eggs', '44', '144.00', '0', '2025-10-18 16:00:00', 1, 1),
(14, 'test', 'Eggs', '111', '22.00', 'Cash', '2025-11-03 05:00:00', 1, 0);

-- --------------------------------------------------------

--
-- Table structure for table `USER`
--

CREATE TABLE `USER` (
  `UserID` int(11) NOT NULL,
  `Name` varchar(100) NOT NULL,
  `Email` varchar(100) NOT NULL,
  `PasswordHash` varchar(255) NOT NULL,
  `Gender` varchar(50) DEFAULT NULL,
  `Address` text DEFAULT NULL,
  `RoleID` int(11) NOT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `UpdatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `IsDeleted` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `USER`
--

INSERT INTO `USER` (`UserID`, `Name`, `Email`, `PasswordHash`, `Gender`, `Address`, `RoleID`, `CreatedAt`, `UpdatedAt`, `IsDeleted`) VALUES
(1, 'DEMO ACCOUNT', 'poultrixdemo@mypoultrix.ph', '$2y$10$OFDQx3VLbrYH7RM34CUzaOSyDq6BgjeHel25vbqhdztRIsElvEKEe', NULL, NULL, 1, '2025-11-03 13:21:18', '2025-11-03 13:21:18', 0);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `AUDIT_LOG`
--
ALTER TABLE `AUDIT_LOG`
  ADD PRIMARY KEY (`LogID`),
  ADD KEY `idx_audit_user` (`UserID`),
  ADD KEY `idx_audit_timestamp` (`Timestamp`);

--
-- Indexes for table `AUTOMATION_ACTIVITY_LOG`
--
ALTER TABLE `AUTOMATION_ACTIVITY_LOG`
  ADD PRIMARY KEY (`log_id`);

--
-- Indexes for table `AUTOMATION_SETTINGS`
--
ALTER TABLE `AUTOMATION_SETTINGS`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `EXPENSE`
--
ALTER TABLE `EXPENSE`
  ADD PRIMARY KEY (`ExpenseID`),
  ADD KEY `idx_expense_farm` (`FarmID`),
  ADD KEY `idx_expense_date` (`Date`);

--
-- Indexes for table `FARM`
--
ALTER TABLE `FARM`
  ADD PRIMARY KEY (`FarmID`),
  ADD KEY `idx_farm_user` (`UserID`);

--
-- Indexes for table `FLOCK`
--
ALTER TABLE `FLOCK`
  ADD PRIMARY KEY (`FlockID`),
  ADD KEY `idx_flock_farm` (`FarmID`);

--
-- Indexes for table `FLOCK_RECORD`
--
ALTER TABLE `FLOCK_RECORD`
  ADD PRIMARY KEY (`RecordID`),
  ADD KEY `idx_flock_record_flock` (`FlockID`),
  ADD KEY `idx_flock_record_date` (`Date`);

--
-- Indexes for table `INVENTORY`
--
ALTER TABLE `INVENTORY`
  ADD PRIMARY KEY (`InventoryID`);

--
-- Indexes for table `INVENTORY_TRANSACTIONS`
--
ALTER TABLE `INVENTORY_TRANSACTIONS`
  ADD PRIMARY KEY (`transaction_id`),
  ADD KEY `item_id` (`item_id`);

--
-- Indexes for table `PRODUCTION_RECORD`
--
ALTER TABLE `PRODUCTION_RECORD`
  ADD PRIMARY KEY (`ProductionID`),
  ADD KEY `idx_production_flock` (`FlockID`),
  ADD KEY `idx_production_date` (`Date`);

--
-- Indexes for table `ROLE`
--
ALTER TABLE `ROLE`
  ADD PRIMARY KEY (`RoleID`),
  ADD UNIQUE KEY `RoleName` (`RoleName`);

--
-- Indexes for table `SALES`
--
ALTER TABLE `SALES`
  ADD PRIMARY KEY (`SaleID`),
  ADD KEY `idx_sales_farm` (`FarmID`);

--
-- Indexes for table `USER`
--
ALTER TABLE `USER`
  ADD PRIMARY KEY (`UserID`),
  ADD UNIQUE KEY `Email` (`Email`),
  ADD KEY `idx_user_email` (`Email`),
  ADD KEY `idx_user_role` (`RoleID`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `AUDIT_LOG`
--
ALTER TABLE `AUDIT_LOG`
  MODIFY `LogID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `AUTOMATION_ACTIVITY_LOG`
--
ALTER TABLE `AUTOMATION_ACTIVITY_LOG`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `AUTOMATION_SETTINGS`
--
ALTER TABLE `AUTOMATION_SETTINGS`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `EXPENSE`
--
ALTER TABLE `EXPENSE`
  MODIFY `ExpenseID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `FARM`
--
ALTER TABLE `FARM`
  MODIFY `FarmID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `FLOCK`
--
ALTER TABLE `FLOCK`
  MODIFY `FlockID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `FLOCK_RECORD`
--
ALTER TABLE `FLOCK_RECORD`
  MODIFY `RecordID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `INVENTORY`
--
ALTER TABLE `INVENTORY`
  MODIFY `InventoryID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `INVENTORY_TRANSACTIONS`
--
ALTER TABLE `INVENTORY_TRANSACTIONS`
  MODIFY `transaction_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `PRODUCTION_RECORD`
--
ALTER TABLE `PRODUCTION_RECORD`
  MODIFY `ProductionID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- AUTO_INCREMENT for table `ROLE`
--
ALTER TABLE `ROLE`
  MODIFY `RoleID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `SALES`
--
ALTER TABLE `SALES`
  MODIFY `SaleID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `USER`
--
ALTER TABLE `USER`
  MODIFY `UserID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `AUDIT_LOG`
--
ALTER TABLE `AUDIT_LOG`
  ADD CONSTRAINT `AUDIT_LOG_ibfk_1` FOREIGN KEY (`UserID`) REFERENCES `USER` (`UserID`) ON DELETE CASCADE;

--
-- Constraints for table `EXPENSE`
--
ALTER TABLE `EXPENSE`
  ADD CONSTRAINT `EXPENSE_ibfk_1` FOREIGN KEY (`FarmID`) REFERENCES `FARM` (`FarmID`) ON DELETE CASCADE;

--
-- Constraints for table `FARM`
--
ALTER TABLE `FARM`
  ADD CONSTRAINT `FARM_ibfk_1` FOREIGN KEY (`UserID`) REFERENCES `USER` (`UserID`) ON DELETE CASCADE;

--
-- Constraints for table `FLOCK`
--
ALTER TABLE `FLOCK`
  ADD CONSTRAINT `FLOCK_ibfk_1` FOREIGN KEY (`FarmID`) REFERENCES `FARM` (`FarmID`) ON DELETE CASCADE;

--
-- Constraints for table `FLOCK_RECORD`
--
ALTER TABLE `FLOCK_RECORD`
  ADD CONSTRAINT `FLOCK_RECORD_ibfk_1` FOREIGN KEY (`FlockID`) REFERENCES `FLOCK` (`FlockID`) ON DELETE CASCADE;

--
-- Constraints for table `INVENTORY_TRANSACTIONS`
--
ALTER TABLE `INVENTORY_TRANSACTIONS`
  ADD CONSTRAINT `INVENTORY_TRANSACTIONS_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `INVENTORY` (`InventoryID`) ON DELETE CASCADE;

--
-- Constraints for table `PRODUCTION_RECORD`
--
ALTER TABLE `PRODUCTION_RECORD`
  ADD CONSTRAINT `PRODUCTION_RECORD_ibfk_1` FOREIGN KEY (`FlockID`) REFERENCES `FLOCK` (`FlockID`) ON DELETE CASCADE;

--
-- Constraints for table `SALES`
--
ALTER TABLE `SALES`
  ADD CONSTRAINT `SALES_ibfk_1` FOREIGN KEY (`FarmID`) REFERENCES `FARM` (`FarmID`) ON DELETE CASCADE;

--
-- Constraints for table `USER`
--
ALTER TABLE `USER`
  ADD CONSTRAINT `USER_ibfk_1` FOREIGN KEY (`RoleID`) REFERENCES `ROLE` (`RoleID`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 07, 2026 at 05:35 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `smart_ala`
--

-- --------------------------------------------------------

--
-- Table structure for table `energy_usage`
--

CREATE TABLE `energy_usage` (
  `id` int(11) NOT NULL,
  `meter_reading_date` date NOT NULL,
  `usage_kwh` decimal(10,2) NOT NULL,
  `total_cost` decimal(10,2) NOT NULL,
  `total_bill` decimal(10,2) NOT NULL,
  `lampu_jalan_value` decimal(10,2) DEFAULT NULL,
  `icpt_value` decimal(10,2) DEFAULT NULL,
  `kwtbb_value` decimal(10,2) DEFAULT NULL,
  `gov_subsidy_value` decimal(10,2) DEFAULT NULL,
  `rounded_adjustment_value` decimal(10,2) DEFAULT NULL,
  `net_payable_value` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `base_charge` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `energy_usage`
--

INSERT INTO `energy_usage` (`id`, `meter_reading_date`, `usage_kwh`, `total_cost`, `total_bill`, `lampu_jalan_value`, `icpt_value`, `kwtbb_value`, `gov_subsidy_value`, `rounded_adjustment_value`, `net_payable_value`, `created_at`, `base_charge`) VALUES
(7, '2025-06-01', 3137.95, 3155.11, 5750.55, 71.55, 167.24, 46.33, 0.00, 0.00, 3393.90, '0000-00-00 00:00:00', 3108.78),
(9, '2025-04-01', 4139.15, 4129.07, 6508.00, 71.55, 220.35, 60.75, 0.00, 0.00, 4410.30, '0000-00-00 00:00:00', 4057.65),
(10, '2025-03-01', 2344.92, 2378.96, 4841.75, 64.60, 125.17, 34.80, 0.00, 0.00, 2568.73, '0000-00-00 00:00:00', 2344.16),
(15, '2025-07-01', 3205.64, 3228.62, 3228.60, 69.17, 170.83, 47.27, 0.00, 0.00, 3455.75, '0000-00-00 00:00:00', 3168.48),
(16, '2025-05-01', 2537.84, 2595.43, 2595.45, 69.17, 135.41, 37.65, 0.00, 0.02, 2777.83, '0000-00-00 00:00:00', 2535.58),
(17, '2025-02-01', 2418.73, 2463.12, 2462.80, 71.55, 129.09, 35.97, 0.00, 0.00, 2663.76, '0000-00-00 00:00:00', 2427.15);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `ic_mykad_number` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `confirm_password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `email`, `phone_number`, `ic_mykad_number`, `created_at`, `confirm_password`) VALUES
(1, 'aji', 'f1c1592588411002af340cbaedd6fc33', 'alradzi2002@gmail.com', '01123370483', '020727100263', '2025-06-17 16:47:57', ''),
(2, 'muaz', '0a113ef6b61820daa5611c870ed8d5ee', 'muazester@gmail.com', '080808', '123456789', '2025-07-16 15:50:45', '');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `energy_usage`
--
ALTER TABLE `energy_usage`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `energy_usage`
--
ALTER TABLE `energy_usage`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

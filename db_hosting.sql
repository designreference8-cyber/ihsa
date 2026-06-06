-- Database for InfinityFree/ProFreeHost (Import directly into your existing DB)
-- This file removes 'CREATE DATABASE' commands which cause errors on free hosting.

USE `if0_41078321_ihsalibrary_db`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- --------------------------------------------------------

-- Cleanup existing tables if they exist
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `transactions`;
DROP TABLE IF EXISTS `books`;
DROP TABLE IF EXISTS `members`;
DROP TABLE IF EXISTS `admins`;

-- Table structure for table `admins`
CREATE TABLE `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default Admin
INSERT INTO `admins` (`username`, `password`) VALUES ('admin', 'admin123');


-- --------------------------------------------------------

-- Table structure for table `members`
CREATE TABLE `members` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` varchar(50) NOT NULL UNIQUE, -- The ID on the card
  `name` varchar(100) NOT NULL,
  `batch` varchar(50) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL, -- Path to photo
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

-- Table structure for table `books`
CREATE TABLE `books` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `book_id` varchar(50) NOT NULL UNIQUE, -- For barcode
  `isbn` varchar(50) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `author` varchar(100) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `status` enum('Available', 'Issued', 'Lost') DEFAULT 'Available',
  `photo` varchar(255) DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

-- Table structure for table `transactions`
CREATE TABLE `transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `book_id` varchar(50) NOT NULL,
  `member_id` varchar(50) NOT NULL,
  `issue_date` date NOT NULL,
  `return_date` date DEFAULT NULL,
  `actual_return_date` date DEFAULT NULL,
  `status` enum('Issued', 'Returned') DEFAULT 'Issued',
  `renewal_count` int(11) DEFAULT 0,
  `renewal_request` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `book_id` (`book_id`),
  KEY `member_id` (`member_id`),
  CONSTRAINT `fk_txn_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_txn_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

-- Table structure for table `reviews`
CREATE TABLE `reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `book_id` varchar(50) NOT NULL,
  `member_id` varchar(50) NOT NULL,
  `rating` int(1) NOT NULL,
  `comment` text,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `book_id` (`book_id`),
  KEY `member_id` (`member_id`),
  CONSTRAINT `fk_rev_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rev_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample Members
INSERT INTO `members` (`member_id`, `name`, `batch`) VALUES
('MEM001', 'John Doe', '2024-A'),
('MEM002', 'Jane Smith', '2024-B'),
('MEM003', 'Alice Brown', '2023-A');

-- Sample Books
INSERT INTO `books` (`book_id`, `title`, `author`, `category`, `status`) VALUES
('BK001', 'The Great Gatsby', 'F. Scott Fitzgerald', 'Classic', 'Available'),
('BK002', '1984', 'George Orwell', 'Dystopian', 'Available'),
('BK003', 'PHP for Beginners', 'John Code', 'Education', 'Available');

COMMIT;

-- Database: ihsa_library
CREATE DATABASE IF NOT EXISTS `ihsa_library`;
USE `ihsa_library`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- --------------------------------------------------------

-- --------------------------------------------------------

-- Table structure for table `admins`
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `transactions`;
DROP TABLE IF EXISTS `books`;
DROP TABLE IF EXISTS `members`;
DROP TABLE IF EXISTS `settings`;
DROP TABLE IF EXISTS `admins`;

CREATE TABLE `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default Admin
-- Default Admin
INSERT INTO `admins` (`username`, `password`) VALUES ('admin', 'admin123');

-- --------------------------------------------------------

-- Table structure for table `settings`
CREATE TABLE `settings` (
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text NOT NULL,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('logo_path', 'assets/logo.png'),
('hero_title', 'Discover Knowledge.\nEmpower Your Future.'),
('hero_subtitle', 'Search millions of books, journals, articles, and digital resources available at your fingertips.'),
('lib_hours_primary', '08:00 AM - 10:00 PM'),
('lib_hours_note', 'Main Building'),
('lib_hours_ref', '09:00 AM - 05:00 PM'),
('lib_hours_study', 'All Day'),
('lib_hours_it', 'All Day'),
('lib_hours_weekly', 'Monday - Friday: 8:00 AM - 10:00 PM\nSaturday: 9:00 AM - 5:00 PM\nSunday: Closed'),
('contact_address', '123 University Avenue,\nAcademic Block A,\nCityville, State 12345'),
('contact_phone', '(555) 123-4567'),
('contact_email', 'library@college.edu'),
('social_fb', '#'),
('social_tw', '#'),
('social_ig', '#'),
('social_yt', '#');
-- --------------------------------------------------------

-- Table structure for table `members`
CREATE TABLE `members` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` varchar(50) NOT NULL UNIQUE, -- The ID on the card
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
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
  `renewal_status` enum('None', 'Requested') DEFAULT 'None',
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
INSERT INTO `members` (`member_id`, `name`, `phone`) VALUES
('MEM001', 'John Doe', '1234567890'),
('MEM002', 'Jane Smith', '0987654321'),
('MEM003', 'Alice Brown', '5555555555');

-- Sample Books
INSERT INTO `books` (`book_id`, `title`, `author`, `category`, `status`) VALUES
('BK001', 'The Great Gatsby', 'F. Scott Fitzgerald', 'Classic', 'Available'),
('BK002', '1984', 'George Orwell', 'Dystopian', 'Available'),
('BK003', 'PHP for Beginners', 'John Code', 'Education', 'Available');

COMMIT;

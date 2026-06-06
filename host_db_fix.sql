-- Run this SQL in your Host Tool (e.g., phpMyAdmin) to fix the errors.

ALTER TABLE `books` ADD COLUMN IF NOT EXISTS `isbn` VARCHAR(50) NULL AFTER `book_id`;
ALTER TABLE `books` ADD COLUMN IF NOT EXISTS `photo` VARCHAR(255) NULL AFTER `status`;

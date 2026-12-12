-- NoticeNest - Online Notice Board Management System
-- Database Schema: notice_board

CREATE DATABASE IF NOT EXISTS `notice_board`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `notice_board`;

-- --------------------------------------------------------
-- Table: departments
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `departments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `department_name` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_departments_name` (`department_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: users
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'student') NOT NULL DEFAULT 'student',
  `department_id` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_department` (`department_id`),
  CONSTRAINT `fk_users_department`
    FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: categories
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_name` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_name` (`category_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: notices
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notices` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `department_id` INT UNSIGNED NOT NULL DEFAULT 1,
  `attachment` VARCHAR(255) DEFAULT NULL,
  `attachment_data` LONGBLOB DEFAULT NULL,
  `publish_date` DATE NOT NULL,
  `expiry_date` DATE NOT NULL,
  `created_by` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notices_category` (`category_id`),
  KEY `idx_notices_department` (`department_id`),
  KEY `idx_notices_created_by` (`created_by`),
  KEY `idx_notices_dates` (`publish_date`, `expiry_date`),
  CONSTRAINT `fk_notices_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_notices_department`
    FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_notices_user`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Default Notice Categories
-- --------------------------------------------------------
INSERT IGNORE INTO `categories` (`id`, `category_name`) VALUES
  (1, 'Examination'),
  (2, 'Events'),
  (3, 'Holidays'),
  (4, 'Admissions'),
  (5, 'Results'),
  (6, 'General Announcements');

-- --------------------------------------------------------
-- Default Departments
-- --------------------------------------------------------
INSERT IGNORE INTO `departments` (`id`, `department_name`) VALUES
  (1, 'All Departments'),
  (2, 'Computer Science (CSE)'),
  (3, 'Information Technology (IT)'),
  (4, 'Electronics & Comm. (ECE)'),
  (5, 'Mechanical Engineering (ME)'),
  (6, 'Civil Engineering (CE)'),
  (7, 'MBA & Management');

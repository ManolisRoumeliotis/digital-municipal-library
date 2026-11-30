/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19  Distrib 10.11.19-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: digital_municipal_library
-- ------------------------------------------------------
-- Server version	10.11.19-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `books`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `books` (
  `book_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `inventory_code` varchar(50) NOT NULL,
  `isbn` varchar(20) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `author` varchar(255) NOT NULL,
  `publisher` varchar(150) DEFAULT NULL,
  `publication_year` smallint(5) unsigned DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`book_id`),
  UNIQUE KEY `uq_books_inventory_code` (`inventory_code`),
  KEY `idx_books_title` (`title`),
  KEY `idx_books_author` (`author`),
  KEY `idx_books_isbn` (`isbn`),
  KEY `idx_books_category` (`category`),
  CONSTRAINT `chk_books_publication_year` CHECK (`publication_year` between 1 and 9999)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `loans`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `loans` (
  `loan_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `book_id` int(10) unsigned NOT NULL,
  `issued_by` int(10) unsigned NOT NULL,
  `loaned_at` datetime NOT NULL DEFAULT current_timestamp(),
  `due_at` datetime NOT NULL,
  `returned_at` datetime DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `active_book_id` int(10) unsigned GENERATED ALWAYS AS (case when `returned_at` is null then `book_id` else NULL end) STORED,
  PRIMARY KEY (`loan_id`),
  UNIQUE KEY `uq_loans_active_book` (`active_book_id`),
  KEY `fk_loans_issued_by` (`issued_by`),
  KEY `idx_loans_user_returned` (`user_id`,`returned_at`),
  KEY `idx_loans_book_returned` (`book_id`,`returned_at`),
  KEY `idx_loans_due_date` (`due_at`),
  CONSTRAINT `fk_loans_books` FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`),
  CONSTRAINT `fk_loans_issued_by` FOREIGN KEY (`issued_by`) REFERENCES `users` (`user_id`),
  CONSTRAINT `fk_loans_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  CONSTRAINT `chk_loans_due_date` CHECK (`due_at` > `loaned_at`),
  CONSTRAINT `chk_loans_return_date` CHECK (`returned_at` is null or `returned_at` >= `loaned_at`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `login_rate_limits`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `login_rate_limits` (
  `rate_key` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `attempts` smallint(5) unsigned NOT NULL DEFAULT 0,
  `window_started_at` datetime(6) NOT NULL,
  PRIMARY KEY (`rate_key`),
  KEY `idx_rate_limit_window` (`window_started_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `reservations`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `reservations` (
  `reservation_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `book_id` int(10) unsigned NOT NULL,
  `status` enum('active','fulfilled','cancelled','expired') NOT NULL DEFAULT 'active',
  `reserved_at` datetime NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `active_book_id` int(10) unsigned GENERATED ALWAYS AS (case when `status` = 'active' then `book_id` else NULL end) STORED,
  PRIMARY KEY (`reservation_id`),
  UNIQUE KEY `uq_reservations_active_book` (`active_book_id`),
  KEY `idx_reservations_user_status` (`user_id`,`status`),
  KEY `idx_reservations_book_status` (`book_id`,`status`),
  CONSTRAINT `fk_reservations_books` FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`),
  CONSTRAINT `fk_reservations_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  CONSTRAINT `chk_reservations_dates` CHECK (`expires_at` > `reserved_at`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `roles`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `role_id` tinyint(3) unsigned NOT NULL AUTO_INCREMENT,
  `role_name` varchar(30) NOT NULL,
  PRIMARY KEY (`role_id`),
  UNIQUE KEY `role_name` (`role_name`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `users`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `user_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `role_id` tinyint(3) unsigned NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(254) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `fk_users_roles` (`role_id`),
  CONSTRAINT `fk_users_roles` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-29  0:38:41
INSERT INTO roles (role_id, role_name) VALUES (1, 'member'), (2, 'librarian');


-- PATCH 01: Cross-table book availability protection.
-- Creates four triggers in the selected database; no seed data added.
DELIMITER $$
CREATE TRIGGER cn5006_availability_reservations_bi
BEFORE INSERT ON reservations
FOR EACH ROW
BEGIN
    DECLARE v_locked_book INT UNSIGNED DEFAULT NULL;
    DECLARE v_conflict INT UNSIGNED DEFAULT NULL;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_conflict = NULL;

    IF NEW.status = 'active' THEN
        -- Serialize acquisition of this physical copy across both tables.
        SELECT book_id INTO v_locked_book
        FROM books WHERE book_id = NEW.book_id FOR UPDATE;
        IF v_locked_book IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Book copy does not exist.';
        END IF;

        -- Current locking read, not a transaction snapshot.
        SELECT loan_id INTO v_conflict
        FROM loans WHERE active_book_id = NEW.book_id
        LIMIT 1 FOR UPDATE;
        IF v_conflict IS NOT NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Book copy has an active loan.';
        END IF;
    END IF;
END$$

CREATE TRIGGER cn5006_availability_reservations_bu
BEFORE UPDATE ON reservations
FOR EACH ROW
BEGIN
    DECLARE v_locked_book INT UNSIGNED DEFAULT NULL;
    DECLARE v_conflict INT UNSIGNED DEFAULT NULL;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_conflict = NULL;

    IF NEW.status = 'active' THEN
        -- Serialize acquisition of this physical copy across both tables.
        SELECT book_id INTO v_locked_book
        FROM books WHERE book_id = NEW.book_id FOR UPDATE;
        IF v_locked_book IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Book copy does not exist.';
        END IF;

        -- Current locking read, not a transaction snapshot.
        SELECT loan_id INTO v_conflict
        FROM loans WHERE active_book_id = NEW.book_id
        LIMIT 1 FOR UPDATE;
        IF v_conflict IS NOT NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Book copy has an active loan.';
        END IF;
    END IF;
END$$

CREATE TRIGGER cn5006_availability_loans_bi
BEFORE INSERT ON loans
FOR EACH ROW
BEGIN
    DECLARE v_locked_book INT UNSIGNED DEFAULT NULL;
    DECLARE v_conflict INT UNSIGNED DEFAULT NULL;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_conflict = NULL;

    IF NEW.returned_at IS NULL THEN
        -- Serialize acquisition of this physical copy across both tables.
        SELECT book_id INTO v_locked_book
        FROM books WHERE book_id = NEW.book_id FOR UPDATE;
        IF v_locked_book IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Book copy does not exist.';
        END IF;

        -- Current locking read, not a transaction snapshot.
        SELECT reservation_id INTO v_conflict
        FROM reservations WHERE active_book_id = NEW.book_id
        LIMIT 1 FOR UPDATE;
        IF v_conflict IS NOT NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Book copy has an active reservation. Fulfil or cancel it first.';
        END IF;
    END IF;
END$$

CREATE TRIGGER cn5006_availability_loans_bu
BEFORE UPDATE ON loans
FOR EACH ROW
BEGIN
    DECLARE v_locked_book INT UNSIGNED DEFAULT NULL;
    DECLARE v_conflict INT UNSIGNED DEFAULT NULL;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_conflict = NULL;

    IF NEW.returned_at IS NULL THEN
        -- Serialize acquisition of this physical copy across both tables.
        SELECT book_id INTO v_locked_book
        FROM books WHERE book_id = NEW.book_id FOR UPDATE;
        IF v_locked_book IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Book copy does not exist.';
        END IF;

        -- Current locking read, not a transaction snapshot.
        SELECT reservation_id INTO v_conflict
        FROM reservations WHERE active_book_id = NEW.book_id
        LIMIT 1 FOR UPDATE;
        IF v_conflict IS NOT NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Book copy has an active reservation. Fulfil or cancel it first.';
        END IF;
    END IF;
END$$
DELIMITER ;

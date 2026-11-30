-- =====================================================
-- Project: Digital Municipal Library
-- Module: CN5006 - Web & Mobile Applications Development
-- Database: digital_municipal_library
-- File: schema.sql
-- =====================================================

USE digital_municipal_library;

-- =====================================================
-- TABLE 01: roles
-- Purpose: Store the available user roles
-- =====================================================

CREATE TABLE roles (
role_id TINYINT UNSIGNED AUTO_INCREMENT,
role_name VARCHAR(30) NOT NULL,

PRIMARY KEY (role_id),
UNIQUE (role_name)

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

-- Insert the two required user roles

INSERT INTO roles (role_id, role_name)
VALUES
(1, 'member'),
(2, 'librarian');
-- =====================================================
-- TABLE 02: users
-- Purpose: Store registered user accounts
-- =====================================================

CREATE TABLE users (
                       user_id INT UNSIGNED AUTO_INCREMENT,
                       role_id TINYINT UNSIGNED NOT NULL,
                       username VARCHAR(50) NOT NULL,
                       email VARCHAR(254) NOT NULL,
                       password_hash VARCHAR(255) NOT NULL,

                       created_at TIMESTAMP NOT NULL
                           DEFAULT CURRENT_TIMESTAMP,

                       updated_at TIMESTAMP NOT NULL
                           DEFAULT CURRENT_TIMESTAMP
                           ON UPDATE CURRENT_TIMESTAMP,

                       PRIMARY KEY (user_id),

                       CONSTRAINT uq_users_username UNIQUE (username),
                       CONSTRAINT uq_users_email UNIQUE (email),

                       CONSTRAINT fk_users_roles
                           FOREIGN KEY (role_id)
                               REFERENCES roles (role_id)
                               ON DELETE RESTRICT
                               ON UPDATE RESTRICT

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- =====================================================
-- TABLE 03: books
-- Purpose: Store individual physical book copies
-- =====================================================

CREATE TABLE books (
                       book_id INT UNSIGNED AUTO_INCREMENT,
                       inventory_code VARCHAR(50) NOT NULL,
                       isbn VARCHAR(20) DEFAULT NULL,
                       title VARCHAR(255) NOT NULL,
                       author VARCHAR(255) NOT NULL,
                       publisher VARCHAR(150) DEFAULT NULL,
                       publication_year SMALLINT UNSIGNED DEFAULT NULL,
                       category VARCHAR(100) DEFAULT NULL,
                       description TEXT DEFAULT NULL,

                       created_at TIMESTAMP NOT NULL
                           DEFAULT CURRENT_TIMESTAMP,

                       updated_at TIMESTAMP NOT NULL
                           DEFAULT CURRENT_TIMESTAMP
                           ON UPDATE CURRENT_TIMESTAMP,

                       PRIMARY KEY (book_id),

                       CONSTRAINT uq_books_inventory_code
                           UNIQUE (inventory_code),

                       CONSTRAINT chk_books_publication_year
                           CHECK (publication_year BETWEEN 1 AND 9999),

                       INDEX idx_books_title (title),
                       INDEX idx_books_author (author),
                       INDEX idx_books_isbn (isbn),
                       INDEX idx_books_category (category)

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- =====================================================
-- TABLE 04: reservations
-- Purpose: Manage book reservations
-- =====================================================

CREATE TABLE reservations (
                              reservation_id INT UNSIGNED AUTO_INCREMENT,
                              user_id INT UNSIGNED NOT NULL,
                              book_id INT UNSIGNED NOT NULL,

                              status ENUM(
        'active',
        'fulfilled',
        'cancelled',
        'expired'
    ) NOT NULL DEFAULT 'active',

                              reserved_at DATETIME NOT NULL
                                  DEFAULT CURRENT_TIMESTAMP,

                              expires_at DATETIME NOT NULL,

                              updated_at TIMESTAMP NOT NULL
                                  DEFAULT CURRENT_TIMESTAMP
                                  ON UPDATE CURRENT_TIMESTAMP,

                              active_book_id INT UNSIGNED
        GENERATED ALWAYS AS (
            CASE
                WHEN status = 'active' THEN book_id
                ELSE NULL
            END
        ) STORED,

                              PRIMARY KEY (reservation_id),

                              CONSTRAINT fk_reservations_users
                                  FOREIGN KEY (user_id)
                                      REFERENCES users (user_id)
                                      ON DELETE RESTRICT
                                      ON UPDATE RESTRICT,

                              CONSTRAINT fk_reservations_books
                                  FOREIGN KEY (book_id)
                                      REFERENCES books (book_id)
                                      ON DELETE RESTRICT
                                      ON UPDATE RESTRICT,

                              CONSTRAINT uq_reservations_active_book
                                  UNIQUE (active_book_id),

                              CONSTRAINT chk_reservations_dates
                                  CHECK (expires_at > reserved_at),

                              INDEX idx_reservations_user_status
                                  (user_id, status),

                              INDEX idx_reservations_book_status
                                  (book_id, status)

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- =====================================================
-- TABLE 05: loans
-- Purpose: Manage book loans and returns
-- =====================================================

CREATE TABLE loans (
                       loan_id INT UNSIGNED AUTO_INCREMENT,
                       user_id INT UNSIGNED NOT NULL,
                       book_id INT UNSIGNED NOT NULL,
                       issued_by INT UNSIGNED NOT NULL,

                       loaned_at DATETIME NOT NULL
                                            DEFAULT CURRENT_TIMESTAMP,

                       due_at DATETIME NOT NULL,

                       returned_at DATETIME DEFAULT NULL,

                       updated_at TIMESTAMP NOT NULL
                                            DEFAULT CURRENT_TIMESTAMP
                           ON UPDATE CURRENT_TIMESTAMP,

                       active_book_id INT UNSIGNED
        GENERATED ALWAYS AS (
            CASE
                WHEN returned_at IS NULL THEN book_id
                ELSE NULL
            END
        ) STORED,

                       PRIMARY KEY (loan_id),

                       CONSTRAINT fk_loans_users
                           FOREIGN KEY (user_id)
                               REFERENCES users (user_id)
                               ON DELETE RESTRICT
                               ON UPDATE RESTRICT,

                       CONSTRAINT fk_loans_books
                           FOREIGN KEY (book_id)
                               REFERENCES books (book_id)
                               ON DELETE RESTRICT
                               ON UPDATE RESTRICT,

                       CONSTRAINT fk_loans_issued_by
                           FOREIGN KEY (issued_by)
                               REFERENCES users (user_id)
                               ON DELETE RESTRICT
                               ON UPDATE RESTRICT,

                       CONSTRAINT uq_loans_active_book
                           UNIQUE (active_book_id),

                       CONSTRAINT chk_loans_due_date
                           CHECK (due_at > loaned_at),

                       CONSTRAINT chk_loans_return_date
                           CHECK (
                               returned_at IS NULL
                                   OR returned_at >= loaned_at
                               ),

                       INDEX idx_loans_user_returned
                           (user_id, returned_at),

                       INDEX idx_loans_book_returned
                           (book_id, returned_at),

                       INDEX idx_loans_due_date
                           (due_at)

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- Login Rate Limiting Security Table

CREATE TABLE login_rate_limits (
    rate_key CHAR(64)
        CHARACTER SET ascii
        COLLATE ascii_bin NOT NULL,
    attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    window_started_at DATETIME(6) NOT NULL,
    PRIMARY KEY (rate_key),
    INDEX idx_rate_limit_window (window_started_at)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;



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


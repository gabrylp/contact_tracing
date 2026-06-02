
-- Project: USC Dept. of Computer Engineering — Contact Tracing System
-- Database: contact_tracing

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+08:00";

CREATE TABLE IF NOT EXISTS `visitors` (
  `id`             INT(11)      NOT NULL AUTO_INCREMENT,
  `id_number`      VARCHAR(20)  DEFAULT NULL COMMENT 'USC ID (students/faculty/staff); NULL for guests',
  `first_name`     VARCHAR(100) NOT NULL,
  `middle_name`    VARCHAR(100) DEFAULT NULL,
  `last_name`      VARCHAR(100) NOT NULL,
  `barangay`       VARCHAR(100) NOT NULL,
  `city`           VARCHAR(100) NOT NULL,
  `province`       VARCHAR(100) NOT NULL,
  `contact_number` VARCHAR(20)  NOT NULL,
  `email`          VARCHAR(150) NOT NULL,
  `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_id_number` (`id_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `visit_logs` (
  `log_id`     INT(11)  NOT NULL AUTO_INCREMENT,
  `visitor_id` INT(11)  NOT NULL,
  `time_in`    DATETIME NOT NULL,
  `time_out`   DATETIME DEFAULT NULL,
  `log_date`   DATE     NOT NULL COMMENT 'Derived from time_in for easy date filtering',
  PRIMARY KEY (`log_id`),
  KEY `fk_visitor` (`visitor_id`),
  CONSTRAINT `fk_visitor` FOREIGN KEY (`visitor_id`)
    REFERENCES `visitors` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admin_accounts` (
  `admin_id`   INT(11)      NOT NULL AUTO_INCREMENT,
  `username`   VARCHAR(100) NOT NULL UNIQUE,
  `password`   VARCHAR(255) NOT NULL COMMENT 'bcrypt hashed',
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default admin
-- username: admin
-- password: Admin@1234
INSERT INTO `admin_accounts` (`username`, `password`) VALUES
('admin', '$2y$12$5N9Z8QkLmX3Pv7RwYjKhXeB2oT6uI4sA0dG1nVqJyEcFhWpMkLOzG');

-- Test data
INSERT INTO `visitors` (`id_number`, `first_name`, `middle_name`, `last_name`, `barangay`, `city`, `province`, `contact_number`, `email`) VALUES
('2021-00001', 'Juan', 'Dela', 'Cruz',    'Brgy. Poblacion', 'Cebu City',    'Cebu',   '09171234567', 'juan.delacruz@usc.edu.ph'),
('2021-00002', 'Maria', 'Santos', 'Reyes', 'Brgy. Lahug',    'Cebu City',    'Cebu',   '09281234567', 'maria.reyes@usc.edu.ph'),
(NULL,         'Pedro', 'Gomez',  'Lim',   'Brgy. Talamban', 'Cebu City',    'Cebu',   '09391234567', 'pedro.lim@gmail.com'),
('FAC-0001',   'Ana',   'Buena',  'Garcia','Brgy. Capitol',  'Mandaue City', 'Cebu',   '09451234567', 'ana.garcia@usc.edu.ph');

INSERT INTO `visit_logs` (`visitor_id`, `time_in`, `time_out`, `log_date`) VALUES
(1, '2026-05-31 08:00:00', '2026-05-31 10:30:00', '2026-05-31'),
(2, '2026-05-31 09:15:00', '2026-05-31 11:00:00', '2026-05-31'),
(3, '2026-05-31 10:00:00', NULL,                  '2026-05-31'),
(4, '2026-05-31 07:30:00', '2026-05-31 12:00:00', '2026-05-31');
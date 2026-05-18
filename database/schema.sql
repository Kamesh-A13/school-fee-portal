-- ============================================================
-- Fee Management Portal — Database Schema
-- MySQL 5.7+ / MariaDB 10.3+
-- Run this script to initialise the database
-- ============================================================

CREATE DATABASE IF NOT EXISTS `feeportal`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `feeportal`;

-- ── Admins ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `admins` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(100) NOT NULL,
  `email`      VARCHAR(150) NOT NULL,
  `password`   VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Audit Logs ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id`     INT UNSIGNED NOT NULL,
  `action`       VARCHAR(100) NOT NULL,
  `description`  TEXT NOT NULL,
  `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_logs_admin` (`admin_id`),
  CONSTRAINT `fk_audit_logs_admin`
    FOREIGN KEY (`admin_id`) REFERENCES `admins`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Classes ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `classes` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(150) NOT NULL,
  `description` TEXT,
  `total_fees`  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `duration`    VARCHAR(100) NOT NULL DEFAULT '',
  `is_active`   TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Installments ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `installments` (
  `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `class_id`            INT UNSIGNED NOT NULL,
  `installment_number`  INT UNSIGNED NOT NULL,
  `label`               VARCHAR(100) NOT NULL DEFAULT '',
  `amount`              DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `due_date`            DATE DEFAULT NULL,
  `created_at`          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_installments_class` (`class_id`),
  CONSTRAINT `fk_installments_class`
    FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Students ─────────────────────────────────────────────────
-- Admin creates students via CSV import.
-- Login uses regno + dob (no password required).
CREATE TABLE IF NOT EXISTS `students` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `regno`       VARCHAR(50)  NOT NULL,          -- Registration Number (unique)
  `name`        VARCHAR(150) NOT NULL,
  `email`       VARCHAR(150) DEFAULT NULL,       -- Optional, for email receipts
  `phone`       VARCHAR(20)  NOT NULL DEFAULT '',
  `parent_name` VARCHAR(150) NOT NULL DEFAULT '',
  `dob`         DATE         NOT NULL,           -- Used as login credential
  `class_id`    INT UNSIGNED DEFAULT NULL,       -- Assigned class
  `created_at`  TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_students_regno` (`regno`),
  KEY `idx_students_class` (`class_id`),
  CONSTRAINT `fk_students_class`
    FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Enrollments ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `enrollments` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id`  INT UNSIGNED NOT NULL,
  `class_id`    INT UNSIGNED NOT NULL,
  `enrolled_at` TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_enrollment` (`student_id`, `class_id`),
  KEY `idx_enrollments_class` (`class_id`),
  CONSTRAINT `fk_enrollments_student`
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_enrollments_class`
    FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Payments ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `payments` (
  `id`                   INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `enrollment_id`        INT UNSIGNED  NOT NULL,
  `installment_id`       INT UNSIGNED  NOT NULL,
  `razorpay_order_id`    VARCHAR(100)  DEFAULT NULL,
  `razorpay_payment_id`  VARCHAR(100)  DEFAULT NULL,
  `razorpay_signature`   VARCHAR(255)  DEFAULT NULL,
  `amount`               DECIMAL(10,2) NOT NULL,
  `status`               ENUM('pending','paid','failed') NOT NULL DEFAULT 'pending',
  `payment_mode`         ENUM('online','offline')        NOT NULL DEFAULT 'online',
  `offline_note`         VARCHAR(255)  DEFAULT NULL,  -- e.g. "Cash collected by Admin"
  `marked_by_admin`      INT UNSIGNED  DEFAULT NULL,  -- admin id who marked offline
  `receipt_number`       VARCHAR(60)   DEFAULT NULL,
  `paid_at`              TIMESTAMP     NULL DEFAULT NULL,
  `created_at`           TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_receipt_number` (`receipt_number`),
  UNIQUE KEY `uq_paid_installment` (`enrollment_id`, `installment_id`, `status`),
  KEY `idx_payments_installment` (`installment_id`),
  KEY `idx_payments_status` (`status`),
  CONSTRAINT `fk_payments_enrollment`
    FOREIGN KEY (`enrollment_id`) REFERENCES `enrollments`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_payments_installment`
    FOREIGN KEY (`installment_id`) REFERENCES `installments`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  Talabalar uchun Antiplagiat Tizimi — MySQL 8 Schema
--  Charset: utf8mb4 / Engine: InnoDB
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `plagiat`
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `plagiat`;

-- ---------------------------------------------------------------------
-- 1. roles
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(100) NOT NULL,
    `slug`        VARCHAR(100) NOT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `is_system`   TINYINT(1)   NOT NULL DEFAULT 0,
    `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_roles_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. permissions
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `permissions`;
CREATE TABLE `permissions` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(150) NOT NULL,
    `slug`       VARCHAR(150) NOT NULL,
    `module`     VARCHAR(100) NOT NULL DEFAULT 'general',
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_permissions_slug` (`slug`),
    KEY `idx_permissions_module` (`module`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. role_permissions (M:N)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `role_permissions`;
CREATE TABLE `role_permissions` (
    `role_id`       INT UNSIGNED NOT NULL,
    `permission_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`role_id`, `permission_id`),
    KEY `idx_rp_permission` (`permission_id`),
    CONSTRAINT `fk_rp_role`       FOREIGN KEY (`role_id`)       REFERENCES `roles` (`id`)       ON DELETE CASCADE,
    CONSTRAINT `fk_rp_permission` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. academic_years
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `academic_years`;
CREATE TABLE `academic_years` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(20)  NOT NULL,          -- e.g. 2025-2026
    `start_date` DATE         DEFAULT NULL,
    `end_date`   DATE         DEFAULT NULL,
    `is_active`  TINYINT(1)   NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_ay_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4b. universities
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `universities`;
CREATE TABLE `universities` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(255) NOT NULL,
    `code`       VARCHAR(30)  DEFAULT NULL,
    `address`    VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_university_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. faculties
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `faculties`;
CREATE TABLE `faculties` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(200) NOT NULL,
    `code`       VARCHAR(30)  DEFAULT NULL,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_faculty_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. departments (kafedralar)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `departments`;
CREATE TABLE `departments` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `faculty_id` INT UNSIGNED NOT NULL,
    `name`       VARCHAR(200) NOT NULL,
    `code`       VARCHAR(30)  DEFAULT NULL,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_dept_faculty` (`faculty_id`),
    CONSTRAINT `fk_dept_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. groups (guruhlar)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `groups`;
CREATE TABLE `groups` (
    `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`             VARCHAR(100) NOT NULL,
    `university_id`    INT UNSIGNED NOT NULL,
    `faculty_id`       INT UNSIGNED NOT NULL,
    `department_id`    INT UNSIGNED NOT NULL,
    `academic_year_id` INT UNSIGNED NOT NULL,
    `created_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_group_university` (`university_id`),
    KEY `idx_group_faculty` (`faculty_id`),
    KEY `idx_group_dept` (`department_id`),
    KEY `idx_group_ay` (`academic_year_id`),
    CONSTRAINT `fk_group_university` FOREIGN KEY (`university_id`)   REFERENCES `universities` (`id`)   ON DELETE CASCADE,
    CONSTRAINT `fk_group_faculty` FOREIGN KEY (`faculty_id`)       REFERENCES `faculties` (`id`)      ON DELETE CASCADE,
    CONSTRAINT `fk_group_dept`    FOREIGN KEY (`department_id`)    REFERENCES `departments` (`id`)    ON DELETE CASCADE,
    CONSTRAINT `fk_group_ay`      FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. users
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `role_id`       INT UNSIGNED NOT NULL,
    `full_name`     VARCHAR(200) NOT NULL,
    `username`      VARCHAR(100) NOT NULL,
    `email`         VARCHAR(150) DEFAULT NULL,
    `phone`         VARCHAR(30)  DEFAULT NULL,
    `password`      VARCHAR(255) NOT NULL,
    `status`        ENUM('active','inactive','blocked') NOT NULL DEFAULT 'active',
    `last_login_at` TIMESTAMP    NULL DEFAULT NULL,
    `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_username` (`username`),
    UNIQUE KEY `uq_users_email` (`email`),
    KEY `idx_users_role` (`role_id`),
    KEY `idx_users_status` (`status`),
    CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 9. teachers (o'qituvchi profili)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `teachers`;
CREATE TABLE `teachers` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`       INT UNSIGNED NOT NULL,
    `department_id` INT UNSIGNED DEFAULT NULL,   -- kafedra
    `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_teacher_user` (`user_id`),
    KEY `idx_teacher_dept` (`department_id`),
    CONSTRAINT `fk_teacher_user` FOREIGN KEY (`user_id`)       REFERENCES `users` (`id`)       ON DELETE CASCADE,
    CONSTRAINT `fk_teacher_dept` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 10. students (talaba profili)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `students`;
CREATE TABLE `students` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `group_id`   INT UNSIGNED DEFAULT NULL,
    `student_no` VARCHAR(50)  DEFAULT NULL,       -- talaba ID raqami
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_student_user` (`user_id`),
    KEY `idx_student_group` (`group_id`),
    CONSTRAINT `fk_student_user`  FOREIGN KEY (`user_id`)  REFERENCES `users` (`id`)  ON DELETE CASCADE,
    CONSTRAINT `fk_student_group` FOREIGN KEY (`group_id`) REFERENCES `groups` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 11. assignments (topshiriqlar)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `assignments`;
CREATE TABLE `assignments` (
    `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `teacher_id`       INT UNSIGNED NOT NULL,
    `academic_year_id` INT UNSIGNED DEFAULT NULL,
    `title`            VARCHAR(255) NOT NULL,
    `description`      TEXT         DEFAULT NULL,
    `subject`          VARCHAR(200) NOT NULL,        -- Fan
    `deadline`         DATETIME     DEFAULT NULL,
    `max_score`        DECIMAL(5,2) NOT NULL DEFAULT 100.00,
    `attachment_path`  VARCHAR(255) DEFAULT NULL,
    `attachment_name`  VARCHAR(255) DEFAULT NULL,
    `status`           ENUM('active','closed','draft') NOT NULL DEFAULT 'active',
    `created_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_assignment_teacher` (`teacher_id`),
    KEY `idx_assignment_ay` (`academic_year_id`),
    KEY `idx_assignment_status` (`status`),
    KEY `idx_assignment_deadline` (`deadline`),
    CONSTRAINT `fk_assignment_teacher` FOREIGN KEY (`teacher_id`)       REFERENCES `teachers` (`id`)       ON DELETE CASCADE,
    CONSTRAINT `fk_assignment_ay`      FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 12. assignment_groups (topshiriq <-> guruh, M:N)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `assignment_groups`;
CREATE TABLE `assignment_groups` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `assignment_id` INT UNSIGNED NOT NULL,
    `group_id`      INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_assignment_group` (`assignment_id`, `group_id`),
    KEY `idx_ag_group` (`group_id`),
    CONSTRAINT `fk_ag_assignment` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ag_group`      FOREIGN KEY (`group_id`)      REFERENCES `groups` (`id`)      ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 13. submissions (yuklangan ishlar)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `submissions`;
CREATE TABLE `submissions` (
    `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `assignment_id`     INT UNSIGNED NOT NULL,
    `student_id`        INT UNSIGNED NOT NULL,
    `file_path`         VARCHAR(255) NOT NULL,
    `file_name`         VARCHAR(255) NOT NULL,
    `file_type`         VARCHAR(20)  NOT NULL,
    `file_size`         INT UNSIGNED NOT NULL DEFAULT 0,
    `extracted_text`    LONGTEXT     DEFAULT NULL,
    `word_count`        INT UNSIGNED NOT NULL DEFAULT 0,
    `plagiarism_percent` DECIMAL(5,2) DEFAULT NULL,
    `ai_usage_percent`   DECIMAL(5,2) DEFAULT NULL,
    `status`            ENUM('pending','processing','waiting_review','under_review','approved','rejected','rejected_auto')
                        NOT NULL DEFAULT 'pending',
    `submitted_at`      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_at`        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_sub_assignment` (`assignment_id`),
    KEY `idx_sub_student` (`student_id`),
    KEY `idx_sub_status` (`status`),
    CONSTRAINT `fk_sub_assignment` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sub_student`    FOREIGN KEY (`student_id`)    REFERENCES `students` (`id`)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 14. plagiarism_results
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `plagiarism_results`;
CREATE TABLE `plagiarism_results` (
    `id`                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `submission_id`        INT UNSIGNED NOT NULL,
    `overall_percent`      DECIMAL(5,2) NOT NULL DEFAULT 0,
    `cosine_similarity`    DECIMAL(5,2) NOT NULL DEFAULT 0,
    `tfidf_score`          DECIMAL(5,2) NOT NULL DEFAULT 0,
    `ngram_score`          DECIMAL(5,2) NOT NULL DEFAULT 0,
    `fingerprint_score`    DECIMAL(5,2) NOT NULL DEFAULT 0,
    `matched_submission_id` INT UNSIGNED DEFAULT NULL,
    `details`              JSON         DEFAULT NULL,
    `created_at`           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_plag_submission` (`submission_id`),
    KEY `idx_plag_matched` (`matched_submission_id`),
    CONSTRAINT `fk_plag_submission` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_plag_matched`    FOREIGN KEY (`matched_submission_id`) REFERENCES `submissions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 15. ai_detection_results
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `ai_detection_results`;
CREATE TABLE `ai_detection_results` (
    `id`                     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `submission_id`          INT UNSIGNED NOT NULL,
    `overall_percent`        DECIMAL(5,2) NOT NULL DEFAULT 0,
    `perplexity_score`       DECIMAL(5,2) NOT NULL DEFAULT 0,
    `burstiness_score`       DECIMAL(5,2) NOT NULL DEFAULT 0,
    `sentence_pattern_score` DECIMAL(5,2) NOT NULL DEFAULT 0,
    `statistical_score`      DECIMAL(5,2) NOT NULL DEFAULT 0,
    `details`                JSON         DEFAULT NULL,
    `created_at`             TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_ai_submission` (`submission_id`),
    CONSTRAINT `fk_ai_submission` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 16. notifications
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `type`       VARCHAR(50)  NOT NULL DEFAULT 'info',
    `title`      VARCHAR(200) NOT NULL,
    `message`    VARCHAR(500) DEFAULT NULL,
    `link`       VARCHAR(255) DEFAULT NULL,
    `is_read`    TINYINT(1)   NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_notif_user` (`user_id`),
    KEY `idx_notif_read` (`is_read`),
    CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 17. grades (baholar)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `grades`;
CREATE TABLE `grades` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `submission_id` INT UNSIGNED NOT NULL,
    `teacher_id`    INT UNSIGNED NOT NULL,
    `score`         DECIMAL(5,2) NOT NULL DEFAULT 0,
    `max_score`     DECIMAL(5,2) NOT NULL DEFAULT 100,
    `comment`       TEXT         DEFAULT NULL,
    `status`        ENUM('approved','rejected') NOT NULL DEFAULT 'approved',
    `graded_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_grade_submission` (`submission_id`),
    KEY `idx_grade_teacher` (`teacher_id`),
    CONSTRAINT `fk_grade_submission` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_grade_teacher`    FOREIGN KEY (`teacher_id`)    REFERENCES `teachers` (`id`)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 18. activity_logs (audit log)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `activity_logs`;
CREATE TABLE `activity_logs` (
    `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED DEFAULT NULL,
    `action`      VARCHAR(100) NOT NULL,
    `module`      VARCHAR(100) DEFAULT NULL,
    `description` VARCHAR(500) DEFAULT NULL,
    `ip_address`  VARCHAR(45)  DEFAULT NULL,
    `user_agent`  VARCHAR(255) DEFAULT NULL,
    `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_log_user` (`user_id`),
    KEY `idx_log_action` (`action`),
    KEY `idx_log_created` (`created_at`),
    CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

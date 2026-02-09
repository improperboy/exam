-- JEE Main CBT Simulator Database Schema
-- MySQL 5.7+ / MariaDB compatible

CREATE DATABASE IF NOT EXISTS jee_cbt CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE jee_cbt;

SET FOREIGN_KEY_CHECKS = 0;

-- ============================================
-- 1. USERS
-- ============================================
DROP TABLE IF EXISTS results;
DROP TABLE IF EXISTS responses;
DROP TABLE IF EXISTS attempts;
DROP TABLE IF EXISTS questions;
DROP TABLE IF EXISTS tests;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('student', 'admin') NOT NULL DEFAULT 'student',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 2. TESTS
-- ============================================
CREATE TABLE tests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    test_code VARCHAR(50) NOT NULL UNIQUE,
    title VARCHAR(255) NOT NULL,
    duration_minutes INT UNSIGNED NOT NULL DEFAULT 180,
    total_questions INT UNSIGNED NOT NULL DEFAULT 75,
    status ENUM('draft', 'published') NOT NULL DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_test_code (test_code),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 3. QUESTIONS (MCQ + NUM)
-- ============================================
CREATE TABLE questions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    test_id INT UNSIGNED NOT NULL,
    subject ENUM('PHY', 'CHE', 'MATH') NOT NULL,
    qno INT UNSIGNED NOT NULL,

    type ENUM('MCQ', 'NUM') NOT NULL DEFAULT 'MCQ',

    question_text TEXT NOT NULL,
    image_path VARCHAR(255) DEFAULT NULL,

    -- MCQ options (NULL for NUM)
    option_a VARCHAR(500) DEFAULT NULL,
    option_b VARCHAR(500) DEFAULT NULL,
    option_c VARCHAR(500) DEFAULT NULL,
    option_d VARCHAR(500) DEFAULT NULL,

    -- Correct answer
    correct_option CHAR(1) DEFAULT NULL,            -- 'A','B','C','D' for MCQ
    correct_numeric DECIMAL(10,2) DEFAULT NULL,     -- for NUM (adjust precision if needed)

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_questions_test
      FOREIGN KEY (test_id) REFERENCES tests(id) ON DELETE CASCADE,

    UNIQUE KEY unique_test_subject_qno (test_id, subject, qno),
    INDEX idx_test_id (test_id),
    INDEX idx_test_subject (test_id, subject)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 4. ATTEMPTS (fixed)
-- Use DATETIME for ends_at stability in MySQL 5.7
-- ============================================
CREATE TABLE attempts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    test_id INT UNSIGNED NOT NULL,

    started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ends_at DATETIME NOT NULL,                 -- set from PHP: started_at + duration
    submitted_at DATETIME NULL DEFAULT NULL,

    status ENUM('active', 'submitted') NOT NULL DEFAULT 'active',

    CONSTRAINT fk_attempts_user
      FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_attempts_test
      FOREIGN KEY (test_id) REFERENCES tests(id) ON DELETE CASCADE,

    INDEX idx_user_id (user_id),
    INDEX idx_test_id (test_id),
    INDEX idx_status (status),
    INDEX idx_user_test (user_id, test_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 5. RESPONSES (MCQ + NUM)
-- ============================================
CREATE TABLE responses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    attempt_id INT UNSIGNED NOT NULL,
    question_id INT UNSIGNED NOT NULL,

    -- For MCQ:
    selected_option CHAR(1) DEFAULT NULL,      -- 'A','B','C','D'

    -- For NUM:
    numeric_answer DECIMAL(10,2) DEFAULT NULL,

    visited TINYINT(1) NOT NULL DEFAULT 0,
    marked_for_review TINYINT(1) NOT NULL DEFAULT 0,

    answered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_responses_attempt
      FOREIGN KEY (attempt_id) REFERENCES attempts(id) ON DELETE CASCADE,
    CONSTRAINT fk_responses_question
      FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE,

    UNIQUE KEY unique_attempt_question (attempt_id, question_id),
    INDEX idx_attempt_id (attempt_id),
    INDEX idx_question_id (question_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 6. RESULTS
-- ============================================
CREATE TABLE results (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    attempt_id INT UNSIGNED NOT NULL UNIQUE,
    user_id INT UNSIGNED NOT NULL,
    test_id INT UNSIGNED NOT NULL,

    total_score DECIMAL(6,2) NOT NULL DEFAULT 0,
    physics_score DECIMAL(6,2) NOT NULL DEFAULT 0,
    chemistry_score DECIMAL(6,2) NOT NULL DEFAULT 0,
    math_score DECIMAL(6,2) NOT NULL DEFAULT 0,

    correct_count INT UNSIGNED NOT NULL DEFAULT 0,
    wrong_count INT UNSIGNED NOT NULL DEFAULT 0,
    unattempted_count INT UNSIGNED NOT NULL DEFAULT 0,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_results_attempt
      FOREIGN KEY (attempt_id) REFERENCES attempts(id) ON DELETE CASCADE,
    CONSTRAINT fk_results_user
      FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_results_test
      FOREIGN KEY (test_id) REFERENCES tests(id) ON DELETE CASCADE,

    INDEX idx_user_id (user_id),
    INDEX idx_test_id (test_id),
    INDEX idx_attempt_id (attempt_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- SEED DATA
-- ============================================

-- Default admin (password: admin123)
INSERT INTO users (name, email, password, role) VALUES
('Admin User', 'admin@jee.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

INSERT INTO tests (test_code, title, duration_minutes, total_questions, status) VALUES
('JEE2024JAN_S1', 'JEE Main 2024 January Shift 1', 180, 75, 'draft');

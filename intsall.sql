/* -------------------------------
   AI-Solutions — install.sql
   Works in phpMyAdmin (XAMPP)
-------------------------------- */

/* 1) Create DB (safe if it already exists) */
CREATE DATABASE IF NOT EXISTS ai_solutions
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE ai_solutions;

/* 2) Tables */

/* ---- Admin users ---- */
CREATE TABLE IF NOT EXISTS admin_users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(60)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,     -- bcrypt fits (60), future-proofed
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

/* ---- Demo/contact submissions ---- */
CREATE TABLE IF NOT EXISTS submissions (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  name         VARCHAR(120) NOT NULL,
  email        VARCHAR(160) NOT NULL,
  phone        VARCHAR(60)  NOT NULL,
  company      VARCHAR(160),
  country      VARCHAR(120),
  job_title    VARCHAR(160),
  job_details  TEXT,
  interest     ENUM('ai-assistant','prototyping','both') NOT NULL,
  join_events  TINYINT(1) NOT NULL DEFAULT 0,
  INDEX idx_submissions_email (email),
  INDEX idx_submissions_interest (interest),
  INDEX idx_submissions_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

/* ---- Event registrations ---- */
CREATE TABLE IF NOT EXISTS event_regs (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  event_id   VARCHAR(40)  NOT NULL,
  email      VARCHAR(160) NOT NULL,
  INDEX idx_event_regs_event (event_id),
  INDEX idx_event_regs_email (email),
  INDEX idx_event_regs_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

/* ---- Survey responses ---- */
CREATE TABLE IF NOT EXISTS survey_responses (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  name             VARCHAR(120) NULL,
  email            VARCHAR(160) NULL,
  rating           TINYINT UNSIGNED NOT NULL,
  would_recommend  ENUM('yes','no') NOT NULL,
  comments         TEXT NULL,
  INDEX idx_survey_created (created_at),
  INDEX idx_survey_rating (rating)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

/* 3) Seed admin user (admin / admin123)
   Hash = bcrypt for 'admin123' */
INSERT INTO admin_users (username, password_hash)
VALUES ('admin', '$2y$10$8nQw5B9aWbKQw9n6p2J2y.0x3mGQeK2m0z2QF3o2rQj1Zyq8Yw.3C')
ON DUPLICATE KEY UPDATE username = VALUES(username);


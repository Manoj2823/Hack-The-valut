-- ============================================================
--  setup.sql — Run this ONCE to initialise the database
--  MySQL 5.7+ / MariaDB 10.3+
-- ============================================================

-- 1. Create the database (skip if it already exists)
CREATE DATABASE IF NOT EXISTS hack_the_vault
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE hack_the_vault;

-- ============================================================
-- 2. World-record / leaderboard table
-- ============================================================
CREATE TABLE IF NOT EXISTS leaderboard (
    id          INT UNSIGNED    NOT NULL AUTO_INCREMENT PRIMARY KEY,
    player_name VARCHAR(40)     NOT NULL,
    attempts    TINYINT UNSIGNED NOT NULL,          -- how many guesses it took
    time_secs   SMALLINT UNSIGNED NOT NULL,         -- seconds to crack
    cracked_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_attempts (attempts),
    INDEX idx_time     (time_secs)
) ENGINE=InnoDB;

-- ============================================================
-- 3. Active sessions table (server-side game state)
--    One row per browser session / ongoing game.
-- ============================================================
CREATE TABLE IF NOT EXISTS game_sessions (
    session_id  VARCHAR(128)    NOT NULL PRIMARY KEY,   -- PHP session ID
    secret_code CHAR(4)         NOT NULL,               -- 4-digit vault code
    attempts_left TINYINT UNSIGNED NOT NULL DEFAULT 10,
    started_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    player_name VARCHAR(40)     NOT NULL DEFAULT 'Agent',
    status      ENUM('active','won','lost') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB;

-- ============================================================
-- 4. Seed a sample world-record row so the board is never empty
-- ============================================================
INSERT INTO leaderboard (player_name, attempts, time_secs, cracked_at) VALUES
    ('Ghost_X',  2, 18,  NOW()),
    ('Cipher99', 3, 45,  NOW()),
    ('Z3r0Cool', 4, 72,  NOW()),
    ('Hack3r',   5, 110, NOW());

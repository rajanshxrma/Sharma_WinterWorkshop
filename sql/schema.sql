-- CSC 4370 Project 3: Santa's Workshop (Sharma_WinterWorkshop)
-- Author: Rajan Sharma (002708688)
-- Handwritten MySQL / MariaDB schema for Codd (no GUI or automated tools)
-- Run via Codd MySQL CLI against your assigned database:
--   mysql -u <username> -p <database_name> < sql/schema.sql

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    theme_mode ENUM('day', 'night') NOT NULL DEFAULT 'day',
    festive_theme VARCHAR(32) NOT NULL DEFAULT 'auto',
    magic_tokens INT NOT NULL DEFAULT 2,
    story_chapter TINYINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS puzzles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    board_size TINYINT UNSIGNED NOT NULL,
    mode_name VARCHAR(32) NOT NULL,
    difficulty ENUM('easy', 'normal', 'hard') NOT NULL DEFAULT 'normal',
    shuffle_depth SMALLINT UNSIGNED NOT NULL,
    initial_board_json TEXT NOT NULL,
    solution_path_json TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_puzzles_size_diff (board_size, difficulty)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS game_sessions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    puzzle_id INT UNSIGNED NOT NULL,
    run_token VARCHAR(64) NOT NULL UNIQUE,
    board_size TINYINT UNSIGNED NOT NULL,
    mode_name VARCHAR(32) NOT NULL,
    difficulty ENUM('easy', 'normal', 'hard') NOT NULL DEFAULT 'normal',
    shuffle_depth SMALLINT UNSIGNED NOT NULL,
    moves INT UNSIGNED NOT NULL,
    duration_sec INT UNSIGNED NOT NULL,
    assisted TINYINT(1) NOT NULL DEFAULT 0,
    completed TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_sessions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_sessions_puzzle FOREIGN KEY (puzzle_id) REFERENCES puzzles(id) ON DELETE CASCADE,
    INDEX idx_sessions_rank (board_size, difficulty, assisted, completed, moves, duration_sec, created_at),
    INDEX idx_sessions_user_completed (user_id, completed, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_gifts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    gift_code VARCHAR(40) NOT NULL,
    gift_name VARCHAR(80) NOT NULL,
    earned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_gifts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uq_user_gift (user_id, gift_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS analytics_events (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    event_type VARCHAR(40) NOT NULL,
    board_size TINYINT UNSIGNED NULL,
    mode_name VARCHAR(32) NULL,
    metadata_json TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_analytics_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_analytics_type_time (event_type, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

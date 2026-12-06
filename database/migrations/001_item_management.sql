-- REKINDLE Item Management migration
-- Safe to run more than once. This file does not DROP tables or DELETE rows.
--
-- The users table is created only when it is missing so items.user_id can
-- reference an account. Registration and login stay in the authentication module.
-- If that module creates `users` first, this statement leaves it untouched.
-- Expected user columns used by item APIs: id, full_name, email, user_type.
-- user_type is 'Student' or 'Community'.
--
-- Electronics is included because the current Add Item form already offers it.
-- The required categories are Clothing, Books, School Supplies, Bags,
-- Household Items, and Other.

CREATE DATABASE IF NOT EXISTS rekindle
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE rekindle;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name VARCHAR(150) NOT NULL,
  email VARCHAR(255) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  user_type ENUM('Student', 'Community') NOT NULL DEFAULT 'Community',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO categories (name) VALUES
  ('Clothing'),
  ('Books'),
  ('School Supplies'),
  ('Bags'),
  ('Household Items'),
  ('Electronics'),
  ('Other');

CREATE TABLE IF NOT EXISTS items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  description TEXT NOT NULL,
  item_condition ENUM('New', 'Like New', 'Good', 'Fair') NOT NULL,
  photo_path VARCHAR(255) NULL,
  availability ENUM('Available', 'Reserved', 'Unavailable') NOT NULL DEFAULT 'Available',
  visibility ENUM('hcdc_students', 'community') NOT NULL DEFAULT 'community',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_items_user_id (user_id),
  KEY idx_items_category_id (category_id),
  KEY idx_items_visibility (visibility),
  KEY idx_items_availability (availability),
  KEY idx_items_created_at (created_at),
  CONSTRAINT fk_items_user FOREIGN KEY (user_id) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_items_category FOREIGN KEY (category_id) REFERENCES categories (id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

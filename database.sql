-- AquaSense database setup

CREATE DATABASE IF NOT EXISTS aquasense
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE aquasense;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(255) NOT NULL UNIQUE,
  role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Demo accounts so the existing login credentials keep working.
-- Password hashes were generated with PHP password_hash().
-- rajneesh11@gmail.com / rajneesh11
-- admin@gmail.com      / admin11
INSERT INTO users (full_name, email, role, password_hash) VALUES
  ('Rajneesh', 'rajneesh11@gmail.com', 'user',  '$2y$12$XM7HMzAbXMP6gqwXBajLu.iTAEs5T9MrJZU6myqnMAsmmtmNbvN3W'),
  ('Admin',    'admin@gmail.com',      'admin', '$2y$12$Qw5tpex3fRGwQBgo2hXB4.ByqRrHdqAM9wBga9HNWDM0kVZ3iRKJq')
ON DUPLICATE KEY UPDATE
  full_name = VALUES(full_name),
  role = VALUES(role),
  password_hash = VALUES(password_hash);

-- ESP32 sample models: latest device state, device history and pump commands
CREATE TABLE IF NOT EXISTS tank_status (
  id          TINYINT UNSIGNED PRIMARY KEY,
  level       TINYINT UNSIGNED NOT NULL DEFAULT 0,
  distance_mm SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  pump        TINYINT(1) NOT NULL DEFAULT 0,
  mode        ENUM('auto','on','off') NOT NULL DEFAULT 'auto',
  fault       TINYINT UNSIGNED NOT NULL DEFAULT 0,
  last_seen   DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO tank_status (id) VALUES (1);

CREATE TABLE IF NOT EXISTS readings (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  level       TINYINT UNSIGNED NOT NULL,
  distance_mm SMALLINT UNSIGNED NOT NULL,
  pump        TINYINT(1) NOT NULL,
  mode        ENUM('auto','on','off') NOT NULL,
  fault       TINYINT UNSIGNED NOT NULL,
  recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (recorded_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS commands (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  action     ENUM('on','off','auto') NOT NULL,
  status     ENUM('pending','done','expired') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

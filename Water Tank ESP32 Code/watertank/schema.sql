CREATE DATABASE IF NOT EXISTS watertank CHARACTER SET utf8mb4;
USE watertank;

-- One row: the latest state of the tank
CREATE TABLE IF NOT EXISTS tank_status (
  id          TINYINT UNSIGNED PRIMARY KEY,
  level       TINYINT UNSIGNED NOT NULL DEFAULT 0,
  distance_mm SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  pump        TINYINT(1) NOT NULL DEFAULT 0,
  mode        ENUM('auto','on','off') NOT NULL DEFAULT 'auto',
  fault       TINYINT UNSIGNED NOT NULL DEFAULT 0,
  last_seen   DATETIME NULL
);
INSERT IGNORE INTO tank_status (id) VALUES (1);

-- History: one row a minute, and one whenever the pump or fault changes
CREATE TABLE IF NOT EXISTS readings (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  level       TINYINT UNSIGNED NOT NULL,
  distance_mm SMALLINT UNSIGNED NOT NULL,
  pump        TINYINT(1) NOT NULL,
  mode        ENUM('auto','on','off') NOT NULL,
  fault       TINYINT UNSIGNED NOT NULL,
  recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (recorded_at)
);

-- Motor commands from the web page
CREATE TABLE IF NOT EXISTS commands (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  action     ENUM('on','off','auto') NOT NULL,
  status     ENUM('pending','done','expired') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (status)
);

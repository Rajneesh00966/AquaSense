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

-- Water tanks. Dimensions are in centimetres and are used to convert the
-- sensor distance into a percentage and to calculate the water volume.
CREATE TABLE IF NOT EXISTS tanks (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tank_code       VARCHAR(50) NOT NULL UNIQUE,
  tank_name       VARCHAR(150) NOT NULL,
  capacity_liters DECIMAL(12,2) NOT NULL DEFAULT 0,
  height_cm       DECIMAL(8,2) NOT NULL DEFAULT 0,
  breadth_cm      DECIMAL(8,2) NOT NULL DEFAULT 0,
  width_cm        DECIMAL(8,2) NOT NULL DEFAULT 0,
  pump_on_level   TINYINT UNSIGNED NOT NULL DEFAULT 20,
  pump_off_level  TINYINT UNSIGNED NOT NULL DEFAULT 90,
  location        VARCHAR(255) NOT NULL,
  description     TEXT NULL,
  is_active       TINYINT(1) NOT NULL DEFAULT 1,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Users can monitor assigned tanks.
CREATE TABLE IF NOT EXISTS tank_assignments (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tank_id     INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NOT NULL,
  assigned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_tank_user (tank_id, user_id),
  CONSTRAINT fk_assignments_tank FOREIGN KEY (tank_id) REFERENCES tanks(id) ON DELETE CASCADE,
  CONSTRAINT fk_assignments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Each IoT device (ESP32) is connected to exactly one tank, and each tank
-- has at most one device. The device authenticates with its device_key.
CREATE TABLE IF NOT EXISTS iot_devices (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  device_name VARCHAR(100) NOT NULL,
  device_key  VARCHAR(128) NOT NULL UNIQUE,
  tank_id     INT UNSIGNED NOT NULL UNIQUE,
  last_seen   DATETIME NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_iot_devices_tank FOREIGN KEY (tank_id) REFERENCES tanks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ESP32 latest device state for each tank.
CREATE TABLE IF NOT EXISTS tank_status (
  tank_id     INT UNSIGNED PRIMARY KEY,
  level       TINYINT UNSIGNED NOT NULL DEFAULT 0,
  distance_mm SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  pump        TINYINT(1) NOT NULL DEFAULT 0,
  mode        ENUM('auto','on','off') NOT NULL DEFAULT 'auto',
  fault       TINYINT UNSIGNED NOT NULL DEFAULT 0,
  last_seen   DATETIME NULL,
  CONSTRAINT fk_tank_status_tank FOREIGN KEY (tank_id) REFERENCES tanks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ESP32 device history: one row a minute, plus whenever pump or fault changes.
CREATE TABLE IF NOT EXISTS readings (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tank_id     INT UNSIGNED NOT NULL,
  level       TINYINT UNSIGNED NOT NULL,
  distance_mm SMALLINT UNSIGNED NOT NULL,
  pump        TINYINT(1) NOT NULL,
  mode        ENUM('auto','on','off') NOT NULL,
  fault       TINYINT UNSIGNED NOT NULL,
  recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_readings_tank_recorded (tank_id, recorded_at),
  CONSTRAINT fk_readings_tank FOREIGN KEY (tank_id) REFERENCES tanks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Pump commands queued from the web app for a specific tank/device.
CREATE TABLE IF NOT EXISTS commands (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tank_id    INT UNSIGNED NOT NULL,
  action     ENUM('on','off','auto') NOT NULL,
  status     ENUM('pending','done','expired') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_commands_tank_status (tank_id, status),
  CONSTRAINT fk_commands_tank FOREIGN KEY (tank_id) REFERENCES tanks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dashboard reading history for both ESP32 and simulated readings.
CREATE TABLE IF NOT EXISTS tank_readings (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tank_id             INT UNSIGNED NOT NULL,
  water_level_percent DECIMAL(5,2) NOT NULL,
  water_volume_liters DECIMAL(12,2) NOT NULL DEFAULT 0,
  source              VARCHAR(32) NOT NULL DEFAULT 'esp32',
  recorded_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_tank_readings_tank_recorded (tank_id, recorded_at),
  CONSTRAINT fk_tank_readings_tank FOREIGN KEY (tank_id) REFERENCES tanks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS notifications (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  tank_id    INT UNSIGNED NOT NULL,
  reading_id INT UNSIGNED NULL,
  alert_type VARCHAR(32) NOT NULL,
  title      VARCHAR(150) NOT NULL,
  message    TEXT NOT NULL,
  is_read    TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_notifications_user (user_id, is_read),
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_notifications_tank FOREIGN KEY (tank_id) REFERENCES tanks(id) ON DELETE CASCADE,
  CONSTRAINT fk_notifications_reading FOREIGN KEY (reading_id) REFERENCES tank_readings(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

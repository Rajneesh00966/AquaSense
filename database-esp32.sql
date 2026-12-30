-- ESP32 device models for AquaSense (run after database.sql on the aquasense database)
USE aquasense;

-- Each IoT device is connected to exactly one existing tank.
CREATE TABLE IF NOT EXISTS iot_devices (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  device_name VARCHAR(100) NOT NULL,
  device_key  VARCHAR(128) NOT NULL UNIQUE,
  tank_id     INT UNSIGNED NOT NULL UNIQUE,
  last_seen   DATETIME NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_iot_devices_tank FOREIGN KEY (tank_id) REFERENCES tanks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One row per tank: the latest state reported by its ESP32.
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

-- Device history: one row a minute, plus whenever pump or fault changes.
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

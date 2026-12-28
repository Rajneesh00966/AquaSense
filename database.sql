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

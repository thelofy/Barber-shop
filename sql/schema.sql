SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS sms_log;
DROP TABLE IF EXISTS waitlist;
DROP TABLE IF EXISTS reschedule_requests;
DROP TABLE IF EXISTS customer_photos;
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS blocked_ranges;
DROP TABLE IF EXISTS working_hours;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS admins;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(64) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE settings (
  setting_key VARCHAR(64) PRIMARY KEY,
  setting_value TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE customers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  phone VARCHAR(15) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  notes TEXT NULL,
  is_vip TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE customer_photos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id INT UNSIGNED NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  caption VARCHAR(255) NULL,
  taken_on DATE NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_photos_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE services (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  duration_minutes INT UNSIGNED NOT NULL DEFAULT 60,
  price INT UNSIGNED NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- weekday: 0=شنبه … 6=جمعه
CREATE TABLE working_hours (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  weekday TINYINT UNSIGNED NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  is_closed TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_weekday (weekday)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE blocked_ranges (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  block_date DATE NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  reason VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_block_date (block_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE appointments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(12) NOT NULL UNIQUE,
  customer_id INT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NOT NULL,
  appt_date DATE NOT NULL,
  start_time TIME NOT NULL,
  duration_minutes INT UNSIGNED NOT NULL DEFAULT 60,
  status ENUM('pending','confirmed','rejected','done','no_show','cancelled') NOT NULL DEFAULT 'pending',
  admin_note VARCHAR(255) NULL,
  reminder_sent TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_appt_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
  CONSTRAINT fk_appt_service FOREIGN KEY (service_id) REFERENCES services(id),
  KEY idx_appt_day (appt_date, start_time),
  KEY idx_appt_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reschedule_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  appointment_id INT UNSIGNED NOT NULL,
  new_date DATE NOT NULL,
  new_start_time TIME NOT NULL,
  new_duration_minutes INT UNSIGNED NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_resched_appt FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE waitlist (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id INT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NOT NULL,
  want_date DATE NOT NULL,
  preferred_time TIME NULL,
  status ENUM('waiting','notified','booked','cancelled') NOT NULL DEFAULT 'waiting',
  notified_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_wait_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
  CONSTRAINT fk_wait_service FOREIGN KEY (service_id) REFERENCES services(id),
  KEY idx_wait_date (want_date, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sms_log (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  phone VARCHAR(15) NOT NULL,
  message TEXT NOT NULL,
  context VARCHAR(64) NULL,
  success TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- admin / admin123
INSERT INTO admins (username, password_hash) VALUES
('admin', '$2y$12$M/HRZnL9Mrh4j4RwVT8l6.BDYRVIpz7xKggk1cZ2cYH27DNguZTt6');

INSERT INTO settings (setting_key, setting_value) VALUES
('shop_name', 'Aron'),
('shop_phone', '09135679180'),
('shop_address', 'اصفهان، سپاهان‌شهر'),
('shop_maps_url', 'https://maps.app.goo.gl/ZfEPYbSz2hknn6tbA'),
('shop_instagram', 'aron_barber'),
('admin_phone', '09135679180'),
('default_slot_minutes', '60'),
('cancel_hours_before', '4'),
('reminder_hours_before', '2'),
('booking_days_ahead', '14'),
('min_hours_before_book', '2'),
('pending_expire_hours', '6');

INSERT INTO services (name, duration_minutes, price, sort_order) VALUES
('اصلاح کامل', 60, 0, 1),
('اصلاح ریش', 30, 0, 2),
('اصلاح ابرو', 20, 0, 3),
('پکیج داماد', 120, 0, 4);

INSERT INTO working_hours (weekday, start_time, end_time, is_closed) VALUES
(0, '10:00:00', '20:00:00', 0),
(1, '10:00:00', '20:00:00', 0),
(2, '10:00:00', '20:00:00', 0),
(3, '10:00:00', '20:00:00', 0),
(4, '10:00:00', '20:00:00', 0),
(5, '10:00:00', '20:00:00', 0),
(6, '10:00:00', '20:00:00', 0);

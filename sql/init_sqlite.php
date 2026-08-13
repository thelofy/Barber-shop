<?php
/**
 * اسکیما SQLite برای توسعه / تست لوکال
 */

$pdo = new PDO('sqlite:' . $argv[1], null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$pdo->exec('PRAGMA foreign_keys = ON');

$pdo->exec('DROP TABLE IF EXISTS sms_log');
$pdo->exec('DROP TABLE IF EXISTS waitlist');
$pdo->exec('DROP TABLE IF EXISTS reschedule_requests');
$pdo->exec('DROP TABLE IF EXISTS customer_photos');
$pdo->exec('DROP TABLE IF EXISTS appointments');
$pdo->exec('DROP TABLE IF EXISTS blocked_ranges');
$pdo->exec('DROP TABLE IF EXISTS working_hours');
$pdo->exec('DROP TABLE IF EXISTS services');
$pdo->exec('DROP TABLE IF EXISTS customers');
$pdo->exec('DROP TABLE IF EXISTS settings');
$pdo->exec('DROP TABLE IF EXISTS admins');

$pdo->exec(<<<'SQL'
CREATE TABLE admins (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  username TEXT NOT NULL UNIQUE,
  password_hash TEXT NOT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);

CREATE TABLE settings (
  setting_key TEXT PRIMARY KEY,
  setting_value TEXT NOT NULL
);

CREATE TABLE customers (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  phone TEXT NOT NULL UNIQUE,
  name TEXT NOT NULL,
  notes TEXT NULL,
  is_vip INTEGER NOT NULL DEFAULT 0,
  created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);

CREATE TABLE customer_photos (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  customer_id INTEGER NOT NULL,
  file_path TEXT NOT NULL,
  caption TEXT NULL,
  taken_on TEXT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
  FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
);

CREATE TABLE services (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  duration_minutes INTEGER NOT NULL DEFAULT 60,
  price INTEGER NOT NULL DEFAULT 0,
  is_active INTEGER NOT NULL DEFAULT 1,
  sort_order INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE working_hours (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  weekday INTEGER NOT NULL UNIQUE,
  start_time TEXT NOT NULL,
  end_time TEXT NOT NULL,
  is_closed INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE blocked_ranges (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  block_date TEXT NOT NULL,
  start_time TEXT NOT NULL,
  end_time TEXT NOT NULL,
  reason TEXT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);

CREATE TABLE appointments (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  code TEXT NOT NULL UNIQUE,
  customer_id INTEGER NOT NULL,
  service_id INTEGER NOT NULL,
  appt_date TEXT NOT NULL,
  start_time TEXT NOT NULL,
  duration_minutes INTEGER NOT NULL DEFAULT 60,
  status TEXT NOT NULL DEFAULT 'pending',
  admin_note TEXT NULL,
  reminder_sent INTEGER NOT NULL DEFAULT 0,
  created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
  FOREIGN KEY (customer_id) REFERENCES customers(id),
  FOREIGN KEY (service_id) REFERENCES services(id)
);

CREATE TABLE reschedule_requests (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  appointment_id INTEGER NOT NULL,
  new_date TEXT NOT NULL,
  new_start_time TEXT NOT NULL,
  new_duration_minutes INTEGER NULL,
  status TEXT NOT NULL DEFAULT 'pending',
  created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
  FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE
);

CREATE TABLE waitlist (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  customer_id INTEGER NOT NULL,
  service_id INTEGER NOT NULL,
  want_date TEXT NOT NULL,
  preferred_time TEXT NULL,
  status TEXT NOT NULL DEFAULT 'waiting',
  notified_at TEXT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
  FOREIGN KEY (customer_id) REFERENCES customers(id),
  FOREIGN KEY (service_id) REFERENCES services(id)
);

CREATE TABLE sms_log (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  phone TEXT NOT NULL,
  message TEXT NOT NULL,
  context TEXT NULL,
  success INTEGER NOT NULL DEFAULT 0,
  created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);
SQL);

$hash = password_hash('admin123', PASSWORD_DEFAULT);
$pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)')->execute(['admin', $hash]);

$settings = [
    'shop_name' => 'Aron',
    'shop_phone' => '09135679180',
    'shop_address' => 'اصفهان، سپاهان‌شهر',
    'shop_maps_url' => 'https://maps.app.goo.gl/ZfEPYbSz2hknn6tbA',
    'shop_instagram' => 'aron_barber',
    'admin_phone' => '09135679180',
    'default_slot_minutes' => '60',
    'cancel_hours_before' => '4',
    'reminder_hours_before' => '2',
    'booking_days_ahead' => '14',
    'min_hours_before_book' => '2',
    'pending_expire_hours' => '6',
];
$ins = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)');
foreach ($settings as $k => $v) {
    $ins->execute([$k, $v]);
}

$services = [
    ['اصلاح کامل', 60, 0, 1],
    ['اصلاح ریش', 30, 0, 2],
    ['اصلاح ابرو', 20, 0, 3],
    ['پکیج داماد', 120, 0, 4],
];
$s = $pdo->prepare('INSERT INTO services (name, duration_minutes, price, sort_order) VALUES (?, ?, ?, ?)');
foreach ($services as $row) {
    $s->execute($row);
}

$hours = [
    [0, '10:00:00', '20:00:00', 0],
    [1, '10:00:00', '20:00:00', 0],
    [2, '10:00:00', '20:00:00', 0],
    [3, '10:00:00', '20:00:00', 0],
    [4, '10:00:00', '20:00:00', 0],
    [5, '10:00:00', '20:00:00', 0],
    [6, '10:00:00', '20:00:00', 0],
];
$h = $pdo->prepare('INSERT INTO working_hours (weekday, start_time, end_time, is_closed) VALUES (?, ?, ?, ?)');
foreach ($hours as $row) {
    $h->execute($row);
}

echo "SQLite ready: {$argv[1]}\n";

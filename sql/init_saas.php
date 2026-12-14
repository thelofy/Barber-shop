<?php
/**
 * راه‌اندازی و سید اولیه زیرساخت چندمستأجری SaaS برای Aron
 * پشتیبانی از سالن‌های مردانه و زنانه، تفکیک پرسنل و خدمات
 */

$sqliteFile = $argv[1] ?? __DIR__ . '/../storage/aron.sqlite';
$dir = dirname($sqliteFile);
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}

$pdo = new PDO('sqlite:' . $sqliteFile, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$pdo->exec('PRAGMA foreign_keys = OFF');

// حذف جداول قدیمی
$tables = [
    'sms_log', 'waitlist', 'reschedule_requests', 'customer_photos',
    'appointments', 'blocked_ranges', 'working_hours', 'services',
    'staff', 'customers', 'settings', 'admins', 'salons'
];
foreach ($tables as $t) {
    $pdo->exec("DROP TABLE IF EXISTS {$t}");
}
$pdo->exec('PRAGMA foreign_keys = ON');

// ایجاد ساختار جدید Multi-Tenant
$pdo->exec(<<<'SQL'
CREATE TABLE salons (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  slug TEXT NOT NULL UNIQUE,
  name TEXT NOT NULL,
  gender TEXT NOT NULL CHECK(gender IN ('men', 'women')),
  phone TEXT NOT NULL,
  address TEXT NULL,
  map_link TEXT NULL,
  instagram TEXT NULL,
  theme_preset TEXT NOT NULL DEFAULT 'default',
  deposit_enabled INTEGER NOT NULL DEFAULT 0,
  deposit_amount INTEGER NOT NULL DEFAULT 50000,
  is_active INTEGER NOT NULL DEFAULT 1,
  created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);

CREATE TABLE staff (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  salon_id INTEGER NOT NULL,
  name TEXT NOT NULL,
  phone TEXT NULL,
  specialty TEXT NULL,
  commission_rate INTEGER NOT NULL DEFAULT 50,
  photo_path TEXT NULL,
  is_active INTEGER NOT NULL DEFAULT 1,
  sort_order INTEGER NOT NULL DEFAULT 0,
  created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
  FOREIGN KEY (salon_id) REFERENCES salons(id) ON DELETE CASCADE
);

CREATE TABLE admins (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  salon_id INTEGER NULL,
  username TEXT NOT NULL UNIQUE,
  password_hash TEXT NOT NULL,
  role TEXT NOT NULL DEFAULT 'owner',
  created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
  FOREIGN KEY (salon_id) REFERENCES salons(id) ON DELETE CASCADE
);

CREATE TABLE settings (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  salon_id INTEGER NOT NULL,
  setting_key TEXT NOT NULL,
  setting_value TEXT NOT NULL,
  UNIQUE(salon_id, setting_key),
  FOREIGN KEY (salon_id) REFERENCES salons(id) ON DELETE CASCADE
);

CREATE TABLE customers (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  salon_id INTEGER NOT NULL,
  phone TEXT NOT NULL,
  name TEXT NOT NULL,
  notes TEXT NULL,
  is_vip INTEGER NOT NULL DEFAULT 0,
  created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
  UNIQUE(salon_id, phone),
  FOREIGN KEY (salon_id) REFERENCES salons(id) ON DELETE CASCADE
);

CREATE TABLE customer_photos (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  salon_id INTEGER NOT NULL,
  customer_id INTEGER NOT NULL,
  file_path TEXT NOT NULL,
  caption TEXT NULL,
  taken_on TEXT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
  FOREIGN KEY (salon_id) REFERENCES salons(id) ON DELETE CASCADE,
  FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
);

CREATE TABLE services (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  salon_id INTEGER NOT NULL,
  name TEXT NOT NULL,
  duration_minutes INTEGER NOT NULL DEFAULT 60,
  price INTEGER NOT NULL DEFAULT 0,
  is_active INTEGER NOT NULL DEFAULT 1,
  sort_order INTEGER NOT NULL DEFAULT 0,
  FOREIGN KEY (salon_id) REFERENCES salons(id) ON DELETE CASCADE
);

CREATE TABLE working_hours (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  salon_id INTEGER NOT NULL,
  staff_id INTEGER NULL,
  weekday INTEGER NOT NULL,
  start_time TEXT NOT NULL,
  end_time TEXT NOT NULL,
  is_closed INTEGER NOT NULL DEFAULT 0,
  FOREIGN KEY (salon_id) REFERENCES salons(id) ON DELETE CASCADE,
  FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE
);

CREATE TABLE blocked_ranges (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  salon_id INTEGER NOT NULL,
  staff_id INTEGER NULL,
  block_date TEXT NOT NULL,
  start_time TEXT NOT NULL,
  end_time TEXT NOT NULL,
  reason TEXT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
  FOREIGN KEY (salon_id) REFERENCES salons(id) ON DELETE CASCADE,
  FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE
);

CREATE TABLE appointments (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  salon_id INTEGER NOT NULL,
  staff_id INTEGER NULL,
  code TEXT NOT NULL UNIQUE,
  customer_id INTEGER NOT NULL,
  service_id INTEGER NOT NULL,
  appt_date TEXT NOT NULL,
  start_time TEXT NOT NULL,
  duration_minutes INTEGER NOT NULL DEFAULT 60,
  status TEXT NOT NULL DEFAULT 'pending',
  admin_note TEXT NULL,
  deposit_amount INTEGER NOT NULL DEFAULT 0,
  deposit_paid INTEGER NOT NULL DEFAULT 0,
  reminder_sent INTEGER NOT NULL DEFAULT 0,
  created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
  FOREIGN KEY (salon_id) REFERENCES salons(id) ON DELETE CASCADE,
  FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE SET NULL,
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
  salon_id INTEGER NOT NULL,
  customer_id INTEGER NOT NULL,
  service_id INTEGER NOT NULL,
  want_date TEXT NOT NULL,
  preferred_time TEXT NULL,
  status TEXT NOT NULL DEFAULT 'waiting',
  notified_at TEXT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
  FOREIGN KEY (salon_id) REFERENCES salons(id) ON DELETE CASCADE,
  FOREIGN KEY (customer_id) REFERENCES customers(id),
  FOREIGN KEY (service_id) REFERENCES services(id)
);

CREATE TABLE sms_log (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  salon_id INTEGER NULL,
  phone TEXT NOT NULL,
  message TEXT NOT NULL,
  context TEXT NULL,
  success INTEGER NOT NULL DEFAULT 0,
  created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);
SQL);

// سوپر ادمین مرکزی پلتفرم SaaS
$superPass = password_hash('admin123', PASSWORD_DEFAULT);
$pdo->prepare('INSERT INTO admins (salon_id, username, password_hash, role) VALUES (NULL, ?, ?, ?)')
    ->execute(['superadmin', $superPass, 'superadmin']);

// تابع کمکی برای ایجاد سالن
function seed_salon(PDO $pdo, array $salonData, array $staffList, array $servicesList, string $adminUser, string $adminPass): int {
    $stmt = $pdo->prepare('INSERT INTO salons (slug, name, gender, phone, address, instagram, theme_preset) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([
        $salonData['slug'],
        $salonData['name'],
        $salonData['gender'],
        $salonData['phone'],
        $salonData['address'],
        $salonData['instagram'],
        $salonData['theme_preset']
    ]);
    $salonId = (int) $pdo->lastInsertId();

    // ایجاد ادمین سالن
    $passHash = password_hash($adminPass, PASSWORD_DEFAULT);
    $pdo->prepare('INSERT INTO admins (salon_id, username, password_hash, role) VALUES (?, ?, ?, ?)')
        ->execute([$salonId, $adminUser, $passHash, 'owner']);

    // تنظیمات پیش‌فرض سالن
    $defaultSettings = [
        'default_slot_minutes' => ($salonData['gender'] === 'women' ? '45' : '60'),
        'cancel_hours_before' => '4',
        'reminder_hours_before' => '2',
        'booking_days_ahead' => '14',
        'min_hours_before_book' => '2',
        'pending_expire_hours' => '6',
    ];
    $sStmt = $pdo->prepare('INSERT INTO settings (salon_id, setting_key, setting_value) VALUES (?, ?, ?)');
    foreach ($defaultSettings as $k => $v) {
        $sStmt->execute([$salonId, $k, $v]);
    }

    // پرسنل
    $stStmt = $pdo->prepare('INSERT INTO staff (salon_id, name, phone, specialty, commission_rate, sort_order) VALUES (?, ?, ?, ?, ?, ?)');
    $staffIds = [];
    foreach ($staffList as $idx => $st) {
        $stStmt->execute([$salonId, $st[0], $st[1], $st[2], $st[3], $idx + 1]);
        $staffIds[] = (int) $pdo->lastInsertId();
    }

    // خدمات
    $svStmt = $pdo->prepare('INSERT INTO services (salon_id, name, duration_minutes, price, sort_order) VALUES (?, ?, ?, ?, ?)');
    foreach ($servicesList as $idx => $sv) {
        $svStmt->execute([$salonId, $sv[0], $sv[1], $sv[2], $idx + 1]);
    }

    // ساعات کاری پیش‌فرض سالن (شنبه تا پنجشنبه 10 تا 21، جمعه بسته)
    $whStmt = $pdo->prepare('INSERT INTO working_hours (salon_id, staff_id, weekday, start_time, end_time, is_closed) VALUES (?, NULL, ?, ?, ?, ?)');
    for ($wd = 0; $wd <= 6; $wd++) {
        $isClosed = ($wd === 6) ? 1 : 0; // جمعه تعطیل
        $whStmt->execute([$salonId, $wd, '10:00:00', '21:00:00', $isClosed]);
    }

    return $salonId;
}

// ۱. سالن نمونه آقایان (Barbershop)
seed_salon(
    $pdo,
    [
        'slug' => 'aron-barber',
        'name' => 'باربر کلاب آرون (لاین آقایان)',
        'gender' => 'men',
        'phone' => '09135679180',
        'address' => 'اصفهان، سپاهان‌شهر، بلوار غدیر',
        'instagram' => 'aron_barber',
        'theme_preset' => 'men-dark-gold',
    ],
    [
        ['آرش نوری', '09131111111', 'استایلیست ارشد و فید تخصصی', 60],
        ['سینا کیانی', '09132222222', 'متخصص هیرکات کلاسیک و اصلاح ریش', 50],
    ],
    [
        ['هیرکات و استایل مو', 45, 250000],
        ['فید و خط‌زنی حرفه‌ای', 35, 180000],
        ['اصلاح تخصصی ریش با حوله گرم', 30, 120000],
        ['پاکسازی پوست و اسکراب VIP', 45, 300000],
        ['پکیج کامل داماد (VIP)', 120, 1500000],
    ],
    'aron',
    'admin123'
);

// ۲. سالن نمونه بانوان (Beauty Salon)
seed_salon(
    $pdo,
    [
        'slug' => 'shabnam-beauty',
        'name' => 'مجموعه زیبایی و اسپا شبنم (لاین بانوان)',
        'gender' => 'women',
        'phone' => '09123456789',
        'address' => 'تهران، زعفرانیه، مجتمع پالادیوم',
        'instagram' => 'shabnam_beauty_salon',
        'theme_preset' => 'women-luxury-rose',
    ],
    [
        ['شبنم راد', '09121111111', 'میکاپ آرتیست و شینیون VIP', 70],
        ['مهسا علوی', '09122222222', 'متخصص رنگ، هایلایت و کراتین', 60],
        ['پریسا یزدانی', '09123333333', 'ناخن‌کار و طراح ژورنالی', 50],
    ],
    [
        ['کوپ ژورنالی و براشینگ مجلسی', 45, 350000],
        ['رنگ و بالیاژ تخصصی مو', 120, 2200000],
        ['کاشت، ژلیش و طراحی ناخن', 75, 450000],
        ['اکستنشن مژه کلاسیک و اسپای پلک', 90, 600000],
        ['پکیج کامل VIP عروس', 180, 8500000],
    ],
    'shabnam',
    'admin123'
);

echo "SaaS Multi-Tenant Database initialized successfully at: {$sqliteFile}\n";
